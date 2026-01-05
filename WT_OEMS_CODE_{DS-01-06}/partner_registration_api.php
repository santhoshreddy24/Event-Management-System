<?php
// partner_registration_api.php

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
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    die();
}
$conn->set_charset("utf8");

$upload_dir = 'partner_documents/'; 
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0777, true)) {
        error_log("Failed to create directory: " . $upload_dir);
    }
}

$action = $_POST['action'] ?? '';
$response = ["success" => false, "message" => "Invalid action or request."];

if ($action === 'register_partner') {
    $firstName = $_POST['firstName'] ?? '';
    $lastName = $_POST['lastName'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $serviceType = $_POST['serviceType'] ?? ''; // This is the 'Service Specification' from the form
    $documentFile = $_FILES['documentFile'] ?? null;
    $documentPath = null;

    if (!$firstName || !$lastName || !$email || !$phone || !$serviceType || !$documentFile) {
        $response = ["success" => false, "message" => "Missing required fields and supporting document."];
    } else {

        // 1. Check if a partner account already exists for this email
        $sql_partner_exists = "SELECT id FROM partners WHERE email = ? LIMIT 1";
        $stmt_partner_exists = $conn->prepare($sql_partner_exists);
        $stmt_partner_exists->bind_param("s", $email);
        $stmt_partner_exists->execute();
        $res_partner_exists = $stmt_partner_exists->get_result();
        $stmt_partner_exists->close();

        // If a partner account exists, allow submitting/updating an application.
        // This form is used by existing partners to apply for specialization approval.
        // Proceed to check for pending application and handle upload either way.
        {
            // 2. Check for an existing pending application
            $sql_pending = "SELECT id, document_path FROM partner_applications WHERE email = ? AND application_status = 'Pending' LIMIT 1";
            $stmt_pending = $conn->prepare($sql_pending);
            $stmt_pending->bind_param("s", $email);
            $stmt_pending->execute();
            $res_pending = $stmt_pending->get_result();
            $existing_pending = $res_pending ? $res_pending->fetch_assoc() : null;
            $stmt_pending->close();

            // 3. Handle file upload (required for both insert and update)
            $upload_success = false;
            if ($documentFile && $documentFile['error'] === UPLOAD_ERR_OK) {
                $file_ext = pathinfo($documentFile['name'], PATHINFO_EXTENSION);
                $new_file_name = uniqid('doc_') . '.' . $file_ext;
                $destination = $upload_dir . $new_file_name;
                if (move_uploaded_file($documentFile['tmp_name'], $destination)) {
                    $documentPath = $destination;
                    $upload_success = true;
                } else {
                    $response = ["success" => false, "message" => "File upload failed on the server."];
                }
            } else if ($documentFile) {
                $response = ["success" => false, "message" => "File upload error (Code: " . $documentFile['error'] . ")."];
            }

            if ($upload_success) {
                if ($existing_pending) {
                    // 4a. Update existing pending application (replace document and details)
                    $pending_id = (int)$existing_pending['id'];
                    $old_doc = $existing_pending['document_path'] ?? null;
                    $sql_update = "UPDATE partner_applications
                                   SET first_name = ?, last_name = ?, phone = ?, address = ?, service_type = ?, document_path = ?, application_status = 'Pending'
                                   WHERE id = ?";
                    $stmt_update = $conn->prepare($sql_update);
                    if ($stmt_update) {
                        $stmt_update->bind_param("ssssssi", $firstName, $lastName, $phone, $address, $serviceType, $documentPath, $pending_id);
                        if ($stmt_update->execute()) {
                            if (!empty($old_doc) && file_exists($old_doc)) { @unlink($old_doc); }
                            $response = ["success" => true, "message" => "Your existing pending application has been updated successfully."];
                        } else {
                            if ($documentPath && file_exists($documentPath)) { @unlink($documentPath); }
                            $response = ["success" => false, "message" => "Failed to update existing application: " . $conn->error];
                        }
                        $stmt_update->close();
                    } else {
                        if ($documentPath && file_exists($documentPath)) { @unlink($documentPath); }
                        $response = ["success" => false, "message" => "Query preparation failed: " . $conn->error];
                    }
                } else {
                    // 4b. Insert new pending application
                    $sql_insert = "INSERT INTO partner_applications (first_name, last_name, email, phone, address, service_type, document_path, application_status) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')";
                    $stmt_insert = $conn->prepare($sql_insert);
                    if ($stmt_insert) {
                        $stmt_insert->bind_param("sssssss", $firstName, $lastName, $email, $phone, $address, $serviceType, $documentPath);
                        if ($stmt_insert->execute()) {
                            $response = ["success" => true, "message" => "Application submitted successfully! It is now pending admin approval."];
                        } else {
                            if ($documentPath && file_exists($documentPath)) { @unlink($documentPath); }
                            $response = ["success" => false, "message" => "Database insert failed: " . $conn->error];
                        }
                        $stmt_insert->close();
                    } else {
                        if ($documentPath && file_exists($documentPath)) { @unlink($documentPath); }
                        $response = ["success" => false, "message" => "Query preparation failed: " . $conn->error];
                    }
                }
            }
        }
    }
}

ob_clean(); 
echo json_encode($response);
$conn->close();
die();
// NO CLOSING ?> TAG!