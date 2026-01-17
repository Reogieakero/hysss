<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$admin_id = $_SESSION['admin_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['post_announcement'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    if (!empty($title) && !empty($content)) {
        // Now inserts into admin_announcements table
        $stmt = $pdo->prepare("INSERT INTO admin_announcements (title, content, admin_id) VALUES (?, ?, ?)");
        if ($stmt->execute([$title, $content, $admin_id])) {
            $message = "Announcement published successfully!";
        }
    }
}

$announcements = $pdo->query("SELECT * FROM admin_announcements ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Announcements | DocTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
    </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
    <?php include('sidebar.php'); ?>
    <main class="flex-1 p-12 max-h-screen overflow-hidden flex flex-col">
        <header class="mb-10 flex flex-col md:flex-row md:items-center justify-between gap-4 flex-shrink-0">
            <div>
                <h1 class="text-3xl font-black text-gray-900">General Announcements</h1>
                <p class="text-gray-500 font-medium">Manage updates in the Admin Table.</p>
            </div>
            <div class="relative w-full md:w-80">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" id="realTimeSearch" placeholder="Search admin posts..." 
                       class="w-full pl-12 pr-4 py-3 bg-white border border-gray-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-indigo-500 font-semibold shadow-sm transition-all">
            </div>
        </header>

        <?php if ($message): ?>
            <div class="mb-6 p-4 bg-indigo-100 border-l-4 border-indigo-600 text-indigo-700 font-bold rounded-r-lg flex items-center shadow-sm flex-shrink-0">
                <i class="fas fa-bullhorn mr-3"></i> <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 flex-grow overflow-hidden">
            <div class="lg:col-span-1">
                <div class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100">
                    <h2 class="text-xl font-bold mb-6 flex items-center gap-2">
                        <i class="fas fa-plus-circle text-indigo-600"></i> Create New
                    </h2>
                    <form action="" method="POST" class="space-y-6">
                        <div>
                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest block mb-2 ml-1">Title</label>
                            <input type="text" name="title" required class="w-full px-5 py-4 bg-gray-50 border border-gray-100 rounded-2xl focus:outline-none focus:ring-2 focus:ring-indigo-500 font-semibold">
                        </div>
                        <div>
                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest block mb-2 ml-1">Message</label>
                            <textarea name="content" rows="6" required class="w-full px-5 py-4 bg-gray-50 border border-gray-100 rounded-2xl focus:outline-none focus:ring-2 focus:ring-indigo-500 font-semibold"></textarea>
                        </div>
                        <button type="submit" name="post_announcement" class="w-full py-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl font-black uppercase tracking-widest transition-all shadow-xl shadow-indigo-100">
                            Broadcast Now
                        </button>
                    </form>
                </div>
            </div>

            <div class="lg:col-span-2 flex flex-col overflow-hidden">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 flex flex-col h-full max-h-[calc(100vh-250px)]">
                    <div class="p-6 border-b border-gray-50 bg-gray-50/30 flex justify-between items-center">
                        <h2 class="font-bold text-gray-800">Admin History Log</h2>
                    </div>
                    <div id="announcementContainer" class="divide-y divide-gray-50 overflow-y-auto custom-scrollbar flex-grow">
                        <?php foreach ($announcements as $row): ?>
                        <div class="p-8 hover:bg-gray-50/50 transition-colors">
                            <div class="flex justify-between items-start mb-2">
                                <h3 class="text-lg font-extrabold text-gray-900"><?= htmlspecialchars($row['title']) ?></h3>
                                <div class="text-right flex-shrink-0">
                                    <p class="text-[10px] font-black text-indigo-600 uppercase tracking-tighter"><?= date('F d, Y', strtotime($row['created_at'])) ?></p>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase"><?= date('h:i A', strtotime($row['created_at'])) ?></p>
                                </div>
                            </div>
                            <p class="text-gray-600 leading-relaxed font-medium"><?= nl2br(htmlspecialchars($row['content'])) ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.getElementById('realTimeSearch').addEventListener('input', function(e) {
            const query = e.target.value;
            fetch('fetch_announcements.php?search=' + encodeURIComponent(query))
                .then(response => response.text())
                .then(data => { document.getElementById('announcementContainer').innerHTML = data; });
        });
    </script>
</body>
</html>