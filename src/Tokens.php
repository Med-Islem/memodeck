<?php
declare(strict_types=1);

/** Random one-time tokens for password reset links. Pure: no database, no session. */
final class Tokens
{
    public const RESET_MINUTES = 60;

    /** @return array{0:string,1:string} [token to put in the email, hash to store in the database] */
    public static function generate(): array
    {
        $token = bin2hex(random_bytes(32));          // 64 hex characters, 256 bits of randomness
        return [$token, self::hash($token)];
    }

    /** Only this hash is stored. A leaked database therefore contains no usable links. */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Cheap shape check, so garbage never reaches the database. */
    public static function looksValid(string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
    }
}
