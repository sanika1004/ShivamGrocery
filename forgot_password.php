<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include "config.php";

$input = file_get_contents("php://input");
$data  = json_decode($input, true);

if (!$data || empty($data['email'])) {
    echo json_encode(["success" => false, "message" => "Email is required."]);
    exit;
}

$email = trim($data['email']);

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["success" => false, "message" => "Invalid email format."]);
    exit;
}

// Check if email exists and is verified
$email_esc = $conn->real_escape_string($email);
$result = $conn->query("SELECT user_id, name FROM users WHERE email = '$email_esc' AND is_verified = 1");

if (!$result || $result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "No verified account found with this email."]);
    exit;
}

$user = $result->fetch_assoc();
$name = $user['name'];

// Generate reset OTP
$otp    = rand(100000, 999999);
$expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

$conn->query("UPDATE users SET otp = '$otp', otp_expiry = '$expiry' WHERE email = '$email_esc'");

// ── Send via PHPMailer (Gmail SMTPS port 465) ────────────────────────────────
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$gmail_user = 'your email';
$gmail_pass = 'abcdefghijklmno';

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $gmail_user;
    $mail->Password   = $gmail_pass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;   // implicit SSL
    $mail->Port       = 465;

    $mail->setFrom($gmail_user, 'ShivamGrocery');
    $mail->addAddress($email, $name);
    $mail->isHTML(true);
    $mail->Subject = 'Password Reset OTP - ShivamGrocery';
    $mail->Body    = "
        <div style='font-family: Arial; padding: 20px;'>
            <h2 style='color: #5C3A21;'>Password Reset - ShivamGrocery</h2>
            <p>Hello <b>$name</b>,</p>
            <p>Your OTP to reset your password is:</p>
            <h1 style='color: #D4A017; font-size: 48px; letter-spacing: 5px;'>$otp</h1>
            <p>This OTP is valid for <b>10 minutes</b>.</p>
            <p>If you did not request a password reset, please ignore this email.</p>
        </div>
    ";
    $mail->AltBody = "Hello $name,\n\nYour password reset OTP is: $otp\n\nValid for 10 minutes.";

    $mail->send();
    echo json_encode(["success" => true]);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Could not send email. Please try again later."]);
}
exit;
?>
