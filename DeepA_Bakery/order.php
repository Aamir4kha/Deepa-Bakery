<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['username'], $_SESSION['user_id'])) {
    header('Location: login1.php');
    exit();
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$userId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare(
    'SELECT o.order_id, o.order_number, o.quantity, o.total, o.address, o.mobile, o.payment_method, o.order_status, o.created_at,
            p.name, p.image, p.price
     FROM orders AS o
     INNER JOIN products AS p ON p.product_id = o.product_id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC, o.order_id DESC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | DipA Bakery</title>
    <link rel="stylesheet" href="order.css">
</head>
<body>
    <header class="page-header">
        <a href="home6.php" class="brand">🎂 DipA Bakery</a>
        <a href="account.php" class="back-link">My Account</a>
    </header>

    <main class="orders-page">
        <h1>My Orders</h1>
        <?php if (empty($orders)): ?>
            <section class="empty-state">
                <h2>No orders yet</h2>
                <p>Your placed orders will appear here.</p>
                <a href="home6.php" class="button">Order a cake</a>
            </section>
        <?php else: ?>
            <div class="orders-grid">
                <?php foreach ($orders as $order): ?>
                    <?php $statusClass = strtolower(str_replace(' ', '-', $order['order_status'])); ?>
                    <article class="order-card">
                        <div class="order-card__top">
                            <div>
                                <span class="order-number">Order ID: <?= e($order['order_number']) ?></span>
                                <time datetime="<?= e($order['created_at']) ?>"><?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></time>
                            </div>
                            <span class="status status--<?= e($statusClass) ?>"><?= e($order['order_status']) ?></span>
                        </div>
                        <div class="product-row">
                            <img src="<?= e($order['image']) ?>" alt="<?= e($order['name']) ?>">
                            <div>
                                <h2><?= e($order['name']) ?></h2>
                                <p>Quantity: <?= (int) $order['quantity'] ?></p>
                                <p>Payment: <?= e(strtoupper($order['payment_method'])) ?></p>
                            </div>
                            <strong>₹<?= number_format((float) $order['total'], 2) ?></strong>
                        </div>
                        <p class="delivery-address"><b>Delivery address:</b> <?= e($order['address']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
