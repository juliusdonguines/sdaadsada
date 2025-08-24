<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle reschedule action
if (
    isset($_GET['reschedule']) && 
    isset($_GET['type']) && 
    isset($_GET['id']) && 
    isset($_GET['start_date']) && 
    isset($_GET['end_date'])
) {
    $type = $_GET['type'];
    $id = intval($_GET['id']);
    $new_start = $_GET['start_date'];
    $new_end = $_GET['end_date'];
    $note = isset($_GET['note']) ? trim($_GET['note']) : '';

    // Validate dates
    if (strtotime($new_start) > strtotime($new_end)) {
        echo "<script>alert('Start date must be before end date'); window.history.back();</script>";
        exit();
    }

    // Update the appropriate table
    if ($type === 'reservation') {
        $stmt = $conn->prepare("UPDATE reservations SET reserve_start = ?, reserve_end = ?, admin_note = ? WHERE id = ?");
        $stmt->bind_param("sssi", $new_start, $new_end, $note, $id);
    } else if ($type === 'booking') {
        $stmt = $conn->prepare("UPDATE bookings SET start_date = ?, end_date = ?, admin_note = ? WHERE id = ?");
        $stmt->bind_param("sssi", $new_start, $new_end, $note, $id);
    }

    if ($stmt->execute()) {
        echo "<script>alert('Booking rescheduled successfully with note!'); window.location.href='" . $_SERVER['PHP_SELF'] . "';</script>";
    } else {
        echo "<script>alert('Error rescheduling booking'); window.history.back();</script>";
    }
    exit();
}

