<?php
header('Content-Type: application/json');
include "config.php";

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!isset($data['user_id'])) {
    echo json_encode(["status" => "error", "message" => "User ID required"]);
    exit;
}

$user_id = intval($data['user_id']);

$sql = "SELECT o.order_id, o.total_amount, o.order_status, o.order_date, o.payment_method 
        FROM orders o 
        WHERE o.user_id = $user_id 
        ORDER BY o.order_date DESC";

$res = $conn->query($sql);
$orders = [];

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $order_id = $row['order_id'];
        
        // Fetch items for this order
        $item_sql = "SELECT oi.quantity, oi.price, p.name, p.image_url 
                     FROM order_items oi 
                     JOIN products p ON oi.product_id = p.product_id 
                     WHERE oi.order_id = $order_id";
        
        $item_res = $conn->query($item_sql);
        $items = [];
        if ($item_res) {
            while ($itemRow = $item_res->fetch_assoc()) {
                $items[] = $itemRow;
            }
        }
        
        $row['items'] = $items;
        $orders[] = $row;
    }
}

echo json_encode(["status" => "success", "orders" => $orders]);
?>
