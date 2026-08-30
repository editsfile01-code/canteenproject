<?php
session_start();

require_once "db.php";
require_once "mail.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);

    if (empty($email)) {
        header("Location: ../forgot_password.php?error=Please enter your email.");
        exit();
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        header("Location: ../forgot_password.php?error=Email not registered.");
        exit();
    }

    // Generate 6-digit OTP
    $otp = random_int(100000, 999999);

    // OTP expires after 10 minutes
    $expires = date("Y-m-d H:i:s", strtotime("+10 minutes"));

    // Delete any previous OTP for this email
    $delete = $conn->prepare("DELETE FROM password_resets WHERE email=?");
    $delete->bind_param("s", $email);
    $delete->execute();

    // Insert new OTP
    $insert = $conn->prepare(
        "INSERT INTO password_resets (email, otp, expires_at)
         VALUES (?, ?, ?)"
    );
    $insert->bind_param("sss", $email, $otp, $expires);

    if (!$insert->execute()) {
        header("Location: ../forgot_password.php?error=Database error.");
        exit();
    }

    // Send OTP email
    if (sendOTP($email, $otp)) {

        $_SESSION['reset_email'] = $email;

        header("Location: ../verify_otp.php");
        exit();

    } else {

        header("Location: ../forgot_password.php?error=Unable to send OTP. Check Gmail SMTP settings.");
        exit();

    }

} else {

    header("Location: ../forgot_password.php");
    exit();

}
?>