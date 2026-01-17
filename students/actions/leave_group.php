<?php
session_start();
include('../../config/db.php');

if (!isset($_SESSION['student_id'])) {
    header("Location: ../my_group.php");
    exit();
}

$current_user_id = $_SESSION['student_id'];

try {
    // We update all 'accepted' statuses to 'left_group'
    // This removes them from "My Group" but keeps them in the "Activity History"
    $stmt = $pdo->prepare("
        UPDATE group_requests 
        SET status = 'left_group' 
        WHERE status = 'accepted' 
        AND (sender_id = ? OR receiver_id = ?)
    ");
    
    $stmt->execute([$current_user_id, $current_user_id]);

    header("Location: ../my_group.php?msg=left_group");
    exit();

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}