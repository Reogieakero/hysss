<?php
session_start();
require_once '../config/db.php'; 

if (!isset($_SESSION['panel_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

/**
 * UPDATED PRO LOGIC: 
 * Fetches projects where unique committee members have 'Approved' 
 * at any point in the project history (Application-based persistence).
 */
$sql = "SELECT 
            pa.id as application_id,
            pa.project_title,
            pa.category,
            pa.student_id as leader_id,
            s.file_name,
            s.submitted_at,
            stu.fullname as leader_name,
            -- Total Required = Count of Panelists + 1 Adviser
            ((SELECT COUNT(*) FROM assigned_panels WHERE application_id = pa.id) + 1) as total_required,
            -- Count unique panel_ids that have given an 'Approved' status for this project group
            (
                SELECT COUNT(DISTINCT rh.panel_id) 
                FROM review_history rh
                JOIN submissions sub ON rh.submission_id = sub.id
                WHERE sub.student_id = pa.student_id 
                AND rh.status_given = 'Approved'
            ) as total_approved
        FROM project_applications pa
        JOIN submissions s ON s.student_id = pa.student_id
        JOIN students stu ON pa.student_id = stu.id
        WHERE s.id = (
            SELECT id FROM submissions 
            WHERE student_id = pa.student_id 
            ORDER BY submitted_at DESC LIMIT 1
        )
        HAVING total_approved >= total_required AND total_required > 0
        ORDER BY s.submitted_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$archived_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Archive | DocTrack Professional</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.025em; }
        
        .glass-overlay {
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }

        .project-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .project-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.05), 0 8px 10px -6px rgb(0 0 0 / 0.05);
        }
    </style>
