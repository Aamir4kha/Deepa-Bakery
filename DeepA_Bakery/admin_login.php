<?php
session_start();
require_once 'includes/db.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: admin_panel.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? AND role = 'admin' LIMIT 1");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_name'] = $admin['username'];
        header('Location: admin_panel.php');
        exit();
    }
    $error = 'Invalid admin username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Dipa Bakery</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-icon">🎂</div>
        <h1>Dipa Bakery Admin</h1>
        <p>Sign in to manage customer orders.</p>
        <?php if ($error): ?><p class="alert alert--error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <form method="post">
            <label for="username">Username</label>
            <input id="username" name="username" required autocomplete="username">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
            <button type="submit">Login to dashboard</button>
        </form>
        <a class="customer-link" href="login1.php">Customer login</a>
    </main>
</body>
</html>
