<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

// MARK AS SEEN: This clears the sidebar notification count immediately
$_SESSION['announcements_seen'] = true;

if (!isset($_SESSION['panel_id'])) {
    header("Location: ../login.php");
    exit();
}

$panel_id = $_SESSION['panel_id'];
$success_msg = "";

// 1. CHECK IF LOGGED IN INSTRUCTOR IS AN ADVISER
$checkAdviser = $pdo->prepare("SELECT COUNT(*) FROM project_applications WHERE adviser_id = ?");
$checkAdviser->execute([$panel_id]);
$isAdviser = $checkAdviser->fetchColumn() > 0;

// 2. HANDLE NEW ANNOUNCEMENT POSTING (Strictly for Advisers)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_announcement']) && $isAdviser) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $audience = 'advised_students'; // Hardcoded: No choice for audience

    if (!empty($title) && !empty($content)) {
        $insertStmt = $pdo->prepare("INSERT INTO announcements (title, content, author_id, target_audience) VALUES (?, ?, ?, ?)");
        if ($insertStmt->execute([$title, $content, $panel_id, $audience])) {
            $success_msg = "Announcement posted to your advisees!";
        }
    }
}

try {
    // Initial load: Fetch Admin posts and the Instructor's own advisory posts
    $query = "
        (SELECT 
            id, title, content, created_at, 
            'Official Admin' as author_label, 
            'admin_style' as badge_type 
         FROM admin_announcements)
        UNION ALL
        (SELECT 
            id, title, content, created_at, 
            'My Advisory Post' as author_label,
            'personal_style' as badge_type
         FROM announcements 
         WHERE author_id = :id1)
        ORDER BY created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute(['id1' => $panel_id]);
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Bulletin | DocTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F8FAFC; }
    </style>
</head>
<body class="min-h-screen flex">
    <?php include('sidebar.php'); ?>

    <main class="flex-1 p-12">
        <header class="mb-12 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    <div class="p-2 bg-indigo-100 text-indigo-600 rounded-lg"><i data-lucide="megaphone" class="w-5 h-5"></i></div>
                    <span class="text-[10px] font-black uppercase tracking-[0.2em] text-indigo-600">Newsfeed</span>
                </div>
                <h1 class="text-4xl font-black text-slate-900 tracking-tight italic uppercase">Latest <span class="text-indigo-600">Updates</span></h1>
            </div>

            <div class="flex items-center gap-4">
                <?php if($isAdviser): ?>
                <button onclick="toggleModal()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-4 rounded-2xl font-bold flex items-center gap-2 shadow-lg shadow-indigo-200 transition-all">
                    <i data-lucide="plus-circle" class="w-5 h-5"></i>
                    Post to Advisees
                </button>
                <?php endif; ?>
                <div class="relative w-full md:w-80">
                    <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"></i>
                    <input type="text" id="realTimeSearch" placeholder="Search announcements..." 
                        class="w-full pl-12 pr-4 py-4 bg-white border border-slate-200 rounded-2xl focus:outline-none focus:ring-4 focus:ring-indigo-500/10 transition-all font-medium text-slate-600 shadow-sm">
                </div>
            </div>
        </header>

        <?php if($success_msg): ?>
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-100 text-emerald-600 rounded-2xl font-bold text-sm flex items-center gap-3">
                <i data-lucide="check-circle" class="w-5 h-5"></i> <?= $success_msg ?>
            </div>
        <?php endif; ?>

        <div id="announcementContainer" class="max-w-4xl space-y-6">
            <?php if (empty($announcements)): ?>
                <div class="bg-white p-12 rounded-[2.5rem] border border-dashed border-slate-200 text-center">
                    <p class="text-slate-400 font-bold uppercase tracking-widest text-sm">No announcements found.</p>
                </div>
            <?php else: ?>
                <?php foreach ($announcements as $ann): ?>
                    <article class="bg-white rounded-[2.5rem] border border-slate-100 p-8 shadow-sm relative group hover:shadow-xl transition-all duration-300">
                        <div class="absolute top-6 right-8">
                            <div class="flex items-center gap-2 <?= $ann['badge_type'] === 'admin_style' ? 'bg-slate-900 text-white' : 'bg-indigo-50 text-indigo-600' ?> px-4 py-1.5 rounded-full shadow-sm border <?= $ann['badge_type'] === 'admin_style' ? '' : 'border-indigo-100' ?>">
                                <i data-lucide="<?= $ann['badge_type'] === 'admin_style' ? 'shield-check' : 'star' ?>" class="w-3 h-3 <?= $ann['badge_type'] === 'admin_style' ? 'text-emerald-400' : '' ?>"></i>
                                <span class="text-[10px] font-black uppercase tracking-widest"><?= htmlspecialchars($ann['author_label']) ?></span>
                            </div>
                        </div>

                        <div class="flex-1">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-tighter"><?= date('M d, Y • h:i A', strtotime($ann['created_at'])) ?></span>
                            <h2 class="text-2xl font-black text-slate-900 mt-2 mb-4 uppercase italic leading-tight"><?= htmlspecialchars($ann['title']) ?></h2>
                            <p class="text-slate-600 leading-relaxed font-medium"><?= nl2br(htmlspecialchars($ann['content'])) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <div id="postModal" class="hidden fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-[2.5rem] w-full max-w-lg p-10 shadow-2xl" id="modalContent">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-2xl font-black text-slate-900 uppercase italic">Adviser <span class="text-indigo-600">Post</span></h3>
                <button onclick="toggleModal()" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-6 h-6"></i></button>
            </div>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-6">Posting to: <span class="text-indigo-600">All your advisees</span></p>
            
            <form method="POST" class="space-y-6">
                <input type="text" name="title" required placeholder="Announcement Title" class="w-full px-6 py-4 bg-slate-50 border border-slate-100 rounded-2xl focus:outline-none focus:ring-4 focus:ring-indigo-500/10 font-bold text-slate-700">
                <textarea name="content" rows="5" required placeholder="Type your message to students..." class="w-full px-6 py-4 bg-slate-50 border border-slate-100 rounded-2xl focus:outline-none focus:ring-4 focus:ring-indigo-500/10 font-medium text-slate-600"></textarea>
                <button type="submit" name="post_announcement" class="w-full bg-slate-900 text-white py-5 rounded-2xl font-black uppercase tracking-widest hover:bg-indigo-600 transition-all shadow-xl">Post Announcement</button>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
        function toggleModal() {
            const modal = document.getElementById('postModal');
            modal.classList.toggle('hidden');
        }
    </script>
</body>
</html>