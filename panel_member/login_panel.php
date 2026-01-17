<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Login - DocTrack Pro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            background: #f1f5f9;
            background-image: radial-gradient(#cbd5e1 0.8px, transparent 0.8px);
            background-size: 30px 30px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at 10% 20%, rgba(79, 70, 229, 0.08) 0%, transparent 40%),
                        radial-gradient(circle at 90% 80%, rgba(79, 70, 229, 0.08) 0%, transparent 40%);
            z-index: -1;
        }

        .login-card {
            border: 1px solid rgba(0, 0, 0, 0.03);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
        }

        .input-focus-effect:focus {
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen font-sans text-slate-700">
    <?php session_start(); ?>

    <?php if (isset($_SESSION['panel_error'])): ?>
    <div id="errorModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm px-4">
        <div class="bg-white rounded-[2rem] p-8 max-w-sm w-full shadow-2xl text-center animate-in fade-in zoom-in duration-300">
            <div class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-red-50 mb-6">
                <i data-lucide="shield-alert" class="text-red-500 w-10 h-10"></i>
            </div>
            <h3 class="text-2xl font-bold text-slate-900 mb-2">Access Denied</h3>
            <p class="text-slate-500 mb-8 font-medium"><?php echo $_SESSION['panel_error']; ?></p>
            <button onclick="document.getElementById('errorModal').style.display='none'" class="w-full bg-slate-900 text-white font-semibold py-4 rounded-xl hover:bg-black transition shadow-lg">Try Again</button>
        </div>
    </div>
    <?php unset($_SESSION['panel_error']); ?>
    <?php endif; ?>

    <div class="flex flex-col md:flex-row w-full max-w-5xl bg-white login-card rounded-[2.5rem] overflow-hidden m-4 min-h-[600px]">
        <div class="md:w-1/2 bg-indigo-700 p-16 text-white flex flex-col justify-between relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-tr from-indigo-900/40 via-transparent to-white/10"></div>
            <div class="absolute -bottom-20 -left-20 w-64 h-64 bg-indigo-400/20 rounded-full blur-3xl"></div>
            
            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-12">
                    <div class="bg-white/20 backdrop-blur-md p-2 rounded-xl border border-white/20 text-white">
                        <i data-lucide="user-cog"></i>
                    </div>
                    <span class="text-2xl font-semibold tracking-tight">Evaluator Portal</span>
                </div>
                <h1 class="text-5xl font-bold mb-8 leading-tight">Review <br/>Dashboard.</h1>
                <p class="text-indigo-100 text-xl opacity-90 font-medium">Log in to assess pending documents and provide academic feedback.</p>
            </div>
            
            <div class="relative z-10 p-6 bg-white/10 backdrop-blur-lg rounded-2xl border border-white/10">
                <p class="text-sm italic opacity-80 font-normal">"The quality of evaluation determines the excellence of the outcome."</p>
            </div>
        </div>

        <div class="md:w-1/2 p-16 flex flex-col justify-center bg-white">
            <h2 class="text-4xl font-bold text-slate-900 mb-2 tracking-tight">Panel Sign In</h2>
            <p class="text-slate-500 mb-10 text-lg font-medium">Credentials required for secure access.</p>

            <form action="panel_auth.php?action=login" method="POST" class="space-y-6">
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-2 uppercase tracking-widest">Faculty Email</label>
                    <div class="relative group">
                        <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-indigo-600 transition-colors w-5 h-5"></i>
                        <input type="email" name="email" placeholder="e.g. faculty@university.edu" required 
                            class="w-full pl-12 pr-4 py-4 border-2 border-gray-100 rounded-xl focus:border-indigo-500 focus:outline-none bg-gray-50 transition-all input-focus-effect text-slate-900 font-medium">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-2 uppercase tracking-widest">Secret Password</label>
                    <div class="relative group">
                        <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-indigo-600 transition-colors w-5 h-5"></i>
                        <input type="password" id="password" name="password" placeholder="••••••••" required 
                            class="w-full pl-12 pr-12 py-4 border-2 border-gray-100 rounded-xl focus:border-indigo-500 focus:outline-none bg-gray-50 transition-all input-focus-effect text-slate-900 font-medium">
                        
                        <button type="button" onclick="togglePassword('password', 'toggleIcon')" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-indigo-600 transition-colors">
                            <i id="toggleIcon" data-lucide="eye" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-5 rounded-xl shadow-xl shadow-indigo-100 transform transition active:scale-[0.98] text-lg">
                    Access Panel Dashboard
                </button>
            </form>

            <p class="mt-8 text-center text-slate-500 font-medium">
                Not a panel member? <a href="signup.php" class="text-indigo-600 font-bold hover:text-indigo-700 transition-colors">Apply for Account</a>
            </p>
        </div>
    </div>

    <script>
        lucide.createIcons();
        function togglePassword(inputId, iconId) {
            const pw = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            pw.type = pw.type === 'password' ? 'text' : 'password';
            icon.setAttribute('data-lucide', pw.type === 'password' ? 'eye' : 'eye-off');
            lucide.createIcons();
        }
    </script>
</body>
</html>