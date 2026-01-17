<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// FIXED SQL: Group by team ID and ensure the Chair (creator) is identified
$stmt = $pdo->prepare("
    SELECT t.*, m.fullname as chair_name, m.department 
    FROM panel_teams t 
    JOIN team_assignments ta ON t.id = ta.team_id 
    JOIN panel_members m ON ta.registered_member_id = m.id 
    WHERE t.status = 'pending' 
    GROUP BY t.id
    ORDER BY t.created_at DESC
");
$stmt->execute();
$pending_teams = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_pending = count($pending_teams);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Management | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-[#F8FAFC] flex min-h-screen">
    <?php include 'sidebar.php'; ?>
    <main class="flex-1 p-8 lg:p-12">
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-12">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Team Approvals</h1>
                <p class="text-slate-500 mt-1">Review faculty-submitted team deployments.</p>
            </div>
            <div class="bg-white px-6 py-3 rounded-2xl border border-slate-200 shadow-sm text-center">
                <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest">Pending</p>
                <p class="text-xl font-bold text-indigo-600"><?= $total_pending ?></p>
            </div>
        </header>

        <div class="space-y-8">
            <?php foreach ($pending_teams as $team): ?>
                <div class="group bg-white rounded-[2.5rem] border border-slate-200 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden">
                    <div class="flex flex-col lg:flex-row">
                        <div class="p-8 lg:p-10 flex-grow">
                            <div class="flex items-center gap-3 mb-6">
                                <div class="px-3 py-1 bg-amber-50 text-amber-600 text-[10px] font-black uppercase rounded-lg border border-amber-100 flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>Awaiting Review
                                </div>
                                <span class="text-slate-400 text-xs">Submitted <?= date('M d, Y', strtotime($team['created_at'])) ?></span>
                            </div>
                            <h2 class="text-2xl font-black text-slate-800 mb-6 group-hover:text-indigo-600"><?= htmlspecialchars($team['team_name']) ?></h2>
                            
                            <div class="flex items-center gap-4 bg-indigo-50 p-4 rounded-2xl border border-indigo-100 inline-flex mb-8">
                                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center text-white"><i class="fas fa-crown"></i></div>
                                <div>
                                    <p class="text-[10px] font-black uppercase text-indigo-400">Panel Chair</p>
                                    <p class="text-sm font-bold text-slate-700"><?= htmlspecialchars($team['chair_name']) ?></p>
                                </div>
                            </div>

                            <h4 class="text-[11px] font-black uppercase text-slate-400 mb-4 tracking-widest">Team Members</h4>
                            <div class="flex flex-wrap gap-3">
                                <?php
                                $m_stmt = $pdo->prepare("SELECT m.fullname FROM team_assignments ta JOIN panel_members m ON ta.registered_member_id = m.id WHERE ta.team_id = ?");
                                $m_stmt->execute([$team['id']]);
                                $all = $m_stmt->fetchAll();
                                foreach (array_slice($all, 1) as $member): ?>
                                    <div class="px-4 py-2 bg-white border border-slate-200 rounded-2xl text-xs font-bold text-slate-700">
                                        <?= htmlspecialchars($member['fullname']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="lg:w-72 bg-slate-50/50 border-l border-slate-100 p-8 flex flex-col justify-center gap-4">
                            <a href="update_team_status.php?id=<?= $team['id'] ?>&status=active" class="w-full py-4 bg-indigo-600 text-white text-center rounded-2xl font-black text-xs uppercase hover:bg-slate-900 transition-all">Approve</a>
                            <a href="update_team_status.php?id=<?= $team['id'] ?>&status=rejected" class="w-full py-4 bg-white text-red-500 text-center rounded-2xl font-black text-xs uppercase border border-red-100 hover:bg-red-500 hover:text-white transition-all" onclick="return confirm('Reject this team?')">Reject</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>