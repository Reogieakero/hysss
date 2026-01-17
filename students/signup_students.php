<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Student | DocTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --bg-emerald: #064e3b;
            --accent-emerald: #10b981;
        }

        body {
            background-color: #f8fafc;
            background-image: 
                radial-gradient(at 0% 0%, rgba(16, 185, 129, 0.12) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(5, 150, 105, 0.1) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16, 185, 129, 0.08) 0px, transparent 50%),
                radial-gradient(at 0% 100%, rgba(5, 150, 105, 0.1) 0px, transparent 50%);
            background-attachment: fixed;
            overflow-x: hidden;
        }

        .shape {
            position: fixed;
            z-index: -1;
            filter: blur(90px);
            opacity: 0.4;
            border-radius: 50%;
            animation: float 25s infinite alternate ease-in-out;
        }

        @keyframes float {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(40px, 60px) scale(1.1); }
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #10b981; border-radius: 10px; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4 font-sans">
    
    <div class="shape bg-emerald-300 w-[500px] h-[500px] -top-24 -left-24"></div>
    <div class="shape bg-teal-200 w-[600px] h-[600px] -bottom-32 -right-32" style="animation-delay: -7s;"></div>

    <div class="flex flex-col md:flex-row w-full max-w-5xl glass-panel rounded-[2.5rem] shadow-2xl overflow-hidden min-h-[650px] relative z-10">
        <div class="md:w-5/12 bg-emerald-700 p-12 text-white flex flex-col justify-between relative overflow-hidden">
            <div class="absolute inset-0 opacity-20">
                <div class="absolute top-0 left-0 w-full h-full" style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 0); background-size: 32px 32px;"></div>
            </div>

            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-16">
                    <div class="bg-white/20 backdrop-blur-md p-3 rounded-2xl border border-white/30">
                        <i data-lucide="graduation-cap" class="w-8 h-8"></i>
                    </div>
                    <span class="text-2xl font-black tracking-tighter">DocTrack <span class="text-emerald-300 text-sm uppercase tracking-[0.2em] font-light ml-1">Join</span></span>
                </div>
                <h1 class="text-5xl font-extrabold mb-6 leading-tight">Start your <span class="text-emerald-300">secure</span> journey.</h1>
                <p class="text-emerald-100/80 text-lg leading-relaxed">One account, all your documents. Register today to access your university files anywhere.</p>
            </div>
            
            <div class="relative z-10 space-y-4">
                <div class="flex items-center gap-4 text-emerald-200/60">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                    <span class="text-sm font-bold">Encrypted Storage</span>
                </div>
                <div class="flex items-center gap-4 text-emerald-200/60">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                    <span class="text-sm font-bold">Strong Password Policy</span>
                </div>
            </div>
        </div>

        <div class="md:w-7/12 p-12 md:p-20 flex flex-col justify-center bg-white/60">
            <div class="max-w-md mx-auto w-full">
                <h2 class="text-4xl font-black text-gray-900 mb-3 tracking-tight">Create Account</h2>
                <p class="text-gray-400 mb-10 font-medium">Join thousands of students tracking their success.</p>

                <form id="signupForm" action="auth.php?action=signup" method="POST" class="space-y-5" onsubmit="return validateForm()">
                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Legal Full Name</label>
                        <div class="relative group">
                            <i data-lucide="user" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-emerald-600 transition-colors w-5 h-5"></i>
                            <input type="text" name="fullname" placeholder="e.g. John Doe" required 
                                class="w-full pl-12 pr-4 py-4 bg-white/50 border-2 border-gray-100 rounded-2xl focus:border-emerald-500 focus:bg-white focus:outline-none transition-all duration-300 text-gray-900 font-medium shadow-sm">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Student Email</label>
                        <div class="relative group">
                            <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-emerald-600 transition-colors w-5 h-5"></i>
                            <input type="email" name="email" placeholder="e.g. student@university.edu" required 
                                class="w-full pl-12 pr-4 py-4 bg-white/50 border-2 border-gray-100 rounded-2xl focus:border-emerald-500 focus:bg-white focus:outline-none transition-all duration-300 text-gray-900 font-medium shadow-sm">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Create Password</label>
                        <div class="relative group">
                            <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-emerald-600 transition-colors w-5 h-5"></i>
                            <input type="password" id="password" name="password" placeholder="••••••••" required 
                                class="w-full pl-12 pr-12 py-4 bg-white/50 border-2 border-gray-100 rounded-2xl focus:border-emerald-500 focus:bg-white focus:outline-none transition-all duration-300 text-gray-900 font-medium shadow-sm"
                                onkeyup="checkPasswordStrength()">
                            <button type="button" onclick="togglePassword('password', 'toggleIcon')" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-emerald-600 transition-colors">
                                <i id="toggleIcon" data-lucide="eye" class="w-5 h-5"></i>
                            </button>
                        </div>
                        <div class="h-1.5 w-full bg-gray-100 rounded-full mt-2 overflow-hidden">
                            <div id="strengthBar" class="h-full w-0 transition-all duration-500 bg-gray-300"></div>
                        </div>
                        <p id="strengthText" class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mt-1">Strength: Weak</p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-black text-gray-500 uppercase tracking-widest ml-1">Confirm Password</label>
                        <div class="relative group">
                            <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-emerald-600 transition-colors w-5 h-5"></i>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••" required 
                                class="w-full pl-12 pr-12 py-4 bg-white/50 border-2 border-gray-100 rounded-2xl focus:border-emerald-500 focus:bg-white focus:outline-none transition-all duration-300 text-gray-900 font-medium shadow-sm">
                            <button type="button" onclick="togglePassword('confirm_password', 'toggleIconConfirm')" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-emerald-600 transition-colors">
                                <i id="toggleIconConfirm" data-lucide="eye" class="w-5 h-5"></i>
                            </button>
                        </div>
                        <p id="matchText" class="text-[10px] font-bold uppercase tracking-wider text-red-500 mt-1 hidden">Passwords do not match</p>
                    </div>

                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-5 rounded-2xl shadow-xl shadow-emerald-200/50 transform transition active:scale-[0.98] text-lg mt-4">
                        Register Account
                    </button>
                </form>

                <div class="mt-12 text-center font-medium">
                    <span class="text-gray-400">Already a student member?</span>
                    <a href="login.php" class="ml-2 text-emerald-600 font-black hover:text-emerald-700 transition-colors">Sign In here</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function togglePassword(inputId, iconId) {
            const pw = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            
            if (pw.type === 'password') {
                pw.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                pw.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }

        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const bar = document.getElementById('strengthBar');
            const text = document.getElementById('strengthText');
            let strength = 0;

            if (password.length >= 8) strength += 25;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 25;
            if (password.match(/\d/)) strength += 25;
            if (password.match(/[^a-zA-Z\d]/)) strength += 25;

            bar.style.width = strength + '%';
            
            if (strength <= 25) {
                bar.className = 'h-full w-0 transition-all duration-500 bg-red-500';
                text.innerText = "Strength: Weak (Needs 8+ chars, Uppercase, Numbers)";
                text.className = "text-[10px] font-bold uppercase tracking-wider text-red-500 mt-1";
            } else if (strength <= 75) {
                bar.className = 'h-full w-0 transition-all duration-500 bg-yellow-500';
                text.innerText = "Strength: Medium";
                text.className = "text-[10px] font-bold uppercase tracking-wider text-yellow-600 mt-1";
            } else {
                bar.className = 'h-full w-0 transition-all duration-500 bg-emerald-500';
                text.innerText = "Strength: Strong";
                text.className = "text-[10px] font-bold uppercase tracking-wider text-emerald-600 mt-1";
            }
        }

        function validateForm() {
            const pass = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const matchText = document.getElementById('matchText');
            
            // Basic strength check (minimum 8 chars)
            if (pass.length < 8) {
                alert("Password must be at least 8 characters long.");
                return false;
            }

            if (pass !== confirm) {
                matchText.classList.remove('hidden');
                return false;
            } else {
                matchText.classList.add('hidden');
            }

            return true;
        }
    </script>
</body>
</html>