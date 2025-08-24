<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$resource_id = isset($_GET['resource_id']) ? intval($_GET['resource_id']) : 0;

// Fetch resource details
$stmt = $conn->prepare("SELECT * FROM resources WHERE id = ?");
$stmt->bind_param("i", $resource_id);
$stmt->execute();
$result = $stmt->get_result();
$resource = $result->fetch_assoc();

if (!$resource) {
    echo "<h2>Resource not found.</h2>";
    exit();
}

// Handle reservation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reserve_start_date = $_POST['reserve_start_date'];
    $reserve_start_time = $_POST['reserve_start_time'];
    $reserve_end_date   = $_POST['reserve_end_date'];
    $reserve_end_time   = $_POST['reserve_end_time'];

    // time_in and time_out will be NULL initially
    $time_in = NULL;
    $time_out = NULL;

    // Combine date + time for datetime format
    $reserve_start = $reserve_start_date . ' ' . $reserve_start_time . ':00';
    $reserve_end   = $reserve_end_date   . ' ' . $reserve_end_time   . ':00';

    // Validate reserve_end > reserve_start
    if (strtotime($reserve_end) <= strtotime($reserve_start)) {
        echo "<script>alert('End date/time must be after start date/time.');</script>";
    } else {
        // Insert reservation
        $stmt = $conn->prepare("INSERT INTO reservations (user_id, resource_id, reserve_start, reserve_end, time_in, time_out) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissss", $user_id, $resource_id, $reserve_start, $reserve_end, $time_in, $time_out);
        if ($stmt->execute()) {
            echo "<script>alert('Reservation successful!'); window.location.href='my_reservations.php';</script>";
            exit();
        } else {
            echo "<script>alert('Failed to reserve. Please try again.');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserve <?php echo htmlspecialchars($resource['name']); ?></title>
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
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .reservation-container {
            max-width: 600px;
            width: 100%;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(76, 175, 80, 0.1);
            overflow: hidden;
            border: 2px solid #e8f5e8;
        }

        .reservation-header {
            background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%);
            padding: 30px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .reservation-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: repeating-linear-gradient(
                45deg,
                transparent,
                transparent 10px,
                rgba(255,255,255,0.05) 10px,
                rgba(255,255,255,0.05) 20px
            );
            animation: slide 20s linear infinite;
        }

        @keyframes slide {
            0% { transform: translateX(-100%) translateY(-100%); }
            100% { transform: translateX(100%) translateY(100%); }
        }

        .reservation-header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }

        .reservation-header .resource-name {
            font-size: 20px;
            opacity: 0.95;
            font-weight: 300;
            position: relative;
            z-index: 1;
        }

        .resource-info {
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
            padding: 12px 20px;
            border-radius: 25px;
            display: inline-flex;
            align-items: center;
            gap: 15px;
            margin-top: 15px;
            backdrop-filter: blur(10px);
            position: relative;
            z-index: 1;
        }

        .resource-info .info-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
        }

        .form-content {
            padding: 40px;
        }

        .form-section {
            margin-bottom: 35px;
        }

        .form-section:last-child {
            margin-bottom: 0;
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #2d5a27;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-icon {
            font-size: 20px;
        }

        .input-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .input-field {
            position: relative;
        }

        .input-field.full-width {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            font-weight: 500;
            color: #2d5a27;
            margin-bottom: 8px;
            font-size: 14px;
            letter-spacing: 0.3px;
        }

        input[type="date"],
        input[type="time"] {
            width: 100%;
            padding: 15px;
            border: 2px solid #e8f5e8;
            border-radius: 12px;
            font-size: 16px;
            background: #fafffe;
            transition: all 0.3s ease;
            color: #2d5a27;
        }

        input[type="date"]:focus,
        input[type="time"]:focus {
            outline: none;
            border-color: #4caf50;
            background: white;
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.1);
            transform: translateY(-1px);
        }

        input[type="date"]:hover,
        input[type="time"]:hover {
            border-color: #81c784;
            background: white;
        }

        .submit-section {
            background: #f8fff8;
            margin: 0 -40px -40px;
            padding: 30px 40px;
            border-top: 2px solid #e8f5e8;
        }

        .submit-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #4caf50 0%, #2e7d32 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            position: relative;
            overflow: hidden;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .info-tip {
            background: #e8f5e8;
            border-left: 4px solid #4caf50;
            padding: 15px;
            border-radius: 0 8px 8px 0;
            margin-top: 20px;
            font-size: 14px;
            color: #2d5a27;
        }

        .info-tip-icon {
            margin-right: 8px;
        }

        /* Date/Time input styling improvements */
        input[type="date"]::-webkit-calendar-picker-indicator,
        input[type="time"]::-webkit-calendar-picker-indicator {
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='%234caf50' viewBox='0 0 24 24'%3E%3Cpath d='M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z'/%3E%3C/svg%3E") no-repeat;
            background-size: 20px;
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        input[type="time"]::-webkit-calendar-picker-indicator {
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='%234caf50' viewBox='0 0 24 24'%3E%3Cpath d='M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2M16.2,16.2L11,13V7H12.5V12.2L17,14.7L16.2,16.2Z'/%3E%3C/svg%3E") no-repeat;
            background-size: 20px;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .reservation-container {
                border-radius: 15px;
            }

            .reservation-header {
                padding: 25px 20px;
            }

            .reservation-header h1 {
                font-size: 24px;
            }

            .reservation-header .resource-name {
                font-size: 18px;
            }

            .resource-info {
                flex-direction: column;
                gap: 8px;
            }

            .form-content {
                padding: 30px 25px;
            }

            .input-group {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .submit-section {
                margin: 0 -25px -25px;
                padding: 25px;
            }

            .submit-btn {
                padding: 16px;
                font-size: 16px;
            }
        }

        /* Loading state for form submission */
        .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .submit-btn.loading::after {
            content: '';
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            display: inline-block;
            animation: spin 1s linear infinite;
            margin-left: 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Focus states for better accessibility */
        .submit-btn:focus {
            outline: 3px solid rgba(76, 175, 80, 0.3);
            outline-offset: 2px;
        }

        input:focus {
            outline: none;
        }
    </style>
</head>
<body>

<div class="reservation-container">
    <div class="reservation-header">
        <h1>Make a Reservation</h1>
        <div class="resource-name"><?php echo htmlspecialchars($resource['name']); ?></div>
        <div class="resource-info">
            <?php if (isset($resource['pax']) && $resource['pax']): ?>
                <div class="info-item">
                    <span>👥</span>
                    <span><?php echo (int)$resource['pax']; ?> pax capacity</span>
                </div>
            <?php endif; ?>
            <?php if (isset($resource['type']) && $resource['type']): ?>
                <div class="info-item">
                    <span>🏷️</span>
                    <span><?php echo htmlspecialchars($resource['type']); ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-content">
        <form method="POST" id="reservationForm">
            <div class="form-section">
                <div class="section-title">
                    <span class="section-icon">📅</span>
                    <span>Reservation Start</span>
                </div>
                <div class="input-group">
                    <div class="input-field">
                        <label for="reserve_start_date">Start Date</label>
                        <input type="date" id="reserve_start_date" name="reserve_start_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="input-field">
                        <label for="reserve_start_time">Start Time</label>
                        <input type="time" id="reserve_start_time" name="reserve_start_time" required>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-title">
                    <span class="section-icon">🏁</span>
                    <span>Reservation End</span>
                </div>
                <div class="input-group">
                    <div class="input-field">
                        <label for="reserve_end_date">End Date</label>
                        <input type="date" id="reserve_end_date" name="reserve_end_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="input-field">
                        <label for="reserve_end_time">End Time</label>
                        <input type="time" id="reserve_end_time" name="reserve_end_time" required>
                    </div>
                </div>
            </div>

            <div class="info-tip">
                <span class="info-tip-icon">💡</span>
                <strong>Reservation Note:</strong> Your reservation request will be reviewed. Check your reservations page for updates.
            </div>
        </form>
    </div>

    <div class="submit-section">
        <button type="submit" form="reservationForm" class="submit-btn" id="submitBtn">
            Confirm Reservation
        </button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('reservationForm');
    const submitBtn = document.getElementById('submitBtn');
    const startDateInput = document.getElementById('reserve_start_date');
    const endDateInput = document.getElementById('reserve_end_date');
    const startTimeInput = document.getElementById('reserve_start_time');
    const endTimeInput = document.getElementById('reserve_end_time');

    // Set minimum date to today
    const today = new Date().toISOString().split('T')[0];
    startDateInput.setAttribute('min', today);
    endDateInput.setAttribute('min', today);

    // Update end date minimum when start date changes
    startDateInput.addEventListener('change', function() {
        endDateInput.setAttribute('min', this.value);
        if (endDateInput.value && endDateInput.value < this.value) {
            endDateInput.value = this.value;
        }
    });

    // Form validation
    form.addEventListener('submit', function(e) {
        const startDate = new Date(startDateInput.value);
        const endDate = new Date(endDateInput.value);
        const startTime = startTimeInput.value;
        const endTime = endTimeInput.value;

        // Validate dates
        if (endDate < startDate) {
            e.preventDefault();
            alert('End date cannot be earlier than start date.');
            return;
        }

        // Validate times if same date
        if (startDate.getTime() === endDate.getTime()) {
            if (endTime <= startTime) {
                e.preventDefault();
                alert('End time must be later than start time for same-day reservations.');
                return;
            }
        }

        // Show loading state
        submitBtn.disabled = true;
        submitBtn.classList.add('loading');
        submitBtn.innerHTML = 'Processing...';
    });

    // Add smooth focus transitions
    const inputs = document.querySelectorAll('input[type="date"], input[type="time"]');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    });
});
</script>

</body>
</html>