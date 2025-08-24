<?php
include 'db.php';

$id = $_GET['id'] ?? 0;
$action = $_GET['action'] ?? '';
$type = $_GET['type'] ?? '';

if (!in_array($action, ['accepted', 'rejected']) || !in_array($type, ['reservation', 'booking'])) {
    exit("Invalid request.");
}

$table = ($type === 'reservation') ? 'reservations' : 'bookings';

$stmt = $conn->prepare("UPDATE $table SET status = ? WHERE id = ?");
$stmt->bind_param("si", $action, $id);
$stmt->execute();

header("Location: admin_guest_bookings.php");
exit();
