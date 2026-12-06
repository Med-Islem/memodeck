<?php
declare(strict_types=1);

final class CardController
{
    public function __construct(
        private CardRepository $cards,
        private DeckRepository $decks
    ) {}

    private function userId(): int
    {
        return (int)Auth::user()['id'];
    }

    /** Deck that exists AND belongs to the current user, else 404 / 403. */
    private function ownedDeck(int $deckId): array
    {
        $deck = $deckId > 0 ? $this->decks->findById($deckId) : null;
        if ($deck === null) {
            abort(404, 'Deck not found.');
        }
        if ((int)$deck['owner_id'] !== $this->userId()) {
            abort(403, 'Access denied: this deck is not yours.');
        }
        return $deck;
    }

    /** Card that exists AND whose deck belongs to the current user. */
    private function ownedCard(int $cardId): array
    {
        $card = $cardId > 0 ? $this->cards->findWithDeck($cardId) : null;
        if ($card === null) {
            abort(404, 'Card not found.');
        }
        if ((int)$card['owner_id'] !== $this->userId()) {
            abort(403, 'Access denied: this card is not in one of your decks.');
        }
        return $card;
    }

    /** Reads and validates the card form. Returns [data, errors]. */
    private function readForm(): array
    {
        // Browsers send line breaks as \r\n; count them as one character.
        $clean = fn(string $key): string =>
            trim(str_replace("\r\n", "\n", (string)($_POST[$key] ?? '')));

        $data   = ['front' => $clean('front'), 'back' => $clean('back')];
        $errors = [];

        if ($data['front'] === '') {
            $errors[] = 'The front (question) cannot be empty.';
        } elseif (mb_strlen($data['front']) > 500) {
            $errors[] = 'The front must be 500 characters or fewer.';
        }
        if ($data['back'] === '') {
            $errors[] = 'The back (answer) cannot be empty.';
        } elseif (mb_strlen($data['back']) > 500) {
            $errors[] = 'The back must be 500 characters or fewer.';
        }
        return [$data, $errors];
    }

    private function showForm(string $heading, string $action, array $deck, array $card, array $errors = []): void
    {
        render('cards/form', [
            'title'   => $heading,
            'heading' => $heading,
            'action'  => $action,
            'deck'    => $deck,
            'card'    => $card,
            'errors'  => $errors,
        ]);
    }

    /* ---------- Create ---------- */

    public function showNew(): void
    {
        $deck = $this->ownedDeck(int_param($_GET, 'deck_id'));
        $this->showForm('Add a card', '/cards/new?deck_id=' . (int)$deck['id'], $deck,
            ['front' => '', 'back' => '']);
    }

    public function create(): void
    {
        csrf_check();
        $deck = $this->ownedDeck(int_param($_GET, 'deck_id'));
        [$data, $errors] = $this->readForm();

        if ($errors) {
            http_response_code(422);
            $this->showForm('Add a card', '/cards/new?deck_id=' . (int)$deck['id'], $deck, $data, $errors);
            return;
        }

        $this->cards->create((int)$deck['id'], $data['front'], $data['back']);
        flash('success', 'Card added. You can add another one.');
        redirect('/cards/new?deck_id=' . (int)$deck['id']);
    }

    /* ---------- Edit ---------- */

    public function showEdit(): void
    {
        $card = $this->ownedCard(int_param($_GET, 'id'));
        $deck = ['id' => $card['deck_id'], 'title' => $card['deck_title']];
        $this->showForm('Edit card', '/cards/edit?id=' . (int)$card['id'], $deck, $card);
    }

    public function edit(): void
    {
        csrf_check();
        $card = $this->ownedCard(int_param($_GET, 'id'));
        $deck = ['id' => $card['deck_id'], 'title' => $card['deck_title']];
        [$data, $errors] = $this->readForm();

        if ($errors) {
            http_response_code(422);
            $this->showForm('Edit card', '/cards/edit?id=' . (int)$card['id'], $deck, $data, $errors);
            return;
        }

        $this->cards->update((int)$card['id'], $data['front'], $data['back']);
        flash('success', 'Card updated.');
        redirect('/decks/view?id=' . (int)$card['deck_id']);
    }

    /* ---------- Delete ---------- */

    public function delete(): void
    {
        csrf_check();
        $card = $this->ownedCard(int_param($_POST, 'id'));
        $this->cards->delete((int)$card['id']);
        flash('success', 'Card deleted.');
        redirect('/decks/view?id=' . (int)$card['deck_id']);
    }
}