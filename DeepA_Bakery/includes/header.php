<?php
// session_start();

if(isset($_POST['add_to_cart'])){
    $id = $_POST['product_id'];
    $qty = $_POST['quantity'];

    if(!isset($_SESSION['cart'])){
        $_SESSION['cart'] = [];
    }

    if(isset($_SESSION['cart'][$id])){
        $_SESSION['cart'][$id] += $qty;
    } else {
        $_SESSION['cart'][$id] = $qty;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="home6.css">
    <title>header</title>
</head>
<body>
    
<header>
        <nav class="navbar section-content">
            <a href="#" class="nav-logo">
                <h2 class="logo-text">🎂 Dipa Bakery</h2>
            </a>
            <ul class="nav-menu">
                <button id="menu-close-button" class="fas fa-times"></button>
                <li class="nav-item">
                    <a href="home6.php" class="nav-link">Home</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php#about" class="nav-link">About</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php#menu" class="nav-link">Menu</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php#testimonials" class="nav-link">Testimonials</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php#gallery" class="nav-link">Gallery</a>
                </li>
                <li class="nav-item">
                    <a href="home6.php#contact" class="nav-link">Contact</a>
                </li>
               <li class="nav-item">
                    <?php if(isset($_SESSION['username'])): ?>
                     <a href="account.php" class="nav-link">Account</a>
                     <?php else: ?>
                     <a href="login1.php" class="nav-link">Login</a>
                     <?php endif; ?>
                </li>
                <li class="nav-item cart-icon">
    <a href="cart.php" class="nav-link">
        <i class="fas fa-shopping-cart"></i>
        <?php if(isset($_SESSION['cart'])): ?>
            <span class="cart-count"><?php echo array_sum($_SESSION['cart']); ?></span>
        <?php endif; ?>
    </a>
</li>

            </ul>
            <button id="menu-open-button" class="fas fa-bars"></button>
        </nav>
    </header>
    
</body>
</html>