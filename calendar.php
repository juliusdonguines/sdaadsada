<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// BOOKING DATA - Only show accepted bookings
$sql = "SELECT 
            b.*, r.name AS resource_name, r.type, u.username 
        FROM 
            bookings b
        JOIN 
            resources r ON b.resource_id = r.id
        JOIN 
            users u ON b.user_id = u.id
        WHERE 
            b.status = 'accepted'
        ORDER BY 
            b.start_date ASC";
$result = $conn->query($sql);

$bookings_by_date = [];
while ($row = $result->fetch_assoc()) {
    $period = new DatePeriod(
        new DateTime($row['start_date']),
        new DateInterval('P1D'),
        (new DateTime($row['end_date']))->modify('+1 day')
    );
    foreach ($period as $date) {
        $day = $date->format('Y-m-d');
        $bookings_by_date[$day][] = ['type' => 'booking', 'data' => $row];
    }
}

// RESERVATION DATA - Only show accepted reservations
$sql2 = "SELECT 
            res.*, r.name AS resource_name, r.type, u.username 
        FROM 
            reservations res
        JOIN 
            resources r ON res.resource_id = r.id
        JOIN 
            users u ON res.user_id = u.id
        WHERE 
            res.status = 'accepted'
        ORDER BY 
            res.reserve_start ASC";
$result2 = $conn->query($sql2);

