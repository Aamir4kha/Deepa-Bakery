<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/contact_messages.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function saveImage(array $f, string &$error): ?array {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($f['size'] ?? 0) > 5242880) {
        $error = 'Upload a valid image of 5 MB or less.';
        return false;
    }
    
    $types = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    
    if (!isset($types[$mime])) {
        $error = 'Only JPG, PNG and WebP images are allowed.';
        return false;
    }
    
    $dir = __DIR__ . '/uploads/products';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        $error = 'Image folder could not be created.';
        return false;
    }
    
    $path = 'uploads/products/' . bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/' . $path)) {
        $error = 'Image upload failed.';
        return false;
    }
    
    return ['path' => $path, 'file' => __DIR__ . '/' . $path];
}

ensureContactMessagesTable($conn);

$stock = $conn->query("SHOW COLUMNS FROM products LIKE 'stock_quantity'");
if ($stock && !$stock->num_rows) {
    $conn->query('ALTER TABLE products ADD COLUMN stock_quantity INT UNSIGNED NOT NULL DEFAULT 0 AFTER price');
}

$lastSeenColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'last_seen_at'");
if ($lastSeenColumn && !$lastSeenColumn->num_rows) {
    $conn->query('ALTER TABLE users ADD COLUMN last_seen_at DATETIME NULL AFTER created_at');
}

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['admin_csrf'];
$allowedStatuses = ['Pending', 'Confirmed', 'Baking', 'Out for delivery', 'Delivered', 'Cancelled'];
$flash = '';
$type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $flash = 'Request could not be verified.';
        $type = 'error';
    } else {
        $action = $_POST['action'] ?? '';
        $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        
        if ($action === 'add_product' || $action === 'update_product') {
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
            $quantity = filter_input(INPUT_POST, 'stock_quantity', FILTER_VALIDATE_INT);
            
            if ($name === '' || $description === '' || $price === false || $price <= 0 || $quantity === false || $quantity < 0 || ($action === 'update_product' && !$id)) {
                $flash = 'Enter valid product details.';
                $type = 'error';
            } else {
                $old = null;
                if ($action === 'update_product') {
                    $s = $conn->prepare('SELECT image FROM products WHERE product_id=?');
                    $s->bind_param('i', $id);
                    $s->execute();
                    $old = $s->get_result()->fetch_assoc();
                    $s->close();
                }
                
                if ($action === 'update_product' && !$old) {
                    $flash = 'Product was not found.';
                    $type = 'error';
                } else {
                    $error = '';
                    $newImage = saveImage($_FILES['image'] ?? [], $error);
                    
                    if ($newImage === false || ($action === 'add_product' && $newImage === null)) {
                        $flash = $error ?: 'Please select an image.';
                        $type = 'error';
                    } else {
                        $image = $newImage['path'] ?? $old['image'];
                        
                        if ($action === 'add_product') {
                            $s = $conn->prepare('INSERT INTO products (name, description, price, stock_quantity, image) VALUES (?, ?, ?, ?, ?)');
                            $s->bind_param('ssdis', $name, $description, $price, $quantity, $image);
                        } else {
                            $s = $conn->prepare('UPDATE products SET name=?, description=?, price=?, stock_quantity=?, image=? WHERE product_id=?');
                            $s->bind_param('ssdisi', $name, $description, $price, $quantity, $image, $id);
                        }
                        
                        if ($s->execute()) {
                            if ($newImage && $old && str_starts_with($old['image'], 'uploads/products/') && is_file(__DIR__ . '/' . $old['image'])) {
                                unlink(__DIR__ . '/' . $old['image']);
                            }
                            $flash = $action === 'add_product' ? 'Product added successfully.' : 'Product updated successfully.';
                            $type = 'success';
                        } else {
                            if ($newImage) {
                                unlink($newImage['file']);
                            }
                            $flash = 'Product could not be saved.';
                            $type = 'error';
                        }
                        $s->close();
                    }
                }
            }
        } elseif ($action === 'update_stock') {
            $quantity = filter_input(INPUT_POST, 'stock_quantity', FILTER_VALIDATE_INT);
            if (!$id || $quantity === false || $quantity < 0) {
                $flash = 'Enter a valid quantity.';
                $type = 'error';
            } else {
                $s = $conn->prepare('UPDATE products SET stock_quantity=? WHERE product_id=?');
                $s->bind_param('ii', $quantity, $id);
                $s->execute();
                $s->close();
                $flash = 'Stock quantity updated.';
                $type = 'success';
            }
        } elseif ($action === 'update_order') {
            $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
            $orderStatus = trim($_POST['order_status'] ?? '');

            if (!$orderId || !in_array($orderStatus, $allowedStatuses, true)) {
                $flash = 'Select a valid order status.';
                $type = 'error';
            } else {
                $s = $conn->prepare('UPDATE orders SET order_status=? WHERE order_id=?');
                $s->bind_param('si', $orderStatus, $orderId);
                if ($s->execute() && $s->affected_rows >= 0) {
                    $flash = 'Order status updated successfully.';
                    $type = 'success';
                } else {
                    $flash = 'Order status could not be updated.';
                    $type = 'error';
                }
                $s->close();
            }
        } elseif ($action === 'delete_product') {
            $s = $conn->prepare('SELECT image, (SELECT COUNT(*) FROM orders WHERE product_id=?) as ordered FROM products WHERE product_id=?');
            $s->bind_param('ii', $id, $id);
            $s->execute();
            $p = $s->get_result()->fetch_assoc();
            $s->close();
            
            if (!$p) {
                $flash = 'Product was not found.';
                $type = 'error';
            } elseif ($p['ordered']) {
                $flash = 'Product is in an order, so it cannot be deleted. Set stock to 0 instead.';
                $type = 'error';
            } else {
                $s = $conn->prepare('DELETE FROM products WHERE product_id=?');
                $s->bind_param('i', $id);
                if ($s->execute()) {
                    if (str_starts_with($p['image'], 'uploads/products/') && is_file(__DIR__ . '/' . $p['image'])) {
                        unlink(__DIR__ . '/' . $p['image']);
                    }
                    $flash = 'Product deleted successfully.';
                    $type = 'success';
                } else {
                    $flash = 'Product could not be deleted.';
                    $type = 'error';
                }
                $s->close();
            }
        }
    }
}