</head>
<body class="bg-[#F8FAFC] flex min-h-screen text-slate-900">
    <?php include 'sidebar.php'; ?>
    
    <main class="flex-1 p-6 lg:p-12 custom-scrollbar overflow-y-auto h-screen">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-12">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <span class="p-2 bg-indigo-600 rounded-xl text-white shadow-lg shadow-indigo-200">
                        <i data-lucide="archive" class="w-5 h-5"></i>
                    </span>
                    <h1 class="text-4xl font-[800] tracking-tight text-slate-900">Research Archive</h1>
                </div>
                <p class="text-slate-500 font-medium">Standardized repository for 100% validated research manuscripts.</p>
            </div>
            <div class="bg-white px-6 py-3 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="text-right">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Archived</p>
                    <p class="text-xl font-bold text-slate-900"><?= count($archived_projects) ?></p>
                </div>
                <div class="h-8 w-[1px] bg-slate-100"></div>
                <i data-lucide="database" class="text-indigo-600 w-6 h-6"></i>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6">
            <?php foreach ($archived_projects as $project): 
                // Fetch groupmates
                $g_stmt = $pdo->prepare("
                    SELECT s.fullname 
                    FROM team_assignments ta
                    JOIN students s ON ta.registered_member_id = s.id
                    WHERE ta.team_id = (SELECT team_id FROM team_assignments WHERE registered_member_id = ? LIMIT 1)
                    AND s.id != ?
                ");
                $g_stmt->execute([$project['leader_id'], $project['leader_id']]);
                $groupmates = $g_stmt->fetchAll(PDO::FETCH_COLUMN);
            ?>
            <div class="project-card bg-white rounded-[2.5rem] border border-slate-200/60 p-1 tracking-tight">
                <div class="flex flex-col lg:flex-row items-stretch">
                    <div class="flex-1 p-8 lg:p-10 border-b lg:border-b-0 lg:border-r border-slate-50">
                        <div class="flex items-center gap-3 mb-4">
                            <span class="flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-[10px] font-black uppercase tracking-widest border border-emerald-100">
                                <i data-lucide="shield-check" class="w-3 h-3"></i> 100% Approved
                            </span>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?= htmlspecialchars($project['category']) ?></span>
                        </div>
                        <h2 class="text-2xl font-extrabold text-slate-900 leading-tight mb-8">
                            <?= htmlspecialchars($project['project_title']) ?>
                        </h2>
                        
                        <div class="flex flex-wrap gap-10">
                            <div>
                                <p class="text-[10px] font-black text-slate-400 uppercase mb-3 tracking-widest">Principal Proponent</p>
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-slate-900 flex items-center justify-center text-white ring-4 ring-slate-50">
                                        <i data-lucide="crown" class="w-5 h-5"></i>
                                    </div>
                                    <span class="font-bold text-slate-800"><?= htmlspecialchars($project['leader_name']) ?></span>
                                </div>
                            </div>

                            <?php if(!empty($groupmates)): ?>
                            <div>
                                <p class="text-[10px] font-black text-slate-400 uppercase mb-3 tracking-widest">Research Team</p>
                                <div class="flex -space-x-3 overflow-hidden">
                                    <?php foreach($groupmates as $mate): ?>
                                        <div class="w-10 h-10 rounded-full bg-indigo-50 border-2 border-white flex items-center justify-center text-indigo-600 font-bold text-xs" title="<?= htmlspecialchars($mate) ?>">
                                            <?= strtoupper(substr($mate, 0, 1)) ?>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="flex items-center ml-5">
                                        <span class="text-xs font-semibold text-slate-500"><?= count($groupmates) ?> Member(s)</span>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="w-full lg:w-72 bg-slate-50/50 p-8 flex flex-col justify-center items-center lg:items-end text-center lg:text-right rounded-r-[2.5rem]">
                        <p class="text-[10px] font-black text-slate-400 uppercase mb-1 tracking-widest">Filing Date</p>
                        <p class="text-sm font-bold text-slate-900 mb-8"><?= date('F j, Y', strtotime($project['submitted_at'])) ?></p>
                        
                        <button onclick="viewDoc('../students/submissions/<?= $project['file_name'] ?>')" 
                                class="w-full group/btn flex items-center justify-center gap-3 px-6 py-5 bg-slate-900 text-white rounded-[1.5rem] font-black text-[10px] uppercase tracking-widest hover:bg-indigo-600 transition-all shadow-xl shadow-slate-200">
                            <i data-lucide="file-text" class="w-4 h-4 transition-transform group-hover/btn:scale-110"></i>
                            View Manuscript
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <div id="docViewer" class="glass-overlay fixed inset-0 z-[100] hidden flex flex-col items-center justify-center p-4 lg:p-10">
        <div class="w-full h-full max-w-7xl flex flex-col bg-white rounded-[2.5rem] shadow-2xl overflow-hidden relative border border-white/20">
            <div class="px-8 py-5 border-b border-slate-100 flex items-center justify-between bg-white/80 backdrop-blur-md">
                <div class="flex items-center gap-3">
                    <i data-lucide="file-check" class="text-indigo-600 w-5 h-5"></i>
                    <p class="text-[11px] font-black uppercase tracking-tighter text-slate-500">Document Reader / Standard Access</p>
                </div>
                <button onclick="closeDoc()" class="p-2 hover:bg-red-50 text-slate-400 hover:text-red-500 rounded-xl transition-all">
                    <i data-lucide="x-circle" class="w-7 h-7"></i>
                </button>
            </div>
            <div class="flex-1 bg-slate-100 p-2 lg:p-4">
                <iframe id="docFrame" src="" class="w-full h-full rounded-2xl border-none shadow-inner bg-white"></iframe>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function viewDoc(path) {
            const modal = document.getElementById('docViewer');
            const frame = document.getElementById('docFrame');
            frame.src = path;
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeDoc() {
            const modal = document.getElementById('docViewer');
            const frame = document.getElementById('docFrame');
            modal.classList.add('hidden');
            frame.src = '';
            document.body.style.overflow = 'auto';
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === "Escape") closeDoc();
        });
    </script>
</body>
</html>