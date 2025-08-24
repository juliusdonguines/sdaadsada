<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $status = $_POST['status'] === 'offline' ? 'offline' : 'online';

    // Update status only
    $stmt = $conn->prepare("UPDATE resources SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();

    header("Location: admin_dashboard.php");
    exit;
}
