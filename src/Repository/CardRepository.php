<?php
declare(strict_types=1);

final class CardRepository
{
    public function __construct(private PDO $pdo) {}

    public function listByDeck(int $deckId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, deck_id, front, back FROM cards WHERE deck_id = ? ORDER BY id'
        );
        $stmt->execute([$deckId]);
        return $stmt->fetchAll();
    }

    /** A card together with its deck's owner and visibility (for access checks). */
    public function findWithDeck(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.deck_id, c.front, c.back,
                    d.owner_id, d.is_public, d.title AS deck_title
             FROM cards c
             JOIN decks d ON d.id = c.deck_id
             WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $deckId, string $front, string $back): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO cards (deck_id, front, back) VALUES (?, ?, ?)');
        $stmt->execute([$deckId, $front, $back]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, string $front, string $back): void
    {
        $stmt = $this->pdo->prepare('UPDATE cards SET front = ?, back = ? WHERE id = ?');
        $stmt->execute([$front, $back, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM cards WHERE id = ?');
        $stmt->execute([$id]);   // user_cards and review_log rows go with it (CASCADE)
    }
}