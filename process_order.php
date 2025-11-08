<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Input sanitization (basic MVP)
$customer_name = htmlspecialchars(trim($_POST['customer_name'] ?? ''));
$customer_email = htmlspecialchars(trim($_POST['customer_email'] ?? ''));
$customer_phone = htmlspecialchars(trim($_POST['customer_phone'] ?? ''));
$delivery_address = htmlspecialchars(trim($_POST['delivery_address'] ?? ''));
$cart_data = json_decode($_POST['cart_data'] ?? '[]', true);

if (empty($cart_data)) {
    header('Location: checkout.php'); 
    exit;
}

$pdo->beginTransaction();
try {
    // 1. Calculate Total Amount
    $total_amount = 0;
    foreach ($cart_data as $item) {
        // IMPORTANT: In production, always fetch and verify item price from DB, not client-side data
        $total_amount += $item['price'] * $item['quantity'];
    }

    // 2. Create the Main Order Record (Status: pending)
    $stmt = $pdo->prepare("INSERT INTO orders (customer_name, customer_email, customer_phone, delivery_address, total_amount) 
                           VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$customer_name, $customer_email, $customer_phone, $delivery_address, $total_amount]);
    $order_id = $pdo->lastInsertId();

    // 3. Insert Order Items
    $stmt_items = $pdo->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price) 
                                 VALUES (?, ?, ?, ?)");
    foreach ($cart_data as $item) {
        $stmt_items->execute([$order_id, $item['id'], $item['quantity'], $item['price']]);
    }
    
    // 4. Paystack Initialization 
    // Paystack amounts are in Kobo (Naira * 100)
    $paystack_amount_kobo = round($total_amount * 100);
    
    $url = "https://api.paystack.co/transaction/initialize";
    $fields = [
      'email' => $customer_email,
      'amount' => $paystack_amount_kobo, 
      'callback_url' => PAYSTACK_CALLBACK_URL,
      'metadata' => [
        'order_id' => $order_id, // Pass our order ID to the callback
        'custom_fields' => [['display_name' => "Order ID", 'variable_name' => "order_id", 'value' => $order_id]]
      ]
    ];
    $fields_string = http_build_query($fields);

    // cURL request to Paystack
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_string);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
        "Cache-Control: no-cache",
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $result = curl_exec($ch);
    $response = json_decode($result, true);
    curl_close($ch);

    if ($response['status'] && $response['data']['authorization_url']) {
        // Save Paystack reference and commit the order to DB
        $pay_ref = $response['data']['reference'];
        $pdo->prepare("UPDATE orders SET pay_ref = ? WHERE id = ?")->execute([$pay_ref, $order_id]);
        $pdo->commit();
        
        // Clear client-side cart before redirecting
        echo "<script>localStorage.removeItem('foodCart');</script>";

        // Redirect to Paystack payment page
        header('Location: ' . $response['data']['authorization_url']);
        exit;
    } else {
        throw new \Exception("Payment gateway initialization failed. " . ($response['message'] ?? 'Unknown error'));
    }

} catch (\Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Simple error page with attractive styling
    echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><title>Error</title><link rel='stylesheet' href='assets/css/style.css'></head><body>";

    
    echo "<p style='font-size: 0.9em; margin-top: 10px;'>Network Bridge Please Reload</p>";
    echo "</div><p><a href='index.php'>Back to Menu</a></p></div></body></html>";
    exit;
}


?>



<?php


// session_start();
// require_once 'config/db.php';

// // Check if the request method is POST
// if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
//     header('Location: checkout.php');
//     exit;
// }

// // 1. Collect and Validate User Data
// $customer_name = trim($_POST['customer_name'] ?? '');
// $customer_email = trim($_POST['customer_email'] ?? '');
// $customer_phone = trim($_POST['customer_phone'] ?? '');
// $delivery_address = trim($_POST['delivery_address'] ?? '');
// $cart_data_json = $_POST['cart_data'] ?? '[]'; // Default to empty array JSON if missing

// // Decode cart data
// $cart = json_decode($cart_data_json, true);

// // Basic validation
// if (empty($customer_name) || empty($customer_email) || empty($delivery_address) || empty($cart)) {
//     // Redirect with error if required fields or cart are missing
//     $_SESSION['error_message'] = "Order failed: Please fill out all required fields and ensure your cart is not empty.";
//     header('Location: checkout.php');
//     exit;
// }

// // 2. Calculate Total Amount (and prepare data structure)
// $total_amount = 0;
// $order_items = [];

