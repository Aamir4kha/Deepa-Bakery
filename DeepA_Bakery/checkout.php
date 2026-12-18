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

function createOrderNumber(mysqli $conn): string
{
    do {
        $orderNumber = (string) random_int(100000000000, 999999999999);
        $stmt = $conn->prepare('SELECT 1 FROM orders WHERE order_number = ? LIMIT 1');
        $stmt->bind_param('s', $orderNumber);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
    } while ($exists);

    return $orderNumber;
}

$userId = (int) $_SESSION['user_id'];
$productId = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT) ?: 0;
$quantity = max(1, filter_input(INPUT_GET, 'qty', FILTER_VALIDATE_INT) ?: 1);
$message = '';
$messageType = '';
$cartItems = [];

if ($productId > 0) {
    $stmt = $conn->prepare('SELECT product_id, name, price, stock_quantity, image FROM products WHERE product_id = ?');
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($product && (int) $product['stock_quantity'] >= $quantity) {
        $product['quantity'] = $quantity;
        $cartItems[] = $product;
    } else {
        $message = !$product || (int) ($product['stock_quantity'] ?? 0) === 0 ? 'This product is not available.' : 'Only '.$product['stock_quantity'].' items are available.';
        $messageType = 'error';
    }
} else {
    $stmt = $conn->prepare(
        'SELECT p.product_id, p.name, p.price, p.image, p.stock_quantity, c.quantity
         FROM cart AS c INNER JOIN products AS p ON p.product_id = c.product_id
         WHERE c.id = ? AND c.quantity > 0'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $cartItems[] = $row;
    }
    $stmt->close();
}

