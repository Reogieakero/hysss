<?php
require_once __DIR__ . '/../config/db.php';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM admin_announcements WHERE title LIKE ? OR content LIKE ? ORDER BY created_at DESC");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM admin_announcements ORDER BY created_at DESC");
}

$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($announcements)) {
    echo '<div class="p-20 text-center"><p class="text-gray-400 font-bold uppercase text-xs">No matching admin posts</p></div>';
} else {
    foreach ($announcements as $row) {
        echo "
        <div class='p-8 hover:bg-gray-50/50 transition-colors'>
            <div class='flex justify-between items-start mb-2'>
                <h3 class='text-lg font-extrabold text-gray-900'>".htmlspecialchars($row['title'])."</h3>
                <div class='text-right'>
                    <p class='text-[10px] font-black text-indigo-600'>".date('F d, Y', strtotime($row['created_at']))."</p>
                </div>
            </div>
            <p class='text-gray-600'>".nl2br(htmlspecialchars($row['content']))."</p>
        </div>";
    }
}