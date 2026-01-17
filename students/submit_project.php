<?php
session_start();
include('../config/db.php');

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['student_id'];
$message = "";
$status = "";
$team_data = null;
$panel_members = [];

// --- 1. SESSION TIMEOUT LOGIC ---
$timeout_duration = 600; 
if (isset($_SESSION['verified_at'])) {
    if (time() - $_SESSION['verified_at'] > $timeout_duration) {
        unset($_SESSION['verified_team_id']);
        unset($_SESSION['verified_at']);
        $message = "Your session expired. Please re-verify the subject code.";
        $status = "error";
    } else {
        $_SESSION['verified_at'] = time();
    }
}

// --- FETCH LOCK STATUS & GROUP SUBMISSION STATUS ---
$is_locked = false;
$group_already_submitted = false;
$lock_expiry_time = "";

if (isset($_SESSION['verified_team_id'])) {
    $stmt_lock = $pdo->prepare("SELECT is_locked FROM panel_teams WHERE id = ?");
    $stmt_lock->execute([$_SESSION['verified_team_id']]);
    $is_locked = $stmt_lock->fetchColumn();

    $stmt_group_check = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            SELECT ? AS student_id
            UNION
            SELECT CASE WHEN r.sender_id = gn.student_id THEN r.receiver_id ELSE r.sender_id END
            FROM group_requests r
            JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
            WHERE r.status = 'accepted'
        )
        SELECT s.submitted_at, st.fullname 
        FROM submissions s
        JOIN students st ON s.student_id = st.id
        WHERE s.team_id = ? 
        AND s.student_id IN (SELECT student_id FROM group_network)
        AND s.submitted_at > NOW() - INTERVAL 5 HOUR
        ORDER BY s.submitted_at DESC LIMIT 1
    ");
    $stmt_group_check->execute([$current_user_id, $_SESSION['verified_team_id']]);
    $existing_submission = $stmt_group_check->fetch(PDO::FETCH_ASSOC);

    if ($existing_submission) {
        $group_already_submitted = true;
        $uploader_name = ($existing_submission['fullname'] == ($_SESSION['student_name'] ?? '')) ? "You" : $existing_submission['fullname'];
        $lock_expiry_time = date('h:i A', strtotime($existing_submission['submitted_at'] . ' + 5 hours'));
    }
}

// --- 2. HANDLE SUBJECT CODE SEARCH ---
if (isset($_POST['verify_code'])) {
    $code = trim($_POST['subject_code']);
    $stmt = $pdo->prepare("SELECT * FROM panel_teams WHERE subject_code = ? AND status = 'active'");
    $stmt->execute([$code]);
    $team_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($team_data) {
        $m_stmt = $pdo->prepare("
            SELECT m.fullname, 
            (SELECT registered_member_id FROM team_assignments WHERE team_id = t.id ORDER BY id ASC LIMIT 1) as chair_id,
            m.id as member_actual_id
            FROM panel_members m
            JOIN team_assignments ta ON m.id = ta.registered_member_id
            JOIN panel_teams t ON ta.team_id = t.id
            WHERE t.id = ?
            ORDER BY ta.id ASC
        ");
        $m_stmt->execute([$team_data['id']]);
        $panel_members = $m_stmt->fetchAll();
    } else {
        $message = "Invalid Subject Code.";
        $status = "error";
    }
}

// --- 3. CONFIRMATION LOGIC ---
if (isset($_POST['confirm_panel'])) {
    $_SESSION['verified_team_id'] = $_POST['team_id'];
    $_SESSION['verified_at'] = time();
    header("Location: submit_project.php");
    exit();
}

// --- 4. HANDLE SUBMISSIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['verified_team_id'])) {
    if ($is_locked || $group_already_submitted) {
        $message = "Submission restricted.";
        $status = "error";
    } else {
        $current_team = $_SESSION['verified_team_id'];
        if (isset($_POST['google_link']) && !empty($_POST['google_link'])) {
            $link = $_POST['google_link'];
            $stmt = $pdo->prepare("INSERT INTO submissions (student_id, team_id, submission_type, link_url, original_name, submitted_at) VALUES (?, ?, 'link', ?, 'Google Docs Link', NOW())");
            $stmt->execute([$current_user_id, $current_team, $link]);
            header("Location: submit_project.php?success=1"); exit();
        } 
        elseif (isset($_FILES['project_file']) && $_FILES['project_file']['error'] === 0) {
            $target_dir = "submissions/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $file_name = time() . "_" . preg_replace("/[^A-Za-z0-9.]/", "_", $_FILES["project_file"]["name"]);
            if (move_uploaded_file($_FILES["project_file"]["tmp_name"], $target_dir . $file_name)) {
                $stmt = $pdo->prepare("INSERT INTO submissions (student_id, team_id, submission_type, file_name, original_name, file_type, submitted_at) VALUES (?, ?, 'file', ?, ?, 'pdf', NOW())");
                $stmt->execute([$current_user_id, $current_team, $file_name, $_FILES["project_file"]["name"]]);
                header("Location: submit_project.php?success=1"); exit();
            }
        }
    }
}

