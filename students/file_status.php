<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

try {
    // 1. FETCH GROUP NETWORK AND SUBMISSIONS + TEAM INFO
    $stmt = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            SELECT ? AS student_id
            UNION
            SELECT CASE WHEN r.sender_id = gn.student_id THEN r.receiver_id ELSE r.sender_id END
            FROM group_requests r
            JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
            WHERE r.status = 'accepted'
        )
        SELECT 
            sub.*, 
            s.fullname as uploader_name,
            s.profile_image as uploader_img,
            pa.adviser_id,
            pt.team_name
        FROM submissions sub
        JOIN students s ON sub.student_id = s.id
        JOIN project_applications pa ON s.id = pa.student_id
        LEFT JOIN panel_teams pt ON sub.team_id = pt.id
        WHERE sub.student_id IN (SELECT student_id FROM group_network)
        ORDER BY sub.submitted_at DESC
    ");
    $stmt->execute([$student_id]);
    $tracking_files = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

/**
 * Helper to fetch specific instructor's latest status and profile details
 */
function getInstructorDetails($pdo, $submission_id, $panel_id) {
    $stmt = $pdo->prepare("
        SELECT rh.status_given, pm.fullname, pm.profile_image 
        FROM panel_members pm
        LEFT JOIN review_history rh ON rh.panel_id = pm.id AND rh.submission_id = ?
        WHERE pm.id = ?
        ORDER BY rh.created_at DESC LIMIT 1
    ");
    $stmt->execute([$submission_id, $panel_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If no history found, still return the member info but with 'Pending' status
    if (!$data || !$data['fullname']) {
        $info_stmt = $pdo->prepare("SELECT fullname, profile_image FROM panel_members WHERE id = ?");
        $info_stmt->execute([$panel_id]);
        $member = $info_stmt->fetch(PDO::FETCH_ASSOC);
        return [
            'status_given' => 'Pending',
            'fullname' => $member['fullname'] ?? 'Unassigned',
            'profile_image' => $member['profile_image'] ?? 'default_avatar.png'
        ];
    }
    return $data;
}

/**
 * Helper to render Avatar
 */
function renderAvatar($path, $type = 'student') {
    $folder = ($type === 'student') ? '../students/uploads/' : '../panel_member/uploads/';
    if ($path && $path !== 'default_avatar.png' && file_exists($folder . $path)) {
        return '<img src="'.$folder.$path.'" class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm">';
    }
    return '<div class="w-10 h-10 rounded-full bg-slate-200 flex items-center justify-center border-2 border-white shadow-sm">
                <i data-lucide="user" class="w-5 h-5 text-slate-400"></i>
            </div>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Live Tracking | DocTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F8FAFC; }
        .progress-bar-bg { background: #E2E8F0; height: 12px; border-radius: 20px; overflow: hidden; }
        .progress-bar-fill { height: 100%; background: linear-gradient(90deg, #6366f1, #10b981); transition: width 1.5s ease; }
    </style>
</head>
<body class="flex min-h-screen">

    <?php include('sidebar.php'); ?>

    <main class="flex-1 ml-64 p-10">
        <header class="mb-12">
            <div class="flex items-center gap-2 mb-2">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Panel Assignment Tracking</span>
            </div>
            <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight">Real-Time Progress</h1>
        </header>

        <div class="space-y-12">
            <?php foreach ($tracking_files as $file): 
                // Fetch ALL panel members assigned to this team
                $team_stmt = $pdo->prepare("
                    SELECT pm.id 
                    FROM team_assignments ta 
                    JOIN panel_members pm ON ta.registered_member_id = pm.id 
                    WHERE ta.team_id = ? ORDER BY ta.id ASC
                ");
                $team_stmt->execute([$file['team_id']]);
                $team_member_ids = $team_stmt->fetchAll(PDO::FETCH_COLUMN);

                // Categorize Members
                $chair_id = $team_member_ids[0] ?? null; // Usually the first assignment
                $adviser_id = $file['adviser_id'];
                
                $adviser_info = getInstructorDetails($pdo, $file['id'], $adviser_id);
                $chair_info = $chair_id ? getInstructorDetails($pdo, $file['id'], $chair_id) : null;
                
                $panelists = [];
                foreach($team_member_ids as $id) {
                    if($id != $adviser_id && $id != $chair_id) {
                        $panelists[] = getInstructorDetails($pdo, $file['id'], $id);
                    }
                }

                // --- LINEAR PROGRESS LOGIC ---
                $step = 20; // Stage 1: File Uploaded
                
                // stage 2: Check if Adviser has Approved
                if ($adviser_info['status_given'] === 'Approved') {
                    $step = 40;
                    
                    // Stage 3: Check if ALL Panelists have Approved
                    $all_panels_ok = (count($panelists) > 0);
                    foreach($panelists as $p) { 
                        if($p['status_given'] !== 'Approved') {
                            $all_panels_ok = false;
                            break;
                        }
                    }
                    
                    if($all_panels_ok) {
                        $step = 60;

                        // Stage 4: Check if Chairperson has Approved
                        if (($chair_info['status_given'] ?? '') === 'Approved') {
                            $step = 80;

                            // Stage 5: Final Verification (Is everyone on the team list approved?)
                            $everyone_ok = true;
                            foreach($team_member_ids as $id) {
                                $check = getInstructorDetails($pdo, $file['id'], $id);
                                if($check['status_given'] !== 'Approved') {
                                    $everyone_ok = false;
                                    break;
                                }
                            }
                            
                            if($everyone_ok) {
                                $step = 100;
                            }
                        }
                    }
                }
            ?>

            <div class="bg-white rounded-[2.5rem] p-10 shadow-xl border border-slate-100">
                <div class="flex justify-between items-start mb-10">
                    <div class="flex items-center gap-5">
                        <div class="w-14 h-14 bg-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-lg">
                            <i data-lucide="file-check" class="w-8 h-8"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-black text-slate-800 tracking-tight"><?= htmlspecialchars($file['original_name']) ?></h2>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1">Group Team: <?= htmlspecialchars($file['team_name'] ?: 'Pending Assignment') ?></p>
                        </div>
                    </div>
                    <div class="px-5 py-2 <?= $step == 100 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> rounded-full text-[10px] font-black uppercase tracking-widest border border-current opacity-70">
                        <?= $step == 100 ? 'Fully Approved' : 'In Review' ?>
                    </div>
                </div>

                <div class="px-2">
                    <div class="flex justify-between items-end mb-3">
                        <span class="text-[10px] font-black text-indigo-600 uppercase tracking-widest">Document Maturity</span>
                        <span class="text-2xl font-black text-slate-900"><?= $step ?>%</span>
                    </div>
                    <div class="progress-bar-bg mb-12">
                        <div class="progress-bar-fill" style="width: <?= $step ?>%"></div>
                    </div>

                    <div class="grid grid-cols-5 gap-6">
                        <div class="flex flex-col items-center text-center">
                            <div class="mb-3"><?= renderAvatar($file['uploader_img'], 'student') ?></div>
                            <span class="text-[9px] font-black uppercase text-slate-800">Uploaded</span>
                            <span class="text-[8px] font-bold text-indigo-500 truncate w-24"><?= explode(' ', $file['uploader_name'])[0] ?></span>
                        </div>

                        <div class="flex flex-col items-center text-center">
                            <div class="relative mb-3">
                                <?= renderAvatar($adviser_info['profile_image'], 'panel') ?>
                                <div class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full <?= $adviser_info['status_given'] === 'Approved' ? 'bg-emerald-500' : 'bg-amber-400' ?> border-2 border-white flex items-center justify-center">
                                    <i data-lucide="<?= $adviser_info['status_given'] === 'Approved' ? 'check' : 'clock' ?>" class="w-3 h-3 text-white"></i>
                                </div>
                            </div>
                            <span class="text-[9px] font-black uppercase <?= $adviser_info['status_given'] === 'Approved' ? 'text-slate-800' : 'text-slate-300' ?>">Adviser</span>
                            <span class="text-[8px] font-bold text-indigo-500 truncate w-24" title="<?= $adviser_info['fullname'] ?>"><?= $adviser_info['fullname'] ?></span>
                        </div>

                        <div class="flex flex-col items-center text-center">
                            <div class="flex -space-x-3 mb-3">
                                <?php foreach($panelists as $p): ?>
                                    <div class="relative" title="<?= $p['fullname'] ?>: <?= $p['status_given'] ?>">
                                        <?= renderAvatar($p['profile_image'], 'panel') ?>
                                        <div class="absolute bottom-0 right-0 w-3 h-3 rounded-full <?= $p['status_given'] === 'Approved' ? 'bg-emerald-500' : 'bg-slate-300' ?> border border-white"></div>
                                    </div>
                                <?php endforeach; ?>
                                <?php if(empty($panelists)): ?>
                                    <div class="w-10 h-10 rounded-full bg-slate-50 border-2 border-dashed border-slate-200 flex items-center justify-center">
                                        <i data-lucide="users" class="w-4 h-4 text-slate-300"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <span class="text-[9px] font-black uppercase <?= ($step >= 60) ? 'text-slate-800' : 'text-slate-300' ?>">Panelists</span>
                            <span class="text-[8px] font-bold text-slate-400"><?= count($panelists) ?> Assigned</span>
                        </div>

                        <div class="flex flex-col items-center text-center">
                            <div class="relative mb-3">
                                <?= renderAvatar($chair_info['profile_image'] ?? 'default_avatar.png', 'panel') ?>
                                <div class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full <?= ($chair_info['status_given'] ?? '') === 'Approved' ? 'bg-emerald-500' : 'bg-slate-200' ?> border-2 border-white flex items-center justify-center">
                                    <i data-lucide="<?= ($chair_info['status_given'] ?? '') === 'Approved' ? 'check' : 'award' ?>" class="w-3 h-3 text-white"></i>
                                </div>
                            </div>
                            <span class="text-[9px] font-black uppercase <?= ($step >= 80) ? 'text-slate-800' : 'text-slate-300' ?>">Chairperson</span>
                            <span class="text-[8px] font-bold text-indigo-500 truncate w-24" title="<?= $chair_info['fullname'] ?? '' ?>"><?= $chair_info['fullname'] ?? 'TBA' ?></span>
                        </div>

                        <div class="flex flex-col items-center text-center">
                            <div class="w-10 h-10 rounded-full <?= $step == 100 ? 'bg-emerald-500 text-white animate-bounce' : 'bg-slate-100 text-slate-300' ?> flex items-center justify-center mb-3 shadow-md">
                                <i data-lucide="shield-check" class="w-5 h-5"></i>
                            </div>
                            <span class="text-[9px] font-black uppercase <?= $step == 100 ? 'text-slate-800' : 'text-slate-300' ?>">Complete</span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>