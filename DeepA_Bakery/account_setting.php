<?php
// Start session to check if user is logged in
session_start();
if(!isset($_SESSION['username'])){
    header("Location: login1.php");
    exit();
}

// Connect to database
include 'config.php';

$message = "";

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    // Get form values
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Fetch current user password from database
    $stmt = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    // Check if current password is correct
    if($row && password_verify($current_password, $row['password'])){
        // Check if new and confirm password match
        if($new_password === $confirm_password){
            // Hash new password before saving
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $update = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
            $update->bind_param("ss", $hashed_password, $_SESSION['username']);
            if($update->execute()){
                $message = "✅ Password updated successfully!";
            } else {
                $message = "❌ Error updating password.";
            }
        } else {
            $message = "⚠️ New and Confirm password do not match.";
        }
    } else {
        $message = "❌ Current password is incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Account Settings</title>
    <!-- Link CSS file -->
    <link rel="stylesheet" href="account_setting.css">
    <!-- Font Awesome for eye icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <!-- Navigation bar -->
    <header>
        <nav class="navbar">
            <h2 class="logo">🎂 DipA Bakery</h2>
            <ul class="nav-menu">
                <li><a href="home6.php">Home</a></li>
                <li><a href="account.php">Account</a></li>
                <li><a href="logout.php" class="logout-btn">Logout</a></li>
            </ul>
        </nav>
    </header>

    <!-- Settings form section -->
    <section class="settings-section">
        <div class="settings-card">
            <h2>⚙️ Account Settings</h2>
            <!-- PHP message will be shown here -->
            <?php if(!empty($message)): ?>
                <p class="message"><?php echo $message; ?></p>
            <?php endif; ?>

            <!-- Password update form -->
            <form method="POST" action="account_setting.php">
                <label>Current Password:</label>
                <div class="password-wrapper">
                    <input type="password" id="current_password" name="current_password" required>
                    <i class="fa-solid fa-eye toggle-eye"></i>
                </div>
                <br><br>

                <label>New Password:</label>
                <div class="password-wrapper">
                    <input type="password" id="new_password" name="new_password" required>
                    <i class="fa-solid fa-eye toggle-eye"></i>
                </div>
                <br><br>

                <label>Confirm Password:</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" required>
                    <i class="fa-solid fa-eye toggle-eye"></i>
                </div>
                <br><br>

                <button type="submit">Update Password</button>
            </form>
        </div>
    </section>

    <!-- Link JS file -->
    <script src="account_setting.js"></script>
</body>
</html>