$userAddress = [];
$stmt = $conn->prepare('SELECT name, addr1, addr2, city, state, pincode, mobile, email FROM user_addresses WHERE user_id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$userAddress = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    $name = trim($_POST['name'] ?? $_POST['cust_name'] ?? '');
    $addr1 = trim($_POST['addr1'] ?? '');
    $addr2 = trim($_POST['addr2'] ?? '');
    $city = strtolower(trim($_POST['city'] ?? ''));
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $mobile = trim($_POST['mobile'] ?? $_POST['mobileno'] ?? '');
    $email = trim($_SESSION['email'] ?? $_POST['cust_email'] ?? '');
    $method = $_POST['payment_method'] ?? '';
    $userAddress = compact('name', 'addr1', 'addr2', 'city', 'state', 'pincode', 'mobile', 'email');

    $validCities = ['jamnagar', 'khambhalia'];
    $validPins = ['361305', '360001'];

    if (empty($cartItems)) {
        $message = 'Your cart is empty. Please add a product before checkout.';
    } elseif ($name === '' || $addr1 === '' || $city === '' || $state === '') {
        $message = 'Please fill in all required address fields.';
    } elseif (!in_array($city, $validCities, true)) {
        $message = 'Sorry, delivery is available only in Jamnagar or Khambhalia.';
    } elseif (!in_array($pincode, $validPins, true) || !preg_match('/^\d{6}$/', $pincode)) {
        $message = 'Invalid pin code. Only 361305 or 360001 is allowed.';
    } elseif (!preg_match('/^\d{10}$/', $mobile)) {
        $message = 'Please enter a valid 10-digit mobile number.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } elseif ($method !== 'cod') {
        $message = 'Please select Cash on Delivery.';
    } else {
        $address = implode(', ', array_filter([$name, $addr1, $addr2, ucwords($city), $state])) . ' - ' . $pincode;

        try {
            $conn->begin_transaction();
            $orderStmt = $conn->prepare('INSERT INTO orders (order_number, user_id, product_id, quantity, total, address, mobile, email, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');

            foreach ($cartItems as $item) {
                $itemProductId = (int) $item['product_id'];
                $itemQuantity = (int) $item['quantity'];
                $stockStmt = $conn->prepare('SELECT stock_quantity FROM products WHERE product_id = ? FOR UPDATE');
                $stockStmt->bind_param('i', $itemProductId); $stockStmt->execute(); $stockRow = $stockStmt->get_result()->fetch_assoc(); $stockStmt->close();
                if (!$stockRow || (int) $stockRow['stock_quantity'] < $itemQuantity) throw new RuntimeException($item['name'] . ' does not have enough stock.');
                $total = (float) $item['price'] * $itemQuantity;
                // Every cake line receives its own unique order ID.
                $orderNumber = createOrderNumber($conn);
                $orderStmt->bind_param('siiidssss', $orderNumber, $userId, $itemProductId, $itemQuantity, $total, $address, $mobile, $email, $method);
                $orderStmt->execute();
                $reduceStock = $conn->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?');
                $reduceStock->bind_param('ii', $itemQuantity, $itemProductId); $reduceStock->execute(); $reduceStock->close();
            }
            $orderStmt->close();

            $addressStmt = $conn->prepare(
                'INSERT INTO user_addresses (user_id, name, addr1, addr2, city, state, pincode, mobile, email)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), addr1 = VALUES(addr1), addr2 = VALUES(addr2),
                 city = VALUES(city), state = VALUES(state), pincode = VALUES(pincode), mobile = VALUES(mobile), email = VALUES(email)'
            );
            $addressStmt->bind_param('issssssss', $userId, $name, $addr1, $addr2, $city, $state, $pincode, $mobile, $email);
            $addressStmt->execute();
            $addressStmt->close();

            if ($productId === 0) {
                $clearCartStmt = $conn->prepare('DELETE FROM cart WHERE id = ?');
                $clearCartStmt->bind_param('i', $userId);
                $clearCartStmt->execute();
                $clearCartStmt->close();
            }

            $conn->commit();
            $message = 'Order placed successfully with Cash on Delivery!';
            $messageType = 'success';
        } catch (Throwable $exception) {
            $conn->rollback();
            $message = $exception instanceof RuntimeException ? $exception->getMessage() : 'Your order could not be placed. Please try again.';
        }
    }

    if ($messageType !== 'success') {
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Dipa Bakery</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="includes/site_header.css?v=2">
    <link rel="stylesheet" href="checkout.css">
</head>
<body>
    <?php include 'includes/site_header.php'; ?>
    <h2 class="cart-title">Checkout</h2>

    <?php if ($message !== ''): ?>
        <p style="text-align:center; font-size:18px; color:<?= $messageType === 'success' ? 'green' : '#b00020' ?>;">
            <?= e($message) ?>
        </p>
        <?php if ($messageType === 'success'): ?>
            <p style="text-align:center; color:#555;">Redirecting to your orders page in 3 seconds...</p>
            <script>setTimeout(() => { window.location.href = 'order.php'; }, 3000);</script>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($messageType !== 'success' && !empty($cartItems)): ?>
        <table class="cart-table">
            <tr><th>Product</th><th>Image</th><th>Price</th><th>Quantity</th><th>Total</th></tr>
            <?php $grandTotal = 0.0; ?>
            <?php foreach ($cartItems as $item): ?>
                <?php $total = (float) $item['price'] * (int) $item['quantity']; $grandTotal += $total; ?>
                <tr>
                    <td><?= e($item['name']) ?></td>
                    <td><img src="<?= e($item['image']) ?>" class="checkout-image" alt="<?= e($item['name']) ?>"></td>
                    <td>₹<?= number_format((float) $item['price'], 2) ?></td>
                    <td><?= (int) $item['quantity'] ?></td>
                    <td>₹<?= number_format($total, 2) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr><td colspan="4" style="text-align:right;"><strong>Grand Total:</strong></td><td><strong>₹<?= number_format($grandTotal, 2) ?></strong></td></tr>
        </table>

        <?php $hasAddress = !empty($userAddress); ?>

        <?php if ($hasAddress): ?>
            <form method="post" class="checkout-card address-card" id="saved-address">
                <div class="card-heading">
                    <div><h2>Saved Address</h2><p class="muted">This address will be used for delivery.</p></div>
                    <button type="button" class="secondary-button" data-action="edit-address">Edit</button>
                </div>
                <address>
                    <strong><?= e($userAddress['name']) ?></strong><br>
                    <?= e($userAddress['addr1']) ?><br>
                    <?php if (!empty($userAddress['addr2'])): ?><?= e($userAddress['addr2']) ?><br><?php endif; ?>
                    <?= e($userAddress['city']) ?>, <?= e($userAddress['state']) ?> - <?= e($userAddress['pincode']) ?><br>
                    Mobile: <?= e($userAddress['mobile']) ?>
                </address>
                <?php foreach (['name', 'addr1', 'addr2', 'city', 'state', 'pincode', 'mobile'] as $field): ?>
                    <input type="hidden" name="<?= e($field) ?>" value="<?= e($userAddress[$field] ?? '') ?>">
                <?php endforeach; ?>
                <div class="payment-section"><h3>Payment Method</h3><label><input type="radio" name="payment_method" value="cod" required checked> Cash on Delivery</label></div>
                <button type="submit" name="confirm_order" class="primary-button">Confirm Order</button>
            </form>
        <?php endif; ?>

        <section class="checkout-card address-form-card <?= $hasAddress ? 'hidden' : '' ?>" id="address-form-section">
            <div class="card-heading">
                <div><h2><?= $hasAddress ? 'Edit Address' : 'Add Your Address' ?></h2><p class="muted">Required fields are marked with *.</p></div>
                <?php if ($hasAddress): ?><button type="button" class="secondary-button" data-action="cancel-edit">Cancel</button><?php endif; ?>
            </div>
            <form method="post" class="address-form">
                <label for="name">Full Name *</label><input id="name" name="name" type="text" value="<?= e($userAddress['name'] ?? '') ?>" required>
                <label for="mobile">Mobile Number *</label><input id="mobile" name="mobile" type="text" inputmode="numeric" pattern="\d{10}" maxlength="10" value="<?= e($userAddress['mobile'] ?? '') ?>" required>
                <label for="addr1">Address Line 1 *</label><input id="addr1" name="addr1" type="text" value="<?= e($userAddress['addr1'] ?? '') ?>" required>
                <label for="addr2">Address Line 2</label><input id="addr2" name="addr2" type="text" value="<?= e($userAddress['addr2'] ?? '') ?>">
                <div class="form-grid">
                    <div><label for="city">City *</label><input id="city" name="city" type="text" value="<?= e($userAddress['city'] ?? '') ?>" required></div>
                    <div><label for="state">State *</label><input id="state" name="state" type="text" value="<?= e($userAddress['state'] ?? '') ?>" required></div>
                </div>
                <label for="pincode">Pin Code *</label><input id="pincode" name="pincode" type="text" inputmode="numeric" pattern="\d{6}" maxlength="6" value="<?= e($userAddress['pincode'] ?? '') ?>" required>
                <div class="payment-section"><h3>Payment Method</h3><label><input type="radio" name="payment_method" value="cod" required checked> Cash on Delivery</label></div>
                <button type="submit" name="confirm_order" class="primary-button">Confirm Order</button>
            </form>
        </section>
    <?php elseif ($messageType !== 'success'): ?>
        <p style="text-align:center; color:#b00020;">Your cart is empty. <a href="home6.php">Continue shopping</a></p>
    <?php endif; ?>
    <script src="checkout.js"></script>
</body>
</html>
