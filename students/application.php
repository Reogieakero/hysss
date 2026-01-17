<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['student_id'])) { 
    header("Location: ../login.php?error=unauthorized"); 
    exit(); 
}

$student_id = $_SESSION['student_id'];

// Fetch Advisers for dropdown
try {
    $adviser_query = $pdo->prepare("SELECT id, fullname FROM panel_members WHERE status = 'approved' ORDER BY fullname ASC");
    $adviser_query->execute();
    $advisers = $adviser_query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $advisers = []; }

// Fetch TEAM-WIDE Application History
try {
    $history_query = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            SELECT ? AS student_id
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
            pa.*, 
            pm.fullname AS adviser_name, 
            s.fullname AS submitted_by,
            (SELECT GROUP_CONCAT(s2.fullname SEPARATOR '|') 
            FROM group_network gn2
            JOIN students s2 ON gn2.student_id = s2.id
            WHERE gn2.student_id != pa.student_id) AS group_members
        FROM project_applications pa
        JOIN panel_members pm ON pa.adviser_id = pm.id
        JOIN students s ON pa.student_id = s.id
        WHERE pa.student_id IN (SELECT student_id FROM group_network)
        ORDER BY pa.created_at DESC
    ");
    $history_query->execute([$student_id]);
    $history = $history_query->fetchAll(PDO::FETCH_ASSOC);

    $has_active_application = false;
    $is_last_project_completed = false;
    $active_app = null;
    $progress_step = 0;
    $progress_label = "Pending Review";

    foreach ($history as $app) {
        $temp_step = 0;
        $chair_approved = false;

        if ($app['status'] === 'pending') {
            $temp_step = 10;
            $temp_label = "Awaiting Admin";
        } else if ($app['status'] === 'approved') {
            $temp_step = 20;

            // 1. Check if the Chair has specifically approved this Application ID
            $chair_q = $pdo->prepare("
                SELECT COUNT(*) 
                FROM review_history rh
                JOIN assigned_panels ap ON rh.panel_id = ap.instructor_id
                JOIN submissions s ON rh.submission_id = s.id
                WHERE s.application_id = ? 
                AND ap.role = 'chair' 
                AND rh.status_given = 'Approved'
            ");
            $chair_q->execute([$app['id']]);
            if ($chair_q->fetchColumn() > 0) {
                $chair_approved = true;
            }

            // 2. Calculate Progress (for visual bar)
            $sub_stmt = $pdo->prepare("SELECT id, status FROM submissions WHERE application_id = ? ORDER BY submitted_at DESC LIMIT 1");
            $sub_stmt->execute([$app['id']]);
            $latest_sub = $sub_stmt->fetch();

            if ($latest_sub) {
                $latest_sid = $latest_sub['id'];
                $p_stmt = $pdo->prepare("SELECT instructor_id FROM assigned_panels WHERE application_id = ?");
                $p_stmt->execute([$app['id']]);
                $panel_rows = $p_stmt->fetchAll();
                
                $total_members = 1 + count($panel_rows); 
                $weighted_score = 0;
                $approved_count = 0;

                // Check Adviser
                $adv_q = $pdo->prepare("SELECT status_given FROM review_history WHERE panel_id = ? AND submission_id = ? ORDER BY created_at DESC LIMIT 1");
                $adv_q->execute([$app['adviser_id'], $latest_sid]);
                $adv_res = $adv_q->fetch();
                if($adv_res && $adv_res['status_given'] === 'Approved') { $weighted_score += 1.0; $approved_count++; }

                // Check Panelists
                foreach($panel_rows as $p) {
                    $pan_q = $pdo->prepare("SELECT status_given FROM review_history WHERE panel_id = ? AND submission_id = ? ORDER BY created_at DESC LIMIT 1");
                    $pan_q->execute([$p['instructor_id'], $latest_sid]);
                    $pan_res = $pan_q->fetch();
                    if($pan_res && $pan_res['status_given'] === 'Approved') { $weighted_score += 1.0; $approved_count++; }
                }

                $temp_step = 20 + (round(($weighted_score / $total_members) * 80));
                $temp_label = "Reviewing ($approved_count/$total_members Approved)";

                if ($chair_approved) {
                    $temp_step = 100;
                    $temp_label = "Finalized by Chair";
                }
            } else {
                $temp_label = "Waiting for Upload";
            }
        }

        if (!$chair_approved && ($app['status'] === 'pending' || $app['status'] === 'approved')) {
            $has_active_application = true;
            $active_app = $app;
            $progress_step = $temp_step;
            $progress_label = $temp_label;
            break; 
        }

        if ($app === reset($history) && $chair_approved) { 
            $is_last_project_completed = true; 
        }
    }
} catch (PDOException $e) { $history = []; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Application | Pro Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: linear-gradient(135deg, #F8FAFC 0%, #EFF6FF 100%); }
        @keyframes bloom { 0% { opacity: 0; transform: translateY(10px); } 100% { opacity: 1; transform: translateY(0); } }
        .bloom-item { animation: bloom 0.5s ease-out forwards; }
        .history-scroll::-webkit-scrollbar { width: 4px; }
        .history-scroll::-webkit-scrollbar-track { background: transparent; }
        .history-scroll::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .hidden-form { display: none; }
    </style>
</head>
<body class="min-h-screen flex">

    <?php include('sidebar.php'); ?>

    <div id="successModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-[2.5rem] p-10 max-w-sm w-full mx-4 shadow-2xl text-center transform transition-all scale-95 opacity-0" id="modalContent">
            <div class="w-20 h-20 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-6">
                <i data-lucide="check-circle" class="w-10 h-10"></i>
            </div>
            <h2 class="text-2xl font-extrabold text-slate-900 mb-2">Success!</h2>
            <p class="text-slate-500 font-medium mb-8">Your project application has been submitted successfully.</p>
            <button onclick="closeSuccessModal()" class="w-full py-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl font-bold shadow-lg shadow-indigo-100 transition-all active:scale-95">
                Great, thanks!
            </button>
        </div>
    </div>

    <main class="flex-1 ml-64 p-10">
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-10">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <span class="bg-indigo-100 text-indigo-600 text-[10px] font-black uppercase tracking-[0.2em] px-3 py-1 rounded-full">Project Registration</span>
                </div>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Project Application</h1>
                <p class="text-slate-500 font-medium mt-1">Chair approval is required to start subsequent projects.</p>
            </div>
        </header>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
            <div class="xl:col-span-2 relative overflow-hidden"> 
                
                <?php if ($has_active_application): ?>
                    <div class="bg-white rounded-[2.5rem] p-10 shadow-sm border border-slate-100 bloom-item">
                        <div class="flex flex-col md:flex-row gap-8 items-start">
                            <div class="flex-1 w-full">
                                <div class="flex items-center justify-between mb-10">
                                    <div class="flex items-center gap-4"> 
                                        <div class="w-14 h-14 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center shadow-sm">
                                            <i data-lucide="briefcase" class="w-7 h-7"></i>
                                        </div>
                                        <div>
                                            <h3 class="text-xl font-black text-slate-800 leading-tight">Current Application</h3>
                                            <p class="text-sm text-slate-400 font-medium">Application ID: #<?= str_pad($active_app['id'], 5, '0', STR_PAD_LEFT) ?></p>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-black uppercase px-4 py-2 rounded-full <?= $active_app['status'] === 'approved' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600' ?>">
                                        <?= $active_app['status'] === 'approved' ? 'Title Approved' : htmlspecialchars($active_app['status']) ?>
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="p-6 bg-slate-50/50 rounded-2xl border border-slate-100">
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Project Title</p>
                                        <p class="text-sm font-bold text-slate-700 line-clamp-2"><?= htmlspecialchars($active_app['project_title']) ?></p>
                                    </div>
                                    <div class="p-6 bg-slate-50/50 rounded-2xl border border-slate-100">
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Assigned Advisor</p>
                                        <p class="text-sm font-bold text-indigo-600"><?= htmlspecialchars($active_app['adviser_name']) ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="w-full md:w-64 space-y-4">
                                <div class="p-6 bg-slate-900 rounded-[2.5rem] text-white shadow-xl">
                                    <p class="text-[10px] font-black uppercase tracking-widest opacity-70 mb-2">Chairperson Status</p>
                                    <div class="flex items-center gap-2 mb-4">
                                        <div class="w-2 h-2 rounded-full bg-indigo-400 animate-pulse"></div>
                                        <h4 class="text-sm font-bold capitalize"><?= $progress_label ?></h4>
                                    </div>
                                    <div class="w-full bg-white/10 h-1.5 rounded-full mb-6">
                                        <div class="bg-indigo-500 h-full rounded-full transition-all duration-1000" style="width: <?= $progress_step ?>%"></div>
                                    </div>
                                    <button onclick="window.location.href='assigned_panel.php?id=<?= $active_app['id'] ?>'" class="w-full py-4 bg-white/10 hover:bg-white text-white hover:text-slate-900 rounded-2xl text-[11px] font-bold transition-all flex items-center justify-center gap-2 border border-white/10">
                                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                                        Open Management Panel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($is_last_project_completed): ?>
                    <div id="completionScreen" class="bg-white rounded-[2.5rem] p-16 shadow-sm border border-slate-100 text-center bloom-item">
                        <div class="w-24 h-24 bg-emerald-50 text-emerald-500 rounded-3xl flex items-center justify-center mx-auto mb-8 shadow-inner">
                            <i data-lucide="award" class="w-12 h-12"></i>
                        </div>
                        <h2 class="text-3xl font-extrabold text-slate-900 mb-4">Project Approved!</h2>
                        <p class="text-slate-500 max-w-md mx-auto mb-10 font-medium leading-relaxed">
                            The Chairperson has officially approved your last project. You may now begin a new proposal.
                        </p>
                        <button onclick="showApplicationForm()" class="px-10 py-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl font-bold shadow-xl shadow-indigo-100 transition-all active:scale-95 flex items-center gap-3 mx-auto">
                            <i data-lucide="plus-circle" class="w-5 h-5"></i>
                            Start New Proposal
                        </button>
                    </div>
                <?php endif; ?>

                <div id="applicationForm" class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden bloom-item <?= ($has_active_application || $is_last_project_completed) ? 'hidden-form' : '' ?>">
                    <div class="p-8 border-b border-slate-50 flex items-center gap-4 bg-slate-50/30">
                        <div class="bg-indigo-600 p-3 rounded-2xl text-white shadow-lg">
                            <i data-lucide="plus" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">New Project Application</h3>
                            <p class="text-sm text-slate-500 font-medium">Please provide the initial details for your new proposal.</p>
                        </div>
                    </div>
                    
                    <form action="process_application.php" method="POST" class="p-10 space-y-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div class="space-y-3 md:col-span-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.15em]">Project Title</label>
                                <input type="text" name="project_title" required class="w-full px-6 py-4 rounded-2xl border border-slate-200 focus:border-indigo-500 outline-none font-medium" placeholder="Enter full research title...">
                            </div>
                            <div class="space-y-3">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.15em]">Academic Year</label>
                                <select name="academic_year" required class="w-full px-6 py-4 rounded-2xl border border-slate-200 bg-white font-medium">
                                    <option value="2025-2026">2025-2026</option>
                                    <option value="2026-2027">2026-2027</option>
                                </select>
                            </div>
                            <div class="space-y-3">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.15em]">Semester</label>
                                <select name="semester" required class="w-full px-6 py-4 rounded-2xl border border-slate-200 bg-white font-medium">
                                    <option value="1st Semester">1st Semester</option>
                                    <option value="2nd Semester">2nd Semester</option>
                                </select>
                            </div>
                            <div class="space-y-3 md:col-span-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.15em]">Proposed Advisor</label>
                                <select name="adviser_id" required class="w-full px-6 py-4 rounded-2xl border border-slate-200 bg-white font-medium">
                                    <option value="">Select Instructor...</option>
                                    <?php foreach ($advisers as $adviser): ?>
                                        <option value="<?= $adviser['id'] ?>"><?= htmlspecialchars($adviser['fullname']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="space-y-3">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.15em]">Project Type</label>
                                <select name="category" required class="w-full px-6 py-4 rounded-2xl border border-slate-200 bg-white font-medium">
                                    <option value="research">Research</option>
                                    <option value="capstone">Capstone</option>
                                </select>
                            </div>
                            <div class="space-y-3">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.15em]">Target Completion Date</label>
                                <input type="date" name="target_date" required class="w-full px-6 py-4 rounded-2xl border border-slate-200 font-medium">
                            </div>
                            <div class="space-y-3 md:col-span-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-[0.15em]">Abstract / Overview</label>
                                <textarea name="description" rows="4" required class="w-full px-6 py-5 rounded-[2rem] border border-slate-200 font-medium" placeholder="Briefly describe your project goals..."></textarea>
                            </div>
                        </div>
                        <div class="pt-8 flex items-center justify-end gap-4 border-t border-slate-50">
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-10 py-4 rounded-2xl font-bold transition-all flex items-center gap-3">
                                <i data-lucide="send" class="w-5 h-5"></i>
                                Submit Proposal
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 flex flex-col h-[650px]">
                    <div class="p-6 border-b border-slate-50 flex items-center gap-3 bg-slate-50/20">
                        <div class="bg-amber-100 p-2 rounded-xl text-amber-600">
                            <i data-lucide="clock" class="w-5 h-5"></i>
                        </div>
                        <h3 class="font-bold text-slate-800">Project History</h3>
                    </div>

                    <div class="flex-1 overflow-y-auto p-6 space-y-4 history-scroll">
                        <?php if(empty($history)): ?>
                            <div class="flex flex-col items-center justify-center py-20 text-center">
                                <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mb-4">
                                    <i data-lucide="layers" class="w-8 h-8 text-slate-200"></i>
                                </div>
                                <p class="text-xs text-slate-400 font-medium">No previous applications found.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($history as $app): ?>
                                <div class="bg-white border border-slate-100 p-6 rounded-[2rem] shadow-sm bloom-item transition-all hover:border-indigo-200">
                                    <div class="flex justify-between items-start mb-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center">
                                                <i data-lucide="file-text" class="w-5 h-5"></i>
                                            </div>
                                            <div>
                                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">ID: #<?= str_pad($app['id'], 5, '0', STR_PAD_LEFT) ?></p>
                                                <h4 class="text-sm font-bold text-slate-800 line-clamp-1"><?= htmlspecialchars($app['project_title']) ?></h4>
                                            </div>
                                        </div>
                                        <span class="text-[9px] font-black uppercase px-3 py-1 rounded-full <?= $app['status'] === 'approved' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600' ?>">
                                            <?= $app['status'] === 'approved' ? 'Title Approved' : htmlspecialchars($app['status']) ?>
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3 mb-4">
                                        <div class="p-3 bg-slate-50 rounded-xl">
                                            <p class="text-[8px] font-bold text-slate-400 uppercase mb-1">Advisor</p>
                                            <p class="text-[10px] font-bold text-indigo-600 truncate"><?= htmlspecialchars($app['adviser_name']) ?></p>
                                        </div>
                                        <div class="p-3 bg-slate-50 rounded-xl">
                                            <p class="text-[8px] font-bold text-slate-400 uppercase mb-1">Type</p>
                                            <p class="text-[10px] font-bold text-slate-700 capitalize"><?= htmlspecialchars($app['category']) ?></p>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between pt-3 border-t border-slate-50">
                                        <p class="text-[9px] text-slate-400 font-medium">By: <?= htmlspecialchars($app['submitted_by']) ?></p>
                                        <p class="text-[9px] text-slate-400 font-medium"><?= date('M d, Y', strtotime($app['created_at'])) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();

        function showApplicationForm() {
            const completionScreen = document.getElementById('completionScreen');
            const applicationForm = document.getElementById('applicationForm');
            
            if(completionScreen) completionScreen.classList.add('hidden');
            applicationForm.classList.remove('hidden-form');
            applicationForm.scrollIntoView({ behavior: 'smooth' });
        }

        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('status') === 'success') {
                const modal = document.getElementById('successModal');
                const content = document.getElementById('modalContent');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => {
                    content.classList.remove('scale-95', 'opacity-0');
                    content.classList.add('scale-100', 'opacity-100');
                }, 10);
            }
        };
        function closeSuccessModal() { window.location.href = "application.php"; }
    </script>
</body>
</html>