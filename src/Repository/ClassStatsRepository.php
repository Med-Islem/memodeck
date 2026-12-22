<?php
declare(strict_types=1);

/** Class-level statistics for teachers. Reviews made by the deck owner are never counted. */
final class ClassStatsRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * One row per deck, with numbers about the students who follow it.
     * $ownerId = null means "any owner" (admin); $deckId = null means "every deck".
     * $since = start of the "recent" window, 'Y-m-d H:i:s'.
     */
    public function decksOverview(?int $ownerId, ?int $deckId, string $since): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.id, d.owner_id, d.title, d.course, d.is_public,
                    (SELECT COUNT(*) FROM cards c
                      WHERE c.deck_id = d.id) AS card_count,
                    (SELECT COUNT(*) FROM user_decks ud
                      WHERE ud.deck_id = d.id AND ud.user_id <> d.owner_id) AS students,
                    (SELECT COUNT(*) FROM review_log r1 JOIN cards c1 ON c1.id = r1.card_id
                      WHERE c1.deck_id = d.id AND r1.user_id <> d.owner_id AND r1.reviewed_at >= ?) AS reviews_recent,
                    (SELECT COUNT(*) FROM review_log r2 JOIN cards c2 ON c2.id = r2.card_id
                      WHERE c2.deck_id = d.id AND r2.user_id <> d.owner_id) AS ratings,
                    (SELECT COALESCE(SUM(r3.rating > 0), 0) FROM review_log r3 JOIN cards c3 ON c3.id = r3.card_id
                      WHERE c3.deck_id = d.id AND r3.user_id <> d.owner_id) AS kept
             FROM decks d
             WHERE (? IS NULL OR d.owner_id = ?)
               AND (? IS NULL OR d.id = ?)
             ORDER BY d.is_public DESC, d.title'
        );
        $stmt->execute([$since, $ownerId, $ownerId, $deckId, $deckId]);
        return $stmt->fetchAll();
    }

    /** One row per student following the deck (the owner is excluded). */
    public function students(int $deckId, int $ownerId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.id, u.name,
                    COUNT(DISTINCT uc.card_id)               AS cards_seen,
                    COALESCE(SUM(uc.interval_days >= 21), 0) AS mastered,
                    COALESCE(r.ratings, 0)                   AS ratings,
                    COALESCE(r.kept, 0)                      AS kept,
                    r.last_review
             FROM user_decks ud
             JOIN users u ON u.id = ud.user_id
             LEFT JOIN cards c       ON c.deck_id = ud.deck_id
             LEFT JOIN user_cards uc ON uc.card_id = c.id AND uc.user_id = u.id
             LEFT JOIN (
                 SELECT rl.user_id, COUNT(*) AS ratings, SUM(rl.rating > 0) AS kept, MAX(rl.reviewed_at) AS last_review
                 FROM review_log rl JOIN cards c2 ON c2.id = rl.card_id
                 WHERE c2.deck_id = ?
                 GROUP BY rl.user_id
             ) r ON r.user_id = u.id
             WHERE ud.deck_id = ? AND ud.user_id <> ?
             GROUP BY u.id, u.name, r.ratings, r.kept, r.last_review
             ORDER BY u.name'
        );
        $stmt->execute([$deckId, $deckId, $ownerId]);
        return $stmt->fetchAll();
    }

    /** The cards the class misses most (at least 3 ratings, lowest retention first). */
    public function hardestCards(int $deckId, int $ownerId, int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.front,
                    COUNT(*)                         AS ratings,
                    SUM(rl.rating = 0)               AS again_count,
                    ROUND(100 * AVG(rl.rating > 0))  AS retention
             FROM cards c
             JOIN review_log rl ON rl.card_id = c.id
             WHERE c.deck_id = ? AND rl.user_id <> ?
             GROUP BY c.id, c.front
             HAVING COUNT(*) >= 3
             ORDER BY retention ASC, ratings DESC, c.id
             LIMIT ?'
        );
        $stmt->bindValue(1, $deckId, PDO::PARAM_INT);
        $stmt->bindValue(2, $ownerId, PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
