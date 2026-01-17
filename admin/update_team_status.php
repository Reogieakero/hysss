<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) { 
    header("Location: login.php");
    exit(); 
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $team_id = intval($_GET['id']);
    $status = $_GET['status'];

    if (in_array($status, ['active', 'rejected'])) {
        try {
            $stmt = $pdo->prepare("UPDATE panel_teams SET status = ? WHERE id = ?");
            if ($stmt->execute([$status, $team_id])) {
                // Redirect with a status flag instead of using alert()
                header("Location: panel_team_manage.php?status=updated&type=" . $status);
                exit();
            }
        } catch (PDOException $e) {
            error_log("Status Update Error: " . $e->getMessage());
        }
    }
}

header("Location: panel_team_manage.php");
exit();