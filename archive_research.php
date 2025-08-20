<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    $_SESSION['error'] = "Unauthorized access.";
    header("Location: admin_login.php");
    exit();
}

if (isset($_POST['research_id'])) {
    $research_id = $_POST['research_id'];

    try {
        // Set status to 2 = Archived
        $stmt = $conn->prepare("UPDATE research_submission SET status = 2 WHERE id = ?");
        if ($stmt->execute([$research_id])) {
            $_SESSION['success'] = "Research successfully archived.";
        } else {
            $_SESSION['error'] = "Failed to archive research.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "No research ID provided.";
}

header("Location: research_approvals.php");
exit();
