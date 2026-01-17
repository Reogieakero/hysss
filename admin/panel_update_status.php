<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = intval($_GET['id']);
    $status = $_GET['status'];

    if (in_array($status, ['approved', 'rejected'])) {
        $stmt = $pdo->prepare("UPDATE panel_members SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
    }
}
header("Location: panel_manage.php");
exit();