// --- 5. FETCH ACTIVITY ---
try {
    $stmt_activity = $pdo->prepare("
        WITH RECURSIVE group_network AS (
            SELECT ? AS student_id
            UNION
            SELECT CASE WHEN r.sender_id = gn.student_id THEN r.receiver_id ELSE r.sender_id END
            FROM group_requests r
            JOIN group_network gn ON (r.sender_id = gn.student_id OR r.receiver_id = gn.student_id)
            WHERE r.status = 'accepted'
        )
        SELECT 
            sub.*, 
            s.fullname as uploader_name, 
            s.profile_image as uploader_img, 
            pt.team_name,
            (
                SELECT GROUP_CONCAT(pm.fullname SEPARATOR ', ')
                FROM panel_members pm
                JOIN team_assignments ta ON pm.id = ta.registered_member_id
                WHERE ta.team_id = sub.team_id
                AND ta.id > (SELECT MIN(id) FROM team_assignments WHERE team_id = sub.team_id)
            ) as panelists_sent_to
        FROM submissions sub
        JOIN students s ON sub.student_id = s.id
        LEFT JOIN panel_teams pt ON sub.team_id = pt.id
        WHERE sub.student_id IN (SELECT student_id FROM group_network)
        ORDER BY sub.submitted_at DESC LIMIT 20
    ");
    $stmt_activity->execute([$current_user_id]);
    $activities = $stmt_activity->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Database Error: " . $e->getMessage()); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Project | StudentHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.4); }
        .overlay-blur { backdrop-filter: blur(12px); background: rgba(15, 23, 42, 0.9); }
    </style>
</head>
<body class="bg-[#F8FAFC] flex min-h-screen relative">

<?php include('sidebar.php'); ?>

<?php if (!isset($_SESSION['verified_team_id'])): ?>
<div class="fixed inset-0 z-[100] flex items-center justify-center p-6 overlay-blur">
    <div class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl p-10">
        <?php if (!$team_data): ?>
            <h2 class="text-2xl font-black text-slate-900 text-center mb-8">Subject Access</h2>
            <form method="POST" class="space-y-4">
                <input type="text" name="subject_code" placeholder="SUB-0000" required class="w-full px-6 py-5 rounded-2xl border-2 border-slate-100 text-center font-black text-xl tracking-widest uppercase outline-none focus:border-indigo-500">
                <button type="submit" name="verify_code" class="w-full bg-slate-900 text-white py-5 rounded-2xl font-black uppercase tracking-widest">Verify Panel</button>
            </form>
        <?php else: ?>
            <h2 class="text-2xl font-black text-slate-900 text-center mb-4"><?= htmlspecialchars($team_data['team_name']) ?></h2>
            <div class="space-y-2 mb-8">
                <p class="text-[10px] font-black text-slate-400 uppercase text-center mb-2">Panel Recipients</p>
                <?php foreach ($panel_members as $index => $pm): ?>
                    <?php if($index > 0): ?>
                    <div class="p-3 bg-slate-50 rounded-xl text-xs font-bold text-slate-600 border border-slate-100"><?= htmlspecialchars($pm['fullname']) ?></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <form method="POST" class="grid grid-cols-2 gap-4">
                <input type="hidden" name="team_id" value="<?= $team_data['id'] ?>">
                <a href="submit_project.php" class="py-4 bg-slate-100 text-slate-500 rounded-2xl font-black text-center text-[10px] uppercase tracking-widest">Wrong Code</a>
                <button type="submit" name="confirm_panel" class="py-4 bg-indigo-600 text-white rounded-2xl font-black text-[10px] uppercase tracking-widest">Confirm & Enter</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<main class="flex-1 ml-64 p-12">
    <header class="mb-10">
        <h1 class="text-3xl font-black text-gray-800 tracking-tight">Project Hub</h1>
        <?php if (isset($_SESSION['verified_team_id'])): ?>
            <div class="flex items-center gap-2 mt-2">
                <div class="w-2 h-2 <?= ($is_locked || $group_already_submitted) ? 'bg-rose-500' : 'bg-emerald-500 animate-pulse' ?> rounded-full"></div>
                <span class="text-[10px] font-black <?= ($is_locked || $group_already_submitted) ? 'text-rose-600' : 'text-emerald-600' ?> uppercase">
                    <?= $is_locked ? "Passing Locked" : ($group_already_submitted ? "Group Cooldown" : "Ready for Submission") ?>
                </span>
            </div>
        <?php endif; ?>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-4 space-y-6">
            <?php if($is_locked || $group_already_submitted): ?>
                <div class="glass-card p-10 rounded-[2.5rem] border-2 border-dashed border-rose-100 flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-rose-50 text-rose-500 rounded-2xl flex items-center justify-center mb-6">
                        <i data-lucide="<?= $is_locked ? 'lock' : 'clock' ?>" class="w-8 h-8"></i>
                    </div>
                    <h3 class="text-lg font-black text-slate-800 uppercase tracking-tighter leading-tight">Restricted</h3>
                    <p class="text-[10px] font-bold text-slate-400 mt-3"><?= $group_already_submitted ? "$uploader_name already submitted. Unlocks at $lock_expiry_time" : "Chairperson disabled submissions." ?></p>
                </div>
            <?php else: ?>
                <div class="glass-card p-8 rounded-[2rem] shadow-xl">
                    <h2 class="text-lg font-black text-gray-800 mb-6">Share Link</h2>
                    <form method="POST" class="space-y-4">
                        <input type="url" name="google_link" placeholder="Paste link here..." required class="w-full px-5 py-4 border border-gray-100 rounded-2xl text-xs font-bold">
                        <button type="submit" class="w-full bg-slate-900 text-white py-4 rounded-2xl font-black text-xs uppercase tracking-widest">Submit Link</button>
                    </form>
                </div>
                <div class="glass-card p-8 rounded-[2rem] shadow-xl">
                    <h2 class="text-lg font-black text-gray-800 mb-6">Upload PDF</h2>
                    <form method="POST" enctype="multipart/form-data" id="pdfUploadForm">
                        <input type="file" name="project_file" id="fileInput" class="hidden" accept=".pdf" onchange="document.getElementById('pdfUploadForm').submit()">
                        <div onclick="document.getElementById('fileInput').click()" class="drop-zone rounded-[1.5rem] p-10 flex flex-col items-center justify-center text-center cursor-pointer border-2 border-dashed border-slate-100 hover:border-indigo-400 transition-all">
                            <i data-lucide="file-up" class="w-8 h-8 text-gray-300 mb-4"></i>
                            <p class="font-black text-gray-700 text-sm">Drop PDF here</p>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <div class="lg:col-span-8">
            <h2 class="text-2xl font-black text-gray-800 mb-8 flex items-center gap-3">
                <span class="w-2 h-8 bg-indigo-600 rounded-full"></span>
                Recent Submissions
            </h2>
            <div class="space-y-4">
                <?php foreach ($activities as $act): ?>
                    <?php 
                        // Determine the URL for viewing
                        $view_url = ($act['submission_type'] === 'link') ? $act['link_url'] : 'submissions/'.$act['file_name'];
                    ?>
                    <div class="bg-white p-6 rounded-[2rem] border border-gray-100 shadow-sm flex items-center justify-between hover:shadow-md transition-all">
                        <div class="flex items-center gap-5">
                            <div class="w-14 h-14 rounded-2xl overflow-hidden bg-gray-50 border-2 border-white flex items-center justify-center font-black text-xl text-indigo-300">
                                <?php if($act['uploader_img']): ?>
                                    <img src="uploads/<?= $act['uploader_img'] ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <?= strtoupper(substr($act['uploader_name'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest"><?= ($act['student_id'] == $current_user_id) ? "You" : htmlspecialchars($act['uploader_name']) ?></p>
                                <h3 class="text-sm font-black text-gray-800 truncate max-w-[250px]"><?= htmlspecialchars($act['original_name']) ?></h3>
                                <p class="text-[9px] font-bold text-slate-500 italic mt-1"><?= !empty($act['panelists_sent_to']) ? htmlspecialchars($act['panelists_sent_to']) : 'No Panelists' ?></p>
                            </div>
                        </div>
                        <button onclick="openOverlay('<?= $view_url ?>', '<?= htmlspecialchars($act['original_name']) ?>')" 
                                class="px-6 py-3 bg-slate-50 text-slate-600 text-[10px] font-black rounded-xl hover:bg-slate-900 hover:text-white transition-all uppercase tracking-widest">
                            View
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</main>

<div id="viewOverlay" class="fixed inset-0 z-[200] hidden flex flex-col overlay-blur p-4 md:p-8">
    <div class="flex justify-between items-center mb-4 bg-slate-900/50 p-4 rounded-3xl backdrop-blur-md border border-white/10">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-indigo-500 rounded-lg flex items-center justify-center">
                <i data-lucide="eye" class="text-white w-4 h-4"></i>
            </div>
            <h3 id="overlayTitle" class="text-white font-black uppercase tracking-widest text-[10px]">Previewing Submission</h3>
        </div>
        <button onclick="closeOverlay()" class="bg-rose-500 text-white px-5 py-2 rounded-xl hover:bg-rose-600 transition-all flex items-center gap-2 font-black text-[10px] uppercase">
            <i data-lucide="x" class="w-4 h-4"></i> Close
        </button>
    </div>
    <div class="flex-1 bg-white rounded-[2.5rem] overflow-hidden shadow-2xl relative border-4 border-white/10">
        <div id="overlayLoader" class="absolute inset-0 flex items-center justify-center bg-slate-50">
             <div class="flex flex-col items-center gap-4">
                 <div class="animate-spin rounded-full h-10 w-10 border-4 border-indigo-600 border-t-transparent"></div>
                 <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Loading Document...</p>
             </div>
        </div>
        <iframe id="viewerFrame" src="" class="w-full h-full border-none" onload="document.getElementById('overlayLoader').style.display='none'"></iframe>
    </div>
</div>

<script>
    lucide.createIcons();

    function openOverlay(url, title) {
        const overlay = document.getElementById('viewOverlay');
        const frame = document.getElementById('viewerFrame');
        const loader = document.getElementById('overlayLoader');
        const titleEl = document.getElementById('overlayTitle');

        // Logic to fix Google Drive Links so they load in iframes
        let finalUrl = url;
        if (url.includes('drive.google.com')) {
            if (url.includes('/view')) finalUrl = url.replace('/view', '/preview');
            else if (url.includes('/edit')) finalUrl = url.replace('/edit', '/preview');
        }

        titleEl.innerText = title;
        loader.style.display = 'flex';
        frame.src = finalUrl;
        overlay.classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Stop scrolling
    }

    function closeOverlay() {
        const overlay = document.getElementById('viewOverlay');
        const frame = document.getElementById('viewerFrame');
        overlay.classList.add('hidden');
        frame.src = ""; // Reset frame
        document.body.style.overflow = 'auto'; // Restore scrolling
    }

    // Escape key to close
    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeOverlay();
    });
</script>
</body>
</html>