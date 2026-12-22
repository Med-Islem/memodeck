<?php
declare(strict_types=1);

require __DIR__ . '/../src/Format.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . "\n";
    if (!$ok) { $failures++; }
}

check('percent: 5 of 10 is 50', Format::percent(5, 10) === 50);
check('percent: rounds 2 of 3 to 67', Format::percent(2, 3) === 67);
check('percent: zero total gives null (no division by zero)', Format::percent(0, 0) === null);
check('percent: accepts strings from the database', Format::percent('8', '10') === 80);
check('percent: null part counts as 0', Format::percent(null, 4) === 0);

$now = new DateTimeImmutable('2026-03-10 15:00:00');
check('relativeDay: null is "never"', Format::relativeDay(null, $now) === 'never');
check('relativeDay: earlier today is "today"', Format::relativeDay('2026-03-10 08:30:00', $now) === 'today');
check('relativeDay: a later time today is still "today"', Format::relativeDay('2026-03-10 23:59:00', $now) === 'today');
check('relativeDay: yesterday evening is "yesterday"', Format::relativeDay('2026-03-09 23:30:00', $now) === 'yesterday');
check('relativeDay: 3 days ago', Format::relativeDay('2026-03-07 10:00:00', $now) === '3 days ago');
check('relativeDay: crosses a month boundary', Format::relativeDay('2026-02-28 10:00:00', $now) === '10 days ago');

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);
