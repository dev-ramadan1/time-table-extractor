<?php
/**
 * SmartTimetable Extractor - PDF Parser
 * Handles extraction of course codes and timetable data from PDFs
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Smalot\PdfParser\Parser;

/**
 * Extract raw text from a PDF file path
 */
function extractTextFromPdf(string $filePath): string {
    try {
        $parser = new Parser();
        $pdf    = $parser->parseFile($filePath);
        return $pdf->getText();
    } catch (\Exception $e) {
        error_log("PDF Parse Error [{$filePath}]: " . $e->getMessage());
        return '';
    }
}

/**
 * Extract course codes from course registration text.
 * Handles both:
 *   - Compact: CSC301
 *   - Spaced:  CSC 301  (common in university docs)
 */
function extractCourseCodes(string $text): array {
    // Match both "ABC123" and "ABC 123" patterns
    preg_match_all('/\b([A-Z]{2,4})\s*([0-9]{3})\b/', $text, $matches, PREG_SET_ORDER);
    $codes = [];
    foreach ($matches as $m) {
        // Normalise to no-space form
        $codes[] = strtoupper($m[1] . $m[2]);
    }
    $codes = array_unique($codes);
    sort($codes);
    return $codes;
}

/**
 * Extract student Level and Program from registration text.
 */
function extractStudentInfo(string $text): array {
    $info = [
        'level' => 'N/A',
        'program' => 'N/A'
    ];
    
    // Look for level (e.g., Level 300, Level: 300, LEVEL 300)
    if (preg_match('/\bLevel\s*:?\s*([1-6]00)\b/i', $text, $m)) {
        $info['level'] = trim($m[1]);
    }
    
    // Look for program (e.g., Programme: BSc Computer Science)
    if (preg_match('/\bProgram(?:me)?\s*:?\s*([A-Za-z\s\.\(\)\&\-]+?)(?=\n|\b(?:Level|Course|Session|Matric|Index|Year|Academic)\b|$)/i', $text, $m)) {
        $prog = trim($m[1]);
        // Clean up
        $info['program'] = trim(preg_replace('/\s+/', ' ', $prog));
    }
    
    return $info;
}

/**
 * Normalize whitespace and clean up extracted PDF text
 */
function normalizeText(string $text): string {
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = preg_replace('/[ \t]+/', ' ', $text);
    $text = preg_replace('/\n{3,}/', "\n\n", $text);
    return trim($text);
}

/**
 * Parse a day string into a canonical day name
 */
function parseDay(string $raw): ?string {
    $key = strtolower(trim($raw));
    $map = [
        'mon' => 'Monday', 'monday'    => 'Monday',
        'tue' => 'Tuesday','tuesday'   => 'Tuesday',
        'wed' => 'Wednesday','wednesday'=> 'Wednesday',
        'thu' => 'Thursday','thursday' => 'Thursday',
        'fri' => 'Friday', 'friday'    => 'Friday',
        'sat' => 'Saturday','saturday' => 'Saturday',
        'sun' => 'Sunday', 'sunday'    => 'Sunday',
    ];
    return $map[$key] ?? null;
}

/**
 * Normalise a time string to a readable format
 * Handles: "8:00a - 9:55a", "8:00am-10:00am", "08:00-10:00"
 */
function normalizeTime(string $raw): string {
    $raw = trim($raw);

    // Already clean with am/pm
    if (preg_match('/\d{1,2}:\d{2}\s*[ap]m?\s*-\s*\d{1,2}:\d{2}\s*[ap]m?/i', $raw)) {
        // Convert 8:00a to 8:00AM format
        return preg_replace_callback('/(\d{1,2}:\d{2})\s*([ap])m?/i', function($m) {
            return $m[1] . strtoupper($m[2]) . 'M';
        }, $raw);
    }

    // 24-hour e.g. 08:00-10:00
    if (preg_match('/^(\d{1,2}):(\d{2})\s*[-–]\s*(\d{1,2}):(\d{2})$/', $raw, $m)) {
        $h1 = (int)$m[1]; $h2 = (int)$m[3];
        $s1 = $h1 < 12 ? 'AM' : 'PM'; $h1d = $h1 > 12 ? $h1-12 : ($h1===0?12:$h1);
        $s2 = $h2 < 12 ? 'AM' : 'PM'; $h2d = $h2 > 12 ? $h2-12 : ($h2===0?12:$h2);
        return "{$h1d}:{$m[2]}{$s1} - {$h2d}:{$m[4]}{$s2}";
    }

    return $raw;
}

