<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include "config.php";

$input = file_get_contents("php://input");
$data  = json_decode($input, true);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit;
}

$name     = trim($data['name']     ?? '');
$email    = trim($data['email']    ?? '');
$phone    = trim($data['phone']    ?? '');
$pincode  = trim($data['pincode']  ?? '');
$address  = trim($data['address']  ?? '');
$password =       $data['password'] ?? '';  // do NOT trim passwords

// Validation
if (empty($name) || empty($email) || empty($phone) || empty($pincode) || empty($address) || empty($password)) {
    echo json_encode(["status" => "error", "message" => "All fields required"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => "error", "message" => "Invalid email format"]);
    exit;
}

if (!preg_match('/^[0-9]{10}$/', $phone)) {
    echo json_encode(["status" => "error", "message" => "Phone must be 10 digits"]);
    exit;
}

$pin = intval($pincode);
if ($pin < 421201 || $pin > 421205) {
    echo json_encode(["status" => "error", "message" => "Delivery not available in your area"]);
    exit;
}

if (strlen($address) < 10) {
    echo json_encode(["status" => "error", "message" => "Address too short (min 10 characters)"]);
    exit;
}

if (strlen($password) < 8) {
    echo json_encode(["status" => "error", "message" => "Password must be at least 8 characters"]);
    exit;
}

// Check duplicate email
$email_escaped = $conn->real_escape_string($email);
$check = $conn->query("SELECT user_id FROM users WHERE email='$email_escaped'");
if ($check && $check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Email already registered"]);
    exit;
}

// Generate OTP
$otp    = rand(100000, 999999);
$expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

// Insert user (unverified)
$name_escaped    = $conn->real_escape_string($name);
$phone_escaped   = $conn->real_escape_string($phone);
$address_escaped = $conn->real_escape_string($address);
$pincode_escaped = $conn->real_escape_string($pincode);
$hash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (name, email, phone, address, pincode, password, otp, otp_expiry, is_verified)
        VALUES ('$name_escaped', '$email_escaped', '$phone_escaped', '$address_escaped',
                '$pincode_escaped', '$hash', '$otp', '$expiry', 0)";

if (!$conn->query($sql)) {
    echo json_encode(["status" => "error", "message" => "Registration failed. Please try again."]);
    exit;
}

$user_id = $conn->insert_id;

// ── Send OTP via PHPMailer (Gmail SMTPS port 465) ────────────────────────────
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
    $mail->isHTML(false);
    $mail->Subject = 'OTP Verification - ShivamGrocery';
    $mail->Body    = "Hello $name,\n\n"
                   . "Your OTP for ShivamGrocery registration is:\n\n"
                   . "  $otp\n\n"
                   . "Valid for 10 minutes. Do not share this OTP with anyone.\n\n"
                   . "– ShivamGrocery Team";

    $mail->send();
    echo json_encode(["status" => "success", "email" => $email]);

} catch (Exception $e) {
    // Remove orphan row so user can retry with same email
    $conn->query("DELETE FROM users WHERE user_id = $user_id");
    echo json_encode(["status" => "error", "message" => "Could not send OTP email. Please try again."]);
}

exit;
?>