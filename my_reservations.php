<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Auto-move past reservations to bookings table
// This includes rescheduled reservations where the new date has already passed
$current_datetime = date('Y-m-d H:i:s');

// First, get all accepted or rescheduled reservations where the end date has passed
$move_stmt = $conn->prepare("
    SELECT res.*, r.price 
    FROM reservations res
    JOIN resources r ON r.id = res.resource_id
    WHERE res.user_id = ? 
    AND res.status IN ('accepted', 'rescheduled')
    AND res.reserve_end < ?
");
$move_stmt->bind_param("is", $user_id, $current_datetime);
$move_stmt->execute();
$past_reservations = $move_stmt->get_result();

// Move each past reservation to bookings table
while ($reservation = $past_reservations->fetch_assoc()) {
    // Insert into bookings table
    $insert_booking = $conn->prepare("
        INSERT INTO bookings (
            user_id, resource_id, start_date, end_date, 
            check_in, check_out, status, created_at, 
            admin_note, original_start_date, original_end_date, price
        ) VALUES (?, ?, ?, ?, ?, ?, 'accepted', ?, ?, ?, ?, ?)
    ");
    
    // Determine the status for the booking
    $booking_status = ($reservation['status'] === 'rescheduled') ? 'accepted' : 'accepted';
    
    // Convert reservation dates to booking format
    $start_date = date('Y-m-d', strtotime($reservation['reserve_start']));
    $end_date = date('Y-m-d', strtotime($reservation['reserve_end']));
    $check_in_time = date('H:i:s', strtotime($reservation['time_in'] ?: $reservation['reserve_start']));
    $check_out_time = date('H:i:s', strtotime($reservation['time_out'] ?: $reservation['reserve_end']));
    
    // Handle original dates for rescheduled reservations
    $original_start = null;
    $original_end = null;
    $admin_note = $reservation['admin_note'];
    
    if ($reservation['status'] === 'rescheduled') {
        // For rescheduled reservations, we need to get original dates if available
        // Since we don't have them in current structure, we'll note it was rescheduled
        if (empty($admin_note)) {
            $admin_note = "This booking was rescheduled from an earlier date.";
        } else {
            $admin_note = "RESCHEDULED: " . $admin_note;
        }
    }
    
    $insert_booking->bind_param("iisssssssssd", 
        $reservation['user_id'],
        $reservation['resource_id'],
        $start_date,
        $end_date,
        $check_in_time,
        $check_out_time,
        $reservation['created_at'],
        $admin_note,
        $original_start,
        $original_end,
        $reservation['price']
    );
    
    if ($insert_booking->execute()) {
        // Delete from reservations table after successful move
        $delete_reservation = $conn->prepare("DELETE FROM reservations WHERE id = ?");
        $delete_reservation->bind_param("i", $reservation['id']);
        $delete_reservation->execute();
        $delete_reservation->close();
    }
    
    $insert_booking->close();
}

$move_stmt->close();

// Now fetch remaining reservations (future ones and pending/rejected/cancelled ones)
$stmt = $conn->prepare("
    SELECT r.name AS resource_name, r.type, r.pax, r.images,
           res.reserve_start, res.reserve_end, res.time_in, res.time_out, res.status,
           res.admin_note, res.id, res.created_at,
           res.original_start, res.original_end
    FROM reservations res
    JOIN resources r ON r.id = res.resource_id
    WHERE res.user_id = ?
    ORDER BY res.reserve_start DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Reservations</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #f8fffe 0%, #e8f5e8 100%);
            min-height: 100vh;
            padding: 20px;
            line-height: 1.6;
        }

        .page-header {
            max-width: 1000px;
            margin: 0 auto 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .back-btn, .see-bookings-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .back-btn {
            background: #2d5a27;
            color: white;
            border: 2px solid #2d5a27;
        }

        .back-btn:hover {
            background: #1e3d1a;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(45, 90, 39, 0.3);
        }

        .see-bookings-link {
            background: white;
            color: #2d5a27;
            border: 2px solid #4caf50;
        }

        .see-bookings-link:hover {
            background: #4caf50;
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(76, 175, 80, 0.3);
        }

        h1 {
            text-align: center;
            margin-bottom: 30px;
            color: #2d5a27;
            font-size: 2.5em;
            font-weight: 300;
            letter-spacing: -0.5px;
        }

        .reservation-container {
            max-width: 1000px;
            margin: auto;
        }

        .info-banner {
            background: white;
            border: 2px solid #e8f5e8;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(76, 175, 80, 0.1);
        }

        .info-banner .banner-header {
            display: flex;
            align-items: center;
            font-weight: 600;
            color: #2d5a27;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .info-banner .banner-emoji {
            font-size: 20px;
            margin-right: 10px;
        }

        .info-banner div:last-child {
            color: #555;
            font-size: 15px;
        }

        .reservation-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            display: flex;
            gap: 25px;
            border: 2px solid #f5f5f5;
            transition: all 0.3s ease;
        }

        .reservation-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.12);
        }

        /* Enhanced status-specific styling */
        .reservation-card.rescheduled {
            background: #fffef7;
            border-color: #4caf50;
            border-left: 6px solid #4caf50;
        }

        .reservation-card.cancelled {
            background: #fafafa;
            border-color: #e0e0e0;
            border-left: 6px solid #757575;
            opacity: 0.9;
        }

        .reservation-card.rejected {
            background: #fff8f8;
            border-color: #ffcdd2;
            border-left: 6px solid #e57373;
        }

        .reservation-card.pending {
            background: white;
            border-color: #e8f5e8;
            border-left: 6px solid #81c784;
        }

        .reservation-card.accepted {
            background: #f8fff8;
            border-color: #c8e6c9;
            border-left: 6px solid #4caf50;
        }

        .reservation-image {
            flex: 0 0 200px;
        }

        .reservation-image img {
            width: 200px;
            height: 140px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #e8f5e8;
        }

        .reservation-details {
            flex: 1;
        }

        .reservation-details h3 {
            margin: 0 0 15px;
            color: #2d5a27;
            font-size: 22px;
            font-weight: 600;
        }

        .reservation-details p {
            margin: 8px 0;
            font-size: 15px;
            color: #444;
        }

        .reservation-details p strong {
            color: #2d5a27;
            font-weight: 600;
        }

        .status-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 15px;
            font-size: 13px;
            border-radius: 20px;
            margin-top: 10px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        .status-pending {
            background: #e8f5e8;
            color: #2d5a27;
            border: 1px solid #4caf50;
        }

        .status-accepted {
            background: #e8f5e8;
            color: #1b5e20;
            border: 1px solid #4caf50;
        }

        .status-rejected {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef5350;
        }

        .status-rescheduled {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #66bb6a;
        }

        .status-cancelled {
            background: #f5f5f5;
            color: #616161;
            border: 1px solid #bdbdbd;
        }

        /* Enhanced notification styles */
        .reschedule-notification {
            background: linear-gradient(135deg, #f8fff8, #e8f5e8);
            border: 2px solid #4caf50;
            border-radius: 12px;
            padding: 18px;
            margin: 15px 0;
            box-shadow: 0 3px 10px rgba(76, 175, 80, 0.15);
        }
        
        .reschedule-notification .notification-header {
            display: flex;
            align-items: center;
            font-weight: 600;
            color: #2e7d32;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .reschedule-notification .notification-emoji {
            font-size: 18px;
            margin-right: 10px;
        }
        
        .cancelled-notification, .rejected-notification {
            background: linear-gradient(135deg, #fff8f8, #ffebee);
            border: 2px solid #ef5350;
            border-radius: 12px;
            padding: 18px;
            margin: 15px 0;
            box-shadow: 0 3px 10px rgba(239, 83, 80, 0.15);
        }
        
        .cancelled-notification .notification-header,
        .rejected-notification .notification-header {
            display: flex;
            align-items: center;
            font-weight: 600;
            color: #c62828;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .cancelled-notification .notification-emoji,
        .rejected-notification .notification-emoji {
            font-size: 18px;
            margin-right: 10px;
        }
        
        .date-comparison {
            background: #f8fff8;
            border: 1px solid #c8e6c9;
            padding: 12px;
            border-radius: 8px;
            margin: 10px 0;
            font-size: 13px;
        }
        
        .date-comparison .old-date {
            color: #757575;
            text-decoration: line-through;
        }
        
        .date-comparison .new-date {
            color: #2e7d32;
            font-weight: 600;
        }
        
        .admin-note {
            background: #f8fff8;
            border-left: 4px solid #4caf50;
            padding: 12px;
            margin-top: 12px;
            border-radius: 0 8px 8px 0;
            font-style: italic;
            color: #2d5a27;
            font-size: 14px;
        }

        .admin-message-notification {
            background: linear-gradient(135deg, #f8fff8, #e8f5e8);
            border: 2px solid #4caf50;
            border-radius: 12px;
            padding: 18px;
            margin: 15px 0;
            box-shadow: 0 3px 10px rgba(76, 175, 80, 0.15);
        }
        
        .admin-message-notification .notification-header {
            display: flex;
            align-items: center;
            font-weight: 600;
            color: #2e7d32;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .admin-message-notification .notification-emoji {
            font-size: 18px;
            margin-right: 10px;
        }

        .date-warning {
            background: linear-gradient(135deg, #fff8e1, #fff3e0);
            border: 2px solid #ffc107;
            border-radius: 12px;
            padding: 15px;
            margin-top: 15px;
            font-size: 14px;
            color: #e65100;
            font-weight: 500;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state h2 {
            color: #2d5a27;
            margin-bottom: 15px;
            font-size: 24px;
            font-weight: 300;
        }

        .empty-state p {
            font-size: 16px;
            margin-bottom: 20px;
        }

        .empty-state a {
            color: #4caf50;
            text-decoration: none;
            font-weight: 500;
        }

        .empty-state a:hover {
            color: #2e7d32;
            text-decoration: underline;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .page-header {
                flex-direction: column;
                align-items: stretch;
            }

            .page-header > div {
                display: flex;
                gap: 10px;
                justify-content: center;
            }

            h1 {
                font-size: 2em;
                margin-bottom: 20px;
            }

            .reservation-card {
                flex-direction: column;
                padding: 20px;
            }

            .reservation-image {
                flex: none;
                align-self: center;
            }

            .reservation-image img {
                width: 100%;
                max-width: 300px;
                height: 200px;
            }
        }

        /* Smooth transitions */
        * {
            transition: color 0.3s ease, background-color 0.3s ease, border-color 0.3s ease;
        }
    </style>
</head>
<body>

<div class="reservation-container">
    <div class="page-header">
        <a href="home.php" class="back-btn">
            <span>←</span> Back to Home
        </a>
        <a href="see_bookings.php" class="see-bookings-link">
            <span>📋</span> View My Bookings
        </a>
    </div>
    
    <h1>My Reservations</h1>
    
    <!-- Info Banner -->
    <div class="info-banner">
        <div class="banner-header">
            <span class="banner-emoji">ℹ️</span>
            <span>Reservation Information</span>
        </div>
        <div>
            Reservations are shown here. Once your reservation date passes, 
            it will automatically be moved to <strong>"My Bookings"</strong> where you can check-in, 
            check-out, and leave reviews.
        </div>
    </div>
    
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): 
            $imageList = array_filter(explode(",", $row['images']));
            $image = !empty($imageList) ? 'uploads/' . htmlspecialchars(trim($imageList[0])) : 'placeholder.jpg';

            // Get status and admin note info
            $status = strtolower($row['status'] ?? 'pending');
            $hasAdminNote = !empty($row['admin_note']) && trim($row['admin_note']) !== '';
            $isRescheduled = !empty($row['original_start']) && !empty($row['original_end']);

            // Check if reservation date is approaching (within 24 hours)
            $current_time = time();
            $reservation_start = strtotime($row['reserve_start']);
            $time_diff = $reservation_start - $current_time;
            $hours_until = $time_diff / 3600;
            $is_approaching = ($hours_until > 0 && $hours_until <= 24 && ($status === 'accepted' || $status === 'rescheduled'));

            // Determine status class
            $statusClass = 'status-tag ';
            switch($status) {
                case 'accepted':
                    $statusClass .= 'status-accepted';
                    break;
                case 'rejected':
                    $statusClass .= 'status-rejected';
                    break;
                case 'rescheduled':
                    $statusClass .= 'status-rescheduled';
                    break;
                case 'cancelled':
                    $statusClass .= 'status-cancelled';
                    break;
                default:
                    $statusClass .= 'status-pending';
            }

            // Determine card class
            $cardClass = 'reservation-card ' . $status;
        ?>
            <div class="<?php echo $cardClass; ?>">
                <div class="reservation-image">
                    <img src="<?php echo $image; ?>" alt="Resource Image">
                </div>
                <div class="reservation-details">
                    <h3><?php echo htmlspecialchars($row['resource_name']); ?> (<?php echo htmlspecialchars($row['type']); ?>)</h3>
                    <p><strong>Max Pax:</strong> <?php echo $row['pax']; ?></p>
                    <p><strong>Start:</strong> <?php echo date('F d, Y h:i A', strtotime($row['reserve_start'])); ?></p>
                    <p><strong>End:</strong> <?php echo date('F d, Y h:i A', strtotime($row['reserve_end'])); ?></p>
                    <p><strong>Reserved On:</strong> <?php echo date('F d, Y h:i A', strtotime($row['created_at'])); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="<?php echo $statusClass; ?>">
                            <?php 
                            switch($status) {
                                case 'accepted':
                                    echo '✅ Accepted';
                                    break;
                                case 'rejected':
                                    echo '❌ Rejected';
                                    break;
                                case 'rescheduled':
                                    echo '📅 Rescheduled';
                                    break;
                                case 'cancelled':
                                    echo '🚫 Cancelled';
                                    break;
                                default:
                                    echo '⏳ ' . ucfirst($status);
                            }
                            ?>
                        </span>
                    </p>

                    <!-- Date approaching warning for accepted/rescheduled reservations -->
                    <?php if ($is_approaching): ?>
                        <div class="date-warning">
                            ⏰ <strong>Reminder:</strong> Your reservation starts in <?php echo ceil($hours_until); ?> hour(s)! 
                            Once it begins, it will be moved to your bookings for check-in.
                        </div>
                    <?php endif; ?>

                    <!-- Admin notifications based on status -->
                    <?php if ($status === 'cancelled'): ?>
                        <div class="cancelled-notification">
                            <div class="notification-header">
                                <span class="notification-emoji">🚫</span>
                                <span>Reservation Cancelled</span>
                            </div>
                            <div>Your reservation has been cancelled by the admin.</div>
                            
                            <?php if ($hasAdminNote): ?>
                                <div class="admin-note">
                                    💬 Admin Note: <?php echo htmlspecialchars($row['admin_note']); ?>
                                </div>
                            <?php else: ?>
                                <div class="admin-note">
                                    💬 Admin Note: <em>No specific reason provided. Contact support for details.</em>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($status === 'rescheduled'): ?>
                        <div class="reschedule-notification">
                            <div class="notification-header">
                                <span class="notification-emoji">📅</span>
                                <span>Reservation Rescheduled!</span>
                            </div>
                            <div>Your reservation dates have been changed by the admin.</div>
                            
                            <?php if ($isRescheduled): ?>
                                <div class="date-comparison">
                                    <strong>📆 Date Changes:</strong><br>
                                    <span class="old-date">
                                        ❌ Original: <?php echo date('M d, Y h:i A', strtotime($row['original_start'])); ?> → <?php echo date('M d, Y h:i A', strtotime($row['original_end'])); ?>
                                    </span><br>
                                    <span class="new-date">
                                        ✅ New: <?php echo date('M d, Y h:i A', strtotime($row['reserve_start'])); ?> → <?php echo date('M d, Y h:i A', strtotime($row['reserve_end'])); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($hasAdminNote): ?>
                                <div class="admin-note">
                                    💬 Admin Note: <?php echo htmlspecialchars($row['admin_note']); ?>
                                </div>
                            <?php else: ?>
                                <div class="admin-note">
                                    💬 Admin Note: <em>No specific reason provided for the reschedule.</em>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($status === 'rejected'): ?>
                        <div class="rejected-notification">
                            <div class="notification-header">
                                <span class="notification-emoji">❌</span>
                                <span>Reservation Rejected</span>
                            </div>
                            <div>Your reservation has been rejected by the admin.</div>
                            
                            <?php if ($hasAdminNote): ?>
                                <div class="admin-note">
                                    💬 Admin Note: <?php echo htmlspecialchars($row['admin_note']); ?>
                                </div>
                            <?php else: ?>
                                <div class="admin-note">
                                    💬 Admin Note: <em>No specific reason provided. Contact support for details.</em>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($hasAdminNote && !in_array($status, ['cancelled', 'rescheduled', 'rejected'])): ?>
                        <!-- General admin message for other statuses -->
                        <div class="admin-message-notification">
                            <div class="notification-header">
                                <span class="notification-emoji">📢</span>
                                <span>Message from Admin</span>
                            </div>
                            <div class="admin-note">
                                💬 <?php echo htmlspecialchars($row['admin_note']); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <h2>No Current Reservations</h2>
            <p>📋 You have no current reservations.</p>
            <p>
                <a href="see_bookings.php">
                    📋 Check your bookings instead →
                </a>
            </p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>