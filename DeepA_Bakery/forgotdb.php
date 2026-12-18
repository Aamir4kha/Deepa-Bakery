<?php
session_start();
include 'config.php';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = trim($_POST['email']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Check if both passwords match
    if($new_password !== $confirm_password){
        $_SESSION['forgot_error'] = "Passwords do not match.";
        header("Location: forgot_password.php");
        exit;
    }

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    // Check if email exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){
        // Update password
        $update = $conn->prepare("UPDATE users SET password=? WHERE email=?");
        $update->bind_param("ss", $hashed_password, $email);
        if($update->execute()){
            // ✅ Success → redirect to login page
            $_SESSION['register_success'] = "Password changed successfully. Please login.";
            header("Location: login1.php");
            exit;
        } else {
            $_SESSION['forgot_error'] = "Something went wrong. Try again.";
            header("Location: forgot_password.php");
            exit;
        }
    } else {
        $_SESSION['forgot_error'] = "Email not found.";
        header("Location: forgot_password.php");
        exit;
    }
}
?>
