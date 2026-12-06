<?php
declare(strict_types=1);

final class ApiController
{
    public function __construct(private StudyService $study) {}

    /** POST /api/review: rate a card, answer with the next card as JSON. */
    public function review(): never
    {
        if (!Auth::check()) {
            json_response(['ok' => false, 'error' => 'Your session expired. Please log in again.'], 401);
        }
        if (!csrf_valid()) {
            json_response(['ok' => false, 'error' => 'Invalid request token. Reload the page.'], 403);
        }

        $userId = (int)Auth::user()['id'];
        $status = $this->study->rate(
            $userId,
            int_param($_POST, 'id'),
            (string)($_POST['rating'] ?? '')
        );

        if ($status === StudyService::INVALID) {
            json_response(['ok' => false, 'error' => 'Invalid rating.'], 400);
        }
        if ($status === StudyService::NOT_FOUND) {
            json_response(['ok' => false, 'error' => 'Card not found, or not in one of your decks.'], 404);
        }

        // SAVED or SKIPPED: either way the client just needs the next card.
        json_response(['ok' => true, 'status' => $status] + $this->study->snapshot($userId));
    }
}