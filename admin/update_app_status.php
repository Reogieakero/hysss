<?php
session_start();
include('../config/db.php');

// 1. Check if the user is authorized as an admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

// 2. Validate that the required ID and status are provided via GET
if (isset($_GET['id']) && isset($_GET['status'])) {
    $application_id = $_GET['id'];
    $status = $_GET['status'];

    // 3. Only allow specific status updates for security
    $allowed_statuses = ['pending', 'approved', 'rejected'];
    
    if (in_array($status, $allowed_statuses)) {
        try {
            // 4. Update the application status in the database
            $stmt = $pdo->prepare("UPDATE project_applications SET status = ? WHERE id = ?");
            $result = $stmt->execute([$status, $application_id]);

            if ($result) {
                // Redirect back with a success message (optional)
                header("Location: student_applications.php?msg=Status updated to " . htmlspecialchars($status));
                exit();
            } else {
                die("Failed to update application status.");
            }
        } catch (PDOException $e) {
            die("Database Error: " . $e->getMessage());
        }
    } else {
        die("Invalid status value.");
    }
} else {
    // If no ID or status is provided, redirect back
    header("Location: student_applications.php");
    exit();
}
?>