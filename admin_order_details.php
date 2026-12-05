<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}
include "config.php";

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id === 0) {
    die("Invalid Order ID");
}

// Fetch order info
$order_res = $conn->query("
    SELECT o.*, u.name, u.email, u.phone, u.address, u.pincode 
    FROM orders o 
    JOIN users u ON o.user_id = u.user_id 
    WHERE o.order_id = $order_id
");

if (!$order_res || $order_res->num_rows === 0) {
    die("Order not found");
}

$order = $order_res->fetch_assoc();

// Fetch order items
$items_res = $conn->query("
    SELECT oi.*, p.name 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.product_id 
    WHERE oi.order_id = $order_id
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Details #<?= $order_id ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f4f4; margin: 0; padding: 20px; }
        .container { max-width: 800px; margin: auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 20px; }
        h1, h3 { color: #333; margin: 0; }
        .btn-back { background: #555; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .box { background: #fdf6e3; padding: 15px; border-radius: 6px; border-left: 4px solid #D4A017; }
        p { margin: 5px 0; font-size: 15px; }

        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #eee; }
        .total-row { font-weight: bold; font-size: 18px; background: #fdf6e3; }
    </style>
</head>
<body>
    <div class="container">
        
        <div class="header">
            <h1>Order #<?= $order['order_id'] ?></h1>
            <a href="admin_panel.php" class="btn-back">← Back to Dashboard</a>
        </div>

        <div class="grid-2">
            <div class="box">
                <h3>Customer Details</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($order['name']) ?></p>
                <p><strong>Phone:</strong> <?= htmlspecialchars($order['phone']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                <p><strong>Address:</strong> <?= nl2br(htmlspecialchars($order['address'])) ?> - <?= htmlspecialchars($order['pincode']) ?></p>
            </div>
            
            <div class="box">
                <h3>Order Info</h3>
                <p><strong>Date:</strong> <?= date("d M Y, h:i A", strtotime($order['order_date'])) ?></p>
                <p><strong>Payment Method:</strong> <?= strtoupper($order['payment_method']) ?></p>
                <p><strong>Current Status:</strong> <span style="color:#D4A017; font-weight:bold;"><?= $order['order_status'] ?></span></p>
                <p><strong>Total Amount:</strong> ₹<?= $order['total_amount'] ?></p>
            </div>
        </div>

        <h3>Items Ordered</h3>
        <table>
            <tr>
                <th>Product Name</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
            </tr>
            <?php 
            $calculated_total = 0;
            while($item = $items_res->fetch_assoc()) { 
                $subtotal = $item['price'] * $item['quantity'];
                $calculated_total += $subtotal;
            ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td>₹<?= $item['price'] ?></td>
                    <td>x <?= $item['quantity'] ?></td>
                    <td>₹<?= $subtotal ?></td>
                </tr>
            <?php } ?>
            <tr class="total-row">
                <td colspan="3" style="text-align: right;">Final Total:</td>
                <td>₹<?= number_format($calculated_total, 2) ?></td>
            </tr>
        </table>

    </div>
</body>
</html>
