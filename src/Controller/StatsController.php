<?php
declare(strict_types=1);

final class StatsController
{
    public function __construct(private ReviewRepository $reviews) {}

    public function index(): void
    {
        $userId    = (int)Auth::user()['id'];
        $progress  = $this->reviews->deckProgress($userId);
        $retention = $this->reviews->retentionByDeck($userId);

        $rows = [];
        foreach ($progress as $p) {
            $r     = $retention[$p['id']] ?? null;
            $rows[] = $p + [
                'ratings'   => $r ? (int)$r['total'] : 0,
                'retention' => ($r && (int)$r['total'] > 0)
                    ? (int)round(100 * (int)$r['kept'] / (int)$r['total'])
                    : null,
            ];
        }

        render('stats', ['title' => 'Statistics', 'rows' => $rows]);
    }
}