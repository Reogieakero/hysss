<?php
session_start();
require_once '../config/db.php'; 

if (!isset($_SESSION['panel_id'])) { 
    header("Location: login.php"); 
    exit(); 
}
$panel_id = $_SESSION['panel_id'];

/**
 * --- FILTER LOGIC ---
 */
$selected_year = $_GET['year'] ?? 'all';
$selected_sem  = $_GET['semester'] ?? 'all';

// Fetch unique academic years and semesters for the filter dropdowns
$years_stmt = $pdo->query("SELECT DISTINCT academic_year FROM project_applications ORDER BY academic_year DESC");
$years = $years_stmt->fetchAll(PDO::FETCH_COLUMN);

$sems_stmt = $pdo->query("SELECT DISTINCT semester FROM project_applications ORDER BY semester ASC");
$semesters = $sems_stmt->fetchAll(PDO::FETCH_COLUMN);

/**
 * Fetch projects with Dynamic Filtering
 */
$query_parts = [];
$params = [
    'panel_id1' => $panel_id, 
    'panel_id2' => $panel_id, 
    'panel_id3' => $panel_id
];

if ($selected_year !== 'all') {
    $query_parts[] = "pa.academic_year = :year";
    $params['year'] = $selected_year;
}
if ($selected_sem !== 'all') {
    $query_parts[] = "pa.semester = :sem";
    $params['sem'] = $selected_sem;
}

$filter_sql = !empty($query_parts) ? "AND " . implode(" AND ", $query_parts) : "";

