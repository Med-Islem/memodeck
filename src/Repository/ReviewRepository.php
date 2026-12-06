<?php
declare(strict_types=1);

final class ReviewRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * The next card to study: due reviews first (oldest due date first),
     * then new cards (only if $allowNew). This is the JOIN from spec section 7.3.
     */
    public function nextCard(int $userId, bool $allowNew, string $today): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.front, c.back, d.title AS deck_title,
                    (uc.card_id IS NULL) AS is_new
             FROM user_decks ud
             JOIN decks d ON d.id = ud.deck_id AND (d.is_public = 1 OR d.owner_id = ud.user_id)
             JOIN cards c ON c.deck_id = d.id
             LEFT JOIN user_cards uc ON uc.card_id = c.id AND uc.user_id = ud.user_id
             WHERE ud.user_id = ?
               AND ( (uc.card_id IS NULL AND ? = 1) OR uc.due_date <= ? )
             ORDER BY (uc.card_id IS NULL), uc.due_date, c.id
             LIMIT 1'
        );
        $stmt->execute([$userId, $allowNew ? 1 : 0, $today]);
        return $stmt->fetch() ?: null;
    }

    public function countDue(int $userId, string $today): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM user_cards uc
             JOIN cards c       ON c.id = uc.card_id
             JOIN decks d       ON d.id = c.deck_id
             JOIN user_decks ud ON ud.deck_id = d.id AND ud.user_id = uc.user_id
             WHERE uc.user_id = ? AND uc.due_date <= ?
               AND (d.is_public = 1 OR d.owner_id = uc.user_id)'
        );
        $stmt->execute([$userId, $today]);
        return (int)$stmt->fetchColumn();
    }

    /** Cards in the user's decks that they have never reviewed. */
    public function countNewAvailable(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM user_decks ud
             JOIN decks d ON d.id = ud.deck_id AND (d.is_public = 1 OR d.owner_id = ud.user_id)
             JOIN cards c ON c.deck_id = d.id
             LEFT JOIN user_cards uc ON uc.card_id = c.id AND uc.user_id = ud.user_id
             WHERE ud.user_id = ? AND uc.card_id IS NULL'
        );
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    /** New cards whose very first review happened today (for the daily limit). */
    public function countNewStartedToday(int $userId, string $dayStart): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM (
                 SELECT card_id FROM review_log
                 WHERE user_id = ? AND card_id IS NOT NULL
                 GROUP BY card_id
                 HAVING MIN(reviewed_at) >= ?
             ) AS first_reviews'
        );
        $stmt->execute([$userId, $dayStart]);
        return (int)$stmt->fetchColumn();
    }

    public function countReviewedToday(int $userId, string $dayStart): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM review_log WHERE user_id = ? AND reviewed_at >= ?'
        );
        $stmt->execute([$userId, $dayStart]);
        return (int)$stmt->fetchColumn();
    }

    /** Updates the SM-2 state and logs the rating, atomically. */
    public function saveReview(int $userId, int $cardId, array $state, int $quality, string $now): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO user_cards
                    (user_id, card_id, repetitions, interval_days, ease_factor, due_date, last_reviewed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    repetitions      = VALUES(repetitions),
                    interval_days    = VALUES(interval_days),
                    ease_factor      = VALUES(ease_factor),
                    due_date         = VALUES(due_date),
                    last_reviewed_at = VALUES(last_reviewed_at)'
            );
            $stmt->execute([
                $userId, $cardId,
                $state['repetitions'], $state['interval_days'], $state['ease_factor'],
                $state['due_date'], $now,
            ]);

            $stmt = $this->pdo->prepare(
                'INSERT INTO review_log (user_id, card_id, rating, reviewed_at) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $cardId, $quality, $now]);

            $this->pdo->commit();
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

        /** Distinct days (Y-m-d) on which the user reviewed at least one card, newest first. */
    public function reviewDays(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT DATE(reviewed_at) AS day
             FROM review_log
             WHERE user_id = ?
             ORDER BY day DESC
             LIMIT 400'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Decks the user follows (and may still see), with due / new / total card counts. */
    public function followedDecksWithCounts(int $userId, string $today): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.id, d.title, d.course,
                    COUNT(c.id) AS card_count,
                    COALESCE(SUM(uc.card_id IS NOT NULL AND uc.due_date <= ?), 0) AS due_count,
                    COALESCE(SUM(c.id IS NOT NULL AND uc.card_id IS NULL), 0)     AS new_count
             FROM user_decks ud
             JOIN decks d ON d.id = ud.deck_id AND (d.is_public = 1 OR d.owner_id = ud.user_id)
             LEFT JOIN cards c       ON c.deck_id = d.id
             LEFT JOIN user_cards uc ON uc.card_id = c.id AND uc.user_id = ud.user_id
             WHERE ud.user_id = ?
             GROUP BY d.id, d.title, d.course
             ORDER BY d.title'
        );
        $stmt->execute([$today, $userId]);
        return $stmt->fetchAll();
    }

        /** Per followed deck: total / new / learning / mastered cards for this user. */
    public function deckProgress(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.id, d.title, d.course,
                    COUNT(c.id) AS total,
                    COALESCE(SUM(c.id IS NOT NULL AND uc.card_id IS NULL), 0)        AS new_count,
                    COALESCE(SUM(uc.card_id IS NOT NULL AND uc.interval_days < 21), 0) AS learning_count,
                    COALESCE(SUM(uc.interval_days >= 21), 0)                         AS mastered_count
             FROM user_decks ud
             JOIN decks d ON d.id = ud.deck_id AND (d.is_public = 1 OR d.owner_id = ud.user_id)
             LEFT JOIN cards c       ON c.deck_id = d.id
             LEFT JOIN user_cards uc ON uc.card_id = c.id AND uc.user_id = ud.user_id
             WHERE ud.user_id = ?
             GROUP BY d.id, d.title, d.course
             ORDER BY d.title'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Per deck: number of ratings and number that were not "Again". */
    public function retentionByDeck(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.deck_id, COUNT(*) AS total, SUM(rl.rating > 0) AS kept
             FROM review_log rl
             JOIN cards c ON c.id = rl.card_id
             WHERE rl.user_id = ?
             GROUP BY c.deck_id'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_UNIQUE);   // indexed by deck_id
    }

        /**
     * Number of ratings per day for the last $days days, today included.
     * Returns ['Y-m-d' => count]; days without reviews are simply absent.
     */
    public function reviewsPerDay(int $userId, string $today, int $days = 14): array
    {
        $start = (new DateTimeImmutable($today))
            ->modify('-' . ($days - 1) . ' days')
            ->format('Y-m-d 00:00:00');

        $stmt = $this->pdo->prepare(
            'SELECT DATE(reviewed_at) AS day, COUNT(*) AS n
             FROM review_log
             WHERE user_id = ? AND reviewed_at >= ?
             GROUP BY DATE(reviewed_at)'
        );
        $stmt->execute([$userId, $start]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);   // 'day' => n
    }
}