<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $team_id = $_GET['id'];

    try {
        // Prepare deletion statement
        // Note: Due to ON DELETE CASCADE in your SQL, this will also remove team_assignments
        $stmt = $pdo->prepare("DELETE FROM panel_teams WHERE id = ? AND status IN ('active', 'rejected')");
        $stmt->execute([$team_id]);

        header("Location: team_history.php?msg=Log removed successfully");
        exit();
    } catch (PDOException $e) {
        die("Error deleting record: " . $e->getMessage());
    }
} else {
    header("Location: team_history.php");
    exit();
}