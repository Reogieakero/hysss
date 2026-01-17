<?php
// sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);

// User session data
$profile_name = $_SESSION['panel_name'] ?? 'Panel Member';
$profile_img_path = !empty($_SESSION['panel_profile_image']) ? 'uploads/' . $_SESSION['panel_profile_image'] : '';
$default_img = 'https://ui-avatars.com/api/?name=' . urlencode($profile_name) . '&background=6366f1&color=fff';

$display_img = (!empty($profile_img_path) && file_exists($profile_img_path)) ? $profile_img_path : $default_img;
?>

<aside class="w-64 bg-indigo-900 text-white h-screen flex flex-col shadow-2xl transition-all duration-300 fixed left-0 top-0 overflow-hidden z-50">
    <div class="p-8">
        <div class="flex items-center gap-3">
            <div class="bg-white/10 p-2 rounded-xl border border-white/20">
                <i data-lucide="shield-check" class="w-6 h-6 text-indigo-300"></i>
            </div>
            <span class="text-xl font-black tracking-tighter">DocTrack <span class="text-indigo-400 text-xs uppercase">Panel</span></span>
        </div>
    </div>

    <div class="px-6 py-4 mb-6">
        <a href="panel_profile.php" class="group block bg-indigo-800/50 rounded-[2rem] p-4 border border-indigo-700/50 flex flex-col items-center text-center transition-all hover:bg-indigo-700/60">
            <div class="relative mb-3">
                <img src="<?php echo $display_img; ?>" alt="Profile" class="w-16 h-16 rounded-2xl object-cover ring-4 ring-indigo-500/30 group-hover:ring-indigo-400 transition-all">
                <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-indigo-900 rounded-full"></div>
            </div>
            <h3 class="font-bold text-sm truncate w-full"><?php echo htmlspecialchars($profile_name); ?></h3>
            <span class="text-[10px] text-indigo-300 uppercase font-black tracking-widest">Faculty Reviewer</span>
        </a>
    </div>

    <nav class="flex-1 px-4 space-y-2">
        <a href="dashboard.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'dashboard.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
            <span>Dashboard</span>
        </a>

        <a href="create_team.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'create_team.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="user-plus" class="w-5 h-5"></i>
            <span>Create a Panel Team</span>
        </a>

        <a href="my_team.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'my_team.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="users" class="w-5 h-5"></i>
            <span>My Team</span>
        </a>

        <a href="review_history.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'review_history.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="history" class="w-5 h-5"></i>
            <span>Review History</span>
        </a>

        <a href="archive.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'archive.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="archive" class="w-5 h-5"></i>
            <span>Archive</span>
        </a>
        
        <a href="student_files.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'student_files.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="folder-open" class="w-5 h-5"></i>
            <span>Student Files</span>
        </a>

        <a href="panel_profile.php" class="flex items-center gap-4 px-4 py-4 rounded-2xl transition-all <?php echo $current_page == 'panel_profile.php' ? 'bg-white text-indigo-900 font-bold' : 'hover:bg-indigo-800 text-indigo-100'; ?>">
            <i data-lucide="settings" class="w-5 h-5"></i>
            <span>Profile Settings</span>
        </a>
    </nav>

    <div class="p-6">
        <a href="logout.php" class="flex items-center gap-4 px-6 py-4 rounded-2xl bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white transition-all font-bold">
            <i data-lucide="log-out" class="w-5 h-5"></i>
            <span>Sign Out</span>
        </a>
    </div>
</aside>

<div class="w-64 flex-shrink-0"></div>