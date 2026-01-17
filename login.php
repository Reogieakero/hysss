<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | DocTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
        }

        .bg-brand {
            background-color: #5850ec;
            background-image: radial-gradient(circle at 20% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
        }

        .btn-brand {
            background-color: #5850ec;
            transition: all 0.2s ease;
        }

        .btn-brand:hover {
            background-color: #4e46e5;
            transform: translateY(-1px);
        }

        .input-field {
            border: 1px solid #e2e8f0;
            background-color: #fcfcfc;
        }

        .input-field:focus {
            border-color: #5850ec;
            box-shadow: 0 0 0 4px rgba(88, 80, 236, 0.05);
        }

        /* Modal Blur Effect */
        .modal-overlay {
            background-color: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">

    <div id="errorModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 modal-overlay">
        <div class="bg-white rounded-[2rem] max-w-sm w-full p-8 shadow-2xl transform transition-all animate-in fade-in zoom-in duration-300">
            <div class="flex flex-col items-center text-center">
                <div class="w-16 h-16 bg-red-50 rounded-2xl flex items-center justify-center mb-6">
                    <i data-lucide="shield-alert" class="w-8 h-8 text-red-500"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-900 mb-2">Login Failed</h3>
                <p class="text-slate-500 font-medium mb-8">The credentials you entered are incorrect. Please check your email and password and try again.</p>
                <button onclick="closeModal()" class="w-full py-4 bg-slate-900 text-white font-bold rounded-xl hover:bg-slate-800 transition-colors">
                    Try Again
                </button>
            </div>
        </div>
    </div>

    <div class="w-full max-w-[1000px] flex flex-col md:flex-row bg-white rounded-[1.5rem] overflow-hidden shadow-2xl min-h-[600px]">
        
        <div class="md:w-1/2 bg-brand p-12 flex flex-col justify-between text-white relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-full opacity-20">
                <div class="absolute -top-24 -left-24 w-96 h-96 bg-white rounded-full blur-[100px]"></div>
            </div>

            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-16">
                    <div class="bg-white p-2 rounded-lg">
                        <i data-lucide="file-text" class="w-6 h-6 text-[#5850ec]"></i>
                    </div>
                    <span class="text-xl font-bold tracking-tight">DocTrack Pro</span>
                </div>

                <h2 class="text-4xl md:text-5xl font-bold leading-[1.1] mb-6">
                    Centralized Document Management.
                </h2>
                <p class="text-indigo-100 text-lg leading-relaxed max-w-md">
                    Securely track, manage, and archive institutional documents with real-time audit trails.
                </p>
            </div>

            <div class="relative z-10">
                <p class="text-indigo-200 text-sm font-medium">
                    Trusted by over 500+ administrative departments worldwide.
                </p>
            </div>
        </div>

        <div class="md:w-1/2 p-8 md:p-16 flex flex-col justify-center bg-white">
            <div class="mb-10">
                <h1 class="text-3xl font-bold text-slate-900 mb-2">Log In</h1>
                <p class="text-slate-500 font-medium">Please enter your credentials to access the tracking dashboard.</p>
            </div>

            <form action="handle_login.php" method="POST" class="space-y-6">
                <div class="space-y-2">
                    <label class="text-sm font-bold text-slate-700 ml-1">Work Email Address</label>
                    <input type="email" name="email" required 
                        placeholder="email@gmail.com" 
                        class="input-field w-full px-4 py-4 rounded-xl focus:outline-none transition-all font-medium text-slate-700 placeholder:text-slate-300">
                </div>

                <div class="space-y-2">
                    <div class="flex justify-between items-center ml-1">
                        <label class="text-sm font-bold text-slate-700">Password</label>
                    </div>
                    <div class="relative">
                        <input type="password" id="password" name="password" required 
                            placeholder="••••••••" 
                            class="input-field w-full px-4 py-4 rounded-xl focus:outline-none transition-all font-medium text-slate-700 placeholder:text-slate-300">
                        <button type="button" onclick="togglePassword()" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                            <i id="eyeIcon" data-lucide="eye" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-brand w-full py-4 text-white font-bold rounded-xl shadow-lg shadow-indigo-200 mt-2 flex items-center justify-center gap-2">
                    <span>Sign In to Dashboard</span>
                </button>
            </form>

            <div class="mt-10 flex flex-col gap-4 text-center">
                <a href="#" class="text-sm font-bold text-indigo-600 hover:text-indigo-700">Forgot Password?</a>
                <p class="text-sm font-medium text-slate-500">
                    New to the platform? 
                    <a href="signup.php" class="text-indigo-600 font-bold hover:underline ml-1">Create account</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            const isPassword = input.type === 'password';
            
            input.type = isPassword ? 'text' : 'password';
            icon.setAttribute('data-lucide', isPassword ? 'eye-off' : 'eye');
            lucide.createIcons();
        }

        // Logic to show modal if URL has ?error=1
        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('error')) {
                document.getElementById('errorModal').classList.remove('hidden');
            }
        }

        function closeModal() {
            document.getElementById('errorModal').classList.add('hidden');
            // Optional: Clean URL so modal doesn't reappear on refresh
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    </script>
</body>
</html>