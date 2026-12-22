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
}
