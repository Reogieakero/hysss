<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | DocTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            transition: background-color 0.8s ease;
        }

        /* Animated Background Shapes */
        .shape {
            position: fixed;
            z-index: -1;
            filter: blur(90px);
            opacity: 0.4;
            border-radius: 50%;
            transition: all 1s ease-in-out;
            animation: float 20s infinite alternate ease-in-out;
        }

        @keyframes float {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(30px, 40px) scale(1.1); }
        }

        /* Role-specific body states */
        body.theme-student { background-color: #f0fdf4; } /* Emerald-50 */
        body.theme-panel { background-color: #eef2ff; }   /* Indigo-50 */

        .glass-panel {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        /* Custom radio logic */
        .role-card input:checked + div {
            transform: translateY(-4px);
            border-color: currentColor;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="theme-student flex items-center justify-center min-h-screen p-4">
    
    <div id="shape1" class="shape bg-emerald-300 w-[500px] h-[500px] -top-24 -left-24"></div>
    <div id="shape2" class="shape bg-emerald-200 w-[600px] h-[600px] -bottom-32 -right-32"></div>

    <div class="flex flex-col md:flex-row w-full max-w-6xl glass-panel rounded-[2.5rem] shadow-2xl overflow-hidden min-h-[750px] relative z-10">
        
        <div id="sidebar" class="md:w-5/12 bg-emerald-900 p-12 text-white flex flex-col justify-between relative overflow-hidden transition-colors duration-700">
            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-16">
                    <div class="bg-white/10 p-3 rounded-2xl border border-white/20">
                        <i data-lucide="file-check-2" class="w-8 h-8"></i>
                    </div>
                    <span class="text-2xl font-black tracking-tighter italic">DocTrack <span id="brandAccent" class="text-emerald-400">PRO</span></span>
                </div>
                <h1 class="text-5xl font-extrabold mb-6 leading-tight">Start your <br><span id="heroText" class="text-emerald-400">research</span> journey.</h1>
                <p class="text-white/70 text-lg leading-relaxed font-medium">One portal for student submissions and expert faculty evaluations.</p>
            </div>
            
            <div class="relative z-10 space-y-4">
                <div class="flex items-center gap-4">
                    <i data-lucide="shield-check" class="w-5 h-5 text-emerald-400"></i>
                    <span class="text-xs font-black uppercase tracking-[0.2em]">Institutional Encryption</span>
                </div>
            </div>
        </div>

        <div class="md:w-7/12 p-12 md:p-16 flex flex-col justify-center">
            <div class="max-w-md mx-auto w-full">
                <h2 class="text-4xl font-black text-slate-900 mb-2 tracking-tight">Sign Up</h2>
                <p class="text-slate-500 mb-10 font-medium">How would you like to use DocTrack?</p>

                <form action="handle_signup.php" method="POST" class="space-y-5">
                    
                    <div class="grid grid-cols-2 gap-4 mb-8">
                        <label class="role-card cursor-pointer">
                            <input type="radio" name="role" value="student" class="hidden" checked onchange="switchTheme('student')">
                            <div class="border-2 border-slate-100 p-4 rounded-2xl text-center transition-all bg-white text-emerald-600">
                                <i data-lucide="graduation-cap" class="w-6 h-6 mx-auto mb-2"></i>
                                <span class="text-[10px] font-black uppercase tracking-widest">Student</span>
                            </div>
                        </label>
                        <label class="role-card cursor-pointer">
                            <input type="radio" name="role" value="panel" class="hidden" onchange="switchTheme('panel')">
                            <div class="border-2 border-slate-100 p-4 rounded-2xl text-center transition-all bg-white text-indigo-600">
                                <i data-lucide="briefcase" class="w-6 h-6 mx-auto mb-2"></i>
                                <span class="text-[10px] font-black uppercase tracking-widest">Faculty</span>
                            </div>
                        </label>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Full Name</label>
                        <input type="text" name="fullname" required placeholder="John Doe" class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none transition-all font-semibold">
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Email</label>
                        <input type="email" name="email" required placeholder="name@university.edu" class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none transition-all font-semibold">
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Secure Password</label>
                        <input type="password" id="password" name="password" required placeholder="••••••••" 
                            onkeyup="checkStrength()" class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none transition-all font-semibold">
                        <div class="h-1.5 w-full bg-slate-100 rounded-full mt-3 overflow-hidden">
                            <div id="strengthBar" class="h-full w-0 transition-all duration-500 bg-slate-300"></div>
                        </div>
                        <p id="strengthText" class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mt-1">Institutional requirement: 8+ characters, Uppercase, Number</p>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="••••••••" 
                            onkeyup="checkStrength()" class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:outline-none transition-all font-semibold">
                        <p id="matchText" class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mt-1">Passwords must match</p>
                    </div>

                    <button type="submit" id="submitBtn" disabled class="w-full py-5 rounded-2xl font-black uppercase tracking-widest transition-all shadow-xl bg-slate-300 text-white cursor-not-allowed mt-4">
                        Register Account
                    </button>
                </form>
                
                <p class="mt-8 text-center text-sm font-medium text-slate-400">
                    Already part of the system? <a href="login.php" class="text-slate-900 font-bold hover:underline">Sign In</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function switchTheme(role) {
            const body = document.body;
            const sidebar = document.getElementById('sidebar');
            const brandAccent = document.getElementById('brandAccent');
            const heroText = document.getElementById('heroText');
            const shape1 = document.getElementById('shape1');
            const shape2 = document.getElementById('shape2');
            const submitBtn = document.getElementById('submitBtn');

            if (role === 'student') {
                body.className = "theme-student flex items-center justify-center min-h-screen p-4";
                sidebar.className = "md:w-5/12 bg-emerald-900 p-12 text-white flex flex-col justify-between relative overflow-hidden transition-colors duration-700";
                brandAccent.className = "text-emerald-400";
                heroText.className = "text-emerald-400";
                shape1.className = "shape bg-emerald-300 w-[500px] h-[500px] -top-24 -left-24";
                shape2.className = "shape bg-emerald-200 w-[600px] h-[600px] -bottom-32 -right-32";
            } else {
                body.className = "theme-panel flex items-center justify-center min-h-screen p-4";
                sidebar.className = "md:w-5/12 bg-indigo-900 p-12 text-white flex flex-col justify-between relative overflow-hidden transition-colors duration-700";
                brandAccent.className = "text-indigo-400";
                heroText.className = "text-indigo-400";
                shape1.className = "shape bg-indigo-400 w-[500px] h-[500px] -top-24 -left-24";
                shape2.className = "shape bg-indigo-300 w-[600px] h-[600px] -bottom-32 -right-32";
            }
            checkStrength();
        }

        function checkStrength() {
            const pass = document.getElementById('password').value;
            const confirmPass = document.getElementById('confirm_password').value;
            const bar = document.getElementById('strengthBar');
            const text = document.getElementById('strengthText');
            const matchText = document.getElementById('matchText');
            const btn = document.getElementById('submitBtn');
            const isStudent = document.querySelector('input[name="role"]:checked').value === 'student';
            
            // 1. Password Strength Logic
            let strength = 0;
            if (pass.length >= 8) strength += 25;
            if (pass.match(/[A-Z]/)) strength += 25;
            if (pass.match(/[0-9]/)) strength += 25;
            if (pass.match(/[^A-Za-z0-9]/)) strength += 25;

            bar.style.width = strength + '%';

            // 2. Password Matching Logic
            let passwordsMatch = (pass === confirmPass && pass.length > 0);
            
            if (confirmPass.length > 0) {
                if (passwordsMatch) {
                    matchText.innerText = "Passwords Match";
                    matchText.className = "text-[10px] font-bold uppercase tracking-wider text-green-600 mt-1";
                } else {
                    matchText.innerText = "Passwords do not match";
                    matchText.className = "text-[10px] font-bold uppercase tracking-wider text-red-500 mt-1";
                }
            } else {
                matchText.innerText = "Passwords must match";
                matchText.className = "text-[10px] font-bold uppercase tracking-wider text-slate-400 mt-1";
            }
            
            // 3. Overall Validation (Strength + Match)
            if (strength >= 75 && passwordsMatch) {
                btn.disabled = false;
                const activeColor = isStudent ? 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-100' : 'bg-indigo-600 hover:bg-indigo-700 shadow-indigo-100';
                btn.className = `w-full py-5 rounded-2xl font-black uppercase tracking-widest transition-all shadow-xl text-white mt-4 ${activeColor}`;
                text.innerText = "Strength: Strong";
                text.className = "text-[10px] font-bold uppercase tracking-wider text-green-600 mt-1";
                bar.className = "h-full transition-all duration-500 bg-green-500";
            } else {
                btn.disabled = true;
                btn.className = "w-full py-5 rounded-2xl font-black uppercase tracking-widest transition-all shadow-xl bg-slate-300 text-white cursor-not-allowed mt-4";
                
                // Keep strength text updated even if button is disabled
                if (strength >= 75) {
                    text.innerText = "Strength: Strong";
                    text.className = "text-[10px] font-bold uppercase tracking-wider text-green-600 mt-1";
                    bar.className = "h-full transition-all duration-500 bg-green-500";
                } else {
                    text.innerText = "Institutional requirement: 8+ chars, Uppercase, Number";
                    text.className = "text-[10px] font-bold uppercase tracking-wider text-slate-400 mt-1";
                    bar.className = "h-full transition-all duration-500 bg-amber-400";
                }
            }
        }
    </script>
</body>
</html>