/**
 * Day sort order
 */
function dayOrder(string $day): int {
    return ['Monday'=>1,'Tuesday'=>2,'Wednesday'=>3,'Thursday'=>4,
            'Friday'=>5,'Saturday'=>6,'Sunday'=>7][$day] ?? 99;
}

/**
 * Extract all timetable entries from the general timetable PDF.
 *
 * The CK Tedam timetable format:
 *   - Day name appears as a standalone line (e.g. "Monday")
 *   - Room/venue appears before courses (e.g. "C -BLOCK  RM 1")
 *   - Course on one line: "CHE 301 Lec 1"
 *   - Time on next line:  "8:00a - 9:55a"
 *   - Instructor on line after that
 *
 * Returns array of ['course_code','day','time','venue']
 */
function extractTimetableEntries(string $text): array {
    $entries    = [];
    $text       = normalizeText($text);
    $lines      = explode("\n", $text);
    $n          = count($lines);

    $currentDay   = null;
    $currentVenue = null;

    // Time pattern: "8:00a - 9:55a" or "8:00am - 9:55pm" etc.
    $timeRegex   = '/^(\d{1,2}:\d{2}\s*[ap]m?\s*[-–]\s*\d{1,2}:\d{2}\s*[ap]m?)$/i';
    // Also 24-hr time
    $timeRegex24 = '/^(\d{1,2}:\d{2}\s*[-–]\s*\d{1,2}:\d{2})$/';

    // Course code pattern (with or without space): ABC 301 or ABC301 possibly followed by Lec N
    $courseRegex = '/\b([A-Z]{2,4})\s*([0-9]{3})\b/';

    // Day detection
    $dayNames = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

    // Venue line pattern: contains "BLOCK" or "HALL" or "LAB" or "LT" or "ROOM" or "RM" typically
    $venueRegex = '/\b(BLOCK|HALL|LAB|LT|RM|ROOM|THEATRE|AUDITORIUM|LECTURE)\b/i';

    for ($i = 0; $i < $n; $i++) {
        $line = trim($lines[$i]);
        if ($line === '') continue;

        // --- Day detection ---
        foreach ($dayNames as $dn) {
            if (strcasecmp($line, $dn) === 0 || preg_match('/^\s*' . $dn . '\s*$/i', $line)) {
                $currentDay = $dn;
                $currentVenue = null; // reset venue on new day
                break;
            }
        }

        // --- Venue detection ---
        // Venues are always followed by a coordinate/capacity line like "(80, 51.60)" or "(100, 3.15)"
        if ($i < $n - 1 && preg_match('/^\(\s*\d+\s*,\s*\d+(?:\.\d+)?\s*\)$/', trim($lines[$i+1]))) {
            $venueClean = preg_replace('/\s+/', ' ', trim($line));
            if (strlen($venueClean) > 1 && !in_array($venueClean, $dayNames)) {
                $currentVenue = $venueClean;
            }
        } elseif (preg_match($venueRegex, $line) && !preg_match('/^\(/', trim($line)) && !preg_match($timeRegex, trim($line)) && !preg_match($courseRegex, trim($line))) {
            // Fallback for venues containing BLOCK/LAB/etc. that might not have a coordinate line
            $venueClean = preg_replace('/\([\d,.\s]+\)/', '', $line);
            $venueClean = preg_replace('/\s+/', ' ', trim($venueClean));
            if (strlen($venueClean) > 3 && !in_array($venueClean, $dayNames)) {
                $currentVenue = $venueClean;
            }
        }

        // --- Course code + time (main strategy) ---
        // Current line has a course code, look at next line(s) for a time
        if ($currentDay && preg_match($courseRegex, $line, $cm)) {
            $courseCode = strtoupper($cm[1] . $cm[2]);

            // Look up to 3 lines ahead for the time
            for ($j = $i + 1; $j <= min($i + 3, $n - 1); $j++) {
                $nextLine = trim($lines[$j]);
                if ($nextLine === '') continue;

                if (preg_match($timeRegex, $nextLine, $tm) || preg_match($timeRegex24, $nextLine, $tm)) {
                    $entries[] = [
                        'course_code' => $courseCode,
                        'day'         => $currentDay,
                        'time'        => normalizeTime($tm[1]),
                        'venue'       => $currentVenue ?? 'TBD',
                    ];
                    break;
                }

                // Stop looking if we hit another course code (means no time for this one)
                if (preg_match($courseRegex, $nextLine)) break;
            }
        }

        // --- Inline pattern: "CSC 301 8:00a-9:55a LT1" all on one line ---
        if ($currentDay && preg_match('/([A-Z]{2,4})\s*([0-9]{3}).*?(\d{1,2}:\d{2}\s*[ap]m?\s*[-–]\s*\d{1,2}:\d{2}\s*[ap]m?)/i', $line, $m)) {
            $code = strtoupper($m[1] . $m[2]);
            // Avoid duplicate if already captured above
            $alreadyHave = false;
            foreach ($entries as $e) {
                if ($e['course_code'] === $code && $e['day'] === $currentDay) {
                    $alreadyHave = true; break;
                }
            }
            if (!$alreadyHave) {
                // Extract venue: everything after the time on the same line
                $venueExtra = preg_replace('/.*' . preg_quote($m[3], '/') . '\s*/i', '', $line);
                $venueExtra = trim(preg_replace('/[^A-Za-z0-9\s\/\-\.]/', '', $venueExtra));
                $entries[] = [
                    'course_code' => $code,
                    'day'         => $currentDay,
                    'time'        => normalizeTime($m[3]),
                    'venue'       => $venueExtra ?: ($currentVenue ?? 'TBD'),
                ];
            }
        }
    }

    // Fallback if nothing found
    if (empty($entries)) {
        $entries = fallbackExtract($text);
    }

    // Deduplicate
    $seen   = [];
    $unique = [];
    foreach ($entries as $e) {
        $key = $e['course_code'] . '|' . $e['day'] . '|' . $e['time'];
        if (!isset($seen[$key])) {
            $seen[$key] = true;
            $unique[]   = $e;
        }
    }

    return $unique;
}

