<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['panel_id'])) { 
    header("Location: ../login.php?error=unauthorized"); 
    exit(); 
}

$panel_id = $_SESSION['panel_id'];

// --- HANDLE FILTERS ---
// Updated to default to 'All' or use the selected value
$selected_ay = $_GET['ay'] ?? 'All';
$selected_sem = $_GET['sem'] ?? 'All';

// Initialize variables to 0 to prevent "Undefined variable" warnings
$advisor_count = 0;
$panel_count = 0;
$chair_count = 0;
$total_handled = 0;

// --- FETCH PANEL MEMBER INFO ---
try {
    $name_stmt = $pdo->prepare("SELECT fullname FROM panel_members WHERE id = ?");
    $name_stmt->execute([$panel_id]);
    $panel_info = $name_stmt->fetch(PDO::FETCH_ASSOC);
    $display_name = $panel_info['fullname'] ?? 'Panel Member';
} catch (PDOException $e) { $display_name = "Panel Member"; }

// --- DYNAMIC FILTER LOGIC ---
// If 'All' is selected, we use a placeholder that is always true (1=1)
$ay_clause = ($selected_ay === 'All') ? "1=1" : "pa.academic_year = :ay";
$sem_clause = ($selected_sem === 'All') ? "1=1" : "pa.semester = :sem";

// Prepare parameters
$params = ['pid' => $panel_id];
if ($selected_ay !== 'All') $params['ay'] = $selected_ay;
if ($selected_sem !== 'All') $params['sem'] = $selected_sem;

