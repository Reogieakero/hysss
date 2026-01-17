<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: ../login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

try {
    $query = "
        (SELECT 
            id, title, content, created_at, 
            NULL as author_name, 
            'admin' as source, 
            0 as is_adviser
         FROM admin_announcements)
        
        UNION ALL
        
        (SELECT 
            a.id, a.title, a.content, a.created_at, 
            pm.fullname as author_name, 
            'faculty' as source, 
            CASE WHEN pa.adviser_id IS NOT NULL THEN 1 ELSE 0 END as is_adviser
         FROM announcements a
         INNER JOIN panel_members pm ON a.author_id = pm.id
         LEFT JOIN project_applications pa ON a.author_id = pa.adviser_id AND pa.student_id = :sid
         WHERE a.target_audience IN ('all', 'students') 
            OR pa.adviser_id IS NOT NULL)
            
        ORDER BY created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute(['sid' => $student_id]);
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
    <title>Announcements | StudentHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F8FAFC; }
    </style>
</head>
<body class="min-h-screen flex">
    <?php include('sidebar.php'); ?>

    <main class="flex-1 ml-64 p-12">
        <header class="mb-12 flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    <div class="p-2 bg-emerald-100 text-emerald-600 rounded-lg"><i data-lucide="bell-ring" class="w-5 h-5"></i></div>
                    <span class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-600">Unified Newsfeed</span>
                </div>
                <h1 class="text-4xl font-black text-slate-900 tracking-tight italic uppercase">Latest <span class="text-emerald-600">Updates</span></h1>
            </div>

            <div class="relative w-full md:w-96">
                <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 w-5 h-5"></i>
                <input type="text" id="studentSearch" placeholder="Search announcements..." 
                       class="w-full pl-12 pr-4 py-4 bg-white border border-slate-200 rounded-3xl focus:outline-none focus:ring-4 focus:ring-emerald-500/10 focus:border-emerald-500 font-semibold shadow-sm transition-all">
            </div>
        </header>

        <div id="newsfeedContainer" class="max-w-4xl space-y-8">
            <?php if (empty($announcements)): ?>
                <div class="bg-white p-20 rounded-[3rem] border-2 border-dashed border-slate-200 text-center">
                    <p class="text-slate-400 font-bold uppercase tracking-widest text-sm">No announcements available.</p>
                </div>
            <?php else: ?>
                <?php foreach ($announcements as $ann): ?>
                    <article class="announcement-card bg-white rounded-[2.5rem] border border-slate-100 p-10 shadow-sm relative group hover:shadow-xl transition-all duration-300">
                        <div class="absolute top-6 right-8">
                            <?php if ($ann['is_adviser'] == 1): ?>
                                <div class="flex items-center gap-2 bg-indigo-600 text-white px-4 py-1.5 rounded-full shadow-lg">
                                    <i data-lucide="star" class="w-3 h-3 text-indigo-200"></i>
                                    <span class="text-[10px] font-black uppercase tracking-widest">Your Adviser</span>
                                </div>
                            <?php elseif ($ann['source'] === 'admin'): ?>
                                <div class="flex items-center gap-2 bg-slate-900 text-white px-4 py-1.5 rounded-full shadow-lg">
                                    <i data-lucide="shield-check" class="w-3 h-3 text-emerald-400"></i>
                                    <span class="text-[10px] font-black uppercase tracking-widest">Official Admin</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex gap-8 items-start">
                            <div class="shrink-0">
                                <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white text-2xl font-black shadow-lg <?= $ann['source'] === 'admin' ? 'bg-slate-800' : 'bg-indigo-900' ?>">
                                    <?= strtoupper(substr($ann['author_name'] ?? 'A', 0, 1)) ?>
                                </div>
                            </div>
                            <div class="flex-1 pt-1">
                                <div class="flex flex-col mb-2">
                                    <span class="text-xs font-bold text-slate-900"><?= htmlspecialchars($ann['author_name'] ?? 'System Administrator') ?></span>
                                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-tighter flex items-center gap-1 mt-0.5">
                                        <i data-lucide="clock" class="w-3 h-3"></i>
                                        <?= date('M d, Y', strtotime($ann['created_at'])) ?> at <?= date('h:i A', strtotime($ann['created_at'])) ?>
                                    </span>
                                </div>
                                <h2 class="announcement-title text-2xl font-black text-slate-900 mb-4 uppercase italic"><?= htmlspecialchars($ann['title']) ?></h2>
                                <p class="announcement-content text-slate-600 leading-relaxed font-medium"><?= nl2br(htmlspecialchars($ann['content'])) ?></p>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <script>
        lucide.createIcons();

        document.getElementById('studentSearch').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const cards = document.querySelectorAll('.announcement-card');
            
            cards.forEach(card => {
                const title = card.querySelector('.announcement-title').textContent.toLowerCase();
                const content = card.querySelector('.announcement-content').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || content.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>