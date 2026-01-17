<?php
session_start();
require_once '../config/db.php';

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];

    $stmt = $pdo->prepare("UPDATE panel_teams SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $id])) {
        header("Location: manage_teams.php?msg=StatusUpdated");
    }
}