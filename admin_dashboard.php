<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle check-in/check-out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'checkin' && isset($_POST['checkin_id'])) {
        $booking_id = intval($_POST['checkin_id']);
        $stmt = $conn->prepare("UPDATE bookings SET status = 'checked_in' WHERE id = ? AND status = 'accepted'");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
    } elseif ($_POST['action'] === 'checkout' && isset($_POST['checkout_id'])) {
        $booking_id = intval($_POST['checkout_id']);
        $stmt = $conn->prepare("UPDATE bookings SET status = 'checked_out' WHERE id = ? AND status IN ('accepted', 'checked_in')");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?" . $_SERVER['QUERY_STRING']);
    exit();
}

// Handle resource deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $resource_info = $conn->query("SELECT images FROM resources WHERE id = $delete_id")->fetch_assoc();
    
    if ($resource_info && !empty($resource_info['images'])) {
        foreach (explode(",", $resource_info['images']) as $image) {
            $image_path = 'uploads/' . trim($image);
            if (file_exists($image_path)) unlink($image_path);
        }
    }
    
    $conn->query("DELETE FROM resources WHERE id = $delete_id");
    header("Location: " . $_SERVER['PHP_SELF'] . "?deleted=1");
    exit();
}

// Handle availability toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    $resource_id = intval($_POST['toggle_id']);
    $new_status = intval($_POST['new_status']);
    $conn->query("UPDATE resources SET is_available = $new_status WHERE id = $resource_id");
    header("Location: " . $_SERVER['PHP_SELF'] . "?" . $_SERVER['QUERY_STRING']);
    exit();
}

// Date filter for both stats and bookings
$filter_month = isset($_GET['month']) && is_numeric($_GET['month']) ? intval($_GET['month']) : date('n');
$filter_year = isset($_GET['year']) && is_numeric($_GET['year']) ? intval($_GET['year']) : date('Y');

// Calculate date ranges
$start_date = sprintf("%d-%02d-01", $filter_year, $filter_month);
$end_date = date('Y-m-t', strtotime($start_date));
$current_date = date('Y-m-d');

