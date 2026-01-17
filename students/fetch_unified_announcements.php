<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$student_id = $_SESSION['student_id'];
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchParam = "%$search%";

try {
    $query = "
        (SELECT id, title, content, created_at, NULL as author_name, NULL as author_img, 'admin' as source, 'all' as target_audience
         FROM admin_announcements 
         WHERE title LIKE :s1 OR content LIKE :s2)
        UNION ALL
        (SELECT a.id, a.title, a.content, a.created_at, pm.fullname as author_name, pm.profile_image as author_img, 'faculty' as source, a.target_audience
         FROM announcements a
         LEFT JOIN panel_members pm ON a.author_id = pm.id
         LEFT JOIN project_applications pa ON a.author_id = pa.adviser_id AND pa.student_id = :sid1
         WHERE (a.title LIKE :s3 OR a.content LIKE :s4)
           AND (a.target_audience IN ('all', 'students') OR (a.target_audience = 'advised_students' AND pa.student_id = :sid2)))
        ORDER BY created_at DESC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([
        's1' => $searchParam, 's2' => $searchParam, 
        's3' => $searchParam, 's4' => $searchParam,
        'sid1' => $student_id, 'sid2' => $student_id
    ]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($results)) {
        echo '<div class="bg-white rounded-[3rem] p-20 text-center shadow-sm"><p class="text-slate-400 font-bold">No results found.</p></div>';
        exit;
    }

    foreach ($results as $ann) {
        $sourceTag = ($ann['source'] === 'admin') 
            ? '<div class="flex items-center gap-2 bg-slate-900 text-white px-4 py-1.5 rounded-full shadow-lg"><i data-lucide="shield-check" class="w-3 h-3 text-emerald-400"></i><span class="text-[10px] font-black uppercase">Official Admin</span></div>'
            : '<div class="flex items-center gap-2 bg-emerald-50 text-emerald-600 px-4 py-1.5 rounded-full border border-emerald-100"><i data-lucide="users" class="w-3 h-3"></i><span class="text-[10px] font-black uppercase">Faculty Post</span></div>';

        $avatar = ($ann['source'] === 'admin')
            ? '<div class="w-full h-full bg-slate-800 flex items-center justify-center"><i data-lucide="user-cog" class="w-8 h-8 text-emerald-400"></i></div>'
            : '<div class="w-full h-full bg-emerald-900 flex items-center justify-center text-white text-2xl font-black">'.strtoupper(substr($ann['author_name'] ?? 'F', 0, 1)).'</div>';

        echo "
        <article class='bg-white rounded-[2.5rem] border border-slate-100 p-10 shadow-sm relative group hover:shadow-xl transition-all'>
            <div class='absolute top-6 right-8'>$sourceTag</div>
            <div class='flex gap-8 items-start'>
                <div class='shrink-0'><div class='w-16 h-16 rounded-2xl overflow-hidden shadow-lg'>$avatar</div></div>
                <div class='flex-1'>
                    <div class='flex items-center gap-2 mb-2'>
                        <span class='text-xs font-bold text-slate-900'>".htmlspecialchars($ann['author_name'] ?? 'System Administrator')."</span>
                        <span class='text-[10px] text-slate-400 font-bold'>".date('M d, Y', strtotime($ann['created_at']))."</span>
                    </div>
                    <h2 class='text-2xl font-black text-slate-900 mb-4 uppercase italic'>".htmlspecialchars($ann['title'])."</h2>
                    <p class='text-slate-600'>".nl2br(htmlspecialchars($ann['content']))."</p>
                </div>
            </div>
        </article>";
    }
} catch (PDOException $e) { echo "Error fetching data."; }