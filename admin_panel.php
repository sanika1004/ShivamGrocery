<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}
include "config.php";

// Handle Product Adds
if (isset($_POST['add_product'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $category = $conn->real_escape_string($_POST['category']);
    $price = floatval($_POST['price']);
    $unit = $conn->real_escape_string($_POST['unit']);
    $stock = intval($_POST['stock']);
    $image_url = $conn->real_escape_string($_POST['image_url']);

    $sql = "INSERT INTO products (name, category, price, unit, stock_quantity, image_url) 
            VALUES ('$name', '$category', $price, '$unit', $stock, '$image_url')";
    $conn->query($sql);
    header("Location: admin_panel.php?msg=added");
    exit;
}

// Handle Order Status Updated
if (isset($_POST['update_order_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $conn->real_escape_string($_POST['status']);
    
    $conn->query("UPDATE orders SET order_status = '$new_status' WHERE order_id = $order_id");
    header("Location: admin_panel.php?msg=updated_order");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ShivamGrocery</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f4f4; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; background: white; padding: 15px 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        h1, h2 { color: #333; margin: 0; }
        .btn-logout { background: #d9534f; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; font-weight: 500; }
        
        /* Grid Layout */
        .dashboard-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        
        /* Forms */
        form input, form select { width: 100%; padding: 10px; margin: 8px 0; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; }
        form button { width: 100%; padding: 10px; background: #D4A017; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; margin-top: 10px; }
        
        /* Tables */
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #fdf6e3; }
        
        .status-select { padding: 5px; border-radius: 4px; }
        .btn-update { background: #5cb85c; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; }
        
        .msg { background: #dff0d8; color: #3c763d; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="container">
        
        <div class="header">
            <h1>ShivamGrocery Admin</h1>
            <a href="admin_logout.php" class="btn-logout">Logout</a>
        </div>

        <?php if(isset($_GET['msg'])) echo "<div class='msg'>Action completed successfully!</div>"; ?>

        <div class="dashboard-grid">
            
            <!-- Left Column: Add Product -->
            <div class="card">
                <h2>➕ Add New Product</h2>
                <form method="POST">
                    <input type="text" name="name" placeholder="Product Name (e.g., Tomato)" required>
                    
                    <select name="category" required>
                        <option value="">Select Category</option>
                        <option value="fruits">Fruits & Veggies</option>
                        <option value="dairy">Dairy</option>
                        <option value="bakery">Bakery</option>
                        <option value="beverages">Beverages</option>
                        <option value="household">Household</option>
                        <option value="personal">Personal Care</option>
                        <option value="staples">Staples</option>
                    </select>

                    <input type="number" step="0.01" name="price" placeholder="Price (₹)" required>
                    
                    <select name="unit" required>
                        <option value="kg">Per Kg</option>
                        <option value="pc">Per Piece/Packet</option>
                        <option value="liter">Per Liter</option>
                        <option value="dozen">Per Dozen</option>
                    </select>

                    <input type="number" name="stock" placeholder="Stock Quantity" value="50" required>
                    <input type="text" name="image_url" placeholder="Image URL (e.g., images/tomato.jpeg)" required>
                    
                    <button type="submit" name="add_product">Add Product</button>
                </form>
            </div>

            <!-- Right Column: Recent Orders -->
            <div class="card">
                <h2>🛒 Recent Orders</h2>
                <table>
                    <tr>
                        <th>Order ID</th>
                        <th>User ID</th>
                        <th>Total</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    <?php
                    $res = $conn->query("SELECT * FROM orders ORDER BY order_date DESC LIMIT 10");
                    if ($res && $res->num_rows > 0) {
                    while($row = $res->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>#".$row['order_id']."</td>";
                        echo "<td>".$row['user_id']."</td>";
                        echo "<td>₹".$row['total_amount']."</td>";
                        echo "<td>".strtoupper($row['payment_method'])."</td>";
                        echo "<td>".date("d M, H:i", strtotime($row['order_date']))."</td>";
                        
                        // Status Form
                        echo "<td>";
                        echo "<form method='POST' style='display:flex; gap:5px;'>";
                        echo "<input type='hidden' name='order_id' value='".$row['order_id']."'>";
                        echo "<select name='status' class='status-select'>";
                        $statuses = ['Pending', 'Processing', 'Out for Delivery', 'Delivered', 'Cancelled'];
                        foreach ($statuses as $stat) {
                            $sel = ($stat == $row['order_status']) ? 'selected' : '';
                            echo "<option value='$stat' $sel>$stat</option>";
                        }
                        echo "</select>";
                        echo "<button type='submit' name='update_order_status' class='btn-update'>✓</button>";
                        echo "</form>";
                        echo "</td>";
                        
                        echo "<td><a href='admin_order_details.php?id=".$row['order_id']."' style='color:#007bff;'>View</a></td>";
                        echo "</tr>";
                    }
                    } else {
                        echo "<tr><td colspan='7' style='text-align:center; color:#999;'>No orders yet.</td></tr>";
                    }
                    ?>
                </table>
            </div>

        </div>
    </div>
</body>
</html>
