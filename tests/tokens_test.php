<?php
declare(strict_types=1);

require __DIR__ . '/../src/Tokens.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . "\n";
    if (!$ok) { $failures++; }
}

[$token, $hash] = Tokens::generate();
check('token is 64 hexadecimal characters', preg_match('/^[a-f0-9]{64}$/', $token) === 1);
check('stored hash is 64 hexadecimal characters', preg_match('/^[a-f0-9]{64}$/', $hash) === 1);
check('the hash is NOT the token', $hash !== $token);
check('hashing the token again gives the stored hash', Tokens::hash($token) === $hash);
check('two generated tokens are different', Tokens::generate()[0] !== $token);
check('two different tokens have different hashes', Tokens::generate()[1] !== $hash);

check('a real token passes the shape check', Tokens::looksValid($token));
check('empty string is rejected', !Tokens::looksValid(''));
check('too short is rejected', !Tokens::looksValid('abc123'));
check('uppercase is rejected', !Tokens::looksValid(strtoupper($token)));
check('non-hex characters are rejected', !Tokens::looksValid(str_repeat('z', 64)));
check('a SQL-injection style value is rejected', !Tokens::looksValid("' OR '1'='1"));
check('the reset window is 60 minutes', Tokens::RESET_MINUTES === 60);

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);
