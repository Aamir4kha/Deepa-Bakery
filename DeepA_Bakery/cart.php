<?php
session_start();
include 'includes/db.php'; // connection file

// --- Add to Cart Logic ---
if(isset($_POST['add_to_cart'])){
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $qty = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $user_id = $_SESSION['user_id'] ?? 0; // ensure login sets this

    $isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    if (!$product_id || !$qty || $qty < 1) {
        if ($isAjax) { http_response_code(422); header('Content-Type: application/json'); echo json_encode(['success' => false, 'message' => 'Please choose a valid quantity.']); exit(); }
        header('Location: home6.php'); exit();
    }

    $stockStmt = $conn->prepare('SELECT stock_quantity FROM products WHERE product_id = ?');
    $stockStmt->bind_param('i', $product_id); $stockStmt->execute();
    $stock = $stockStmt->get_result()->fetch_assoc(); $stockStmt->close();
    $currentQty = 0;
    if (!$user_id) $currentQty = (int) ($_SESSION['cart'][$product_id] ?? 0);
    else { $existingStmt = $conn->prepare('SELECT quantity FROM cart WHERE id = ? AND product_id = ?'); $existingStmt->bind_param('ii', $user_id, $product_id); $existingStmt->execute(); $currentQty = (int) ($existingStmt->get_result()->fetch_assoc()['quantity'] ?? 0); $existingStmt->close(); }
    if (!$stock || (int) $stock['stock_quantity'] < $currentQty + $qty) {
        $message = !$stock || (int) ($stock['stock_quantity'] ?? 0) === 0 ? 'Product is not available.' : 'Only '.$stock['stock_quantity'].' items are available.';
        if ($isAjax) { http_response_code(422); header('Content-Type: application/json'); echo json_encode(['success' => false, 'message' => $message]); exit(); }
        header('Location: home6.php'); exit();
    }

    // Guests can add products too; their cart is saved in the current browser session.
    if (!$user_id) {
        $_SESSION['cart'] = $_SESSION['cart'] ?? [];
        $_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + $qty;
        if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['success' => true, 'cartCount' => array_sum($_SESSION['cart'])]); exit(); }
        header('Location: cart.php'); exit();
    }

    // Insert or update cart
    $stmt = $conn->prepare("SELECT * FROM cart WHERE id=? AND product_id=?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if($row = $result->fetch_assoc()){
        // Update quantity
        $newQty = $row['quantity'] + $qty;
        $update = $conn->prepare("UPDATE cart SET quantity=? WHERE cart_id=?");
        $update->bind_param("ii", $newQty, $row['cart_id']);
        $update->execute();
        $update->close();
    } else {
        // Insert new row
        $insert = $conn->prepare("INSERT INTO cart (id, product_id, quantity) VALUES (?, ?, ?)");
        $insert->bind_param("iii", $user_id, $product_id, $qty);
        $insert->execute();
        $insert->close();
    }
    $stmt->close();
    if ($isAjax) {
        $countStmt = $conn->prepare('SELECT COALESCE(SUM(quantity), 0) AS total FROM cart WHERE id = ?');
        $countStmt->bind_param('i', $user_id); $countStmt->execute();
        $cartCount = (int) ($countStmt->get_result()->fetch_assoc()['total'] ?? 0); $countStmt->close();
        header('Content-Type: application/json'); echo json_encode(['success' => true, 'cartCount' => $cartCount]); exit();
    }
}

