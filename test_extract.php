<?php
require 'vendor/autoload.php';
use Smalot\PdfParser\Parser;

$parser = new Parser();
$pdf    = $parser->parseFile('timetable__1768765480.pdf');
$text   = $pdf->getText();

$lines = explode("\n", $text);

echo "=== FULL RAW TEXT (first 300 lines) ===\n";
foreach (array_slice($lines, 0, 300) as $i => $line) {
    echo str_pad($i, 4, ' ', STR_PAD_LEFT) . ' | ' . $line . "\n";
}

echo "\n\n=== LINES NEAR ITC/CSC CODES ===\n";
foreach ($lines as $i => $line) {
    if (preg_match('/\b(ITC|CSC)\s*[0-9]{3}\b/', $line)) {
        $start = max(0, $i - 6);
        $end   = min(count($lines) - 1, $i + 6);
        for ($j = $start; $j <= $end; $j++) {
            $marker = ($j === $i) ? '>>>' : '   ';
            echo $marker . str_pad($j, 4, ' ', STR_PAD_LEFT) . ' | ' . $lines[$j] . "\n";
        }
        echo str_repeat('-', 60) . "\n";
    }
}
