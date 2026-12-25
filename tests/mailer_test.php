<?php
declare(strict_types=1);

require __DIR__ . '/../src/Mailer.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . "\n";
    if (!$ok) { $failures++; }
}

$now = new DateTimeImmutable('2026-03-10 09:15:00 +0100');
$body = "Hello Sara,\r\nReset: http://localhost:8000/reset-password?token=abc\r\n.\r\nAccents: é à ç, Arabic: مرحبا";
$msg = Mailer::buildMessage('no-reply@memodeck.test', 'MemoDeck', 'sara@memodeck.test', 'Reset your password', $body, $now, 'id123@memodeck');

[$head, $enc] = explode("\r\n\r\n", $msg, 2);
check('headers and body are separated by a blank line', $enc !== '');
check('From header is present', str_contains($head, 'From: =?UTF-8?B?') && str_contains($head, '<no-reply@memodeck.test>'));
check('To header is present', str_contains($head, "To: <sara@memodeck.test>"));
check('Subject is encoded as UTF-8', str_contains($head, 'Subject: =?UTF-8?B?' . base64_encode('Reset your password') . '?='));
check('Date header uses the given time', str_contains($head, 'Date: Tue, 10 Mar 2026 09:15:00 +0100'));
check('Message-ID is present', str_contains($head, 'Message-ID: <id123@memodeck>'));
check('body is declared base64 UTF-8 text', str_contains($head, 'Content-Transfer-Encoding: base64') && str_contains($head, 'charset=UTF-8'));
check('the body decodes back to the original (line breaks normalised)', base64_decode(str_replace("\r\n", '', $enc)) === str_replace("\r\n", "\n", $body));
check('accents and Arabic survive', str_contains(base64_decode(str_replace("\r\n", '', $enc)), 'é à ç') && str_contains(base64_decode(str_replace("\r\n", '', $enc)), 'مرحبا'));
check('every encoded body line is 76 characters or fewer', max(array_map('strlen', explode("\r\n", rtrim($enc)))) <= 76);
check('message ends with CRLF', str_ends_with($msg, "\r\n"));

// Header injection: a subject or name with line breaks must not create new headers.
$evil = Mailer::buildMessage('no-reply@memodeck.test', "Evil\r\nBcc: spy@evil.test", 'sara@memodeck.test', "Hi\r\nBcc: spy@evil.test", 'x', $now, 'id@memodeck');
check('no injected Bcc header via subject or name', !preg_match('/^Bcc:/mi', $evil));
$evil2 = Mailer::buildMessage('no-reply@memodeck.test', 'MemoDeck', "sara@memodeck.test\r\nBcc: spy@evil.test", 'Hi', 'x', $now, 'id@memodeck');
check('no injected Bcc header via recipient', !preg_match('/^Bcc:/mi', $evil2));

check('isEmail accepts a normal address', Mailer::isEmail('sara@memodeck.test'));
check('isEmail rejects a missing @', !Mailer::isEmail('sara.memodeck.test'));
check('isEmail rejects line breaks', !Mailer::isEmail("sara@memodeck.test\r\nBcc: x@y.z"));
check('isEmail rejects an empty string', !Mailer::isEmail(''));
check('clean() removes line breaks', Mailer::clean("a\r\nb\nc") === 'a b c');

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);
