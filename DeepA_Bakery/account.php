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
$message = '';
$messageType = '';

$stmt = $conn->prepare('SELECT name, addr1, addr2, city, state, pincode, mobile, email FROM user_addresses WHERE user_id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$address = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_address'])) {
    $name = trim($_POST['name'] ?? '');
    $addr1 = trim($_POST['addr1'] ?? '');
    $addr2 = trim($_POST['addr2'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = $_SESSION['email'] ?? '';
    $address = compact('name', 'addr1', 'addr2', 'city', 'state', 'pincode', 'mobile', 'email');

    if ($name === '' || $addr1 === '' || $city === '' || $state === '' || $pincode === '' || $mobile === '') {
        $message = 'Please fill all required address details.';
        $messageType = 'error';
    } elseif (!preg_match('/^\d{6}$/', $pincode)) {
        $message = 'Please enter a valid 6-digit pin code.';
        $messageType = 'error';
    } elseif (!preg_match('/^\d{10}$/', $mobile)) {
        $message = 'Please enter a valid 10-digit mobile number.';
        $messageType = 'error';
    } else {
        $existsStmt = $conn->prepare('SELECT 1 FROM user_addresses WHERE user_id = ? LIMIT 1');
        $existsStmt->bind_param('i', $userId);
        $existsStmt->execute();
        $exists = $existsStmt->get_result()->num_rows > 0;
        $existsStmt->close();

        if ($exists) {
            $saveStmt = $conn->prepare('UPDATE user_addresses SET name = ?, addr1 = ?, addr2 = ?, city = ?, state = ?, pincode = ?, mobile = ?, email = ? WHERE user_id = ?');
            $saveStmt->bind_param('ssssssssi', $name, $addr1, $addr2, $city, $state, $pincode, $mobile, $email, $userId);
        } else {
            $saveStmt = $conn->prepare('INSERT INTO user_addresses (user_id, name, addr1, addr2, city, state, pincode, mobile, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $saveStmt->bind_param('issssssss', $userId, $name, $addr1, $addr2, $city, $state, $pincode, $mobile, $email);
        }

        if ($saveStmt->execute()) {
            $saveStmt->close();
            $_SESSION['account_success'] = 'Address saved successfully.';
            header('Location: account.php');
            exit();
        }
        $saveStmt->close();
        $message = 'Address could not be saved. Please try again.';
        $messageType = 'error';
    }
}

if (isset($_SESSION['account_success'])) {
    $message = $_SESSION['account_success'];
    $messageType = 'success';
    unset($_SESSION['account_success']);
}

$hasAddress = !empty($address);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account | DipA Bakery</title>
    <link rel="stylesheet" href="account.css">
</head>
<body>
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

    <main class="account-section">
        <section class="account-card profile-card">
            <h1>Welcome, <?= e($_SESSION['username']) ?> 👋</h1>
            <p><?= e($_SESSION['email'] ?? '') ?></p>
        </section>

        <?php if ($message !== ''): ?>
            <p class="message <?= e($messageType) ?>"><?= e($message) ?></p>
        <?php endif; ?>

        <?php if ($hasAddress): ?>
            <section class="account-card address-card" id="saved-address">
                <div class="card-heading">
                    <div>
                        <h2>Saved Address</h2>
                        <p class="muted">This address will be used at checkout.</p>
                    </div>
                    <button type="button" class="secondary-button" data-action="edit-address">Edit</button>
                </div>
                <address>
                    <strong><?= e($address['name']) ?></strong><br>
                    <?= e($address['addr1']) ?><br>
                    <?php if (!empty($address['addr2'])): ?><?= e($address['addr2']) ?><br><?php endif; ?>
                    <?= e($address['city']) ?>, <?= e($address['state']) ?> - <?= e($address['pincode']) ?><br>
                    Mobile: <?= e($address['mobile']) ?>
                </address>
            </section>
        <?php endif; ?>

        <section class="account-card address-form-card <?= $hasAddress && $messageType !== 'error' ? 'hidden' : '' ?>" id="address-form-section">
            <div class="card-heading">
                <div>
                    <h2><?= $hasAddress ? 'Edit Address' : 'Add Your Address' ?></h2>
                    <p class="muted">Required fields are marked with *.</p>
                </div>
                <?php if ($hasAddress): ?><button type="button" class="secondary-button" data-action="cancel-edit">Cancel</button><?php endif; ?>
            </div>
            <form method="post" class="address-form">
                <label for="name">Full Name *</label>
                <input id="name" name="name" type="text" value="<?= e($address['name'] ?? '') ?>" required>
                <label for="mobile">Mobile Number *</label>
                <input id="mobile" name="mobile" type="text" inputmode="numeric" pattern="\d{10}" maxlength="10" value="<?= e($address['mobile'] ?? '') ?>" required>
                <label for="addr1">Address Line 1 *</label>
                <input id="addr1" name="addr1" type="text" value="<?= e($address['addr1'] ?? '') ?>" required>
                <label for="addr2">Address Line 2</label>
                <input id="addr2" name="addr2" type="text" value="<?= e($address['addr2'] ?? '') ?>">
                <div class="form-grid">
                    <div><label for="city">City *</label><input id="city" name="city" type="text" value="<?= e($address['city'] ?? '') ?>" required></div>
                    <div><label for="state">State *</label><input id="state" name="state" type="text" value="<?= e($address['state'] ?? '') ?>" required></div>
                </div>
                <label for="pincode">Pin Code *</label>
                <input id="pincode" name="pincode" type="text" inputmode="numeric" pattern="\d{6}" maxlength="6" value="<?= e($address['pincode'] ?? '') ?>" required>
                <button type="submit" name="save_address" class="primary-button">Save Address</button>
            </form>
        </section>

        <section class="account-card dashboard-section">
            <h2>Your Dashboard</h2>
            <ul>
                <li><a href="order.php">🍰 View Orders</a></li>
                <li><a href="account_setting.php">⚙️ Account Settings</a></li>
            </ul>
        </section>
    </main>
    <script src="account.js"></script>
</body>
</html>
