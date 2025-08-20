<?php
session_start();
include 'db.php'; // Database connection

if (!isset($_SESSION['admin_id'])) {
    $_SESSION['error'] = "Unauthorized access.";
    header("Location: admin_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_id'])) {
    $student_id = $_POST['student_id'];

    try {
        // Delete the student record
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$student_id]);

        $_SESSION['success'] = "Student rejected and removed successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to reject student: " . $e->getMessage();
    }
}

header("Location: verify_students.php");
exit();
?>
