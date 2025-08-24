<?php
session_start();
include 'db.php';

// Check if booking ID is provided
if (!isset($_GET['id'])) {
    die("Booking ID is missing.");
}

$booking_id = intval($_GET['id']);
$message = "";

// Handle form submission to update payment status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_status = $_POST['payment_status'];

    $stmt = $conn->prepare("UPDATE bookings SET payment_status = ? WHERE id = ?");
    $stmt->bind_param("si", $payment_status, $booking_id);

    if ($stmt->execute()) {
        $message = "Payment status updated successfully!";
    } else {
        $message = "Error updating payment status.";
    }
    $stmt->close();
}

// Fetch booking details
$stmt = $conn->prepare("
    SELECT b.id, b.start_date, b.end_date, b.status, b.payment_status, r.name AS resource_name
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    WHERE b.id = ?
");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();
$stmt->close();

if (!$booking) {
    die("Booking not found.");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Update Payment</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 500px; margin: auto; border: 1px solid #ccc; padding: 20px; border-radius: 8px; }
        label { display: block; margin-top: 10px; }
        select, input[type="submit"] { padding: 8px; width: 100%; margin-top: 5px; }
        .message { margin-top: 10px; color: green; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <h2>Update Payment Status</h2>
    <?php if ($message) echo "<div class='message'>$message</div>"; ?>
    
    <p><strong>Resource:</strong> <?= htmlspecialchars($booking['resource_name']) ?></p>
    <p><strong>Booking Dates:</strong> <?= htmlspecialchars($booking['start_date']) ?> to <?= htmlspecialchars($booking['end_date']) ?></p>
    <p><strong>Current Status:</strong> <?= htmlspecialchars($booking['status']) ?></p>
    <p><strong>Current Payment Status:</strong> <?= htmlspecialchars($booking['payment_status']) ?></p>

    <form method="post">
        <label>Payment Status:</label>
        <select name="payment_status" required>
            <option value="Pending" <?= $booking['payment_status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
            <option value="Paid" <?= $booking['payment_status'] == 'Paid' ? 'selected' : '' ?>>Paid</option>
            <option value="Cancelled" <?= $booking['payment_status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>
        <input type="submit" value="Update Payment">
    </form>
</div>
</body>
</html>
