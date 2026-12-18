<?php
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <link rel="stylesheet" href="forget_pass.css">
</head>
<body>
     <nav class="navbar">
            <h2 class="logo">🎂 DipA Bakery</h2>
            <ul class="nav-menu">
                <li><a href="home6.php">Home</a></li>
                <li><a href="login1.php">Login</a></li>
            </ul>
        </nav>
    </header>
    <div class="wrapper">
        <h2>Reset Password</h2>
        <?php
            if(isset($_SESSION['forgot_error'])){
                echo "<div style='color:red;'>".$_SESSION['forgot_error']."</div>";
                unset($_SESSION['forgot_error']);
            }
            if(isset($_SESSION['forgot_success'])){
                echo "<div style='color:green;'>".$_SESSION['forgot_success']."</div>";
                unset($_SESSION['forgot_success']);
            }
        ?>
        <header>
        <form action="forgotdb.php" method="POST">
            <input type="email" name="email" required placeholder="Enter your email">
            <input type="password" name="new_password" required minlength="8" placeholder="Enter new password">
            <input type="password" name="confirm_password" required minlength="8" placeholder="Confirm new password">
            <button type="submit">Change Password</button>
        </form>
    </div>
</body>
</html>
