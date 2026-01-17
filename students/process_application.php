<?php
session_start();
include('../config/db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['student_id'])) {
    $student_id = $_SESSION['student_id'];
    $title = $_POST['project_title'];
    $ay = $_POST['academic_year'];
    $semester = $_POST['semester'];
    $adviser_id = $_POST['adviser_id'];
    $category = $_POST['category'];
    $target_date = $_POST['target_date'];
    $desc = $_POST['description'];

    try {
        $pdo->beginTransaction();

        // 1. Get the group network
        $check_stmt = $pdo->prepare("
            WITH RECURSIVE group_network AS (
                SELECT ? AS student_id
                UNION
                SELECT DISTINCT CASE 
                    WHEN r.sender_id = gn.student_id THEN r.receiver_id 
                    ELSE r.sender_id 
                END
                FROM group_requests r
                JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
                WHERE r.status = 'accepted'
            )
            SELECT pa.id, pa.status
            FROM project_applications pa
            WHERE pa.student_id IN (SELECT student_id FROM group_network)
            AND pa.status != 'rejected'
            ORDER BY pa.created_at DESC LIMIT 1
        ");
        $check_stmt->execute([$student_id]);
        $last_project = $check_stmt->fetch();

        $is_blocked = false;

        if ($last_project) {
            if ($last_project['status'] === 'pending') {
                $is_blocked = true;
            } else if ($last_project['status'] === 'approved') {
                // Check if the Chairperson has approved any submission for this Application ID
                $chair_check = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM review_history rh
                    JOIN assigned_panels ap ON rh.panel_id = ap.instructor_id
                    JOIN submissions s ON rh.submission_id = s.id
                    WHERE s.application_id = ? 
                    AND ap.role = 'chair' 
                    AND rh.status_given = 'Approved'
                ");
                $chair_check->execute([$last_project['id']]);
                
                // If count is 0, it means the chair hasn't signed off yet
                if ($chair_check->fetchColumn() == 0) {
                    $is_blocked = true;
                }
            }
        }
        
        if ($is_blocked) {
            $pdo->rollBack();
            header("Location: application.php?error=already_active");
            exit();
        }

        // 2. Insert the new application
        $stmt = $pdo->prepare("
            INSERT INTO project_applications (
                student_id, adviser_id, project_title, category, 
                target_date, description, academic_year, semester, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        
        $stmt->execute([$student_id, $adviser_id, $title, $category, $target_date, $desc, $ay, $semester]);

        $pdo->commit();
        header("Location: application.php?status=success");
        exit();

    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        die("Error: " . $e->getMessage());
    }
}
?>