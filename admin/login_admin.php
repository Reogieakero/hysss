<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DocTrack Pro - Admin Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-200 flex items-center justify-center min-h-screen font-sans">

    <?php session_start(); ?>

    <?php if (isset($_SESSION['login_error'])): ?>
    <div id="errorModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
        <div class="bg-white rounded-2xl p-8 max-w-sm w-full shadow-2xl transform transition-all scale-100">
            <div class="text-center">
                <div class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-red-100 mb-6">
                    <i data-lucide="shield-alert" class="text-red-600 w-10 h-10"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-2">Access Denied</h3>
                <p class="text-gray-500 mb-8"><?php echo $_SESSION['login_error']; ?></p>
                <button onclick="closeModal()" class="w-full bg-[#4F46E5] text-white font-bold py-4 rounded-xl hover:bg-indigo-700 transition shadow-lg">
                    Try Again
                </button>
            </div>
        </div>
    </div>
    <?php unset($_SESSION['login_error']); ?>
    <?php endif; ?>

    <div class="flex flex-col md:flex-row w-full max-w-5xl bg-white rounded-2xl shadow-2xl overflow-hidden m-4 min-h-[600px]">
        
        <div class="md:w-1/2 bg-[#4F46E5] p-16 text-white flex flex-col justify-between relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-tr from-indigo-800/50 via-transparent to-white/10"></div>
            
            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-12">
                    <div class="bg-white p-2 rounded-lg text-[#4F46E5]">
                        <i data-lucide="file-text" class="w-8 h-8"></i>
                    </div>
                    <span class="text-2xl font-bold tracking-tight">DocTrack Pro</span>
                </div>
                <h1 class="text-5xl font-bold mb-8 leading-tight">Centralized Document Management.</h1>
                <p class="text-indigo-100 text-xl leading-relaxed opacity-90">
                    Securely track, manage, and archive institutional documents with real-time audit trails.
                </p>
            </div>
            
            <div class="relative z-10">
                <p class="text-sm text-indigo-200 font-medium">Trusted by over 500+ administrative departments worldwide.</p>
            </div>
        </div>

        <div class="md:w-1/2 p-16 flex flex-col justify-center bg-white">
            <h2 class="text-4xl font-bold text-gray-800 mb-2">Admin Portal</h2>
            <p class="text-gray-500 mb-10 text-lg">Please enter your credentials to access the tracking dashboard.</p>

            <form action="auth.php" method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2 uppercase tracking-wide">Work Email Address</label>
                    <div class="relative">
                        <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                        <input type="email" name="email" placeholder="admin@doctrack.com" required
                            class="w-full pl-12 pr-4 py-4 border-2 border-gray-100 rounded-xl focus:border-indigo-500 focus:outline-none transition-all bg-gray-50">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2 uppercase tracking-wide">Password</label>
                    <div class="relative">
                        <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                        <input type="password" id="password" name="password" placeholder="••••••••" required
                            class="w-full pl-12 pr-12 py-4 border-2 border-gray-100 rounded-xl focus:border-indigo-500 focus:outline-none transition-all bg-gray-50">
                        
                        <button type="button" onclick="togglePassword()" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-indigo-600 transition-colors">
                            <i id="toggleIcon" data-lucide="eye" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" id="remember" class="w-5 h-5 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                    <label for="remember" class="ml-3 text-sm text-gray-600 font-medium">Keep me logged in for 30 days</label>
                </div>

                <button type="submit" class="w-full bg-[#4F46E5] hover:bg-indigo-700 text-white font-bold py-4 rounded-xl shadow-lg shadow-indigo-200 transform transition active:scale-[0.98] text-lg">
                    Sign In to Dashboard
                </button>
            </form>
        </div>
    </div>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        function closeModal() {
            document.getElementById('errorModal').style.display = 'none';
        }

        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                passwordInput.type = 'password';
                toggleIcon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }
    </script>
</body>
</html>