// --- FETCH INSTRUCTOR WORKLOAD ---
try {
    // 1. As Adviser
    $adv_stmt = $pdo->prepare("SELECT COUNT(*) FROM project_applications pa
                               WHERE pa.adviser_id = :pid 
                               AND $ay_clause 
                               AND $sem_clause 
                               AND pa.status != 'rejected'");
    $adv_stmt->execute($params);
    $advisor_count = (int)$adv_stmt->fetchColumn();

    // 2. As Panel Member
    $pan_stmt = $pdo->prepare("SELECT COUNT(*) FROM assigned_panels ap
                               JOIN project_applications pa ON ap.application_id = pa.id
                               WHERE ap.instructor_id = :pid 
                               AND $ay_clause 
                               AND $sem_clause 
                               AND ap.role = 'panel'");
    $pan_stmt->execute($params);
    $panel_count = (int)$pan_stmt->fetchColumn();

    // 3. As Chair
    $chr_stmt = $pdo->prepare("SELECT COUNT(*) FROM assigned_panels ap
                               JOIN project_applications pa ON ap.application_id = pa.id
                               WHERE ap.instructor_id = :pid 
                               AND $ay_clause 
                               AND $sem_clause 
                               AND ap.role = 'chair'");
    $chr_stmt->execute($params);
    $chair_count = (int)$chr_stmt->fetchColumn();

    $total_handled = $advisor_count + $panel_count + $chair_count;
} catch (PDOException $e) { }

// --- FETCH ANNOUNCEMENTS ---
try {
    $ann_stmt = $pdo->query("SELECT title, content, created_at FROM announcements ORDER BY created_at DESC LIMIT 2");
    $announcements = $ann_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $announcements = []; }

// --- FETCH PENDING PROJECTS ---
try {
    $pending_stmt = $pdo->prepare("SELECT pa.project_title, s.fullname as student_name 
                                   FROM project_applications pa 
                                   JOIN students s ON pa.student_id = s.id 
                                   WHERE pa.adviser_id = :pid 
                                   AND pa.status = 'pending' 
                                   AND $ay_clause 
                                   AND $sem_clause
                                   LIMIT 3");
    $pending_stmt->execute($params);
    $pending_projects = $pending_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $pending_projects = []; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Instructor Dashboard | DocTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.02em; }
        .text-micro { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800; }
        .filter-select { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%236366f1'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 0.2rem center; background-size: 0.8rem; }
    </style>
</head>
<body class="bg-[#FBFBFE] flex min-h-screen text-slate-900">
    <?php include 'sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-10">
        <header class="mb-10 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="bg-indigo-100 text-indigo-600 text-[10px] font-black uppercase tracking-widest px-2 py-0.5 rounded-md">Instructor Portal</span>
                </div>
                <h1 class="text-3xl font-[800] tracking-tighter text-slate-900">Welcome, <?= htmlspecialchars($display_name) ?>!</h1>
                <p class="text-slate-500 font-medium italic">Overview for <?= $selected_ay ?> • <?= $selected_sem ?></p>
            </div>
            
            <form method="GET" class="flex items-center gap-3 bg-white p-2 pl-4 rounded-2xl border border-slate-100 shadow-sm">
                <div class="flex flex-col">
                    <label class="text-[9px] font-black text-slate-400 uppercase ml-1">Academic Year</label>
                    <select name="ay" onchange="this.form.submit()" class="filter-select text-xs font-bold text-slate-700 bg-transparent border-none focus:ring-0 cursor-pointer pr-6">
                        <option value="All" <?= $selected_ay == 'All' ? 'selected' : '' ?>>All Years</option>
                        <option value="2024-2025" <?= $selected_ay == '2024-2025' ? 'selected' : '' ?>>2024-2025</option>
                        <option value="2025-2026" <?= $selected_ay == '2025-2026' ? 'selected' : '' ?>>2025-2026</option>
                    </select>
                </div>
                <div class="h-8 w-px bg-slate-100"></div>
                <div class="flex flex-col">
                    <label class="text-[9px] font-black text-slate-400 uppercase ml-1">Semester</label>
                    <select name="sem" onchange="this.form.submit()" class="filter-select text-xs font-bold text-slate-700 bg-transparent border-none focus:ring-0 cursor-pointer pr-6">
                        <option value="All" <?= $selected_sem == 'All' ? 'selected' : '' ?>>All Semesters</option>
                        <option value="1st Semester" <?= $selected_sem == '1st Semester' ? 'selected' : '' ?>>1st Sem</option>
                        <option value="2nd Semester" <?= $selected_sem == '2nd Semester' ? 'selected' : '' ?>>2nd Sem</option>
                    </select>
                </div>
            </form>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
            <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
                <p class="text-micro text-slate-400 mb-1">As Adviser</p>
                <h3 class="text-2xl font-black text-blue-600"><?= $advisor_count ?></h3>
            </div>
            <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
                <p class="text-micro text-slate-400 mb-1">As Panel Member</p>
                <h3 class="text-2xl font-black text-purple-600"><?= $panel_count ?></h3>
            </div>
            <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
                <p class="text-micro text-slate-400 mb-1">As Chair</p>
                <h3 class="text-2xl font-black text-amber-600"><?= $chair_count ?></h3>
            </div>
            <div class="bg-indigo-50 p-6 rounded-[2rem] border border-indigo-100 shadow-sm">
                <p class="text-micro text-indigo-400 mb-1">Total Handled</p>
                <h3 class="text-2xl font-black text-indigo-700"><?= $total_handled ?></h3>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-8">
                <div class="space-y-4">
                    <h3 class="font-bold text-slate-800 flex items-center gap-2">
                        <i data-lucide="megaphone" class="w-5 h-5 text-indigo-600"></i>
                        Latest Announcements
                    </h3>
                    <div class="grid gap-4">
                        <?php foreach($announcements as $ann): ?>
                        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
                            <h4 class="font-bold text-slate-900 mb-1"><?= htmlspecialchars($ann['title']) ?></h4>
                            <p class="text-sm text-slate-500 mb-3"><?= htmlspecialchars($ann['content']) ?></p>
                            <span class="text-[10px] font-black text-indigo-500 uppercase"><?= date('M d, Y', strtotime($ann['created_at'])) ?></span>
                        </div>
                        <?php endforeach; ?>
                        <?php if(empty($announcements)): ?>
                            <div class="bg-white p-10 rounded-[2rem] border border-slate-50 text-center text-slate-400 text-sm italic">No recent announcements.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-sm overflow-hidden">
                    <div class="px-8 py-6 border-b border-slate-50">
                        <h3 class="font-bold text-slate-800">Pending Project Approvals</h3>
                    </div>
                    <div class="divide-y divide-slate-50">
                        <?php foreach($pending_projects as $proj): ?>
                        <div class="px-8 py-5 flex items-center justify-between hover:bg-slate-50 transition-colors">
                            <div>
                                <p class="text-sm font-extrabold text-slate-800"><?= htmlspecialchars($proj['project_title']) ?></p>
                                <p class="text-[10px] text-slate-400 font-bold uppercase">Proponent: <?= htmlspecialchars($proj['student_name']) ?></p>
                            </div>
                            <span class="px-2 py-1 rounded-lg text-[9px] font-black uppercase bg-amber-100 text-amber-600">Pending</span>
                        </div>
                        <?php endforeach; ?>
                        <?php if(empty($pending_projects)): ?>
                            <div class="px-8 py-10 text-center text-slate-400 text-sm italic">No pending applications for this period.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white p-8 rounded-[2.5rem] border border-slate-100 shadow-sm">
                    <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-6">Quick Overview</h4>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-bold text-slate-600">Active Advisories</span>
                            <span class="text-sm font-black text-indigo-600"><?= $advisor_count ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-bold text-slate-600">Semester Tasks</span>
                            <span class="text-sm font-black text-amber-500"><?= count($pending_projects) ?></span>
                        </div>
                    </div>
                </div>

                <div class="bg-indigo-900 rounded-[2.5rem] p-8 text-white relative overflow-hidden shadow-xl shadow-indigo-200">
                    <i data-lucide="check-circle" class="absolute -right-4 -top-4 w-24 h-24 text-indigo-800 opacity-50"></i>
                    <h3 class="text-xl font-bold mb-2 relative z-10">Reviewer Panel</h3>
                    <p class="text-indigo-100 text-sm leading-relaxed mb-6 relative z-10">Access your assigned projects for the current term.</p>
                    <a href="assigned_projects.php" class="bg-white text-indigo-900 px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-widest hover:bg-indigo-50 transition-all inline-block relative z-10">
                        View Assignments
                    </a>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>