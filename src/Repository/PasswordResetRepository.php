<?php
declare(strict_types=1);

final class PasswordResetRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Stores a new token hash. Older unused links of the same user are revoked,
     * so only the newest link works. Rows are kept (marked used) so requests can be counted.
     */
    public function create(int $userId, string $tokenHash, string $now, string $expiresAt): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL');
            $stmt->execute([$now, $userId]);

            $stmt = $this->pdo->prepare(
                'INSERT INTO password_resets (user_id, token_hash, created_at, expires_at) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $tokenHash, $now, $expiresAt]);

            // Housekeeping: forget anything older than a week.
            $stmt = $this->pdo->prepare('DELETE FROM password_resets WHERE created_at < ?');
            $stmt->execute([(new DateTimeImmutable($now))->modify('-7 days')->format('Y-m-d H:i:s')]);

            $this->pdo->commit();
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

    /** How many links were requested for this user since $since (used to limit abuse). */
    public function countSince(int $userId, string $since): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at >= ?');
        $stmt->execute([$userId, $since]);
        return (int)$stmt->fetchColumn();
    }

    /** The owner of a token that exists, is unused and has not expired. Otherwise null. */
    public function findValid(string $tokenHash, string $now): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT pr.id, pr.user_id, u.name, u.email
             FROM password_resets pr
             JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > ?'
        );
        $stmt->execute([$tokenHash, $now]);
        return $stmt->fetch() ?: null;
    }

    /** Sets the new password and burns every open link of that user, in one transaction. */
    public function complete(int $userId, string $passwordHash, string $now): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([$passwordHash, $userId]);

            $stmt = $this->pdo->prepare('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL');
            $stmt->execute([$now, $userId]);

            $this->pdo->commit();
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }
}
