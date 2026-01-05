<?php
// partner_api.php (Handles partner data and filtered bookings)

ob_start(); 
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 0); 
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log'); 
error_reporting(E_ALL);

// Database connection (centralized)
require_once __DIR__ . '/db_connect.php';
if (!$conn || $conn->connect_error) {
    error_log("Database connection failed: " . ($conn?->connect_error ?? 'Unknown') . " at " . date('Y-m-d H:i:s'));
    http_response_code(500);
    ob_clean(); 
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    die(); 
}
@$conn->set_charset("utf8");

// Validate table existence
function tableExists($conn, $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    return $result && $result->num_rows > 0;
}

function columnExists($conn, $table, $column) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    return (int)$count > 0;
}

// Dynamic bind helper (necessary for variable number of arguments)
function bind_param_dynamic($stmt, $types, $params) {
    $bind_names[] = $types;
    for ($i = 0; $i < count($params); $i++) {
        $bind_name = 'p' . $i;
        $$bind_name = $params[$i];
        $bind_names[] = &$$bind_name;
    }
    // PHP 5.6+ version, avoids deprecated call_user_func_array warning in modern PHP
    $stmt->bind_param(...$bind_names);
}

// Default response
$response = ["success" => false, "message" => "Invalid action or request."];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

$valid_user_types = ['user', 'partner'];
if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], $valid_user_types)) {
    $_SESSION['user_type'] = 'user';
}

