<?php
session_start();
include('../config/db.php'); 

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$success_msg = "";
$error_msg = "";

try {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'];
    $course   = $_POST['course']; 
    $year     = $_POST['year_level'];
    $section  = $_POST['section'];
    $image_name = $student['profile_image'];

    if (!empty($_FILES['profile_pix']['name'])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = strtolower(pathinfo($_FILES["profile_pix"]["name"], PATHINFO_EXTENSION));
        $new_file_name = "user_" . $student_id . "_" . time() . "." . $file_ext;
        
        if (move_uploaded_file($_FILES["profile_pix"]["tmp_name"], $target_dir . $new_file_name)) {
            $image_name = $new_file_name;
        }
    }

    try {
        $sql = "UPDATE students SET fullname = ?, course = ?, year_level = ?, section = ?, profile_image = ? WHERE id = ?";
        $pdo->prepare($sql)->execute([$fullname, $course, $year, $section, $image_name, $student_id]);
        
        // CRITICAL: Update Session so Sidebar updates immediately
        $_SESSION['student_name'] = $fullname;
        $_SESSION['profile_image'] = $image_name;
        
        $success_msg = "Your profile has been successfully updated.";
        
        // Refresh local variable for the current page view
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
    } catch (PDOException $e) {
        $error_msg = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile | StudentHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50 flex min-h-screen text-slate-600">

    <?php include('sidebar.php'); ?>

    <main class="flex-1 ml-64 p-10">
        <header class="mb-10 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">Account Settings</h1>
                <p class="text-gray-500 font-medium">Edit and manage your student profile information.</p>
            </div>
            <button id="enableEditBtn" onclick="toggleEditMode()" class="flex items-center gap-2 bg-white border border-gray-200 px-4 py-2 rounded-xl text-emerald-600 font-semibold hover:bg-emerald-50 transition-all shadow-sm">
                <i data-lucide="edit-3" class="w-4 h-4"></i> Edit Profile
            </button>
        </header>

        <?php if ($success_msg): ?>
        <div id="successModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl p-8 text-center max-w-sm w-full mx-4 shadow-2xl">
                <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="check-circle" class="w-10 h-10"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-800 mb-2">Success!</h2>
                <p class="text-gray-500 mb-6"><?php echo $success_msg; ?></p>
                <button onclick="document.getElementById('successModal').remove()" class="w-full bg-emerald-600 text-white py-3 rounded-xl font-bold">Great</button>
            </div>
        </div>
        <?php endif; ?>

        <div id="confirmModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-black/60 backdrop-blur-sm px-4">
            <div class="bg-white rounded-2xl p-8 max-w-sm w-full shadow-2xl">
                <h2 class="text-xl font-bold text-gray-800 mb-2">Confirm Changes?</h2>
                <p class="text-gray-500 text-sm mb-6 font-medium">Are you sure you want to update your official student record?</p>
                <div class="flex gap-3">
                    <button type="button" onclick="closeConfirmModal()" class="flex-1 bg-gray-100 text-gray-600 py-3 rounded-xl font-semibold">Cancel</button>
                    <button type="button" onclick="submitProfileForm()" class="flex-1 bg-emerald-600 text-white py-3 rounded-xl font-semibold shadow-lg shadow-emerald-200">Yes, Save</button>
                </div>
            </div>
        </div>

        <form id="profileForm" method="POST" enctype="multipart/form-data" class="grid grid-cols-12 gap-8">
            <div class="col-span-12 lg:col-span-4">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 text-center">
                    <div class="relative w-32 h-32 mx-auto mb-4">
                        <div class="w-full h-full rounded-full overflow-hidden border-2 border-gray-100 bg-gray-50 flex items-center justify-center">
                            <img id="previewImg" src="uploads/<?php echo !empty($student['profile_image']) ? $student['profile_image'] : 'default.png'; ?>" class="w-full h-full object-cover">
                        </div>
                        <label id="cameraLabel" class="absolute bottom-0 right-0 w-8 h-8 bg-gray-300 rounded-full flex items-center justify-center cursor-not-allowed transition-colors">
                            <i data-lucide="camera" class="w-4 h-4 text-white"></i>
                            <input type="file" name="profile_pix" id="fileInput" class="hidden" accept="image/*" disabled onchange="previewImage(this)">
                        </label>
                    </div>
                    <h3 class="font-semibold text-gray-800">Student Photo</h3>
                    <p id="editHint" class="text-[10px] text-gray-400 mt-1 uppercase font-medium">Click Edit to change</p>
                </div>
            </div>

            <div class="col-span-12 lg:col-span-8">
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
                    <div class="grid grid-cols-2 gap-6">
                        <div class="col-span-2">
                            <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Full Name</label>
                            <input type="text" name="fullname" value="<?php echo htmlspecialchars($student['fullname']); ?>" class="form-input w-full px-5 py-3 bg-gray-50 border border-gray-200 rounded-xl outline-none transition-all font-medium disabled:opacity-60" disabled>
                        </div>

                        <div class="col-span-2">
                            <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Degree Program</label>
                            <div class="relative">
                                <select name="course" class="form-input w-full px-5 py-3 bg-gray-50 border border-gray-200 rounded-xl outline-none appearance-none font-medium disabled:opacity-60" disabled>
                                    <option value="BSIT" <?php if($student['course'] == 'BSIT') echo 'selected'; ?>>BS Information Technology</option>
                                    <option value="BSCS" <?php if($student['course'] == 'BSCS') echo 'selected'; ?>>BS Computer Science</option>
                                    <option value="BSBA" <?php if($student['course'] == 'BSBA') echo 'selected'; ?>>BS Business Administration</option>
                                </select>
                                <i data-lucide="chevron-down" class="absolute right-5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"></i>
                            </div>
                        </div>

                        <div class="col-span-1">
                            <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Year Level</label>
                            <select name="year_level" class="form-input w-full px-5 py-3 bg-gray-50 border border-gray-200 rounded-xl outline-none appearance-none font-medium disabled:opacity-60" disabled>
                                <option value="1st Year" <?php if($student['year_level'] == '1st Year') echo 'selected'; ?>>1st Year</option>
                                <option value="2nd Year" <?php if($student['year_level'] == '2nd Year') echo 'selected'; ?>>2nd Year</option>
                                <option value="3rd Year" <?php if($student['year_level'] == '3rd Year') echo 'selected'; ?>>3rd Year</option>
                                <option value="4th Year" <?php if($student['year_level'] == '4th Year') echo 'selected'; ?>>4th Year</option>
                            </select>
                        </div>

                        <div class="col-span-1">
                            <label class="block text-[11px] font-bold text-gray-400 uppercase tracking-widest mb-2">Section</label>
                            <input type="text" name="section" value="<?php echo htmlspecialchars($student['section'] ?? ''); ?>" class="form-input w-full px-5 py-3 bg-gray-50 border border-gray-200 rounded-xl outline-none font-medium disabled:opacity-60" disabled>
                        </div>
                    </div>

                    <div id="saveAction" class="mt-8 hidden">
                        <button type="button" onclick="showConfirmModal()" class="w-full bg-emerald-600 text-white font-bold py-4 rounded-xl hover:bg-emerald-700 transition-all shadow-lg shadow-emerald-100">
                            Save Changes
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
                input.classList.replace('bg-gray-50', 'bg-white');
                input.classList.add('border-emerald-500', 'ring-2', 'ring-emerald-500/10');
            });

            fileInput.disabled = false;
            cameraLabel.classList.replace('bg-gray-300', 'bg-emerald-600');
            cameraLabel.classList.replace('cursor-not-allowed', 'cursor-pointer');
            
            saveAction.classList.remove('hidden');
            editBtn.classList.add('hidden');
            document.getElementById('editHint').innerText = "Uploading Allowed";
        }

        function showConfirmModal() { document.getElementById('confirmModal').classList.remove('hidden'); }
        function closeConfirmModal() { document.getElementById('confirmModal').classList.add('hidden'); }
        function submitProfileForm() { document.getElementById('profileForm').submit(); }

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