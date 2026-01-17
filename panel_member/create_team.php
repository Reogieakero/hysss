<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['panel_id'])) {
    header("Location: login.php");
    exit();
}

$chair_id = $_SESSION['panel_id'];
$chair_name = $_SESSION['panel_name'];

// --- SUBJECT CODE GENERATOR ---
function generateSubjectCode($length = 4) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; 
    return 'SUB-' . substr(str_shuffle($chars), 0, $length);
}
$subject_code = generateSubjectCode();

// Fetch approved faculty members (EXCLUDING the logged-in chair)
$stmt = $pdo->prepare("SELECT id, fullname, department FROM panel_members WHERE status = 'approved' AND id != ?");
$stmt->execute([$chair_id]);
$registered_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Team | DocTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="bg-[#F8FAFC] flex min-h-screen">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 flex flex-col">
        <header class="h-24 bg-white border-b border-slate-200 px-12 flex justify-between items-center sticky top-0 z-10 glass-card">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Create New Team</h1>
                <div class="flex items-center gap-2 text-slate-500 text-xs">
                    <span>Teams</span>
                    <i data-lucide="chevron-right" class="w-3 h-3"></i>
                    <span class="text-indigo-600 font-bold">Awaiting Admin Approval</span>
                </div>
            </div>
            
            <div class="flex items-center gap-4 bg-slate-50 px-4 py-2 rounded-2xl border border-slate-100">
                <div class="text-right">
                    <p class="text-[10px] font-black uppercase text-slate-400 leading-none">Logged in as</p>
                    <p class="text-sm font-bold text-slate-700"><?= htmlspecialchars($chair_name) ?></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center text-white font-bold shadow-lg shadow-indigo-200">
                    <?= strtoupper(substr($chair_name, 0, 1)) ?>
                </div>
            </div>
        </header>

        <section class="p-12 max-w-5xl mx-auto w-full">
            <form action="panel_auth.php?action=create_team" method="POST" class="space-y-8">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-1">
                        <h3 class="text-lg font-bold text-slate-800">Team Identity</h3>
                        <p class="text-sm text-slate-500 mt-1 leading-relaxed">Define the team name and subject code. <b>Note:</b> This team will not be active until an administrator approves the request.</p>
                    </div>
                    
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white p-8 rounded-[2rem] border border-slate-200 shadow-sm">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-[11px] font-black uppercase tracking-widest text-slate-400 mb-2">Team Designation</label>
                                    <input type="text" name="team_name" required placeholder="e.g. BSIT Thesis Panel - Group A" 
                                           class="w-full px-6 py-4 rounded-2xl border border-slate-200 focus:border-indigo-500 outline-none transition-all text-slate-700 font-medium">
                                </div>
                                
                                <div>
                                    <label class="block text-[11px] font-black uppercase tracking-widest text-indigo-500 mb-2">Subject Code</label>
                                    <div class="relative">
                                        <input type="text" name="subject_code" value="<?= $subject_code ?>" readonly 
                                               class="w-full px-6 py-4 rounded-2xl border-2 border-indigo-100 bg-indigo-50 text-indigo-700 font-black tracking-widest text-center">
                                        <div class="absolute -top-2 -right-2 bg-amber-500 text-white text-[8px] font-bold px-2 py-1 rounded shadow-md uppercase">Pending Approval</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 pt-8 border-t border-slate-200">
                    <div class="lg:col-span-1">
                        <h3 class="text-lg font-bold text-slate-800">Panel Composition</h3>
                        <p class="text-sm text-slate-500 mt-1 leading-relaxed">Add approved faculty members to your committee. You (<?= htmlspecialchars($chair_name) ?>) are automatically assigned as the <b>Chair</b>.</p>
                    </div>

                    <div class="lg:col-span-2">
                        <div class="bg-white p-8 rounded-[2rem] border border-slate-200 shadow-sm">
                            <div class="mb-4">
                                <label class="block text-[11px] font-black uppercase tracking-widest text-slate-400 mb-2">Panel Chair (You)</label>
                                <div class="w-full px-6 py-4 rounded-2xl border border-indigo-200 bg-indigo-50/50 text-indigo-700 font-bold text-sm flex items-center gap-2">
                                    <i data-lucide="crown" class="w-4 h-4 text-amber-500"></i>
                                    <?= htmlspecialchars($chair_name) ?>
                                </div>
                            </div>

                            <div id="members-container" class="space-y-4">
                                <div class="group flex gap-3 items-start">
                                    <div class="flex-1 relative">
                                        <select name="members[]" required class="appearance-none w-full px-6 py-4 rounded-2xl border border-slate-200 bg-slate-50/50 outline-none text-slate-700 font-medium text-sm">
                                            <option value="" disabled selected>Choose a Faculty Member</option>
                                            <?php foreach ($registered_members as $rm): ?>
                                                <option value="<?= $rm['id'] ?>"><?= htmlspecialchars($rm['fullname']) ?> (<?= $rm['department'] ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="absolute right-6 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">
                                            <i data-lucide="chevron-down" class="w-5 h-5"></i>
                                        </div>
                                    </div>
                                    <div class="w-14"></div>
                                </div>
                            </div>

                            <button type="button" onclick="addMember()" class="mt-6 flex items-center gap-3 px-6 py-4 rounded-2xl bg-slate-900 text-white text-sm font-bold hover:bg-indigo-600 transition-all shadow-lg active:scale-95">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                <span>Add Member to Panel</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-8">
                    <button type="submit" class="group flex items-center gap-4 px-10 py-5 rounded-[2rem] bg-indigo-600 text-white font-black uppercase tracking-widest hover:bg-black transition-all shadow-2xl shadow-indigo-200 active:scale-95">
                        <span>Send Approval Request</span>
                        <i data-lucide="send" class="w-5 h-5 group-hover:translate-x-1 transition-transform"></i>
                    </button>
                </div>
            </form>
        </section>
    </main>

    <script>
        lucide.createIcons();
        function addMember() {
            const container = document.getElementById('members-container');
            const div = document.createElement('div');
            div.className = "group flex gap-3 items-start animate-in fade-in slide-in-from-top-4 duration-300";
            div.innerHTML = `
                <div class="flex-1 relative">
                    <select name="members[]" required class="appearance-none w-full px-6 py-4 rounded-2xl border border-slate-200 bg-slate-50/50 outline-none text-slate-700 font-medium text-sm">
                        <option value="" disabled selected>Choose a Faculty Member</option>
                        <?php foreach ($registered_members as $rm): ?>
                            <option value="<?= $rm['id'] ?>"><?= htmlspecialchars($rm['fullname']) ?> (<?= $rm['department'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="w-14 h-14 rounded-2xl flex items-center justify-center border border-red-100 text-red-400 hover:bg-red-500 hover:text-white transition-all shadow-sm">
                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                </button>`;
            container.appendChild(div);
            lucide.createIcons();
        }
    </script>
</body>
</html>