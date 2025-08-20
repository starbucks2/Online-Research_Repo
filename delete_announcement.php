<?php
session_start();
include 'db.php';

// Check if admin or sub-admin is logged in
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['subadmin_id'])) {
    $_SESSION['error'] = "You must be logged in as an admin or sub-admin.";
    header("Location: admin_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];

    $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->execute([$id]);

    $_SESSION['success'] = "Announcement deleted successfully.";
}

header("Location: announcements.php");
exit();
