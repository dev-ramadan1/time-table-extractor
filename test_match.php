<?php
require 'vendor/autoload.php';
require 'includes/parser.php';

$parser = new \Smalot\PdfParser\Parser();
$pdfReg = $parser->parseFile('doc (8).pdf');
$pdfTime = $parser->parseFile('timetable__1768765480.pdf');

$regCodes = extractCourseCodes($pdfReg->getText());
$entries = extractTimetableEntries($pdfTime->getText());
$matched = filterByRegisteredCourses($entries, $regCodes);

echo "Total parsed entries: " . count($entries) . "\n";
echo "Total matched entries: " . count($matched) . "\n";
foreach($matched as $m) {
    echo str_pad($m['course_code'], 8) . ' | ' . str_pad($m['day'], 10) . ' | ' . str_pad($m['time'], 20) . ' | ' . $m['venue'] . PHP_EOL;
}
