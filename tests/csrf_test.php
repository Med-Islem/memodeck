<?php
declare(strict_types=1);

require __DIR__ . '/../src/helpers.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . "\n";
    if (!$ok) { $failures++; }
}

// Valid: the token in the session is the token that was sent.
$_SESSION = ['csrf' => 'abc123'];
$_POST    = ['csrf' => 'abc123'];
check('matching token is accepted', csrf_valid());

$_POST = ['csrf' => 'wrong'];
check('wrong token is rejected', !csrf_valid());

$_POST = [];
check('missing token is rejected', !csrf_valid());

$_POST = ['csrf' => ['abc123']];
check('token sent as an array is rejected', !csrf_valid());

$_POST = ['csrf' => 'ABC123'];
check('token comparison is case sensitive', !csrf_valid());

// The bug this test guards against: no token in the session yet.
$_SESSION = [];
$_POST    = ['csrf' => ''];
check('empty token vs empty session is REJECTED', !csrf_valid());

$_POST = [];
check('no token at all vs empty session is REJECTED', !csrf_valid());

$_SESSION = ['csrf' => ''];
$_POST    = ['csrf' => ''];
check('empty token vs empty stored token is REJECTED', !csrf_valid());

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);