// // 💥 FIX for "Undefined array key" and "array offset on value of type null"
// // Ensure $cart is a non-empty array before iteration
// if (!is_array($cart) || empty($cart)) {
//     $_SESSION['error_message'] = "Order failed: Cart data is corrupted or empty. Please go back and re-add items.";
//     header('Location: checkout.php');
//     exit;
// }

// try {
//     // Start PDO transaction for atomicity
//     $pdo->beginTransaction();

//     // Loop through cart items to calculate total and validate structure
//     // Line 74 in the previous version was likely inside this loop.
//     foreach ($cart as $item) {
//         // Ensure item structure is valid (quantity, price are essential)
//         if (!isset($item['id']) || !isset($item['quantity']) || !isset($item['price']) || $item['quantity'] <= 0) {
//             throw new Exception("Invalid item data in cart.");
//         }

//         $subtotal = $item['quantity'] * $item['price'];
//         $total_amount += $subtotal;

//         $order_items[] = [
//             'menu_item_id' => $item['id'],
//             'quantity' => $item['quantity'],
//             'unit_price' => $item['price'],
//             'subtotal' => $subtotal
//         ];
//     }
    
//     if ($total_amount <= 0) {
//         throw new Exception("Order total must be greater than zero.");
//     }

//     // 3. Generate Paystack Reference and Insert Order
//     $pay_ref = 'GRUB-' . time() . '-' . mt_rand(1000, 9999);
//     $order_status = 'new'; // Initial status

//     $stmt = $pdo->prepare("INSERT INTO orders 
//         (customer_name, customer_email, customer_phone, delivery_address, total_amount, pay_ref, order_status, payment_status) 
//         VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        
//     $stmt->execute([
//         $customer_name, 
//         $customer_email, 
//         $customer_phone, 
//         $delivery_address, 
//         $total_amount, 
//         $pay_ref, 
//         $order_status
//     ]);
    
//     $order_id = $pdo->lastInsertId();

//     // 4. Insert Order Items
//     $item_insert_sql = "INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)";
//     $stmt_item = $pdo->prepare($item_insert_sql);
    
//     foreach ($order_items as $item) {
//         $stmt_item->execute([
//             $order_id, 
//             $item['menu_item_id'], 
//             $item['quantity'], 
//             $item['unit_price'], 
//             $item['subtotal']
//         ]);
//     }

//     $pdo->commit();

//     // 5. Initialize Paystack Transaction
//     require_once 'config/db.php'; // Ensure PAYSTACK_SECRET_KEY is defined
    
//     $amount_kobo = $total_amount * 100;

//     $paystack_url = "https://api.paystack.co/transaction/initialize";
//     $fields = [
//         'email' => $customer_email,
//         'amount' => $amount_kobo,
//         'reference' => $pay_ref,
//         'callback_url' => PAYSTACK_CALLBACK_URL,
//         'metadata' => json_encode(['order_id' => $order_id]),
//     ];

//     $ch = curl_init();
//     curl_setopt_array($ch, [
//         CURLOPT_URL => $paystack_url,
//         CURLOPT_RETURNTRANSFER => true,
//         CURLOPT_POST => true,
//         CURLOPT_POSTFIELDS => json_encode($fields),
//         CURLOPT_HTTPHEADER => [
//             "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
//             "Content-Type: application/json",
//         ],
//     ]);

//     $response = curl_exec($ch);
//     $err = curl_error($ch);
//     curl_close($ch);

//     if ($err) {
//         throw new Exception("Paystack cURL Error: " . $err);
//     }

//     $result = json_decode($response, true);

//     if (isset($result['status']) && $result['status'] === true) {
//         // Clear client-side cart data (optional but recommended)
//         echo '<script>localStorage.removeItem("foodCart");</script>';
        
//         // Redirect to Paystack's payment page
//         header('Location: ' . $result['data']['authorization_url']);
//         exit;
//     } else {
//         $error_msg = $result['message'] ?? 'Unknown error connecting to payment gateway.';
//         throw new Exception("Paystack initialization failed: " . $error_msg);
//     }

// } catch (Exception $e) {
//     // Rollback transaction if any database operation failed
//     if ($pdo->inTransaction()) {
//         $pdo->rollBack();
//     }
//     // Store error message and redirect
//     $_SESSION['error_message'] = "Order processing failed: " . $e->getMessage();
//     header('Location: checkout.php');
//     exit;
// }

?>