<?php
// contact.php
// This file handles form submissions from the Contact section in dashboard11.php

// Database credentials - ENSURE THESE MATCH YOUR SETUP
$servername = "localhost";
$username = "root"; 
$password = "";     
$dbname = "app_database"; 

// Create database connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $first_name = $_POST['first_name'] ?? null;
    $last_name = $_POST['last_name'] ?? null;
    $mobile_no = $_POST['mobile_no'] ?? null;
    $email = $_POST['email'] ?? null;
    $message = $_POST['message'] ?? null;

    if ($first_name && $last_name && $mobile_no && $email && $message) {
        // Prepare SQL statement to prevent SQL Injection
        $stmt = $conn->prepare("INSERT INTO contacts (first_name, last_name, mobile_no, email, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $first_name, $last_name, $mobile_no, $email, $message);

        if ($stmt->execute()) {
            // Success: Display alert and redirect back to the contact section
            echo "<script>alert('Message sent successfully! We will contact you soon.'); window.location.href='dashboard11.php#contact';</script>";
        } else {
            // Error
            error_log("Contact form insertion failed: " . $conn->error);
            echo "<script>alert('Failed to send message. Please try again later.'); window.location.href='dashboard11.php#contact';</script>";
        }
        $stmt->close();
    } else {
        // Missing fields
        echo "<script>alert('All contact fields are required.'); window.location.href='dashboard11.php#contact';</script>";
    }
} else {
    // Not a POST request
    header("Location: dashboard11.php");
}

$conn->close();
?>