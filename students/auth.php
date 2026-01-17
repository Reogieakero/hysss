<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$action = $_GET['action'] ?? '';

if ($action == 'signup' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("INSERT INTO students (fullname, email, password_hash) VALUES (?, ?, ?)");
        $stmt->execute([$fullname, $email, $password]);
        header("Location: login.php?success=1");
    } catch (PDOException $e) {
        $_SESSION['login_error'] = "Email already exists.";
        header("Location: signup.php");
    }
    exit();
}

if ($action == 'login' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM students WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['student_id'] = $user['id'];
        $_SESSION['student_name'] = $user['fullname'];
        $_SESSION['profile_image'] = $user['profile_image']; // Added for Sidebar
        header("Location: dashboard.php");
    } else {
        $_SESSION['login_error'] = "Incorrect email or password.";
        header("Location: login.php");
    }
    exit();
}
?>