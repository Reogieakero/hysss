<?php
session_start();
require_once '../config/db.php'; 

if (!isset($_SESSION['student_id'])) { 
    header("Location: login.php"); 
    exit(); 
}
$student_id = $_SESSION['student_id'];

// --- FILTER LOGIC ---
$selected_year = $_GET['year'] ?? '';
$selected_sem  = $_GET['semester'] ?? '';

$me_stmt = $pdo->prepare("SELECT fullname FROM students WHERE id = ?");
$me_stmt->execute([$student_id]);
$my_name = $me_stmt->fetchColumn();

/**
 * SQL: Fetch current/latest research project
 */
$query = "
    WITH RECURSIVE group_network AS (
        SELECT :sid AS student_id
        UNION
        SELECT DISTINCT CASE 
            WHEN r.sender_id = gn.student_id THEN r.receiver_id 
            ELSE r.sender_id 
        END
        FROM group_requests r
        JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
        WHERE r.status = 'accepted'
    )
    SELECT 
        pa.id as application_id,
        pa.project_title,
        pa.category,
        pa.adviser_id,
        pa.student_id as leader_id,
        pa.created_at as app_created_at,
        pa.academic_year,
        pa.semester,
        pa.status as pa_status,
        s_lead.fullname as leader_name,
        pm_adv.fullname as adviser_name,
        (SELECT COUNT(*) FROM assigned_panels WHERE application_id = pa.id) as required_panels_count
    FROM project_applications pa
    JOIN students s_lead ON pa.student_id = s_lead.id
    JOIN panel_members pm_adv ON pa.adviser_id = pm_adv.id
    WHERE pa.student_id IN (SELECT student_id FROM group_network)
    AND pa.status = 'approved'";

if ($selected_year) { $query .= " AND pa.academic_year = :year"; }
if ($selected_sem)  { $query .= " AND pa.semester = :sem"; }

$query .= " ORDER BY pa.created_at DESC LIMIT 1";

try {
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':sid', $student_id);
    if ($selected_year) $stmt->bindValue(':year', $selected_year);
    if ($selected_sem)  $stmt->bindValue(':sem', $selected_sem);
    
    $stmt->execute();
    $research = $stmt->fetch();
} catch (PDOException $e) {
    $research = false;
}

