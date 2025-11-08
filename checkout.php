<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Secure Checkout</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="header-main">
        <div class="header-content">
            <h1>🛒 Checkout</h1>
            <nav class="nav-bar">
                <a href="index.php">Menu</a>
                <a href="checkout.php">Checkout</a>
                <a href="admin.php" target="_blank">Admin</a>
            </nav>
        </div>
    </header>

    <div class="container cart-section">

        <main class="checkout-main">
            <h2>Delivery Information</h2>
            <form class="checkout-form" id="checkout-form" action="process_order.php" method="POST">
                
                <label for="name">Full Name</label>
                <input type="text" name="customer_name" id="name" placeholder="John Doe" required>
                
                <label for="email">Email Address</label>
                <input type="email" name="customer_email" id="email" placeholder="email@example.com (Required for Paystack)" required>
                
                <label for="phone">Phone Number</label>
                <input type="tel" name="customer_phone" id="phone" placeholder="080XXXXXXXXX" required>
                
                <label for="address">Delivery Address</label>
                <textarea name="delivery_address" id="address" placeholder="House number, Street, City" rows="3" required></textarea>
                
                <input type="hidden" name="cart_data" id="cart_data"> 
                
                <p style="margin-top: 10px; font-style: italic; color: #777;">You will be redirected to Paystack's secure portal to complete the payment.</p>
                <button type="submit" class="checkout-btn">
                    <span id="submit-text">Proceed to Payment</span>
                </button>
            </form>
        </main>
        
        <aside class="cart-summary">
            <h3>Order Summary</h3>
            <div id="final-summary"></div>
        </aside>
    </div>

    <footer class="footer-main">
        &copy; <?= date('Y') ?> Online Food Ordering. | Secure Checkout via <a href="https://paystack.com" target="_blank">Paystack</a>.
    </footer>

    <script>
        // JS logic remains the same (unchanged logic)
        const cart = JSON.parse(localStorage.getItem('foodCart')) || {};
        const summaryDiv = document.getElementById('final-summary');
        const cartDataInput = document.getElementById('cart_data');
        let total = 0;
        let html = '';

        for (const id in cart) {
            const item = cart[id];
            const subtotal = item.price * item.quantity;
            total += subtotal;
            html += `<div class="cart-item">
                        <span>${item.name} (x${item.quantity})</span>
                        <span>₦${subtotal.toFixed(2)}</span>
                     </div>`;
        }

        if (total === 0) {
            summaryDiv.innerHTML = '<p>Your cart is empty. <a href="index.php">Go back to menu</a></p>';
            document.getElementById('checkout-form').style.display = 'none';
        } else {
            summaryDiv.innerHTML = html + `<div class="cart-total">Final Total: ₦${total.toFixed(2)}</div>`;
            // Set the cart data for submission
            cartDataInput.value = JSON.stringify(cart);
            document.getElementById('submit-text').textContent = `Pay ₦${total.toFixed(2)} & Place Order`;
        }
    </script>
</body>
</html>