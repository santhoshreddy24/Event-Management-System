<?php
// FILE: db_connect.php (or db_connect1.php)

// Configuration details - ENSURE THESE MATCH YOUR SETUP
$servername = "localhost";
$db_username = "root"; 
$db_password = "";     
$dbname = "app_database"; 

// Create connection
$conn = new mysqli($servername, $db_username, $db_password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode(["success" => false, "message" => "Database connection failed: " . $conn->connect_error]));
}
$conn->set_charset("utf8");

// Helper function for global use across PHP files
function fetchData($conn, $sql) {
    $result = $conn->query($sql);
    $data = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    return $data;
}
?>