<?php
declare(strict_types=1);

require __DIR__ . '/../src/Sm2.php';

$failures = 0;

function check(string $name, bool $condition): void
{
    global $failures;
    if ($condition) {
        echo "[PASS] $name\n";
    } else {
        echo "[FAIL] $name\n";
        $failures++;
    }
}

function near(float $a, float $b): bool
{
    return abs($a - $b) < 0.001;
}

$today = new DateTimeImmutable('2026-01-01');
$good  = Sm2::QUALITY['good'];

// 1. New card, first review Good -> interval 1, ease 2.5
$s1 = Sm2::next(Sm2::initialState($today), $good, $today);
check('First Good: interval 1 day', $s1['interval_days'] === 1);
check('First Good: ease stays 2.5', near($s1['ease_factor'], 2.5));
check('First Good: repetitions 1', $s1['repetitions'] === 1);
check('First Good: due tomorrow', $s1['due_date'] === '2026-01-02');

// 2. Second successful review -> 6 days
$s2 = Sm2::next($s1, $good, $today);
check('Second Good: interval 6 days', $s2['interval_days'] === 6);

// 3. Third successful review -> about 15 days (6 x 2.5)
$s3 = Sm2::next($s2, $good, $today);
check('Third Good: interval 15 days', $s3['interval_days'] === 15);
check('Third Good: due date +15 days', $s3['due_date'] === '2026-01-16');

// 4. Again on any card -> repetitions 0, interval 1
$again = Sm2::next($s3, Sm2::QUALITY['again'], $today);
check('Again: repetitions reset to 0', $again['repetitions'] === 0);
check('Again: interval 1 day', $again['interval_days'] === 1);

// 5. Many Again in a row -> ease never below 1.3
$s = Sm2::initialState($today);
for ($i = 0; $i < 20; $i++) {
    $s = Sm2::next($s, Sm2::QUALITY['again'], $today);
}
check('20x Again: ease never below 1.3', $s['ease_factor'] >= 1.3);
check('20x Again: ease is exactly 1.3', near($s['ease_factor'], 1.3));

// Extra: ease changes for Hard and Easy
$hard = Sm2::next(Sm2::initialState($today), Sm2::QUALITY['hard'], $today);
check('Hard: ease drops to 2.36', near($hard['ease_factor'], 2.36));
$easy = Sm2::next(Sm2::initialState($today), Sm2::QUALITY['easy'], $today);
check('Easy: ease rises to 2.6', near($easy['ease_factor'], 2.6));

// Extra: invalid quality is rejected
try {
    Sm2::next(Sm2::initialState($today), 9, $today);
    check('Invalid quality throws an exception', false);
} catch (InvalidArgumentException $e) {
    check('Invalid quality throws an exception', true);
}

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);