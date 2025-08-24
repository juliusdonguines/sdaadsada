<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle check-in submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkin_booking_id'])) {
    $booking_id = intval($_POST['checkin_booking_id']);
    
    $stmt = $conn->prepare("
        UPDATE bookings
        SET status = 'checked_in'
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle check-out submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_booking_id'])) {
    $booking_id = intval($_POST['checkout_booking_id']);
    
    $stmt = $conn->prepare("
        UPDATE bookings
        SET status = 'checked_out'
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle submission for marking as done (with review)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['done_booking_id'])) {
    $booking_id = intval($_POST['done_booking_id']);
    $review = trim($_POST['review'] ?? '');
    $rating = intval($_POST['rating'] ?? 0);

    // Insert review if provided
    if (!empty($review) || $rating > 0) {
        $stmt = $conn->prepare("
            INSERT INTO reviews (booking_id, user_id, review, rating, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iisi", $booking_id, $user_id, $review, $rating);
        $stmt->execute();
        $stmt->close();
    }

    // Update booking status to done
    $stmt = $conn->prepare("
        UPDATE bookings
        SET status = 'done'
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// ✅ Corrected SQL: fetch extra fields
$stmt = $conn->prepare("
    SELECT b.id, r.name AS resource_name, r.images, r.price,
           b.start_date, b.end_date, b.check_in, b.check_out,
           b.created_at, b.status,
           b.admin_note, b.original_start_date, b.original_end_date
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f8fffe 0%, #e8f5e8 100%);
            min-height: 100vh;
            padding: 20px;
            color: #2d5a3d;
            line-height: 1.6;
        }

        .main-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header-section {
            background: white;
            border-radius: 16px;
            padding: 24px 32px;
            margin-bottom: 24px;
            box-shadow: 0 4px 20px rgba(45, 90, 61, 0.08);
            border: 1px solid rgba(45, 90, 61, 0.05);
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #2d5a3d;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s ease;
            margin-bottom: 16px;
        }

        .back-btn:hover {
            background: #1e3d29;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(45, 90, 61, 0.2);
        }

        .page-title {
            font-size: 28px;
            font-weight: 700;
            color: #2d5a3d;
            margin: 0;
        }

        .bookings-container {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(45, 90, 61, 0.08);
            border: 1px solid rgba(45, 90, 61, 0.05);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            background: linear-gradient(135deg, #2d5a3d 0%, #1e3d29 100%);
            color: white;
            padding: 16px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 3px solid #1e3d29;
        }

        th:first-child {
            border-radius: 0;
        }

        th:last-child {
            border-radius: 0;
        }

        td {
            padding: 16px 12px;
            border-bottom: 1px solid #f0f7f0;
            vertical-align: middle;
        }

        tr:hover {
            background: #fafffe;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .resource-image {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e8f5e8;
            transition: transform 0.2s ease;
        }

        .resource-image:hover {
            transform: scale(1.05);
        }

        .resource-name {
            font-weight: 600;
            color: #2d5a3d;
            max-width: 150px;
        }

        .price-display {
            font-weight: 600;
            color: #2d5a3d;
            font-size: 15px;
        }

        .date-text {
            font-size: 13px;
            color: #4a6b5a;
            font-weight: 500;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-pending {
            background: #fff3e0;
            color: #e65100;
            border: 1px solid #ffcc80;
        }

        .status-accepted {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }

        .status-checked-in {
            background: #e0f2f1;
            color: #00695c;
            border: 1px solid #80cbc4;
        }

        .status-checked-out {
            background: #f3e5f5;
            color: #7b1fa2;
            border: 1px solid #ce93d8;
        }

        .status-done {
            background: #e8f5e8;
            color: #1b5e20;
            border: 1px solid #81c784;
        }

        .status-cancelled {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }

        .status-rescheduled {
            background: #fff8e1;
            color: #ef6c00;
            border: 1px solid #ffcc02;
        }

        .action-cell {
            min-width: 200px;
        }

        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: flex-start;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            min-width: 120px;
            justify-content: center;
        }

        .btn-checkin {
            background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%);
            color: white;
        }

        .btn-checkin:hover {
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
        }

        .btn-checkout {
            background: linear-gradient(135deg, #ff9800 0%, #ef6c00 100%);
            color: white;
        }

        .btn-checkout:hover {
            background: linear-gradient(135deg, #ef6c00 0%, #e65100 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(255, 152, 0, 0.3);
        }

        .btn-done {
            background: linear-gradient(135deg, #2196f3 0%, #1565c0 100%);
            color: white;
        }

        .btn-done:hover {
            background: linear-gradient(135deg, #1565c0 0%, #0d47a1 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(33, 150, 243, 0.3);
        }

        .waiting-status {
            color: #666;
            font-size: 12px;
            font-style: italic;
            text-align: center;
        }

        .notification {
            margin: 8px 0;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.5;
        }

        .notification-cancelled {
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
            border-left: 4px solid #d32f2f;
            color: #b71c1c;
        }

        .notification-rescheduled {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            border-left: 4px solid #ff9800;
            color: #e65100;
        }

        .notification-message {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid #2196f3;
            color: #0d47a1;
        }

        .notification-header {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .date-comparison {
            background: #f8f9fa;
            padding: 8px 12px;
            border-radius: 6px;
            margin: 8px 0;
            font-size: 12px;
        }

        .old-date {
            color: #d32f2f;
            text-decoration: line-through;
        }

        .new-date {
            color: #2e7d32;
            font-weight: 600;
        }

        .review-section {
            display: none;
            margin-top: 12px;
            padding: 16px;
            background: #f8fffe;
            border-radius: 8px;
            border: 1px solid #e8f5e8;
        }

        .review-textarea {
            width: 100%;
            min-height: 70px;
            padding: 12px;
            border: 2px solid #e8f5e8;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            resize: vertical;
            transition: border-color 0.2s ease;
        }

        .review-textarea:focus {
            outline: none;
            border-color: #4caf50;
        }

        .rating-select {
            margin-top: 8px;
            padding: 8px 12px;
            border: 2px solid #e8f5e8;
            border-radius: 8px;
            background: white;
            font-size: 13px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        .checkin-availability {
            font-size: 11px;
            color: #666;
            margin-top: 4px;
            font-style: italic;
        }

        /* Row highlighting */
        .row-rescheduled {
            background: linear-gradient(135deg, #fff8e1 0%, #fff3e0 100%);
        }

        .row-cancelled {
            background: linear-gradient(135deg, #fafafa 0%, #f5f5f5 100%);
            opacity: 0.8;
        }

        .row-checked-in {
            background: linear-gradient(135deg, #e8f5e8 0%, #f1f8e9 100%);
        }

        .row-checked-out {
            background: linear-gradient(135deg, #f3e5f5 0%, #fce4ec 100%);
        }

        .row-done {
            background: linear-gradient(135deg, #e8f5e8 0%, #f1f8e9 100%);
        }

        /* Responsive design */
        @media (max-width: 768px) {
            body {
                padding: 12px;
            }

            .header-section {
                padding: 20px;
            }

            .page-title {
                font-size: 24px;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 12px 8px;
            }

            .resource-image {
                width: 60px;
                height: 45px;
            }

            .action-buttons {
                gap: 6px;
            }

            .btn {
                font-size: 12px;
                padding: 6px 12px;
                min-width: 100px;
            }
        }

        /* Smooth transitions */
        .btn, .resource-image, .back-btn {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Focus states for accessibility */
        .btn:focus, .back-btn:focus {
            outline: 2px solid #4caf50;
            outline-offset: 2px;
        }
    </style>
    <script>
        function toggleReviewForm(id) {
            const section = document.getElementById("review-section-" + id);
            const isVisible = section.style.display === "block";
            section.style.display = isVisible ? "none" : "block";
            
            if (!isVisible) {
                section.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
    </script>
</head>
<body>

<div class="main-container">
    <div class="header-section">
        <a href="home.php" class="back-btn">
            <span>←</span>
            Back to Home
        </a>
        <h1 class="page-title">My Bookings</h1>
    </div>

    <div class="bookings-container">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Resource</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Price</th>
                        <th>Booked On</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                                $images = explode(',', $row['images']);
                                $img = !empty($images[0]) ? 'uploads/' . htmlspecialchars($images[0]) : 'placeholder.jpg';
                                $status = $row['status'] ?? 'pending';
                                $isRescheduled = !empty($row['original_start_date']) && !empty($row['original_end_date']);
                                $hasAdminNote = !empty($row['admin_note']) && trim($row['admin_note']) !== '';
                                
                                $current_date = date('Y-m-d');
                                $start_date = $row['start_date'];
                                $end_date = $row['end_date'];
                                
                                // Check if user can check in (on or after start date and booking is accepted)
                                $canCheckin = ($current_date >= $start_date && strtolower($status) === 'accepted');
                                
                                // Check if user can check out (after check-in and before/on end date)
                                $canCheckout = (strtolower($status) === 'checked_in');
                                
                                // Determine row class for styling
                                $rowClass = '';
                                switch(strtolower($status)) {
                                    case 'rescheduled':
                                        $rowClass = 'row-rescheduled';
                                        break;
                                    case 'cancelled':
                                        $rowClass = 'row-cancelled';
                                        break;
                                    case 'checked_in':
                                        $rowClass = 'row-checked-in';
                                        break;
                                    case 'checked_out':
                                        $rowClass = 'row-checked-out';
                                        break;
                                    case 'done':
                                        $rowClass = 'row-done';
                                        break;
                                }
                            ?>
                            <tr class="<?php echo $rowClass; ?>">
                                <td>
                                    <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($row['resource_name']); ?>" class="resource-image">
                                </td>
                                <td class="resource-name">
                                    <?php echo htmlspecialchars($row['resource_name']); ?>
                                </td>
                                <td class="date-text">
                                    <?php echo date('M j, Y', strtotime($row['start_date'])); ?>
                                </td>
                                <td class="date-text">
                                    <?php echo date('M j, Y', strtotime($row['end_date'])); ?>
                                </td>
                                <td class="date-text">
                                    <?php echo htmlspecialchars($row['check_in']); ?>
                                </td>
                                <td class="date-text">
                                    <?php echo htmlspecialchars($row['check_out']); ?>
                                </td>
                                <td class="price-display">
                                    ₱<?php echo number_format($row['price'], 2); ?>
                                </td>
                                <td class="date-text">
                                    <?php echo date('M j, Y', strtotime($row['created_at'])); ?>
                                </td>
                                <td>
                                    <?php 
                                    switch(strtolower($status)) {
                                        case 'cancelled':
                                            echo '<span class="status-badge status-cancelled">Cancelled</span>';
                                            break;
                                        case 'rescheduled':
                                            echo '<span class="status-badge status-rescheduled">Rescheduled</span>';
                                            break;
                                        case 'done':
                                            echo '<span class="status-badge status-done">Completed</span>';
                                            break;
                                        case 'checked_in':
                                            echo '<span class="status-badge status-checked-in">Checked In</span>';
                                            break;
                                        case 'checked_out':
                                            echo '<span class="status-badge status-checked-out">Checked Out</span>';
                                            break;
                                        case 'accepted':
                                            echo '<span class="status-badge status-accepted">Confirmed</span>';
                                            break;
                                        default:
                                            echo '<span class="status-badge status-pending">' . ucfirst($status) . '</span>';
                                    }
                                    ?>
                                </td>
                                <td class="action-cell">
                                    <div class="action-buttons">
                                        <!-- Show admin note notification if exists -->
                                        <?php if ($hasAdminNote && !in_array(strtolower($status), ['cancelled', 'rescheduled'])): ?>
                                            <div class="notification notification-message">
                                                <div class="notification-header">
                                                    <span>📢</span>
                                                    <span>Message from Admin</span>
                                                </div>
                                                <div><?php echo htmlspecialchars($row['admin_note']); ?></div>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Handle specific statuses -->
                                        <?php if (strtolower($status) === 'cancelled'): ?>
                                            <div class="notification notification-cancelled">
                                                <div class="notification-header">
                                                    <span>🚫</span>
                                                    <span>Booking Cancelled</span>
                                                </div>
                                                <div>Your booking has been cancelled by the admin.</div>
                                                
                                                <?php if ($hasAdminNote): ?>
                                                    <div style="margin-top: 8px; font-style: italic;">
                                                        Reason: <?php echo htmlspecialchars($row['admin_note']); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                        <?php elseif (strtolower($status) === 'rescheduled'): ?>
                                            <div class="notification notification-rescheduled">
                                                <div class="notification-header">
                                                    <span>📅</span>
                                                    <span>Booking Rescheduled</span>
                                                </div>
                                                <div>Your booking dates have been updated.</div>
                                                
                                                <?php if ($isRescheduled): ?>
                                                    <div class="date-comparison">
                                                        <strong>Date Changes:</strong><br>
                                                        <span class="old-date">
                                                            Previous: <?php echo date('M j', strtotime($row['original_start_date'])); ?> - <?php echo date('M j, Y', strtotime($row['original_end_date'])); ?>
                                                        </span><br>
                                                        <span class="new-date">
                                                            New: <?php echo date('M j', strtotime($row['start_date'])); ?> - <?php echo date('M j, Y', strtotime($row['end_date'])); ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($hasAdminNote): ?>
                                                    <div style="margin-top: 8px; font-style: italic;">
                                                        Note: <?php echo htmlspecialchars($row['admin_note']); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                        <?php elseif ($canCheckin): ?>
                                            <!-- Check-in button -->
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="checkin_booking_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn btn-checkin" onclick="return confirm('Ready to check in to <?php echo htmlspecialchars($row['resource_name']); ?>?')">
                                                    🏠 Check In
                                                </button>
                                            </form>

                                        <?php elseif ($canCheckout): ?>
                                            <!-- Check-out button -->
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="checkout_booking_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn btn-checkout" onclick="return confirm('Ready to check out of <?php echo htmlspecialchars($row['resource_name']); ?>?')">
                                                    🚪 Check Out
                                                </button>
                                            </form>

                                        <?php elseif (strtolower($status) === 'checked_out'): ?>
                                            <!-- Mark as done with review option -->
                                            <form id="done-form-<?php echo $row['id']; ?>" method="POST">
                                                <input type="hidden" name="done_booking_id" value="<?php echo $row['id']; ?>">
                                                <button type="button" class="btn btn-done" onclick="toggleReviewForm(<?php echo $row['id']; ?>)">
                                                    ✅ Complete Stay
                                                </button>
                                                <div id="review-section-<?php echo $row['id']; ?>" class="review-section">
                                                    <textarea name="review" placeholder="Share your experience (optional)..." class="review-textarea"></textarea>
                                                    <br>
                                                    <label style="font-weight: 500; color: #2d5a3d;">Rate your stay:</label>
                                                    <select name="rating" class="rating-select">
                                                        <option value="0">No Rating</option>
                                                        <option value="1">⭐ (1 star)</option>
                                                        <option value="2">⭐⭐ (2 stars)</option>
                                                        <option value="3">⭐⭐⭐ (3 stars)</option>
                                                        <option value="4">⭐⭐⭐⭐ (4 stars)</option>
                                                        <option value="5">⭐⭐⭐⭐⭐ (5 stars)</option>
                                                    </select>
                                                    <br><br>
                                                    <button type="submit" class="btn btn-done">Submit Review</button>
                                                </div>
                                            </form>

                                        <?php elseif (strtolower($status) === 'accepted'): ?>
                                            <div class="waiting-status">
                                                <?php if ($current_date < $start_date): ?>
                                                    <div>⏳ Waiting for booking date</div>
                                                    <div class="checkin-availability">
                                                        Check-in available: <?php echo date('M j, Y', strtotime($start_date)); ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div>✅ Ready for check-in</div>
                                                <?php endif; ?>
                                            </div>

                                        <?php elseif (strtolower($status) === 'done'): ?>
                                            <div class="waiting-status">
                                                <div>✅ Stay completed</div>
                                                <div class="checkin-availability">Thank you for choosing us!</div>
                                            </div>

                                        <?php else: ?>
                                            <div class="waiting-status">
                                                <div>⏳ Awaiting confirmation</div>
                                                <div class="checkin-availability">Admin will review soon</div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="empty-state">
                                <div class="empty-icon">📋</div>
                                <div>No bookings found</div>
                                <div style="font-size: 12px; margin-top: 8px; color: #999;">Your booking history will appear here</div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>