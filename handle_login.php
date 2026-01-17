<?php
session_start();
require_once 'config/db.php'; 

$defined_admin_email = "admin@doctrack.com";
$defined_admin_password = "password123";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        header("Location: login.php?error=emptyfields");
        exit();
    }

    /**
     * 1. HARDCODED ADMIN CHECK
     * This bypasses the database for the main administrator
     */
    if ($email === $defined_admin_email && $password === $defined_admin_password) {
        $_SESSION['admin_id'] = 1; 
        $_SESSION['admin_name'] = "System Admin";
        $_SESSION['user_role'] = 'admin';
        header("Location: admin/dashboard.php");
        exit();
    }

    /**
     * 2. DATABASE CHECK (FACULTY/PANEL)
     */
    $stmt = $pdo->prepare("SELECT * FROM panel_members WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $panel = $stmt->fetch();

    if ($panel && password_verify($password, $panel['password_hash'])) {
        if ($panel['status'] === 'pending') {
            header("Location: login.php?error=pending");
            exit();
        }
        $_SESSION['panel_id'] = $panel['id'];
        $_SESSION['panel_name'] = $panel['fullname'];
        $_SESSION['user_role'] = 'instructor';
        header("Location: panel_member/dashboard.php");
        exit();
    }

    /**
     * 3. DATABASE CHECK (STUDENTS)
     */
    $stmt = $pdo->prepare("SELECT * FROM students WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $student = $stmt->fetch();

    if ($student && password_verify($password, $student['password_hash'])) {
        $_SESSION['student_id'] = $student['id'];
        $_SESSION['student_name'] = $student['fullname'];
        $_SESSION['user_role'] = 'student';
        header("Location: students/dashboard.php");
        exit();
    }

    // If no match found across hardcoded or database
    $_SESSION['login_error'] = "The email or password you entered is incorrect.";
    header("Location: login.php?error=invalid");
    exit();
}