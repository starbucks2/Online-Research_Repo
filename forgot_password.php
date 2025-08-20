<?php
session_start();
include 'db.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    try {
        // Check if email exists
        $stmt = $conn->prepare("SELECT id, firstname FROM students WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token in database
            $stmt = $conn->prepare("UPDATE students SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
            $stmt->execute([$token, $expiry, $user['id']]);

            // Load email configuration
            $mail_config = require 'config/mail.php';

            // Create new PHPMailer instance
            $mail = new PHPMailer(true);

            // Server settings
            $mail->isSMTP();
            $mail->Host = $mail_config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $mail_config['username'];
            $mail->Password = $mail_config['password'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $mail_config['port'];

            // Recipients
            $mail->setFrom($mail_config['from_email'], $mail_config['from_name']);
            $mail->addAddress($email, $user['firstname']);

            // Content
            $mail->isHTML(true);
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/Becuran/reset_password.php?token=" . $token;



            
            $mail->Subject = 'Password Reset Request';
            $mail->Body = "
    <div style='font-family: Arial, sans-serif; background: #f9fafb; padding: 30px; border-radius: 10px; max-width: 600px; margin: auto; color: #111827;'>
        <div style='text-align: center; margin-bottom: 20px;'>
            <img src='https://yourdomain.com/path/to/Bnhslogo.png' alt='BNHS Logo' style='width: 80px;'>
        </div>
        <h2 style='color: #2563eb;'>Password Reset Request</h2>
        <p>Hi {$user['firstname']},</p>
        <p>We received a request to reset your password for your account. Click the button below to reset your password:</p>
        <div style='text-align: center; margin: 30px 0;'>
            <a href='{$reset_link}' style='background-color: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Reset Password</a>
        </div>
        <p>If the button above doesn't work, paste this link in your browser:</p>
        <p style='word-wrap: break-word; font-size: 14px;'>{$reset_link}</p>
        <p><strong>Note:</strong> This link will expire in 1 hour.</p>
        <hr style='margin: 20px 0;'>
        <p style='font-size: 13px; color: #6b7280;'>If you did not request a password reset, you can safely ignore this email.</p>
        <p style='font-size: 13px; color: #6b7280;'>– BNHS Research Repository Team</p>
    </div>
";


            $mail->send();
            $_SESSION['success'] = "Password reset instructions have been sent to your email.";
        } else {
            // Don't reveal if email exists or not
            $_SESSION['success'] = "If your email is registered, you will receive password reset instructions.";
        }
        
        header("Location: login.php");
        exit();
    } catch (Exception $e) {
        // Log the error for debugging
        error_log("Password Reset Error: " . $e->getMessage());
        $_SESSION['error'] = "An error occurred. Please try again later.";
        header("Location: forgot_password.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background-image: url('images/bnhsbackground.jpg');
            background-size: cover;
            background-position: center;
        }
        .overlay {
            background-color: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="overlay p-8 rounded-lg shadow-md w-full max-w-md">
        <div class="flex justify-center mb-4">
            <img src="Bnhslogo.png" alt="Logo" class="w-16 h-16">
        </div>
        <h2 class="text-2xl font-bold mb-4 text-center text-gray-800">Forgot Password</h2>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
            </div>
        <?php endif; ?>

        <form action="forgot_password.php" method="POST">
            <div class="mb-4">
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" name="email" id="email" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md" required>
            </div>

            <button type="submit" class="w-full bg-blue-500 text-white py-2 px-4 rounded-md hover:bg-blue-600">Send Reset Link</button>
        </form>

        <p class="mt-4 text-center text-sm text-gray-600">
            Remember your password? <a href="login.php" class="text-blue-500 hover:text-blue-700">Login here</a>
        </p>
    </div>
</body>
</html>