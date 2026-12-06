<?php
declare(strict_types=1);

final class CardController
{
    private const IMPORT_MAX_BYTES   = 204800;   // 200 KB
    private const IMPORT_MAX_CARDS   = 500;
    private const IMPORT_SHOW_SKIPPED = 20;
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

        /* ---------- CSV import (F15) ---------- */

    public function showImport(array $errors = []): void
    {
        $deck   = $this->ownedDeck(int_param($_GET, 'deck_id'));
        $report = $_SESSION['import_report'] ?? null;
        unset($_SESSION['import_report']);          // shown once

        render('cards/import', [
            'title'  => 'Import cards',
            'deck'   => $deck,
            'errors' => $errors,
            'report' => $report,
        ]);
    }

    public function import(): void
    {
        csrf_check();
        $deck = $this->ownedDeck(int_param($_GET, 'deck_id'));   // ownership first

        $file  = $_FILES['csv'] ?? null;
        $error = $this->uploadError($file);
        if ($error !== null) {
            http_response_code(422);
            $this->showImport([$error]);
            return;
        }

        [$rows, $skipped] = $this->parseCsv((string)$file['tmp_name']);

        if (!$rows) {
            $errors = ['No valid cards were found in this file. Check the format below.'];
            foreach (array_slice($skipped, 0, 5) as $s) {
                $errors[] = 'Row ' . $s['row'] . ': ' . $s['reason'];
            }
            http_response_code(422);
            $this->showImport($errors);
            return;
        }

        $this->cards->createMany((int)$deck['id'], $rows);

        $_SESSION['import_report'] = [
            'imported'      => count($rows),
            'skipped_total' => count($skipped),
            'skipped'       => array_slice($skipped, 0, self::IMPORT_SHOW_SKIPPED),
        ];
        redirect('/cards/import?deck_id=' . (int)$deck['id']);
    }

    /** Returns an error message, or null if the upload is acceptable. */
    private function uploadError(mixed $file): ?string
    {
        if (!is_array($file)) {
            return 'Please choose a CSV file to upload.';
        }

        switch ($file['error'] ?? UPLOAD_ERR_NO_FILE) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return 'Please choose a CSV file to upload.';
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'The file is too large (200 KB maximum).';
            default:
                return 'The upload failed. Please try again.';
        }

        if ((int)$file['size'] > self::IMPORT_MAX_BYTES) {
            return 'The file is too large (200 KB maximum).';
        }
        if (strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) !== 'csv') {
            return 'The file must have the .csv extension.';
        }
        if (!is_uploaded_file((string)$file['tmp_name'])) {
            return 'The upload failed. Please try again.';
        }
        return null;
    }

    /**
     * Reads a CSV file. Returns [valid rows, skipped rows].
     * Valid rows:   [[front, back], ...]
     * Skipped rows: [['row' => 3, 'reason' => '...'], ...]
     */
    private function parseCsv(string $path): array
    {
        $raw = file_get_contents($path);
        if ($raw === false) {
            return [[], [['row' => 0, 'reason' => 'The file could not be read.']]];
        }

        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);          // UTF-8 byte order mark (Excel)
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');   // Excel on Windows
        }

        // The separator is whichever of ; or , is more frequent on the first line.
        $firstLine = (string)strtok($raw, "\n");
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $raw);
        rewind($handle);

        $rows    = [];
        $skipped = [];
        $row     = 0;

        while (($cols = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $row++;
            if ($cols === [null]) {
                continue;                                           // blank line
            }

            $front = trim(str_replace("\r\n", "\n", (string)($cols[0] ?? '')));
            $back  = trim(str_replace("\r\n", "\n", (string)($cols[1] ?? '')));

            if ($row === 1 && mb_strtolower($front) === 'front' && mb_strtolower($back) === 'back') {
                continue;                                           // header row
            }
            if ($front === '' || $back === '') {
                $skipped[] = ['row' => $row, 'reason' => 'the front or the back is empty'];
                continue;
            }
            if (mb_strlen($front) > 500 || mb_strlen($back) > 500) {
                $skipped[] = ['row' => $row, 'reason' => 'longer than 500 characters'];
                continue;
            }
            if (count($rows) >= self::IMPORT_MAX_CARDS) {
                $skipped[] = ['row' => $row, 'reason' => 'import limit reached (' . self::IMPORT_MAX_CARDS . ' cards at a time)'];
                break;
            }
            $rows[] = [$front, $back];
        }

        fclose($handle);
        return [$rows, $skipped];
    }
}