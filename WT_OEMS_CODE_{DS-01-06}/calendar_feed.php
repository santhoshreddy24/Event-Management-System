<?php
// calendar_feed.php
include 'db_connect.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'partner') {
    echo json_encode(['error' => 'Authentication required']);
    exit();
}

$partner_id = $_SESSION['user_id'];

// Fetch only CONFIRMED/ACCEPTED bookings for the calendar
$sql = "
    SELECT 
        ur.event_date, ur.location, ur.service_type 
    FROM 
        user_requests ur
    INNER JOIN 
        request_bids rb ON ur.request_id = rb.request_id
    WHERE 
        rb.partner_id = $partner_id AND 
        rb.bid_status = 'Accepted' AND
        ur.request_status = 'Accepted'
";

$result = $conn->query($sql);
$events = [];

if ($result) {
    while ($booking = $result->fetch_assoc()) {
        $events[] = [
            'title' => $booking['service_type'] . ' - ' . $booking['location'],
            'start' => $booking['event_date'], // ISO format required by FullCalendar
            'allDay' => false,
            'color' => '#28a745'
        ];
    }
}

echo json_encode($events);
$conn->close();
?>