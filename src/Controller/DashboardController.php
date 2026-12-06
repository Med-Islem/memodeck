<?php
declare(strict_types=1);

final class DashboardController
{
    public function __construct(
        private ReviewRepository $reviews,
        private int $newPerDay
    ) {}

    public function index(): void
    {
        $user     = Auth::user();
        $userId   = (int)$user['id'];
        $today    = (new DateTimeImmutable('today'))->format('Y-m-d');
        $dayStart = $today . ' 00:00:00';

        $newLeft  = max(0, $this->newPerDay - $this->reviews->countNewStartedToday($userId, $dayStart));
        $activity = Activity::lastDays($this->reviews->reviewsPerDay($userId, $today), $today);

        render('dashboard', [
            'title'         => 'Dashboard',
            'user'          => $user,
            'due'           => $this->reviews->countDue($userId, $today),
            'newToday'      => min($this->reviews->countNewAvailable($userId), $newLeft),
            'reviewed'      => $this->reviews->countReviewedToday($userId, $dayStart),
            'streak'        => Streak::current($this->reviews->reviewDays($userId), $today),
            'decks'         => $this->reviews->followedDecksWithCounts($userId, $today),
            'activity'      => $activity,
            'activityTotal' => array_sum(array_column($activity, 'count')),
            'scripts'       => ['chart.js'],
        ]);
    }
}