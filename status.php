<?php
// status.php - Customer Order Tracking Page

require_once 'config/db.php';

$order = null;
$order_id = $_GET['id'] ?? null;
$message = "Please enter your Order ID to track your purchase.";

if ($order_id) {
 
    try {
       
        $stmt = $pdo->prepare("
            SELECT 
                id, customer_name, total_amount, order_status, created_at, delivery_address 
            FROM orders 
            WHERE id = ? AND payment_status = 'paid'
        ");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();

        if ($order) {
            $message = "Order #{$order['id']} found for {$order['customer_name']}.";
            
            // 2. Fetch Order Items
            $stmt_items = $pdo->prepare("
                SELECT 
                    oi.quantity, oi.price, mi.name 
                FROM order_items oi 
                JOIN menu_items mi ON oi.menu_item_id = mi.id 
                WHERE oi.order_id = ?
            ");
            $stmt_items->execute([$order['id']]);
            
           
            $order['items'] = $stmt_items->fetchAll();
            
        } else {
            $message = "Order ID #{$order_id} was not found, or payment is still pending. Please check the number and try again.";
        }
    } catch (\PDOException $e) {
        $order = null; 
        
        // Provide a clear message without revealing internal DB details to the user
        $message = "An error occurred while fetching order details. (DB Error. Please try again later.)";
        
       
    }
}

// 3. Status Mapping for User Display
$status_display = [
    'new' => ['text' => 'Order Received', 'class' => 'status-new', 'icon' => '🕒', 'detail' => 'We have confirmed your payment and the order is being sent to the kitchen.'],
    'preparing' => ['text' => 'In Preparation', 'class' => 'status-preparing', 'icon' => '🍳', 'detail' => 'The chefs are now actively preparing your meal.'],
    'out_for_delivery' => ['text' => 'Out for Delivery', 'class' => 'status-delivery', 'icon' => '🛵', 'detail' => 'Your meal is on its way to your address!'],
    'delivered' => ['text' => 'Delivered', 'class' => 'status-delivered', 'icon' => '✅', 'detail' => 'Order successfully completed. Enjoy your meal!'],
    'cancelled' => ['text' => 'Cancelled', 'class' => 'status-cancelled', 'icon' => '❌', 'detail' => 'This order has been cancelled.'],
];


$current_status = $status_display[$order['order_status'] ?? 'new'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Track Your Order</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Status Tracker Styles */
        .status-tracker { margin-top: 30px; text-align: center; }
        .status-box { 
            background: white; 
            padding: 25px; 
            border-radius: 12px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.08); 
            display: inline-block; 
            min-width: 500px;
            max-width: 90%;
            border: 1px solid #ddd;
        }
        .status-display { 
            font-size: 2.5em; 
            font-weight: bold; 
            margin: 15px 0 5px; 
            padding: 10px; 
            border-radius: 8px; 
            color: white; 
        }
        .status-detail { 
            font-style: italic; 
            color: #555; 
            margin-bottom: 20px;
        }
        
        /* Color Mapping (Consistent with Admin Panel) */
        .status-new { background-color: #3498db; }
        .status-preparing { background-color: #f39c12; }
        .status-delivery { background-color: var(--primary-color); }
        .status-delivered { background-color: var(--accent-color); }
        .status-cancelled { background-color: #e74c3c; }

        .order-details-summary { 
            border-top: 1px solid #eee; 
            margin-top: 20px; 
            padding-top: 15px; 
            text-align: left; 
            display: flex;
            gap: 20px;
        }
        .summary-block { flex: 1; }
        .summary-block h3 { margin-top: 0; color: var(--secondary-color); font-size: 1.2em; }
        .item-list { list-style-type: disc; padding-left: 20px; }
        .item-list li { margin-bottom: 3px; font-size: 0.9em; }
    </style>
</head>
<body>
    <header class="header-main">
        <div class="header-content">
            <h1>📍 Order Tracker</h1>
            <nav class="nav-bar">
                <a href="index.php">Menu</a>
                <a href="checkout.php">Checkout</a>
                <a href="admin_login.php">Admin Login</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <h2 style="text-align: center;">Find Your Order Status</h2>
        
        <form method="GET" action="status.php" style="margin-bottom: 30px; text-align: center;">
            <input type="text" name="id" placeholder="Enter Order ID (e.g., 5)" required 
                   value="<?= htmlspecialchars($order_id ?? '') ?>" 
                   style="width: 250px; padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
            <button type="submit" class="add-to-cart" style="width: auto; padding: 10px 20px; background-color: var(--secondary-color);">Track Order</button>
        </form>

        <div class="status-tracker">
            <p style="font-style: italic;"><?= $message ?></p>
            
            <?php if ($order): ?>
                <div class="status-box">
                    <p style="font-size: 1.1em; color: #555;">Order placed on <?= date('M d, Y \a\t H:i', strtotime($order['created_at'])) ?></p>
                    
                    <div class="status-display <?= $current_status['class'] ?>">
                        <?= $current_status['icon'] ?> <?= $current_status['text'] ?>
                    </div>
                    <p class="status-detail"><?= $current_status['detail'] ?></p>
                    
                    <div class="order-details-summary">
                        <div class="summary-block">
                            <h3>Delivery Details</h3>
                            <p><strong>Order ID:</strong> #<?= $order['id'] ?></p>
                            <p><strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                            <p><strong>Ship To:</strong> <?= htmlspecialchars($order['delivery_address']) ?></p>
                        </div>
                        
                        <div class="summary-block">
                            <h3>Order Items (₦<?= number_format($order['total_amount'], 2) ?>)</h3>
                            <ul class="item-list">
                            <?php 
                            // 💥 FIX: The $order['items'] is guaranteed to be an array here 
                            // because we handled the error in the PHP block above.
                            foreach($order['items'] as $item): ?>
                                <li>
                                    <?= $item['quantity'] ?>x <?= htmlspecialchars($item['name']) ?> 
                                    (₦<?= number_format($item['price'], 2) ?> ea.)
                                </li>
                            <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer-main">
        &copy; <?= date('Y') ?> Gourmet Grub MVP. | Track Status.
    </footer>
</body>
</html>