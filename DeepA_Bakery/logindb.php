<?php
session_start();
include 'config.php';
require_once 'includes/user_activity.php';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $loginId = trim($_POST['login_id']);
    $password = trim($_POST['password']);

    // The same login field accepts either the registered username or email.
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $loginId, $loginId);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){
        $row = $result->fetch_assoc();

        if(password_verify($password, $row['password'])){
            // Login success
            session_regenerate_id(true); // security

            // ✅ Save all required session values
            $_SESSION['user_id']   = $row['id'];        // user id
            $_SESSION['username']  = $row['username'];  // username
            $_SESSION['email']     = $row['email'];     // email (important for checkout)

            $seenStmt = $conn->prepare('UPDATE users SET last_seen_at = NOW() WHERE id = ?');
            $seenStmt->bind_param('i', $row['id']);
            $seenStmt->execute();
            $seenStmt->close();

            recordUserActivity($conn, (int) $row['id'], $row['username'], 'login');

            header("Location: home6.php");
            exit;
        } else {
            $_SESSION['error'] = "Please check your Password";
            header("Location: login1.php");
            exit;
        }
    } else {
            $_SESSION['error'] = "Please check your Username/Email or Password";
        header("Location: login1.php");
        exit;
    }
}
?>
