<?php 
$current_page = basename($_SERVER['PHP_SELF']); 

// Fetch Notification Counts
// 1. Pending Student Project Applications
$stmt = $pdo->query("SELECT COUNT(*) FROM project_applications WHERE status = 'pending'");
$pending_applications = $stmt->fetchColumn();

// 2. Pending Faculty Account Approvals
$stmt = $pdo->query("SELECT COUNT(*) FROM panel_members WHERE status = 'pending'");
$pending_panels = $stmt->fetchColumn();

// Logic for announcement count is no longer needed for display
?>

<aside class="w-72 bg-indigo-900 h-screen sticky top-0 text-white shadow-xl flex flex-col overflow-hidden">
    
    <div class="p-8 border-b border-indigo-800 flex-shrink-0">
        <h2 class="text-2xl font-bold tracking-tight flex items-center gap-2">
            <i class="fas fa-file-shield text-indigo-400"></i> DocTrack <span class="text-indigo-400">Pro</span>
        </h2>
    </div>

    <nav class="p-6 space-y-2 flex-grow overflow-y-auto">
        <a href="dashboard.php" class="flex items-center gap-3 py-3 px-4 rounded-lg transition-colors <?= ($current_page == 'dashboard.php') ? 'bg-indigo-800' : 'hover:bg-indigo-800/50' ?>">
            <i class="fas fa-chart-line w-5 text-indigo-300"></i> Dashboard
        </a>

        <a href="announcements.php" class="flex items-center gap-3 py-3 px-4 rounded-lg transition-colors <?= ($current_page == 'announcements.php') ? 'bg-indigo-800' : 'hover:bg-indigo-800/50' ?>">
            <i class="fas fa-bullhorn w-5 text-indigo-300"></i> Announcements
        </a>

        <div class="pt-4 pb-2 ml-4 text-[10px] font-black uppercase tracking-widest text-indigo-500">Approvals</div>

        <a href="student_applications.php" class="flex items-center justify-between py-3 px-4 rounded-lg transition-colors <?= ($current_page == 'student_applications.php') ? 'bg-indigo-800' : 'hover:bg-indigo-800/50' ?>">
            <div class="flex items-center gap-3">
                <i class="fas fa-file-signature w-5 text-indigo-300"></i> Student Applications
            </div>
            <?php if ($pending_applications > 0): ?>
                <span class="bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full shadow-sm animate-pulse">
                    <?= $pending_applications ?>
                </span>
            <?php endif; ?>
        </a>

        <a href="panel_manage.php" class="flex items-center justify-between py-3 px-4 rounded-lg transition-colors <?= ($current_page == 'panel_manage.php') ? 'bg-indigo-800' : 'hover:bg-indigo-800/50' ?>">
            <div class="flex items-center gap-3">
                <i class="fas fa-user-check w-5 text-indigo-300"></i> Panel Accounts
            </div>
            <?php if ($pending_panels > 0): ?>
                <span class="bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full shadow-sm">
                    <?= $pending_panels ?>
                </span>
            <?php endif; ?>
        </a>

        <a href="instructors_handled.php" class="flex items-center gap-3 py-3 px-4 rounded-lg transition-colors <?= ($current_page == 'instructors_handled.php') ? 'bg-indigo-800' : 'hover:bg-indigo-800/50' ?>">
            <i class="fas fa-chalkboard-user w-5 text-indigo-300"></i> Instructors Handled
        </a>
    </nav>

    <div class="p-6 border-t border-indigo-800 flex-shrink-0">
        <a href="logout.php" class="text-red-400 hover:text-white transition-all flex items-center gap-3 font-medium px-4">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>