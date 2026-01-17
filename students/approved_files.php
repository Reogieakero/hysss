<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

try {
    // 1. FETCH FILES + ADVISER DATA
    // UPDATED: Changed profile_pic to profile_image to match your database schema
    $stmt = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            SELECT ? AS member_id
            UNION
            SELECT CASE WHEN r.sender_id = gn.member_id THEN r.receiver_id ELSE r.sender_id END
            FROM group_requests r
            JOIN group_network gn ON (r.sender_id = gn.member_id OR r.receiver_id = gn.member_id)
            WHERE r.status = 'accepted'
        )
        SELECT 
            sub.*, 
            s.fullname as uploader_name,
            s.id as uploader_id,
            s.profile_image as uploader_pic, 
            pt.team_name,
            pt.id as team_id,
            adv.fullname as adviser_name,
            adv.profile_image as adviser_pic,
            ((SELECT COUNT(*) FROM team_assignments WHERE team_id = pt.id) - 1) as required_approvals,
            (SELECT COUNT(DISTINCT panel_id) FROM review_history 
             WHERE submission_id = sub.id AND status_given = 'Approved') as current_approvals
        FROM submissions sub
        JOIN students s ON sub.student_id = s.id
        JOIN panel_teams pt ON sub.team_id = pt.id
        LEFT JOIN project_applications pa ON (pa.student_id = sub.student_id OR pa.student_id IN (SELECT member_id FROM group_network))
        LEFT JOIN panel_members adv ON pa.adviser_id = adv.id
        WHERE sub.student_id IN (SELECT member_id FROM group_network)
        GROUP BY sub.id
        HAVING current_approvals >= required_approvals AND required_approvals > 0
        ORDER BY sub.submitted_at DESC
    ");
    $stmt->execute([$student_id]);
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($files as &$file) {
        // Fetch Group Mates
        $group_stmt = $pdo->prepare("
            WITH RECURSIVE mates AS (
                SELECT ? AS member_id 
                UNION
                SELECT CASE WHEN r.sender_id = m.member_id THEN r.receiver_id ELSE r.sender_id END
                FROM group_requests r 
                JOIN mates m ON (r.sender_id = m.member_id OR r.receiver_id = m.member_id)
                WHERE r.status = 'accepted'
            )
            SELECT id, fullname, profile_image FROM students WHERE id IN (SELECT member_id FROM mates) AND id != ?
        ");
        $group_stmt->execute([$file['uploader_id'], $file['uploader_id']]);
        $file['group_mates'] = $group_stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch Chairperson
        $chair_stmt = $pdo->prepare("
            SELECT pm.fullname, pm.profile_image FROM panel_members pm
            JOIN team_assignments ta ON pm.id = ta.registered_member_id
            WHERE ta.team_id = ?
            ORDER BY ta.id ASC LIMIT 1
        ");
        $chair_stmt->execute([$file['team_id']]);
        $chair_data = $chair_stmt->fetch();
        $file['chairperson'] = $chair_data['fullname'] ?? 'System Assigned';
        $file['chair_pic'] = $chair_data['profile_image'] ?? null;

        // Fetch Panelists
        $panel_stmt = $pdo->prepare("
            SELECT pm.fullname, pm.profile_image FROM panel_members pm
            JOIN team_assignments ta ON pm.id = ta.registered_member_id
            WHERE ta.team_id = ? AND pm.fullname != ?
        ");
        $panel_stmt->execute([$file['team_id'], $file['chairperson']]);
        $file['panel_details'] = $panel_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

/**
 * Helper to render Avatar
 */
function renderAvatar($path, $type = 'student') {
    // Paths updated based on common project structure
    $folder = ($type === 'student') ? '../students/uploads/' : '../panel_member/uploads/';
    
    // Check if the file exists and is not just the default placeholder string
    if ($path && $path !== 'default_avatar.png' && file_exists($folder . $path)) {
        return '<img src="'.$folder.$path.'" class="w-8 h-8 rounded-full object-cover border border-slate-200 shadow-sm">';
    }
    
    // Fallback Icon
    return '<div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center border border-slate-200">
                <i data-lucide="user" class="w-4 h-4 text-slate-400"></i>
            </div>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verified Archive | StudentHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F8FAFC; }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.8); z-index: 100; padding: 40px; }
        .modal.active { display: flex; flex-direction: column; }
    </style>
</head>
<body class="flex min-h-screen">

<?php include('sidebar.php'); ?>

<div id="previewModal" class="modal">
    <div class="flex justify-between items-center mb-4 text-white">
        <h3 id="modalTitle" class="font-bold uppercase tracking-widest text-base">Document Preview</h3>
        <button onclick="closePreview()" class="p-2 hover:bg-white/10 rounded-full transition-all">
            <i data-lucide="x" class="w-8 h-8"></i>
        </button>
    </div>
    <iframe id="previewFrame" class="w-full h-full rounded-[2rem] bg-white" src=""></iframe>
</div>

<main class="flex-1 ml-64 p-12">
    <header class="mb-12">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></div>
            <span class="text-xs font-bold text-slate-400 uppercase tracking-[0.2em]">Validated Repository</span>
        </div>
        <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight">Approved Files</h1>
    </header>

    <div class="space-y-10">
        <?php if (empty($files)): ?>
            <div class="text-center py-20 bg-white rounded-[3rem] border border-dashed border-slate-300">
                <i data-lucide="folder-open" class="w-12 h-12 text-slate-300 mx-auto mb-4"></i>
                <p class="text-slate-500 font-medium">No fully approved documents found for your group yet.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($files as $file): 
            $filePath = ($file['submission_type'] === 'link') ? $file['link_url'] : '../students/submissions/'.$file['file_name'];
        ?>
        <div class="bg-white rounded-[3rem] border border-slate-100 shadow-2xl shadow-slate-200/60 overflow-hidden">
            <div class="bg-slate-900 p-10 text-white flex justify-between items-center">
                <div class="flex items-center gap-6">
                    <div class="w-16 h-16 bg-emerald-500 rounded-2xl flex items-center justify-center shadow-xl">
                        <i data-lucide="file-check" class="w-8 h-8 text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold tracking-tight mb-1"><?= htmlspecialchars($file['original_name']) ?></h2>
                        <span class="text-xs text-emerald-400 font-bold uppercase tracking-widest"><?= $file['team_name'] ?></span>
                    </div>
                </div>
                <button onclick="openPreview('<?= $filePath ?>', '<?= htmlspecialchars($file['original_name']) ?>')" 
                        class="px-8 py-4 bg-emerald-500 hover:bg-emerald-400 text-slate-900 rounded-2xl font-bold text-xs uppercase tracking-widest transition-all shadow-lg active:scale-95 flex items-center gap-3">
                    <i data-lucide="eye" class="w-5 h-5"></i> View Online
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 divide-x divide-slate-100">
                <div class="p-8">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-6">Project Group</span>
                    <div class="space-y-4 border-l-2 border-indigo-100 ml-1 pl-6">
                        <div class="flex items-center gap-3">
                            <?= renderAvatar($file['uploader_pic'], 'student') ?>
                            <span class="text-[12px] font-medium text-slate-700"><?= htmlspecialchars($file['uploader_name']) ?></span>
                        </div>
                        <?php foreach ($file['group_mates'] as $mate): ?>
                            <div class="flex items-center gap-3">
                                <?= renderAvatar($mate['profile_image'], 'student') ?>
                                <span class="text-[12px] font-medium text-slate-600"><?= htmlspecialchars($mate['fullname']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="p-8 bg-slate-50/20">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-6">Research Adviser</span>
                    <div class="flex items-center gap-3 mb-2">
                        <?= renderAvatar($file['adviser_pic'], 'panel') ?>
                        <span class="text-sm font-bold text-slate-900"><?= htmlspecialchars($file['adviser_name'] ?: 'None') ?></span>
                    </div>
                    <span class="text-[9px] font-bold text-indigo-500 uppercase tracking-[0.2em] block mt-2 ml-11">Technical Guidance</span>
                </div>

                <div class="p-8 bg-slate-50/40">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-6">Approved By Panel</span>
                    <div class="space-y-4 border-l-2 border-emerald-100 ml-1 pl-6">
                        <?php foreach ($file['panel_details'] as $panel): ?>
                            <div class="flex items-center gap-3">
                                <?= renderAvatar($panel['profile_image'], 'panel') ?>
                                <span class="text-[12px] font-semibold text-slate-800 uppercase tracking-tight"><?= htmlspecialchars($panel['fullname']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="p-8">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block mb-6">Chairperson</span>
                    <div class="flex items-center gap-3 mb-2">
                        <?= renderAvatar($file['chair_pic'], 'panel') ?>
                        <span class="text-sm font-bold text-slate-900"><?= htmlspecialchars($file['chairperson']) ?></span>
                    </div>
                    <span class="text-[9px] font-bold text-indigo-500 uppercase tracking-[0.2em] block mt-2 ml-11">Validation Authority</span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<script>
    lucide.createIcons();
    function openPreview(url, title) {
        const frame = document.getElementById('previewFrame');
        document.getElementById('modalTitle').innerText = title;
        frame.src = url;
        document.getElementById('previewModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    function closePreview() {
        document.getElementById('previewModal').classList.remove('active');
        document.getElementById('previewFrame').src = '';
        document.body.style.overflow = 'auto';
    }
</script>
</body>
</html>