<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("UPDATE research_submission SET is_archived = 0 WHERE id = ?");
    if ($stmt->execute([$id])) {
        $_SESSION['bg_success'] = "Research paper restored successfully.";
    } else {
        $_SESSION['bg_success'] = "Failed to restore paper.";
    }
}

header("Location: archived_research.php");
exit();
