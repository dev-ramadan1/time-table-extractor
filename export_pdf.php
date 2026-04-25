<?php
/**
 * SmartTimetable Extractor - PDF Export Endpoint
 * Receives base64-encoded timetable data and streams a PDF download
 */

require_once __DIR__ . '/includes/exporter.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['timetable_data'])) {
    http_response_code(400);
    die('Invalid request.');
}

$raw = base64_decode($_POST['timetable_data']);
if ($raw === false) {
    http_response_code(400);
    die('Malformed data.');
}

$timetable = json_decode($raw, true);
if (!is_array($timetable)) {
    http_response_code(400);
    die('Invalid timetable data.');
}

// Sanitize each entry
$safe = array_map(function($row) {
    return [
        'course_code' => preg_replace('/[^A-Z0-9]/', '', strtoupper($row['course_code'] ?? '')),
        'day'         => preg_replace('/[^A-Za-z]/', '', $row['day'] ?? ''),
        'time'        => substr(preg_replace('/[^A-Za-z0-9:\-– ]/', '', $row['time'] ?? ''), 0, 30),
        'venue'       => substr(preg_replace('/[^A-Za-z0-9\s\/\-\.]/', '', $row['venue'] ?? ''), 0, 40),
    ];
}, $timetable);

// Sanitize student info
$studentInfo = ['level' => 'N/A', 'program' => 'N/A'];
if (!empty($_POST['student_info'])) {
    $rawInfo = base64_decode($_POST['student_info']);
    if ($rawInfo !== false) {
        $infoData = json_decode($rawInfo, true);
        if (is_array($infoData)) {
            $studentInfo['level'] = preg_replace('/[^0-9]/', '', $infoData['level'] ?? 'N/A');
            $studentInfo['program'] = substr(preg_replace('/[^A-Za-z0-9\s\.\(\)\&\-]/', '', $infoData['program'] ?? 'N/A'), 0, 100);
            if (empty($studentInfo['level'])) $studentInfo['level'] = 'N/A';
            if (empty($studentInfo['program'])) $studentInfo['program'] = 'N/A';
        }
    }
}

generateTimetablePdf($safe, 'my_timetable_' . date('Y-m-d'), $studentInfo);
