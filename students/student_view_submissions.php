<?php
session_start();
include('../config/db.php');

// Ensure user is logged in as student
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

try {
    // FETCH SUBMISSIONS FOR THE ENTIRE GROUP USING RECURSIVE CTE
    // Updated SQL to fetch p.profile_image
    $stmt = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            SELECT ? AS student_id
            UNION
            SELECT CASE WHEN r.sender_id = gn.student_id THEN r.receiver_id ELSE r.sender_id END
            FROM group_requests r
            JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
            WHERE r.status = 'accepted'
        )
        SELECT 
            sub.*, 
            s.fullname as uploader_name,
            (SELECT CONCAT('[', GROUP_CONCAT(
                JSON_OBJECT(
                    'reviewer', p.fullname,
                    'avatar', p.profile_image,
                    'remarks', rh.remarks,
                    'status', rh.status_given,
                    'date', DATE_FORMAT(rh.created_at, '%b %d, %Y %h:%i %p')
                )
                ORDER BY rh.created_at DESC
            ), ']')
            FROM review_history rh 
            JOIN panel_members p ON rh.panel_id = p.id 
            WHERE rh.submission_id = sub.id
            ) as all_panel_remarks
        FROM submissions sub
        JOIN students s ON sub.student_id = s.id
        WHERE sub.student_id IN (SELECT student_id FROM group_network)
        ORDER BY sub.submitted_at DESC
    ");
    $stmt->execute([$student_id]);
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { 
    die("System Error: " . $e->getMessage()); 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>File Remarks | DocTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        .main-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid #e2e8f0;
            border-radius: 2.5rem;
        }

        @keyframes modalEntry {
            from { opacity: 0; transform: scale(0.9) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .modal-content {
            animation: modalEntry 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .remarks-scroll::-webkit-scrollbar { width: 5px; }
        .remarks-scroll::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px; }
        .remarks-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .remarks-scroll::-webkit-scrollbar-thumb:hover { background: #6366f1; }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .timeline-line { position: relative; }
        .timeline-line::before {
            content: '';
            position: absolute;
            left: 31px;
            top: 40px;
            bottom: 40px;
            width: 2px;
            background: #f1f5f9;
        }

        @keyframes latest-pulse {
            0% { box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(99, 102, 241, 0); }
            100% { box-shadow: 0 0 0 0 rgba(99, 102, 241, 0); }
        }
        .pulse-latest { animation: latest-pulse 2s infinite; }
    </style>
</head>
<body class="bg-[#F8FAFC] min-h-screen flex">

    <?php include('sidebar.php'); ?>

    <main class="flex-1 ml-64 p-10 flex flex-col h-screen overflow-hidden">
        
        <header class="mb-8 flex justify-between items-end shrink-0">
            <div>
                <span class="text-indigo-600 font-bold text-xs uppercase tracking-[0.2em]">Group Portal</span>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Review History</h1>
            </div>
            <div class="px-6 py-3 bg-white border border-slate-200 rounded-2xl shadow-sm flex items-center gap-3">
                <div class="p-2 bg-indigo-50 rounded-lg"><i data-lucide="users" class="w-4 h-4 text-indigo-500"></i></div>
                <div>
                    <span class="text-[10px] font-black text-slate-400 uppercase block leading-none mb-1">Group Files</span>
                    <span class="text-lg font-bold text-slate-800 leading-none"><?= count($submissions) ?></span>
                </div>
            </div>
        </header>

        <div class="main-card flex-1 shadow-xl shadow-slate-200/50 overflow-hidden flex flex-col">
            <div class="overflow-y-auto flex-1">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-white/80 sticky top-0 z-10 backdrop-blur-md border-b border-slate-100">
                        <tr>
                            <th class="px-8 py-6 text-[11px] font-bold uppercase text-slate-400 tracking-widest">Document</th>
                            <th class="px-8 py-6 text-[11px] font-bold uppercase text-slate-400 tracking-widest text-center">Status</th>
                            <th class="px-8 py-6 text-[11px] font-bold uppercase text-slate-400 tracking-widest">Panel Feedback</th>
                            <th class="px-8 py-6 text-[11px] font-bold uppercase text-slate-400 tracking-widest text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php foreach ($submissions as $sub): ?>
                        <tr class="hover:bg-slate-50/50 transition-all">
                            <td class="px-8 py-8 align-top">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 flex items-center justify-center bg-indigo-50 rounded-2xl">
                                        <i data-lucide="file-text" class="w-6 h-6 text-indigo-500"></i>
                                    </div>
                                    <div>
                                        <span class="font-bold text-slate-800 text-sm block mb-1"><?= htmlspecialchars($sub['original_name']) ?></span>
                                        <div class="flex items-center gap-2">
                                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest italic">By: <?= htmlspecialchars($sub['uploader_name']) ?></span>
                                            <span class="text-slate-300">•</span>
                                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest italic"><?= date('M d, Y', strtotime($sub['submitted_at'])) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-8 py-8 align-top text-center">
                                <?php if($sub['reviewed_at']): ?>
                                    <span class="px-3 py-1 bg-emerald-50 text-emerald-600 text-[10px] font-bold uppercase rounded-full border border-emerald-100">Reviewed</span>
                                <?php else: ?>
                                    <span class="px-3 py-1 bg-amber-50 text-amber-600 text-[10px] font-bold uppercase rounded-full border border-amber-100">Pending</span>
                                <?php endif; ?>
                            </td>

                            <td class="px-8 py-8 align-top">
                                <?php 
                                    $all_remarks = json_decode($sub['all_panel_remarks'] ?? '[]', true);
                                    if(!empty($all_remarks)): 
                                        $latest_remark = htmlspecialchars($all_remarks[0]['remarks']);
                                ?>
                                    <div class="max-w-xs cursor-pointer group" onclick='openAuditModal(<?= json_encode($all_remarks) ?>)'>
                                        <p class="text-slate-500 text-sm leading-relaxed line-clamp-2 italic mb-1 group-hover:text-indigo-600 transition-colors">"<?= $latest_remark ?>"</p>
                                        <span class="text-[10px] font-black text-indigo-600 uppercase tracking-widest flex items-center gap-1">
                                            <i data-lucide="clock-rewind" class="w-3 h-3"></i> View Latest & History
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-slate-300 text-xs italic">Awaiting feedback...</span>
                                <?php endif; ?>
                            </td>

                            <td class="px-8 py-8 text-right align-top">
                                <a href="<?= ($sub['submission_type'] === 'link') ? $sub['link_url'] : '../students/submissions/'.$sub['file_name'] ?>" 
                                   target="_blank"
                                   class="p-3 bg-white border border-slate-200 text-slate-600 rounded-xl inline-block hover:bg-slate-900 hover:text-white transition-all shadow-sm">
                                    <i data-lucide="external-link" class="w-4 h-4"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="remarkModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-6">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeShortModal()"></div>
        
        <div class="modal-content relative w-full max-w-xl bg-white rounded-[2.5rem] shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
            <div class="px-10 pt-10 flex justify-between items-center shrink-0">
                <div>
                    <h3 class="text-xl font-extrabold text-slate-900">Review Timeline</h3>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-1">Most recent activity at the top</p>
                </div>
                <button onclick="closeShortModal()" class="w-10 h-10 flex items-center justify-center bg-slate-50 hover:bg-rose-50 hover:text-rose-500 rounded-full transition-all">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div id="modalTimelineArea" class="p-10 space-y-2 overflow-y-auto remarks-scroll flex-1 timeline-line">
                </div>

            <div class="px-10 pb-10 shrink-0">
                <button onclick="closeShortModal()" class="w-full mt-2 py-4 bg-slate-900 text-white rounded-2xl font-bold text-xs uppercase tracking-widest hover:bg-indigo-600 transition-all shadow-lg">
                    Close Details
                </button>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function openAuditModal(remarksList) {
            const modal = document.getElementById('remarkModal');
            const timelineArea = document.getElementById('modalTimelineArea');
            
            timelineArea.innerHTML = '';

            remarksList.forEach((item, index) => {
                const isLatest = index === 0;
                const statusColor = item.status === 'Approved' ? 'bg-emerald-500' : 'bg-rose-500';
                const nodeClass = isLatest ? 'border-indigo-500 pulse-latest ring-4 ring-indigo-50' : 'border-slate-200';
                
                // Construct path to panel member uploads folder
                const avatarUrl = `../panel_member/uploads/${item.avatar}`;

                const card = `
                <div class="relative pl-16 pb-12 last:pb-0">
                    <div class="absolute left-4 top-0 w-10 h-10 rounded-full bg-white border-2 ${nodeClass} overflow-hidden z-10 flex items-center justify-center">
                        <img src="${avatarUrl}" class="w-full h-full object-cover" onerror="this.src='../assets/img/default_avatar.png'">
                    </div>

                    <div class="flex flex-col gap-3">
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-black text-slate-800 uppercase tracking-tight">${item.reviewer}</span>
                                ${isLatest ? '<span class="px-2 py-0.5 bg-indigo-600 text-white text-[8px] font-black uppercase rounded shadow-sm">Latest Remarks</span>' : ''}
                            </div>
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest italic">${item.date}</span>
                        </div>

                        <div class="bg-indigo-50/30 rounded-[2rem] p-6 border border-indigo-100/50 relative shadow-sm">
                            <div class="absolute -top-2.5 left-6 px-3 py-0.5 ${statusColor} text-white text-[8px] font-black uppercase tracking-widest rounded-full shadow-md">
                                ${item.status}
                            </div>
                            <div class="text-slate-600 leading-relaxed text-sm font-medium italic">
                                "${item.remarks}"
                            </div>
                        </div>
                    </div>
                </div>
                `;
                timelineArea.innerHTML += card;
            });

            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            lucide.createIcons();
        }

        function closeShortModal() {
            const modal = document.getElementById('remarkModal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }
    </script>
</body>
</html>