// Get overall resource statistics (these remain constant)
$overall_stats = $conn->query("
    SELECT COUNT(*) AS total_resources, SUM(is_available) AS available_resources,
           SUM(CASE WHEN is_available = 1 THEN pax ELSE 0 END) AS total_available_capacity,
           SUM(pax) AS total_capacity
    FROM resources
")->fetch_assoc();

// MONTHLY STATS - Current checked-in guests (only those still checked-in, not checked-out)
$monthly_checkins = $conn->query("
    SELECT COUNT(DISTINCT b.id) AS checked_in_bookings,
           SUM(r.pax) AS occupied_capacity,
           SUM(r.price) AS occupied_daily_value,
           GROUP_CONCAT(CONCAT(r.name, ' (', r.pax, ' pax)') SEPARATOR ', ') AS occupied_resources
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    WHERE b.status = 'checked_in' 
    AND CURDATE() BETWEEN b.start_date AND b.end_date
")->fetch_assoc();

// MONTHLY REVENUE - Total revenue from all completed bookings (flat rate per booking, not daily)
$monthly_revenue = $conn->query("
    SELECT COUNT(DISTINCT b.id) AS total_checkouts,
           SUM(r.price) AS total_revenue,
           GROUP_CONCAT(
               CONCAT(r.name, ' - ₱', FORMAT(r.price, 2))
               SEPARATOR ', '
           ) AS checkout_details
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    WHERE b.status IN ('checked_out', 'done') 
    AND (b.start_date <= '$end_date' AND b.end_date >= '$start_date')
")->fetch_assoc();

// MONTHLY OCCUPANCY RATE - Calculate based on actual bookings in the month (flat rate, not daily)
$monthly_occupancy = $conn->query("
    SELECT 
        SUM(
            CASE 
                WHEN b.start_date <= '$end_date' AND b.end_date >= '$start_date' THEN
                    r.pax * (
                        LEAST(DATEDIFF(b.end_date, b.start_date) + 1, 
                              DATEDIFF('$end_date', GREATEST(b.start_date, '$start_date')) + 1)
                    )
                ELSE 0
            END
        ) AS total_occupied_days,
        COUNT(DISTINCT b.id) AS total_bookings
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    WHERE b.status IN ('accepted', 'checked_in', 'checked_out', 'done')
    AND (b.start_date <= '$end_date' AND b.end_date >= '$start_date')
")->fetch_assoc();

// Calculate real available capacity (subtract currently occupied from total available)
$real_available_capacity = max(0, intval($overall_stats['total_available_capacity']) - intval($monthly_checkins['occupied_capacity'] ?? 0));

// Monthly profit calculation (flat rate per booking, not daily)
$monthly_profit = 0;
$monthly_bookings_result = $conn->query("
    SELECT r.price
    FROM bookings b JOIN resources r ON b.resource_id = r.id
    WHERE b.status IN ('accepted', 'checked_in', 'checked_out', 'done')
    AND (b.start_date <= '$end_date' AND b.end_date >= '$start_date')
");

while ($row = $monthly_bookings_result->fetch_assoc()) {
    $monthly_profit += floatval($row['price']);
}

// Get monthly bookings
$monthly_bookings = $conn->query("
    SELECT b.id, b.start_date, b.end_date, b.status, b.created_at,
           r.name as resource_name, r.type as resource_type, r.price,
           u.username as guest_name
    FROM bookings b
    JOIN resources r ON b.resource_id = r.id
    JOIN users u ON b.user_id = u.id
    WHERE (b.start_date <= '$end_date' AND b.end_date >= '$start_date')
    ORDER BY b.created_at DESC
");

// Get resources
$resources = $conn->query("SELECT * FROM resources ORDER BY type, name");

// Calculate days in the selected month
$days_in_month = date('t', strtotime($start_date));
$total_possible_capacity_days = intval($overall_stats['total_available_capacity']) * $days_in_month;
$occupancy_rate = $total_possible_capacity_days > 0 ? (intval($monthly_occupancy['total_occupied_days']) / $total_possible_capacity_days) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; }
        
        .sidebar { 
            width: 280px; 
            background: linear-gradient(180deg, #2e7d32 0%, #1b5e20 100%); 
            height: 100vh; 
            position: fixed; 
            color: white; 
            padding: 0; 
            box-shadow: 3px 0 20px rgba(0,0,0,0.15);
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            background: rgba(0,0,0,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-header h2 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
            color: #ffffff;
        }
        
        .sidebar-header .subtitle {
            font-size: 14px;
            color: rgba(255,255,255,0.8);
            font-weight: 300;
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .nav-section {
            margin-bottom: 25px;
        }
        
        .nav-section-title {
            font-size: 12px;
            color: rgba(255,255,255,0.6);
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 0 25px 10px 25px;
            font-weight: 600;
        }
        
        .sidebar a, .dropdown-btn { 
            display: flex;
            align-items: center;
            color: white; 
            padding: 15px 25px; 
            text-decoration: none; 
            border: none; 
            background: none; 
            cursor: pointer; 
            transition: all 0.3s ease; 
            width: 100%; 
            text-align: left;
            font-size: 15px;
            position: relative;
            border-left: 3px solid transparent;
        }
        
        .sidebar a:hover, .dropdown-btn:hover { 
            background: rgba(255,255,255,0.1); 
            border-left-color: rgba(255,255,255,0.5);
        }
        
        .nav-icon {
            width: 20px;
            height: 20px;
            margin-right: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
        
        .dropdown-arrow {
            margin-left: auto;
            transition: transform 0.3s ease;
        }
        
        .dropdown-btn.active .dropdown-arrow {
            transform: rotate(180deg);
        }
        
        .dropdown-container { 
            display: none; 
            background: rgba(0,0,0,0.15); 
            border-left: 2px solid rgba(255,255,255,0.2);
            margin-left: 25px;
        }
        
        .dropdown-container a { 
            padding: 12px 25px 12px 40px; 
            font-size: 14px;
            border-left: none;
        }
        
        .dropdown-container a:hover {
            background: rgba(255,255,255,0.1);
            border-left: none;
        }
        
        .sidebar-footer {
            position: absolute;
            bottom: 20px;
            left: 20px;
            right: 20px;
        }
        
        .logout-btn { 
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px 20px; 
            background: linear-gradient(45deg, #c62828, #e53935); 
            color: white; 
            text-decoration: none; 
            border-radius: 8px; 
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(198, 40, 40, 0.3);
        }
        
        .logout-btn:hover {
            background: linear-gradient(45deg, #b71c1c, #c62828);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(198, 40, 40, 0.4);
        }
        
        .main-content { margin-left: 300px; padding: 40px; }
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 25px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 15px; padding: 25px; text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.1); border-left: 5px solid #4caf50; }
        .stat-number { font-size: 2em; font-weight: bold; color: #2e7d32; margin-bottom: 5px; }
        .stat-label { color: #666; font-size: 14px; }
        .stat-detail { font-size: 11px; color: #999; margin-top: 8px; padding: 8px; background: #f8f9fa; border-radius: 6px; border-left: 3px solid #4caf50; }
        .stat-detail.occupied { border-left-color: #ff9800; color: #f57c00; }
        .stat-detail.revenue { border-left-color: #2196f3; color: #1976d2; }
        .stat-detail.occupancy { border-left-color: #9c27b0; color: #7b1fa2; }
        
        .filter-section { background: white; border-radius: 15px; padding: 25px; margin-bottom: 25px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .filter-form { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .filter-form select { padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 8px; }
        .filter-btn { padding: 10px 20px; background: linear-gradient(45deg, #4caf50, #66bb6a); color: white; border: none; border-radius: 8px; cursor: pointer; }
        
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        th, td { padding: 15px; text-align: center; border-bottom: 1px solid #f0f0f0; }
        th { background: linear-gradient(45deg, #2e7d32, #388e3c); color: white; font-size: 12px; text-transform: uppercase; }
        tr:hover { background-color: #f8f9fa; }
        
        .status-badge { padding: 6px 12px; border-radius: 15px; font-size: 12px; font-weight: 500; text-transform: uppercase; display: inline-block; }
        .status-accepted { background: #e8f5e8; color: #2e7d32; }
        .status-pending { background: #fff3e0; color: #f57c00; }
        .status-rejected { background: #ffebee; color: #d32f2f; }
        .status-checked_in { background: #e3f2fd; color: #1976d2; }
        .status-checked_out { background: #f3e5f5; color: #7b1fa2; }
        
        .btn { padding: 8px 14px; border: none; border-radius: 20px; font-size: 11px; font-weight: 600; cursor: pointer; transition: all 0.3s; text-decoration: none; display: inline-block; margin: 2px; }
        .btn-enable { background: linear-gradient(45deg, #4caf50, #66bb6a); color: white; }
        .btn-disable { background: linear-gradient(45deg, #ff9800, #ffa726); color: white; }
        .btn-delete { background: linear-gradient(45deg, #f44336, #ef5350); color: white; }
        .btn-view { background: linear-gradient(45deg, #2196f3, #42a5f5); color: white; }
        .btn-checkin { background: linear-gradient(45deg, #4caf50, #66bb6a); color: white; }
        .btn-checkout { background: linear-gradient(45deg, #ff9800, #ffa726); color: white; }
        
        .success-message { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #28a745; }
        .booking-details { display: none; margin-top: 10px; text-align: left; background: #f9f9f9; padding: 10px; border-radius: 8px; font-size: 13px; }
        .booking-item { margin: 5px 0; padding: 5px; border-left: 3px solid #2e7d32; padding-left: 10px; }
        
        .current-guests-card { border-left-color: #ff9800; }
        .current-guests-card .stat-number { color: #f57c00; }
        .daily-revenue-card { border-left-color: #2196f3; }
        .daily-revenue-card .stat-number { color: #1976d2; }
        .occupancy-card { border-left-color: #9c27b0; }
        .occupancy-card .stat-number { color: #7b1fa2; }
        
        img { width: 40px; height: 40px; object-fit: cover; border-radius: 4px; margin-right: 5px; }
        .no-data { text-align: center; color: #666; padding: 40px; }
        
        .stats-filter-notice { background: linear-gradient(45deg, #e3f2fd, #bbdefb); color: #1976d2; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: 600; border-left: 4px solid #2196f3; }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h2>Resort Management</h2>
        <div class="subtitle">Administration Panel</div>
    </div>
    
    <div class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-title">Main Menu</div>
            <a href="#" class="nav-item">
                <div class="nav-icon">📊</div>
                <span>Dashboard</span>
            </a>
            <a href="calendar.php" class="nav-item">
                <div class="nav-icon">📅</div>
                <span>Calendar</span>
            </a>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">Resources</div>
            <button class="dropdown-btn nav-item" onclick="toggleDropdown()">
                <div class="nav-icon">🏠</div>
                <span>Manage Resources</span>
                <div class="dropdown-arrow">▼</div>
            </button>
            <div id="resourceDropdown" class="dropdown-container">
                <a href="create.php">
                    <div class="nav-icon">+</div>
                    <span>Create New</span>
                </a>
                <a href="admin_rooms.php">
                    <div class="nav-icon">🛏️</div>
                    <span>Rooms</span>
                </a>
                <a href="admin_cottage.php">
                    <div class="nav-icon">🏡</div>
                    <span>Cottages</span>
                </a>
                <a href="admin_table.php">
                    <div class="nav-icon">🪑</div>
                    <span>Tables</span>
                </a>
                <a href="admin_aircondition.php">
                    <div class="nav-icon">❄️</div>
                    <span>Air Conditioned</span>
                </a>
                <a href="admin_familyroom.php">
                    <div class="nav-icon">👨‍👩‍👧‍👦</div>
                    <span>Family Rooms</span>
                </a>
            </div>
        </div>
        
        <div class="nav-section">
            <div class="nav-section-title">Bookings & Guests</div>
            <a href="admin_guest_bookings.php" class="nav-item">
                <div class="nav-icon">📋</div>
                <span>All Bookings</span>
            </a>
            <a href="admin_guest.php" class="nav-item">
                <div class="nav-icon">👥</div>
                <span>Guest Management</span>
            </a>
            <a href="admin_review.php" class="nav-item">
                <div class="nav-icon">⭐</div>
                <span>Reviews</span>
            </a>
        </div>
    </div>
    
    <div class="sidebar-footer">
        <a href="logout.php" class="logout-btn">
            <div class="nav-icon">🚪</div>
            <span>Logout</span>
        </a>
    </div>
</div>

<div class="main-content">
    <?php if (isset($_GET['deleted'])): ?>
        <div class="success-message">✅ Resource deleted successfully!</div>
    <?php endif; ?>

    <h1 style="color: #2e7d32; margin-bottom: 30px;">Welcome, Admin!</h1>

    <!-- Filter Section -->
    <div class="filter-section">
        <h3 style="color: #2e7d32; margin-bottom: 15px;">📅 Filter Dashboard by Month</h3>
        <form class="filter-form" method="GET">
            <select name="month">
                <?php for($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $m == $filter_month ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                <?php endfor; ?>
            </select>
            <select name="year">
                <?php for($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                    <option value="<?= $y ?>" <?= $y == $filter_year ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="filter-btn">Apply Filter</button>
            <a href="?" style="padding: 10px 20px; color: #666; text-decoration: none;">Reset to Current Month</a>
        </form>
    </div>

    <!-- Stats Filter Notice -->
    <div class="stats-filter-notice">
        📊 Showing statistics for <strong><?= date('F Y', strtotime("$filter_year-$filter_month-01")) ?></strong> 
        (<?= $days_in_month ?> days)
    </div>

    <!-- Enhanced Stats with Monthly Filter -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $overall_stats['available_resources'] ?>/<?= $overall_stats['total_resources'] ?></div>
            <div class="stat-label">Available Resources</div>
            <div class="stat-detail">These numbers represent current resource status</div>
        </div>
        
        <div class="stat-card occupancy-card">
            <div class="stat-number"><?= number_format($occupancy_rate, 1) ?>%</div>
            <div class="stat-label">Monthly Occupancy Rate</div>
            <div class="stat-detail occupancy">
                <?= number_format($monthly_occupancy['total_occupied_days']) ?> occupied days out of 
                <?= number_format($total_possible_capacity_days) ?> possible capacity days
            </div>
            <div class="stat-detail occupancy">
                Total Bookings: <?= $monthly_occupancy['total_bookings'] ?>
            </div>
        </div>
        
        <div class="stat-card current-guests-card">
            <div class="stat-number"><?= $monthly_checkins['checked_in_bookings'] ?? 0 ?></div>
            <div class="stat-label">Currently Checked-In Right Now</div>
            <?php if ($monthly_checkins['checked_in_bookings']): ?>
                <div class="stat-detail occupied"><?= htmlspecialchars($monthly_checkins['occupied_resources']) ?></div>
                <div class="stat-detail occupied">Occupied Capacity: <?= $monthly_checkins['occupied_capacity'] ?> pax</div>
                <div class="stat-detail occupied">Daily Value: ₱<?= number_format($monthly_checkins['occupied_daily_value'], 2) ?></div>
            <?php else: ?>
                <div class="stat-detail">No guests currently checked in</div>
            <?php endif; ?>
        </div>

        <div class="stat-card daily-revenue-card">
            <div class="stat-number">₱<?= number_format($monthly_revenue['total_revenue'] ?? 0, 2) ?></div>
            <div class="stat-label">Total Monthly Revenue (Completed)</div>
            <?php if ($monthly_revenue['total_checkouts']): ?>
                <div class="stat-detail revenue"><?= $monthly_revenue['total_checkouts'] ?> completed booking(s) this month</div>
                <div class="stat-detail revenue">Total Monthly Profit: ₱<?= number_format($monthly_profit, 2) ?></div>
            <?php else: ?>
                <div class="stat-detail">No completed bookings this month</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Monthly Bookings -->
    <div class="card">
        <h2 style="color: #2e7d32; margin-bottom: 20px;">
            📋 Bookings for <?= date('F Y', strtotime("$filter_year-$filter_month-01")) ?>
            (<?= $monthly_bookings->num_rows ?> total - ₱<?= number_format($monthly_profit, 2) ?> revenue)
        </h2>
        
        <?php if ($monthly_bookings->num_rows > 0): ?>
            <table>
                <tr><th>Guest</th><th>Resource</th><th>Start Date</th><th>End Date</th><th>Status</th><th>Price</th><th>Created</th></tr>
                <?php while ($booking = $monthly_bookings->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($booking['guest_name']) ?></td>
                        <td>
                            <div style="font-weight: 600;"><?= htmlspecialchars($booking['resource_name']) ?></div>
                            <div style="font-size: 12px; color: #666;"><?= htmlspecialchars($booking['resource_type']) ?></div>
                        </td>
                        <td><?= date('M j, Y', strtotime($booking['start_date'])) ?></td>
                        <td><?= date('M j, Y', strtotime($booking['end_date'])) ?></td>
                        <td>
                            <span class="status-badge status-<?= $booking['status'] ?>">
                                <?= ['accepted' => '✓ Accepted', 'pending' => '⏳ Pending', 'rejected' => '✗ Rejected', 'checked_in' => '🏠 Checked In', 'checked_out' => '✅ Checked Out'][$booking['status']] ?? ucfirst($booking['status']) ?>
                            </span>
                        </td>
                        <td style="font-weight: 600; color: #2e7d32;">₱<?= number_format($booking['price'], 2) ?></td>
                        <td style="color: #666; font-size: 12px;"><?= date('M j, g:i A', strtotime($booking['created_at'])) ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <div class="no-data"><h3>No bookings found for this month</h3></div>
        <?php endif; ?>
    </div>

    <!-- Resource Management -->
    <div class="card">
        <h2 style="color: #2e7d32; margin-bottom: 20px;">🏠 Resource Management</h2>
        <table>
            <tr><th>Type</th><th>Name</th><th>Capacity</th><th>Booking Price</th><th>Images</th><th>Status</th><th>Actions</th></tr>
            <?php if ($resources && $resources->num_rows > 0): ?>
                <?php while ($res = $resources->fetch_assoc()): 
                    $has_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE resource_id = {$res['id']} AND status IN ('accepted', 'checked_in') AND end_date >= CURDATE()")->fetch_assoc()['count'] > 0;
                    $is_occupied = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE resource_id = {$res['id']} AND status = 'checked_in' AND CURDATE() BETWEEN start_date AND end_date")->fetch_assoc()['count'] > 0;
                ?>
                <tr>
                    <td><?= ['Room' => '🏠', 'Cottage' => '🏡', 'Table' => '🪑', 'Family Room' => '👨‍👩‍👧‍👦', 'Aircondition' => '❄️'][$res['type']] ?? '📋' ?> <?= htmlspecialchars($res['type']) ?></td>
                    <td>
                        <?= htmlspecialchars($res['name']) ?>
                        <?php if ($is_occupied): ?><div style="color: #ff5722; font-weight: bold; font-size: 11px;">🏠 Currently Occupied</div><?php endif; ?>
                    </td>
                    <td><span class="status-badge"><?= $res['pax'] ?> pax</span></td>
                    <td style="font-weight: bold; color: #2e7d32; font-size: 16px; text-align: center;">₱<?= number_format($res['price'], 2) ?>/booking</td>
                    <td>
                        <?php if ($res['images']): 
                            $imgs = array_slice(explode(",", $res['images']), 0, 3);
                            foreach ($imgs as $img): if (trim($img)): ?>
                                <img src="uploads/<?= htmlspecialchars(trim($img)) ?>" alt="Resource">
                            <?php endif; endforeach; 
                        else: ?>
                            <span style="color: #999; font-size: 12px;">No images</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="status-badge" style="background: <?= $res['is_available'] ? '#e8f5e8' : '#ffebee' ?>; color: <?= $res['is_available'] ? '#2e7d32' : '#d32f2f' ?>;"><?= $res['is_available'] ? '✓ Online' : '⏸ Offline' ?></span></td>
                    <td>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('<?= $res['is_available'] ? 'Disable' : 'Enable' ?> <?= htmlspecialchars($res['name']) ?>?')">
                            <input type="hidden" name="toggle_id" value="<?= $res['id'] ?>">
                            <input type="hidden" name="new_status" value="<?= $res['is_available'] ? 0 : 1 ?>">
                            <button type="submit" class="btn <?= $res['is_available'] ? 'btn-disable' : 'btn-enable' ?>"><?= $res['is_available'] ? '⏸ Disable' : '▶ Enable' ?></button>
                        </form>
                        <button onclick="toggleBookings('bookings-<?= $res['id'] ?>')" class="btn btn-view">⬇</button>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete <?= htmlspecialchars($res['name']) ?>? This cannot be undone!')">
                            <input type="hidden" name="delete_id" value="<?= $res['id'] ?>">
                            <button type="submit" class="btn btn-delete">🗑 Delete</button>
                        </form>

                        <div id="bookings-<?= $res['id'] ?>" class="booking-details">
                            <?php
                            $bookings_q = $conn->query("SELECT u.username, b.id, b.start_date, b.end_date, b.status FROM bookings b JOIN users u ON b.user_id = u.id WHERE b.resource_id = {$res['id']} ORDER BY b.start_date DESC LIMIT 5");
                            if ($bookings_q->num_rows > 0):
                                while ($bk = $bookings_q->fetch_assoc()):
                            ?>
                                <div class="booking-item">
                                    <strong>Guest:</strong> <?= htmlspecialchars($bk['username']) ?><br>
                                    <strong>Dates:</strong> <?= date("M d, Y", strtotime($bk['start_date'])) ?> → <?= date("M d, Y", strtotime($bk['end_date'])) ?><br>
                                    <strong>Status:</strong> <span style="color: <?= ['accepted' => '#2e7d32', 'pending' => '#f57c00', 'rejected' => '#d32f2f', 'checked_in' => '#1976d2', 'checked_out' => '#7b1fa2'][$bk['status']] ?? '#666' ?>; font-weight: bold;"><?= ucfirst(str_replace('_', ' ', $bk['status'])) ?></span>

                                    <?php if ($bk['status'] === 'accepted'): ?>
                                        <div style="margin-top: 5px;">
                                            <form method="POST" style="display:inline; margin-right:5px;">
                                                <input type="hidden" name="checkin_id" value="<?= $bk['id'] ?>">
                                                <input type="hidden" name="action" value="checkin">
                                                <button type="submit" class="btn btn-checkin" onclick="return confirm('Check-in guest?')">Check-In</button>
                                            </form>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="checkout_id" value="<?= $bk['id'] ?>">
                                                <input type="hidden" name="action" value="checkout">
                                                <button type="submit" class="btn btn-checkout" onclick="return confirm('Check-out and collect ₱<?= number_format($res['price'], 2) ?>?')">Check-Out</button>
                                            </form>
                                        </div>
                                    <?php elseif ($bk['status'] === 'checked_in'): ?>
                                        <div style="margin-top: 5px;">
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="checkout_id" value="<?= $bk['id'] ?>">
                                                <input type="hidden" name="action" value="checkout">
                                                <button type="submit" class="btn btn-checkout" onclick="return confirm('Check-out and collect ₱<?= number_format($res['price'], 2) ?>?')">Check-Out</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; else: ?>
                                <p style="color:#999;">No bookings yet</p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" class="no-data"><h3>No resources found</h3></td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<script>
    function toggleDropdown() {
        const dropdown = document.getElementById("resourceDropdown");
        const btn = document.querySelector('.dropdown-btn');
        
        if (dropdown.style.display === "block") {
            dropdown.style.display = "none";
            btn.classList.remove('active');
        } else {
            dropdown.style.display = "block";
            btn.classList.add('active');
        }
    }

    function toggleBookings(id) {
        const el = document.getElementById(id);
        el.style.display = el.style.display === "none" || el.style.display === "" ? "block" : "none";
    }

    // Auto-hide success messages
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.success-message').forEach(function(message) {
            setTimeout(() => {
                message.style.opacity = '0';
                setTimeout(() => message.remove(), 300);
            }, 5000);
        });
    });
</script>

</body>
</html>

<?php $conn->close(); ?>