<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Corrected SQL: use review and rating
$sql = "
    SELECT rv.id, rv.review, rv.rating, rv.created_at, u.username, r.name AS resource_name, r.type,
           b.start_date, b.end_date
    FROM reviews rv
    JOIN users u ON rv.user_id = u.id
    JOIN bookings b ON rv.booking_id = b.id
    JOIN resources r ON b.resource_id = r.id
    ORDER BY rv.created_at DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>All User Reviews</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f7;
            padding: 40px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
        }

        .review-card {
            border: 1px solid #ddd;
            border-left: 5px solid #2e7d32;
            margin-bottom: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            background: #fafafa;
        }

        .review-card h4 {
            margin: 0;
            color: #333;
        }

        .review-card p {
            margin: 8px 0 5px;
            color: #555;
        }

        .meta {
            font-size: 13px;
            color: #888;
        }

        .stars {
            color: #ffa000;
            font-size: 16px;
            margin-top: 4px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>User Reviews</h2>

    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="review-card">
                <h4>@<?php echo htmlspecialchars($row['username']); ?> reviewed <?php echo htmlspecialchars($row['resource_name']); ?> (<?php echo $row['type']; ?>)</h4>
                <div class="meta">
                    Stay: <?php echo $row['start_date']; ?> to <?php echo $row['end_date']; ?> |
                    Submitted: <?php echo date("F d, Y h:i A", strtotime($row['created_at'])); ?>
                </div>
                <div class="stars">
                    <?php
                        $rating = (int)$row['rating'];
                        echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
                    ?>
                </div>
                <p><?php echo $row['review'] ? htmlspecialchars($row['review']) : '<em>No comment provided.</em>'; ?></p>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No reviews yet.</p>
    <?php endif; ?>
</div>

</body>
</html>
