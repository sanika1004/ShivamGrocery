<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

include "config.php";

$input = file_get_contents("php://input");
$data  = json_decode($input, true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "Invalid input."]);
    exit;
}

$email        = trim($data['email']        ?? '');
$otp          = trim($data['otp']          ?? '');
$new_password = trim($data['new_password'] ?? '');

if (empty($email) || empty($otp) || empty($new_password)) {
    echo json_encode(["success" => false, "message" => "All fields are required."]);
    exit;
}

if (strlen($new_password) < 8) {
    echo json_encode(["success" => false, "message" => "Password must be at least 8 characters."]);
    exit;
}

$email_esc = $conn->real_escape_string($email);
$otp_esc   = $conn->real_escape_string($otp);
$now       = date("Y-m-d H:i:s");

// Verify OTP and expiry
$result = $conn->query(
    "SELECT user_id FROM users
     WHERE email = '$email_esc'
       AND otp = '$otp_esc'
       AND otp_expiry >= '$now'
       AND is_verified = 1"
);

if (!$result || $result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Invalid or expired OTP."]);
    exit;
}

$user    = $result->fetch_assoc();
$user_id = $user['user_id'];

// Hash new password and update; clear OTP
$hash = password_hash($new_password, PASSWORD_DEFAULT);
$hash_esc = $conn->real_escape_string($hash);

$update = $conn->query(
    "UPDATE users SET password = '$hash_esc', otp = NULL, otp_expiry = NULL WHERE user_id = $user_id"
);

if ($update) {
    echo json_encode(["success" => true, "message" => "Password reset successfully."]);
} else {
    echo json_encode(["success" => false, "message" => "Database error. Please try again."]);
}
exit;
?>
