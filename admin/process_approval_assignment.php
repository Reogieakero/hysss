<?php
session_start();
include('../config/db.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['admin_id'])) {
    $app_id = $_POST['application_id'];
    $chair_id = $_POST['chair_id'];
    $panel_ids = $_POST['panel_ids']; // This is an array

    // CORRECTED: Validation to ensure 1 chair + exactly 2 panels are assigned
    if (empty($chair_id) || count($panel_ids) < 2) {
        header("Location: student_applications.php?error=insufficient_panels");
        exit();
    }

    try {
        $pdo->beginTransaction();

        // 1. Update Application Status to 'approved'
        $stmt = $pdo->prepare("UPDATE project_applications SET status = 'approved' WHERE id = ?");
        $stmt->execute([$app_id]);

        // 2. Clear any old assignments for safety (Existing code preserved)
        $stmt = $pdo->prepare("DELETE FROM assigned_panels WHERE application_id = ?");
        $stmt->execute([$app_id]);

        // 3. Insert Chair Assignment (Role: chair)
        $stmt = $pdo->prepare("INSERT INTO assigned_panels (application_id, instructor_id, role) VALUES (?, ?, 'chair')");
        $stmt->execute([$app_id, $chair_id]);

        // 4. Insert Panel Member Assignments (Role: panel)
        // This loop now processes exactly how many the admin selected (Now forced to 2+)
        $stmt = $pdo->prepare("INSERT INTO assigned_panels (application_id, instructor_id, role) VALUES (?, ?, 'panel')");
        foreach ($panel_ids as $p_id) {
            $stmt->execute([$app_id, $p_id]);
        }

        $pdo->commit();
        header("Location: student_applications.php?status=approved");
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Fatal Database Error: " . $e->getMessage());
    }
} else {
    header("Location: student_applications.php");
}
?>