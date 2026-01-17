<?php
session_start();
include('../../config/db.php');

if (!isset($_SESSION['student_id']) || !isset($_GET['id'])) {
    header("Location: ../my_group.php");
    exit();
}

$current_user_id = $_SESSION['student_id'];
$target_student_id = $_GET['id'];

try {
    // Instead of DELETE, we UPDATE to a status that isn't 'accepted'
    // This breaks the group link but keeps the record for the history logs
    $stmt = $pdo->prepare("
        UPDATE group_requests 
        SET status = 'removed' 
        WHERE status = 'accepted' 
        AND (
            (sender_id = ? AND receiver_id = ?) OR 
            (sender_id = ? AND receiver_id = ?)
        )
    ");
    
    $stmt->execute([
        $current_user_id, $target_student_id, 
        $target_student_id, $current_user_id
    ]);

    header("Location: ../my_group.php?msg=member_removed");
    exit();

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}