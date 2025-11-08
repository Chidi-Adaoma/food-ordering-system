<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
checkAdminAuth();

$message = '';

// --- Handle Form Submissions (CRUD Logic) ---

// 1. Delete Item
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $item_id = $_POST['item_id'] ?? null;
    
    if ($item_id) {
        try {
            // Fetch item data to get the image filename
            $stmt = $pdo->prepare("SELECT image FROM menu_items WHERE id = ?");
            $stmt->execute([$item_id]);
            $old_image = $stmt->fetchColumn();

            // Delete the image file from the server
            if ($old_image && file_exists('assets/images/' . $old_image)) {
                unlink('assets/images/' . $old_image);
            }

            // Delete the item record from the database
            $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
            $stmt->execute([$item_id]);
            
            $message = "<div class='alert alert-success'>Item successfully deleted! The associated image was also removed.</div>";

        } catch (\PDOException $e) {
            $message = "<div class='alert alert-error'>Error deleting item: " . $e->getMessage() . "</div>";
        }
    }
}

// 2. Add/Edit Item
if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
    
    // Sanitize and collect data
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? 0;
    $category_id = $_POST['category_id'] ?? 0; // The required category ID
    $available = isset($_POST['available']) ? 1 : 0;
    $item_id = $_POST['item_id'] ?? null;
    $image_filename = $_POST['existing_image'] ?? null; 

    // --- FILE UPLOAD LOGIC (Unchanged from previous step, but included for completeness) ---
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $file_tmp_path = $_FILES['image']['tmp_name'];
        $file_name = $_FILES['image']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_ext, $allowed_exts)) {
            $safe_name = preg_replace('/[^a-z0-9]/', '', strtolower(substr($name, 0, 20)));
            $new_file_name = ($safe_name ?: 'item') . '-' . time() . '.' . $file_ext;
            $upload_path = 'assets/images/' . $new_file_name;

            if (move_uploaded_file($file_tmp_path, $upload_path)) {
                if ($_POST['action'] === 'edit' && $_POST['existing_image'] && file_exists('assets/images/' . $_POST['existing_image'])) {
                     unlink('assets/images/' . $_POST['existing_image']);
                }
                $image_filename = $new_file_name; 
            } else {
                $message = "<div class='alert alert-error'>Error moving uploaded file. Check folder permissions (assets/images).</div>";
                $image_filename = $_POST['existing_image'] ?? null; 
            }
        } else {
            $message = "<div class='alert alert-error'>Invalid file type. Only JPG, PNG, and GIF are allowed.</div>";
            $image_filename = $_POST['existing_image'] ?? null; 
        }
    }
    // --- END FILE UPLOAD LOGIC ---

    if (!empty($name) && $price > 0 && $category_id > 0) { // Added $category_id validation
        try {
            if ($_POST['action'] === 'add') {
                $stmt = $pdo->prepare("INSERT INTO menu_items (category_id, name, description, price, available, image) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$category_id, $name, $description, $price, $available, $image_filename]);
                $message = "<div class='alert alert-success'>New item published successfully!</div>";
            } else { // Edit
                $stmt = $pdo->prepare("UPDATE menu_items SET category_id = ?, name = ?, description = ?, price = ?, available = ?, image = ? WHERE id = ?");
                $stmt->execute([$category_id, $name, $description, $price, $available, $image_filename, $item_id]);
                $message = "<div class='alert alert-success'>Item updated successfully!</div>";
            }
        } catch (\PDOException $e) {
            $message = "<div class='alert alert-error'>Database error: " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert alert-error'>Name, Price, and Category are required.</div>"; // Updated error message
    }
}

// --- Fetch Data for Display ---
$menu_items = $pdo->query("SELECT mi.*, mc.name as category_name FROM menu_items mi JOIN menu_categories mc ON mi.category_id = mc.id ORDER BY mi.id DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM menu_categories ORDER BY name")->fetchAll(); // Fetching all categories

// --- Handle Edit Mode ---
$edit_item = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        header('Location: manage_menu.php'); 
        exit;
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Manage Menu</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>.container { max-width: 1400px; } .form-section { background: white; padding: 25px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); border-left: 5px solid var(--accent-color);}</style>
</head>
<body>
    <header class="header-main">
        <div class="header-content">
            <h1>🍔 Menu Management</h1>
            <nav class="nav-bar">
                <a href="manage_menu.php">Menu Management</a>
                <a href="admin.php">Orders</a>
                <a href="admin_logout.php" style="color: #e74c3c;">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <?= $message ?>
        
        <div class="form-section">
            <h2><?= $edit_item ? 'Edit Item: ' . htmlspecialchars($edit_item['name']) : 'Publish New Food Item' ?></h2>
            <form class="checkout-form" method="POST" action="manage_menu.php" enctype="multipart/form-data"> <?php if ($edit_item): ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="item_id" value="<?= $edit_item['id'] ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="add">
                <?php endif; ?>

                <label for="name">Item Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($edit_item['name'] ?? '') ?>" required>
                
                <label for="description">Description</label>
                <textarea name="description" rows="3"><?= htmlspecialchars($edit_item['description'] ?? '') ?></textarea>
                
                <label for="price">Price (₦)</label>
                <input type="number" name="price" step="0.01" value="<?= $edit_item['price'] ?? '' ?>" required>
                
                <label for="category_id">Category</label>
                <select name="category_id" required style="width: 100%; padding: 10px; margin-bottom: 20px; border-radius: 8px;">
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>" 
                            <?= ($edit_item && $edit_item['category_id'] == $category['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="image">Food Image (Optional)</label>
                <input type="file" name="image" id="image" accept="image/*" style="border: none; padding-left: 0;">
                <?php if ($edit_item && $edit_item['image']): ?>
                    <p style="margin-top: 5px;">Current Image: 
                        <img src="assets/images/<?= htmlspecialchars($edit_item['image']) ?>" 
                        alt="<?= htmlspecialchars($edit_item['name']) ?>" style="width: 100px; height: auto; border-radius: 5px;">
                    </p>
                    <input type="hidden" name="existing_image" value="<?= htmlspecialchars($edit_item['image']) ?>">
                <?php endif; ?>

                <label style="display: flex; align-items: center; margin-top: 10px;">
                    <input type="checkbox" name="available" value="1" 
                        <?= ($edit_item === null || $edit_item['available'] == 1) ? 'checked' : '' ?> 
                        style="width: auto; margin-right: 10px;">
                    Available to Customers? (Uncheck to hide)
                </label>

                <button type="submit" class="checkout-btn" style="background-color: var(--primary-color);">
                    <?= $edit_item ? 'Save Changes' : 'Publish Item' ?>
                </button>
                <?php if ($edit_item): ?>
                    <p style="text-align: center; margin-top: 10px;"><a href="manage_menu.php">Cancel Edit</a></p>
                <?php endif; ?>
            </form>
        </div>

        <h2>Current Menu Items</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Category</th>
                    <th>Available</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($menu_items as $item): ?>
                <tr>
                    <td><?= $item['id'] ?></td>
                    <td>
                        <?php if ($item['image']): ?>
                            <img src="assets/images/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 5px;">
                        <?php else: ?>
                            (No Image)
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td>₦<?= number_format($item['price'], 2) ?></td>
                    <td><?= htmlspecialchars($item['category_name']) ?></td>
                    <td><?= $item['available'] ? '✅ Yes' : '❌ No' ?></td>
                    <td>
                        <a href="manage_menu.php?edit_id=<?= $item['id'] ?>" style="color: var(--accent-color); margin-right: 10px;">Edit</a>
                        <form method="POST" action="manage_menu.php" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to delete this item? This cannot be undone.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                            <button type="submit" style="border: none; background: none; color: #c0392b; cursor: pointer; text-decoration: underline;">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>

    <footer class="footer-main">&copy; <?= date('Y') ?> Gourmet Grub MVP. | Admin Panel.</footer>
</body>
</html>