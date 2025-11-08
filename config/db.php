<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'food_ordering');
define('DB_USER', 'root'); // <<< CHANGE THIS
define('DB_PASS', ''); // <<< CHANGE THIS


define('PAYSTACK_SECRET_KEY', 'sk_test_5ee577d576e335158c9260ae257fd54785dc6611'); 
// define('PAYSTACK_PUBLIC_KEY', 'pk_test_xxxxxxxxxxxxxxxxxxxxxxxxxx'); /
// Ensure this URL matches your local environment path
define('PAYSTACK_CALLBACK_URL', 'http://localhost/food_ordering/verify_payment.php'); 

function getDbConnection() {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    try {
         return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (\PDOException $e) {
         // In a real application, log this error instead of exposing it
         exit("Database connection failed: " . $e->getMessage());
    }
}

// Global connection variable
$pdo = getDbConnection();