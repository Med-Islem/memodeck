<?php
declare(strict_types=1);

/** Study logic shared by the HTML controller and the JSON API. */
final class StudyService
{
    public const SAVED     = 'saved';
    public const SKIPPED   = 'skipped';     // already reviewed / limit reached: nothing saved
    public const NOT_FOUND = 'not_found';
    public const INVALID   = 'invalid';

    public function __construct(
        private ReviewRepository $reviews,
        private CardRepository $cards,
        private int $newPerDay
    ) {}

    private function quotaLeft(int $userId, string $dayStart): int
    {
        return max(0, $this->newPerDay - $this->reviews->countNewStartedToday($userId, $dayStart));
    }

    /** The next card (or null) plus every counter the study screen shows. */
    public function snapshot(int $userId): array
    {
        $today    = (new DateTimeImmutable('today'))->format('Y-m-d');
        $dayStart = $today . ' 00:00:00';

        $quotaLeft    = $this->quotaLeft($userId, $dayStart);
        $card         = $this->reviews->nextCard($userId, $quotaLeft > 0, $today);
        $newAvailable = $this->reviews->countNewAvailable($userId);

        return [
            'card' => $card === null ? null : [
                'id'         => (int)$card['id'],
                'front'      => $card['front'],
                'back'       => $card['back'],
                'deck_title' => $card['deck_title'],
                'is_new'     => (int)$card['is_new'] === 1,
            ],
            'due'         => $this->reviews->countDue($userId, $today),
            'new'         => min($newAvailable, $quotaLeft),
            'reviewed'    => $this->reviews->countReviewedToday($userId, $dayStart),
            'waiting_new' => $quotaLeft === 0 ? $newAvailable : 0,
            'new_per_day' => $this->newPerDay,
        ];
    }

    /** Validates, runs SM-2 and saves one rating. Returns one of the constants above. */
    public function rate(int $userId, int $cardId, string $ratingKey): string
    {
        if (!isset(Sm2::QUALITY[$ratingKey])) {
            return self::INVALID;
        }

        // Access check: card exists AND is in a deck this user follows and may see.
        $card = $cardId > 0 ? $this->cards->findForUser($userId, $cardId) : null;
        if ($card === null) {
            return self::NOT_FOUND;
        }

        $today    = new DateTimeImmutable('today');
        $todayStr = $today->format('Y-m-d');
        $isNew    = (int)$card['is_new'] === 1;

        // Guards against double submissions and the daily new-card limit.
        if (!$isNew && $card['due_date'] > $todayStr) {
            return self::SKIPPED;
        }
        if ($isNew && $this->quotaLeft($userId, $todayStr . ' 00:00:00') === 0) {
            return self::SKIPPED;
        }

        // The SM-2 state comes from the database, never from the browser.
        $state = $isNew
            ? Sm2::initialState($today)
            : [
                'repetitions'   => $card['repetitions'],
                'interval_days' => $card['interval_days'],
                'ease_factor'   => $card['ease_factor'],
                'due_date'      => $card['due_date'],
            ];

        $quality  = Sm2::QUALITY[$ratingKey];
        $newState = Sm2::next($state, $quality, $today);

        $this->reviews->saveReview($userId, $cardId, $newState, $quality, date('Y-m-d H:i:s'));
        return self::SAVED;
    }
}