$sql = "SELECT DISTINCT
            pa.id as application_id,
            pa.project_title,
            pa.category,
            pa.adviser_id,
            pa.student_id as leader_id,
            pa.created_at,
            pa.status as application_status,
            pa.academic_year,
            pa.semester,
            COALESCE(ap.role, 'adviser') as my_assigned_role,
            s.fullname as leader_name,
            (SELECT GROUP_CONCAT(DISTINCT s2.fullname SEPARATOR '|')
             FROM team_assignments ta1
             JOIN team_assignments ta2 ON ta1.team_id = ta2.team_id
             JOIN students s2 ON ta2.registered_member_id = s2.id
             WHERE ta1.registered_member_id = pa.student_id 
             AND s2.id != pa.student_id) AS groupmates
        FROM project_applications pa
        LEFT JOIN assigned_panels ap ON pa.id = ap.application_id AND ap.instructor_id = :panel_id1
        JOIN students s ON pa.student_id = s.id
        WHERE (ap.instructor_id = :panel_id2 OR pa.adviser_id = :panel_id3)
        $filter_sql
        ORDER BY pa.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assignments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Panel Workspace | DocTrack</title>
    <meta http-equiv="refresh" content="300"> <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; letter-spacing: -0.02em; }
        .text-micro { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800; }
        .user-gradient { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); }
        .adviser-gradient { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
        .watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-25deg); font-size: 4rem; font-weight: 900; pointer-events: none; text-transform: uppercase; white-space: nowrap; z-index: 5; border: 8px solid; padding: 10px 30px; border-radius: 20px; }
        .watermark-approved { color: rgba(16, 185, 129, 0.15); border-color: rgba(16, 185, 129, 0.15); }
        .watermark-rejected { color: rgba(239, 68, 68, 0.2); border-color: rgba(239, 68, 68, 0.2); }
        .modal-slide-in { transform: translateX(0) !important; }
        .filter-select { background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2364748b' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e"); background-position: right 0.5rem center; background-repeat: no-repeat; background-size: 1.5em 1.5em; padding-right: 2.5rem; -webkit-appearance: none; appearance: none; }
    </style>
</head>
<body class="bg-[#FBFBFE] flex min-h-screen text-slate-900">
    <?php include 'sidebar.php'; ?>
    
    <main class="flex-1 p-6 lg:p-10">
        <header class="mb-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-[800] tracking-tighter text-slate-900">Panel Workspace</h1>
                <p class="text-sm text-slate-500 font-medium">Review and monitor research projects assigned to you.</p>
            </div>

            <div class="flex flex-col md:flex-row items-center gap-4">
                <div class="relative w-full md:w-80 group">
                    <i data-lucide="search" class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-indigo-500 transition-colors"></i>
                    <input type="text" id="projectSearch" placeholder="Search title, category, or student..." 
                           class="w-full bg-white border border-slate-100 rounded-2xl py-3 pl-11 pr-4 text-sm font-medium shadow-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition-all">
                </div>

                <form method="GET" class="flex items-center gap-2 bg-white p-1.5 rounded-2xl shadow-sm border border-slate-100">
                    <select name="year" onchange="this.form.submit()" class="filter-select bg-slate-50 border-none text-xs font-bold text-slate-600 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-indigo-500">
                        <option value="all">All Years</option>
                        <?php foreach($years as $y): ?>
                            <option value="<?= $y ?>" <?= $selected_year == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="semester" onchange="this.form.submit()" class="filter-select bg-slate-50 border-none text-xs font-bold text-slate-600 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-indigo-500">
                        <option value="all">All Semesters</option>
                        <?php foreach($semesters as $s): ?>
                            <option value="<?= $s ?>" <?= $selected_sem == $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </header>

        <?php if (empty($assignments)): ?>
            <div class="flex flex-col items-center justify-center h-[50vh] text-center bg-white rounded-[3rem] border border-dashed border-slate-200">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mb-4 text-slate-200"><i data-lucide="search-x" class="w-10 h-10"></i></div>
                <h3 class="text-lg font-bold text-slate-700">No Projects Found</h3>
                <p class="text-slate-400 max-w-xs mx-auto text-sm">No assignments match your current filter criteria.</p>
            </div>
        <?php else: ?>
            <div id="projectGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                <?php foreach ($assignments as $work): 
                    $app_id = $work['application_id'];
                    $app_status = strtolower($work['application_status']);

                    // Logic to calculate progress
                    $p_stmt = $pdo->prepare("SELECT COUNT(*) FROM assigned_panels WHERE application_id = ?");
                    $p_stmt->execute([$app_id]);
                    $total_req = (int)$p_stmt->fetchColumn() + 1; 

                    $a_stmt = $pdo->prepare("SELECT COUNT(DISTINCT rh.panel_id) FROM review_history rh JOIN submissions s ON rh.submission_id = s.id WHERE s.application_id = ? AND rh.status_given = 'Approved' AND (rh.panel_id = ? OR rh.panel_id IN (SELECT instructor_id FROM assigned_panels WHERE application_id = ?))");
                    $a_stmt->execute([$app_id, $work['adviser_id'], $app_id]);
                    $approved_count = (int)$a_stmt->fetchColumn();

                    $progress = ($total_req > 0) ? round(($approved_count / $total_req) * 100) : 0;
                    $is_done = ($progress >= 100 && $app_status !== 'rejected');
                    $is_rejected = ($app_status === 'rejected');

                    // Committee list
                    $c_stmt = $pdo->prepare("SELECT pm.id, pm.fullname, ap.role FROM assigned_panels ap JOIN panel_members pm ON ap.instructor_id = pm.id WHERE ap.application_id = ? ORDER BY CASE WHEN ap.role = 'chair' THEN 1 ELSE 2 END ASC");
                    $c_stmt->execute([$app_id]);
                    $committee = $c_stmt->fetchAll();
                ?>
                    <div class="project-card bg-white rounded-[2.5rem] border border-slate-100 shadow-sm flex flex-col h-full transition-all hover:shadow-xl group overflow-hidden relative <?= $is_rejected ? 'opacity-80' : '' ?>"
                         data-title="<?= strtolower($work['project_title']) ?>"
                         data-category="<?= strtolower($work['category']) ?>"
                         data-students="<?= strtolower($work['leader_name'] . ' ' . $work['groupmates']) ?>">
                        
                        <?php if($is_done): ?>
                            <div class="watermark watermark-approved">APPROVED 100%</div>
                        <?php elseif($is_rejected): ?>
                            <div class="watermark watermark-rejected">REJECTED</div>
                        <?php endif; ?>

                        <div class="p-8 flex-grow relative z-10">
                            <div class="flex justify-between items-start mb-6">
                                <div class="flex flex-col gap-1">
                                    <span class="px-3 py-1 <?= $is_rejected ? 'bg-red-50 text-red-600' : 'bg-indigo-50 text-indigo-600' ?> rounded-lg text-[10px] font-black uppercase tracking-widest w-fit">
                                        <?= htmlspecialchars($work['category']); ?>
                                    </span>
                                </div>
                                <div class="text-right">
                                    <div class="text-[10px] font-black <?= $is_rejected ? 'text-red-500' : ($is_done ? 'text-emerald-600' : 'text-amber-500') ?> uppercase">
                                        <?= $is_rejected ? 'Rejected' : $progress . '% ' . ($is_done ? 'Complete' : 'Pending') ?>
                                    </div>
                                    <div class="w-16 h-1 bg-slate-100 rounded-full mt-1 overflow-hidden">
                                        <div class="h-full <?= $is_rejected ? 'bg-red-400' : ($is_done ? 'bg-emerald-500' : 'bg-amber-400') ?>" style="width: <?= $is_rejected ? '100' : $progress ?>%"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-8">
                                <label class="text-micro text-indigo-400 block mb-1">Project Title</label>
                                <h2 class="text-xl font-extrabold text-slate-900 leading-tight <?= $is_rejected ? 'line-through decoration-red-200' : '' ?>">
                                    <?= htmlspecialchars($work['project_title']); ?>
                                </h2>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="text-micro text-slate-400 block mb-2">Proponents</label>
                                    <div class="flex flex-wrap gap-2">
                                        <span class="px-2 py-1 bg-slate-50 text-slate-700 rounded-lg text-[10px] font-bold border border-slate-100"><?= htmlspecialchars($work['leader_name']) ?></span>
                                        <?php if (!empty($work['groupmates'])): ?>
                                            <?php foreach (explode('|', $work['groupmates']) as $mate): ?>
                                                <span class="px-2 py-1 bg-white text-slate-500 rounded-lg text-[10px] font-bold border border-slate-100"><?= htmlspecialchars($mate) ?></span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-8 py-5 bg-slate-50 border-t border-slate-100 flex justify-end items-center relative z-10">
                            <button onclick="openHistoryModal(<?= $work['application_id'] ?>, '<?= addslashes($work['project_title']) ?>')" 
                                    class="text-[10px] font-black text-indigo-600 hover:text-indigo-700 uppercase tracking-widest flex items-center gap-2">
                                View Details <i data-lucide="eye" class="w-3 h-3"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div id="noSearchResults" class="hidden flex flex-col items-center justify-center py-20 text-slate-400">
                <i data-lucide="file-warning" class="w-12 h-12 mb-4 opacity-20"></i>
                <p class="text-sm font-medium">No projects match your search query.</p>
            </div>
        <?php endif; ?>
    </main>

    <div id="historyModal" class="fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeModal()"></div>
        <div id="modalContent" class="absolute right-0 top-0 h-full w-full max-w-lg bg-white shadow-2xl transition-transform duration-300 transform translate-x-full border-l border-slate-100">
            <div class="p-8 h-full flex flex-col">
                <div class="flex justify-between items-start mb-8">
                    <div>
                        <h3 id="modalTitle" class="text-xl font-extrabold text-slate-900 leading-tight">Project History</h3>
                        <p class="text-[10px] text-indigo-500 font-black uppercase tracking-widest mt-1">Review Logs</p>
                    </div>
                    <button onclick="closeModal()" class="p-2 hover:bg-slate-100 rounded-xl transition-colors"><i data-lucide="x" class="w-5 h-5"></i></button>
                </div>
                <div id="historyList" class="flex-1 overflow-y-auto space-y-4 pr-2">
                    </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        // LIVE SEARCH LOGIC
        const searchInput = document.getElementById('projectSearch');
        const projectCards = document.querySelectorAll('.project-card');
        const noResults = document.getElementById('noSearchResults');

        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                const term = e.target.value.toLowerCase().trim();
                let visibleCount = 0;

                projectCards.forEach(card => {
                    const title = card.getAttribute('data-title');
                    const cat = card.getAttribute('data-category');
                    const students = card.getAttribute('data-students');

                    if (title.includes(term) || cat.includes(term) || students.includes(term)) {
                        card.classList.remove('hidden');
                        visibleCount++;
                    } else {
                        card.classList.add('hidden');
                    }
                });

                // Show "No Results" if nothing found
                if (visibleCount === 0 && term !== "") {
                    noResults.classList.remove('hidden');
                } else {
                    noResults.classList.add('hidden');
                }
            });
        }

        // Modal Logic
        function openHistoryModal(appId, title) {
            const modal = document.getElementById('historyModal');
            const content = document.getElementById('modalContent');
            const list = document.getElementById('historyList');
            document.getElementById('modalTitle').innerText = title;
            modal.classList.remove('hidden');
            setTimeout(() => content.classList.add('modal-slide-in'), 10);

            fetch(`get_history.php?app_id=${appId}`)
                .then(res => res.json())
                .then(data => {
                    if (!data || data.length === 0) {
                        list.innerHTML = `<p class="text-center text-slate-400 py-10">No history found.</p>`;
                        return;
                    }
                    list.innerHTML = data.map(item => `
                        <div class="p-4 rounded-2xl border border-slate-100 bg-slate-50/50">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-[9px] font-black px-2 py-1 rounded uppercase ${item.status === 'Approved' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600'}">${item.status}</span>
                                <span class="text-[10px] text-slate-400 font-bold">${item.submitted_at}</span>
                            </div>
                            <h4 class="text-xs font-bold text-slate-800">${item.original_name}</h4>
                            <p class="text-[11px] text-slate-500 italic mt-2">"${item.remarks || 'No remarks.'}"</p>
                        </div>`).join('');
                    lucide.createIcons();
                });
        }

        function closeModal() {
            const modal = document.getElementById('historyModal');
            const content = document.getElementById('modalContent');
            content.classList.remove('modal-slide-in');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
    </script>
</body>
</html>