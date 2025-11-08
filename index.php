<?php
session_start();
require_once 'config/db.php';

// Fetches all menu items for display
$stmt = $pdo->query("SELECT mi.*, mc.name as category_name FROM menu_items mi JOIN menu_categories mc ON mi.category_id = mc.id WHERE mi.available = 1 ORDER BY mc.id, mi.name");
$menu_items = $stmt->fetchAll();

// Fetch categories for the featured section
$categories = $pdo->query("SELECT * FROM menu_categories LIMIT 3")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Online Food Ordering - Premium Online Food Delivery</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific Styles for the new Index.php Content */
        
        /* --- HERO SECTION --- */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('assets/images/hero-bg.jpg') center/cover no-repeat;
            color: #fff;
            padding: 100px 20px;
            text-align: center;
            margin-bottom: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        .hero h2 {
            font-size: 3.5em;
            margin-bottom: 10px;
            color: white; /* Override primary-color */
            font-family: var(--font-heading);
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        .hero p {
            font-size: 1.5em;
            margin-bottom: 30px;
            font-weight: 300;
        }
        .hero .checkout-btn {
            padding: 15px 40px;
            font-size: 1.3em;
            background-color: var(--primary-color);
            border-radius: 50px;
            display: inline-block;
            text-transform: uppercase;
        }
        .hero a { text-decoration: none; }

        /* --- FEATURED CATEGORIES --- */
        .category-showcase {
            display: flex;
            justify-content: space-around;
            gap: 20px;
            margin-bottom: 40px;
            text-align: center;
        }
        .category-card {
            flex: 1;
            padding: 20px;
            background: var(--bg-color-light);
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            text-decoration: none;
            color: var(--secondary-color);
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }
        .category-card h3 {
            font-size: 1.4em;
            color: var(--accent-color);
            margin-top: 10px;
        }
        
        /* --- ABOUT SECTION --- */
        .about-pitch {
            background-color: var(--bg-color-light);
            padding: 40px;
            border-radius: 12px;
            margin-top: 50px;
            border-top: 5px solid var(--primary-color);
            display: flex;
            gap: 40px;
            align-items: center;
        }
        .about-pitch h2 {
            font-size: 2.5em;
        }
        .about-pitch-text {
            flex: 2;
        }
        .about-pitch-image {
            flex: 1;
            max-width: 300px;
        }
        .about-pitch-image img {
            width: 100%;
            height: auto;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        
        /* Ensures image placeholder shows up if you place a hero-bg.jpg in assets/images */
        .hero { background-image: url('assets/images/hero-bg.jpg'); } 


        .hero .checkout-btn {
    padding: 15px 40px;
    font-size: 1.3em;
    background-color: var(--primary-color);
    border-radius: 50px;
    display: inline-block;
    width: 250px;
    text-transform: uppercase;
}
    </style>
</head>
<body>
    <header class="header-main">
        <div class="header-content">
            <h1>🍽️ Online Food Ordering</h1>
            <nav class="nav-bar">
                <a href="index.php">Menu</a>
                <a href="checkout.php">Checkout</a>
                <a href="status.php">Track Order</a>
                <a href="admin_login.php">Admin Login</a>
            </nav>
        </div>
    </header>

    <div class="container">
        
        <section class="hero">
            <h2>Your Favorite Meals, Delivered Fast.</h2>
            <p>Experience the best of local cuisine and international dishes, ready in minutes.</p>
            <a href="#menu-start"><button class="checkout-btn">Order Now </button></a>
        </section>

        <section>
            <h2 style="text-align: center; margin-bottom: 30px;">Featured Categories</h2>
            <div class="category-showcase">
                <?php foreach ($categories as $category): ?>
                    <a href="#menu-start" class="category-card">
                        <span style="font-size: 3em;">
                            <?php 
                                // Simple icon mapping based on category name
                                if (stripos($category['name'], 'main') !== false) echo '🍛';
                                else if (stripos($category['name'], 'appetizer') !== false) echo '🍤';
                                else if (stripos($category['name'], 'drink') !== false) echo '🍹';
                                else echo '🍽️';
                            ?>
                        </span>
                        <h3><?= htmlspecialchars($category['name']) ?></h3>
                        <p style="font-size: 0.9em; color: #888;">Explore the best selections.</p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <hr style="border: 0; border-top: 1px solid #ddd; margin: 40px 0;">

        <div class="cart-section" id="menu-start">
            
            <main>
                <h2>🔥 Today's Delicious Menu</h2>
                <p style="margin-bottom: 25px; color: #666;">Explore our full selection of freshly prepared meals below.</p>
                <div class="menu-grid">
                    <?php if (empty($menu_items)): ?>
                        <p style="grid-column: 1 / -1; text-align: center; padding: 50px;">
                            The menu is empty. Admin needs to add items via the Menu Management page.
                        </p>
                    <?php endif; ?>

                    <?php foreach ($menu_items as $item): ?>
                    <div class="menu-item">
                        <?php if ($item['image']): ?>
                            <img src="assets/images/<?= htmlspecialchars($item['image']) ?>" 
                                 alt="<?= htmlspecialchars($item['name']) ?>" 
                                 style="width: 100%; height: 200px; object-fit: cover; border-bottom: 3px solid var(--primary-color);">
                        <?php endif; ?>
                        
                        <div class="item-details">
                            <small style="color: var(--accent-color); font-weight: bold;"><?= htmlspecialchars($item['category_name']) ?></small>
                            <h3><?= htmlspecialchars($item['name']) ?></h3>
                            <p><?= htmlspecialchars($item['description']) ?></p>
                            <div class="price">₦<?= number_format($item['price'], 2) ?></div>
                            <button class="add-to-cart" 
                                onclick="addToCart(<?= $item['id'] ?>, '<?= htmlspecialchars($item['name']) ?>', <?= $item['price'] ?>)">
                                Add to Order
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </main>

            <aside class="cart-summary">
                <h3>🛒 Your Current Order</h3>
                <div id="cart-list"></div>
                <div class="cart-total">Total: <span id="cart-total-amount">₦0.00</span></div>
                <a href="checkout.php" id="checkout-link" style="display: none;">
                    <button class="checkout-btn">Finalize & Checkout</button>
                </a>
                <p id="empty-cart-message" style="margin-top: 15px; text-align: center; color: #777;">Your cart is empty. Start adding items!</p>
            </aside>

        </div>
        
        <section class="about-pitch">
            <div class="about-pitch-text">
                <h2>Our Commitment to Quality</h2>
                <p>We source the freshest ingredients daily to ensure every dish you order is prepared with the utmost care and flavor. From farm to your table, we guarantee speed, hygiene, and delicious taste.</p>
                <p style="font-style: italic; color: var(--primary-color);">"Online Food Ordering: Where quality meets convenience."</p>
            </div>
            <div class="about-pitch-image">
                <img src="assets/images/chef-placeholder.jpg" alt="Chef preparing food">
            </div>
        </section>

    </div>

    <footer class="footer-main">
        &copy; <?= date('Y') ?> Online Food Ordering. | Payment Powered by <a href="https://paystack.com" target="_blank">Paystack</a>. | <a href="admin_login.php">Admin Login</a>
    </footer>

    <script>
        // Simple client-side cart management using localStorage (unchanged logic)
        let cart = JSON.parse(localStorage.getItem('foodCart')) || {};

        function saveCart() {
            localStorage.setItem('foodCart', JSON.stringify(cart));
            renderCart();
        }

        function addToCart(id, name, price) {
            id = String(id);
            if (cart[id]) {
                cart[id].quantity++;
            } else {
                cart[id] = { id: id, name: name, price: price, quantity: 1 };
            }
            saveCart();
        }

        function renderCart() {
            const list = document.getElementById('cart-list');
            const totalDisplay = document.getElementById('cart-total-amount');
            const checkoutLink = document.getElementById('checkout-link');
            const emptyMessage = document.getElementById('empty-cart-message');
            let total = 0;
            let html = '';

            for (const id in cart) {
                const item = cart[id];
                const subtotal = item.price * item.quantity;
                total += subtotal;
                html += `<div class="cart-item">
                            <span>${item.name} (${item.quantity} x ₦${item.price.toFixed(2)})</span>
                            <span>₦${subtotal.toFixed(2)}</span>
                         </div>`;
            }

            if (total > 0) {
                list.innerHTML = html;
                totalDisplay.textContent = `₦${total.toFixed(2)}`;
                checkoutLink.style.display = 'block';
                emptyMessage.style.display = 'none';
            } else {
                list.innerHTML = '';
                totalDisplay.textContent = '₦0.00';
                checkoutLink.style.display = 'none';
                emptyMessage.style.display = 'block';
            }
        }
        
        // Initial load
        window.onload = renderCart;
    </script>
</body>
</html>