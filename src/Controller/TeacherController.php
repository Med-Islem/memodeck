<?php
declare(strict_types=1);

final class TeacherController
{
    public function __construct(
        private ClassStatsRepository $stats,
        private DeckRepository $decks
    ) {}

    /** "Recent" = the last 7 days, today included. */
    private function since(): string
    {
        return (new DateTimeImmutable('today'))->modify('-6 days')->format('Y-m-d 00:00:00');
    }

    /** Deck that exists AND (belongs to this teacher OR the user is an admin), else 404 / 403. */
    private function classDeck(int $id): array
    {
        $deck = $id > 0 ? $this->decks->findById($id) : null;
        if ($deck === null) {
            abort(404, 'Deck not found.');
        }
        if (!Auth::hasRole(Roles::ADMIN) && (int)$deck['owner_id'] !== (int)Auth::user()['id']) {
            abort(403, 'Access denied: you can only see statistics for your own decks.');
        }
        return $deck;
    }

    /* ---------- /teacher/class : one row per deck ---------- */

    public function index(): void
    {
        Auth::requireRole(Roles::TEACHER, Roles::ADMIN);   // server-side role check (F28)

        $isAdmin = Auth::hasRole(Roles::ADMIN);
        $myId    = (int)Auth::user()['id'];

        $rows = [];
        foreach ($this->stats->decksOverview($isAdmin ? null : $myId, null, $this->since()) as $r) {
            $rows[] = $r + ['retention' => Format::percent($r['kept'], $r['ratings'])];
        }

        render('teacher/class', [
            'title'   => 'Class statistics',
            'rows'    => $rows,
            'isAdmin' => $isAdmin,
        ]);
    }

    /* ---------- /teacher/class?deck=ID : one deck in detail ---------- */

    public function deck(): void
    {
        Auth::requireRole(Roles::TEACHER, Roles::ADMIN);

        $deck    = $this->classDeck(int_param($_GET, 'deck'));
        $deckId  = (int)$deck['id'];
        $ownerId = (int)$deck['owner_id'];

        $overview = $this->stats->decksOverview(null, $deckId, $this->since())[0];
        $overview['retention'] = Format::percent($overview['kept'], $overview['ratings']);

        $students = [];
        foreach ($this->stats->students($deckId, $ownerId) as $s) {
            $students[] = $s + [
                'retention'  => Format::percent($s['kept'], $s['ratings']),
                'last_label' => Format::relativeDay($s['last_review']),
            ];
        }

        render('teacher/deck', [
            'title'    => $deck['title'],
            'deck'     => $deck,
            'overview' => $overview,
            'students' => $students,
            'hardest'  => $this->stats->hardestCards($deckId, $ownerId),
        ]);
    }
}
