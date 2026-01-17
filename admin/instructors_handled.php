<?php
session_start();
include('../config/db.php');

// Admin Auth Check
if (!isset($_SESSION['admin_id'])) {
    // header("Location: ../login.php"); 
}

try {
    /**
     * UPDATED SQL LOGIC:
     * 1. advisor_count: Counts from 'project_applications' where the instructor is the adviser AND status is NOT rejected.
     * 2. panel_count: Counts from 'assigned_panels' where role is 'panel'.
     * 3. chair_count: Counts from 'assigned_panels' where role is 'chair'.
     */
    $query = "
        SELECT 
            pm.id, 
            pm.fullname, 
            pm.department, 
            pm.profile_image,
            (SELECT COUNT(*) FROM project_applications WHERE adviser_id = pm.id AND status != 'rejected') as advisor_count,
            (SELECT COUNT(*) FROM assigned_panels WHERE instructor_id = pm.id AND role = 'panel') as panel_count,
            (SELECT COUNT(*) FROM assigned_panels WHERE instructor_id = pm.id AND role = 'chair') as chair_count
        FROM panel_members pm
        WHERE pm.status = 'approved'
        ORDER BY pm.fullname ASC
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $instructors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructors Handled | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body class="flex">

    <?php include('sidebar.php'); ?>

    <main class="flex-1 p-10">
        <header class="mb-10">
            <div class="flex items-center gap-3 mb-2">
                <span class="bg-indigo-100 text-indigo-600 text-[10px] font-black uppercase tracking-[0.2em] px-3 py-1 rounded-full">Faculty Workload</span>
            </div>
            <h1 class="text-3xl font-extrabold text-slate-900">Instructors Handled</h1>
            <p class="text-slate-500 font-medium">Real-time counts based on Project Applications (excluding rejected) and Team Assignments.</p>
        </header>

        <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50">
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">Instructor</th>
                        <th class="px-6 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center">As Adviser</th>
                        <th class="px-6 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center">As Panel Member</th>
                        <th class="px-6 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center">As Chair</th>
                        <th class="px-6 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center">Total Load</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if (empty($instructors)): ?>
                        <tr>
                            <td colspan="5" class="px-8 py-10 text-center text-slate-400 font-medium">No instructors found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($instructors as $row): 
                            $total_load = $row['advisor_count'] + $row['panel_count'] + $row['chair_count'];
                        ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-4">
                                        <img src="../panel_member/uploads/<?= htmlspecialchars($row['profile_image'] ?? 'default_avatar.png') ?>" 
                                             class="w-12 h-12 rounded-2xl object-cover border-2 border-white shadow-sm"
                                             onerror="this.src='../panel_member/uploads/default_avatar.png'">
                                        <div>
                                            <p class="font-bold text-slate-800"><?= htmlspecialchars($row['fullname']) ?></p>
                                            <p class="text-xs text-slate-400 font-medium"><?= htmlspecialchars($row['department']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                
                                <td class="px-6 py-5 text-center">
                                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl <?= ($row['advisor_count'] > 0) ? 'bg-blue-100 text-blue-600' : 'bg-slate-50 text-slate-300' ?> font-bold">
                                        <?= $row['advisor_count'] ?>
                                    </span>
                                </td>

                                <td class="px-6 py-5 text-center">
                                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl <?= ($row['panel_count'] > 0) ? 'bg-purple-100 text-purple-600' : 'bg-slate-50 text-slate-300' ?> font-bold">
                                        <?= $row['panel_count'] ?>
                                    </span>
                                </td>

                                <td class="px-6 py-5 text-center">
                                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl <?= ($row['chair_count'] > 0) ? 'bg-amber-100 text-amber-600' : 'bg-slate-50 text-slate-300' ?> font-bold">
                                        <?= $row['chair_count'] ?>
                                    </span>
                                </td>

                                <td class="px-6 py-5 text-center">
                                    <?php 
                                        $load_color = ($total_load >= 5) ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600';
                                        if ($total_load == 0) $load_color = 'bg-slate-100 text-slate-400';
                                    ?>
                                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl <?= $load_color ?> font-black text-[10px] uppercase">
                                        <i class="fas fa-briefcase"></i>
                                        <?= $total_load ?> Handled
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>