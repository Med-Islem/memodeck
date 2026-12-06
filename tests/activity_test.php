<?php
declare(strict_types=1);

require __DIR__ . '/../src/Activity.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . "\n";
    if (!$ok) { $failures++; }
}

$today  = '2026-03-10';
$points = Activity::lastDays(['2026-03-10' => '5', '2026-03-08' => 2, '2026-02-01' => 99], $today);

check('Always 14 points', count($points) === 14);
check('Oldest first: starts 13 days before today', $points[0]['date'] === '2026-02-25');
check('Last point is today', $points[13]['date'] === '2026-03-10' && $points[13]['today'] === true);
check('Only the last point is flagged as today', count(array_filter($points, fn($p) => $p['today'])) === 1);
check('Counts are mapped (string "5" becomes int 5)', $points[13]['count'] === 5);
check('Days without reviews are filled with 0', $points[12]['count'] === 0);
check('Reviews outside the window are ignored', array_sum(array_column($points, 'count')) === 7);
check('Label is the day of the month', $points[13]['label'] === '10');
check('Full label is readable', $points[13]['full'] === 'Tue 10 Mar');

$crossing = Activity::lastDays([], '2026-03-02');
check('Window crosses a month boundary correctly', $crossing[0]['date'] === '2026-02-17');

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);