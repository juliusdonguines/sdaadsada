<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch all resources of type "Room"
$type = 'Cottage';
$stmt = $conn->prepare("SELECT id, name, pax, images FROM resources WHERE type = ?");
$stmt->bind_param("s", $type);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Rooms</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9f9f9; padding: 40px; }
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            margin: 20px auto;
            padding: 20px;
            max-width: 600px;
        }
        .card img {
            max-width: 100%;
            border-radius: 10px;
        }
        h2 { margin-bottom: 10px; }
        p { color: #555; }
    </style>
</head>
<body>

<h1>Room Listings</h1>

<?php while ($row = $result->fetch_assoc()): ?>
    <div class="card">
        <h2><?php echo htmlspecialchars($row['name']); ?></h2>
        <p>Capacity: <?php echo (int)$row['pax']; ?> pax</p>
        <?php
        $images = explode(',', $row['images']);
        foreach ($images as $img):
            if (!empty($img)):
        ?>
            <img src="uploads/<?php echo htmlspecialchars($img); ?>" alt="Image">
        <?php endif; endforeach; ?>
    </div>
<?php endwhile; ?>

</body>
</html>
