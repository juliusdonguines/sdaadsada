<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Collect data
$user_id = $_SESSION['user_id'];
$resource_id = $_POST['resource_id'] ?? null;
$start_date = $_POST['start_date'] ?? '';
$end_date = $_POST['end_date'] ?? '';
$check_in = $_POST['check_in'] ?? '';
$check_out = $_POST['check_out'] ?? '';

// Simple validation
if (!$resource_id || !$start_date || !$end_date || !$check_in || !$check_out) {
    die("Missing required data. Please go back and try again.");
}

// DEBUG: You can remove this after testing
// echo "START: $start_date | END: $end_date | IN: $check_in | OUT: $check_out";
// exit;

// Prepare and execute insert
$stmt = $conn->prepare("
    INSERT INTO bookings (
        user_id, resource_id, start_date, end_date,
        check_in, check_out, created_at, status, booking_type
    ) VALUES (?, ?, ?, ?, ?, ?, NOW(), 'pending', 'book')
");

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("iissss", $user_id, $resource_id, $start_date, $end_date, $check_in, $check_out);

if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}

$stmt->close();

// Redirect
header("Location: home.php");
exit();