// FETCH RESERVATIONS
$reservations = $conn->query("
    SELECT 
        'reservation' AS type_entry,
        res.id AS id,
        res.resource_id,
        res.status,
        u.full_name,
        r.name AS resource_name, r.type, r.pax, r.images,
        res.reserve_start AS start_date, res.reserve_end AS end_date,
        res.time_in, res.time_out,
        res.admin_note
    FROM reservations res
    JOIN resources r ON r.id = res.resource_id
    JOIN users u ON u.id = res.user_id
");

// FETCH BOOKINGS
$bookings = $conn->query("
    SELECT 
        'booking' AS type_entry,
        b.id AS id,
        b.resource_id,
        b.status,
        u.full_name,
        r.name AS resource_name, r.type, r.pax, r.images,
        b.start_date, b.end_date,
        b.check_in AS time_in, b.check_out AS time_out,
        b.admin_note
    FROM bookings b
    JOIN resources r ON r.id = b.resource_id
    JOIN users u ON u.id = b.user_id
");

// MERGE & SORT
$entries = [];
while ($row = $reservations->fetch_assoc()) $entries[] = $row;
while ($row = $bookings->fetch_assoc()) $entries[] = $row;

usort($entries, function($a, $b) {
    return strtotime($b['start_date']) - strtotime($a['start_date']);
});
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Reservations & Bookings (Admin)</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px; }
        h1 { text-align: center; margin-bottom: 30px; }
        .container { max-width: 1100px; margin: auto; }
        .card {
            background: white; padding: 20px; border-radius: 10px;
            margin-bottom: 20px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            display: flex; gap: 20px;
        }
        .image { flex: 0 0 180px; }
        .image img {
            width: 180px; height: 120px; object-fit: cover; border-radius: 8px;
        }
        .details { flex: 1; }
        .details h3 { margin: 0 0 8px; }
        .details p { margin: 4px 0; font-size: 15px; color: #333; }
        .guest-name { font-weight: bold; font-size: 14px; color: #2e7d32; margin-bottom: 5px; }
        .type-badge { 
            display: inline-block; padding: 4px 8px; border-radius: 12px; 
            font-size: 12px; font-weight: bold; margin-bottom: 8px;
        }
        .type-reservation { background: #e3f2fd; color: #1565c0; }
        .type-booking { background: #f3e5f5; color: #7b1fa2; }
        .status-tag { display: inline-block; margin-top: 6px; padding: 5px 10px; font-size: 13px; border-radius: 5px; }
        .status-pending { background: orange; color: white; }
        .status-accepted { background: green; color: white; }
        .status-rejected { background: red; color: white; }
        .action-btn { display: inline-block; margin-top: 10px; margin-right: 10px; padding: 7px 14px; border-radius: 5px; text-decoration: none; color: white; font-size: 14px; }
        .accept-btn { background: #2e7d32; }
        .reject-btn { background: #c62828; }
        .block-btn { background: #ff6f00; }
        .block-btn:hover { background: #e65100; }
        .date-block-section { margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 5px; border-left: 4px solid #ff6f00; }
        .date-block-section h4 { margin: 0 0 10px 0; font-size: 14px; color: #333; }
        .date-range { display: flex; gap: 10px; align-items: center; margin-bottom: 10px; }
        .date-range input, .date-range textarea { padding: 5px; border: 1px solid #ddd; border-radius: 3px; font-size: 12px; }
        .date-range button { padding: 5px 10px; background: #ff6f00; color: white; border: none; border-radius: 3px; cursor: pointer; font-size: 12px; }
        .date-range button:hover { background: #e65100; }
        textarea { width: 100%; min-height: 50px; resize: vertical; }
    </style>
</head>
<body>

<h1>📋 All Reservations & Bookings</h1>
<div class="container">

<?php if (!empty($entries)): ?>
    <?php foreach ($entries as $row): 
        $imageList = array_filter(explode(",", $row['images']));
        $image = !empty($imageList) ? 'uploads/' . htmlspecialchars(trim($imageList[0])) : 'placeholder.jpg';
        $status = strtolower($row['status']); 
        $isReservation = $row['type_entry'] === 'reservation';
        $typeEmoji = $isReservation ? '📅' : '🏨';
        $typeLabel = $isReservation ? 'Reservation' : 'Booking';
    ?>
        <div class="card">
            <div class="image">
                <img src="<?php echo $image; ?>" alt="Resource">
            </div>
            <div class="details">
                <span class="type-badge type-<?php echo $row['type_entry']; ?>">
                    <?php echo $typeEmoji . ' ' . $typeLabel; ?>
                </span>
                <div class="guest-name">👤 Guest: <?php echo htmlspecialchars($row['full_name']); ?></div>
                <h3><?php echo htmlspecialchars($row['resource_name']); ?> (<?php echo htmlspecialchars($row['type']); ?>)</h3>
                <p><strong>👥 Max Pax:</strong> <?php echo $row['pax']; ?></p>
                <p><strong>📆 Start:</strong> <?php echo date('m/d/Y', strtotime($row['start_date'])); ?></p>
                <p><strong>📆 End:</strong> <?php echo date('m/d/Y', strtotime($row['end_date'])); ?></p>
                <p><strong>🕒 Time In:</strong> <?php echo htmlspecialchars($row['time_in']); ?></p>
                <?php if (!empty($row['time_out'])): ?>
                    <p><strong>🕒 Time Out:</strong> <?php echo htmlspecialchars($row['time_out']); ?></p>
                <?php endif; ?>
                <p><strong>📊 Status:</strong> 
                    <span class="status-tag status-<?php echo $status; ?>">
                        <?php echo ucfirst($status); ?>
                    </span>
                </p>

                <?php if ($status === 'pending'): ?>
                    <a href="update_reservation_status.php?id=<?php echo $row['id']; ?>&type=<?php echo $row['type_entry']; ?>&action=accepted" class="action-btn accept-btn">✅ Accept</a>
                    <a href="update_reservation_status.php?id=<?php echo $row['id']; ?>&type=<?php echo $row['type_entry']; ?>&action=rejected" class="action-btn reject-btn">❌ Reject</a>
                <?php endif; ?>
                
                <!-- Reschedule Section -->
                <div class="date-block-section">
                    <h4>📅 Reschedule This <?php echo $typeLabel; ?></h4>
                    <div class="date-range">
                        <input type="date" id="reschedule-start-<?php echo $row['id']; ?>" min="<?php echo date('Y-m-d'); ?>">
                        <input type="date" id="reschedule-end-<?php echo $row['id']; ?>" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <textarea id="reschedule-note-<?php echo $row['id']; ?>" placeholder="Enter reschedule note..."><?php echo htmlspecialchars($row['admin_note'] ?? ''); ?></textarea>
                    <button onclick="rescheduleBooking('<?php echo $row['type_entry']; ?>', <?php echo $row['id']; ?>, <?php echo $row['resource_id']; ?>)">🔄 Reschedule</button>
                    <p style="font-size: 12px; color: #666; margin: 5px 0 0 0;">
                        Current: <?php echo date('m/d/Y', strtotime($row['start_date'])); ?> to <?php echo date('m/d/Y', strtotime($row['end_date'])); ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p style="text-align:center;">❌ No reservations or bookings found.</p>
<?php endif; ?>

</div>

<script>
function rescheduleBooking(type, id, resourceId) {
    const startInput = document.getElementById('reschedule-start-' + id);
    const endInput = document.getElementById('reschedule-end-' + id);
    const noteInput = document.getElementById('reschedule-note-' + id);
    const newStartDate = startInput.value;
    const newEndDate = endInput.value;
    const note = encodeURIComponent(noteInput.value);

    if (!newStartDate || !newEndDate) {
        alert('Please select both new start and end dates');
        return;
    }
    if (newStartDate > newEndDate) {
        alert('Start date must be before end date');
        return;
    }

    const typeLabel = type === 'reservation' ? 'reservation' : 'booking';
    if (confirm('Are you sure you want to reschedule this ' + typeLabel + ' to ' + newStartDate + ' - ' + newEndDate + '?')) {
        window.location.href = '?reschedule=1&type=' + type + '&id=' + id + '&start_date=' + newStartDate + '&end_date=' + newEndDate + '&note=' + note;
    }
}
</script>

</body>
</html>