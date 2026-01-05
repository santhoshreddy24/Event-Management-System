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

// Validate table existence
function tableExists($conn, $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    return $result && $result->num_rows > 0;
}

function columnExists($conn, $table, $column) {
    $stmt = $conn->prepare(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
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
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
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
        $type = $_POST['type'] ?? '';
        if (!in_array($type, $valid_user_types)) {
            http_response_code(400);
            $response = ["success" => false, "message" => "Invalid user type"];
            break;
        }
        $table = $type === 'partner' ? 'partners' : 'users';
        if (!tableExists($conn, $table)) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table '$table' not found"];
            break;
        }
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        if (!$email || !$password) {
            $response = ["success" => false, "errors" => ['email' => !$email ? 'Email is required' : '', 'password' => !$password ? 'Password is required' : '']];
            break;
        }
        // Modified SELECT to include 'service_type' for partners immediately upon login
        $sql_select_fields = $type === 'partner' ? 'id, name, password, service_type' : 'id, name, password';
        $sql = "SELECT $sql_select_fields FROM $table WHERE email = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $type;
            $_SESSION['user_name'] = $user['name'];
            if ($type === 'partner') {
                 // Store service_type in session for easy access/filtering
                 $_SESSION['service_type'] = $user['service_type'] ?? 'General';
            }
            $response = ["success" => true, "message" => "Login successful"];
        } else {
            $response = ["success" => false, "errors" => ["password" => "Invalid email or password"]];
        }
        break;

    case 'register':
        $type = $_POST['type'] ?? '';
        if (!in_array($type, $valid_user_types)) {
            http_response_code(400);
            $response = ["success" => false, "message" => "Invalid user type"];
            break;
        }
        $table = $type === 'partner' ? 'partners' : 'users';
        if (!tableExists($conn, $table)) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table '$table' not found"];
            break;
        }
        $name = $_POST['name'] ?? '';
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone-number'] ?? '';
        $phone_code = $_POST['phone-code'] ?? '';
        $password = $_POST['password'] ?? '';
        if (!$name || !$username || !$email || !$phone || !$password) {
            $response = ["success" => false, "errors" => ['name' => !$name ? 'Name is required' : '', 'username' => !$username ? 'Username is required' : '', 'email' => !$email ? 'Email is required' : '', 'phone' => !$phone ? 'Phone number is required' : '', 'password' => !$password ? 'Password is required' : '']];
            break;
        }
        $sql = "SELECT id FROM $table WHERE email = ? OR username = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        $stmt->bind_param("ss", $email, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $response = ["success" => false, "errors" => ['email' => 'Email or username already exists', 'username' => 'Email or username already exists']];
            $stmt->close();
            break;
        }
        $stmt->close();
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $phone_full = $phone_code . $phone;
        
        $sql_fields = $type === 'partner' ? '(name, username, email, phone, password, service_type)' : '(name, username, email, phone, password)';
        $sql_placeholders = $type === 'partner' ? '(?, ?, ?, ?, ?, ?)' : '(?, ?, ?, ?, ?)';
        $sql = "INSERT INTO $table $sql_fields VALUES $sql_placeholders";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        
        $params = [$name, $username, $email, $phone_full, $hashed_password];
        $types = "sssss";
        
        if ($type === 'partner') {
             // Default service_type for direct partner registration (before application/approval flow)
             $params[] = 'General';
             $types .= 's'; 
        }

        bind_param_dynamic($stmt, $types, $params);
        
        if ($stmt->execute()) {
            $_SESSION['user_id'] = $conn->insert_id;
            $_SESSION['user_type'] = $type;
            $_SESSION['user_name'] = $name;
             if ($type === 'partner') {
                 $_SESSION['service_type'] = 'General';
            }
            $response = ["success" => true, "message" => "Registration successful"];
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Registration failed: " . $conn->error];
        }
        $stmt->close();
        break;

    case 'approve_assignment':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'partner') {
            $response = ["success" => false, "message" => "Unauthorized access."];
            break;
        }
        $partner_id = (int)$_SESSION['user_id'];
        $assignment_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $notes = $_POST['notes'] ?? '';
        if (!$assignment_id) {
            $response = ["success" => false, "message" => "Missing assignment ID."];
            break;
        }
        if (!tableExists($conn, 'service_bookings')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'service_bookings' not found"];
            break;
        }
        // Claim if unassigned, otherwise ensure it's mine
        $sql = "UPDATE service_bookings SET partner_id = IFNULL(partner_id, ?), status = 'Confirmed', notes = ? WHERE id = ? AND (partner_id IS NULL OR partner_id = ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) { http_response_code(500); $response = ["success" => false, "message" => "Query preparation failed"]; break; }
        $stmt->bind_param("isii", $partner_id, $notes, $assignment_id, $partner_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $response = ["success" => true, "id" => $assignment_id, "message" => "Assignment approved and assigned to you."];
            } else {
                $response = ["success" => false, "message" => "Assignment not found or already assigned to another partner."];
            }
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Approval failed: " . $conn->error];
        }
        $stmt->close();
        break;

    case 'reject_assignment':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'partner') {
            $response = ["success" => false, "message" => "Unauthorized access."];
            break;
        }
        $partner_id = (int)$_SESSION['user_id'];
        $assignment_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $notes = $_POST['notes'] ?? '';
        if (!$assignment_id) {
            $response = ["success" => false, "message" => "Missing assignment ID."];
            break;
        }
        if (!tableExists($conn, 'service_bookings')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'service_bookings' not found"];
            break;
        }
        // Allow rejecting if unassigned or assigned to me
        $sql = "UPDATE service_bookings SET status = 'Rejected', notes = ? WHERE id = ? AND (partner_id IS NULL OR partner_id = ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) { http_response_code(500); $response = ["success" => false, "message" => "Query preparation failed"]; break; }
        $stmt->bind_param("sii", $notes, $assignment_id, $partner_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $response = ["success" => true, "id" => $assignment_id, "message" => "Assignment rejected."];
            } else {
                $response = ["success" => false, "message" => "Assignment not found or not eligible to reject."];
            }
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Rejection failed: " . $conn->error];
        }
        $stmt->close();
        break;

    case 'reset_password':
        $type = $_POST['type'] ?? '';
        if (!in_array($type, $valid_user_types)) {
            http_response_code(400);
            $response = ["success" => false, "message" => "Invalid user type"];
            break;
        }
        $table = $type === 'partner' ? 'partners' : 'users';
        if (!tableExists($conn, $table)) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table '$table' not found"];
            break;
        }
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        if (!$email || !$password) {
            $response = ["success" => false, "errors" => ['email' => !$email ? 'Email is required' : '', 'password' => !$password ? 'Password is required' : '']];
            break;
        }
        $sql = "SELECT id FROM $table WHERE email = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $response = ["success" => false, "errors" => ["email" => "Email not found"]];
            $stmt->close();
            break;
        }
        $user = $result->fetch_assoc();
        $stmt->close();
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $sql = "UPDATE $table SET password = ? WHERE email = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        $stmt->bind_param("ss", $hashed_password, $email);
        if ($stmt->execute()) {
            $response = ["success" => true, "message" => "Password reset successfully"];
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Password reset failed: " . $conn->error];
        }
        $stmt->close();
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
        
        $select_fields = "id, name, username, email, phone, address, photo_url";
        if ($user_type === 'partner') {
            $select_fields .= ", service_type";
        }
        
        $sql = "SELECT $select_fields FROM $table WHERE id = ?";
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
            if ($user_type !== 'partner' && !isset($user_data['service_type'])) {
                $user_data['service_type'] = null;
            }
            // CRITICAL: Update session service_type in case admin changed it
            if ($user_type === 'partner') {
                $effective_service = $user_data['service_type'] ?? '';
                if (empty($effective_service) || strcasecmp($effective_service, 'General') === 0) {
                    // Fallback to the most recent Approved application specialization by email
                    $email_for_lookup = $user_data['email'] ?? '';
                    if (!empty($email_for_lookup) && tableExists($conn, 'partner_applications')) {
                        $sql_app = "SELECT service_type FROM partner_applications WHERE email = ? AND application_status = 'Approved' ORDER BY submitted_at DESC LIMIT 1";
                        $stmt_app = $conn->prepare($sql_app);
                        if ($stmt_app) {
                            $stmt_app->bind_param("s", $email_for_lookup);
                            $stmt_app->execute();
                            $res_app = $stmt_app->get_result();
                            $app_row = $res_app->fetch_assoc();
                            $stmt_app->close();
                            if ($app_row && !empty($app_row['service_type'])) {
                                $effective_service = $app_row['service_type'];
                            }
                        }
                    }
                }
                // Persist effective service type to session and response
                $_SESSION['service_type'] = $effective_service ?: 'General';
                $user_data['service_type'] = $_SESSION['service_type'];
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
        $service_type = $_POST['service_type'] ?? null; 
        
        if (!$name || !$username || !$email) {
            $response = ["success" => false, "errors" => ['name' => !$name ? 'Name is required' : '', 'username' => !$username ? 'Username is required' : '', 'email' => !$email ? 'Email is required' : '']];
            break;
        }
        $sql = "SELECT id FROM $table WHERE (email = ? OR username = ?) AND id != ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        $stmt->bind_param("ssi", $email, $username, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $response = ["success" => false, "errors" => ['email' => 'Email or username already exists', 'username' => 'Email or username already exists']];
            $stmt->close();
            break;
        }
        $stmt->close();
        
        $sql = "UPDATE $table SET name = ?, username = ?, email = ?, phone = ?, address = ?";
        $params_types = "sssss";
        $params_values = [$name, $username, $email, $phone, $address];
        
        if (!empty($photo_url)) {
            $sql .= ", photo_url = ?";
            $params_types .= "s";
            $params_values[] = $photo_url;
        }
        
        // Partners cannot change service_type via profile update; specialization is controlled by admin/approval
        
        $sql .= " WHERE id = ?";
        $params_types .= "i";
        $params_values[] = $user_id;
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        bind_param_dynamic($stmt, $params_types, $params_values);
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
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
        
        if ($user_type === 'partner') {
            // Show assigned bookings, plus unassigned bookings matching partner's specialization
            // 1) Determine effective specialization (from session or DB fallback)
            $partner_service_type = $_SESSION['service_type'] ?? '';
            if (empty($partner_service_type) || $partner_service_type === 'General') {
                $sql_partner_type = "SELECT service_type FROM partners WHERE id = ?";
                $stmt_type = $conn->prepare($sql_partner_type);
                if ($stmt_type) {
                    $stmt_type->bind_param("i", $id);
                    $stmt_type->execute();
                    $result_type = $stmt_type->get_result();
                    $partner_data = $result_type->fetch_assoc();
                    $stmt_type->close();
                    $partner_service_type = $partner_data['service_type'] ?? '';
                    $_SESSION['service_type'] = $partner_service_type ?: ($_SESSION['service_type'] ?? '');
                }
            }

            // 2) Build service name mappings similar to get_upcoming_by_service for unassigned inclusion
            $unassigned_clause = '';
            $additional_params = [];
            $additional_types = '';
            if (!empty($partner_service_type) && strcasecmp($partner_service_type, 'General') !== 0) {
                $serviceMappings = [
                    'Photography' => ['Photography', 'Photo', 'Photographer', 'Photography Services', 'Photo Services'],
                    'Catering' => ['Catering', 'Food', 'Caterer', 'Catering Services', 'Food & Beverage', 'Food Service'],
                    'Event Management' => [
                        'Event Management', 'Event Manager', 'Event Planner', 'Event Planning', 
                        'Event Services', 'Event', 'Events', 'Event Coordination', 'Event Organizer',
                        'Full Service Event Planning', 'Corporate Events', 'Social Events',
                        'Wedding Planning', 'Conference Planning', 'Party Planning', 'Event Production'
                    ],
                    'Venue' => [
                        'Venue', 'Hall', 'Place', 'Event Venue', 'Venue Booking', 'Banquet Hall',
                        'Function Hall', 'Meeting Space', 'Event Space', 'Conference Center'
                    ],
                    'Decoration' => [
                        'Decoration', 'Floral', 'Lighting', 'Stage Decoration', 'Event Decoration',
                        'Floral Arrangements', 'Event Styling', 'Themed Decor', 'Balloon Decor',
                        'Stage Design', 'Lighting Design', 'Event Design'
                    ]
                ];

                $matchingServices = [];
                $normalizedService = strtolower(trim($partner_service_type));
                foreach ($serviceMappings as $key => $values) {
                    if (strtolower($key) === $normalizedService) {
                        $matchingServices = array_merge($matchingServices, $values);
                        break;
                    }
                }
                if (empty($matchingServices)) {
                    foreach ($serviceMappings as $key => $values) {
                        if (stripos($key, $partner_service_type) !== false || stripos($partner_service_type, $key) !== false) {
                            $matchingServices = array_merge($matchingServices, $values);
                        } else {
                            foreach ($values as $value) {
                                if (stripos($value, $partner_service_type) !== false || stripos($partner_service_type, $value) !== false) {
                                    $matchingServices[] = $value;
                                }
                            }
                        }
                    }
                }
                if (empty($matchingServices)) {
                    $matchingServices = [$partner_service_type];
                    if (stripos($partner_service_type, 'event') !== false || stripos($partner_service_type, 'management') !== false) {
                        $matchingServices = array_merge($matchingServices, [
                            'Event Management', 'Event Planning', 'Event Services', 'Event Coordinator'
                        ]);
                    }
                }
                $matchingServices = array_values(array_unique($matchingServices));

                // Build IN clause for UPPER(service_name)
                $placeholders = implode(',', array_fill(0, count($matchingServices), 'UPPER(?)'));
                $unassigned_clause = " OR (partner_id IS NULL AND UPPER(service_name) IN (" . $placeholders . "))";
                $additional_params = $matchingServices;
                $additional_types = str_repeat('s', count($matchingServices));
            }

            // 3) Final query: assigned to me OR unassigned matching my specialization aliases
            if (!columnExists($conn, 'service_bookings', 'notes')) {
                $sql = "SELECT id, event_type, booking_date, service_name, location, status, cost, contact_phone 
                        FROM service_bookings 
                        WHERE partner_id = ?" . $unassigned_clause . " 
                        ORDER BY booking_date DESC";
            } else {
                $sql = "SELECT id, event_type, booking_date, service_name, location, status, cost, contact_phone, notes 
                        FROM service_bookings 
                        WHERE partner_id = ?" . $unassigned_clause . " 
                        ORDER BY booking_date DESC";
            }

            $params = array_merge([$id], $additional_params);
            $bind_param = 'i' . $additional_types;
        } else {
            // Regular users fetch their own bookings (no specialization filter)
            if (!columnExists($conn, 'service_bookings', 'notes')) {
                $sql = "SELECT id, event_type, booking_date, service_name, location, status, cost, contact_phone FROM service_bookings WHERE user_id = ? ORDER BY booking_date DESC";
            } else {
                $sql = "SELECT id, event_type, booking_date, service_name, location, status, cost, contact_phone, notes FROM service_bookings WHERE user_id = ? ORDER BY booking_date DESC";
            }
            $bind_param = "i";
            $params = [$id];
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("get_bookings: Prepare failed: " . $conn->error . " | Query: " . $sql . " at " . date('Y-m-d H:i:s'));
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        
        // Dynamically bind parameters 
        bind_param_dynamic($stmt, $bind_param, $params);
        
        $stmt->execute();
        $result = $stmt->get_result();
        $bookings = [];
        while ($row = $result->fetch_assoc()) {
            $row['cost'] = floatval($row['cost']); 
            $bookings[] = $row;
        }
        $stmt->close();
        $response = ["success" => true, "bookings" => $bookings];
        break;

    case 'get_upcoming_by_service':
        if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'partner') {
            $response = ["success" => false, "message" => "Unauthorized access."];
            break;
        }
        if (!tableExists($conn, 'service_bookings')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'service_bookings' not found"];
            break;
        }
        
        // Get the partner's service type and normalize it
        $service = trim($_SESSION['service_type'] ?? '');
        if (empty($service) || strcasecmp($service, 'General') === 0) {
            $response = ["success" => true, "bookings" => []];
            break;
        }

        // Enhanced service mappings with more variations and aliases
        $serviceMappings = [
            'Photography' => ['Photography', 'Photo', 'Photographer', 'Photography Services', 'Photo Services'],
            'Catering' => ['Catering', 'Food', 'Caterer', 'Catering Services', 'Food & Beverage', 'Food Service'],
            'Event Management' => [
                'Event Management', 'Event Manager', 'Event Planner', 'Event Planning', 
                'Event Services', 'Event', 'Events', 'Event Coordination', 'Event Organizer',
                'Full Service Event Planning', 'Corporate Events', 'Social Events',
                'Wedding Planning', 'Conference Planning', 'Party Planning', 'Event Production'
            ],
            'Venue' => [
                'Venue', 'Hall', 'Place', 'Event Venue', 'Venue Booking', 'Banquet Hall',
                'Function Hall', 'Meeting Space', 'Event Space', 'Conference Center'
            ],
            'Decoration' => [
                'Decoration', 'Floral', 'Lighting', 'Stage Decoration', 'Event Decoration',
                'Floral Arrangements', 'Event Styling', 'Themed Decor', 'Balloon Decor',
                'Stage Design', 'Lighting Design', 'Event Design'
            ]
        ];

        // Add debug logging
        error_log("Partner service type: " . $service);
        error_log("Available service mappings: " . implode(", ", array_keys($serviceMappings)));

        // Find the matching service names for the partner's service type
        $matchingServices = [];
        
        // 1. First try exact case-insensitive match with service type
        $normalizedService = strtolower(trim($service));
        foreach ($serviceMappings as $key => $values) {
            if (strtolower($key) === $normalizedService) {
                $matchingServices = array_merge($matchingServices, $values);
                error_log("Exact match found for service: " . $key);
                break;
            }
        }

        // 2. If no exact match, try partial matching
        if (empty($matchingServices)) {
            foreach ($serviceMappings as $key => $values) {
                // Check if service type contains any keyword or vice versa
                if (stripos($key, $service) !== false || stripos($service, $key) !== false) {
                    $matchingServices = array_merge($matchingServices, $values);
                    error_log("Partial match found for service: " . $key);
                } else {
                    // Check individual values in the mapping
                    foreach ($values as $value) {
                        if (stripos($value, $service) !== false || stripos($service, $value) !== false) {
                            $matchingServices[] = $value;
                            error_log("Value match found: " . $value);
                        }
                    }
                }
            }
        }
        
        // 3. If still no matches, use the original service name and common variations
        if (empty($matchingServices)) {
            $matchingServices = [$service];
            // Add common variations based on the service type
            if (stripos($service, 'event') !== false || stripos($service, 'management') !== false) {
                $matchingServices = array_merge($matchingServices, [
                    'Event Management', 'Event Planning', 'Event Services', 'Event Coordinator'
                ]);
            }
        }
        
        // Ensure we have unique values and reset array keys
        $matchingServices = array_values(array_unique($matchingServices));
        
        // Debug log the final matching services
        error_log("Final matching services for '$service': " . implode(", ", $matchingServices));

        // Prepare the SQL query with placeholders
        $placeholders = rtrim(str_repeat('?,', count($matchingServices)), ',');
        
        $sql = "SELECT id, event_type, booking_date, service_name, location, status, cost, contact_phone 
                FROM service_bookings 
                WHERE UPPER(service_name) IN (" . str_repeat('UPPER(?),', count($matchingServices) - 1) . "UPPER(?)) 
                AND booking_date >= CURDATE() 
                AND status <> 'Completed' 
                ORDER BY booking_date ASC";
                
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed: " . $conn->error];
            break;
        }
        
        // Bind parameters dynamically
        $types = str_repeat('s', count($matchingServices));
        $stmt->bind_param($types, ...$matchingServices);
        
        if (!$stmt->execute()) {
            $response = ["success" => false, "message" => "Query execution failed: " . $stmt->error];
            $stmt->close();
            break;
        }
        
        $result = $stmt->get_result();
        $bookings = [];
        while ($row = $result->fetch_assoc()) {
            $row['cost'] = floatval($row['cost']);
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

        $valid_statuses = ['Pending', 'Confirmed', 'In Progress', 'Completed', 'Rejected'];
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
                $response = ["success" => true, "id" => $assignment_id, "message" => "Assignment status updated to " . $status . "."];
            } else {
                $response = ["success" => false, "message" => "Assignment not found, unauthorized, or no change made."];
            }
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Status update failed: " . $conn->error];
        }
        $stmt->close();
        break;

    case 'book_service':
        if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
            $response = ["success" => false, "message" => "User not logged in."];
            break;
        }
        $user_id = (int)$_SESSION['user_id'];
        $event = $_POST['event'] ?? '';
        $date = $_POST['date'] ?? '';
        $service = $_POST['service'] ?? '';
        $location = $_POST['location'] ?? '';
        $cost = isset($_POST['cost']) ? (double)$_POST['cost'] : 0.00;
        $contact_phone = $_POST['contact_phone'] ?? '';

        if (!$event || !$date || !$service || !$location || $cost <= 0) {
            $response = ["success" => false, "message" => "Missing core booking details or invalid cost."];
            break;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            $response = ["success" => false, "message" => "Invalid date format. Use YYYY-MM-DD."];
            break;
        }
        if (!tableExists($conn, 'service_bookings')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'service_bookings' not found"];
            break;
        }
        
        $sql = "INSERT INTO service_bookings (user_id, event_type, booking_date, service_name, location, status, cost, contact_phone, partner_id) VALUES (?, ?, ?, ?, ?, 'Pending', ?, ?, NULL)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed: " . $conn->error];
            break;
        }
        
        $params = [$user_id, $event, $date, $service, $location, $cost, $contact_phone];
        $types = "issssds";
        
        bind_param_dynamic($stmt, $types, $params);
        
        if ($stmt->execute()) {
            $insertId = $conn->insert_id;
            $response = ["success" => true, "id" => $insertId, "message" => "Booking created successfully."];
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Booking creation failed: " . $conn->error];
        }
        $stmt->close();
        break;

    case 'update_booking':
        if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
            $response = ["success" => false, "message" => "User not logged in."];
            break;
        }
        $user_id = (int)$_SESSION['user_id'];
        $booking_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $event = $_POST['event'] ?? '';
        $date = $_POST['date'] ?? '';
        $service = $_POST['service'] ?? '';
        $location = $_POST['location'] ?? '';
        $cost = isset($_POST['cost']) ? (double)$_POST['cost'] : 0.00;
        $contact_phone = $_POST['contact_phone'] ?? '';
        if (!$booking_id || !$event || !$date || !$service || !$location || $cost <= 0) {
            $response = ["success" => false, "message" => "Missing core booking details or invalid booking ID/cost."];
            break;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            $response = ["success" => false, "message" => "Invalid date format. Use YYYY-MM-DD."];
            break;
        }
        $today = date('Y-m-d');
        if ($date < $today) {
            $response = ["success" => false, "message" => "Booking date must be today or in the future."];
            break;
        }
        if (!tableExists($conn, 'service_bookings')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'service_bookings' not found"];
            break;
        }
        $sql = "SELECT id FROM service_bookings WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        $stmt->bind_param("ii", $booking_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $response = ["success" => false, "message" => "Booking not found or unauthorized"];
            $stmt->close();
            break;
        }
        $stmt->close();
        $sql = "UPDATE service_bookings SET event_type = ?, booking_date = ?, service_name = ?, location = ?, cost = ?, contact_phone = ? WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Query preparation failed"];
            break;
        }
        bind_param_dynamic($stmt, "ssssdsii", [$event, $date, $service, $location, $cost, $contact_phone, $booking_id, $user_id]);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $response = ["success" => true, "id" => $booking_id, "message" => "Booking updated successfully."];
            } else {
                $response = ["success" => false, "message" => "No changes made to the booking."];
            }
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Booking update failed: " . $conn->error];
        }
        $stmt->close();
        break;

    case 'cancel_booking':
        if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
            $response = ["success" => false, "message" => "User not logged in."];
            break;
        }
        $user_id = (int)$_SESSION['user_id'];
        $booking_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if (!$booking_id) {
            $response = ["success" => false, "message" => "Missing booking ID."];
            break;
        }
        if (!tableExists($conn, 'service_bookings')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'service_bookings' not found"];
            break;
        }
        $sql = "UPDATE service_bookings SET status = 'Cancelled' WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) { http_response_code(500); $response = ["success" => false, "message" => "Query preparation failed"]; break; }
        $stmt->bind_param("ii", $booking_id, $user_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $response = ["success" => true, "id" => $booking_id, "message" => "Booking cancelled."];
            } else {
                $response = ["success" => false, "message" => "Booking not found or not authorized to cancel."];
            }
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Cancellation failed: " . $conn->error];
        }
        $stmt->close();
        break;

    case 'delete_booking':
        if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
            $response = ["success" => false, "message" => "User not logged in."];
            break;
        }
        $user_id = (int)$_SESSION['user_id'];
        $booking_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if (!$booking_id) {
            $response = ["success" => false, "message" => "Missing booking ID."];
            break;
        }
        if (!tableExists($conn, 'service_bookings')) {
            http_response_code(500);
            $response = ["success" => false, "message" => "Database table 'service_bookings' not found"];
            break;
        }
        // Only allow delete if already cancelled
        $sql = "DELETE FROM service_bookings WHERE id = ? AND user_id = ? AND status = 'Cancelled'";
        $stmt = $conn->prepare($sql);
        if (!$stmt) { http_response_code(500); $response = ["success" => false, "message" => "Query preparation failed"]; break; }
        $stmt->bind_param("ii", $booking_id, $user_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $response = ["success" => true, "id" => $booking_id, "message" => "Booking deleted."];
            } else {
                $response = ["success" => false, "message" => "Booking not found, not cancelled, or not authorized to delete."];
            }
        } else {
            http_response_code(500);
            $response = ["success" => false, "message" => "Deletion failed: " . $conn->error];
        }
        $stmt->close();
        break;

    default:
        http_response_code(400);
        $response = ["success" => false, "message" => "Invalid action requested."];
        break;
}

ob_clean(); 
echo json_encode($response);
$conn->close();
die();
// NO CLOSING ?> TAG!