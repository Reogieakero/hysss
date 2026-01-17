<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

// Ensure user is logged in
$panel_id = $_SESSION['panel_id'] ?? 0;
if (!$panel_id) {
    header("Location: login.php");
    exit();
}

/**
 * FETCH GROUPS/PROJECTS WHERE LOGGED USER IS THE ADVISER
 */
try {
    $query = "
        SELECT 
            pa.id as project_id,
            pa.project_title,
            pa.status as project_status,
            pa.semester,
            pa.academic_year,
            -- Fetch the primary student (Leader) and their academic details
            s_lead.fullname as leader_name,
            s_lead.profile_image as leader_image,
            s_lead.email as leader_email,
            s_lead.course,
            s_lead.year_level,
            s_lead.section,
            -- Fetch all other members as a comma-separated string
            (SELECT GROUP_CONCAT(s_mem.fullname SEPARATOR ', ') 
             FROM team_assignments ta 
             JOIN students s_mem ON ta.registered_member_id = s_mem.id 
             WHERE ta.team_id = pa.id) as groupmates
        FROM project_applications pa
        JOIN students s_lead ON pa.student_id = s_lead.id
        WHERE pa.adviser_id = ?
        ORDER BY pa.created_at DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$panel_id]);
    $handled_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching handled projects: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Handled Students | DocTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 flex">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 ml-50 p-8 min-h-screen">
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-3xl font-black text-indigo-900 flex items-center gap-3">
                    <i data-lucide="users" class="w-8 h-8"></i>
                    Handled Groups
                </h1>
                <p class="text-slate-500 mt-1">You are advising <?php echo count($handled_projects); ?> research groups.</p>
            </div>

            <div class="relative w-full md:w-96">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i data-lucide="search" class="w-5 h-5 text-slate-400"></i>
                </div>
                <input type="text" id="groupSearch" 
                    placeholder="Search leader, project, or members..." 
                    class="block w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-2xl focus:ring-2 focus:ring-indigo-500 transition-all shadow-sm outline-none">
            </div>
        </header>

        <div id="groupGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            <?php if (empty($handled_projects)): ?>
                <div class="col-span-full py-20 text-center">
                    <i data-lucide="folder-x" class="w-16 h-16 mx-auto mb-4 text-slate-300"></i>
                    <p class="text-slate-500 font-medium">No assigned projects found.</p>
                </div>
            <?php else: ?>
                <?php foreach ($handled_projects as $project): 
                    $img_path = "../uploads/" . $project['leader_image'];
                    $display_img = (!empty($project['leader_image']) && file_exists($img_path)) ? $img_path : "https://ui-avatars.com/api/?name=" . urlencode($project['leader_name']) . "&background=6366f1&color=fff";
                ?>
                    <div class="group-card bg-white rounded-[2.5rem] border border-slate-200 p-6 shadow-sm hover:shadow-xl transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-4 mb-6">
                                <img src="<?php echo $display_img; ?>" class="w-14 h-14 rounded-2xl object-cover shadow-inner">
                                <div class="overflow-hidden">
                                    <h4 class="leader-name font-bold text-slate-900 truncate"><?php echo htmlspecialchars($project['leader_name']); ?></h4>
                                    <p class="text-[10px] text-indigo-500 font-black uppercase tracking-widest">Group Leader</p>
                                </div>
                            </div>

                            <div class="mb-6">
                                <p class="text-[10px] font-bold text-slate-400 uppercase mb-1">Research Project</p>
                                <h3 class="project-title text-md font-bold text-slate-800 leading-snug line-clamp-2 italic">
                                    "<?php echo htmlspecialchars($project['project_title']); ?>"
                                </h3>
                            </div>

                            <div class="bg-slate-50 rounded-2xl p-4 mb-6 border border-slate-100">
                                <p class="text-[10px] font-black text-slate-400 uppercase mb-2">Groupmates</p>
                                <p class="group-members text-xs text-slate-600 leading-relaxed">
                                    <?php echo !empty($project['groupmates']) ? htmlspecialchars($project['groupmates']) : '<span class="text-slate-400 italic">No additional members</span>'; ?>
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                            <div class="flex flex-col">
                                <span class="flex items-center gap-1.5 text-xs font-bold <?php echo $project['project_status'] === 'approved' ? 'text-emerald-500' : 'text-amber-500'; ?>">
                                    <span class="w-2 h-2 rounded-full bg-current"></span>
                                    <?php echo ucfirst($project['project_status']); ?>
                                </span>
                            </div>
                            
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <script>
        lucide.createIcons();

        // Real-time Search Logic
        document.getElementById('groupSearch').addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            const cards = document.querySelectorAll('.group-card');
            
            cards.forEach(card => {
                const leader = card.querySelector('.leader-name').textContent.toLowerCase();
                const title = card.querySelector('.project-title').textContent.toLowerCase();
                const members = card.querySelector('.group-members').textContent.toLowerCase();
                
                if (leader.includes(term) || title.includes(term) || members.includes(term)) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>