<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

try {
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
            s.fullname as uploader,
            pt.team_name,
            ((SELECT COUNT(*) FROM team_assignments WHERE team_id = sub.team_id) - 1) as required_approvals,
            (SELECT COUNT(DISTINCT panel_id) FROM review_history 
             WHERE submission_id = sub.id AND status_given = 'Approved') as current_approvals,
            (SELECT COUNT(*) FROM review_history 
             WHERE submission_id = sub.id AND status_given = 'Revised') as revision_requests
        FROM submissions sub
        JOIN students s ON sub.student_id = s.id
        JOIN panel_teams pt ON sub.team_id = pt.id
        WHERE sub.student_id IN (SELECT member_id FROM group_network)
        HAVING (current_approvals < required_approvals OR revision_requests > 0 OR required_approvals <= 0)
        ORDER BY sub.submitted_at DESC
    ");
    $stmt->execute([$student_id]);
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pending Revisions | StudentHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F8FAFC; }
        .progress-bar-bg { background: #E2E8F0; height: 10px; border-radius: 10px; overflow: hidden; position: relative; }
        .progress-bar-fill { height: 100%; background: linear-gradient(90deg, #6366f1, #10b981); transition: width 1.5s cubic-bezier(0.65, 0, 0.35, 1); }
        .progress-bar-fill.revised { background: linear-gradient(90deg, #f43f5e, #fb923c); }
        .card-exit { opacity: 0; transform: scale(0.9) translateY(20px); transition: all 0.5s ease; }
    </style>
</head>
<body class="flex min-h-screen">
    <?php include('sidebar.php'); ?>
    
    <main class="flex-1 ml-64 p-12">
        <header class="mb-12">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-3 h-3 rounded-full bg-amber-500 animate-pulse"></div>
                <span class="text-xs font-bold text-slate-400 uppercase tracking-[0.2em]">Live Revision Tracker</span>
            </div>
            <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight">Pending Revisions</h1>
        </header>

        <div id="tracker-container" class="grid grid-cols-1 xl:grid-cols-2 gap-8">
            <?php foreach ($files as $file): 
                $is_revised = ($file['revision_requests'] > 0);
                $step = $is_revised ? 75 : (($file['current_approvals'] > 0) ? 75 : 50);
                if ($file['current_approvals'] == 0 && !$is_revised) $step = 25;
            ?>
                <div id="file-card-<?= $file['id'] ?>" class="bg-white p-10 rounded-[3rem] shadow-xl shadow-slate-200/50 border border-slate-100 relative overflow-hidden group">
                    <div class="absolute top-0 left-0 w-full px-10 pt-8">
                         <div class="progress-bar-bg">
                            <div id="bar-<?= $file['id'] ?>" class="progress-bar-fill <?= $is_revised ? 'revised' : '' ?>" style="width: <?= $step ?>%"></div>
                        </div>
                    </div>

                    <div class="flex justify-between items-start mb-10 mt-6">
                        <div class="flex items-center gap-6">
                            <div id="icon-bg-<?= $file['id'] ?>" class="p-5 <?= $is_revised ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600' ?> rounded-[1.5rem] shadow-inner">
                                <i id="icon-<?= $file['id'] ?>" data-lucide="<?= $is_revised ? 'refresh-cw' : 'clock' ?>" class="w-10 h-10"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-slate-800 mb-1"><?= htmlspecialchars($file['original_name']) ?></h3>
                                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest"><?= $file['team_name'] ?></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span id="text-<?= $file['id'] ?>" class="text-3xl font-black <?= $is_revised ? 'text-rose-600' : 'text-slate-900' ?>"><?= $step ?>%</span>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-[0.2em]">Completion</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-8">
                        <div class="bg-slate-50 p-5 rounded-2xl border border-slate-100">
                            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">Panel Approvals</p>
                            <div class="flex items-end gap-2">
                                <span id="approvals-<?= $file['id'] ?>" class="text-xl font-bold text-slate-800"><?= $file['current_approvals'] ?></span>
                                <span class="text-sm font-bold text-slate-400 mb-1">/ <?= $file['required_approvals'] ?></span>
                            </div>
                        </div>
                        <div class="bg-slate-50 p-5 rounded-2xl border border-slate-100">
                            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">Current Status</p>
                            <div id="status-badge-<?= $file['id'] ?>">
                                <?php if ($is_revised): ?>
                                    <span class="text-sm font-bold text-rose-600 uppercase tracking-tight flex items-center gap-1">
                                        <i data-lucide="alert-circle" class="w-4 h-4"></i> Revision Requested
                                    </span>
                                <?php else: ?>
                                    <span class="text-sm font-bold text-amber-600 uppercase tracking-tight">Processing...</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <a href="student_view_submissions.php" class="flex-1 py-4 bg-slate-900 text-white rounded-2xl flex items-center justify-center gap-3 font-bold text-xs uppercase tracking-widest transition-all hover:bg-indigo-600 active:scale-95">
                            <i data-lucide="message-square" class="w-4 h-4"></i> View Remarks
                        </a>
                        <a href="submit_project.php" class="flex-1 py-4 border-2 <?= $is_revised ? 'border-rose-500 text-rose-600 hover:bg-rose-50' : 'border-amber-500 text-amber-600 hover:bg-amber-50' ?> rounded-2xl flex items-center justify-center gap-3 font-bold text-xs uppercase tracking-widest transition-all active:scale-95">
                            <i data-lucide="upload-cloud" class="w-4 h-4"></i> Update File
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>

            <div id="empty-state" class="<?= !empty($files) ? 'hidden' : '' ?> col-span-full py-32 bg-white rounded-[3rem] border-2 border-dashed border-slate-200 flex flex-col items-center justify-center text-center">
                <div class="w-24 h-24 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center mb-6">
                    <i data-lucide="check-circle-2" class="w-12 h-12"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-800">No Revisions Needed</h3>
                <p class="text-slate-500 mt-2">All your documents are either fully approved or haven't been reviewed yet.</p>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();

        // REAL-TIME UPDATER FUNCTION
        async function refreshTracker() {
            try {
                const response = await fetch('get_revision_data.php');
                const files = await response.json();

                // IDs of files currently visible in the browser
                const visibleIds = Array.from(document.querySelectorAll('[id^="file-card-"]'))
                                       .map(el => el.id.split('-')[2]);

                files.forEach(file => {
                    const card = document.getElementById(`file-card-${file.id}`);
                    const isRevised = file.revision_requests > 0;
                    const isFullyApproved = (file.required_approvals > 0 && file.current_approvals >= file.required_approvals);

                    // 1. DYNAMIC REMOVAL: If card exists but is now 100% approved
                    if (card && isFullyApproved) {
                        card.classList.add('card-exit');
                        setTimeout(() => {
                            card.remove();
                            // If no cards left, show the empty state
                            if (document.querySelectorAll('[id^="file-card-"]').length === 0) {
                                document.getElementById('empty-state').classList.remove('hidden');
                            }
                        }, 500);
                        return;
                    }

                    // 2. DYNAMIC UPDATING: Update details of existing cards
                    if (card) {
                        let step = isRevised ? 75 : (file.current_approvals > 0 ? 75 : 50);
                        if (file.current_approvals == 0 && !isRevised) step = 25;

                        // Update Bar
                        const bar = document.getElementById(`bar-${file.id}`);
                        bar.style.width = step + '%';
                        isRevised ? bar.classList.add('revised') : bar.classList.remove('revised');

                        // Update Icon and Colors
                        const iconBg = document.getElementById(`icon-bg-${file.id}`);
                        const icon = document.getElementById(`icon-${file.id}`);
                        iconBg.className = `p-5 ${isRevised ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600'} rounded-[1.5rem] shadow-inner`;
                        icon.setAttribute('data-lucide', isRevised ? 'refresh-cw' : 'clock');

                        // Update Percentage Text
                        const text = document.getElementById(`text-${file.id}`);
                        text.innerText = step + '%';
                        isRevised ? text.classList.add('text-rose-600') : text.classList.remove('text-rose-600');

                        // Update Approvals Count
                        document.getElementById(`approvals-${file.id}`).innerText = file.current_approvals;

                        // Update Status Badge
                        document.getElementById(`status-badge-${file.id}`).innerHTML = isRevised 
                            ? `<span class="text-sm font-bold text-rose-600 uppercase tracking-tight flex items-center gap-1"><i data-lucide="alert-circle" class="w-4 h-4"></i> Revision Requested</span>`
                            : `<span class="text-sm font-bold text-amber-600 uppercase tracking-tight">Processing...</span>`;
                    }
                });

                lucide.createIcons(); // Refresh icons for changed elements
            } catch (err) { console.error("Update failed:", err); }
        }

        // Run every 3 seconds
        setInterval(refreshTracker, 3000);
    </script>
</body>
</html>