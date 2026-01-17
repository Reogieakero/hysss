<?php
// sidebar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

$current_page = basename($_SERVER['PHP_SELF']);
$panel_id = $_SESSION['panel_id'] ?? 0;

/**
 * --- NOTIFICATION LOGIC ---
 */

// 1. Count Pending Student Files (Submissions you haven't reviewed yet)
$stmt_files = $pdo->prepare("
    SELECT COUNT(DISTINCT s.id) 
    FROM submissions s
    JOIN project_applications pa ON s.application_id = pa.id
    LEFT JOIN assigned_panels ap ON pa.id = ap.application_id
    WHERE (ap.instructor_id = ? OR pa.adviser_id = ?)
    AND s.id NOT IN (SELECT submission_id FROM review_history WHERE panel_id = ?)
");
$stmt_files->execute([$panel_id, $panel_id, $panel_id]);
$unread_files = $stmt_files->fetchColumn();

// 2. Count Pending Team Applications
$stmt_teams = $pdo->prepare("
    SELECT COUNT(*) 
    FROM project_applications pa
    LEFT JOIN assigned_panels ap ON pa.id = ap.application_id
    WHERE (ap.instructor_id = ? OR pa.adviser_id = ?)
    AND pa.status = 'pending'
");
$stmt_teams->execute([$panel_id, $panel_id]);
$pending_teams = $stmt_teams->fetchColumn();

// 3. Count Students Handled 
$stmt_students = $pdo->prepare("
    SELECT (
        SELECT COUNT(DISTINCT pa.student_id) 
        FROM project_applications pa
        LEFT JOIN assigned_panels ap ON pa.id = ap.application_id
        WHERE (ap.instructor_id = ? OR pa.adviser_id = ?) AND pa.status = 'approved'
    ) + (
        SELECT COUNT(DISTINCT ta.registered_member_id)
        FROM team_assignments ta
        JOIN project_applications pa ON ta.team_id = pa.id
        LEFT JOIN assigned_panels ap ON pa.id = ap.application_id
        WHERE (ap.instructor_id = ? OR pa.adviser_id = ?) AND pa.status = 'approved'
    )
");
$stmt_students->execute([$panel_id, $panel_id, $panel_id, $panel_id]);
$students_handled_count = $stmt_students->fetchColumn();


// Profile data
$profile_name = $_SESSION['panel_name'] ?? 'Panel Member';
$profile_img_path = !empty($_SESSION['panel_profile_image']) ? 'uploads/' . $_SESSION['panel_profile_image'] : '';
$default_img = 'https://ui-avatars.com/api/?name=' . urlencode($profile_name) . '&background=6366f1&color=fff';
$display_img = (!empty($profile_img_path) && file_exists($profile_img_path)) ? $profile_img_path : $default_img;
?>

<style>
    /* Hide scrollbar for Chrome, Safari and Opera */
    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }
    /* Hide scrollbar for IE, Edge and Firefox */
    .no-scrollbar {
        -ms-overflow-style: none;  /* IE and Edge */
        scrollbar-width: none;  /* Firefox */
    }
</style>

<aside class="w-64 bg-indigo-900 text-white h-screen flex flex-col shadow-2xl fixed left-0 top-0 z-50 overflow-hidden">
    <div class="flex-none p-8 pb-4">
        <div class="flex items-center gap-3 mb-6">
            <div class="bg-white/10 p-2 rounded-xl border border-white/20">
                <i data-lucide="shield-check" class="w-6 h-6 text-indigo-300"></i>
            </div>
            <span class="text-xl font-black tracking-tighter uppercase">DocTrack</span>
        </div>

        <a href="panel_profile.php" class="group block bg-indigo-800/50 rounded-[2rem] p-4 border border-indigo-700/50 flex flex-col items-center text-center transition-all hover:bg-indigo-700/60">
            <div class="relative mb-3">
                <img src="<?php echo $display_img; ?>" alt="Profile" class="w-16 h-16 rounded-2xl object-cover ring-4 ring-indigo-500/30 group-hover:ring-indigo-400 transition-all">
                <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-indigo-900 rounded-full"></div>
            </div>
            <h3 class="font-bold text-sm truncate w-full"><?php echo htmlspecialchars($profile_name); ?></h3>
        </a>
    </div>

    <nav class="flex-1 px-4 py-2 space-y-2 overflow-y-auto no-scrollbar">
        <a href="dashboard.php" class="flex items-center justify-between px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'dashboard.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <div class="flex items-center gap-4">
                <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                <span>Dashboard</span>
            </div>
        </a>

        <a href="announcements.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'announcements.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="megaphone" class="w-5 h-5"></i>
            <span>Announcements</span>
        </a>

        <a href="student_files.php" class="flex items-center justify-between px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'student_files.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <div class="flex items-center gap-4">
                <i data-lucide="folder-open" class="w-5 h-5"></i>
                <span>Student Files</span>
            </div>
            <?php if ($unread_files > 0): ?>
                <span class="bg-rose-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full ring-4 ring-indigo-900/50"><?php echo $unread_files; ?></span>
            <?php endif; ?>
        </a>

        <a href="my_team.php" class="flex items-center justify-between px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'my_team.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <div class="flex items-center gap-4">
                <i data-lucide="users" class="w-5 h-5"></i>
                <span>My Team</span>
            </div>
            <?php if ($pending_teams > 0): ?>
                <span class="bg-amber-500 text-indigo-900 text-[10px] font-black px-2 py-0.5 rounded-full ring-4 ring-indigo-900/50"><?php echo $pending_teams; ?></span>
            <?php endif; ?>
        </a>

        <a href="handled_students.php" class="flex items-center justify-between px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'handled_students.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <div class="flex items-center gap-4">
                <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                <span>Students Handled</span>
            </div>
            <?php if ($students_handled_count > 0): ?>
                <span class="bg-indigo-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full ring-4 ring-indigo-900/50"><?php echo $students_handled_count; ?></span>
            <?php endif; ?>
        </a>

        <a href="review_history.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'review_history.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="history" class="w-5 h-5"></i>
            <span>Review History</span>
        </a>

        <a href="archive.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'archive.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="archive" class="w-5 h-5"></i>
            <span>Archive</span>
        </a>
    </nav>

    <div class="flex-none p-6 border-t border-indigo-800/50">
        <a href="logout.php" class="flex items-center gap-4 px-6 py-4 rounded-2xl bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white transition-all font-bold">
            <i data-lucide="log-out" class="w-5 h-5"></i>
            <span>Sign Out</span>
        </a>
    </div>
</aside>
<div class="w-64 flex-shrink-0"></div>