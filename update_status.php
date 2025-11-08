<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
checkAdminAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'] ?? null;
    $new_status = $_POST['new_status'] ?? null;
    
    // Simple validation (must be one of the ENUM values)
    $valid_statuses = ['new', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];

    if ($order_id && in_array($new_status, $valid_statuses)) {
        try {
            // Update the order status
            $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ? AND payment_status = 'paid'");
            $stmt->execute([$new_status, $order_id]);
            
            // Note: In a production app, you would trigger an email/SMS notification here.
            
            // Redirect back to the admin page
            header('Location: admin.php?update=success');
            exit;

        } catch (\PDOException $e) {
            // Handle error (e.g., log it and redirect with an error message)
            header('Location: admin.php?update=error&msg=' . urlencode($e->getMessage()));
            exit;
        }
    } else {
        header('Location: admin.php?update=invalid');
        exit;
    }
}
// Fallback
header('Location: admin.php');
exit;