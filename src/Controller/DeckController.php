<?php
declare(strict_types=1);

final class DeckController
{
      public function __construct(
        private DeckRepository $decks,
        private CardRepository $cards
    ) {}

    private function userId(): int
    {
        return (int)Auth::user()['id'];
    }

    /** Deck that exists AND belongs to the current user, else 404 / 403. */
    private function ownedDeck(int $id): array
    {
        $deck = $id > 0 ? $this->decks->findById($id) : null;
        if ($deck === null) {
            abort(404, 'Deck not found.');
        }
        if ((int)$deck['owner_id'] !== $this->userId()) {
            abort(403, 'Access denied: this deck is not yours.');
        }
        return $deck;
    }

    /** Deck that exists AND is public or owned by the current user. */
    private function accessibleDeck(int $id): array
    {
        $deck = $id > 0 ? $this->decks->findById($id) : null;
        if ($deck === null) {
            abort(404, 'Deck not found.');
        }
        if (!$deck['is_public'] && (int)$deck['owner_id'] !== $this->userId()) {
            abort(403, 'Access denied: this deck is private.');
        }
        return $deck;
    }

    /** Reads and validates the deck form. Returns [data, errors]. */
    private function readForm(): array
    {
        $data = [
            'title'       => trim((string)($_POST['title'] ?? '')),
            'course'      => trim((string)($_POST['course'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'is_public'   => isset($_POST['is_public']),
        ];

        $errors = [];
        if ($data['title'] === '' || mb_strlen($data['title']) > 150) {
            $errors[] = 'Title is required (150 characters maximum).';
        }
        if ($data['course'] === '' || mb_strlen($data['course']) > 100) {
            $errors[] = 'Course is required (100 characters maximum).';
        }
        if (mb_strlen($data['description']) > 2000) {
            $errors[] = 'Description is too long (2000 characters maximum).';
        }
        return [$data, $errors];
    }

    private function showForm(string $heading, string $action, array $deck, array $errors = []): void
    {
        render('decks/form', [
            'title'   => $heading,
            'heading' => $heading,
            'action'  => $action,
            'deck'    => $deck,
            'errors'  => $errors,
        ]);
    }

    /* ---------- List ---------- */

    public function index(): void
    {
        $decks   = $this->decks->listVisibleTo($this->userId());
        $courses = array_values(array_unique(array_column($decks, 'course')));
        sort($courses);

        render('decks/index', [
            'title'   => 'Decks',
            'decks'   => $decks,
            'courses' => $courses,
            'userId'  => $this->userId(),
            'scripts' => ['filter.js'],
        ]);
    }

    /* ---------- View ---------- */

    public function view(): void
    {
        $deck = $this->accessibleDeck(int_param($_GET, 'id'));

        render('decks/view', [
            'title'     => $deck['title'],
            'deck'      => $deck,
            'cards'     => $this->cards->listByDeck((int)$deck['id']),
            'isOwner'   => (int)$deck['owner_id'] === $this->userId(),
            'following' => $this->decks->isFollowing($this->userId(), (int)$deck['id']),
        ]);
    }

    /* ---------- Create ---------- */

    public function showNew(): void
    {
        $this->showForm('New deck', '/decks/new',
            ['title' => '', 'course' => '', 'description' => '', 'is_public' => false]);
    }

    public function create(): void
    {
        csrf_check();
        [$data, $errors] = $this->readForm();

        if ($errors) {
            http_response_code(422);
            $this->showForm('New deck', '/decks/new', $data, $errors);
            return;
        }

        $id = $this->decks->create(
            $this->userId(), $data['title'], $data['course'], $data['description'], $data['is_public']
        );
        flash('success', 'Deck created.');
        redirect('/decks/view?id=' . $id);
    }

    /* ---------- Edit ---------- */

    public function showEdit(): void
    {
        $deck = $this->ownedDeck(int_param($_GET, 'id'));
        $this->showForm('Edit deck', '/decks/edit?id=' . (int)$deck['id'], $deck);
    }

    public function edit(): void
    {
        csrf_check();
        $deck = $this->ownedDeck(int_param($_GET, 'id'));   // ownership check on every write
        [$data, $errors] = $this->readForm();

        if ($errors) {
            http_response_code(422);
            $this->showForm('Edit deck', '/decks/edit?id=' . (int)$deck['id'], $data, $errors);
            return;
        }

        $this->decks->update((int)$deck['id'], $data['title'], $data['course'], $data['description'], $data['is_public']);
        flash('success', 'Deck updated.');
        redirect('/decks/view?id=' . (int)$deck['id']);
    }

    /* ---------- Delete ---------- */

    public function delete(): void
    {
        csrf_check();
        $deck = $this->ownedDeck(int_param($_POST, 'id'));
        $this->decks->delete((int)$deck['id']);
        flash('success', 'Deck deleted.');
        redirect('/decks');
    }

    /* ---------- Follow / unfollow ---------- */

    public function follow(): void
    {
        csrf_check();
        $deck = $this->accessibleDeck(int_param($_POST, 'id'));
        $this->decks->follow($this->userId(), (int)$deck['id']);
        flash('success', 'Deck added to your decks.');
        redirect('/decks');
    }

    public function unfollow(): void
    {
        csrf_check();
        $deck = $this->accessibleDeck(int_param($_POST, 'id'));
        if ((int)$deck['owner_id'] === $this->userId()) {
            flash('error', 'You own this deck, so it always stays in your decks.');
        } else {
            $this->decks->unfollow($this->userId(), (int)$deck['id']);
            flash('success', 'Deck removed from your decks.');
        }
        redirect('/decks');
    }
}