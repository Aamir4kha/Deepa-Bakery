<header class="site-header">
    <nav class="site-nav">
        <a href="home6.php" class="site-logo">🎂 DipA Bakery</a>

        <div class="site-links">
            <a href="home6.php">Home</a>
            <a href="home6.php#about">About</a>
            <a href="home6.php#menu">Menu</a>
            <a href="home6.php#testimonials">Testimonials</a>
            <a href="home6.php#gallery">Gallery</a>
            <a href="home6.php#contact">Contact</a>

            <?php if (isset($_SESSION['username'])): ?>
                <a href="account.php">Account</a>
            <?php else: ?>
                <a href="login1.php">Login</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
