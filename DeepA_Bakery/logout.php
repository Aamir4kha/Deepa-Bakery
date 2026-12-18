<?php
session_start();
require_once 'config.php';
require_once 'includes/user_activity.php';

if (isset($_SESSION['user_id'], $_SESSION['username'])) {
    recordUserActivity($conn, (int) $_SESSION['user_id'], $_SESSION['username'], 'logout');
}

session_destroy(); // sab session clear
header("Location: home6.php"); // logout ke baad home page pe bhej do
exit();
?>
