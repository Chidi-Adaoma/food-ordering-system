<?php
require_once 'config/db.php';

$reference = $_GET['trxref'] ?? $_GET['reference'] ?? null;
$order_id = null; // Will be retrieved from Paystack metadata
$message = "Payment status is currently unknown.";
$status_class = "alert-error";

if ($reference) {
    // 1. Verify Transaction with Paystack API
    $url = 'https://api.paystack.co/transaction/verify/' . rawurlencode($reference);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
        "Cache-Control: no-cache"
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    
    if ($result && $result['status']) {
        $data = $result['data'];
        $order_id = $data['metadata']['order_id'] ?? null;
        
        // Sanitize amount to prevent floating point issues
        $paystack_amount = round($data['amount'] / 100, 2); 
        
        if ($data['status'] === 'success') {
            // 2. Payment is Successful! Update DB
            $pdo->beginTransaction();
            try {
                // Ensure we only update orders that are still pending payment
                $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'new' WHERE id = ? AND pay_ref = ? AND payment_status = 'pending'");
                $stmt->execute([$order_id, $reference]);
                
                // 3. Log the payment details
                $stmt_payment = $pdo->prepare("INSERT INTO payments (order_id, provider, provider_reference, amount, status, meta) VALUES (?, 'Paystack', ?, ?, ?, ?)");
                $stmt_payment->execute([$order_id, $reference, $paystack_amount, $data['status'], json_encode($data)]);
                
                $pdo->commit();

                $message = "✅ Payment Successful! Your order (ID: $order_id) has been confirmed and is being prepared.";
                $status_class = "alert-success";

            } catch (\Exception $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $message = "Payment successful but failed to update order status. Please contact support with reference: $reference";
                $status_class = "alert-error";
            }

        } else {
            // Payment Failed/Abandoned
             $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ? AND pay_ref = ? AND payment_status = 'pending'")
                ->execute([$order_id, $reference]);
             $message = "❌ Payment Failed. Your payment attempt was not successful.";
             $status_class = "alert-error";
        }
    } else {
        $message = "Verification failed. The payment reference was not found on Paystack's system.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Status</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header><h1>Order Status</h1></header>
    <div class="container">
        <div class="alert <?= $status_class ?>">
            <p><?= $message ?></p>
            <?php if ($order_id): ?>
                <p style="margin-top: 10px;">Order Reference: <strong>#<?= $order_id ?></strong></p>
            <?php endif; ?>
        </div>
        <p><a href="index.php" class="checkout-btn" style="width: auto; background-color: #333; display: inline-block;">Back to Menu</a></p>
    </div>
</body>
</html>