$edit = null;
$editId = filter_input(INPUT_GET, 'edit_product', FILTER_VALIDATE_INT);
if ($editId) {
    $s = $conn->prepare('SELECT * FROM products WHERE product_id=?');
    $s->bind_param('i', $editId);
    $s->execute();
    $edit = $s->get_result()->fetch_assoc();
    $s->close();
}

$r = $conn->query('SELECT product_id, name, description, price, stock_quantity, image, created_at FROM products ORDER BY created_at DESC, product_id DESC');
$products = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];

$r = $conn->query('SELECT name, email, message, created_at FROM contact_messages ORDER BY created_at DESC');
$messages = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];

$r = $conn->query('SELECT o.order_id, o.order_number, o.quantity, o.total, o.address, o.mobile, o.email, o.payment_method, o.order_status, o.created_at, u.username, p.name as product_name, p.image FROM orders o INNER JOIN users u ON u.id=o.user_id INNER JOIN products p ON p.product_id=o.product_id ORDER BY o.created_at DESC, o.order_id DESC');
$orders = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];

$r = $conn->query("SELECT COUNT(*) as total_users, SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as new_users, SUM(last_seen_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)) as online_users FROM users WHERE role='customer'");
$userStatus = $r ? $r->fetch_assoc() : ['total_users' => 0, 'new_users' => 0, 'online_users' => 0];

$r = $conn->query("SELECT username, email, last_seen_at FROM users WHERE role='customer' AND last_seen_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) ORDER BY last_seen_at DESC");
$onlineUsers = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];

$r = $conn->query("SELECT u.id, u.username, u.email, CONCAT_WS(', ', NULLIF(a.addr1,''), NULLIF(a.addr2,''), NULLIF(a.city,''), NULLIF(a.state,''), NULLIF(a.pincode,'')) AS address FROM users u LEFT JOIN user_addresses a ON a.user_id=u.id WHERE u.role='customer' ORDER BY u.id DESC");
$allUsers = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];

$onlineList = '';
foreach ($onlineUsers as $user) {
    $onlineList .= '
    <div class="online-user">
        <b><i class="online-dot"></i>' . e($user['username']) . '</b>
        <small>' . e($user['email']) . ' · Active ' . e(date('d M Y, h:i A', strtotime($user['last_seen_at']))) . '</small>
    </div>';
}

if ($onlineList === '') {
    $onlineList = '<p class="empty-state">No customer is currently online.</p>';
}

$allUsersList = '
<div class="table-scroll customer-table">
    <table>
        <thead>
            <tr>
                <th>User ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Address</th>
            </tr>
        </thead>
        <tbody>';
        
