<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT t.*, m.fullname as chair_name, m.department 
        FROM panel_teams t 
        JOIN team_assignments ta ON t.id = ta.team_id 
        JOIN panel_members m ON ta.registered_member_id = m.id 
        WHERE t.status IN ('active', 'rejected') 
        GROUP BY t.id
        ORDER BY t.created_at DESC
    ");
    $stmt->execute();
    $history_teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("System Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .glass-card { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="bg-[#F1F5F9] flex min-h-screen">
    <?php include 'sidebar.php'; ?>
    
    <main class="flex-1 p-6 lg:p-10">
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-10">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">System Logs</h1>
                <p class="text-slate-500 font-medium">History of processed team deployments.</p>
            </div>
            <div class="flex items-center gap-3 bg-white p-2 rounded-2xl shadow-sm border border-slate-200">
                <div class="px-4 py-2 bg-indigo-50 rounded-xl text-indigo-600 font-bold text-xs uppercase tracking-widest">
                    Total Logs: <?= count($history_teams) ?>
                </div>
            </div>
        </header>

        <div class="bg-white/70 border border-white rounded-[2.5rem] shadow-xl shadow-slate-200/50 overflow-hidden glass-card">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50 border-b border-slate-100">
                            <th class="px-8 py-6 text-[11px] font-bold uppercase text-slate-400 tracking-widest">Team Identity</th>
                            <th class="px-8 py-6 text-[11px] font-bold uppercase text-slate-400 tracking-widest text-center">Final Decision</th>
                            <th class="px-8 py-6 text-[11px] font-bold uppercase text-slate-400 tracking-widest text-center">Processed On</th>
                            <th class="px-8 py-6 text-[11px] font-bold uppercase text-slate-400 tracking-widest text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($history_teams)): ?>
                            <tr>
                                <td colspan="4" class="px-8 py-20 text-center">
                                    <div class="flex flex-col items-center opacity-40">
                                        <i class="fas fa-folder-open text-5xl mb-4"></i>
                                        <p class="font-bold uppercase tracking-widest text-xs">No records found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($history_teams as $team): ?>
                            <tr class="group hover:bg-white transition-all duration-300">
                                <td class="px-8 py-6">
                                    <div class="flex flex-col">
                                        <span class="text-slate-900 font-bold text-lg group-hover:text-indigo-600 transition-colors">
                                            <?= htmlspecialchars($team['team_name']) ?>
                                        </span>
                                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-tighter">
                                            Chair: <?= htmlspecialchars($team['chair_name']) ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-8 py-6 text-center">
                                    <?php if ($team['status'] == 'active'): ?>
                                        <span class="px-4 py-1.5 bg-emerald-500/10 text-emerald-600 text-[10px] font-extrabold uppercase rounded-xl border border-emerald-500/20 shadow-sm shadow-emerald-100">
                                            <i class="fas fa-check-circle mr-1"></i> Approved
                                        </span>
                                    <?php else: ?>
                                        <span class="px-4 py-1.5 bg-rose-500/10 text-rose-600 text-[10px] font-extrabold uppercase rounded-xl border border-rose-500/20 shadow-sm shadow-rose-100">
                                            <i class="fas fa-times-circle mr-1"></i> Rejected
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-8 py-6 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="text-sm font-bold text-slate-700"><?= date('M d, Y', strtotime($team['created_at'])) ?></span>
                                        <span class="text-[10px] text-slate-400 font-bold uppercase tracking-tighter"><?= date('h:i A', strtotime($team['created_at'])) ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-6 text-right">
                                    <button type="button" 
                                            onclick="confirmDelete(<?= $team['id'] ?>, '<?= addslashes($team['team_name']) ?>')"
                                            class="w-10 h-10 rounded-xl bg-slate-50 text-slate-400 hover:bg-rose-50 hover:text-rose-500 transition-all flex items-center justify-center border border-slate-100 hover:border-rose-100">
                                        <i class="fas fa-trash-alt text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
    function confirmDelete(id, name) {
        Swal.fire({
            title: '<span class="text-slate-900 uppercase italic">Delete Log?</span>',
            html: `You are about to remove <b>${name}</b> from the history logs. This action cannot be reversed.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#f43f5e',
            background: '#ffffff',
            padding: '2.5rem',
            borderRadius: '2rem',
            customClass: {
                popup: 'shadow-2xl border-none',
                confirmButton: 'rounded-xl px-6 py-3 font-black text-xs uppercase tracking-widest',
                cancelButton: 'rounded-xl px-6 py-3 font-black text-xs uppercase tracking-widest'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `delete_team_log.php?id=${id}`;
            }
        });
    }

    // Success notification
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('msg')) {
        Swal.fire({
            icon: 'success',
            title: 'Action Completed',
            text: urlParams.get('msg'),
            showConfirmButton: false,
            timer: 2500,
            borderRadius: '2rem'
        });
    }
    </script>
</body>
</html>