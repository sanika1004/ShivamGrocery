<?php
header('Content-Type: application/json');
include "config.php";

$sql = "SELECT product_id, name, category, price, unit, image_url, stock_quantity FROM products";
$result = $conn->query($sql);

$products = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

echo json_encode(["status" => "success", "products" => $products]);
?>
