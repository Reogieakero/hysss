<?php
session_start();

$defined_email = "admin@doctrack.com";
$defined_password = "password123";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $pass = trim($_POST['password']);

    if ($email === $defined_email && $pass === $defined_password) {
        $_SESSION['admin_id'] = 1;
        $_SESSION['admin_name'] = "System Admin";
        header("Location: dashboard.php");
        exit();
    } else {
        $_SESSION['login_error'] = "The email or password you entered is incorrect. Please try again.";
        header("Location: login.php");
        exit();
    }
}
?>