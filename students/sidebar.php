<?php
// sidebar.php - Sidebar with live profile fetching and notification reset
$current_page = basename($_SERVER['PHP_SELF']);
$student_id = $_SESSION['student_id'] ?? 0;

/** * 1. RESET NOTIFICATIONS ON CLICK * This part detects the page and resets the relevant count in the DB */
if (isset($pdo) && $student_id > 0) {
    try {
        if ($current_page == 'group_requests.php') {
            // Example: Mark requests as 'seen' (you may need a 'is_read' column)
            $pdo->prepare("UPDATE group_requests SET is_seen = 1 WHERE receiver_id = ?")->execute([$student_id]);
        } elseif ($current_page == 'announcements.php') {
            // Example: Update the student's last viewed announcement time
            $pdo->prepare("UPDATE students SET last_announcement_view = NOW() WHERE id = ?")->execute([$student_id]);
        } elseif ($current_page == 'assigned_panel.php') {
            // Example: Reset tracking notifications
            $pdo->prepare("UPDATE document_logs SET is_read = 1 WHERE student_id = ?")->execute([$student_id]);
        }
    } catch (PDOException $e) { /* handle error */ }
}

/** * 2. FETCH LIVE PROFILE & NOTIFICATION COUNTS */
$display_name = $_SESSION['student_name'] ?? 'Student';
$profile_image = $_SESSION['profile_image'] ?? '';

$counts = [
    'requests' => 0,
    'announcements' => 0,
    'tracking' => 0,
    'application' => 0
];

