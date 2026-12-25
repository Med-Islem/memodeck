<?php
declare(strict_types=1);

/** Role rules. Pure functions: no database, no session. */
final class Roles
{
    public const STUDENT = 'student';
    public const TEACHER = 'teacher';
    public const ADMIN   = 'admin';
    public const ALL     = [self::STUDENT, self::TEACHER, self::ADMIN];

    public static function isValid(string $role): bool
    {
        return in_array($role, self::ALL, true);
    }

    /**
     * An "official" deck is a public deck published by a teacher (or an admin).
     * It is derived from existing data, so the database schema does not change.
     * Expects the keys 'is_public' and 'owner_role'.
     */
    public static function isOfficial(array $deck): bool
    {
        return !empty($deck['is_public'])
            && in_array($deck['owner_role'] ?? '', [self::TEACHER, self::ADMIN], true);
    }

    /**
     * Rules for an admin changing someone's role. Returns an error message,
     * or null when the change is allowed. Pure: the caller supplies the numbers.
     *
     * $actor and $target need the keys 'id' and 'role'.
     * $adminCount = how many admins exist right now.
     */
    public static function roleChangeError(array $actor, array $target, string $newRole, int $adminCount): ?string
    {
        if (!self::isValid($newRole)) {
            return 'Unknown role.';
        }
        if (($actor['role'] ?? '') !== self::ADMIN) {
            return 'Only an admin can change roles.';
        }
        if ((int)$actor['id'] === (int)$target['id']) {
            return 'You cannot change your own role.';
        }
        if ($target['role'] === $newRole) {
            return 'This user already has the role "' . $newRole . '".';
        }
        if ($target['role'] === self::ADMIN && $newRole !== self::ADMIN && $adminCount <= 1) {
            return 'The site must keep at least one admin.';
        }
        return null;
    }
}
