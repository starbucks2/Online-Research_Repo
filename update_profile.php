<?php
session_start();
require 'db.php'; // Database connection

// Ensure user is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$firstname = isset($_POST['firstname']) ? trim($_POST['firstname']) : '';
$middlename = isset($_POST['middlename']) ? trim($_POST['middlename']) : '';
$lastname = isset($_POST['lastname']) ? trim($_POST['lastname']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$strand = isset($_POST['strand']) ? trim($_POST['strand']) : '';
$profile_pic_name = $_FILES['profile_pic']['name'];
$upload_dir = 'images/';
$updated_profile_pic = '';

// Handle profile picture upload if provided
if (!empty($profile_pic_name)) {
    $target_file = $upload_dir . basename($profile_pic_name);
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Validate image
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    if (in_array($imageFileType, $allowed_types)) {
        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_file)) {
            $updated_profile_pic = basename($profile_pic_name);
        }
    }
}

try {
    // Start transaction
    $conn->beginTransaction();

    // Handle password change if provided
    if (!empty($_POST['current_password']) && !empty($_POST['new_password']) && !empty($_POST['confirm_password'])) {
        // Verify current password
        $stmt = $conn->prepare("SELECT password FROM students WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $current_hash = $stmt->fetchColumn();

        if (!password_verify($_POST['current_password'], $current_hash)) {
            throw new Exception("Current password is incorrect");
        }

        // Verify new passwords match
        if ($_POST['new_password'] !== $_POST['confirm_password']) {
            throw new Exception("New passwords do not match");
        }

        // Validate password strength
        if (strlen($_POST['new_password']) < 8) {
            throw new Exception("Password must be at least 8 characters long");
        }

        // Hash new password
        $new_password_hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

        // Update password
        $stmt = $conn->prepare("UPDATE students SET password = ? WHERE student_id = ?");
        $stmt->execute([$new_password_hash, $student_id]);
    }


    // Always update firstname, middlename, lastname, email, strand, and optionally profile_pic
    if ($updated_profile_pic) {
        $sql = "UPDATE students SET firstname = ?, middlename = ?, lastname = ?, email = ?, strand = ?, profile_pic = ? WHERE student_id = ?";
        $params = [$firstname, $middlename, $lastname, $email, $strand, $updated_profile_pic, $student_id];
        $_SESSION['profile_pic'] = $updated_profile_pic;
    } else {
        $sql = "UPDATE students SET firstname = ?, middlename = ?, lastname = ?, email = ?, strand = ? WHERE student_id = ?";
        $params = [$firstname, $middlename, $lastname, $email, $strand, $student_id];
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    // Update session values
    $_SESSION['firstname'] = $firstname;
    $_SESSION['middlename'] = $middlename;
    $_SESSION['lastname'] = $lastname;
    $_SESSION['email'] = $email;
    $_SESSION['strand'] = $strand;

    // Commit transaction
    $conn->commit();
    
    $_SESSION['success'] = "Profile updated successfully";
    header("Location: student_dashboard.php");
    exit();

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollBack();
    $_SESSION['error'] = "Error updating profile: " . $e->getMessage();
    header("Location: student_dashboard.php");
    exit();
}
?>