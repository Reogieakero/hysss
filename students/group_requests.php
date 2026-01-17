<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['student_id'];
$show_modal = false;
$modal_msg = "";

// --- HANDLE ACTIONS (Accept/Decline) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['request_id'])) {
    $request_id = $_POST['request_id'];
    
    try {
        if ($_POST['action'] === 'accept') {
            $stmt = $pdo->prepare("UPDATE group_requests SET status = 'accepted' WHERE id = ? AND receiver_id = ?");
            $stmt->execute([$request_id, $current_user_id]);
            $modal_msg = "Invitation accepted successfully!";
        } else {
            $stmt = $pdo->prepare("UPDATE group_requests SET status = 'declined_history' WHERE id = ? AND receiver_id = ?");
            $stmt->execute([$request_id, $current_user_id]);
            $modal_msg = "Invitation declined.";
        }
        $show_modal = true;
    } catch (PDOException $e) {
        $modal_msg = "Error: " . $e->getMessage();
        $show_modal = true;
    }
}

// --- FETCH PENDING REQUESTS ---
$stmt_pending = $pdo->prepare("
    SELECT r.id AS request_id, s.fullname, s.course, s.profile_image, s.id as id_number, r.created_at
    FROM group_requests r
    JOIN students s ON r.sender_id = s.id
    WHERE r.receiver_id = ? AND r.status = 'pending'
    ORDER BY r.created_at DESC
");
$stmt_pending->execute([$current_user_id]);
$requests = $stmt_pending->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Group Requests | StudentHub</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        /* Hide scrollbar for Chrome, Safari and Opera */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        /* Hide scrollbar for IE, Edge and Firefox */
        .no-scrollbar {
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
        }

        .fade-in { animation: fadeIn 0.3s ease-out; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        
        .atm-card {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
            z-index: 10;
        }
        .atm-card:hover { transform: translateY(-5px); }
        .atm-card::after {
            content: '';
            position: absolute;
            top: -50%; left: -50%; width: 200%; height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
        }

        main { position: relative; z-index: 1; }
        form { position: relative; z-index: 50; pointer-events: auto !important; }
        button { cursor: pointer !important; }
    </style>
</head>

<body class="bg-gray-100 flex min-h-screen font-sans overflow-x-hidden no-scrollbar">

<?php include('sidebar.php'); ?>

<main class="flex-1 ml-64 p-10 no-scrollbar">
    <header class="mb-10">
        <h1 class="text-3xl font-bold text-gray-800">Group Requests</h1>
        <p class="text-gray-600 font-medium italic">Manage your incoming member invitations</p>
    </header>

    <div class="max-w-6xl">
        <h2 class="text-lg font-bold text-gray-700 flex items-center gap-2 mb-6">
            <i data-lucide="credit-card" class="w-5 h-5 text-indigo-500"></i>
            Active Membership Invitations
        </h2>

        <?php if ($requests): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($requests as $req): ?>
                    <div class="atm-card rounded-2xl shadow-xl p-6 text-white min-h-[220px] flex flex-col justify-between">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-8 bg-yellow-400/80 rounded-md shadow-inner mb-2 relative overflow-hidden">
                                <div class="absolute inset-0 border border-black/10 flex flex-col justify-evenly">
                                    <div class="h-[1px] bg-black/20 w-full"></div>
                                    <div class="h-[1px] bg-black/20 w-full"></div>
                                    <div class="h-[1px] bg-black/20 w-full"></div>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] font-bold text-white/50 uppercase tracking-[0.2em]">Sender ID</p>
                                <p class="text-xs font-mono">#<?= htmlspecialchars($req['id_number'] ?? '0000-00') ?></p>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 my-2">
                            <div class="w-14 h-14 rounded-full border-2 border-white/30 overflow-hidden bg-white/10 shrink-0">
                                <?php if (!empty($req['profile_image'])): ?>
                                    <img src="uploads/<?= htmlspecialchars($req['profile_image']) ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center font-bold text-lg bg-emerald-600/20 text-white">
                                        <?= strtoupper(substr($req['fullname'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold tracking-wide truncate"><?= htmlspecialchars($req['fullname']) ?></h3>
                                <p class="text-xs text-emerald-400 font-medium"><?= htmlspecialchars($req['course']) ?></p>
                            </div>
                        </div>

                        <div class="flex justify-between items-end mt-4">
                            <div>
                                <p class="text-[8px] uppercase text-white/40 tracking-widest font-bold">Received On</p>
                                <p class="text-[10px] font-mono"><?= date('M d, Y', strtotime($req['created_at'])) ?></p>
                            </div>
                            <form action="group_requests.php" method="POST" class="flex gap-2 relative z-50">
                                <input type="hidden" name="request_id" value="<?= $req['request_id'] ?>">
                                <button type="submit" name="action" value="accept" class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-lg transition-all shadow-md active:scale-95">
                                    ACCEPT
                                </button>
                                <button type="submit" name="action" value="decline" class="px-4 py-2 bg-red-500/20 hover:bg-red-500 text-white text-xs font-bold rounded-lg border border-red-500/50 transition-all active:scale-95">
                                    DECLINE
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="flex flex-col items-center justify-center py-20 bg-white rounded-3xl border-2 border-dashed border-gray-200 w-full">      
                <i data-lucide="mailbox" class="w-12 h-12 mb-4 opacity-20"></i>
                <p class="text-lg font-medium italic">No invitations currently available.</p>
                <p class="text-sm">You'll see new group requests here when they arrive.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php if ($show_modal): ?>
<div id="actionModal" class="fixed inset-0 z-[999] flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full overflow-hidden fade-in">
        <div class="p-8 text-center">
            <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="shield-check" class="w-8 h-8"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-2">Request Processed</h3>
            <p class="text-gray-500 text-sm italic"><?= htmlspecialchars($modal_msg) ?></p>
        </div>
        <div class="p-4 pt-0">
            <button type="button" onclick="window.location.href='group_requests.php'" class="w-full py-3 bg-emerald-600 text-white font-bold rounded-2xl hover:bg-emerald-700 transition-all shadow-lg active:scale-95">
                Continue
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    lucide.createIcons();
</script>
</body>
</html>