// --- FETCH ASSIGNED PANELS ---
$assigned_panel_members = [];
if ($research) {
    $ap_stmt = $pdo->prepare("
        SELECT pm.id as panel_id, pm.fullname, pm.department, ap.role 
        FROM assigned_panels ap
        JOIN panel_members pm ON ap.instructor_id = pm.id
        WHERE ap.application_id = ?
        ORDER BY CASE WHEN ap.role = 'chair' THEN 1 ELSE 2 END ASC
    ");
    $ap_stmt->execute([$research['application_id']]);
    $assigned_panel_members = $ap_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --- LOG QUERY (FIXED: ONLY DISPLAYS FINAL IF EVERY PANEL MEMBER'S LATEST REVIEW IS 'APPROVED') ---
$log_query = "
    (SELECT 'submission' as type, s.submitted_at as event_date, st.fullname as actor, 
            s.original_name as detail, 'Student' as status_context, s.submission_type, s.file_name, s.link_url, NULL as remarks
     FROM submissions s 
     JOIN students st ON s.student_id = st.id 
     WHERE s.application_id = :app_id
     AND s.submitted_at >= :start_date)
    UNION ALL
    (SELECT 'review' as type, rh.created_at as event_date, pm.fullname as actor, 
            rh.status_given as detail, 
            CONCAT(COALESCE(ap.role, 'Panelist'), CASE WHEN pm.id = :adv_id THEN ' (Adviser)' ELSE '' END) as status_context, 
            NULL, NULL, NULL, rh.remarks
     FROM review_history rh 
     JOIN submissions s ON rh.submission_id = s.id 
     JOIN panel_members pm ON rh.panel_id = pm.id
     LEFT JOIN assigned_panels ap ON (ap.instructor_id = pm.id AND ap.application_id = :app_id2)
     WHERE s.application_id = :app_id3
     AND s.submitted_at >= :start_date2)
    UNION ALL
    (SELECT 'final' as type, DATE_ADD(MAX(rh.created_at), INTERVAL 1 SECOND) as event_date, 'Institutional Panel' as actor, 
            'Final Consensus' as detail, 'Project Completed' as status_context, 
            NULL, NULL, NULL, 'All assigned committee members have recorded their approval. This project is now officially finalized.' as remarks
     FROM review_history rh 
     JOIN submissions s ON rh.submission_id = s.id 
     WHERE s.application_id = :app_id4
     AND (
         SELECT COUNT(*) FROM assigned_panels ap_check
         WHERE ap_check.application_id = :app_id5
         AND (
             SELECT rh_inner.status_given 
             FROM review_history rh_inner 
             JOIN submissions s_inner ON rh_inner.submission_id = s_inner.id
             WHERE s_inner.application_id = ap_check.application_id
             AND rh_inner.panel_id = ap_check.instructor_id
             ORDER BY rh_inner.created_at DESC LIMIT 1
         ) = 'Approved'
     ) = (SELECT COUNT(*) FROM assigned_panels WHERE application_id = :app_id6)
     GROUP BY s.application_id)
    ORDER BY event_date DESC";

// --- PROJECT ARCHIVE ---
$history_projects = [];
try {
    $history_query = "
        SELECT 
            pa.id, pa.project_title, pa.academic_year, pa.semester, pa.created_at as project_start, pa.adviser_id,
            (SELECT COUNT(*) FROM assigned_panels WHERE application_id = pa.id) as req_count
        FROM project_applications pa
        WHERE pa.status = 'approved' 
        AND pa.student_id IN (
             WITH RECURSIVE gn2 AS (
                SELECT :sid AS sid UNION 
                SELECT CASE WHEN r.sender_id = gn2.sid THEN r.receiver_id ELSE r.sender_id END
                FROM group_requests r JOIN gn2 ON (r.sender_id = gn2.sid OR r.receiver_id = gn2.sid)
                WHERE r.status = 'accepted'
            ) SELECT sid FROM gn2
        )
        ORDER BY pa.created_at DESC";

    $h_stmt = $pdo->prepare($history_query);
    $h_stmt->bindValue(':sid', $student_id);
    $h_stmt->execute();
    $projects = $h_stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($projects as $proj) {
        $l_stmt = $pdo->prepare($log_query);
        $l_stmt->execute([
            ':app_id'      => $proj['id'],
            ':app_id2'     => $proj['id'],
            ':app_id3'     => $proj['id'],
            ':app_id4'     => $proj['id'],
            ':app_id5'     => $proj['id'],
            ':app_id6'     => $proj['id'],
            ':start_date'  => $proj['project_start'],
            ':start_date2' => $proj['project_start'],
            ':adv_id'      => $proj['adviser_id']
        ]);
        $proj['logs'] = $l_stmt->fetchAll(PDO::FETCH_ASSOC);
        $proj['latest_sub'] = null;
        foreach($proj['logs'] as $l) { if($l['type'] == 'submission') { $proj['latest_sub'] = $l; break; } }
        $history_projects[] = $proj;
    }
} catch (Exception $e) { $history_projects = []; }

$timeline_events = []; $can_submit = true; $lock_reason = ""; $current_global_status = "";

if ($research) {
    $app_id = $research['application_id'];
    $app_date = $research['app_created_at'];

    $t_stmt = $pdo->prepare("SELECT team_id FROM team_assignments WHERE registered_member_id = ? ORDER BY id DESC LIMIT 1");
    $t_stmt->execute([$student_id]);
    $current_team = $t_stmt->fetchColumn();

    $stmt_status = $pdo->prepare("SELECT id, status FROM submissions WHERE application_id = ? ORDER BY submitted_at DESC LIMIT 1");
    $stmt_status->execute([$app_id]);
    $last_submission = $stmt_status->fetch(PDO::FETCH_ASSOC);
    $current_global_status = $last_submission['status'] ?? '';
    
    $stmt_latest_reviews = $pdo->prepare("
        SELECT ap.instructor_id, ap.role,
                (SELECT rh.status_given 
                 FROM review_history rh 
                 JOIN submissions s ON rh.submission_id = s.id 
                 WHERE s.application_id = ap.application_id 
                 AND rh.panel_id = ap.instructor_id 
                 ORDER BY rh.created_at DESC LIMIT 1) as latest_status
        FROM assigned_panels ap
        WHERE ap.application_id = ?
    ");
    $stmt_latest_reviews->execute([$app_id]);
    $panel_decisions = $stmt_latest_reviews->fetchAll(PDO::FETCH_ASSOC);

    $total_members = count($panel_decisions);
    $approved_count = 0;
    $chair_decision = null;

    foreach ($panel_decisions as $decision) {
        if ($decision['latest_status'] === 'Approved') {
            $approved_count++;
        }
        if ($decision['role'] === 'chair') {
            $chair_decision = $decision['latest_status'];
        }
    }

    // --- LOCKING LOGIC ---
    if ($total_members > 0 && $approved_count >= $total_members) {
        $can_submit = false;
        $lock_reason = "Final approval reached. No further submissions required.";
    } elseif (!$last_submission) {
        $can_submit = true;
    } elseif ($current_global_status === 'Pending' || $current_global_status === 'In Review') {
        $can_submit = false;
        $lock_reason = "File is currently under review.";
    } elseif (!$chair_decision) {
        $can_submit = false;
        $lock_reason = "Waiting for the Committee Chairperson to finalize the review decision.";
    } else {
        $can_submit = true;
    }

    // --- FORM HANDLING ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_action']) && $can_submit) {
        if (!empty($_POST['google_link'])) {
            $stmt = $pdo->prepare("INSERT INTO submissions (student_id, team_id, application_id, submission_type, link_url, original_name, submitted_at, status) VALUES (?, ?, ?, 'link', ?, 'Google Docs Link', NOW(), 'Pending')");
            $stmt->execute([$student_id, (int)$current_team, $app_id, $_POST['google_link']]);
            header("Location: assigned_panel.php?success=1"); exit();
        } elseif (isset($_FILES['project_file']) && $_FILES['project_file']['error'] === 0) {
            $file_ext = pathinfo($_FILES["project_file"]["name"], PATHINFO_EXTENSION);
            $file_name = time() . "_" . bin2hex(random_bytes(8)) . "." . $file_ext;
            if (move_uploaded_file($_FILES["project_file"]["tmp_name"], "submissions/" . $file_name)) {
                $stmt = $pdo->prepare("INSERT INTO submissions (student_id, team_id, application_id, submission_type, file_name, original_name, file_type, submitted_at, status) VALUES (?, ?, ?, 'file', ?, ?, 'pdf', NOW(), 'Pending')");
                $stmt->execute([$student_id, (int)$current_team, $app_id, $file_name, $_FILES["project_file"]["name"]]);
                header("Location: assigned_panel.php?success=1"); exit();
            }
        }
    }

    $l_stmt = $pdo->prepare($log_query);
    $l_stmt->execute([
        ':app_id'      => $app_id,
        ':app_id2'     => $app_id,
        ':app_id3'     => $app_id,
        ':app_id4'     => $app_id,
        ':app_id5'     => $app_id,
        ':app_id6'     => $app_id,
        ':start_date'  => $app_date,
        ':start_date2' => $app_date,
        ':adv_id'      => $research['adviser_id']
    ]);
    $timeline_events = $l_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Project Progress | DocTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #fcfcfd; }
        .glass-card { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border: 1px solid rgba(226, 232, 240, 0.8); }
        .timeline-line { position: absolute; left: 19px; top: 0; bottom: 0; width: 2px; background: #e2e8f0; }
        .timeline-dot { position: relative; z-index: 10; width: 40px; height: 40px; border-radius: 999px; background: white; border: 2px solid #e2e8f0; display: flex; align-items: center; justify-content: center; }
        .track-drawer { transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); max-height: 0; overflow: hidden; opacity: 0; }
        .track-drawer.open { max-height: 2000px; opacity: 1; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px dashed #e2e8f0; }
    </style>
</head>
<body class="flex min-h-screen text-slate-900">
    <?php include 'sidebar.php'; ?>
    <main class="flex-1 ml-72 p-10">
        <header class="mb-10 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Activity Log</h1>
                <p class="text-slate-500 font-medium mt-1">Real-time project transaction history</p>
            </div>
            <button onclick="toggleHistoryModal(true)" class="flex items-center gap-2 bg-white px-5 py-2.5 rounded-2xl border border-slate-200 shadow-sm text-[11px] font-bold text-slate-600 hover:bg-slate-50 transition-all">
                <i data-lucide="archive" class="w-4 h-4 text-indigo-500"></i>Projects
            </button>
        </header>

        <?php if (!$research): ?>
            <div class="text-center py-20 bg-white rounded-[2.5rem] border border-dashed border-slate-200">
                <p class="text-slate-400 font-bold">No approved project found.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-12 gap-8">
                <div class="col-span-4 space-y-6">
                    <div class="bg-slate-900 rounded-[2.5rem] p-8 text-white shadow-xl">
                        <div class="flex justify-between items-start">
                            <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">Project ID: #<?= $research['application_id'] ?></span>
                            <span class="text-[9px] bg-indigo-500/20 text-indigo-300 px-2 py-1 rounded font-bold uppercase"><?= htmlspecialchars($research['category']) ?></span>
                        </div>
                        <h2 class="text-xl font-black mt-4 leading-tight"><?= htmlspecialchars($research['project_title']) ?></h2>
                        <div class="mt-6 pt-6 border-t border-white/10">
                            <p class="text-[10px] text-slate-400 font-bold uppercase">Primary Adviser</p>
                            <p class="text-sm font-bold text-emerald-400 mt-1"><?= htmlspecialchars($research['adviser_name']) ?></p>
                        </div>
                    </div>

                    <div class="glass-card rounded-[2.5rem] p-8">
                        <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest mb-6">Research Committee</h3>
                        <div class="space-y-4">
                            <?php foreach ($assigned_panel_members as $panel): ?>
                                <?php 
                                    $v_stmt = $pdo->prepare("
                                        SELECT rh.status_given 
                                        FROM review_history rh
                                        JOIN submissions s ON rh.submission_id = s.id
                                        WHERE s.application_id = ? 
                                        AND rh.panel_id = ? 
                                        ORDER BY rh.created_at DESC LIMIT 1
                                    ");
                                    $v_stmt->execute([$research['application_id'], $panel['panel_id']]);
                                    $latest_panel_status = $v_stmt->fetchColumn();
                                    $has_approved = ($latest_panel_status == 'Approved');
                                ?>
                                <div class="flex items-center gap-4 p-3 <?= $has_approved ? 'bg-emerald-50/30 border-emerald-100' : 'bg-slate-50/50 border-slate-100' ?> rounded-2xl border transition-all">
                                    <div class="w-10 h-10 rounded-xl bg-white flex items-center justify-center shadow-sm border border-slate-200">
                                        <i data-lucide="user" class="w-5 h-5 <?= $has_approved ? 'text-emerald-500' : 'text-slate-300' ?>"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex justify-between items-center">
                                            <p class="text-[11px] font-bold text-slate-800 truncate"><?= htmlspecialchars($panel['fullname']) ?></p>
                                            <span class="text-[8px] font-black uppercase px-2 py-0.5 rounded <?= $panel['role'] == 'chair' ? 'bg-amber-100 text-amber-700' : 'bg-slate-200 text-slate-600' ?>">
                                                <?= htmlspecialchars($panel['role']) ?>
                                            </span>
                                        </div>
                                        <div class="flex justify-between items-center mt-0.5">
                                            <p class="text-[9px] text-slate-500 font-medium"><?= htmlspecialchars($panel['department']) ?></p>
                                            <?php if($latest_panel_status): ?>
                                                <span class="text-[8px] font-black uppercase flex items-center gap-1 <?= $has_approved ? 'text-emerald-600' : 'text-rose-600' ?>">
                                                    <i data-lucide="<?= $has_approved ? 'check-circle-2' : 'alert-circle' ?>" class="w-2.5 h-2.5"></i> <?= $latest_panel_status ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="glass-card rounded-[2.5rem] p-8">
                        <h3 class="text-sm font-black text-slate-800 uppercase tracking-widest mb-6">Submit File or Link</h3>
                        <?php if ($can_submit): ?>
                            <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
                                <input type="file" name="project_file" class="w-full text-[10px] font-bold text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" accept=".pdf">
                                <input type="url" name="google_link" placeholder="Google Docs Link" class="w-full bg-slate-50 border border-slate-100 rounded-2xl px-4 py-3 text-xs outline-none focus:ring-2 focus:ring-indigo-500/20">
                                <button type="submit" name="submit_action" class="w-full bg-indigo-600 text-white py-4 rounded-2xl text-xs font-black uppercase tracking-widest hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-100">Upload Now</button>
                            </form>
                        <?php else: ?>
                            <div class="bg-amber-50 border border-amber-100 rounded-3xl p-6 text-center">
                                <i data-lucide="lock" class="w-5 h-5 text-amber-500 mx-auto mb-2"></i>
                                <p class="text-[10px] font-bold text-amber-700 uppercase leading-relaxed"><?= $lock_reason ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-span-8">
                    <div class="glass-card rounded-[2.5rem] p-10 min-h-[600px] relative">
                        <h3 class="text-lg font-black text-slate-900 uppercase tracking-tighter italic mb-10">Current Project History</h3>
                        <div class="relative">
                            <div class="timeline-line"></div>
                            <div class="space-y-12">
                                <?php if (empty($timeline_events)): ?>
                                    <p class="text-center text-slate-400 text-xs py-10">No activities recorded yet.</p>
                                <?php else: ?>
                                    <?php foreach ($timeline_events as $event): ?>
                                        <div class="relative flex gap-6">
                                            <?php 
                                                $isFinal = ($event['type'] == 'final');
                                                $dotClass = $isFinal ? 'border-amber-400 bg-amber-50' : ($event['type'] == 'submission' ? 'border-indigo-200' : 'border-emerald-200');
                                                $icon = $isFinal ? 'award' : ($event['detail'] == 'In Review' ? 'eye' : ($event['type'] == 'submission' ? 'file-up' : 'check-circle'));
                                                $iconColor = $isFinal ? 'text-amber-600' : ($event['type'] == 'submission' ? 'text-indigo-500' : ($event['detail'] == 'In Review' ? 'text-blue-500' : 'text-emerald-500'));
                                            ?>
                                            <div class="timeline-dot <?= $dotClass ?>">
                                                <i data-lucide="<?= $icon ?>" class="w-4 h-4 <?= $iconColor ?>"></i>
                                            </div>
                                            <div class="flex-1 bg-white border <?= $isFinal ? 'border-amber-200 ring-2 ring-amber-50' : 'border-slate-100' ?> rounded-3xl p-5 shadow-sm hover:shadow-md transition-all">
                                                <div class="flex justify-between items-start">
                                                    <div>
                                                        <span class="text-[9px] font-black uppercase tracking-widest <?= $isFinal ? 'text-amber-600' : ($event['type'] == 'submission' ? 'text-indigo-500' : 'text-emerald-500') ?>">
                                                            <?= htmlspecialchars($event['status_context']) ?>
                                                        </span>
                                                        <h4 class="text-sm font-bold text-slate-800"><?= htmlspecialchars($event['actor']) ?></h4>
                                                    </div>
                                                    <span class="text-[10px] font-bold text-slate-400 bg-slate-50 px-2 py-1 rounded-lg">
                                                        <?= date('M d, h:i A', strtotime($event['event_date'])) ?>
                                                    </span>
                                                </div>
                                                <div class="mt-3">
                                                    <span class="px-3 py-1 rounded-xl text-[10px] font-black uppercase border 
                                                        <?= $isFinal ? 'bg-amber-600 text-white border-amber-600' : 
                                                            ($event['detail'] == 'Approved' ? 'bg-emerald-50 text-emerald-600 border-emerald-100' : 
                                                            ($event['detail'] == 'In Review' ? 'bg-blue-50 text-blue-600 border-blue-100' : 
                                                            ($event['detail'] == 'Revised' ? 'bg-rose-50 text-rose-600 border-rose-100' : 'bg-slate-50 text-slate-600 border-slate-100'))) ?>">
                                                        <?= htmlspecialchars($event['detail']) ?>
                                                    </span>
                                                </div>
                                                <?php if($event['remarks']): ?>
                                                    <p class="mt-4 p-4 bg-slate-50 rounded-2xl text-[11px] font-medium text-slate-500 italic border border-slate-100">"<?= htmlspecialchars($event['remarks']) ?>"</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <div id="historyModal" class="hidden fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm items-center justify-center p-6">
        <div class="bg-white w-full max-w-4xl rounded-[3rem] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-8 border-b border-slate-100 flex justify-between items-center bg-white">
                <div>
                    <h2 class="text-xl font-black text-slate-900 uppercase">Project Archive</h2>
                    <p class="text-[10px] text-slate-400 font-bold uppercase">Transaction history by academic year</p>
                </div>
                <button onclick="toggleHistoryModal(false)" class="p-2 hover:bg-slate-100 rounded-full"><i data-lucide="x"></i></button>
            </div>
            
            <div class="p-8 overflow-y-auto space-y-6 bg-slate-50/30">
                <?php foreach ($history_projects as $hp): ?>
                    <div class="bg-white rounded-[2.5rem] border border-slate-200 p-8 shadow-sm">
                        <div class="flex flex-col md:flex-row justify-between md:items-center gap-6">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="text-[9px] bg-indigo-600 text-white px-2 py-0.5 rounded font-black uppercase"><?= $hp['academic_year'] ?></span>
                                    <span class="text-[9px] bg-slate-100 text-slate-600 px-2 py-0.5 rounded font-black uppercase">Sem <?= $hp['semester'] ?></span>
                                </div>
                                <h4 class="text-lg font-black text-slate-800 leading-tight"><?= htmlspecialchars($hp['project_title']) ?></h4>
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <?php if ($hp['latest_sub']): ?>
                                    <a href="<?= $hp['latest_sub']['submission_type'] == 'file' ? 'submissions/'.htmlspecialchars($hp['latest_sub']['file_name']) : htmlspecialchars($hp['latest_sub']['link_url']) ?>" 
                                       target="_blank" class="flex items-center gap-2 bg-indigo-50 text-indigo-600 px-6 py-3 rounded-2xl text-[10px] font-black uppercase hover:bg-indigo-600 hover:text-white transition-all border border-indigo-100">
                                        <i data-lucide="<?= $hp['latest_sub']['submission_type'] == 'file' ? 'file-text' : 'link' ?>" class="w-4 h-4"></i> View Submission
                                    </a>
                                <?php endif; ?>
                                
                                <button onclick="toggleTrack(<?= $hp['id'] ?>)" class="flex items-center gap-2 bg-slate-900 text-white px-6 py-3 rounded-2xl text-[10px] font-black uppercase hover:bg-slate-700 transition-all shadow-lg shadow-slate-200">
                                    <i data-lucide="activity" class="w-4 h-4"></i> Track
                                </button>
                            </div>
                        </div>

                        <div id="track-<?= $hp['id'] ?>" class="track-drawer">
                            <div class="bg-slate-50/50 rounded-[2rem] p-6 border border-slate-100">
                                <div class="space-y-4">
                                    <?php foreach ($hp['logs'] as $log): ?>
                                        <div class="flex items-start gap-4 bg-white p-4 rounded-2xl border border-slate-100 shadow-sm">
                                            <div class="w-10 h-10 rounded-xl flex shrink-0 items-center justify-center shadow-sm <?= $log['type'] == 'submission' ? 'bg-indigo-50 text-indigo-600' : ($log['type'] == 'final' ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600') ?>">
                                                <i data-lucide="<?= $log['type'] == 'submission' ? 'upload-cloud' : ($log['type'] == 'final' ? 'award' : 'check-circle') ?>" class="w-5 h-5"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="flex justify-between items-baseline gap-2">
                                                    <div>
                                                        <p class="text-[11px] font-black text-slate-700 truncate"><?= htmlspecialchars($log['actor']) ?></p>
                                                        <p class="text-[8px] font-black uppercase text-indigo-400"><?= htmlspecialchars($log['status_context']) ?></p>
                                                    </div>
                                                    <p class="text-[9px] font-bold text-slate-400 shrink-0 uppercase"><?= date('M d, Y', strtotime($log['event_date'])) ?></p>
                                                </div>
                                                <p class="text-[10px] text-slate-500 font-medium mt-1">
                                                    <?= $log['type'] == 'submission' ? 'Uploaded: ' : 'Status: ' ?>
                                                    <span class="text-slate-900 font-bold italic"><?= htmlspecialchars($log['detail']) ?></span>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        function toggleHistoryModal(show) {
            const modal = document.getElementById('historyModal');
            if (show) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            } else {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = 'auto';
            }
        }
        function toggleTrack(id) {
            const drawer = document.getElementById('track-' + id);
            document.querySelectorAll('.track-drawer.open').forEach(d => {
                if(d !== drawer) d.classList.remove('open');
            });
            drawer.classList.toggle('open');
        }
    </script>
</body>
</html>