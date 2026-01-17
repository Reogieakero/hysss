<?php
// 1. ENABLE ERROR REPORTING
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config/db.php'; 

// 2. SESSION CHECK
if (!isset($_SESSION['panel_id'])) { 
    header("Location: login.php"); 
    exit(); 
}
$panel_id = $_SESSION['panel_id'];

try {
    // 3. FETCH HISTORY DATA
    $sql = "SELECT 
                rh.created_at as review_date,
                rh.status_given,
                rh.remarks,
                s.original_name as file_name,
                s.submission_type,
                st.fullname as uploader_name,
                st.id as uploader_id,
                s.team_id as submission_team_id,
                pt.team_name,
                pt.subject_code
            FROM review_history rh
            JOIN submissions s ON rh.submission_id = s.id
            JOIN students st ON s.student_id = st.id
            LEFT JOIN panel_teams pt ON s.team_id = pt.id
            WHERE rh.panel_id = :panel_id
            ORDER BY rh.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['panel_id' => $panel_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. FETCH GROUPMATES FOR EACH ROW (Recursive Logic)
    foreach ($history as &$row) {
        $group_stmt = $pdo->prepare("
            WITH RECURSIVE group_network AS (
                -- Start with the student who uploaded the file
                SELECT :sid1 AS member_id 
                UNION
                -- Find everyone connected via accepted requests
                SELECT CASE WHEN r.sender_id = gn.member_id THEN r.receiver_id ELSE r.sender_id END
                FROM group_requests r 
                JOIN group_network gn ON (r.sender_id = gn.member_id OR r.receiver_id = gn.member_id)
                WHERE r.status = 'accepted'
            )
            -- Select all names EXCEPT the uploader themselves
            SELECT fullname FROM students 
            WHERE id IN (SELECT member_id FROM group_network) AND id != :sid2
        ");
        $group_stmt->execute(['sid1' => $row['uploader_id'], 'sid2' => $row['uploader_id']]);
        $row['groupmates_list'] = $group_stmt->fetchAll(PDO::FETCH_COLUMN);
    }

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review History | DocTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.02em; }
    </style>
</head>
<body class="bg-[#FBFBFE] flex min-h-screen text-slate-900">
    <?php include 'sidebar.php'; ?>
    
    <main class="flex-1 p-6 lg:p-10 ml-50">
        <header class="mb-10">
            <h1 class="text-3xl font-[800] tracking-tighter text-slate-900 uppercase">Review History</h1>
            <p class="text-sm text-slate-500 font-medium">Tracking evaluated submissions and group feedback.</p>
        </header>

        <div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-sm overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100">
                        <th class="px-6 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Student / Team</th>
                        <th class="px-6 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Submission</th>
                        <th class="px-6 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Decision</th>
                        <th class="px-6 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Feedback</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if (!empty($history)): ?>
                        <?php foreach ($history as $row): ?>
                            <tr class="hover:bg-slate-50/30 transition-colors">
                                <td class="px-6 py-6">
                                    <div class="flex flex-col gap-2">
                                        <div>
                                            <span class="text-[9px] font-black text-indigo-500 uppercase tracking-widest block mb-0.5">Uploader</span>
                                            <span class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($row['uploader_name']) ?></span>
                                            <?php if($row['team_name']): ?>
                                                <span class="block text-[10px] font-medium text-slate-400 italic"><?= htmlspecialchars($row['team_name']) ?></span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if(!empty($row['groupmates_list'])): ?>
                                        <div class="pt-2 mt-1 border-t border-slate-100">
                                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest block mb-1">Groupmates</span>
                                            <div class="flex flex-wrap gap-1">
                                                <?php foreach($row['groupmates_list'] as $mate): ?>
                                                    <span class="text-[9px] font-bold bg-indigo-50 text-indigo-600 px-2 py-0.5 rounded border border-indigo-100/50">
                                                        <?= htmlspecialchars($mate) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td class="px-6 py-6">
                                    <div class="flex items-center gap-3">
                                        <div class="p-2 bg-slate-100 rounded-lg">
                                            <i data-lucide="<?= $row['submission_type'] === 'link' ? 'link' : 'file-text' ?>" class="w-4 h-4 text-slate-500"></i>
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="text-xs font-bold text-slate-700 truncate max-w-[150px]"><?= htmlspecialchars($row['file_name']) ?></span>
                                            <span class="text-[10px] text-slate-400"><?= date('M d, Y', strtotime($row['review_date'])) ?></span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-6">
                                    <?php 
                                        $statusStyle = $row['status_given'] === 'Approved' ? 'bg-emerald-50 text-emerald-600 border-emerald-100' : 'bg-amber-50 text-amber-600 border-amber-100';
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase border <?= $statusStyle ?>">
                                        <?= htmlspecialchars($row['status_given']) ?>
                                    </span>
                                </td>

                                <td class="px-6 py-6">
                                    <div class="bg-slate-50/50 p-3 rounded-xl border border-slate-100 text-xs text-slate-600 italic leading-relaxed max-w-xs">
                                        "<?= htmlspecialchars($row['remarks']) ?>"
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="px-6 py-20 text-center text-slate-400">No review history found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>