foreach ($allUsers as $user) {
    $allUsersList .= '
            <tr>
                <td>#' . (int)$user['id'] . '</td>
                <td><b>' . e($user['username']) . '</b></td>
                <td>' . e($user['email']) . '</td>
                <td>' . e($user['address'] ?: 'Address not added') . '</td>
            </tr>';
}

$allUsersList .= $allUsers ? '</tbody></table></div>' : '<tr><td colspan="4" class="no-orders">No customers found.</td></tr></tbody></table></div>';

$userStatusHtml = '
<section id="user-status" class="panel user-status-panel">
    <div class="panel-title">
        <div>
            <p class="eyebrow">CUSTOMER STATUS</p>
            <h2>Users &amp; live login</h2>
            <p>Online users have been active in the last 5 minutes.</p>
        </div>
    </div>
    <div class="user-status-grid">
        <div class="user-status-card">
            <span>Total users</span>
            <b>' . (int)$userStatus['total_users'] . '</b>
        </div>
        <div class="user-status-card">
            <span>New users (last 7 days)</span>
            <b>' . (int)$userStatus['new_users'] . '</b>
        </div>
        <div class="user-status-card">
            <span><i class="online-dot"></i>Live users</span>
            <b>' . (int)$userStatus['online_users'] . '</b>
        </div>
    </div>
    <div class="panel-title online-title">
        <div>
            <h2>Currently online</h2>
        </div>
    </div>
    ' . $onlineList . '
    <div class="panel-title all-users-title">
        <div>
            <h2>Total users</h2>
            <p>Customer account and address details.</p>
        </div>
    </div>
    ' . $allUsersList . '
</section>';

