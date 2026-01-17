<?php
session_start();
include('../config/db.php');

// Redirect if not logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['student_id'];

// --- FETCH TRANSITIVE GROUPMATES ---
try {
    /**
     * THE FIX: This query uses a Recursive CTE to find all members of the team "cluster".
     * It treats sender_id and receiver_id as equal links.
     * If A invites B, the CASE statement ensures B sees A, and A sees B.
     */
    $stmt = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            -- Base case: Start with the current logged-in user
            SELECT ? AS student_id
            UNION
            -- Recursive step: find anyone connected to the IDs already in the network
            -- We check BOTH sender_id and receiver_id to make it bidirectional
            SELECT DISTINCT CASE 
                WHEN r.sender_id = gn.student_id THEN r.receiver_id 
                ELSE r.sender_id 
            END
            FROM group_requests r
            JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
            WHERE r.status = 'accepted'
        )
        SELECT 
            s.id, 
            s.fullname, 
            s.email, 
            s.course, 
            s.year_level, 
            s.section, 
            s.profile_image,
            -- Subquery to find the date the connection was officially formed
            (SELECT MIN(created_at) FROM group_requests 
             WHERE ((sender_id = s.id AND receiver_id = ?) 
                OR (receiver_id = s.id AND sender_id = ?))
             AND status = 'accepted') as joined_date
        FROM students s
        JOIN group_network gn ON s.id = gn.student_id
        WHERE s.id != ?
        ORDER BY s.fullname ASC
    ");
    // We pass the current_user_id multiple times to fill the positional parameters (?)
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id]);
    $groupmates = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Fallback for older MySQL versions that don't support WITH RECURSIVE
    $stmt = $pdo->prepare("
        SELECT DISTINCT s.*, r.created_at as joined_date
        FROM students s
        JOIN group_requests r ON (s.id = r.sender_id OR s.id = r.receiver_id)
        WHERE r.status = 'accepted'
        AND (r.sender_id = ? OR r.receiver_id = ?)
        AND s.id != ?
    ");
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id]);
    $groupmates = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Group | StudentHub</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .team-card:hover .profile-ring { transform: scale(1.1) rotate(5deg); }
        .profile-ring { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .modal-bg { background-color: rgba(15, 23, 42, 0.8); backdrop-filter: blur(8px); }
    </style>
</head>

<body class="bg-[#F8FAFC] flex min-h-screen">

<?php include('sidebar.php'); ?>

<main class="flex-1 ml-64 p-12">
    <header class="mb-12 flex justify-between items-end">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">My Group</h1>
            <p class="text-gray-600 font-medium italic">
                You are currently in a group with <span class="text-indigo-600 font-bold"><?= count($groupmates) ?></span> members
            </p>
        </div>
        
        <div class="flex items-center gap-4">
            <button onclick="openModal('leave')" class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-red-500 hover:text-white hover:bg-red-500 border-2 border-red-500/20 px-6 py-3 rounded-2xl transition-all">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                Leave Group
            </button>

            <a href="select_member.php" class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-white bg-gray-900 hover:bg-black px-6 py-3 rounded-2xl shadow-xl shadow-gray-200 transition-all active:scale-95">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                Add Member
            </a>
        </div>
    </header>

    <?php if ($groupmates): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($groupmates as $member): ?>
                <div class="team-card bg-white rounded-[2.5rem] shadow-sm border border-gray-100 overflow-hidden flex flex-col items-center p-8 transition-all hover:shadow-2xl hover:border-indigo-100">
                    
                    <div class="relative mb-6">
                        <div class="profile-ring w-28 h-28 rounded-[2rem] p-1 bg-gradient-to-tr from-indigo-500 to-purple-400 shadow-xl shadow-indigo-100">
                            <div class="w-full h-full rounded-[1.8rem] border-4 border-white overflow-hidden bg-gray-50">
                                <?php if (!empty($member['profile_image']) && $member['profile_image'] !== 'default_avatar.png'): ?>
                                    <img src="uploads/<?= htmlspecialchars($member['profile_image']) ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center bg-indigo-50 text-indigo-500 font-black text-3xl">
                                        <?= strtoupper(substr($member['fullname'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="absolute -bottom-2 -right-2 bg-emerald-500 w-6 h-6 rounded-full border-4 border-white shadow-sm"></div>
                    </div>

                    <div class="text-center mb-8 w-full">
                        <h3 class="text-xl font-extrabold text-gray-800 truncate px-2"><?= htmlspecialchars($member['fullname']) ?></h3>
                        <p class="text-indigo-600 font-black text-[10px] uppercase tracking-[0.2em] mt-1"><?= htmlspecialchars($member['course'] ?? 'N/A') ?></p>
                        
                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                            <span class="px-3 py-1 bg-gray-100 text-gray-500 text-[10px] font-bold rounded-full">YEAR <?= htmlspecialchars($member['year_level'] ?? 'N/A') ?></span>
                            <span class="px-3 py-1 bg-gray-100 text-gray-500 text-[10px] font-bold rounded-full">SEC <?= htmlspecialchars($member['section'] ?? 'N/A') ?></span>
                        </div>
                    </div>

                    <div class="w-full space-y-3">
                        <div class="flex items-center gap-3 text-gray-500 text-xs font-medium bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            <i data-lucide="mail" class="w-4 h-4 text-indigo-400"></i>
                            <span class="truncate"><?= htmlspecialchars($member['email']) ?></span>
                        </div>

                        <button onclick="openModal('remove', <?= $member['id'] ?>, '<?= htmlspecialchars($member['fullname']) ?>')" 
                                class="flex items-center justify-center gap-2 w-full py-4 text-xs font-black uppercase tracking-widest text-red-400 hover:text-red-600 hover:bg-red-50 rounded-2xl transition-all">
                            <i data-lucide="user-minus" class="w-4 h-4"></i>
                            Remove Member
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="flex flex-col items-center justify-center py-32 bg-white rounded-[3rem] border-2 border-dashed border-gray-100 shadow-inner">
            <div class="w-24 h-24 bg-slate-50 text-slate-200 rounded-full flex items-center justify-center mb-6">
                <i data-lucide="users" class="w-12 h-12"></i>
            </div>
            <h3 class="text-2xl font-black text-gray-800 mb-2">Solo?</h3>
            <p class="text-gray-400 font-medium mb-8 text-center max-w-xs">Everything is better with a team. Find your groupmates today.</p>
            <a href="select_member.php" class="bg-gray-900 text-white px-10 py-4 rounded-2xl font-black text-sm uppercase tracking-widest hover:bg-black transition-all shadow-xl shadow-gray-200 active:scale-95">
                Browse Directory
            </a>
        </div>
    <?php endif; ?>
</main>

<div id="confirmModal" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-6 modal-bg">
    <div class="bg-white rounded-[2.5rem] max-w-sm w-full shadow-2xl overflow-hidden p-10 text-center animate-in fade-in zoom-in duration-300">
        <div id="modalIcon" class="w-20 h-20 bg-red-50 text-red-500 rounded-3xl flex items-center justify-center mx-auto mb-6 rotate-3">
            <i data-lucide="shield-alert" class="w-10 h-10"></i>
        </div>
        <h3 id="modalTitle" class="text-2xl font-black text-gray-900 mb-3 tracking-tight">Are you sure?</h3>
        <p id="modalDescription" class="text-gray-500 text-sm font-medium mb-10 leading-relaxed">This will disconnect the student from the group.</p>
        
        <div class="flex flex-col gap-3">
            <a id="confirmBtn" href="#" class="w-full py-4 bg-red-600 text-white font-black text-xs uppercase tracking-widest rounded-2xl hover:bg-red-700 transition-all shadow-lg shadow-red-200">
                Confirm Action
            </a>
            <button onclick="closeModal()" class="w-full py-4 bg-gray-50 text-gray-400 font-black text-xs uppercase tracking-widest rounded-2xl hover:bg-gray-100 transition-all">
                Cancel
            </button>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();

    const modal = document.getElementById('confirmModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalDesc = document.getElementById('modalDescription');
    const confirmBtn = document.getElementById('confirmBtn');

    function openModal(type, id = null, name = '') {
        modal.classList.remove('hidden');
        if (type === 'remove') {
            modalTitle.innerText = "Remove Member";
            modalDesc.innerText = `Are you sure you want to remove ${name} from your team? This will break your shared connection.`;
            confirmBtn.href = `actions/remove_member.php?id=${id}`;
        } else if (type === 'leave') {
            modalTitle.innerText = "Leave Group";
            modalDesc.innerText = "You will lose access to all shared connections in this cluster. This cannot be undone.";
            confirmBtn.href = 'actions/leave_group.php';
        }
    }

    function closeModal() {
        modal.classList.add('hidden');
    }

    window.onclick = function(event) {
        if (event.target == modal) closeModal();
    }
</script>
</body>
</html>