if (isset($pdo)) {
    try {
        // Fetch Pending Group Requests (only count unseen)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM group_requests WHERE receiver_id = ? AND status = 'pending' AND is_seen = 0");
        $stmt->execute([$student_id]);
        $counts['requests'] = $stmt->fetchColumn();

        // Fetch Unread Announcements (count newer than student's last view)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM announcements WHERE created_at > (SELECT last_announcement_view FROM students WHERE id = ?)");
        $stmt->execute([$student_id]);
        $counts['announcements'] = $stmt->fetchColumn();

        // Fetch Document Tracking Notifications
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM document_logs WHERE student_id = ? AND is_read = 0");
        $stmt->execute([$student_id]);
        $counts['tracking'] = $stmt->fetchColumn();

        // Fetch Latest Profile Data
        $stmt = $pdo->prepare("SELECT fullname, profile_image FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        $user_data = $stmt->fetch();
        if ($user_data) {
            $display_name = $user_data['fullname'];
            $profile_image = $user_data['profile_image'];
        }
    } catch (PDOException $e) { }
}

/** * Helper function to render the badge UI */
function renderBadge($count, $colorClass = "bg-amber-500 text-emerald-950") {
    if ($count > 0) {
        echo '<span class="'.$colorClass.' text-[10px] font-bold px-2 py-0.5 rounded-full shadow-sm ml-auto">' . $count . '</span>';
    }
}
?>

<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<aside class="w-64 bg-emerald-900 text-white flex flex-col shadow-xl fixed h-screen z-50 overflow-hidden">
    <div class="p-6 pb-2">
        <h2 class="text-2xl font-bold mb-8 flex items-center gap-2">
            <i data-lucide="graduation-cap"></i> StudentHub
        </h2>

        <div class="mb-4 p-4 bg-emerald-800/50 rounded-xl border border-emerald-700/50">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-emerald-100 text-emerald-700 flex items-center justify-center rounded-full font-bold shadow-sm overflow-hidden shrink-0">
                    <?php 
                        $img_path = "uploads/" . $profile_image;
                        if (!empty($profile_image) && file_exists($img_path)): ?>
                            <img src="<?php echo $img_path; ?>?v=<?php echo time(); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <span class="text-xl"><?php echo strtoupper(substr($display_name, 0, 1)); ?></span>
                        <?php endif; ?>
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-bold truncate text-white"><?php echo htmlspecialchars($display_name); ?></p>
                    <p class="text-[10px] text-emerald-300 uppercase tracking-wider font-semibold">
                        ID: <?php echo htmlspecialchars($student_id); ?>
                    </p>
                </div>
            </div>
            <a href="profile.php" class="mt-4 flex items-center justify-center gap-2 text-xs bg-emerald-700 hover:bg-emerald-600 py-2.5 rounded-lg transition-colors <?php echo ($current_page == 'profile.php') ? 'ring-2 ring-emerald-400' : ''; ?>">
                <i data-lucide="user" class="w-3 h-3"></i> Profile Settings
            </a>
        </div>
    </div>
    
    <nav class="flex-1 px-6 space-y-1 overflow-y-auto no-scrollbar">
        <p class="text-[10px] font-black uppercase tracking-widest text-emerald-500 px-3 mb-2 mt-4">Main Menu</p>
        
        <a href="dashboard.php" class="flex items-center gap-3 p-3 rounded-lg transition-all <?php echo ($current_page == 'dashboard.php') ? 'bg-emerald-800' : 'text-emerald-100 hover:bg-emerald-800/50 hover:text-white'; ?>">
            <i data-lucide="layout-dashboard" class="w-5 h-5"></i> 
            <span>Dashboard</span>
        </a>

        <a href="announcements.php" class="flex items-center justify-between p-3 rounded-lg transition-all <?php echo ($current_page == 'announcements.php') ? 'bg-emerald-800 text-white' : 'text-emerald-100 hover:bg-emerald-800/50 hover:text-white'; ?>">
            <div class="flex items-center gap-3">
                <i data-lucide="megaphone" class="w-5 h-5"></i> 
                <span>Announcements</span>
            </div>
            <?php renderBadge($counts['announcements'], "bg-emerald-500 text-white"); ?>
        </a>

        <a href="my_group.php" class="flex items-center gap-3 p-3 rounded-lg transition-all <?php echo ($current_page == 'my_group.php') ? 'bg-emerald-800 text-white' : 'text-emerald-100 hover:bg-emerald-800/50 hover:text-white'; ?>">
            <i data-lucide="users-round" class="w-5 h-5"></i> 
            <span>My Group</span>
        </a>

        <a href="group_requests.php" class="flex items-center justify-between p-3 rounded-lg transition-all <?php echo ($current_page == 'group_requests.php') ? 'bg-emerald-800 text-white' : 'text-emerald-100 hover:bg-emerald-800/50 hover:text-white'; ?>">
            <div class="flex items-center gap-3">
                <i data-lucide="user-plus" class="w-5 h-5"></i> 
                <span class="font-medium">Group Requests</span>
            </div>
            <?php renderBadge($counts['requests']); ?>
        </a>

        <div class="pt-4 pb-2">
            <p class="text-[10px] font-black uppercase tracking-widest text-emerald-500 px-3 mb-2">Research Details</p>
        </div>

        <a href="assigned_panel.php" class="flex items-center justify-between p-3 rounded-lg transition-all <?php echo ($current_page == 'assigned_panel.php') ? 'bg-emerald-800 text-white shadow-md' : 'text-emerald-100 hover:bg-emerald-800/50 hover:text-white'; ?>">
            <div class="flex items-center gap-3">
                <i data-lucide="shield-check" class="w-5 h-5 text-emerald-400"></i> 
                <span class="font-medium">Document Tracking</span>
            </div>
            <?php renderBadge($counts['tracking'], "bg-emerald-400 text-emerald-950"); ?>
        </a>

        <div class="pt-4 pb-2">
            <p class="text-[10px] font-black uppercase tracking-widest text-emerald-500 px-3 mb-2">Submissions</p>
        </div>

        <a href="application.php" class="flex items-center justify-between p-3 rounded-lg transition-all <?php echo ($current_page == 'application.php') ? 'bg-emerald-800 text-white' : 'text-emerald-100 hover:bg-emerald-800/50 hover:text-white'; ?>">
            <div class="flex items-center gap-3">
                <i data-lucide="file-text" class="w-5 h-5"></i> 
                <span>Application</span>
            </div>
            <?php renderBadge($counts['application'], "bg-emerald-500 text-white"); ?>
        </a>
    </nav>

    <div class="border-t border-emerald-800 p-6">
        <a href="logout.php" class="flex items-center gap-3 p-3 text-emerald-300 hover:text-white hover:bg-red-900/20 rounded-lg transition-all">
            <i data-lucide="log-out" class="w-5 h-5"></i> 
            <span>Logout</span>
        </a>
    </div>
</aside>