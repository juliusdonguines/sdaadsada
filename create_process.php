<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['username'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Validate and sanitize input
$type = trim($_POST['type'] ?? '');
$name = trim($_POST['name'] ?? '');
$pax = intval($_POST['pax'] ?? 0);
$price = floatval($_POST['price'] ?? 0);

if ($type === '' || $name === '' || $pax <= 0 || $price <= 0) {
    echo "<script>alert('Please fill in all required fields correctly.'); window.history.back();</script>";
    exit();
}

// Handle image uploads
$uploadedImages = [];
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];

if (!empty($_FILES['images']['name'][0])) {
    foreach ($_FILES['images']['tmp_name'] as $index => $tmpName) {
        $fileType = $_FILES['images']['type'][$index];
        $fileName = basename($_FILES['images']['name'][$index]);

        if (in_array($fileType, $allowedTypes)) {
            $newFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9\._-]/', '_', $fileName);
            $destination = 'uploads/' . $newFileName;

            if (move_uploaded_file($tmpName, $destination)) {
                $uploadedImages[] = $newFileName;
            }
        }
    }
}

$imagesString = implode(',', $uploadedImages);

// Insert into database
$stmt = $conn->prepare("INSERT INTO resources (type, name, pax, price, images, is_available) VALUES (?, ?, ?, ?, ?, 1)");
$stmt->bind_param("ssids", $type, $name, $pax, $price, $imagesString);

if ($stmt->execute()) {
    echo "<script>alert('Resource created successfully.'); window.location.href = 'admin_dashboard.php';</script>";
} else {
    echo "<script>alert('Error creating resource.'); window.history.back();</script>";
}

$stmt->close();
$conn->close();
?>
