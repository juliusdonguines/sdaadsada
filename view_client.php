<?php
include 'db.php';

// Fetch all users (clients)
$stmt = $conn->prepare("
    SELECT 
        u.id,
        u.full_name,
        u.gmail,
        u.username,
        u.age,
        u.birthdate,
        u.created_at
    FROM users u
    ORDER BY u.created_at DESC
");
$stmt->execute();
$clients = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Example bookings fetch (adjust table/columns to your actual bookings table)
$bookings = [];
$bookingQuery = $conn->query("
    SELECT 
        b.id AS booking_id,
        u.full_name AS guest_name,
        b.created_at AS date_order,
        b.start_date,
        b.end_date,
        r.type AS room_type,
        r.name AS room_name,
        b.status
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN resources r ON b.resource_id = r.id
    ORDER BY b.created_at DESC
");
if ($bookingQuery) {
    $bookings = $bookingQuery->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Client Bookings</title>
<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
    th { background: #f5f5f5; }

    .status-booked { background: #4CAF50; color: white; padding: 5px 10px; border-radius: 20px; font-size: 12px; }
    .status-pending { background: #FFA500; color: white; padding: 5px 10px; border-radius: 20px; font-size: 12px; }
    .status-canceled { background: #F44336; color: white; padding: 5px 10px; border-radius: 20px; font-size: 12px; }
    .status-refund { background: #9C27B0; color: white; padding: 5px 10px; border-radius: 20px; font-size: 12px; }
</style>
</head>
<body>

<h1>All Guest Bookings</h1>

<p>To manage</p>
<a href="admin_guest_bookings.php">To Manage</a>
<table>
    <tr>
        <th>Guest</th>
        <th>Date Order</th>
        <th>Check In</th>
        <th>Check Out</th>
        <th>Room Type</th>
        <th>Status</th>
    </tr>
    <?php if (count($bookings) > 0): ?>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td>
                    <?php echo htmlspecialchars($b['guest_name']); ?><br>
                    <small>BKG<?php echo str_pad($b['booking_id'], 3, '0', STR_PAD_LEFT); ?></small>
                </td>
                <td><?php echo date("F j, Y g:i A", strtotime($b['date_order'])); ?></td>
                <td><?php echo date("F j, Y g:i A", strtotime($b['start_date'])); ?></td>
                <td><?php echo date("F j, Y g:i A", strtotime($b['end_date'])); ?></td>
                <td><?php echo htmlspecialchars($b['room_type'] . ' - ' . $b['room_name']); ?></td>
                <td>
                    <span class="status-<?php echo strtolower($b['status']); ?>">
                        <?php echo ucfirst($b['status']); ?>
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="6" style="text-align:center;">No bookings found.</td></tr>
    <?php endif; ?>
</table>

</body>
</html>
