<?php
session_start();
require_once '../config/db.php'; 

if (!isset($_SESSION['panel_id'])) {
    header("Location: login.php");
    exit();
}

$panel_id = $_SESSION['panel_id'];
$success_msg = "";
$error_msg = "";

try {
    $stmt = $pdo->prepare("SELECT * FROM panel_members WHERE id = ?");
    $stmt->execute([$panel_id]);
    $panel = $stmt->fetch();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'];
    $employee_id = $_POST['employee_id']; 
    $department = $_POST['department'];
    $image_name = $panel['profile_image'];

    if (!empty($_FILES['profile_pix']['name'])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = strtolower(pathinfo($_FILES["profile_pix"]["name"], PATHINFO_EXTENSION));
        $new_file_name = "panel_" . $panel_id . "_" . time() . "." . $file_ext;
        
        if (move_uploaded_file($_FILES["profile_pix"]["tmp_name"], $target_dir . $new_file_name)) {
            // Optional: delete old image if it wasn't the default
            if (!empty($panel['profile_image']) && $panel['profile_image'] !== 'default_avatar.png') {
                @unlink($target_dir . $panel['profile_image']);
            }
            $image_name = $new_file_name;
        }
    }

    try {
        $sql = "UPDATE panel_members SET fullname = ?, employee_id = ?, department = ?, profile_image = ? WHERE id = ?";
        $pdo->prepare($sql)->execute([$fullname, $employee_id, $department, $image_name, $panel_id]);
        
        // Update Session for immediate Sidebar feedback
        $_SESSION['panel_name'] = $fullname;
        $_SESSION['panel_profile_image'] = $image_name;
        
        $success_msg = "Faculty profile updated successfully.";
        
        // Refresh local data
        $stmt->execute([$panel_id]);
        $panel = $stmt->fetch();
    } catch (PDOException $e) {
        $error_msg = "Error updating profile: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Profile | DocTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-50 flex min-h-screen text-slate-600">

    <?php include('sidebar.php'); ?>

    <main class="flex-1 p-10">
        <header class="mb-10 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Faculty Settings</h1>
                <p class="text-slate-500 font-medium">Update your professional credentials and identity.</p>
            </div>
            <button id="enableEditBtn" onclick="toggleEditMode()" class="flex items-center gap-2 bg-white border border-slate-200 px-5 py-2.5 rounded-2xl text-indigo-600 font-bold hover:bg-indigo-50 transition-all shadow-sm">
                <i data-lucide="user-cog" class="w-4 h-4"></i> Edit Profile
            </button>
        </header>

        <?php if ($success_msg): ?>
        <div id="successModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm">
            <div class="bg-white rounded-[2.5rem] p-8 text-center max-w-sm w-full mx-4 shadow-2xl animate-in fade-in zoom-in duration-300">
                <div class="w-20 h-20 bg-emerald-100 text-emerald-600 rounded-3xl flex items-center justify-center mx-auto mb-6">
                    <i data-lucide="badge-check" class="w-12 h-12"></i>
                </div>
                <h2 class="text-2xl font-black text-slate-900 mb-2 tracking-tight">Updated!</h2>
                <p class="text-slate-500 mb-8 font-medium"><?php echo $success_msg; ?></p>
                <button onclick="document.getElementById('successModal').remove()" class="w-full bg-slate-900 text-white py-4 rounded-2xl font-bold tracking-widest uppercase text-xs hover:bg-indigo-600 transition-colors">Dismiss</button>
            </div>
        </div>
        <?php endif; ?>

        <form id="profileForm" method="POST" enctype="multipart/form-data" class="grid grid-cols-12 gap-8 max-w-5xl">
            <div class="col-span-12 lg:col-span-4">
                <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-slate-200 text-center sticky top-10">
                    <div class="relative w-40 h-40 mx-auto mb-6">
                        <div class="w-full h-full rounded-[2.5rem] overflow-hidden border-4 border-slate-50 bg-slate-100 shadow-inner flex items-center justify-center">
                            <img id="previewImg" src="uploads/<?php echo !empty($panel['profile_image']) ? $panel['profile_image'] : 'default_avatar.png'; ?>" class="w-full h-full object-cover">
                        </div>
                        <label id="cameraLabel" class="absolute -bottom-2 -right-2 w-12 h-12 bg-slate-200 rounded-2xl flex items-center justify-center cursor-not-allowed transition-all shadow-lg border-4 border-white">
                            <i data-lucide="camera" class="w-5 h-5 text-white"></i>
                            <input type="file" name="profile_pix" id="fileInput" class="hidden" accept="image/*" disabled onchange="previewImage(this)">
                        </label>
                    </div>
                    <h3 class="font-extrabold text-slate-900 text-lg tracking-tight">Faculty Photo</h3>
                    <p id="editHint" class="text-[10px] text-slate-400 mt-2 uppercase font-black tracking-widest">Read Only Mode</p>
                </div>
            </div>

            <div class="col-span-12 lg:col-span-8 space-y-6">
                <div class="bg-white p-10 rounded-[2.5rem] shadow-sm border border-slate-200">
                    <div class="grid grid-cols-2 gap-8">
                        <div class="col-span-2">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-3">Professional Full Name</label>
                            <input type="text" name="fullname" value="<?php echo htmlspecialchars($panel['fullname']); ?>" class="form-input w-full px-6 py-4 bg-slate-50 border border-slate-100 rounded-2xl outline-none transition-all font-bold text-slate-700 disabled:opacity-70" disabled required>
                        </div>

                        <div class="col-span-2 md:col-span-1">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-3">Employee ID</label>
                            <input type="text" name="employee_id" value="<?php echo htmlspecialchars($panel['employee_id']); ?>" class="form-input w-full px-6 py-4 bg-slate-50 border border-slate-100 rounded-2xl outline-none font-bold text-slate-700 disabled:opacity-70" disabled required>
                        </div>

                        <div class="col-span-2 md:col-span-1">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-3">Department</label>
                            <div class="relative">
                                <select name="department" class="form-input w-full px-6 py-4 bg-slate-50 border border-slate-100 rounded-2xl outline-none appearance-none font-bold text-slate-700 disabled:opacity-70" disabled required>
                                    <option value="Computer Science" <?php echo ($panel['department'] == 'Computer Science') ? 'selected' : ''; ?>>Computer Science</option>
                                    <option value="Information Technology" <?php echo ($panel['department'] == 'Information Technology') ? 'selected' : ''; ?>>Information Technology</option>
                                    <option value="Engineering" <?php echo ($panel['department'] == 'Engineering') ? 'selected' : ''; ?>>Engineering</option>
                                    <option value="Education" <?php echo ($panel['department'] == 'Education') ? 'selected' : ''; ?>>Education</option>
                                </select>
                                <i data-lucide="chevron-down" class="absolute right-6 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400"></i>
                            </div>
                        </div>

                        <div class="col-span-2">
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-3">Email Address (System ID)</label>
                            <input type="email" value="<?php echo htmlspecialchars($panel['email']); ?>" class="w-full px-6 py-4 bg-slate-50 border border-slate-100 rounded-2xl font-bold text-slate-400 cursor-not-allowed" disabled>
                            <p class="text-[9px] text-slate-400 mt-2 italic">* Email changes require administrative approval.</p>
                        </div>
                    </div>

                    <div id="saveAction" class="mt-12 hidden animate-in slide-in-from-bottom-4 duration-500">
                        <button type="submit" class="w-full bg-indigo-600 text-white font-black py-5 rounded-[1.5rem] hover:bg-indigo-700 transition-all shadow-xl shadow-indigo-200 uppercase tracking-widest text-xs">
                            Commit Changes
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </main>

    <script>
        lucide.createIcons();

        function toggleEditMode() {
            const inputs = document.querySelectorAll('.form-input');
            const fileInput = document.getElementById('fileInput');
            const cameraLabel = document.getElementById('cameraLabel');
            const saveAction = document.getElementById('saveAction');
            const editBtn = document.getElementById('enableEditBtn');

            inputs.forEach(input => {
                input.disabled = false;
                input.classList.replace('bg-slate-50', 'bg-white');
                input.classList.replace('border-slate-100', 'border-indigo-500');
                input.classList.add('ring-4', 'ring-indigo-500/10');
            });

            fileInput.disabled = false;
            cameraLabel.classList.replace('bg-slate-200', 'bg-indigo-600');
            cameraLabel.classList.replace('cursor-not-allowed', 'cursor-pointer');
            
            saveAction.classList.remove('hidden');
            editBtn.classList.add('hidden');
            document.getElementById('editHint').innerText = "Upload Active";
            document.getElementById('editHint').classList.replace('text-slate-400', 'text-indigo-600');
        }

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('previewImg').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>