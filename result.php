<?php
/**
 * SmartTimetable Extractor - Result Page
 * Displays the personalized timetable with download options
 */
session_start();

// Guard: must have result data
if (empty($_SESSION['timetable_result'])) {
    header('Location: index');
    exit;
}

$data      = $_SESSION['timetable_result'];
$timetable = $data['timetable'];
$regCodes  = $data['registered_codes'];
$clashes   = $data['clashes'];
$studentInfo = $data['student_info'] ?? ['level' => 'N/A', 'program' => 'N/A'];
$warning   = $_SESSION['warning'] ?? null;

// Flatten clash pairs for easy lookup
$clashCodes = [];
foreach ($clashes as $pair) {
    $clashCodes[] = $pair[0];
    $clashCodes[] = $pair[1];
}
$clashCodes = array_unique($clashCodes);

// Clear session
unset($_SESSION['timetable_result'], $_SESSION['warning']);

// Store timetable in a hidden field for PDF export
$encodedTimetable = base64_encode(json_encode($timetable));
$encodedStudentInfo = base64_encode(json_encode($studentInfo));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Timetable — Smart Timetable Extractor</title>
    <meta name="description" content="View and download your personalized university timetable generated from your course registration.">
    <meta name="keywords" content="timetable result, student timetable, course schedule, download timetable pdf, timetable png">
    <meta name="author" content="Smart Timetable Extractor">
    <meta name="robots" content="noindex, nofollow"> <!-- Result pages shouldn't be indexed since they are dynamic user data -->
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://yourdomain.com/result.php">
    <meta property="og:title" content="Your Timetable — Smart Timetable Extractor">
    <meta property="og:description" content="View and download your personalized university timetable generated from your course registration.">
    <meta property="og:image" content="https://yourdomain.com/icon.png">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="https://yourdomain.com/result.php">
    <meta property="twitter:title" content="Your Timetable — Smart Timetable Extractor">
    <meta property="twitter:description" content="View and download your personalized university timetable generated from your course registration.">
    <meta property="twitter:image" content="https://yourdomain.com/icon.png">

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
                        slideUp: { '0%': { opacity: '0', transform: 'translateY(20px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } },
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
    <style>
        /* Print / PNG export override */
        @media print {
            body { background: white !important; color: black !important; }
            .no-print { display: none !important; }
            #timetableCapture { box-shadow: none !important; border: none !important; background: transparent !important; }
        }
    </style>
</head>
<body class="font-[Inter] bg-slate-50 text-slate-900 transition-colors duration-300 dark:bg-slate-950 dark:text-white min-h-screen antialiased flex flex-col">

    <!-- Background Decoration -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none" aria-hidden="true">
        <div class="absolute -top-40 -right-40 w-96 h-96 rounded-full bg-indigo-600/10 dark:bg-indigo-600/20 blur-3xl animate-pulse-slow"></div>
        <div class="absolute top-1/2 -left-40 w-80 h-80 rounded-full bg-violet-600/5 dark:bg-violet-600/15 blur-3xl animate-pulse-slow"></div>
    </div>

    <!-- NAVBAR -->
    <nav class="relative z-10 flex items-center justify-between px-6 py-4 max-w-6xl mx-auto w-full no-print">
        <div class="flex items-center gap-2">
            <img src="icon.png" alt="Logo" class="w-8 h-8 rounded-lg shadow-lg shadow-indigo-500/20 object-cover">
            <span class="font-bold text-lg tracking-tight">SmartTimetable</span>
        </div>
        
        <div class="flex items-center gap-3">
            <a href="index" class="hidden sm:flex items-center gap-2 px-4 py-2 rounded-xl bg-white dark:bg-white/10 hover:bg-slate-100 dark:hover:bg-white/20 border border-slate-200 dark:border-white/10 text-sm font-medium transition-all shadow-sm text-slate-700 dark:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16l-4-4m0 0l4-4m-4 4h18"/></svg>
                Upload New
            </a>
            <!-- Theme Toggle -->
            <button id="themeToggle" class="p-2.5 rounded-xl bg-white dark:bg-white/10 hover:bg-slate-100 dark:hover:bg-white/20 border border-slate-200 dark:border-white/10 transition-all text-slate-500 dark:text-slate-300 shadow-sm" aria-label="Toggle Theme">
                <svg id="themeIconLight" class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <svg id="themeIconDark" class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                </svg>
            </button>
        </div>
    </nav>

    <main class="flex-grow w-full relative z-10 px-4 pb-16 max-w-6xl mx-auto">

        <!-- WARNING BANNER -->
        <?php if ($warning): ?>
        <div class="mb-6 rounded-2xl border border-amber-500/40 bg-amber-50 dark:bg-amber-500/10 p-4 flex items-start gap-3 no-print animate-fade-in">
            <svg class="w-5 h-5 text-amber-500 dark:text-amber-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div>
                <p class="font-semibold text-amber-700 dark:text-amber-300 text-sm">No matching courses found</p>
                <p class="text-amber-600 dark:text-amber-200/70 text-xs mt-1"><?= htmlspecialchars($warning) ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- CLASH BANNER -->
        <?php if (!empty($clashes)): ?>
        <div class="mb-6 rounded-2xl border border-red-500/40 bg-red-50 dark:bg-red-500/10 p-4 flex items-start gap-3 no-print animate-fade-in">
            <svg class="w-5 h-5 text-red-500 dark:text-red-400 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <p class="font-semibold text-red-700 dark:text-red-300 text-sm">⚠️ Timetable Clashes Detected</p>
                <p class="text-red-600 dark:text-red-200/70 text-xs mt-1">
                    <?php foreach ($clashes as $pair): ?>
                        <span class="inline-flex items-center gap-1 mr-2"><strong class="font-bold"><?= htmlspecialchars($pair[0]) ?></strong> &amp; <strong class="font-bold"><?= htmlspecialchars($pair[1]) ?></strong></span>
                    <?php endforeach; ?>
                    clash at the same time. These rows are highlighted below.
                </p>
            </div>
        </div>
        <?php endif; ?>

        <!-- DOWNLOAD BUTTONS -->
        <div class="flex flex-wrap gap-3 mb-6 no-print animate-slide-up" style="animation-delay:0.1s">
            <form method="POST" action="export_pdf" class="inline">
                <input type="hidden" name="timetable_data" value="<?= htmlspecialchars($encodedTimetable) ?>">
                <input type="hidden" name="student_info" value="<?= htmlspecialchars($encodedStudentInfo) ?>">
                <button type="submit" id="downloadPdfBtn"
                    class="flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm bg-indigo-600 hover:bg-indigo-700 text-white shadow-lg shadow-indigo-600/20 hover:-translate-y-0.5 transition-all duration-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Download PDF
                </button>
            </form>

            <button id="downloadPngBtn" onclick="downloadAsPng()"
                class="flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm border border-slate-200 dark:border-white/20 bg-white dark:bg-white/10 hover:bg-slate-50 dark:hover:bg-white/20 text-slate-700 dark:text-white shadow-sm hover:-translate-y-0.5 transition-all duration-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span id="pngBtnText">Download PNG</span>
            </button>
        </div>

        <!-- TIMETABLE TABLE (CAPTURE TARGET) -->
        <div id="timetableCapture" class="rounded-3xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 backdrop-blur-xl p-6 sm:p-8 shadow-2xl shadow-slate-200/50 dark:shadow-black/40 overflow-x-auto animate-slide-up" style="animation-delay:0.2s">

            <div class="flex items-center justify-between mb-8 flex-wrap gap-3">
                <div>
                    <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">My Timetable</h2>
                    <p class="text-slate-500 dark:text-slate-400 text-sm mt-1 font-medium">Generated on <?= date('l, d F Y') ?></p>
                    
                    <?php if ($studentInfo['program'] !== 'N/A' || $studentInfo['level'] !== 'N/A'): ?>
                    <div class="mt-4 inline-flex items-center gap-3 px-4 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-100 dark:border-indigo-500/20">
                        <?php if ($studentInfo['program'] !== 'N/A'): ?>
                            <span class="text-sm font-bold text-indigo-700 dark:text-indigo-300"><?= htmlspecialchars($studentInfo['program']) ?></span>
                        <?php endif; ?>
                        <?php if ($studentInfo['program'] !== 'N/A' && $studentInfo['level'] !== 'N/A'): ?>
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-300 dark:bg-indigo-600"></span>
                        <?php endif; ?>
                        <?php if ($studentInfo['level'] !== 'N/A'): ?>
                            <span class="text-sm font-bold text-indigo-700 dark:text-indigo-300">Level <?= htmlspecialchars($studentInfo['level']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="flex flex-col items-end gap-1">
                    <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-100 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 dark:bg-emerald-400 animate-pulse"></span>
                        <span class="text-emerald-700 dark:text-emerald-300 text-xs font-bold uppercase tracking-wider"><?= count($timetable) ?> Sessions</span>
                    </div>
                </div>
            </div>

            <?php if (empty($timetable)): ?>
            <!-- EMPTY STATE -->
            <div class="text-center py-16">
                <div class="w-16 h-16 rounded-full bg-slate-100 dark:bg-slate-500/20 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-slate-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-slate-500 dark:text-slate-400 font-medium">No matching courses found</p>
                <p class="text-slate-400 dark:text-slate-600 text-sm mt-1">Try uploading different files or check the format</p>
                <a href="index" class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors">
                    Try Again
                </a>
            </div>
            <?php else: ?>

            <!-- TABLE VIEW -->
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-white/10">
                            <th class="text-left py-4 px-4 text-xs font-black text-slate-400 dark:text-indigo-300 uppercase tracking-widest">Day</th>
                            <th class="text-left py-4 px-4 text-xs font-black text-slate-400 dark:text-indigo-300 uppercase tracking-widest">Course Code</th>
                            <th class="text-left py-4 px-4 text-xs font-black text-slate-400 dark:text-indigo-300 uppercase tracking-widest">Time</th>
                            <th class="text-left py-4 px-4 text-xs font-black text-slate-400 dark:text-indigo-300 uppercase tracking-widest">Venue</th>
                            <th class="text-left py-4 px-4 text-xs font-black text-slate-400 dark:text-indigo-300 uppercase tracking-widest">Status</th>
                        </tr>
                    </thead>
                    <tbody class="border-t border-slate-200 dark:border-white/10">
                        <?php
                        // Sort timetable by day then time
                        $dayOrderMap = ['Monday'=>1,'Tuesday'=>2,'Wednesday'=>3,'Thursday'=>4,'Friday'=>5,'Saturday'=>6,'Sunday'=>7];
                        usort($timetable, function($a, $b) use ($dayOrderMap) {
                            if ($a['day'] !== $b['day']) {
                                return ($dayOrderMap[$a['day']] ?? 99) <=> ($dayOrderMap[$b['day']] ?? 99);
                            }
                            $timeA = strtotime(trim(explode('-', $a['time'])[0])) ?: 0;
                            $timeB = strtotime(trim(explode('-', $b['time'])[0])) ?: 0;
                            return $timeA <=> $timeB;
                        });
                        
                        $groupedTimetable = [];
                        foreach ($timetable as $row) {
                            $groupedTimetable[$row['day']][] = $row;
                        }

                        $dayBadgeColors = [
                            'Monday'    => 'bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-500/30',
                            'Tuesday'   => 'bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300 border-violet-200 dark:border-violet-500/30',
                            'Wednesday' => 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-500/30',
                            'Thursday'  => 'bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-500/30',
                            'Friday'    => 'bg-pink-100 dark:bg-pink-500/20 text-pink-700 dark:text-pink-300 border-pink-200 dark:border-pink-500/30',
                            'Saturday'  => 'bg-cyan-100 dark:bg-cyan-500/20 text-cyan-700 dark:text-cyan-300 border-cyan-200 dark:border-cyan-500/30',
                            'Sunday'    => 'bg-purple-100 dark:bg-purple-500/20 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-500/30',
                        ];
                        
                        foreach ($groupedTimetable as $day => $sessions):
                            $dayClr  = $dayBadgeColors[$day] ?? 'bg-slate-200 dark:bg-slate-500/20 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-500/30';
                            $rowspan = count($sessions);
                            
                            foreach ($sessions as $index => $row):
                                $isClash = in_array($row['course_code'], $clashCodes);
                        ?>
                        <tr class="group hover:bg-slate-50 dark:hover:bg-white/5 transition-colors duration-150 <?= $isClash ? 'bg-orange-50 dark:bg-orange-500/5' : '' ?>">
                            <?php if ($index === 0): ?>
                            <td class="py-4 px-4 w-32 align-top border-b border-slate-200 dark:border-white/10" rowspan="<?= $rowspan ?>">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg border text-xs font-bold tracking-wide <?= $dayClr ?>">
                                    <?= htmlspecialchars($day) ?>
                                </span>
                            </td>
                            <?php endif; ?>
                            
                            <!-- Add bottom border to last row of the day group -->
                            <?php $borderClass = ($index === $rowspan - 1) ? 'border-b border-slate-200 dark:border-white/10' : 'border-b border-slate-100 dark:border-white/5'; ?>
                            
                            <td class="py-4 px-4 w-36 <?= $borderClass ?>">
                                <span class="font-black text-slate-800 dark:text-white tracking-widest"><?= htmlspecialchars($row['course_code']) ?></span>
                            </td>
                            <td class="py-4 px-4 w-48 <?= $borderClass ?>">
                                <span class="text-slate-600 dark:text-slate-300 font-mono text-xs font-semibold"><?= htmlspecialchars($row['time']) ?></span>
                            </td>
                            <td class="py-4 px-4 <?= $borderClass ?>">
                                <span class="text-slate-700 dark:text-slate-300 font-medium"><?= htmlspecialchars($row['venue']) ?></span>
                            </td>
                            <td class="py-4 px-4 w-28 <?= $borderClass ?>">
                                <?php if ($isClash): ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-orange-100 dark:bg-orange-500/20 border border-orange-200 dark:border-orange-500/40 text-orange-700 dark:text-orange-300 text-xs font-bold">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                    Clash
                                </span>
                                <?php else: ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-500/20 border border-emerald-200 dark:border-emerald-500/40 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    OK
                                </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- REGISTERED COURSES FOOTER -->
            <div class="mt-8 pt-6 border-t border-slate-200 dark:border-white/10 no-print">
                <p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-3">Courses Found in Registration</p>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($regCodes as $code):
                        $matched = in_array($code, array_column($timetable, 'course_code'));
                    ?>
                    <span class="px-3 py-1.5 rounded-xl text-xs font-bold border
                        <?= $matched
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 border-emerald-200 dark:border-emerald-500/40 text-emerald-700 dark:text-emerald-300'
                            : 'bg-slate-100 dark:bg-slate-500/15 border-slate-200 dark:border-slate-500/30 text-slate-500 dark:text-slate-400'
                        ?>">
                        <?= htmlspecialchars($code) ?>
                        <?= $matched ? ' ✓' : ' —' ?>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php endif; ?>
        </div><!-- /#timetableCapture -->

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
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="assets/js/result.js"></script>
</body>
</html>
