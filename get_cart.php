<?php
header('Content-Type: application/json');
session_start();
include "config.php";

$input = file_get_contents("php://input");
$data  = json_decode($input, true);

// Accept user_id from POST body or session
$user_id = intval($data['user_id'] ?? $_SESSION['user_id'] ?? 0);

if ($user_id === 0) {
    echo json_encode(["status" => "error", "message" => "User ID required"]);
    exit;
}

$sql = "SELECT c.cart_id, c.product_id, c.quantity, p.name, p.price, p.image_url
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.user_id = $user_id";

$res  = $conn->query($sql);
$cart = [];

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $cart[] = $row;
    }
}

echo json_encode(["status" => "success", "cart" => $cart]);
?>
