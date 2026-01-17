<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['team_id'])) {
    $team_id = $_POST['team_id'];
    $panel_id = $_SESSION['panel_id'];

    // Security: Ensure only the Chair can toggle
    $stmt = $pdo->prepare("SELECT registered_member_id FROM team_assignments WHERE team_id = ? ORDER BY id ASC LIMIT 1");
    $stmt->execute([$team_id]);
    $chair = $stmt->fetch();

    if ($chair && $chair['registered_member_id'] == $panel_id) {
        $pdo->prepare("UPDATE panel_teams SET is_locked = NOT is_locked WHERE id = ?")->execute([$team_id]);
    }
}
header("Location: " . $_SERVER['HTTP_REFERER']);
exit();