<?php
session_start();
require_once '../config/db.php';

// Fetch teams that are waiting for approval
$stmt = $pdo->query("SELECT t.*, m.fullname as chair_name FROM panel_teams t 
                     JOIN panel_members m ON t.chair_id = m.id 
                     WHERE t.status = 'pending'");
$pending_teams = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin | Team Approvals</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 p-10">
    <div class="max-w-5xl mx-auto">
        <h2 class="text-3xl font-black text-slate-900 mb-8 uppercase tracking-tight">Team Deployment Requests</h2>
        
        <div class="grid gap-6">
            <?php foreach ($pending_teams as $team): ?>
            <div class="bg-white p-8 rounded-[2rem] border border-slate-200 shadow-sm flex justify-between items-center">
                <div>
                    <span class="text-[10px] font-black text-indigo-500 uppercase tracking-widest">New Team Request</span>
                    <h3 class="text-xl font-bold text-slate-800"><?= htmlspecialchars($team['team_name']) ?></h3>
                    <p class="text-sm text-slate-500">Chair: <span class="font-bold text-slate-700"><?= $team['chair_name'] ?></span></p>
                    
                    <div class="mt-4 flex flex-wrap gap-2">
                        <?php
                        // Fetch the members for this specific team
                        $mStmt = $pdo->prepare("SELECT m.fullname FROM team_assignments ta JOIN panel_members m ON ta.registered_member_id = m.id WHERE ta.team_id = ?");
                        $mStmt->execute([$team['id']]);
                        while($row = $mStmt->fetch()) {
                            echo '<span class="px-3 py-1 bg-slate-100 rounded-lg text-[10px] font-bold text-slate-600">'. $row['fullname'] .'</span>';
                        }
                        ?>
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <a href="process_team.php?id=<?= $team['id'] ?>&status=active" class="px-6 py-3 bg-indigo-600 text-white rounded-xl font-bold text-sm">Approve</a>
                    <a href="process_team.php?id=<?= $team['id'] ?>&status=rejected" class="px-6 py-3 bg-red-50 text-red-500 rounded-xl font-bold text-sm">Reject</a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if(!$pending_teams): ?>
                <p class="text-center text-slate-400 py-20 border-2 border-dashed rounded-[2rem]">No pending team deployments.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>