<?php
session_start();
require_once '../config/db.php';

$action = $_GET['action'] ?? '';

// --- EXISTING SIGNUP LOGIC (UNCHANGED) ---
if ($action == 'signup') {
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $emp_id = $_POST['employee_id'];
    $dept = $_POST['department'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $profile_pic = 'default_avatar.png';
    if (!empty($_FILES['profile_pic']['name'])) {
        $profile_pic = time() . '_' . $_FILES['profile_pic']['name'];
        move_uploaded_file($_FILES['profile_pic']['tmp_name'], "uploads/" . $profile_pic);
    }

    $stmt = $pdo->prepare("INSERT INTO panel_members (fullname, email, employee_id, department, password_hash, profile_image, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    
    if ($stmt->execute([$fullname, $email, $emp_id, $dept, $password, $profile_pic])) {
        echo "<script>alert('Application sent! Waiting for Admin approval.'); window.location.href='login.php';</script>";
    }
}

// --- EXISTING LOGIN LOGIC (UNCHANGED) ---
if ($action == 'login') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM panel_members WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        if ($user['status'] === 'pending') {
            echo "<script>alert('Your account is still pending admin approval.'); window.location.href='login.php';</script>";
            exit();
        } elseif ($user['status'] === 'rejected') {
            echo "<script>alert('Your account application was rejected.'); window.location.href='login.php';</script>";
            exit();
        }

        $_SESSION['panel_id'] = $user['id'];
        $_SESSION['panel_name'] = $user['fullname'];
        $_SESSION['panel_dept'] = $user['department'];
        $_SESSION['panel_image'] = $user['profile_image'];

        header("Location: dashboard.php");
        exit();
    } else {
        echo "<script>alert('Invalid email or password.'); window.location.href='login.php';</script>";
    }
}

// --- FIXED CREATE TEAM LOGIC ---
if ($action == 'create_team') {
    if (!isset($_SESSION['panel_id'])) { die("Unauthorized"); }

    $team_name = $_POST['team_name'];
    $subject_code = $_POST['subject_code']; 
    $chair_id = $_SESSION['panel_id']; // Logged in user
    $member_ids = $_POST['members'] ?? []; 

    try {
        $pdo->beginTransaction();

        // 1. Insert Team without 'chair_id' column (using only existing columns)
        $stmt = $pdo->prepare("INSERT INTO panel_teams (team_name, subject_code, status) VALUES (?, ?, 'pending')");
        $stmt->execute([$team_name, $subject_code]);
        $team_id = $pdo->lastInsertId();

        // 2. Prepare Assignment Statement
        $stmtMember = $pdo->prepare("INSERT INTO team_assignments (team_id, registered_member_id) VALUES (?, ?)");

        // 3. Store the Chair (The logged-in instructor) first
        $stmtMember->execute([$team_id, $chair_id]);

        // 4. Store selected Panel Members
        if (!empty($member_ids)) {
            foreach ($member_ids as $m_id) {
                // Ensure we don't add the chair again if they were somehow selected
                if (!empty($m_id) && $m_id != $chair_id) {
                    $stmtMember->execute([$team_id, $m_id]);
                }
            }
        }

        $pdo->commit();
        echo "<script>alert('Team request sent! The Subject Code (" . $subject_code . ") will be active once the Admin approves your team.'); window.location.href='my_team.php';</script>";
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Create Team Error: " . $e->getMessage());
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); window.location.href='create_team.php';</script>";
    }
}
?>