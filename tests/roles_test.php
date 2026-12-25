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


// ----- roleChangeError: who may change whose role -----
$admin1  = ['id' => 1, 'role' => 'admin'];
$admin2  = ['id' => 9, 'role' => 'admin'];
$teacher = ['id' => 2, 'role' => 'teacher'];
$student = ['id' => 3, 'role' => 'student'];

check('admin can promote a student to teacher', Roles::roleChangeError($admin1, $student, 'teacher', 1) === null);
check('admin can demote a teacher to student', Roles::roleChangeError($admin1, $teacher, 'student', 1) === null);
check('admin can promote a teacher to admin', Roles::roleChangeError($admin1, $teacher, 'admin', 1) === null);
check('admin can demote ANOTHER admin when 2 admins exist', Roles::roleChangeError($admin1, $admin2, 'student', 2) === null);
check('admin cannot change their own role', Roles::roleChangeError($admin1, $admin1, 'student', 2) === 'You cannot change your own role.');
check('an unknown role is rejected', Roles::roleChangeError($admin1, $student, 'superuser', 1) === 'Unknown role.');
check('an empty role is rejected', Roles::roleChangeError($admin1, $student, '', 1) === 'Unknown role.');
check('a teacher cannot change roles', Roles::roleChangeError($teacher, $student, 'teacher', 1) === 'Only an admin can change roles.');
check('a student cannot change roles', Roles::roleChangeError($student, $teacher, 'student', 1) === 'Only an admin can change roles.');
check('setting the role a user already has is refused', str_contains((string)Roles::roleChangeError($admin1, $teacher, 'teacher', 1), 'already has'));
check('the last admin cannot be demoted', Roles::roleChangeError($admin1, $admin2, 'student', 1) === 'The site must keep at least one admin.');
check('role check wins over the other rules (student acting on self)', Roles::roleChangeError($student, $student, 'admin', 1) === 'Only an admin can change roles.');

echo $failures === 0 ? "\nAll tests passed.\n" : "\n$failures test(s) FAILED.\n";
exit($failures === 0 ? 0 : 1);