switch ($action) {
    case 'check_session':
        if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
            $response = ["success" => false, "message" => "User not logged in."];
        } else {
            $response = ["success" => true, "message" => "Session valid."];
        }
        break;

    case 'login':
        // NOTE: Keeping structure but assume logic is handled elsewhere.
        $response = ["success" => false, "message" => "Use the dedicated login endpoint."];
        break;

    case 'register':
        // NOTE: Keeping structure but assume logic is handled elsewhere.
        $response = ["success" => false, "message" => "Use the dedicated registration endpoint."];
        break;

    case 'reset_password':
        // NOTE: Keeping structure but assume logic is handled elsewhere.
        $response = ["success" => false, "message" => "Use the dedicated password reset endpoint."];
        break;

    case 'get_user_data':
        if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
            $response = ["success" => false, "message" => "User not logged in."];
            break;
        }
        $user_id = (int)$_SESSION['user_id'];
        $user_type = $_SESSION['user_type'];
        $table = $user_type === 'partner' ? 'partners' : 'users';
        if (!tableExists($conn, $table)) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table '$table' not found"];
            break;
        }
        
        $user_columns = ['id', 'name', 'username', 'email', 'phone', 'address', 'photo_url'];
        if ($user_type === 'partner') {
            $user_columns[] = 'service_type';
        }

        $select_parts = [];
        foreach ($user_columns as $column) {
            if (columnExists($conn, $table, $column)) {
                $select_parts[] = $column;
            } else {
                $select_parts[] = "NULL AS $column";
            }
        }

        $sql = "SELECT " . implode(', ', $select_parts) . " FROM $table WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $stmt->close();
        if ($user_data) {
            foreach ($user_columns as $column) {
                if (!array_key_exists($column, $user_data)) {
                    $user_data[$column] = null;
                }
            }
            if ($user_type !== 'partner' && !isset($user_data['service_type'])) {
                $user_data['service_type'] = null;
            }
            $response = ["success" => true, "user" => $user_data];
        } else {
            $response = ["success" => false, "message" => "User data not found"];
        }
        break;

    case 'update_profile':
        if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
            $response = ["success" => false, "message" => "User not logged in."];
            break;
        }
        $user_id = (int)$_SESSION['user_id'];
        $user_type = $_SESSION['user_type'];
        $table = $user_type === 'partner' ? 'partners' : 'users';
        if (!tableExists($conn, $table)) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table '$table' not found"];
            break;
        }
        $name = $_POST['name'] ?? '';
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $photo_url = $_POST['photoUrl'] ?? null;
        $available_columns = [];
        foreach (['name', 'username', 'email', 'phone', 'address', 'photo_url'] as $col) {
            $available_columns[$col] = columnExists($conn, $table, $col);
        }

        $errors = [];
        if ($available_columns['name'] && !$name) {
            $errors['name'] = 'Name is required';
        }
        if ($available_columns['username'] && !$username) {
            $errors['username'] = 'Username is required';
        }
        if ($available_columns['email'] && !$email) {
            $errors['email'] = 'Email is required';
        }

        if (!empty($errors)) {
            $response = ["success" => false, "errors" => $errors];
            break;
        }

        $duplicate_conditions = [];
        $duplicate_params = [];
        $duplicate_types = '';
        if ($available_columns['email'] && $email) {
            $duplicate_conditions[] = 'email = ?';
            $duplicate_params[] = $email;
            $duplicate_types .= 's';
        }
        if ($available_columns['username'] && $username) {
            $duplicate_conditions[] = 'username = ?';
            $duplicate_params[] = $username;
            $duplicate_types .= 's';
        }

        if (!empty($duplicate_conditions)) {
            $sql = "SELECT id FROM $table WHERE (" . implode(' OR ', $duplicate_conditions) . ") AND id != ?";
            $duplicate_types .= 'i';
            $duplicate_params[] = $user_id;
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                http_response_code(500);
                $response = ["success" => false, "message" => "Query preparation failed"];
                break;
            }
            bind_param_dynamic($stmt, $duplicate_types, $duplicate_params);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $error_msg = 'Email or username already exists';
                $response = ["success" => false, "errors" => [
                    'email' => $available_columns['email'] ? $error_msg : '',
                    'username' => $available_columns['username'] ? $error_msg : ''
                ]];
                $stmt->close();
                break;
            }
            $stmt->close();
        }

        $set_clauses = [];
        $params_types = '';
        $params_values = [];

        if ($available_columns['name']) {
            $set_clauses[] = 'name = ?';
            $params_types .= 's';
            $params_values[] = $name;
        }
        if ($available_columns['username']) {
            $set_clauses[] = 'username = ?';
            $params_types .= 's';
            $params_values[] = $username;
        }
        if ($available_columns['email']) {
            $set_clauses[] = 'email = ?';
            $params_types .= 's';
            $params_values[] = $email;
        }
        if ($available_columns['phone']) {
            $set_clauses[] = 'phone = ?';
            $params_types .= 's';
            $params_values[] = $phone;
        }
        if ($available_columns['address']) {
            $set_clauses[] = 'address = ?';
            $params_types .= 's';
            $params_values[] = $address;
        }
        if (!empty($photo_url) && $available_columns['photo_url']) {
            $set_clauses[] = 'photo_url = ?';
            $params_types .= 's';
            $params_values[] = $photo_url;
        }

        if (empty($set_clauses)) {
            $response = ["success" => true, "message" => "No updatable profile fields available."];
            break;
        }

        $sql = "UPDATE $table SET " . implode(', ', $set_clauses) . " WHERE id = ?";
        $params_types .= 'i';
        $params_values[] = $user_id;

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }

        bind_param_dynamic($stmt, $params_types, $params_values);
        if ($stmt->execute()) {
            if ($available_columns['name']) {
                $_SESSION['user_name'] = $name;
            }
            $response = ["success" => true, "message" => "Profile updated successfully."];
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Profile update failed: " . $conn->error];
        }
        $stmt->close();
        break;

    case 'get_bookings':
        if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
            $response = ["success" => false, "message" => "User not logged in."];
            break;
        }
        $id = (int)$_SESSION['user_id'];
        $user_type = $_SESSION['user_type'];

        if (!tableExists($conn, 'service_bookings')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'service_bookings' not found"];
            break;
        }
        
        $booking_columns = ['id', 'event_type', 'booking_date', 'service_name', 'location', 'status', 'cost', 'contact_phone', 'notes'];
        $select_parts = [];
        foreach ($booking_columns as $column) {
            if (columnExists($conn, 'service_bookings', $column)) {
                $select_parts[] = $column;
            } else {
                $select_parts[] = "NULL AS $column";
            }
        }

        if ($user_type === 'partner') {

            $partner_service_type = '';
            if (columnExists($conn, 'partners', 'service_type')) {
                $sql_partner_type = "SELECT service_type FROM partners WHERE id = ?";
                $stmt_type = $conn->prepare($sql_partner_type);
                if ($stmt_type) {
                    $stmt_type->bind_param("i", $id);
                    $stmt_type->execute();
                    $result_type = $stmt_type->get_result();
                    $partner_data = $result_type->fetch_assoc();
                    $stmt_type->close();
                    $partner_service_type = $partner_data['service_type'] ?? '';
                }
            }

            $params = [$id];
            $bind_param = "i";
            $service_filter = "";

            if (!empty($partner_service_type) && $partner_service_type !== 'General') {
                $service_filter = " AND service_name = ?";
                $bind_param .= "s";
                $params[] = $partner_service_type;
            }

            $sql = "SELECT " . implode(', ', $select_parts) . " FROM service_bookings WHERE partner_id = ?$service_filter ORDER BY booking_date DESC";

        } else {
            $sql = "SELECT " . implode(', ', $select_parts) . " FROM service_bookings WHERE user_id = ? ORDER BY booking_date DESC";
            $bind_param = "i";
            $params = [$id];
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("get_bookings: Prepare failed: " . $conn->error . " | Query: $sql at " . date('Y-m-d H:i:s'));
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        
        bind_param_dynamic($stmt, $bind_param, $params);
        
        $stmt->execute();
        $result = $stmt->get_result();
        $bookings = [];
        while ($row = $result->fetch_assoc()) {
            $row['cost'] = isset($row['cost']) ? floatval($row['cost']) : 0.0;
            $bookings[] = $row;
        }
        $stmt->close();
        $response = ["success" => true, "bookings" => $bookings];
        break;

    case 'update_assignment_status':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'partner') {
            $response = ["success" => false, "message" => "Unauthorized access."];
            break;
        }
        $partner_id = (int)$_SESSION['user_id'];
        $assignment_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $status = $_POST['status'] ?? '';
        $notes = $_POST['notes'] ?? '';

        if (!$assignment_id || !$status) {
            $response = ["success" => false, "message" => "Missing assignment ID or status."];
            break;
        }

        $valid_statuses = ['Pending', 'Confirmed', 'In Progress', 'Completed'];
        if (!in_array($status, $valid_statuses)) {
            $response = ["success" => false, "message" => "Invalid status value."];
            break;
        }
        
        if (!tableExists($conn, 'service_bookings')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'service_bookings' not found"];
            break;
        }

        $sql = "UPDATE service_bookings SET status = ?, notes = ? WHERE id = ? AND partner_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        
        $stmt->bind_param("ssii", $status, $notes, $assignment_id, $partner_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $response = ["success" => true, "id" => $assignment_id, "message" => "Assignment status updated to $status."];
            } else {
                $response = ["success" => false, "message" => "Assignment not found, unauthorized, or no change made."];
            }
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Status update failed: " . $conn->error];
        }
        $stmt->close();
        break;

    case 'admin_set_specialization':
        // Utility endpoint for admin to set specialization (requires external security)
        $target_partner_id = isset($_POST['partner_id']) ? (int)$_POST['partner_id'] : 0;
        $new_service_type = $_POST['service_type'] ?? '';

        if (!$target_partner_id || empty($new_service_type)) {
            $response = ["success" => false, "message" => "Missing partner ID or service type for approval."];
            break;
        }
        if (!tableExists($conn, 'partners')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'partners' not found"];
            break;
        }

        $sql = "UPDATE partners SET service_type = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed: " . $conn->error];
            break;
        }
        
        $stmt->bind_param("si", $new_service_type, $target_partner_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $response = ["success" => true, "message" => "Partner ID $target_partner_id approved! Specialization set to $new_service_type."];
            } else {
                $response = ["success" => false, "message" => "Partner not found or no change made."];
            }
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Approval failed: " . $conn->error];
        }
        $stmt->close();
        break;


    case 'book_service':
    case 'update_booking':
        // Not relevant for partner dashboard API
        $response = ["success" => false, "message" => "This action is for regular users or requires a different endpoint."];
        break;

    default:
        http_response_code(400);
        $response = ["success" => false, "message" => "Invalid action requested."];
        break;
}

ob_clean();
echo json_encode($response);
$conn->close();
exit;