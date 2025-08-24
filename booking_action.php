<?php
session_start();
include 'db.php';

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}

// Validate required inputs
if (!isset($_POST['booking_id']) || !isset($_POST['action'])) {
    die("Invalid request.");
}

$booking_id = intval($_POST['booking_id']);
$action = $_POST['action'];

// Make sure booking exists
$check = $conn->prepare("SELECT id FROM bookings WHERE id = ?");
$check->bind_param("i", $booking_id);
$check->execute();
$check_result = $check->get_result();

if ($check_result->num_rows === 0) {
    die("Booking not found.");
}
$check->close();

if ($action === 'accept') {
    $stmt = $conn->prepare("UPDATE bookings SET status = 'Accepted' WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $stmt->close();
    echo "Booking accepted.";

} elseif ($action === 'reject') {
    $stmt = $conn->prepare("UPDATE bookings SET status = 'Rejected' WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $stmt->close();
    echo "Booking rejected.";

} elseif ($action === 'reschedule') {
    if (!isset($_POST['new_date']) || !isset($_POST['new_time'])) {
        die("Missing new date or time for reschedule.");
    }
    $new_date = $_POST['new_date'];
    $new_time = $_POST['new_time'];

    $stmt = $conn->prepare("UPDATE bookings SET status = 'Rescheduled', start_date = ?, start_time = ? WHERE id = ?");
    $stmt->bind_param("ssi", $new_date, $new_time, $booking_id);
    $stmt->execute();
    $stmt->close();
    echo "Booking rescheduled.";

} else {
    die("Invalid action.");
}

$conn->close();
?>