$userStatusStyle = '
<style>
    .user-status-grid { display: grid; gap: 15px; grid-template-columns: repeat(3, 1fr); }
    .user-status-card { background: #fff6eb; border-radius: 10px; padding: 16px; }
    .user-status-card b { color: #6f3421; display: block; font-size: 27px; margin-top: 7px; }
    .online-title, .all-users-title { margin-top: 24px; }
    .customer-table table { min-width: 700px; }
    .online-user { border-top: 1px solid #f1e6de; padding: 12px 0; }
    .online-user small { color: #78665d; display: block; margin-top: 3px; }
    .online-dot { background: #20a454; border-radius: 50%; display: inline-block; height: 9px; margin-right: 6px; width: 9px; }
    @media (max-width: 640px) {
        .user-status-grid { grid-template-columns: 1fr; }
    }
</style>';

ob_start(function ($html) use ($userStatusHtml, $userStatusStyle) {
    $html = str_replace('</head>', $userStatusStyle . '</head>', $html);
    $html = str_replace('<section id="add-product"', $userStatusHtml . '<section id="add-product"', $html);
    return str_replace(
        '<a href="#add-product"><i class="fa-solid fa-circle-plus"></i> Add Product</a>', 
        '<a href="#user-status"><i class="fa-solid fa-users"></i> User Status</a><a href="#add-product"><i class="fa-solid fa-circle-plus"></i> Add Product</a>', 
        $html
    );
});
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Panel | DipA Bakery</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
    <style>
        .text-link { color: var(--coffee); font-weight: bold; text-decoration: none; }
        .products-panel, .quantity-panel { max-width: 100%; }
        .product-table table { min-width: 1100px; }
        .quantity-table table { min-width: 720px; }
        .product-description { display: block; max-width: 280px; white-space: normal; }
        .stock-badge { background: #e0f4e6; border-radius: 20px; color: #176b37; display: inline-block; font-size: 12px; font-weight: bold; padding: 7px 10px; white-space: nowrap; }
        .stock-badge--empty { background: #ffe7e1; color: #a43124; }
        .product-actions { display: flex; gap: 7px; min-width: 145px; }
        .product-actions form { margin: 0; }
        .action-button { align-items: center; border: 0; border-radius: 7px; cursor: pointer; display: inline-flex; font: inherit; font-size: 12px; font-weight: bold; gap: 5px; padding: 8px 10px; text-decoration: none; }
        .action-button--edit { background: #fff0d5; color: #8b4914; }
        .action-button--delete { background: #ffe7e1; color: #a52f25; }
        .quantity-form { align-items: center; display: flex; gap: 8px; }
        .quantity-form input { border: 1px solid #dec9b9; border-radius: 7px; font: inherit; padding: 8px; width: 95px; }
        .quantity-form button { background: var(--coffee); border: 0; border-radius: 7px; color: #fff; cursor: pointer; font-weight: bold; padding: 9px 11px; }
    </style>
</head>
<body>

<aside class="admin-sidebar" id="admin-sidebar">
    <a href="admin_panel.php" class="admin-brand">
        🎂 <span>DipA Bakery</span><small>ADMIN PANEL</small>
    </a>
    <nav class="side-menu">
        <a class="active" href="#dashboard"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        <a href="#add-product"><i class="fa-solid fa-circle-plus"></i> Add Product</a>
        <a href="#all-products"><i class="fa-solid fa-boxes-stacked"></i> Products</a>
        <a href="#quantity-management"><i class="fa-solid fa-cubes"></i> Quantity</a>
        <a href="#orders"><i class="fa-solid fa-bag-shopping"></i> Orders</a>
        <a href="#messages"><i class="fa-solid fa-envelope"></i> Messages</a>
        <a class="logout-link" href="admin_logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </nav>
</aside>

<main class="admin-page">
    <header class="mobile-header">
        <button id="menu-toggle" aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>
        <strong>🎂 DipA Bakery</strong>
    </header>

    <section id="dashboard">
        <div class="page-title">
            <p class="eyebrow">BAKERY OVERVIEW</p>
            <h1>Welcome back, <?= e($_SESSION['admin_name'] ?? 'Admin') ?></h1>
            <p>Manage your catalogue and product inventory here.</p>
        </div>
        <?php if ($flash): ?>
            <p class="alert alert--<?= e($type) ?>"><?= e($flash) ?></p>
        <?php endif; ?>
    </section>

    <section id="add-product" class="panel product-panel">
        <div class="panel-title">
            <div>
                <p class="eyebrow">CATALOGUE</p>
                <h2><?= $edit ? 'Edit product' : 'Add a product' ?></h2>
                <p><?= $edit ? 'Update the product information and quantity.' : 'Add a cake or bakery item to the customer menu.' ?></p>
            </div>
            <?php if ($edit): ?>
                <a class="text-link" href="admin_panel.php#add-product">Cancel edit</a>
            <?php endif; ?>
        </div>
        <form method="post" enctype="multipart/form-data" class="product-form">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="<?= $edit ? 'update_product' : 'add_product' ?>">
            <?php if ($edit): ?>
                <input type="hidden" name="product_id" value="<?= (int)$edit['product_id'] ?>">
            <?php endif; ?>
            
            <div>
                <label for="name">Product name</label>
                <input id="name" name="name" value="<?= e($edit['name'] ?? '') ?>" required>
            </div>
            
            <div>
                <label for="price">Price (₹)</label>
                <input id="price" name="price" type="number" min="1" step="0.01" value="<?= e($edit['price'] ?? '') ?>" required>
            </div>
            
            <div>
                <label for="stock_quantity">Available quantity</label>
                <input id="stock_quantity" name="stock_quantity" type="number" min="0" value="<?= e($edit['stock_quantity'] ?? '0') ?>" required>
            </div>
            
            <div>
                <label for="image">Product image<?= $edit ? ' (optional)' : '' ?></label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" <?= $edit ? '' : 'required' ?>>
            </div>
            
            <div class="full-width">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" required><?= e($edit['description'] ?? '') ?></textarea>
            </div>
            
            <button type="submit">
                <i class="fa-solid <?= $edit ? 'fa-floppy-disk' : 'fa-upload' ?>"></i> 
                <?= $edit ? 'Save changes' : 'Upload & add product' ?>
            </button>
        </form>
    </section>

    <section id="all-products" class="panel products-panel">
        <div class="panel-title">
            <div>
                <p class="eyebrow">CATALOGUE</p>
                <h2>All products</h2>
                <p>All products are shown in order-style columns. Edit and Delete are at the end.</p>
            </div>
            <span class="order-total"><?= count($products) ?> products</span>
        </div>
        <div class="table-scroll product-table">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Description</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Added on</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td class="product-cell">
                                <img src="<?= e($p['image']) ?>" alt="">
                                <span>
                                    <b><?= e($p['name']) ?></b>
                                    <small>#<?= (int)$p['product_id'] ?></small>
                                </span>
                            </td>
                            <td>
                                <small class="product-description"><?= e($p['description']) ?></small>
                            </td>
                            <td><b>₹<?= number_format((float)$p['price'], 2) ?></b></td>
                            <td>
                                <span class="stock-badge <?= (int)$p['stock_quantity'] === 0 ? 'stock-badge--empty' : '' ?>">
                                    <?= (int)$p['stock_quantity'] ?> in stock
                                </span>
                            </td>
                            <td><small><?= e(date('d M Y, h:i A', strtotime($p['created_at']))) ?></small></td>
                            <td>
                                <div class="product-actions">
                                    <a class="action-button action-button--edit" href="admin_panel.php?edit_product=<?= (int)$p['product_id'] ?>#add-product">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    <form method="post" onsubmit="return confirm('Delete this product?');">
                                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="action" value="delete_product">
                                        <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                        <button type="submit" class="action-button action-button--delete">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$products): ?>
                        <tr>
                            <td colspan="6" class="no-orders">No products have been added yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="quantity-management" class="panel quantity-panel">
        <div class="panel-title">
            <div>
                <p class="eyebrow">INVENTORY</p>
                <h2>Quantity management</h2>
                <p>Set stock for every product. Set quantity to 0 when it is out of stock.</p>
            </div>
        </div>
        <div class="table-scroll quantity-table">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Current quantity</th>
                        <th>Set quantity</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td class="product-cell">
                                <img src="<?= e($p['image']) ?>" alt="">
                                <span>
                                    <b><?= e($p['name']) ?></b>
                                    <small>₹<?= number_format((float)$p['price'], 2) ?></small>
                                </span>
                            </td>
                            <td>
                                <span class="stock-badge <?= (int)$p['stock_quantity'] === 0 ? 'stock-badge--empty' : '' ?>">
                                    <?= (int)$p['stock_quantity'] ?> in stock
                                </span>
                            </td>
                            <td>
                                <form method="post" class="quantity-form">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="action" value="update_stock">
                                    <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                    <input type="number" name="stock_quantity" min="0" value="<?= (int)$p['stock_quantity'] ?>">
                                    <button type="submit">Update</button>
                                </form>
                            </td>
                            <td><small><?= (int)$p['stock_quantity'] ? 'Available for sale' : 'Out of stock' ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$products): ?>
                        <tr>
                            <td colspan="4" class="no-orders">Add a product first to manage quantity.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="messages" class="panel messages-panel">
        <div class="panel-title">
            <div>
                <p class="eyebrow">CUSTOMER SUPPORT</p>
                <h2>Messages</h2>
            </div>
        </div>
        <div class="message-list">
            <?php foreach ($messages as $m): ?>
                <article class="message-card">
                    <div>
                        <h3><?= e($m['name']) ?></h3>
                        <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>
                    </div>
                    <time><?= e(date('d M Y, h:i A', strtotime($m['created_at']))) ?></time>
                    <p><?= nl2br(e($m['message'])) ?></p>
                </article>
            <?php endforeach; ?>
            <?php if (!$messages): ?>
                <p class="empty-state">No customer messages yet.</p>
            <?php endif; ?>
        </div>
    </section>

    <section id="orders" class="panel orders-panel">
        <div class="panel-title">
            <div>
                <p class="eyebrow">SALES</p>
                <h2>Orders</h2>
                <p>Review every order and update delivery status.</p>
            </div>
        </div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Product</th>
                        <th>Delivery details</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>
                                <b><?= e($o['order_number']) ?></b>
                                <small><?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></small>
                            </td>
                            <td>
                                <b><?= e($o['username']) ?></b>
                                <small><?= e($o['email']) ?><br><?= e($o['mobile']) ?></small>
                            </td>
                            <td class="product-cell">
                                <img src="<?= e($o['image']) ?>" alt="">
                                <span>
                                    <?= e($o['product_name']) ?>
                                    <small>Qty: <?= (int)$o['quantity'] ?> · <?= e(strtoupper($o['payment_method'])) ?></small>
                                </span>
                            </td>
                            <td><small><?= e($o['address']) ?></small></td>
                            <td><b>₹<?= number_format((float)$o['total'], 2) ?></b></td>
                            <td>
                                <form method="post" class="status-form">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="action" value="update_order">
                                    <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                                    <select name="order_status">
                                        <?php foreach ($allowedStatuses as $status): ?>
                                            <option value="<?= e($status) ?>" <?= $o['order_status'] === $status ? 'selected' : '' ?>>
                                                <?= e($status) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$orders): ?>
                        <tr>
                            <td colspan="6" class="no-orders">No orders have been placed yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

<script>
    document.getElementById('menu-toggle')?.addEventListener('click', () => {
        document.getElementById('admin-sidebar').classList.toggle('open');
    });
</script>
</body>
</html>