/**
 * Fallback extractor for non-standard formats
 */
function fallbackExtract(string $text): array {
    $entries    = [];
    $lines      = explode("\n", $text);
    $dayNames   = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    $currentDay = null;
    $currentVenue = 'TBD';

    foreach ($lines as $line) {
        $line = trim($line);
        foreach ($dayNames as $dn) {
            if (stripos($line, $dn) !== false) { $currentDay = $dn; break; }
        }
        if (preg_match('/\b(BLOCK|HALL|LAB|LT|RM|ROOM)\b/i', $line)) {
            $currentVenue = preg_replace('/\([\d,.\s]+\)/', '', $line);
            $currentVenue = trim(preg_replace('/\s+/', ' ', $currentVenue));
        }
        preg_match_all('/\b([A-Z]{2,4})\s*([0-9]{3})\b/', $line, $codes, PREG_SET_ORDER);
        preg_match('/(\d{1,2}:\d{2}\s*[ap]m?\s*[-–]\s*\d{1,2}:\d{2}\s*[ap]m?)/i', $line, $timeM);
        if (!empty($codes) && !empty($timeM[1]) && $currentDay) {
            foreach ($codes as $cm) {
                $entries[] = [
                    'course_code' => strtoupper($cm[1] . $cm[2]),
                    'day'         => $currentDay,
                    'time'        => normalizeTime($timeM[1]),
                    'venue'       => $currentVenue,
                ];
            }
        }
    }
    return $entries;
}

/**
 * Filter timetable entries to only include registered courses
 */
function filterByRegisteredCourses(array $timetableEntries, array $registeredCodes): array {
    return array_filter($timetableEntries, function($entry) use ($registeredCodes) {
        return in_array($entry['course_code'], $registeredCodes, true);
    });
}

/**
 * Sort timetable by day then time
 */
function sortTimetable(array $entries): array {
    usort($entries, function($a, $b) {
        $dayDiff = dayOrder($a['day']) - dayOrder($b['day']);
        if ($dayDiff !== 0) return $dayDiff;
        return strcmp($a['time'], $b['time']);
    });
    return $entries;
}

/**
 * Detect timetable clashes (same day + same time)
 */
function detectClashes(array $entries): array {
    $clashes = [];
    $n = count($entries);
    for ($i = 0; $i < $n; $i++) {
        for ($j = $i + 1; $j < $n; $j++) {
            if ($entries[$i]['day'] === $entries[$j]['day'] &&
                $entries[$i]['time'] === $entries[$j]['time']) {
                $clashes[] = [$entries[$i]['course_code'], $entries[$j]['course_code']];
            }
        }
    }
    return $clashes;
}
