<?php
declare(strict_types=1);

final class StudyController
{
    public function __construct(private StudyService $study) {}

    private function userId(): int
    {
        return (int)Auth::user()['id'];
    }

    public function index(): void
    {
        $s = $this->study->snapshot($this->userId());

        if ($s['card'] === null) {
            render('study/done', [
                'title'      => 'Study',
                'bodyClass' => 'page-study',
                'reviewed'   => $s['reviewed'],
                'waitingNew' => $s['waiting_new'],
                'newPerDay'  => $s['new_per_day'],
                
            ]);
            return;
        }

        render('study/index', [
            'title'    => 'Study',
            'bodyClass' => 'page-study',
            'card'     => $s['card'],
            'dueCount' => $s['due'],
            'newCount' => $s['new'],
            'reviewed' => $s['reviewed'],
            'scripts'  => ['study.js'],
            
        ]);
    }

    /** Plain form submission (kept as a fallback, same rules as the API). */
    public function rate(): void
    {
        csrf_check();

        $status = $this->study->rate(
            $this->userId(),
            int_param($_POST, 'id'),
            (string)($_POST['rating'] ?? '')
        );

        if ($status === StudyService::INVALID) {
            abort(400, 'Invalid rating.');
        }
        if ($status === StudyService::NOT_FOUND) {
            abort(404, 'Card not found, or not in one of your decks.');
        }
        redirect('/study');
    }
}