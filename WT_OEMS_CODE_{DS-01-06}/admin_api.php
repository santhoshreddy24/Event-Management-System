<?php
// admin_api.php - Partner Approval API

ob_start(); 
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 0); 
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');
error_reporting(E_ALL);

// Database connection details (UPDATE THESE)
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "app_database"; 

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    ob_clean(); 
    // In a real application, you would log the error, not expose it
    echo json_encode(["success" => false, "message" => "Database connection failed: " . $conn->connect_error]);
    die(); 
}
$conn->set_charset("utf8");

// Function to check if Admin is logged in (SIMULATED/PLACEHOLDER)
function isAdminLoggedIn() {
    // Replace with real session check logic in production
    return true; 
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ["success" => false, "message" => "Invalid action or request."];

if (!isAdminLoggedIn()) {
    $response = ["success" => false, "message" => "Admin session expired or unauthorized access."];
    ob_clean();
    echo json_encode($response);
    die(); 
}

switch ($action) {
    case 'get_pending_applications':
        // Added 'phone' and 'address' to the select query to ensure full data retrieval for use in 'approve_partner'
        $sql = "SELECT id, first_name, last_name, email, service_type, submitted_at, document_path, phone, address FROM partner_applications WHERE application_status = 'Pending' ORDER BY submitted_at ASC";
        $result = $conn->query($sql);
        
        if ($result === false) {
             $response = ["success" => false, "message" => "SQL Error fetching applications: " . $conn->error];
        } else {
            $applications = [];
            while ($row = $result->fetch_assoc()) {
                $applications[] = $row;
            }
            $response = ["success" => true, "applications" => $applications];
        }
        break;

    case 'approve_partner':
        $app_id = (int)($_POST['id'] ?? 0);
        
        // 1. Get Application Details
        // CRITICAL: Ensure service_type is selected for transfer to 'partners' table
        $sql_select = "SELECT first_name, last_name, email, phone, address, service_type FROM partner_applications WHERE id = ? AND application_status = 'Pending'";
        $stmt = $conn->prepare($sql_select);
        
        if (!$stmt) {
             $response = ["success" => false, "message" => "Query prep failed (SELECT): " . $conn->error]; break;
        }
        
        $stmt->bind_param("i", $app_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $app_data = $result->fetch_assoc();
        $stmt->close();

        if (!$app_data) {
            $response = ["success" => false, "message" => "Application not found or already processed."];
            break;
        }

        // 2. Check for Existing Partner by Email
        $sql_email_check = "SELECT id FROM partners WHERE email = ?";
        $stmt_email = $conn->prepare($sql_email_check);
        $stmt_email->bind_param("s", $app_data['email']);
        $stmt_email->execute();
        $result_email = $stmt_email->get_result();
        $stmt_email->close();

        if ($result_email->num_rows > 0) {
            // Existing partner found: just update the application status
            $sql_update = "UPDATE partner_applications SET application_status = 'Approved' WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            if ($stmt_update) {
                $stmt_update->bind_param("i", $app_id);
                if ($stmt_update->execute()) {
                    $response = [
                        "success" => true,
                        "message" => "Existing partner found with email: **{$app_data['email']}**. Application approved."
                    ];
                } else {
                    $response = ["success" => false, "message" => "Failed to approve application: " . $conn->error];
                }
                $stmt_update->close();
            } else {
                $response = ["success" => false, "message" => "Query prep failed (APPROVE existing application): " . $conn->error];
            }
            break;
        }
        
        // 3. Create Unique Username
        $full_name = trim($app_data['first_name'] . ' ' . $app_data['last_name']);
        // Remove special chars and use email prefix for username base
        $base_username = preg_replace("/[^a-zA-Z0-9]/", "", explode('@', $app_data['email'])[0]); 
        $max_retries = 5; 
        $username_is_unique = false;
        $username = $base_username;

        for ($i = 0; $i < $max_retries; $i++) {
            $current_username = $base_username . ($i > 0 ? rand(10, 99) : ''); 
            
            $sql_user_check = "SELECT id FROM partners WHERE username = ?";
            $stmt_user = $conn->prepare($sql_user_check);
            $stmt_user->bind_param("s", $current_username);
            $stmt_user->execute();
            $result_user = $stmt_user->get_result();
            $stmt_user->close();
            
            if ($result_user->num_rows === 0) {
                $username = $current_username;
                $username_is_unique = true;
                break;
            }
        }
        
        if (!$username_is_unique) {
             $response = ["success" => false, "message" => "Failed to generate a unique username after $max_retries attempts. Please try again."];
             break;
        }

        // 4. Generate Temp Password and Hash
        $temp_password = "Shata" . substr(md5(rand()), 0, 5); 
        $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
        
        // 5. CRITICAL INSERT STEP: Insert into partners table, including service_type and a default 'Active' status
        $sql_insert = "INSERT INTO partners (name, username, email, phone, address, service_type, password, status) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')";
        $stmt = $conn->prepare($sql_insert);
        
        if ($stmt) {
            // Bind service_type from $app_data
            $stmt->bind_param("sssssss", $full_name, $username, $app_data['email'], $app_data['phone'], $app_data['address'], $app_data['service_type'], $hashed_password);
            
            if ($stmt->execute()) {
                // 6. Update Application Status
                $sql_update_app = "UPDATE partner_applications SET application_status = 'Approved' WHERE id = ?";
                $stmt_update_app = $conn->prepare($sql_update_app);
                $stmt_update_app->bind_param("i", $app_id);
                $stmt_update_app->execute();
                $stmt_update_app->close();
                
                $response = [
                    "success" => true, 
                    "message" => "Partner **{$full_name}** approved for service **{$app_data['service_type']}**! <br>Username: **{$username}** <br>Temporary Password: **{$temp_password}**. <br>Partner can now log in."
                ];
            } else {
                $response = [
                    "success" => false, 
                    "message" => "SQL INSERT Failed. Check 'partners' table columns/constraints: " . $conn->error
                ];
            }
            $stmt->close();
        } else {
            $response = ["success" => false, "message" => "Query preparation failed (INSERT): " . $conn->error];
        }
        break;

    case 'reject_partner':
        $app_id = (int)($_POST['id'] ?? 0);
        $sql_update = "UPDATE partner_applications SET application_status = 'Rejected' WHERE id = ?";
        $stmt = $conn->prepare($sql_update);
        if ($stmt) {
            $stmt->bind_param("i", $app_id);
            if ($stmt->execute()) {
                $response = ["success" => true, "message" => "Application ID {$app_id} rejected successfully."];
            } else {
                $response = ["success" => false, "message" => "Failed to reject application: " . $conn->error];
            }
            $stmt->close();
        } else {
            $response = ["success" => false, "message" => "Query preparation failed (REJECT): " . $conn->error];
        }
        break;
        
    default:
        error_log("Invalid action requested: " . $action . " at " . date('Y-m-d H:i:s'));
        http_response_code(400);
        $response = ["success" => false, "message" => "Invalid action requested."];
        break;
}

// FINAL OUTPUT
ob_clean(); 
echo json_encode($response);
$conn->close();
die();
// NO CLOSING ?> TAG!