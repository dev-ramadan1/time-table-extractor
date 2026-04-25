<?php
/**
 * SmartTimetable Extractor - Main Processor
 * Handles form submission, runs parsers, stores result in session, redirects to result page.
 */

session_start();

require_once __DIR__ . '/includes/uploader.php';
require_once __DIR__ . '/includes/parser.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index');
    exit;
}

$errors = [];

// --- Step 1: Validate & Store Uploads ---
$timetableResult   = validateAndStore($_FILES['timetable_pdf']   ?? ['error' => UPLOAD_ERR_NO_FILE], 'timetable');
$registrationResult = validateAndStore($_FILES['registration_pdf'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'registration');

if (!$timetableResult['ok'])    $errors[] = 'General Timetable: ' . $timetableResult['error'];
if (!$registrationResult['ok']) $errors[] = 'Course Registration: ' . $registrationResult['error'];

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header('Location: index');
    exit;
}

$timetablePath   = $timetableResult['path'];
$registrationPath = $registrationResult['path'];

// --- Step 2: Extract Text from PDFs ---
$timetableText   = extractTextFromPdf($timetablePath);
$registrationText = extractTextFromPdf($registrationPath);

if (empty(trim($timetableText))) {
    $errors[] = 'Could not extract any text from the general timetable PDF. The PDF may be scanned/image-based or password protected.';
}
if (empty(trim($registrationText))) {
    $errors[] = 'Could not extract any text from the course registration PDF. The PDF may be scanned/image-based or password protected.';
}

if (!empty($errors)) {
    safeDelete($timetablePath);
    safeDelete($registrationPath);
    $_SESSION['errors'] = $errors;
    header('Location: index');
    exit;
}

// --- Step 3: Extract Course Codes and Student Info from Registration ---
$registeredCodes = extractCourseCodes($registrationText);
$studentInfo     = extractStudentInfo($registrationText);

if (empty($registeredCodes)) {
    $errors[] = 'No course codes found in the registration PDF. Expected format: 3 letters + 3 digits (e.g. CSC301).';
    safeDelete($timetablePath);
    safeDelete($registrationPath);
    $_SESSION['errors'] = $errors;
    header('Location: index');
    exit;
}

// --- Step 4: Extract All Timetable Entries ---
$allEntries = extractTimetableEntries($timetableText);

// --- Step 5: Filter to Registered Courses ---
$personalTimetable = array_values(filterByRegisteredCourses($allEntries, $registeredCodes));

// --- Step 6: Sort ---
$personalTimetable = sortTimetable($personalTimetable);

// --- Step 7: Detect Clashes ---
$clashes = detectClashes($personalTimetable);

// --- Step 8: Clean up uploaded files ---
safeDelete($timetablePath);
safeDelete($registrationPath);

// --- Step 9: Store result in session and redirect ---
$_SESSION['timetable_result'] = [
    'timetable'        => $personalTimetable,
    'registered_codes' => $registeredCodes,
    'clashes'          => $clashes,
    'student_info'     => $studentInfo,
    'total_in_master'  => count($allEntries),
    'raw_reg_text'     => substr($registrationText, 0, 2000), // for debug preview
    'generated_at'     => date('Y-m-d H:i:s'),
];

// --- If no matches found, warn but still show result page ---
if (empty($personalTimetable)) {
    $_SESSION['warning'] = 'Your course codes were found (' . implode(', ', $registeredCodes) . '), but none matched entries in the timetable. The timetable PDF format may not be supported.';
}

header('Location: result');
exit;
