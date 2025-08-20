<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $deadline = $_POST['deadline'];
    $content = $_POST['content'];

    $stmt = $conn->prepare("UPDATE announcements SET title = ?, content = ?, deadline = ? WHERE id = ?");
    $stmt->execute([$title, $content, $deadline, $id]);

    $_SESSION['success'] = "Announcement updated successfully.";
    header("Location: announcements.php");
    exit();
}
?>
