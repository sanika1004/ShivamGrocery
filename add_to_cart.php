<?php
header('Content-Type: application/json');
session_start();
include "config.php";

$input = file_get_contents("php://input");
$data  = json_decode($input, true);

$user_id    = intval($data['user_id']    ?? $_SESSION['user_id'] ?? 0);
$product_id = intval($data['product_id'] ?? 0);
$quantity   = intval($data['quantity']   ?? 1);

if ($user_id === 0 || $product_id === 0) {
    echo json_encode(["status" => "error", "message" => "User ID and Product ID required"]);
    exit;
}

if ($quantity < 1) $quantity = 1;

// Upsert: if row exists increment qty, else insert
$check = $conn->query("SELECT cart_id, quantity FROM cart WHERE user_id = $user_id AND product_id = $product_id");

if ($check && $check->num_rows > 0) {
    $row      = $check->fetch_assoc();
    $new_qty  = $row['quantity'] + $quantity;
    $cart_id  = $row['cart_id'];
    $conn->query("UPDATE cart SET quantity = $new_qty WHERE cart_id = $cart_id");
    echo json_encode(["status" => "success", "cart_id" => $cart_id, "quantity" => $new_qty]);
} else {
    $conn->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $quantity)");
    $cart_id = $conn->insert_id;
    echo json_encode(["status" => "success", "cart_id" => $cart_id, "quantity" => $quantity]);
}
?>