while ($row = $result2->fetch_assoc()) {
    $start = new DateTime($row['reserve_start']);
    $end = new DateTime($row['reserve_end']);
    $period = new DatePeriod($start, new DateInterval('P1D'), $end->modify('+1 day'));
    foreach ($period as $date) {
        $day = $date->format('Y-m-d');
        $bookings_by_date[$day][] = ['type' => 'reservation', 'data' => $row];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Booking Calendar</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8f5e8 0%, #f0f9f0 100%);
            min-height: 100vh;
            color: #2d5016;
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.2);
            margin-bottom: 30px;
            text-align: center;
            position: relative;
        }

        .back-button {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-50%) translateX(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 300;
        }

        .month-nav {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            margin-bottom: 25px;
        }

        .month-nav a {
            text-decoration: none;
            padding: 12px 24px;
            background: linear-gradient(135deg, #4caf50 0%, #66bb6a 100%);
            color: white;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(76, 175, 80, 0.3);
        }

        .month-nav a:hover {
            background: linear-gradient(135deg, #388e3c 0%, #4caf50 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }

        .month-nav .current-month {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2e7d32;
            text-align: center;
            flex: 1;
        }

        .calendar-wrapper {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        .calendar-header {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }

        .calendar-header div {
            background: linear-gradient(135deg, #66bb6a 0%, #81c784 100%);
            color: white;
            padding: 15px 10px;
            text-align: center;
            font-weight: 600;
            border-radius: 8px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
        }

        .day {
            background: #fafafa;
            border: 2px solid transparent;
            padding: 15px;
            border-radius: 12px;
            min-height: 180px;
            overflow-y: auto;
            transition: all 0.3s ease;
            position: relative;
        }

        .day:hover {
            border-color: #c8e6c9;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }

        .day.has-booking {
            background: linear-gradient(135deg, #f1f8e9 0%, #ffffff 100%);
            border-color: #a5d6a7;
        }

        .day-number {
            font-size: 1.1rem;
            font-weight: 700;
            color: #2e7d32;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e8f5e8;
        }

        .entry {
            font-size: 0.85rem;
            padding: 10px;
            margin-bottom: 8px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease;
            cursor: pointer;
        }

        .entry:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .booking-entry {
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 100%);
            border-left: 4px solid #4caf50;
            color: #1b5e20;
        }

        .reservation-entry {
            background: linear-gradient(135deg, #e8f5e8 0%, #f1f8e9 100%);
            border-left: 4px solid #66bb6a;
            color: #2e7d32;
        }

        .entry-header {
            font-weight: 700;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .entry-type {
            background: rgba(46, 125, 50, 0.1);
            color: #2e7d32;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .entry-details {
            font-size: 0.8rem;
            opacity: 0.9;
            line-height: 1.4;
        }

        .no-booking {
            font-size: 0.9rem;
            color: #81c784;
            text-align: center;
            padding: 20px;
            font-style: italic;
            opacity: 0.7;
        }

        .legend {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: #2e7d32;
        }

        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            border-left: 4px solid;
        }

        .legend-booking {
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 100%);
            border-color: #4caf50;
        }

        .legend-reservation {
            background: linear-gradient(135deg, #e8f5e8 0%, #f1f8e9 100%);
            border-color: #66bb6a;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .back-button {
                position: static;
                transform: none;
                margin-bottom: 15px;
                display: inline-block;
            }

            .header {
                text-align: center;
            }

            .month-nav {
                flex-direction: column;
                gap: 15px;
            }

            .calendar {
                grid-template-columns: 1fr;
            }

            .calendar-header {
                display: none;
            }

            .day {
                min-height: auto;
            }

            .legend {
                flex-direction: column;
                align-items: center;
                gap: 15px;
            }
        }

        .stats {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            text-align: center;
        }

        .stats h3 {
            color: #2e7d32;
            margin-bottom: 15px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .stat-item {
            background: linear-gradient(135deg, #f1f8e9 0%, #e8f5e8 100%);
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #4caf50;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #2e7d32;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #388e3c;
            font-weight: 600;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="admin_dashboard.php" class="back-button">← Back to Dashboard</a>
            <h1>📅 Booking & Reservation Calendar</h1>
            <p>Manage and view all accepted bookings and reservations</p>
        </div>

        <?php
        $currentMonth = $_GET['month'] ?? date('Y-m');
        $timestamp = strtotime($currentMonth . "-01");
        $prev = date("Y-m", strtotime("-1 month", $timestamp));
        $next = date("Y-m", strtotime("+1 month", $timestamp));
        
        // Calculate stats for current month
        $monthStart = date('Y-m-01', $timestamp);
        $monthEnd = date('Y-m-t', $timestamp);
        
        $bookingCount = 0;
        $reservationCount = 0;
        
        foreach ($bookings_by_date as $date => $entries) {
            if ($date >= $monthStart && $date <= $monthEnd) {
                foreach ($entries as $entry) {
                    if ($entry['type'] === 'booking') {
                        $bookingCount++;
                    } else {
                        $reservationCount++;
                    }
                }
            }
        }
        ?>

        <div class="stats">
            <h3>📊 Monthly Overview - <?php echo date("F Y", $timestamp); ?></h3>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $bookingCount; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $reservationCount; ?></div>
                    <div class="stat-label">Total Reservations</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $bookingCount + $reservationCount; ?></div>
                    <div class="stat-label">Combined Total</div>
                </div>
            </div>
        </div>

        <div class="legend">
            <div class="legend-item">
                <div class="legend-color legend-booking"></div>
                <span>🏠 Bookings</span>
            </div>
            <div class="legend-item">
                <div class="legend-color legend-reservation"></div>
                <span>📋 Reservations</span>
            </div>
        </div>

        <div class="month-nav">
            <a href="?month=<?php echo $prev; ?>">← Previous Month</a>
            <div class="current-month"><?php echo date("F Y", $timestamp); ?></div>
            <a href="?month=<?php echo $next; ?>">Next Month →</a>
        </div>

        <div class="calendar-wrapper">
            <div class="calendar-header">
                <div>Monday</div>
                <div>Tuesday</div>
                <div>Wednesday</div>
                <div>Thursday</div>
                <div>Friday</div>
                <div>Saturday</div>
                <div>Sunday</div>
            </div>

            <div class="calendar">
                <?php
                $first_day = date('N', $timestamp); // 1 (Mon) to 7 (Sun)
                $days_in_month = date('t', $timestamp);
                $month_year = date('Y-m', $timestamp);

                // Empty cells for days before the first day of the month
                for ($i = 1; $i < $first_day; $i++) {
                    echo "<div class='day'></div>";
                }

                // Days of the month
                for ($day = 1; $day <= $days_in_month; $day++) {
                    $date_key = $month_year . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                    $entries = $bookings_by_date[$date_key] ?? [];
                    $today = date('Y-m-d');
                    $isToday = $date_key === $today;

                    echo "<div class='day " . (!empty($entries) ? 'has-booking' : '') . "'>";
                    echo "<div class='day-number'>" . $day . ($isToday ? " (Today)" : "") . "</div>";

                    if ($entries) {
                        foreach ($entries as $entry) {
                            $type = $entry['type'];
                            $data = $entry['data'];
                            $cssClass = $type === 'booking' ? 'booking-entry' : 'reservation-entry';

                            echo "<div class='entry $cssClass'>";
                            echo "<div class='entry-header'>";
                            echo "<span class='entry-type'>$type</span>";
                            echo "<strong>{$data['username']}</strong>";
                            echo "</div>";
                            echo "<div class='entry-details'>";
                            echo "🏢 {$data['type']} - {$data['resource_name']}<br>";

                            if ($type === 'booking') {
                                echo "🕓 {$data['check_in']} - {$data['check_out']}";
                            } else {
                                echo "📅 " . date('g:i A', strtotime($data['time_in'])) . " - " . date('g:i A', strtotime($data['time_out']));
                            }
                            echo "</div>";
                            echo "</div>";
                        }
                    } else {
                        echo "<div class='no-booking'>No bookings</div>";
                    }

                    echo "</div>";
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>