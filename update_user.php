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

$user_id = intval($data['user_id'] ?? 0);
$name    = trim($data['name']    ?? '');
$email   = trim($data['email']   ?? '');
$phone   = trim($data['phone']   ?? '');
$pincode = trim($data['pincode'] ?? '');
$address = trim($data['address'] ?? '');

if ($user_id === 0) {
    echo json_encode(["success" => false, "message" => "User ID is required."]);
    exit;
}

if (empty($name) || empty($email) || empty($phone) || empty($address)) {
    echo json_encode(["success" => false, "message" => "All fields are required."]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["success" => false, "message" => "Invalid email format."]);
    exit;
}

if (!preg_match('/^[0-9]{10}$/', $phone)) {
    echo json_encode(["success" => false, "message" => "Phone must be 10 digits."]);
    exit;
}

// Escape values
$name_esc    = $conn->real_escape_string($name);
$email_esc   = $conn->real_escape_string($email);
$phone_esc   = $conn->real_escape_string($phone);
$pincode_esc = $conn->real_escape_string($pincode);
$address_esc = $conn->real_escape_string($address);

$sql = "UPDATE users SET
            name    = '$name_esc',
            email   = '$email_esc',
            phone   = '$phone_esc',
            pincode = '$pincode_esc',
            address = '$address_esc'
        WHERE user_id = $user_id";

if ($conn->query($sql)) {
    echo json_encode(["success" => true, "message" => "Profile updated successfully."]);
} else {
    echo json_encode(["success" => false, "message" => "Database update failed: " . $conn->error]);
}
exit;
?>
