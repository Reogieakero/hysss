<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php?error=unauthorized");
    exit();
}

$admin_name = $_SESSION['admin_name'] ?? "Administrator";

// --- FILTER LOGIC ---
$selected_ay = $_GET['academic_year'] ?? '';
$selected_sem = $_GET['semester'] ?? '';

try {
    // 1. Defined Dropdown Options (As requested)
    $ay_list = ['2023-2024', '2024-2025', '2025-2026'];
    $sem_list = ['1', '2'];

    // Build filter SQL
    $filter_sql_joined = "";
    $params = [];
    if (!empty($selected_ay)) {
        $filter_sql_joined .= " AND pa.academic_year = :ay";
        $params['ay'] = $selected_ay;
    }
    if (!empty($selected_sem)) {
        $filter_sql_joined .= " AND pa.semester = :sem";
        $params['sem'] = $selected_sem;
    }

    // --- STATISTICS QUERIES ---

    // 1. Pending Faculty Accounts (Global)
    $stmt1 = $pdo->query("SELECT COUNT(*) FROM panel_members WHERE status = 'pending'");
    $pending_faculty = $stmt1->fetchColumn();

    // 2. Pending Team Deployments (Filtered)
    $stmt2 = $pdo->prepare("
        SELECT COUNT(DISTINCT pt.id) 
        FROM panel_teams pt
        JOIN team_assignments ta ON pt.id = ta.team_id
        JOIN project_applications pa ON ta.registered_member_id = pa.student_id
        WHERE pt.status = 'pending' $filter_sql_joined
    ");
    $stmt2->execute($params);
    $pending_teams = $stmt2->fetchColumn();

    // 3. Active Panels (Filtered)
    $stmt3 = $pdo->prepare("
        SELECT COUNT(DISTINCT pt.id) 
        FROM panel_teams pt
        JOIN team_assignments ta ON pt.id = ta.team_id
        JOIN project_applications pa ON ta.registered_member_id = pa.student_id
        WHERE pt.status = 'active' $filter_sql_joined
    ");
    $stmt3->execute($params);
    $active_teams = $stmt3->fetchColumn();

    // 4. Total Submissions (Filtered)
    $stmt4 = $pdo->prepare("
        SELECT COUNT(DISTINCT s.id) 
        FROM submissions s
        JOIN project_applications pa ON s.student_id = pa.student_id
        WHERE 1=1 $filter_sql_joined
    ");
    $stmt4->execute($params);
    $total_docs = $stmt4->fetchColumn();

    // 5. Recent System Activities (Filtered)
    $stmtActivities = $pdo->prepare("
        (SELECT 'Instructor' as type, fullname as subject, created_at as time, status FROM panel_members)
        UNION ALL
        (SELECT 'Team Request' as type, pt.team_name as subject, pt.created_at as time, pt.status 
         FROM panel_teams pt 
         JOIN team_assignments ta ON pt.id = ta.team_id
         JOIN project_applications pa ON ta.registered_member_id = pa.student_id
         WHERE 1=1 $filter_sql_joined)
        ORDER BY time DESC
        LIMIT 5
    ");
    $stmtActivities->execute($params);
    $recent_activities = $stmtActivities->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Critical Database Error: " . $e->getMessage());
}

function timeAgo($timestamp) {
    if (!$timestamp) return "N/A";
    $time = strtotime($timestamp);
    $difference = time() - $time;
    if ($difference < 60) return "";
    if ($difference < 3600) return round($difference / 60) . " mins ago";
    if ($difference < 86400) return round($difference / 3600) . " hours ago";
    return date('M d', $time);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Command Center | DocTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F8FAFC; }
    </style>
</head>
<body class="min-h-screen flex">

    <?php include('sidebar.php'); ?>

    <main class="flex-1 ml-50 p-10"> 
        
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-12">
            <div>
                <h1 class="text-4xl font-black tracking-tight text-slate-900 uppercase italic">Admin Command Center</h1>
                <p class="text-slate-500 font-medium mt-1">Viewing records for: <span class="text-indigo-600 font-bold"><?= $selected_ay ?: 'All Years' ?></span> | Sem: <span class="text-indigo-600 font-bold"><?= $selected_sem ?: 'All' ?></span></p>
            </div>
            
            <div class="flex items-center gap-4">
                <form method="GET" class="flex items-center gap-2 bg-white p-2 rounded-2xl border border-slate-100 shadow-sm">
                    <select name="academic_year" class="text-xs font-bold text-slate-600 bg-transparent outline-none px-2 border-r border-slate-100">
                        <option value="">All Academic Years</option>
                        <?php foreach($ay_list as $ay): ?>
                            <option value="<?= htmlspecialchars($ay) ?>" <?= $selected_ay == $ay ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ay) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="semester" class="text-xs font-bold text-slate-600 bg-transparent outline-none px-2">
                        <option value="">All Semesters</option>
                        <?php foreach($sem_list as $sem): ?>
                            <option value="<?= htmlspecialchars($sem) ?>" <?= $selected_sem == $sem ? 'selected' : '' ?>>
                                Semester <?= htmlspecialchars($sem) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="bg-indigo-600 text-white p-2 rounded-xl hover:bg-indigo-700 transition-colors">
                        <i data-lucide="filter" class="w-4 h-4"></i>
                    </button>

                    <?php if(!empty($selected_ay) || !empty($selected_sem)): ?>
                        <a href="dashboard.php" class="text-slate-400 hover:text-rose-500 p-2">
                            <i data-lucide="x-circle" class="w-4 h-4"></i>
                        </a>
                    <?php endif; ?>
                </form>

                <div class="bg-white pl-2 pr-5 py-2 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center text-white">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-indigo-500 uppercase tracking-widest leading-none">Access Level</p>
                        <p class="text-sm font-bold text-slate-700">System Admin</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-12">
            <a href="panel_manage.php" class="bg-white p-8 rounded-[2.5rem] border border-slate-100 shadow-sm hover:shadow-xl hover:shadow-orange-50/50 transition-all group">
                <div class="bg-orange-50 text-orange-600 w-14 h-14 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                    <i data-lucide="user-plus" class="w-7 h-7"></i>
                </div>
                <p class="text-xs font-black text-slate-400 uppercase tracking-[0.15em]">Pending Faculty</p>
                <h3 class="text-4xl font-black text-slate-900 mt-2"><?= $pending_faculty ?></h3>
                <p class="text-[10px] text-orange-600 font-black mt-4 uppercase tracking-widest italic">Awaiting Approval →</p>
            </a>

            <!-- <a href="panel_team_manage.php" class="bg-white p-8 rounded-[2.5rem] border border-slate-100 shadow-sm hover:shadow-xl hover:shadow-indigo-50/50 transition-all group">
                <div class="bg-indigo-50 text-indigo-600 w-14 h-14 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                    <i data-lucide="layers" class="w-7 h-7"></i>
                </div>
                <p class="text-xs font-black text-slate-400 uppercase tracking-[0.15em]">Team Requests</p>
                <h3 class="text-4xl font-black text-slate-900 mt-2"><?= $pending_teams ?></h3>
                <p class="text-[10px] text-indigo-600 font-black mt-4 uppercase tracking-widest italic">Review Deployment →</p>
            </a> -->

            <div class="bg-white p-8 rounded-[2.5rem] border border-slate-100 shadow-sm">
                <div class="bg-emerald-50 text-emerald-600 w-14 h-14 rounded-2xl flex items-center justify-center mb-6">
                    <i data-lucide="check-circle-2" class="w-7 h-7"></i>
                </div>
                <p class="text-xs font-black text-slate-400 uppercase tracking-[0.15em]">Active Panels</p>
                <h3 class="text-4xl font-black text-slate-900 mt-2"><?= $active_teams ?></h3>
                <p class="text-[10px] text-emerald-600 font-black mt-4 uppercase tracking-widest italic">Live Systems</p>
            </div>

            <div class="bg-white p-8 rounded-[2.5rem] border border-slate-100 shadow-sm">
                <div class="bg-blue-50 text-blue-600 w-14 h-14 rounded-2xl flex items-center justify-center mb-6">
                    <i data-lucide="file-text" class="w-7 h-7"></i>
                </div>
                <p class="text-xs font-black text-slate-400 uppercase tracking-[0.15em]">Total Submissions</p>
                <h3 class="text-4xl font-black text-slate-900 mt-2"><?= $total_docs ?></h3>
                <p class="text-[10px] text-blue-600 font-black mt-4 uppercase tracking-widest italic">Period Repository</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 bg-white rounded-[3rem] border border-slate-100 shadow-sm overflow-hidden">
                <div class="p-10 border-b border-slate-50 flex justify-between items-center">
                    <div>
                        <h2 class="text-xl font-black text-slate-900 italic">Recent System Activities</h2>
                        <p class="text-sm text-slate-400 font-medium">Filtered activity log.</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-slate-50/30">
                                <th class="px-10 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Role</th>
                                <th class="px-10 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Name</th>
                                <th class="px-10 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Time</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($recent_activities as $act): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-10 py-6">
                                    <div class="flex items-center gap-3">
                                        <div class="p-2 <?= $act['type'] == 'Instructor' ? 'bg-orange-50 text-orange-500' : 'bg-indigo-50 text-indigo-500' ?> rounded-lg">
                                            <i data-lucide="<?= $act['type'] == 'Instructor' ? 'user' : 'users' ?>" class="w-4 h-4"></i>
                                        </div>
                                        <span class="font-bold text-slate-700 italic"><?= $act['type'] ?></span>
                                    </div>
                                </td>
                                <td class="px-10 py-6 text-slate-600 font-semibold text-sm">
                                    <?= htmlspecialchars($act['subject']) ?>
                                    <span class="ml-2 px-2 py-0.5 rounded text-[10px] uppercase font-black bg-slate-100 text-slate-400"><?= $act['status'] ?></span>
                                </td>
                                <td class="px-10 py-6 text-right">
                                    <p class="text-slate-900 text-xs font-bold">
                                        <?= timeAgo($act['time'] ?? null) ?>
                                    </p>
                                    <p class="text-[10px] text-slate-400 font-medium tracking-tight">
                                        <?= date('M d, Y | h:i A', strtotime($act['time'])) ?>
                                    </p>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($recent_activities)): ?>
                                <tr><td colspan="3" class="px-10 py-10 text-center text-slate-400 font-medium">No activity found for this period.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-4 space-y-8">
                <div class="bg-slate-900 p-10 rounded-[2.5rem] text-white relative overflow-hidden shadow-2xl">
                    <div class="relative z-10">
                        <div class="bg-white/10 w-12 h-12 rounded-2xl flex items-center justify-center mb-6 backdrop-blur-md">
                            <i data-lucide="activity" class="w-6 h-6 text-emerald-400"></i>
                        </div>
                        <h3 class="text-2xl font-black mb-3 italic">System Health</h3>
                        <p class="text-slate-400 text-sm font-medium leading-relaxed mb-8">
                            Database: <span class="text-emerald-400 font-bold uppercase">Connected</span><br>
                            Auth Module: <span class="text-emerald-400 font-bold uppercase">Stable</span>
                        </p>
                        <div class="flex items-center gap-3 bg-white/5 border border-white/10 rounded-2xl p-4">
                            <div class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-emerald-400">Environment Live</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-[2.5rem] p-10 border border-slate-100 shadow-sm">
                    <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-8">Maintenance</h3>
                    <div class="space-y-3">
                        <button onclick="alert('Starting Backup...')" class="w-full flex items-center justify-between p-4 rounded-2xl bg-slate-50 hover:bg-slate-900 hover:text-white group transition-all">
                            <span class="text-sm font-bold">Backup System</span>
                            <i data-lucide="database" class="w-4 h-4 opacity-50 group-hover:opacity-100"></i>
                        </button>
                        <button onclick="alert('Logs Cleared')" class="w-full flex items-center justify-between p-4 rounded-2xl bg-slate-50 hover:bg-rose-600 hover:text-white group transition-all">
                            <span class="text-sm font-bold">Flush Logs</span>
                            <i data-lucide="trash-2" class="w-4 h-4 opacity-50 group-hover:opacity-100"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>