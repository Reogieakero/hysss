<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Security Check
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }

$members = $pdo->query("SELECT * FROM panel_members ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Approvals | DocTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        /* Custom ring for search bar */
        .search-focus:focus-within { ring: 2px; ring-color: #4f46e5; border-color: #4f46e5; }
    </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
    <?php include('sidebar.php'); ?>
    
    <main class="flex-1 p-12">
        <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-black text-gray-900">Faculty Account Approvals</h1>
                <p class="text-gray-500 text-sm font-medium mt-1">Manage registration requests from panel members and advisers.</p>
            </div>

            <div class="relative w-full md:w-80 search-focus transition-all group">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm group-focus-within:text-indigo-600"></i>
                <input type="text" id="facultySearch" onkeyup="filterFaculty()" placeholder="Search name, email, or status..." 
                       class="w-full pl-11 pr-4 py-3 bg-white border border-gray-200 rounded-2xl text-sm font-semibold focus:outline-none shadow-sm transition-all">
            </div>
        </header>
        
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <table class="w-full text-left" id="facultyTable">
                <thead class="bg-gray-50 border-b">
                    <tr class="text-[10px] uppercase tracking-widest text-gray-400 font-black">
                        <th class="px-8 py-4">Faculty Member</th>
                        <th class="px-8 py-4">Status</th>
                        <th class="px-8 py-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($members as $m): ?>
                    <tr class="searchable-row transition-colors hover:bg-gray-50/50">
                        <td class="px-8 py-4 flex items-center gap-4">
                            <img src="../panel_member/uploads/<?= htmlspecialchars($m['profile_image']) ?>" 
                                 class="w-12 h-12 rounded-xl object-cover border border-gray-100 shadow-sm"
                                 onerror="this.src='../panel_member/uploads/default_avatar.png'">
                            <div>
                                <p class="font-bold text-gray-900 faculty-name"><?= htmlspecialchars($m['fullname']) ?></p>
                                <p class="text-xs text-gray-500 faculty-email"><?= htmlspecialchars($m['email']) ?></p>
                            </div>
                        </td>
                        <td class="px-8 py-4">
                            <span class="status-badge px-3 py-1 rounded-full text-[10px] font-black uppercase <?= $m['status'] == 'approved' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' ?>">
                                <?= htmlspecialchars($m['status']) ?>
                            </span>
                        </td>
                        <td class="px-8 py-4 text-right">
                            <?php if ($m['status'] == 'pending'): ?>
                                <a href="panel_update_status.php?id=<?= $m['id'] ?>&status=approved" class="text-indigo-600 font-bold text-xs hover:underline">Approve</a>
                                <a href="panel_update_status.php?id=<?= $m['id'] ?>&status=rejected" class="text-red-500 font-bold text-xs hover:underline ml-4">Reject</a>
                            <?php else: ?>
                                <span class="text-gray-300 text-[10px] font-black uppercase tracking-widest">No Actions</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <tr id="noResults" class="hidden">
                        <td colspan="3" class="px-8 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-user-slash text-gray-200 text-4xl mb-3"></i>
                                <p class="text-gray-400 text-sm font-medium">No faculty members found matching your search.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>

    <script>
        function filterFaculty() {
            const input = document.getElementById('facultySearch');
            const filter = input.value.toLowerCase();
            const rows = document.querySelectorAll('.searchable-row');
            const noResults = document.getElementById('noResults');
            let visibleCount = 0;

            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                if (text.includes(filter)) {
                    row.style.display = "";
                    visibleCount++;
                } else {
                    row.style.display = "none";
                }
            });

            // Show empty state if nothing found
            if (visibleCount === 0) {
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
        }
    </script>
</body>
</html>