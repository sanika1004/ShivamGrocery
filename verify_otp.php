<?php
header('Content-Type: application/json');
include "config.php";

$data      = json_decode(file_get_contents("php://input"), true);
$otp_input = trim($data['otp']   ?? '');
$email     = trim($data['email'] ?? '');

// Validate inputs
if (empty($email) || empty($otp_input)) {
    echo json_encode(["status" => "error", "message" => "Email and OTP are required."]);
    exit;
}

$email_esc = $conn->real_escape_string($email);

// Fetch OTP and expiry from database
$result = $conn->query("SELECT otp, otp_expiry FROM users WHERE email='$email_esc' AND is_verified=0");

if (!$result || $result->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "User not found or already verified."]);
    exit;
}

$row = $result->fetch_assoc();

// Check expiry FIRST
if (strtotime($row['otp_expiry']) < time()) {
    echo json_encode(["status" => "error", "message" => "OTP expired. Please sign up again."]);
    exit;
}

// Then check OTP value
if ($row['otp'] != $otp_input) {
    echo json_encode(["status" => "error", "message" => "Incorrect OTP. Please try again."]);
    exit;
}

// OTP is correct — mark user as verified
$conn->query("UPDATE users SET is_verified=1, otp=NULL, otp_expiry=NULL WHERE email='$email_esc'");

echo json_encode(["status" => "success", "message" => "Account verified successfully!"]);
?>
