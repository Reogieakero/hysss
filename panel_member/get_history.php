<?php
require_once '../config/db.php';

$app_id = $_GET['app_id'] ?? 0;

// Query to get the submission and review history for a specific application
$sql = "SELECT 
            s.original_name, 
            DATE_FORMAT(rh.created_at, '%b %d, %Y %h:%i %p') as submitted_at, 
            rh.remarks, 
            rh.status_given as status,
            pm.fullname as panel_name
        FROM project_applications pa
        JOIN students std ON pa.student_id = std.id
        JOIN submissions s ON std.id = s.student_id
        JOIN review_history rh ON s.id = rh.submission_id
        JOIN panel_members pm ON rh.panel_id = pm.id
        WHERE pa.id = ?
        ORDER BY rh.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$app_id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($history);