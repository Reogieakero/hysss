<?php
// handle_signup.php
session_start();
require_once 'config/db.php'; // Ensure this matches your filename

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $role = $_POST['role'] ?? '';
    $fullname = $_POST['fullname'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Backend Password Verification
    if (strlen($password) < 8 || !preg_match("/[A-Z]/", $password) || !preg_match("/[0-9]/", $password)) {
        die("Security error: Password does not meet institutional requirements.");
    }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        if ($role === 'student') {
            // Prepared statement for students table
            $sql = "INSERT INTO students (fullname, email, password_hash) VALUES (:fullname, :email, :password)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['fullname' => $fullname, 'email' => $email, 'password' => $password_hash]);
            
            header("Location: login.php?success=registered");
            exit();

        } else if ($role === 'panel') {
            // Prepared statement for panel_members table (sets status to pending)
            $sql = "INSERT INTO panel_members (fullname, email, password_hash, status) VALUES (:fullname, :email, :password, 'pending')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['fullname' => $fullname, 'email' => $email, 'password' => $password_hash]);
            
            header("Location: login.php?success=pending_approval");
            exit();
        }
    } catch (PDOException $e) {
        // Handle duplicate emails or other DB errors
        if ($e->getCode() == 23000) {
            die("Error: This email is already registered.");
        } else {
            die("Database Error: " . $e->getMessage());
        }
    }
}
?>