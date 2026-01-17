<?php
session_start();
include('../config/db.php');

// Ensure the student is logged in
if (!isset($_SESSION['student_id'])) { 
    header("Location: ../login.php?error=unauthorized"); 
    exit(); 
}

$student_id = $_SESSION['student_id'];

// --- ACADEMIC FILTER LOGIC ---
// Academic Year is fixed to 2025-2026 based on DB records
$fixed_ay = "2025-2026";
$selected_ay = $_GET['academic_year'] ?? $fixed_ay;
$selected_sem = $_GET['semester'] ?? '1st Semester'; // Default to 1st Semester to show active data

try {
    $params = [$student_id];
    $filter_sql = " AND pa.academic_year = ?";
    $params[] = $selected_ay;

    if (!empty($selected_sem)) {
        $filter_sql .= " AND pa.semester = ?";
        $params[] = $selected_sem;
    }

    // 1. FETCH DATABASE STATISTICS (Filtered by AY/Sem)
    $stats_query = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            SELECT ? AS student_id
            UNION
            SELECT CASE WHEN r.sender_id = gn.student_id THEN r.receiver_id ELSE r.sender_id END
            FROM group_requests r
            JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
            WHERE r.status = 'accepted'
        )
        SELECT 
            COUNT(sub.id) as total_files,
            SUM(CASE WHEN sub.status = 'Approved' THEN 1 ELSE 0 END) as reviewed_count,
            SUM(CASE WHEN sub.status = 'Pending' OR sub.status = 'In Review' THEN 1 ELSE 0 END) as pending_count
        FROM submissions sub
        LEFT JOIN project_applications pa ON sub.application_id = pa.id
        WHERE sub.student_id IN (SELECT student_id FROM group_network) $filter_sql
    ");
    $stats_query->execute($params);
    $stats = $stats_query->fetch(PDO::FETCH_ASSOC);

    // 2. FETCH RECENT ACTIVITY (Filtered by AY/Sem)
    // Joined with project_applications to get the 'category' for the 'Other' column
    $activity_query = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            SELECT ? AS student_id
            UNION
            SELECT CASE WHEN r.sender_id = gn.student_id THEN r.receiver_id ELSE r.sender_id END
            FROM group_requests r
            JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
            WHERE r.status = 'accepted'
        )
        SELECT sub.*, s.fullname as uploader_name, pa.category
        FROM submissions sub
        JOIN students s ON sub.student_id = s.id
        LEFT JOIN project_applications pa ON sub.application_id = pa.id
        WHERE sub.student_id IN (SELECT student_id FROM group_network) $filter_sql
        ORDER BY sub.submitted_at DESC
        LIMIT 5
    ");
    $activity_query->execute($params);
    $recent_activities = $activity_query->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Pro Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-[#F8FAFC] min-h-screen flex">

    <?php include('sidebar.php'); ?>

    <main class="flex-1 ml-64 p-10">
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-10">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Dashboard</h1>
                <p class="text-slate-500 font-medium mt-1">Welcome back, <span class="text-indigo-600"><?php echo htmlspecialchars($_SESSION['student_name']); ?></span>.</p>
            </div>
            
            <div class="flex items-center gap-3">
                <form method="GET" class="flex items-center gap-2 bg-white p-1.5 rounded-xl border border-slate-100 shadow-sm">
                    <select name="academic_year" class="text-xs font-bold text-slate-600 bg-transparent outline-none px-2">
                        <option value="2025-2026" selected>2025-2026</option>
                    </select>
                    <select name="semester" class="text-xs font-bold text-slate-600 bg-transparent outline-none px-2 border-l border-slate-100">
                        <option value="">All Semesters</option>
                        <option value="1st Semester" <?= $selected_sem == '1st Semester' ? 'selected' : '' ?>>1st Semester</option>
                        <option value="2nd Semester" <?= $selected_sem == '2nd Semester' ? 'selected' : '' ?>>2nd Semester</option>
                    </select>
                    <button type="submit" class="bg-slate-900 text-white p-2 rounded-lg hover:bg-indigo-600 transition-all">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    </button>
                </form>
            </div>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 hover:shadow-md transition-all">
                <div class="flex items-center justify-between mb-4">
                    <div class="bg-indigo-50 p-2.5 rounded-xl text-indigo-600"><i data-lucide="folder" class="w-6 h-6"></i></div>
                </div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Group Submissions</p>
                <p class="text-2xl font-black text-slate-800"><?= $stats['total_files'] ?? 0 ?></p>
            </div>

            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 hover:shadow-md transition-all">
                <div class="flex items-center justify-between mb-4">
                    <div class="bg-emerald-50 p-2.5 rounded-xl text-emerald-600"><i data-lucide="check-circle" class="w-6 h-6"></i></div>
                </div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Reviewed Files</p>
                <p class="text-2xl font-black text-slate-800"><?= $stats['reviewed_count'] ?? 0 ?></p>
            </div>

            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 hover:shadow-md transition-all">
                <div class="flex items-center justify-between mb-4">
                    <div class="bg-amber-50 p-2.5 rounded-xl text-amber-600"><i data-lucide="clock" class="w-6 h-6"></i></div>
                </div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Awaiting Feedback</p>
                <p class="text-2xl font-black text-slate-800"><?= $stats['pending_count'] ?? 0 ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
            <div class="xl:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                <div class="p-8 border-b border-slate-50 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Recent Group Activity</h3>
                    <div class="flex items-center gap-4">
                        
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-slate-50/50">
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Document</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Uploader</th>
                                <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Type</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($recent_activities as $activity): ?>
                            <tr>
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-3">
                                        <div class="p-2 bg-slate-50 rounded-lg text-slate-400"><i data-lucide="file-text" class="w-4 h-4"></i></div>
                                        <span class="text-sm font-bold text-slate-700"><?= htmlspecialchars($activity['original_name']) ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-5 text-sm font-medium text-slate-500">
                                    <?= htmlspecialchars($activity['uploader_name']) ?>
                                </td>
                                <td class="px-8 py-5 text-center">
                                    <span class="px-3 py-1 bg-indigo-50 text-indigo-600 rounded-full text-[10px] font-bold uppercase tracking-wide">
                                        <?= htmlspecialchars($activity['category'] ?? 'N/A') ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if (empty($recent_activities)): ?>
                            <tr>
                                <td colspan="3" class="px-8 py-10 text-center text-slate-400 italic text-sm">No recent activity found for this period.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-indigo-900 rounded-[2.5rem] p-8 text-white relative overflow-hidden shadow-xl shadow-indigo-200">
                    <i data-lucide="zap" class="absolute -right-4 -top-4 w-24 h-24 text-indigo-800 opacity-50"></i>
                    <h3 class="text-xl font-bold mb-2 relative z-10">Quick Tip</h3>
                    <p class="text-indigo-100 text-sm leading-relaxed mb-6 relative z-10">You can see detailed feedback from the panel in the Review History section.</p>
                    <a href="student_view_submissions.php" class="bg-white text-indigo-900 px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-widest hover:bg-indigo-50 transition-all inline-block relative z-10">
                        Check Feedback
                    </a>
                </div>

                <div class="bg-white rounded-[2.5rem] p-8 shadow-sm border border-slate-100">
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-6">Shortcuts</h3>
                    <div class="space-y-4">
                        <a href="my_group.php" class="flex items-center gap-4 p-4 rounded-2xl hover:bg-slate-50 group transition-all">
                            <div class="p-2 bg-blue-50 text-blue-500 rounded-xl group-hover:bg-blue-500 group-hover:text-white transition-all"><i data-lucide="users" class="w-5 h-5"></i></div>
                            <span class="text-sm font-bold text-slate-700">Team Management</span>
                        </a>
                        <a href="revised_files.php" class="flex items-center gap-4 p-4 rounded-2xl hover:bg-slate-50 group transition-all">
                            <div class="p-2 bg-rose-50 text-rose-500 rounded-xl group-hover:bg-rose-500 group-hover:text-white transition-all"><i data-lucide="alert-circle" class="w-5 h-5"></i></div>
                            <span class="text-sm font-bold text-slate-700">Needs Revision</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>