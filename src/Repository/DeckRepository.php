<?php
declare(strict_types=1);

final class DeckRepository
{
    public function __construct(private PDO $pdo) {}

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.*, u.name AS owner_name, u.role AS owner_role
             FROM decks d
             JOIN users u ON u.id = d.owner_id
             WHERE d.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Decks a user may see: public ones + their own. */
    public function listVisibleTo(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.id, d.owner_id, d.title, d.course, d.description, d.is_public,
                    u.name AS owner_name, u.role AS owner_role,
                    (SELECT COUNT(*) FROM cards c WHERE c.deck_id = d.id) AS card_count,
                    (SELECT COUNT(*) FROM user_decks ud
                      WHERE ud.deck_id = d.id AND ud.user_id = ?) AS followed
             FROM decks d
             JOIN users u ON u.id = d.owner_id
             WHERE d.is_public = 1 OR d.owner_id = ?
             ORDER BY d.created_at DESC, d.id DESC'
        );
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll();
    }

    /** Creates the deck and makes the owner follow it, atomically. */
    public function create(int $ownerId, string $title, string $course, string $description, bool $isPublic): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO decks (owner_id, title, course, description, is_public)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$ownerId, $title, $course, $description, (int)$isPublic]);
            $id = (int)$this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare('INSERT INTO user_decks (user_id, deck_id) VALUES (?, ?)');
            $stmt->execute([$ownerId, $id]);

            $this->pdo->commit();
            return $id;
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

    public function update(int $id, string $title, string $course, string $description, bool $isPublic): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE decks SET title = ?, course = ?, description = ?, is_public = ? WHERE id = ?'
        );
        $stmt->execute([$title, $course, $description, (int)$isPublic, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM decks WHERE id = ?');
        $stmt->execute([$id]);   // cards are removed by ON DELETE CASCADE
    }

    public function follow(int $userId, int $deckId): void
    {
        $stmt = $this->pdo->prepare('INSERT IGNORE INTO user_decks (user_id, deck_id) VALUES (?, ?)');
        $stmt->execute([$userId, $deckId]);
    }

    public function unfollow(int $userId, int $deckId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM user_decks WHERE user_id = ? AND deck_id = ?');
        $stmt->execute([$userId, $deckId]);
    }

    public function isFollowing(int $userId, int $deckId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM user_decks WHERE user_id = ? AND deck_id = ?');
        $stmt->execute([$userId, $deckId]);
        return (bool)$stmt->fetchColumn();
    }

        /** Every deck on the site, for moderation. */
    public function listForAdmin(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.id, d.title, d.course, d.is_public, d.created_at,
                    u.name AS owner_name, u.role AS owner_role,
                    (SELECT COUNT(*) FROM cards c WHERE c.deck_id = d.id) AS card_count,
                    (SELECT COUNT(*) FROM user_decks ud WHERE ud.deck_id = d.id AND ud.user_id <> d.owner_id) AS followers
             FROM decks d
             JOIN users u ON u.id = d.owner_id
             ORDER BY d.created_at DESC, d.id DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
}