<?php
session_start();
include('../config/db.php');

// Ensure only authorized admins can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

// Fetch all approved instructors
try {
    $instructors_query = $pdo->query("SELECT id, fullname FROM panel_members WHERE status = 'approved' ORDER BY fullname ASC");
    $instructors = $instructors_query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $instructors = []; }

// Fetch applications (Existing Query preserved)
try {
    $query = "SELECT 
                pa.*, 
                s.fullname AS student_name, 
                s.course,
                pm.fullname AS adviser_name,
                gm.unique_groupmates AS groupmates
              FROM project_applications pa
              JOIN students s ON pa.student_id = s.id
              JOIN panel_members pm ON pa.adviser_id = pm.id
              LEFT JOIN (
                  SELECT 
                    anchor_id, 
                    GROUP_CONCAT(DISTINCT member_name SEPARATOR '|') AS unique_groupmates
                  FROM (
                      SELECT 
                        pa2.student_id AS anchor_id, 
                        s2.fullname AS member_name
                      FROM project_applications pa2
                      JOIN (
                          WITH RECURSIVE group_network AS (
                              SELECT id AS student_id, id AS root_id FROM students
                              UNION
                              SELECT DISTINCT 
                                  CASE WHEN r.sender_id = gn.student_id THEN r.receiver_id ELSE r.sender_id END,
                                  gn.root_id
                              FROM group_requests r
                              JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
                              WHERE r.status = 'accepted'
                          )
                          SELECT * FROM group_network
                      ) net ON pa2.student_id = net.root_id
                      JOIN students s2 ON net.student_id = s2.id
                      WHERE s2.id != pa2.student_id
                  ) AS inner_unique
                  GROUP BY anchor_id
              ) gm ON pa.student_id = gm.anchor_id
              ORDER BY pa.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Student Applications | Pro Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        .view-container { transition: all 0.3s ease-in-out; }
        .hidden-view { display: none !important; opacity: 0; }
        .card-pro { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); border: 1px solid #e2e8f0; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .card-pro:hover { transform: translateY(-5px); border-color: #6366f1; box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1); }
        .ts-control { border-radius: 1rem !important; padding: 0.75rem 1.25rem !important; border: 1px solid #e2e8f0 !important; background: #f8fafc !important; font-weight: 600 !important; }
        .ts-dropdown { border-radius: 1rem !important; margin-top: 5px !important; box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1) !important; }
    </style>
</head>
<body class="flex">
    <?php include('sidebar.php'); ?>
    <main class="flex-1 p-10">
        <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Student Applications</h1>
                <p class="text-slate-500 font-medium">Review and manage project proposals.</p>
            </div>
            </header>

        <div id="tableView" class="view-container bg-white rounded-[2rem] shadow-sm border border-slate-200 overflow-hidden">
            <table class="w-full text-left border-collapse" id="appTable">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">Student & Project</th>
                        <th class="px-6 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">Team Members</th>
                        <th class="px-6 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center">Category</th>
                        <th class="px-6 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">Advisor</th>
                        <th class="px-6 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">Status</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php foreach ($applications as $app): ?>
                        <tr class="hover:bg-slate-50/50 transition-colors searchable-row">
                            <td class="px-8 py-6">
                                <div class="flex flex-col">
                                    <span class="font-extrabold text-slate-800 text-base mb-1 project-title"><?php echo htmlspecialchars($app['project_title']); ?></span>
                                    <div class="flex items-center gap-2">
                                        <span class="bg-indigo-100 text-indigo-700 text-[10px] font-black px-2 py-0.5 rounded uppercase">Lead</span>
                                        <span class="text-sm font-extrabold text-indigo-600 student-name"><?php echo htmlspecialchars($app['student_name']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-6">
                                <?php if (!empty($app['groupmates'])): ?>
                                    <div class="flex flex-wrap gap-1 team-list">
                                        <?php 
                                        $mates = array_unique(explode('|', $app['groupmates']));
                                        foreach ($mates as $mate): ?>
                                            <span class="px-2 py-0.5 bg-slate-100 text-slate-600 text-[10px] font-bold rounded border border-slate-200"><?php echo htmlspecialchars($mate); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-slate-400 text-xs italic">Individual</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-6 text-center">
                                <span class="px-3 py-1 bg-slate-100 text-slate-600 rounded-lg text-[10px] font-black uppercase tracking-tight category-badge"><?php echo htmlspecialchars($app['category']); ?></span>
                            </td>
                            <td class="px-6 py-6 font-medium text-slate-600 text-sm">
                                <i class="fas fa-user-tie mr-2 text-slate-300"></i><?php echo htmlspecialchars($app['adviser_name']); ?>
                            </td>
                            <td class="px-6 py-6">
                                <?php $s = $app['status']; $sc = ($s=='approved'?'emerald':($s=='rejected'?'rose':'amber')); ?>
                                <span class="px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest bg-<?php echo $sc; ?>-100 text-<?php echo $sc; ?>-600 status-badge"><?php echo $s; ?></span>
                            </td>
                            <td class="px-8 py-6 text-right">
                                <div class="flex justify-end gap-2">
                                    <button onclick="viewDetails(<?php echo htmlspecialchars(json_encode($app)); ?>)" class="p-2 hover:bg-indigo-50 text-indigo-500 rounded-lg"><i class="fas fa-eye"></i></button>
                                    <?php if ($app['status'] == 'pending'): ?>
                                    <button onclick='openApproveModal(<?php echo json_encode($app); ?>)' class="p-2 hover:bg-emerald-50 text-emerald-500 rounded-lg"><i class="fas fa-check"></i></button>
                                    <a href="update_app_status.php?id=<?php echo $app['id']; ?>&status=rejected" class="p-2 hover:bg-rose-50 text-rose-500 rounded-lg"><i class="fas fa-times"></i></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div id="approveModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md hidden flex items-center justify-center z-[100]">
            <div class="bg-white rounded-[2.5rem] p-10 max-w-xl w-full mx-4 shadow-2xl border border-slate-100">
                <h2 class="text-2xl font-black text-slate-900 mb-1">Approve & Assign</h2>
                <p id="approveProjectTitle" class="text-sm text-slate-500 font-bold truncate mb-4"></p>
                
                <form action="process_approval_assignment.php" method="POST" id="approvalForm" class="space-y-6">
                    <input type="hidden" name="application_id" id="approveAppId">
                    <div>
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1 mb-2 block">Select Panel Chair</label>
                        <select id="chair_select" name="chair_id" required></select>
                    </div>
                    <div>
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1 mb-2 block">Select Panel Members (Exactly 2 required)</label>
                        <select id="panel_select" name="panel_ids[]" multiple required></select>
                        <p id="panel_warning" class="text-[10px] text-rose-500 font-bold mt-2 hidden">Please select exactly 2 panel members.</p>
                    </div>
                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="closeApproveModal()" class="flex-1 py-4 bg-slate-100 text-slate-600 rounded-2xl font-bold">Cancel</button>
                        <button type="submit" id="submitApproval" disabled class="flex-[2] py-4 bg-slate-300 text-white rounded-2xl font-bold cursor-not-allowed">Finalize Approval</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        const allInstructors = <?php echo json_encode($instructors); ?>;
        let currentAdviserId = null;

        var chairSelect = new TomSelect("#chair_select", { 
            create: false, 
            onChange: function() { syncOptions(); validateForm(); }
        });

        var panelSelect = new TomSelect("#panel_select", { 
            plugins: ['remove_button'], 
            maxItems: 2, // Forces exactly 2 members
            onChange: function() { syncOptions(); validateForm(); }
        });

        function validateForm() {
            const chair = chairSelect.getValue();
            const panels = panelSelect.getValue();
            const submitBtn = document.getElementById('submitApproval');
            const warning = document.getElementById('panel_warning');

            // Must have 1 chair AND 2 panel members
            if (chair && panels.length === 2) {
                submitBtn.disabled = false;
                submitBtn.className = "flex-[2] py-4 bg-emerald-600 text-white rounded-2xl font-bold shadow-lg shadow-emerald-100 hover:bg-emerald-700 transition-all";
                warning.classList.add('hidden');
            } else {
                submitBtn.disabled = true;
                submitBtn.className = "flex-[2] py-4 bg-slate-300 text-white rounded-2xl font-bold cursor-not-allowed";
                if(panels.length > 0 && panels.length < 2) warning.classList.remove('hidden');
            }
        }

        function syncOptions() {
            const chairValue = chairSelect.getValue();
            const panelValues = panelSelect.getValue();
            
            chairSelect.clearOptions();
            allInstructors.forEach(ins => {
                if (ins.id != currentAdviserId && !panelValues.includes(ins.id.toString())) {
                    chairSelect.addOption({value: ins.id, text: ins.fullname});
                }
            });
            chairSelect.refreshOptions(false);

            panelSelect.clearOptions();
            allInstructors.forEach(ins => {
                if (ins.id != currentAdviserId && ins.id != chairValue) {
                    panelSelect.addOption({value: ins.id, text: ins.fullname});
                }
            });
            panelSelect.refreshOptions(false);
        }

        function openApproveModal(data) {
            document.getElementById('approveAppId').value = data.id;
            document.getElementById('approveProjectTitle').innerText = data.project_title;
            currentAdviserId = data.adviser_id;
            chairSelect.clear();
            panelSelect.clear();
            syncOptions();
            document.getElementById('approveModal').classList.remove('hidden');
        }

        function closeApproveModal() { document.getElementById('approveModal').classList.add('hidden'); }
    </script>
</body>
</html>