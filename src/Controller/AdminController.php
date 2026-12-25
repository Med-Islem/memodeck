<?php
declare(strict_types=1);

final class AdminController
{
    public function __construct(
        private UserRepository $users,
        private DeckRepository $decks,
        private CardRepository $cards
    ) {}

    /** Every admin action starts here: logged in AND admin, checked on the server (F28). */
    private function admin(): array
    {
        Auth::requireRole(Roles::ADMIN);
        return Auth::user();
    }

    /* ---------- Users and roles ---------- */

    public function users(): void
    {
        $me = $this->admin();

        render('admin/users', [
            'title' => 'Admin: users',
            'tab'   => 'users',
            'users' => $this->users->listAll(),
            'meId'  => (int)$me['id'],
        ]);
    }

    public function changeRole(): void
    {
        $me = $this->admin();
        csrf_check();

        $error = $this->users->changeRole(
            (int)$me['id'],
            int_param($_POST, 'user_id'),
            (string)($_POST['role'] ?? '')
        );

        if ($error !== null) {
            flash('error', $error);
        } else {
            flash('success', 'Role updated.');
        }
        redirect('/admin/users');
    }

    /* ---------- Deck moderation ---------- */

    public function decks(): void
    {
        $this->admin();

        // Optional read-only preview, so an admin can look inside a private deck before deleting it.
        $preview = null;
        $previewId = int_param($_GET, 'preview');
        if ($previewId > 0) {
            $deck = $this->decks->findById($previewId);
            if ($deck === null) {
                abort(404, 'Deck not found.');
            }
            $preview = ['deck' => $deck, 'cards' => $this->cards->listByDeck($previewId)];
        }

        render('admin/decks', [
            'title'   => 'Admin: decks',
            'tab'     => 'decks',
            'decks'   => $this->decks->listForAdmin(),
            'preview' => $preview,
        ]);
    }

    public function deleteDeck(): void
    {
        $this->admin();
        csrf_check();

        $deck = $this->decks->findById(int_param($_POST, 'id'));
        if ($deck === null) {
            flash('error', 'Deck not found. It may already have been deleted.');
        } else {
            $this->decks->delete((int)$deck['id']);   // cards and follows go with it (ON DELETE CASCADE)
            flash('success', 'Deck "' . $deck['title'] . '" deleted.');
        }
        redirect('/admin/decks');
    }
}
