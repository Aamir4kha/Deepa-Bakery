<?php
include 'config.php';
require_once 'includes/user_activity.php';
session_start();

if($_SERVER["REQUEST_METHOD"]=="POST"){
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $passwordPlain = $_POST['password'];

    // Browser validation can be bypassed, so validate again on the server.
    $emailPattern = '/^[A-Za-z0-9._%+-]+@gmail\.com$/i';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match($emailPattern, $email)) {
        $_SESSION['register_error'] = "Only a Gmail address is allowed, for example abc@gmail.com.";
        header("Location: login1.php#register");
        exit;
    }

    if (!preg_match('/^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}$/', $passwordPlain)) {
        $_SESSION['register_error'] = "Password must be at least 8 characters and include an uppercase letter, a number, and a symbol.";
        header("Location: login1.php#register");
        exit;
    }

    $password = password_hash($passwordPlain, PASSWORD_DEFAULT);

    // Check if username or email already exists.
    $checkStmt = $conn->prepare('SELECT 1 FROM users WHERE username = ? OR email = ? LIMIT 1');
    $checkStmt->bind_param('ss', $username, $email);
    $checkStmt->execute();
    $alreadyExists = $checkStmt->get_result()->num_rows > 0;
    $checkStmt->close();

    if ($alreadyExists) {
        // Already exists → set error message in session
        $_SESSION['register_error'] = "Username or Email already exists";
        header("Location: login1.php#register"); // return to register page divort
        exit;
    } else {
        // Insert new user
        $insertStmt = $conn->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
        $insertStmt->bind_param('sss', $username, $email, $password);
        if ($insertStmt->execute()) {
            recordUserActivity($conn, (int) $insertStmt->insert_id, $username, 'registered');
            $insertStmt->close();
            $_SESSION['register_success'] = "Registration successful!";
            header("Location: login1.php"); // if the username and email id is uniq to register 
            exit;
        } else {
            $insertStmt->close();
            $_SESSION['register_error'] = 'Registration could not be completed. Please try again.';
            header("Location: login1.php#register"); // return to register page divort
            exit;
        }
    }
}

?>
