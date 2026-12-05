<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include "config.php";

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit;
}

$user_id        = intval($data['user_id']        ?? 0);
$total_amount   = floatval($data['total_amount'] ?? 0);
$payment_method = $conn->real_escape_string($data['payment_method'] ?? 'cod');
$items          = $data['items'] ?? [];

if ($user_id === 0 || empty($items)) {
    echo json_encode(["status" => "error", "message" => "Missing user or cart items"]);
    exit;
}

$conn->begin_transaction();

try {
    // 1. Create order
    $sql_order = "INSERT INTO orders (user_id, total_amount, payment_method, order_status)
                  VALUES ($user_id, $total_amount, '$payment_method', 'Pending')";
    if (!$conn->query($sql_order)) {
        throw new Exception("Failed to create order");
    }

    $order_id = $conn->insert_id;

    // 2. Insert order items — use product_id sent directly from frontend (no fragile name lookup)
    foreach ($items as $item) {
        $product_id = intval($item['product_id'] ?? 0);
        $qty        = intval($item['qty']         ?? 1);
        $price      = floatval(preg_replace('/[^\d.]/', '', $item['price'] ?? 0));

        if ($product_id === 0) {
            throw new Exception("A cart item is missing its product ID. Please clear your cart and try again.");
        }

        if ($qty < 1) $qty = 1;

        $sql_item = "INSERT INTO order_items (order_id, product_id, quantity, price)
                     VALUES ($order_id, $product_id, $qty, $price)";
        if (!$conn->query($sql_item)) {
            throw new Exception("Failed to save an order item. Please try again.");
        }
    }

    $conn->commit();
    echo json_encode(["status" => "success", "message" => "Order placed successfully!", "order_id" => $order_id]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
