<?php
declare(strict_types=1);

final class UserRepository
{
    public function __construct(private PDO $pdo) {}

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, password_hash, role FROM users WHERE email = ?'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, email, password_hash, role FROM users WHERE id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $name, string $email, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)'
        );
        $stmt->execute([$name, $email, $passwordHash]);
        return (int)$this->pdo->lastInsertId();
    }

        public function updateName(int $id, string $name): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
        $stmt->execute([$name, $id]);
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, $id]);
    }

        /** Every user with their deck count. Never selects password_hash. */
    public function listAll(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.name, u.email, u.role, u.created_at,
                    (SELECT COUNT(*) FROM decks d WHERE d.owner_id = u.id) AS deck_count
             FROM users u
             ORDER BY CASE u.role WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END, u.name'
        );
        $stmt->execute([Roles::ADMIN, Roles::TEACHER]);
        return $stmt->fetchAll();
    }

    /**
     * Changes a role. Returns an error message, or null when it worked.
     * Runs in a transaction that locks the admin rows, so two admins cannot
     * demote each other at the same moment and leave the site without an admin.
     */
    public function changeRole(int $actorId, int $targetId, string $newRole): ?string
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT id FROM users WHERE role = ? FOR UPDATE');
            $stmt->execute([Roles::ADMIN]);
            $adminCount = count($stmt->fetchAll());

            $actor  = $this->findById($actorId);
            $target = $this->findById($targetId);

            $error = ($actor === null || $target === null)
                ? 'User not found.'
                : Roles::roleChangeError($actor, $target, $newRole, $adminCount);

            if ($error === null) {
                $stmt = $this->pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
                $stmt->execute([$newRole, $targetId]);
            }

            $this->pdo->commit();
            return $error;
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }
}