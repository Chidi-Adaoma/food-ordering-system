<?php
require_once 'config/db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!empty($name) && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($password) >= 6) {
        // Hash the password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            // Check if an admin already exists (optional safety check)
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
            $stmt_check->execute();
            $user_role = ($stmt_check->fetchColumn() == 0) ? 'admin' : 'customer';

            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $password_hash, $user_role]);
            
            $message = "<div class='alert alert-success'>Account created! You are set as the first **{$user_role}**. Please <a href='admin_login.php'>log in</a>.</div>";

        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry error code
                $message = "<div class='alert alert-error'>That email is already registered.</div>";
            } else {
                $message = "<div class='alert alert-error'>An error occurred: " . $e->getMessage() . "</div>";
            }
        }
    } else {
        $message = "<div class='alert alert-error'>Please fill all fields correctly (password must be at least 6 characters).</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Signup</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>.container { max-width: 500px; margin-top: 50px; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }</style>
</head>
<body>
    <header class="header-main"><div class="header-content"><h1>🔒 Admin Setup</h1><nav class="nav-bar"><a href="index.php">View Store</a></nav></div></header>
    <div class="container">
        <h2>Admin Account Creation</h2>
        <?= $message ?>
        <form class="checkout-form" method="POST">
            <label for="name">Name</label><input type="text" name="name" required>
            <label for="email">Email</label><input type="email" name="email" required>
            <label for="password">Password</label><input type="password" name="password" required>
            <button type="submit" class="checkout-btn" style="background-color: var(--secondary-color);">Create Admin Account</button>
        </form>
    </div>
    <footer class="footer-main">&copy; <?= date('Y') ?> Online Food Ordering.</footer>
</body>
</html>