<?php
declare(strict_types=1);

require __DIR__ . '/../src/Streak.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . "\n";
    if (!$ok) { $failures++; }
}

$today = '2026-03-10';

check('No reviews: streak 0', Streak::current([], $today) === 0);
check('Only today: streak 1', Streak::current(['2026-03-10'], $today) === 1);
check('Today + 2 previous days: streak 3',
    Streak::current(['2026-03-10', '2026-03-09', '2026-03-08'], $today) === 3);
check('Not studied today yet, yesterday and day before: streak 2',
    Streak::current(['2026-03-09', '2026-03-08'], $today) === 2);
check('Last review 2 days ago: streak 0', Streak::current(['2026-03-08'], $today) === 0);
check('A gap ends the streak: streak 2',
    Streak::current(['2026-03-10', '2026-03-09', '2026-03-07'], $today) === 2);
check('Duplicates and any order are fine',
    Streak::current(['2026-03-09', '2026-03-10', '2026-03-10'], $today) === 2);

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);