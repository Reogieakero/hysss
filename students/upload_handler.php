<?php
session_start();
include('../config/db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_upload'])) {
    $student_id = $_SESSION['student_id'];
    $team_id = $_POST['team_id'] ?? null;
    $file = $_FILES['file_upload'];
    
    // 1. Get File Metadata
    $original_name = $file['name'];
    $tmp_name = $file['tmp_name'];
    $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    
    // 2. Generate Content Hash to check for true duplicates
    $file_hash = md5_file($tmp_name);

    // 3. Check if this student/team already uploaded this EXACT file
    $check_stmt = $pdo->prepare("SELECT id FROM submissions WHERE student_id = ? AND file_hash = ?");
    $check_stmt->execute([$student_id, $file_hash]);
    
    if ($check_stmt->rowCount() > 0) {
        // Stop the upload - it is a duplicate
        header("Location: dashboard.php?error=duplicate_file");
        exit();
    }

    // 4. Create a unique filename for the server storage
    $new_file_name = "SUB_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $file_ext;
    $upload_path = "submissions/" . $new_file_name;

    // 5. Move file and save to Database
    if (move_uploaded_file($tmp_name, $upload_path)) {
        $stmt = $pdo->prepare("INSERT INTO submissions (student_id, team_id, file_name, original_name, file_hash, status, submitted_at) VALUES (?, ?, ?, ?, ?, 'Pending', NOW())");
        $stmt->execute([$student_id, $team_id, $new_file_name, $original_name, $file_hash]);
        
        header("Location: dashboard.php?success=uploaded");
    } else {
        header("Location: dashboard.php?error=upload_failed");
    }
}