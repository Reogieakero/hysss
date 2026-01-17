<?php
session_start();
require_once '../config/db.php'; 

// 1. Session & CSRF Security
if (!isset($_SESSION['panel_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$panel_id = $_SESSION['panel_id'];

// --- LOGIC: Fetch Full Transaction History (AJAX) ---
if (isset($_GET['fetch_decisions']) && isset($_GET['sub_id'])) {
    header('Content-Type: application/json');
    $sub_id = $_GET['sub_id'];
    
    // First, find the application_id to get history for ALL related files
    $stmt_app = $pdo->prepare("SELECT application_id FROM submissions WHERE id = ?");
    $stmt_app->execute([$sub_id]);
    $app_id = $stmt_app->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT 
            rh.remarks, 
            rh.status_given, 
            rh.created_at, 
            pm.fullname as panel_name,
            sub.original_name as version_name
        FROM review_history rh
        JOIN panel_members pm ON rh.panel_id = pm.id
        JOIN submissions sub ON rh.submission_id = sub.id
        WHERE sub.application_id = ?
        ORDER BY rh.created_at DESC
    ");
    $stmt->execute([$app_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// --- LOGIC: Log "In Review" when instructor opens the file ---
if (isset($_GET['start_review']) && isset($_GET['sub_id'])) {
    $sub_id = $_GET['sub_id'];
    
    $lock_check = $pdo->prepare("
        SELECT COUNT(*) FROM review_history rh
        WHERE rh.submission_id = ? AND rh.panel_id = ? AND rh.status_given = 'Approved'
    ");
    $lock_check->execute([$sub_id, $panel_id]);
    
    if ($lock_check->fetchColumn() == 0) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM review_history WHERE submission_id = ? AND panel_id = ? AND status_given = 'In Review'");
        $check->execute([$sub_id, $panel_id]);

        if (!$check->fetchColumn()) {
            $stmt_inst = $pdo->prepare("INSERT INTO review_history (submission_id, panel_id, remarks, status_given, created_at) VALUES (?, ?, 'Initial viewing started.', 'In Review', NOW())");
            $stmt_inst->execute([$sub_id, $panel_id]);
            
            $upd_sub = $pdo->prepare("UPDATE submissions SET status = 'In Review' WHERE id = ? AND status = 'Pending'");
            $upd_sub->execute([$sub_id]);
        }
    }
    if (isset($_GET['ajax'])) { exit; }
}

// --- LOGIC: Submit Review Process ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Security Validation Failed.");
    }

    $sub_id = $_POST['submission_id'];
    $notes = trim($_POST['review_notes']);
    $raw_status = $_POST['submit_review']; 
    $final_status = ($raw_status === 'approve' || $raw_status === 'final_approve') ? 'Approved' : 'Revised';
    
    try {
        $pdo->beginTransaction();

        $stmt_inst = $pdo->prepare("INSERT INTO review_history (submission_id, panel_id, remarks, status_given, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt_inst->execute([$sub_id, $panel_id, $notes, $final_status]);

        $role_check = $pdo->prepare("
            SELECT pa.adviser_id, 
                    (SELECT instructor_id FROM assigned_panels WHERE application_id = pa.id AND role = 'chair' LIMIT 1) as chair_id
            FROM submissions sub
            JOIN project_applications pa ON sub.application_id = pa.id
            WHERE sub.id = ?
        ");
        $role_check->execute([$sub_id]);
        $roles = $role_check->fetch(PDO::FETCH_ASSOC);

        if ($panel_id == $roles['adviser_id'] || $panel_id == $roles['chair_id']) {
            $stmt = $pdo->prepare("UPDATE submissions SET status = ? WHERE id = ?");
            $stmt->execute([$final_status, $sub_id]);
        } else {
            if ($final_status === 'Revised') {
                $stmt = $pdo->prepare("UPDATE submissions SET status = 'Revised' WHERE id = ?");
                $stmt->execute([$sub_id]);
            }
        }

        $pdo->commit();
        header("Location: student_files.php?success=1");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        die("System Error: " . $e->getMessage());
    }
}

// --- LOGIC: Fetch Submissions ---
try {
    $stmt = $pdo->prepare("
        SELECT * FROM (
            SELECT 
                sub.*, s.fullname as student_name, s.profile_image as student_img,
                pt.team_name as panel_name, pt.subject_code,
                pa.adviser_id as current_adviser_id, 
                pa.id as app_id,
                ap.role as current_user_role,
                :pid_const as current_user_id,

                (SELECT COUNT(*) FROM review_history WHERE submission_id = sub.id AND panel_id = pa.adviser_id AND status_given = 'Approved') as adviser_approved_current,
                
                (SELECT COUNT(*) FROM review_history rh_old
                 JOIN submissions sub_old ON rh_old.submission_id = sub_old.id
                 WHERE sub_old.application_id = pa.id 
                 AND rh_old.panel_id = :pid_history
                 AND rh_old.status_given = 'Approved') as approved_any_previous_version,

                (SELECT COUNT(DISTINCT rh_p.panel_id) FROM review_history rh_p 
                 JOIN assigned_panels ap_p ON rh_p.panel_id = ap_p.instructor_id 
                 WHERE rh_p.submission_id = sub.id 
                 AND ap_p.role = 'panel'
                 AND (rh_p.status_given = 'Approved' OR rh_p.status_given = 'Revised')) as current_panels_reviewed,

                (SELECT COUNT(*) FROM review_history rh_rc 
                 JOIN assigned_panels ap_rc ON rh_rc.panel_id = ap_rc.instructor_id
                 WHERE rh_rc.submission_id = sub.id 
                 AND ap_rc.role = 'panel' 
                 AND rh_rc.status_given = 'Revised') as current_revision_requests,

                (SELECT COUNT(DISTINCT rh_h.panel_id) FROM review_history rh_h
                 JOIN submissions sub_h ON rh_h.submission_id = sub_h.id
                 JOIN assigned_panels ap_h ON rh_h.panel_id = ap_h.instructor_id
                 WHERE sub_h.application_id = pa.id 
                 AND ap_h.role = 'panel'
                 AND rh_h.status_given = 'Approved') as total_historical_approvals,

                (SELECT COUNT(DISTINCT ap_rem.instructor_id) FROM assigned_panels ap_rem
                 WHERE ap_rem.application_id = pa.id AND ap_rem.role = 'panel'
                 AND ap_rem.instructor_id IN (
                    SELECT rh_rev.panel_id FROM review_history rh_rev 
                    JOIN submissions sub_rev ON rh_rev.submission_id = sub_rev.id
                    WHERE sub_rev.application_id = pa.id AND rh_rev.status_given = 'Revised'
                 )
                 AND ap_rem.instructor_id NOT IN (
                    SELECT rh_curr.panel_id FROM review_history rh_curr
                    WHERE rh_curr.submission_id = sub.id AND rh_curr.status_given IN ('Approved', 'Revised')
                 )) as pending_revisers_count,

                (SELECT COUNT(*) FROM assigned_panels WHERE application_id = pa.id AND role = 'panel') as total_required_panels,
                
                (SELECT COUNT(*) FROM submissions s_prev 
                 WHERE s_prev.application_id = sub.application_id 
                 AND s_prev.submitted_at < sub.submitted_at) as previous_revision_count
            FROM submissions sub
            JOIN students s ON sub.student_id = s.id
            JOIN project_applications pa ON sub.application_id = pa.id
            LEFT JOIN panel_teams pt ON sub.team_id = pt.id
            LEFT JOIN assigned_panels ap ON (ap.application_id = pa.id AND ap.instructor_id = :pid_role)
            WHERE (pa.status = 'approved' OR pa.status = 'pending') 
            AND (pa.adviser_id = :pid1 OR ap.instructor_id = :pid2)
        ) as workflow_table
        WHERE 
            (current_user_id = current_adviser_id) 
            OR (current_user_role IN ('chair', 'panel') AND (adviser_approved_current > 0 OR previous_revision_count > 0))
        ORDER BY submitted_at DESC
    ");

    $stmt->execute([
        'pid_const' => $panel_id,
        'pid_history' => $panel_id,
        'pid_role' => $panel_id, 
        'pid1' => $panel_id, 
        'pid2' => $panel_id
    ]);
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($submissions as &$sub) {
        $sub['is_chair'] = ($sub['current_user_role'] === 'chair');
        
        $sub['chair_can_decide'] = (
            ($sub['total_historical_approvals'] >= $sub['total_required_panels'] && $sub['pending_revisers_count'] == 0) ||
            ($sub['current_panels_reviewed'] >= $sub['total_required_panels']) ||
            ($sub['current_revision_requests'] > 0)
        );

        $check_me = $pdo->prepare("SELECT COUNT(*) FROM review_history WHERE submission_id = ? AND panel_id = ? AND status_given = 'Approved'");
        $check_me->execute([$sub['id'], $panel_id]);
        $sub['version_approved_by_me'] = ($check_me->fetchColumn() > 0);

        $group_stmt = $pdo->prepare("
            WITH RECURSIVE group_network AS (
                SELECT :sid1 AS member_id 
                UNION
                SELECT CASE WHEN r.sender_id = gn.member_id THEN r.receiver_id ELSE r.sender_id END
                FROM group_requests r JOIN group_network gn ON (r.sender_id = gn.member_id OR r.receiver_id = gn.member_id)
                WHERE r.status = 'accepted'
            )
            SELECT fullname FROM students s JOIN group_network gn ON s.id = gn.member_id WHERE s.id != :sid2
        ");
        $group_stmt->execute(['sid1' => $sub['student_id'], 'sid2' => $sub['student_id']]);
        $sub['group_mates_array'] = $group_stmt->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (PDOException $e) { die("System Error: " . $e->getMessage()); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Submissions | DocTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .glass-card { background: rgba(255, 255, 255, 0.98); border: 1px solid #e2e8f0; }
        .chair-row { background: #f8fafc; border-left: 4px solid #0f172a; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -17px;
            top: 24px;
            width: 2px;
            height: 100%;
            background: #e2e8f0;
        }
        .timeline-item:last-child::before { display: none; }
    </style>
</head>
<body class="bg-[#F1F5F9] flex min-h-screen">

<?php include('sidebar.php'); ?>

<main class="flex-1 p-10 overflow-hidden flex flex-col">
    <header class="mb-10 flex justify-between items-end shrink-0">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 uppercase tracking-tight">Project Submissions</h1>
            <p class="text-slate-500 text-sm font-semibold">Hierarchical Review System</p>
        </div>
        
        <div class="flex items-center gap-4">
            <div class="relative group bg-white border border-slate-200 rounded-2xl px-4 py-2 flex items-center gap-3 w-80 shadow-sm">
                <i data-lucide="search" class="w-4 h-4 text-slate-400"></i>
                <input type="text" id="tableSearch" placeholder="Search..." class="bg-transparent border-none outline-none text-xs font-bold text-slate-700 w-full">
            </div>
            <div class="px-5 py-2.5 bg-white border border-slate-200 rounded-xl shadow-sm text-center">
                <span class="text-[10px] font-black text-slate-400 uppercase block tracking-widest">Total Files</span>
                <span class="text-lg font-bold text-indigo-600 block"><?= count($submissions) ?> Records</span>
            </div>
        </div>
    </header>

    <div class="glass-card rounded-[2.5rem] shadow-sm overflow-hidden flex-1 flex flex-col">
        <div class="overflow-y-auto flex-1 custom-scrollbar">
            <table class="w-full text-left border-collapse" id="submissionsTable">
                <thead class="sticky top-0 bg-white/80 backdrop-blur-md border-b border-slate-100 z-10">
                    <tr>
                        <th class="px-8 py-5 text-[11px] font-black uppercase text-slate-400">Submitting Group</th>
                        <th class="px-8 py-5 text-[11px] font-black uppercase text-slate-400">Document</th>
                        <th class="px-8 py-5 text-[11px] font-black uppercase text-slate-400 text-center">Status</th>
                        <th class="px-8 py-5 text-[11px] font-black uppercase text-slate-400 text-center">My Role</th>
                        <th class="px-8 py-5 text-[11px] font-black uppercase text-slate-400 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $sub): 
                        $isLocked = ($sub['version_approved_by_me'] || $sub['approved_any_previous_version'] > 0);
                        $statusColor = ($sub['status'] === 'Approved') ? 'bg-emerald-100 text-emerald-600' : (($sub['status'] === 'Revised') ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-600');
                    ?>
                    <tr class="<?= $sub['is_chair'] ? 'chair-row' : '' ?> hover:bg-slate-50/50 transition-all searchable-row" data-search-content="<?= htmlspecialchars(strtolower($sub['student_name'] . ' ' . $sub['original_name'])) ?>">
                        <td class="px-8 py-6">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-indigo-50 flex items-center justify-center font-bold text-indigo-300 overflow-hidden shrink-0">
                                    <?php if(!empty($sub['student_img'])): ?>
                                        <img src="../students/uploads/<?= htmlspecialchars($sub['student_img']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <?= strtoupper(substr($sub['student_name'] ?? 'S', 0, 1)) ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <span class="font-bold text-slate-900 text-sm block"><?= htmlspecialchars($sub['student_name']) ?></span>
                                    <span class="text-[9px] text-indigo-500 font-black uppercase">App ID: #<?= $sub['app_id'] ?></span>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-6">
                            <div class="flex items-center gap-2">
                                <i data-lucide="file-text" class="w-4 h-4 text-slate-400"></i>
                                <span class="text-xs font-bold text-slate-700 truncate max-w-[150px]"><?= htmlspecialchars($sub['original_name']) ?></span>
                            </div>
                        </td>
                        <td class="px-8 py-6 text-center">
                            <span class="px-3 py-1 <?= $statusColor ?> text-[9px] font-black uppercase rounded-lg"><?= $sub['status'] ?></span>
                        </td>
                        <td class="px-8 py-6 text-center">
                            <?php if($sub['current_user_id'] == $sub['current_adviser_id']): ?>
                                <span class="px-3 py-1 bg-blue-600 text-white text-[9px] font-black uppercase rounded-lg">Adviser</span>
                            <?php elseif($sub['is_chair']): ?>
                                <span class="px-3 py-1 bg-slate-900 text-white text-[9px] font-black uppercase rounded-lg">Chair</span>
                            <?php else: ?>
                                <span class="px-3 py-1 bg-indigo-50 text-indigo-600 text-[9px] font-black uppercase rounded-lg">Panelist</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-8 py-6 text-right">
                            <div class="flex items-center justify-end gap-3">
                                <button onclick="viewDecisions(<?= $sub['id'] ?>)" class="px-4 py-2.5 border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors font-bold text-[10px] text-slate-500 uppercase tracking-widest flex items-center gap-2">
                                    <i data-lucide="history" class="w-3 h-3"></i>
                                    Track
                                </button>

                                <?php if($isLocked): ?>
                                    <div class="flex flex-col items-end">
                                        <span class="px-5 py-2.5 bg-emerald-50 text-emerald-600 rounded-xl font-bold text-[10px] uppercase border border-emerald-100">Auto-Approved</span>
                                        <button onclick="openFillableFile('<?= ($sub['submission_type'] === 'link') ? $sub['link_url'] : '../students/submissions/'.$sub['file_name'] ?>', '<?= $sub['id'] ?>', '<?= addslashes($sub['original_name']) ?>', <?= $sub['is_chair'] ? 'true' : 'false' ?>, true, <?= $sub['chair_can_decide'] ? 'true' : 'false' ?>, <?= $sub['current_revision_requests'] ?>)"
                                                class="mt-1 text-[8px] font-black text-slate-400 uppercase hover:text-indigo-600">View File</button>
                                    </div>
                                <?php else: ?>
                                    <button onclick="openFillableFile('<?= ($sub['submission_type'] === 'link') ? $sub['link_url'] : '../students/submissions/'.$sub['file_name'] ?>', '<?= $sub['id'] ?>', '<?= addslashes($sub['original_name']) ?>', <?= $sub['is_chair'] ? 'true' : 'false' ?>, false, <?= $sub['chair_can_decide'] ? 'true' : 'false' ?>, <?= $sub['current_revision_requests'] ?>)"
                                            class="px-5 py-2.5 <?= $sub['is_chair'] ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200' ?> rounded-xl font-bold text-[10px] uppercase tracking-widest hover:opacity-80 transition-all">
                                        Review
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="fillableModal" class="fixed inset-0 bg-slate-900/90 backdrop-blur-sm z-[100] hidden flex flex-col">
        <nav class="bg-white p-4 flex justify-between items-center shadow-lg">
            <div class="flex items-center gap-4">
                <div class="p-2 bg-indigo-50 rounded-lg"><i data-lucide="file-edit" class="text-indigo-600 w-5 h-5"></i></div>
                <div>
                    <h2 id="modal_file_name" class="font-black text-slate-900 uppercase text-xs">File</h2>
                    <p id="modal_subtitle" class="text-[10px] text-slate-400 font-bold uppercase">Submit Review</p>
                </div>
            </div>
            <button onclick="closeFillableFile()" class="p-2 hover:bg-slate-100 rounded-full"><i data-lucide="x" class="text-slate-400"></i></button>
        </nav>
        <div class="flex flex-1 overflow-hidden">
            <div class="flex-1 bg-slate-800 p-6">
                <iframe id="pdfFrame" src="" class="w-full h-full rounded-2xl bg-white shadow-2xl border-none"></iframe>
            </div>
            <div id="feedbackSidebar" class="w-96 bg-white p-8 border-l flex flex-col">
                <div id="viewOnlyMsg" class="hidden mb-6 p-4 bg-indigo-50 border border-indigo-100 rounded-2xl">
                    <p class="text-[10px] font-black text-indigo-600 uppercase">View Only: You approved a previous version.</p>
                </div>
                <div id="chair_restriction_msg" class="hidden mb-6 p-4 bg-amber-50 border border-amber-200 rounded-2xl">
                    <p id="restriction_text" class="text-[10px] font-bold text-amber-700 uppercase leading-relaxed">
                        Waiting for Panelists: This file is now visible because the Adviser approved it, but you must wait for the Panels to finish before final decision.
                    </p>
                </div>
                <div id="sidebar_form_container">
                    <form method="POST" class="flex flex-col flex-1">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="submission_id" id="modal_sub_id">
                        <textarea name="review_notes" id="modal_notes" required class="flex-1 w-full p-5 bg-slate-50 border border-slate-200 rounded-2xl text-sm focus:ring-2 focus:ring-indigo-500 outline-none mb-6 resize-none" placeholder="Feedback..."></textarea>
                        <div class="grid grid-cols-2 gap-3">
                            <button type="submit" name="submit_review" id="approve_btn" value="approve" class="py-4 bg-emerald-600 text-white rounded-2xl font-black text-[10px] uppercase hover:bg-emerald-700 transition-colors disabled:opacity-50">Approve</button>
                            <button type="submit" name="submit_review" id="revise_btn" value="revised" class="py-4 bg-rose-600 text-white rounded-2xl font-black text-[10px] uppercase hover:bg-rose-700 transition-colors disabled:opacity-50">Revised</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div id="decisionsModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[110] hidden flex items-center justify-center p-6">
        <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
            <div class="px-10 py-8 border-b bg-slate-50/50 flex justify-between items-center">
                <div>
                    <h3 class="font-black text-slate-900 uppercase text-xs tracking-widest">Transaction History</h3>
                    <p class="text-[9px] text-slate-400 font-bold uppercase mt-1">Full Document Lifecycle Audit</p>
                </div>
                <button onclick="closeDecisions()" class="p-2 hover:bg-slate-200 rounded-full transition-colors"><i data-lucide="x" class="w-5 h-5 text-slate-400"></i></button>
            </div>
            <div id="decisionList" class="p-10 overflow-y-auto custom-scrollbar flex-1 space-y-2 relative">
                </div>
            <div class="px-10 py-6 bg-slate-50 border-t flex justify-end">
                <button onclick="closeDecisions()" class="px-6 py-2 bg-slate-900 text-white rounded-xl text-[10px] font-black uppercase tracking-widest">Close Trail</button>
            </div>
        </div>
    </div>
</main>

<script>
    lucide.createIcons();

    function openFillableFile(fileUrl, subId, fileName, isChair, isViewOnly, chairCanDecide, revisionRequests) {
        document.getElementById('pdfFrame').src = fileUrl.includes('http') ? fileUrl : fileUrl + "#toolbar=0";
        document.getElementById('modal_file_name').innerText = fileName;
        document.getElementById('modal_sub_id').value = subId;
        
        const approveBtn = document.getElementById('approve_btn');
        const reviseBtn = document.getElementById('revise_btn');
        const restrictionMsg = document.getElementById('chair_restriction_msg');
        const restrictionText = document.getElementById('restriction_text');
        const viewOnlyMsg = document.getElementById('viewOnlyMsg');
        const formContainer = document.getElementById('sidebar_form_container');
        const subtitle = document.getElementById('modal_subtitle');

        if(isViewOnly) {
            viewOnlyMsg.classList.remove('hidden');
            formContainer.classList.add('hidden');
            subtitle.innerText = "Viewing Auto-Approved Revision";
        } else {
            viewOnlyMsg.classList.add('hidden');
            formContainer.classList.remove('hidden');
            
            if(isChair) {
                approveBtn.value = "final_approve";
                approveBtn.innerText = "Final Approval";
                
                if(!chairCanDecide) {
                    approveBtn.disabled = true;
                    reviseBtn.disabled = true;
                    restrictionMsg.classList.remove('hidden');
                    restrictionText.innerText = "Waiting for Panelists: You can only decide once all panels finish, or immediately if someone requests a revision.";
                } else {
                    approveBtn.disabled = false;
                    reviseBtn.disabled = false;
                    restrictionMsg.classList.add('hidden');
                    if(revisionRequests > 0) {
                        subtitle.innerText = "Revision Requested - Chair Override Active";
                    }
                }
            } else {
                approveBtn.value = "approve";
                approveBtn.innerText = "Approve";
                approveBtn.disabled = false;
                reviseBtn.disabled = false;
                restrictionMsg.classList.add('hidden');
            }
        }

        fetch(`student_files.php?start_review=1&sub_id=${subId}&ajax=1`);
        document.getElementById('fillableModal').classList.remove('hidden');
    }

    function closeFillableFile() {
        document.getElementById('fillableModal').classList.add('hidden');
        document.getElementById('pdfFrame').src = "";
        document.getElementById('modal_notes').value = "";
    }

    function viewDecisions(subId) {
        const list = document.getElementById('decisionList');
        list.innerHTML = `
            <div class="flex flex-col items-center justify-center py-20">
                <div class="w-8 h-8 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin mb-4"></div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Compiling Audit Trail...</p>
            </div>
        `;
        document.getElementById('decisionsModal').classList.remove('hidden');

        fetch(`student_files.php?fetch_decisions=1&sub_id=${subId}`)
            .then(res => res.json())
            .then(data => {
                list.innerHTML = '';
                if(data.length === 0) {
                    list.innerHTML = '<p class="text-center py-20 text-slate-400 text-[10px] font-black uppercase">No transaction logs found.</p>';
                    return;
                }
                
                data.forEach((item, index) => {
                    const statusClass = item.status_given === 'Approved' ? 'bg-emerald-100 text-emerald-700' : 
                                       item.status_given === 'Revised' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700';
                    
                    const dateObj = new Date(item.created_at);
                    const formattedDate = dateObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });

                    list.innerHTML += `
                        <div class="relative pl-6 pb-8 timeline-item">
                            <div class="absolute -left-1.5 top-1.5 w-3 h-3 rounded-full bg-indigo-500 border-2 border-white shadow-sm z-10"></div>
                            <div class="bg-white border border-slate-100 p-5 rounded-2xl shadow-sm">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <span class="font-black text-slate-900 uppercase text-[10px] block">${item.panel_name}</span>
                                        <span class="text-[8px] text-slate-400 font-bold uppercase tracking-tighter">${formattedDate}</span>
                                    </div>
                                    <span class="px-2 py-0.5 ${statusClass} rounded text-[8px] font-black uppercase">${item.status_given}</span>
                                </div>
                                <p class="text-xs text-slate-600 italic leading-relaxed mb-3">"${item.remarks}"</p>
                                <div class="flex items-center gap-1.5 pt-3 border-t border-slate-50">
                                    <i data-lucide="file-check" class="w-3 h-3 text-indigo-400"></i>
                                    <span class="text-[8px] font-black text-indigo-500 uppercase tracking-widest">Version: ${item.version_name}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
                lucide.createIcons();
            });
    }

    function closeDecisions() { document.getElementById('decisionsModal').classList.add('hidden'); }

    document.getElementById('tableSearch').addEventListener('input', function(e) {
        const term = e.target.value.toLowerCase();
        document.querySelectorAll('.searchable-row').forEach(row => {
            row.style.display = row.getAttribute('data-search-content').includes(term) ? '' : 'none';
        });
    });
</script>
</body>
</html>