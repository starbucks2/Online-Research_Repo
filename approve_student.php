<?php 
    session_start();
    if(isset($_POST["email"])){
        include('connect/connection.php');
        $email = $_POST["email"];

        // Approve the student in the database
        $update = mysqli_query($connect, "UPDATE students SET is_verified=1 WHERE email='$email'");
        if(!$update){
            echo '<script>alert("Failed to approve student.");window.history.back();</script>';
            exit();
        }
        // Send approval email
        require "Mail/phpmailer/PHPMailerAutoload.php";
        $mail = new PHPMailer;
        $mail->isSMTP();
        $mail->Host='smtp.gmail.com';
        $mail->Port=587;
        $mail->SMTPAuth=true;
        $mail->SMTPSecure='tls';
        $mail->Username='juntillaroy@gmail.com';
        $mail->Password='keto nfia djvw lpya';
        $mail->setFrom('juntillaroy@gmail.com', 'Online Research Repository');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject="Your Online Research Repository Account Has Been Approved";
        $mail->Body="<b>Dear Student,</b><br><br>Your account has been <span style='color:green;'>approved</span>! You can now log in to the Online Research Repository.<br><br><a href='http://localhost/Becuran/login.php'>Click here to login</a><br><br>Regards,<br><b>Online Research Repository Admin</b>";
        if(!$mail->send()){
            echo '<script>alert("Failed to send approval email. Please check the email address.");window.history.back();</script>';
        } else {
            echo '<script>alert("Student approved and notified via email.");window.location.replace("verify_student.php");</script>';
        }
    }
?>