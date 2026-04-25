<?php
$times = [
    '02:00 pm - 04:00 pm',
    '7:00 am - 9:00 am',
    '12:00 pm - 2:00 pm',
    '09:00am - 11:00am'
];

function getComparableTime($timeStr) {
    $parts = explode('-', $timeStr);
    $startStr = trim($parts[0]);
    $timestamp = strtotime($startStr);
    return $timestamp !== false ? $timestamp : 0;
}

usort($times, function($a, $b) {
    return getComparableTime($a) <=> getComparableTime($b);
});

print_r($times);
