<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include "config.php";

$data  = json_decode(file_get_contents("php://input"), true);
$email = trim($data['email'] ?? '');

if (empty($email)) {
    echo json_encode(["status" => "error", "message" => "Email is required."]);
    exit;
}

$email_esc = $conn->real_escape_string($email);

// Check user exists and is not yet verified
$res = $conn->query("SELECT user_id, name FROM users WHERE email='$email_esc' AND is_verified=0");
if (!$res || $res->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found or already verified."]);
    exit;
}

$user = $res->fetch_assoc();
$name = $user['name'];

// Generate new OTP
$otp    = rand(100000, 999999);
$expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

$conn->query("UPDATE users SET otp='$otp', otp_expiry='$expiry' WHERE email='$email_esc'");

// ── Send via PHPMailer (Gmail SMTPS port 465) ────────────────────────────────
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$gmail_user = 'your email;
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
    $mail->isHTML(false);
    $mail->Subject = 'New OTP - ShivamGrocery';
    $mail->Body    = "Hello $name,\n\nYour new OTP is:\n\n  $otp\n\nValid for 10 minutes.\n\n– ShivamGrocery Team";

    $mail->send();
    echo json_encode(["status" => "success", "message" => "OTP resent to your email."]);

} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => "Could not send email. Please try again."]);
}
exit;
?>