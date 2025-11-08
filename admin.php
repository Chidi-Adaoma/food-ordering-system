<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
checkAdminAuth(); // Enforce login

// Fetch all paid orders
$stmt = $pdo->query("SELECT * FROM orders WHERE payment_status = 'paid' ORDER BY created_at DESC");
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Orders</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .order-status-new { color: var(--primary-color); font-weight: bold; }
        .order-status-preparing { color: orange; font-weight: bold; }
        .order-status-delivered { color: var(--accent-color); font-weight: bold; }
        .order-action-cell { display: flex; align-items: center; }
        .order-action-cell select, .order-action-cell button { margin-left: 5px; padding: 5px; border-radius: 5px; }
        .container { max-width: 1400px; }
    </style>
</head>
<body>
    <header class="header-main">
        <div class="header-content">
            <h1>📈 Admin Dashboard</h1>
            <nav class="nav-bar">
                <a href="manage_menu.php">Menu Management</a>
                <a href="admin.php">Orders</a>
                <a href="admin_logout.php" style="color: #e74c3c;">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <h2>New Paid Orders</h2>
        <p style="margin-bottom: 20px;">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>. Here are all orders confirmed via Paystack.</p>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Total</th>
                    <th>Customer Details</th>
                    <th>Delivery Address</th>
                    <th>Order Items</th>
                    <th>Current Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td>#<?= $order['id'] ?></td>
                    <td>₦<?= number_format($order['total_amount'], 2) ?></td>
                    <td><?= htmlspecialchars($order['customer_name']) ?><br><small><?= htmlspecialchars($order['customer_phone']) ?></small></td>
                    <td><?= htmlspecialchars($order['delivery_address']) ?></td>
                    <td>
                        <?php 
                        // Fetch order items for this order
                        $stmt_items = $pdo->prepare("SELECT oi.quantity, mi.name FROM order_items oi JOIN menu_items mi ON oi.menu_item_id = mi.id WHERE oi.order_id = ?");
                        $stmt_items->execute([$order['id']]);
                        foreach($stmt_items->fetchAll() as $item) {
                            echo "{$item['quantity']}x {$item['name']}<br>";
                        }
                        ?>
                    </td>
                    <td><span class="order-status-<?= strtolower($order['order_status']) ?>"><?= strtoupper($order['order_status']) ?></span></td>
                    <td class="order-action-cell">
                        <form action="update_status.php" method="POST">
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            <select name="new_status">
                                <option value="new" <?= $order['order_status'] === 'new' ? 'selected' : '' ?>>New</option>
                                <option value="preparing" <?= $order['order_status'] === 'preparing' ? 'selected' : '' ?>>Preparing</option>
                                <option value="out_for_delivery" <?= $order['order_status'] === 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                                <option value="delivered" <?= $order['order_status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                            </select>
                            <button type="submit" class="add-to-cart" style="width: auto; padding: 5px 10px; background-color: var(--secondary-color);">Update</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if (empty($orders)): ?>
            <p style="text-align: center; margin-top: 30px; font-style: italic;">No new paid orders at this time.</p>
        <?php endif; ?>
    </div>

    <footer class="footer-main">&copy; <?= date('Y') ?> Online Food Ordering. | Admin Panel.</footer>
</body>
</html>