<?php
declare(strict_types=1);

require __DIR__ . '/../src/Roles.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . "\n";
    if (!$ok) { $failures++; }
}

check('student is a valid role', Roles::isValid('student'));
check('teacher is a valid role', Roles::isValid('teacher'));
check('admin is a valid role', Roles::isValid('admin'));
check('"superuser" is not a valid role', !Roles::isValid('superuser'));
check('empty string is not a valid role', !Roles::isValid(''));
check('roles are case sensitive ("Admin" is rejected)', !Roles::isValid('Admin'));

check('public deck by a teacher is official',  Roles::isOfficial(['is_public' => 1, 'owner_role' => 'teacher']));
check('public deck by an admin is official',   Roles::isOfficial(['is_public' => 1, 'owner_role' => 'admin']));
check('public deck by a student is NOT official', !Roles::isOfficial(['is_public' => 1, 'owner_role' => 'student']));
check('private deck by a teacher is NOT official', !Roles::isOfficial(['is_public' => 0, 'owner_role' => 'teacher']));
check('missing keys are NOT official', !Roles::isOfficial([]));

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);
