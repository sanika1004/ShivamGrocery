<?php
header('Content-Type: application/json');
include "config.php";

$input = file_get_contents("php://input");
$data  = json_decode($input, true);

$cart_id  = intval($data['cart_id']  ?? 0);
$quantity = intval($data['quantity'] ?? 0);
$user_id  = intval($data['user_id']  ?? 0);

if ($cart_id === 0 || $quantity < 1 || $user_id === 0) {
    echo json_encode(["status" => "error", "message" => "Cart ID, user ID, and valid quantity required"]);
    exit;
}

if ($conn->query("UPDATE cart SET quantity = $quantity WHERE cart_id = $cart_id AND user_id = $user_id")) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => "Update failed"]);
}
?>
