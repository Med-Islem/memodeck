<?php
declare(strict_types=1);

final class StudyController
{
    public function __construct(
        private ReviewRepository $reviews,
        private CardRepository $cards,
        private int $newPerDay
    ) {}

    private function userId(): int
    {
        return (int)Auth::user()['id'];
    }

    private function quotaLeft(int $userId, string $dayStart): int
    {
        return max(0, $this->newPerDay - $this->reviews->countNewStartedToday($userId, $dayStart));
    }

    /* ---------- Show the next card ---------- */

    public function index(): void
    {
        $userId   = $this->userId();
        $today    = (new DateTimeImmutable('today'))->format('Y-m-d');
        $dayStart = $today . ' 00:00:00';

        $quotaLeft    = $this->quotaLeft($userId, $dayStart);
        $card         = $this->reviews->nextCard($userId, $quotaLeft > 0, $today);
        $reviewed     = $this->reviews->countReviewedToday($userId, $dayStart);
        $newAvailable = $this->reviews->countNewAvailable($userId);

        if ($card === null) {
            render('study/done', [
                'title'        => 'Study',
                'reviewed'     => $reviewed,
                'waitingNew'   => $quotaLeft === 0 ? $newAvailable : 0,
                'newPerDay'    => $this->newPerDay,
            ]);
            return;
        }

        render('study/index', [
            'title'    => 'Study',
            'card'     => $card,
            'dueCount' => $this->reviews->countDue($userId, $today),
            'newCount' => min($newAvailable, $quotaLeft),
            'reviewed' => $reviewed,
            'scripts'  => ['study.js'],
        ]);
    }

    /* ---------- Rate a card ---------- */

    public function rate(): void
    {
        csrf_check();

        $userId    = $this->userId();
        $cardId    = int_param($_POST, 'id');
        $ratingKey = (string)($_POST['rating'] ?? '');

        if (!isset(Sm2::QUALITY[$ratingKey])) {
            abort(400, 'Invalid rating.');
        }

        // Access check: card exists AND is in a deck this user follows and may see.
        $card = $cardId > 0 ? $this->cards->findForUser($userId, $cardId) : null;
        if ($card === null) {
            abort(404, 'Card not found, or not in one of your decks.');
        }

        $today    = new DateTimeImmutable('today');
        $todayStr = $today->format('Y-m-d');
        $isNew    = (int)$card['is_new'] === 1;

        // Guard against double submissions (refresh, back button, double click):
        if (!$isNew && $card['due_date'] > $todayStr) {
            redirect('/study');                       // already reviewed, not due anymore
        }
        if ($isNew && $this->quotaLeft($userId, $today->format('Y-m-d 00:00:00')) === 0) {
            redirect('/study');                       // daily new-card limit reached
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

        redirect('/study');
    }
}