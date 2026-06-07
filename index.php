<?php
session_start();
$sessionErrors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Timetable Extractor</title>
    <meta name="description" content="Generate a personalized timetable from your course registration instantly. Smart Timetable Extractor automatically maps your courses to the general timetable.">
    <meta name="keywords" content="timetable extractor, student timetable, course registration, automated timetable, university timetable generator">
    <meta name="author" content="Smart Timetable Extractor">
    <meta name="robots" content="index, follow">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://ttextractor.free.nf/">
    <meta property="og:title" content="Smart Timetable Extractor">
    <meta property="og:description" content="Generate a personalized timetable from your course registration instantly.">
    <meta property="og:image" content="https://ttextractor.free.nf/icon.png">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="https://yourdomain.com/">
    <meta property="twitter:title" content="Smart Timetable Extractor">
    <meta property="twitter:description" content="Generate a personalized timetable from your course registration instantly.">
    <meta property="twitter:image" content="https://ttextractor.free.nf/icon.png">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    animation: {
                        'fade-in': 'fadeIn 0.6s ease-out forwards',
                        'slide-up': 'slideUp 0.5s ease-out forwards',
                        'pulse-slow': 'pulse 3s ease-in-out infinite',
                        'spin-slow': 'spin 2s linear infinite',
                    },
                    keyframes: {
                        fadeIn: { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
                        slideUp: { '0%': { opacity: '0', transform: 'translateY(24px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } },
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="icon.png" type="image/png">
    <script>
        // Theme initialization
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        }
    </script>
</head>
<body class="font-[Inter] bg-slate-50 text-slate-900 transition-colors duration-300 dark:bg-slate-950 dark:text-white min-h-screen antialiased flex flex-col">

    <!-- Background Decoration -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none" aria-hidden="true">
        <div class="absolute -top-40 -right-40 w-96 h-96 rounded-full bg-indigo-600/10 dark:bg-indigo-600/20 blur-3xl animate-pulse-slow"></div>
        <div class="absolute top-1/2 -left-40 w-80 h-80 rounded-full bg-violet-600/5 dark:bg-violet-600/15 blur-3xl animate-pulse-slow" style="animation-delay:1.5s"></div>
    </div>

    <!-- NAVBAR -->
    <nav class="relative z-10 flex items-center justify-between px-6 py-4 max-w-5xl mx-auto w-full animate-fade-in">
        <div class="flex items-center gap-2">
            <img src="icon.png" alt="Logo" class="w-8 h-8 rounded-lg shadow-lg shadow-indigo-500/20 object-cover">
            <span class="font-bold text-lg tracking-tight">SmartTimetable</span>
        </div>
        
        <!-- Theme Toggle -->
        <button id="themeToggle" class="p-2.5 rounded-xl bg-white dark:bg-white/10 hover:bg-slate-100 dark:hover:bg-white/20 border border-slate-200 dark:border-white/10 transition-all text-slate-500 dark:text-slate-300 shadow-sm" aria-label="Toggle Theme">
            <svg id="themeIconLight" class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            <svg id="themeIconDark" class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
            </svg>
        </button>
    </nav>

    <!-- SESSION ERROR ALERTS -->
    <?php if (!empty($sessionErrors)): ?>
    <div class="relative z-10 max-w-3xl mx-auto px-4 pt-4 space-y-3 w-full">
        <?php foreach ($sessionErrors as $err): ?>
        <div class="flex items-start gap-3 rounded-2xl border border-red-500/40 bg-red-50 dark:bg-red-500/10 px-4 py-3 text-sm">
            <svg class="w-4 h-4 text-red-500 dark:text-red-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="text-red-700 dark:text-red-200"><?= htmlspecialchars($err) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <main class="flex-grow flex flex-col items-center justify-center px-4 w-full relative z-10">
        
        <!-- MINIMAL HERO -->
        <div class="text-center mb-10 animate-slide-up">
            <h1 class="text-3xl sm:text-5xl font-black tracking-tight text-slate-900 dark:text-white mb-3">
                Your <span class="text-indigo-600 dark:text-indigo-400">Timetable</span>, Instantly.
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm sm:text-base font-medium">
                Upload your PDFs and let the system do the matching.
            </p>
        </div>

        <!-- UPLOAD BOX -->
        <div class="w-full max-w-2xl rounded-3xl border border-slate-200 dark:border-white/10 bg-white/80 dark:bg-white/5 backdrop-blur-2xl p-6 sm:p-8 shadow-xl shadow-slate-200/50 dark:shadow-black/40 animate-slide-up" style="animation-delay:0.1s">
            <form id="uploadForm" action="process" method="POST" enctype="multipart/form-data">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                    
                    <!-- General Timetable -->
                    <div id="timetableDrop" class="drop-zone relative rounded-2xl border-2 border-dashed border-slate-300 dark:border-white/20 bg-slate-50 dark:bg-white/5 hover:border-indigo-500 dark:hover:border-indigo-500/60 transition-all p-6 text-center cursor-pointer group" onclick="document.getElementById('timetableFile').click()">
                        <div id="timetableIcon" class="flex flex-col items-center gap-2">
                            <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">General Timetable</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tap to browse</p>
                            </div>
                        </div>
                        <div id="timetableSelected" class="hidden flex-col items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <p id="timetableFileName" class="text-xs font-semibold text-emerald-600 dark:text-emerald-300 truncate w-full px-2"></p>
                        </div>
                        <input type="file" id="timetableFile" name="timetable_pdf" accept=".pdf,application/pdf" class="hidden">
                    </div>

                    <!-- Course Registration -->
                    <div id="regDrop" class="drop-zone relative rounded-2xl border-2 border-dashed border-slate-300 dark:border-white/20 bg-slate-50 dark:bg-white/5 hover:border-violet-500 dark:hover:border-violet-500/60 transition-all p-6 text-center cursor-pointer group" onclick="document.getElementById('regFile').click()">
                        <div id="regIcon" class="flex flex-col items-center gap-2">
                            <div class="w-10 h-10 rounded-xl bg-violet-100 dark:bg-violet-500/20 text-violet-600 dark:text-violet-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Course Registration</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tap to browse</p>
                            </div>
                        </div>
                        <div id="regSelected" class="hidden flex-col items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <p id="regFileName" class="text-xs font-semibold text-emerald-600 dark:text-emerald-300 truncate w-full px-2"></p>
                        </div>
                        <input type="file" id="regFile" name="registration_pdf" accept=".pdf,application/pdf" class="hidden">
                    </div>

                </div>

                <button type="submit" id="submitBtn" class="w-full py-3.5 px-6 rounded-xl font-bold text-sm bg-indigo-600 hover:bg-indigo-700 text-white shadow-lg shadow-indigo-600/20 transition-all flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                    <span id="btnText">Extract Timetable</span>
                    <svg id="btnIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                    <svg id="btnSpinner" class="hidden w-4 h-4 animate-spin-slow" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                </button>
            </form>
        </div>
    </main>

    <script>
        document.getElementById('themeToggle').addEventListener('click', () => {
            const html = document.documentElement;
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                html.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }
        });
    </script>
    <script src="assets/js/upload.js"></script>
</body>
</html>
