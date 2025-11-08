<?php
session_start();
require_once 'config/db.php';
$message = '';

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin') {
    header('Location: admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare("SELECT id, name, password_hash, role FROM users WHERE email = ? AND role = 'admin'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            header('Location: admin.php');
            exit;
        } else {
            $message = "<div class='alert alert-error'>Invalid email or password.</div>";
        }
    } catch (\PDOException $e) {
        $message = "<div class='alert alert-error'>Login error: " . $e->getMessage() . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>.container { max-width: 500px; margin-top: 50px; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }</style>
</head>
<body>
    <header class="header-main"><div class="header-content"><h1>🔑 Admin Login</h1><nav class="nav-bar"><a href="index.php">View Store</a></nav></div></header>
    <div class="container">
        <h2>Administrator Sign In</h2>
        <?= $message ?>
        <form class="checkout-form" method="POST">
            <label for="email">Email</label><input type="email" name="email" required>
            <label for="password">Password</label><input type="password" name="password" required>
            <button type="submit" class="checkout-btn">Log In</button>
        </form>
        <p style="margin-top: 20px; text-align: center;"><a href="admin_signup.php">No account? Setup Admin.</a></p>
    </div>
    <footer class="footer-main">&copy; <?= date('Y') ?> Online Food Ordering.</footer>
</body>
</html>