// --- Update Quantity Logic ---
if(isset($_POST['update_cart'])){
    $user_id = $_SESSION['user_id'] ?? 0;
    foreach($_POST['quantities'] as $product_id => $qty){
        $product_id = (int) $product_id;
        $qty = max(0, (int) $qty);
        if (!$user_id) {
            if ($qty > 0) $_SESSION['cart'][$product_id] = $qty;
            else unset($_SESSION['cart'][$product_id]);
            continue;
        }
        if($qty > 0){
            $stmt = $conn->prepare("UPDATE cart SET quantity=? WHERE id=? AND product_id=?");
            $stmt->bind_param("iii", $qty, $user_id, $product_id);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare("DELETE FROM cart WHERE id=? AND product_id=?");
            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cart</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="includes/site_header.css?v=2">
    <link rel="stylesheet" href="cart.css">
</head>
<body>

<?php include 'includes/site_header.php'; ?>

<h2 class="cart-title">🛒 Your Shopping Cart</h2>

<?php
$user_id = $_SESSION['user_id'] ?? 0;
$result = null;
if ($user_id) {
    $stmt = $conn->prepare("SELECT p.product_id, p.name, p.price, p.image, p.stock_quantity, c.quantity
                            FROM cart c JOIN products p ON c.product_id = p.product_id WHERE c.id=?");
    $stmt->bind_param("i", $user_id); $stmt->execute(); $result = $stmt->get_result();
} else {
    $guestCart = $_SESSION['cart'] ?? [];
    $guestCart = array_filter($guestCart, static fn($quantity) => (int) $quantity > 0);
    if ($guestCart) {
        $ids = implode(',', array_map('intval', array_keys($guestCart)));
        $result = $conn->query("SELECT product_id, name, price, image, stock_quantity FROM products WHERE product_id IN ($ids)");
        $guestRows = [];
        while ($product = $result->fetch_assoc()) { $product['quantity'] = (int) $guestCart[$product['product_id']]; $guestRows[] = $product; }
        $result = new ArrayIterator($guestRows);
    } else {
        $result = new ArrayIterator([]);
    }
}

$hasItems = $result instanceof ArrayIterator ? $result->count() > 0 : $result->num_rows > 0;
if($hasItems){
    echo '<form method="post" action=""><table class="cart-table">';
    echo '<tr><th>Product</th><th>Image</th><th>Price</th><th>Quantity</th><th>Total</th></tr>';
    $grandTotal = 0;
    $rows = $result instanceof ArrayIterator ? $result : null;
    if ($rows) foreach ($rows as $row) {
        $total = $row['price'] * $row['quantity'];
        $grandTotal += $total;
        $max = max(0, (int) $row['stock_quantity']);
        echo "<tr><td>".htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8')."</td><td><img src='".htmlspecialchars($row['image'], ENT_QUOTES, 'UTF-8')."' class='cart-image'></td><td>₹".$row['price']."</td><td><div class='cart-quantity'><button type='button' class='cart-minus'>−</button><input type='number' name='quantities[".$row['product_id']."]' value='".$row['quantity']."' min='0' max='$max' onchange='this.form.submit()'><button type='button' class='cart-plus' data-max='$max'>+</button></div><small>Available: $max</small></td><td>₹".$total."</td></tr>";
    }
    if (!$rows) while($row = $result->fetch_assoc()){
        $total = $row['price'] * $row['quantity'];
        $grandTotal += $total;
        echo "<tr>";
        echo "<td>".$row['name']."</td>";
        echo "<td><img src='".$row['image']."' class='cart-image'></td>";
        echo "<td>₹".$row['price']."</td>";
        $max = max(0, (int) $row['stock_quantity']);
        echo "<td><div class='cart-quantity'><button type='button' class='cart-minus'>−</button><input type='number' name='quantities[".$row['product_id']."]' value='".$row['quantity']."' min='0' max='$max' onchange='this.form.submit()'><button type='button' class='cart-plus' data-max='$max'>+</button></div><small>Available: $max</small></td>";
        echo "<td>₹".$total."</td>";
        echo "</tr>";
    }
    echo "<tr><td colspan='4' style='text-align:right;'><strong>Grand Total:</strong></td><td><strong>₹".$grandTotal."</strong></td></tr>";
    echo "</table><input type='hidden' name='update_cart' value='1'></form>";
    echo '<a href="checkout.php" class="btn buy-now">Buy All Now</a>';
} else {
    echo "<p class='empty-cart'>Your cart is empty.</p>";
}
if (isset($stmt)) $stmt->close();
?>
<script>document.querySelectorAll('.cart-quantity').forEach((box)=>{const input=box.querySelector('input');box.querySelector('.cart-minus').addEventListener('click',()=>{input.value=Math.max(0,Number(input.value)-1);input.form.submit()});box.querySelector('.cart-plus').addEventListener('click',()=>{const max=Number(box.querySelector('.cart-plus').dataset.max);if(Number(input.value)<max){input.value=Number(input.value)+1;input.form.submit()}})});</script></body>
</html>
