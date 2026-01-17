<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['student_id'])) { exit; }
$student_id = $_SESSION['student_id'];

header('Content-Type: application/json');

try {
    $stmt = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            SELECT ? AS member_id
            UNION
            SELECT CASE WHEN r.sender_id = gn.member_id THEN r.receiver_id ELSE r.sender_id END
            FROM group_requests r
            JOIN group_network gn ON (r.sender_id = gn.member_id OR r.receiver_id = gn.member_id)
            WHERE r.status = 'accepted'
        )
        SELECT 
            sub.id,
            ((SELECT COUNT(*) FROM team_assignments WHERE team_id = sub.team_id) - 1) as required_approvals,
            (SELECT COUNT(DISTINCT panel_id) FROM review_history 
             WHERE submission_id = sub.id AND status_given = 'Approved') as current_approvals,
            (SELECT COUNT(*) FROM review_history 
             WHERE submission_id = sub.id AND status_given = 'Revised') as revision_requests
        FROM submissions sub
        WHERE sub.student_id IN (SELECT member_id FROM group_network)
    ");
    $stmt->execute([$student_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) { echo json_encode([]); }