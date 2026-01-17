<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['student_id'];
$show_success = false;

// --- HANDLE SELECTION SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selected_students'])) {
    $selected_students = $_POST['selected_students'];
    
    try {
        $stmt_request = $pdo->prepare("INSERT IGNORE INTO group_requests (sender_id, receiver_id, status) VALUES (?, ?, 'pending')");
        foreach ($selected_students as $receiver_id) {
            $stmt_request->execute([$current_user_id, $receiver_id]);
        }
        $show_success = true; 
    } catch (PDOException $e) {
        $error_msg = "Error: " . $e->getMessage();
    }
}

// --- FETCH STUDENTS WITH TRANSITIVE RELATIONSHIP STATUS ---
try {
    // This query uses a Recursive CTE to find EVERYONE in your current group chain
    $stmt = $pdo->prepare("
        WITH RECURSIVE group_chain AS (
            SELECT ? AS student_id
            UNION
            SELECT CASE WHEN r.sender_id = gc.student_id THEN r.receiver_id ELSE r.sender_id END
            FROM group_requests r
            JOIN group_chain gc ON (r.sender_id = gc.student_id OR r.receiver_id = gc.student_id)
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
            -- Check if they are in the recursive group chain
            (SELECT COUNT(*) FROM group_chain WHERE student_id = s.id) as is_in_group,
            -- Check if a direct pending request already exists
            (SELECT status FROM group_requests 
             WHERE sender_id = ? AND receiver_id = s.id AND status = 'pending' LIMIT 1) as sent_pending
        FROM students s
        WHERE s.id != ?
        ORDER BY s.fullname ASC
    ");
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Fallback for older database versions
    $stmt = $pdo->prepare("
        SELECT s.*,
        (SELECT COUNT(*) FROM group_requests r 
         WHERE r.status = 'accepted' AND 
         ( (r.sender_id = s.id AND r.receiver_id = ?) OR (r.sender_id = ? AND r.receiver_id = s.id) )
        ) as is_in_group,
        (SELECT status FROM group_requests WHERE sender_id = ? AND receiver_id = s.id AND status = 'pending') as sent_pending
        FROM students s WHERE s.id != ? ORDER BY s.fullname ASC
    ");
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Members | StudentHub</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .modal-active { overflow: hidden; }
        .fade-in { animation: fadeIn 0.3s ease-out; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>
</head>

<body class="bg-[#F8FAFC] flex min-h-screen">

<?php include('sidebar.php'); ?>

<div id="confirmModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-[2rem] shadow-2xl max-w-md w-full overflow-hidden fade-in p-8 text-center">
        <div class="w-20 h-20 bg-indigo-50 text-indigo-600 rounded-3xl flex items-center justify-center mx-auto mb-6">
            <i data-lucide="send" class="w-10 h-10"></i>
        </div>
        <h3 class="text-2xl font-black text-gray-800 mb-2">Send Invites?</h3>
        <p class="text-gray-500 font-medium mb-8">You are about to invite <span id="selectedCount" class="font-bold text-indigo-600">0</span> students to join your group chain.</p>
        
        <div class="flex flex-col gap-3">
            <button type="button" onclick="submitForm()" class="w-full py-4 bg-gray-900 text-white font-bold rounded-2xl hover:bg-black transition-all shadow-xl active:scale-95">
                Confirm & Send
            </button>
            <button type="button" onclick="closeModal('confirmModal')" class="w-full py-4 text-gray-400 font-bold hover:text-gray-600">
                Cancel
            </button>
        </div>
    </div>
</div>

<?php if ($show_success): ?>
<div id="successModal" class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-[2rem] shadow-2xl max-w-sm w-full p-10 text-center fade-in">
        <div class="w-20 h-20 bg-emerald-500 text-white rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-lg shadow-emerald-200">
            <i data-lucide="check" class="w-12 h-12"></i>
        </div>
        <h3 class="text-2xl font-black text-gray-800 mb-2">Success!</h3>
        <p class="text-gray-500 font-medium mb-8">Requests have been delivered to their inbox.</p>
        <button type="button" onclick="closeModal('successModal')" class="w-full py-4 bg-gray-900 text-white font-bold rounded-2xl">Awesome</button>
    </div>
</div>
<?php endif; ?>

<main class="flex-1 ml-64 p-12">
    <form id="selectionForm" method="POST">
        <header class="mb-10 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">Find Members</h1>
                <p class="text-gray-600 font-medium italic">Building a group connects you to everyone in their network</p>
            </div>

            <button type="button" onclick="openConfirmModal()"
                class="bg-gray-900 text-white px-8 py-4 rounded-2xl font-bold hover:bg-black flex items-center gap-3 transition-all active:scale-95 shadow-2xl shadow-gray-200">
                <i data-lucide="user-plus" class="w-5 h-5"></i>
                Send Invitations
            </button>
        </header>

        

        <div class="bg-white rounded-[2.5rem] shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-gray-100">
                    <tr>
                        <th class="p-6 text-center w-20">
                            <input type="checkbox" id="selectAll" class="w-5 h-5 text-indigo-600 border-gray-300 rounded-lg cursor-pointer">
                        </th>
                        <th class="p-6 text-[10px] font-black uppercase tracking-widest text-gray-400">Student Profile</th>
                        <th class="p-6 text-[10px] font-black uppercase tracking-widest text-gray-400">Academic Info</th>
                        <th class="p-6 text-[10px] font-black uppercase tracking-widest text-gray-400 text-center">Availability</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-50">
                    <?php if ($students): ?>
                        <?php foreach ($students as $row): 
                            $isGroupmate = ($row['is_in_group'] > 0);
                            $isPending = ($row['sent_pending'] === 'pending');
                        ?>
                            <tr class="<?= $isGroupmate ? 'bg-slate-50/50' : 'hover:bg-indigo-50/30' ?> transition-all group">
                                <td class="p-6 text-center">
                                    <?php if ($isGroupmate): ?>
                                        <div class="w-10 h-10 bg-emerald-50 text-emerald-500 rounded-xl flex items-center justify-center mx-auto">
                                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                                        </div>
                                    <?php elseif ($isPending): ?>
                                        <div class="w-10 h-10 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center mx-auto">
                                            <i data-lucide="timer" class="w-5 h-5"></i>
                                        </div>
                                    <?php else: ?>
                                        <input type="checkbox" name="selected_students[]" value="<?= $row['id'] ?>" class="student-checkbox w-5 h-5 text-indigo-600 border-gray-300 rounded-lg cursor-pointer">
                                    <?php endif; ?>
                                </td>
                                <td class="p-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-2xl overflow-hidden bg-white shadow-sm border border-gray-100 p-0.5">
                                            <?php if (!empty($row['profile_image'])): ?>
                                                <img src="uploads/<?= htmlspecialchars($row['profile_image']) ?>" class="w-full h-full object-cover rounded-[0.9rem]">
                                            <?php else: ?>
                                                <div class="w-full h-full flex items-center justify-center bg-indigo-50 text-indigo-500 font-bold rounded-[0.9rem]">
                                                    <?= strtoupper(substr($row['fullname'], 0, 1)) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="font-extrabold text-gray-800"><?= htmlspecialchars($row['fullname']) ?></p>
                                            <p class="text-[11px] text-gray-400 font-medium"><?= htmlspecialchars($row['email']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-6">
                                    <p class="text-xs font-black text-indigo-600 uppercase tracking-tight"><?= htmlspecialchars($row['course']) ?></p>
                                    <p class="text-[10px] text-gray-400 font-bold mt-1">YEAR <?= htmlspecialchars($row['year_level']) ?> • SEC <?= htmlspecialchars($row['section']) ?></p>
                                </td>
                                <td class="p-6 text-center">
                                    <?php if ($isGroupmate): ?>
                                        <span class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase tracking-widest">
                                            Groupmate
                                        </span>
                                    <?php elseif ($isPending): ?>
                                        <span class="inline-flex items-center px-4 py-1.5 rounded-full bg-amber-100 text-amber-700 text-[10px] font-black uppercase tracking-widest">
                                            Invited
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-300 text-[10px] font-black uppercase tracking-[0.2em]">Open to Join</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="p-20 text-center text-gray-300 font-bold italic">No available students found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
</main>

<script>
    lucide.createIcons();

    function openConfirmModal() {
        const checkboxes = document.querySelectorAll('.student-checkbox:checked');
        if (checkboxes.length === 0) {
            alert('Please select at least one student.');
            return;
        }
        document.getElementById('selectedCount').innerText = checkboxes.length;
        document.getElementById('confirmModal').classList.replace('hidden', 'flex');
        document.body.classList.add('modal-active');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.replace('flex', 'hidden');
        document.body.classList.remove('modal-active');
    }

    function submitForm() {
        document.getElementById('selectionForm').submit();
    }

    document.getElementById('selectAll').addEventListener('change', function () {
        document.querySelectorAll('.student-checkbox').forEach(cb => {
            cb.checked = this.checked;
        });
    });
</script>
</body>
</html>