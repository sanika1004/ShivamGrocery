<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
session_start();

include "config.php";

$input = file_get_contents("php://input");
$data  = json_decode($input, true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "Invalid input"]);
    exit;
}

$email    = trim($data['email']    ?? '');
$password = $data['password'] ?? '';  //  do NOT trim passwords

if (empty($email) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Email and password are required."]);
    exit;
}

// Fetch user by email
$email_esc = $conn->real_escape_string($email);
$result = $conn->query("SELECT * FROM users WHERE email = '$email_esc' AND is_verified = 1");

if (!$result || $result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Account not found or not yet verified."]);
    exit;
}

$user = $result->fetch_assoc();

// Verify password
if (!password_verify($password, $user['password'])) {
    echo json_encode(["success" => false, "message" => "Incorrect password."]);
    exit;
}

// Build user object to store in localStorage (exclude sensitive fields)
$userObj = [
    "user_id" => $user['user_id'],
    "name"    => $user['name'],
    "email"   => $user['email'],
    "phone"   => $user['phone'],
    "pincode" => $user['pincode'],
    "address" => $user['address']
];

echo json_encode(["success" => true, "user" => $userObj]);
exit;
?>
