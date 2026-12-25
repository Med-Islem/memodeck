<?php
declare(strict_types=1);

final class PasswordResetController
{
    private const MAX_REQUESTS_PER_HOUR = 3;

    public function __construct(
        private UserRepository $users,
        private PasswordResetRepository $resets,
        private Mailer $mailer,
        private string $appUrl
    ) {}

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /* ---------- Step 1: ask for a link ---------- */

    public function showRequest(): void
    {
        render('auth/forgot', ['title' => 'Forgot password', 'sent' => false, 'email' => '', 'errors' => []]);
    }

    public function request(): void
    {
        csrf_check();

        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!Mailer::isEmail($email)) {
            http_response_code(422);
            render('auth/forgot', [
                'title' => 'Forgot password', 'sent' => false, 'email' => $email,
                'errors' => ['Please enter a valid email address.'],
            ]);
            return;
        }

        $this->sendLinkIfAccountExists($email);

        // The answer is identical whether or not the account exists, so this page
        // cannot be used to find out who is registered.
        render('auth/forgot', ['title' => 'Check your inbox', 'sent' => true, 'email' => $email, 'errors' => []]);
    }

    private function sendLinkIfAccountExists(string $email): void
    {
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            return;
        }

        $userId = (int)$user['id'];
        $now    = $this->now();

        // At most 3 links per hour per account: stops someone flooding a victim's inbox.
        $since = (new DateTimeImmutable($now))->modify('-1 hour')->format('Y-m-d H:i:s');
        if ($this->resets->countSince($userId, $since) >= self::MAX_REQUESTS_PER_HOUR) {
            return;
        }

        [$token, $hash] = Tokens::generate();
        $expires = (new DateTimeImmutable($now))->modify('+' . Tokens::RESET_MINUTES . ' minutes')->format('Y-m-d H:i:s');
        $this->resets->create($userId, $hash, $now, $expires);

        // The address comes from config.php, never from the request: a forged Host header
        // must not be able to put an attacker's domain inside the email.
        $link = rtrim($this->appUrl, '/') . '/reset-password?token=' . $token;

        $body = "Hello {$user['name']},\n\n"
              . "Someone asked to reset the password of your MemoDeck account.\n"
              . "To choose a new password, open this link within " . Tokens::RESET_MINUTES . " minutes:\n\n"
              . $link . "\n\n"
              . "If you did not ask for this, you can ignore this email. Your password stays the same.\n";

        $this->mailer->send($user['email'], 'Reset your MemoDeck password', $body);
    }

    /* ---------- Step 2: choose a new password ---------- */

    /** The token's owner if the link is well formed, unused and not expired. */
    private function validOwner(string $token): ?array
    {
        if (!Tokens::looksValid($token)) {
            return null;
        }
        return $this->resets->findValid(Tokens::hash($token), $this->now());
    }

    private function showInvalid(): void
    {
        http_response_code(400);
        render('auth/reset', ['title' => 'Link expired', 'valid' => false, 'token' => '', 'errors' => []]);
    }

    public function showReset(): void
    {
        $token = (string)($_GET['token'] ?? '');
        if ($this->validOwner($token) === null) {
            $this->showInvalid();
            return;
        }
        render('auth/reset', ['title' => 'New password', 'valid' => true, 'token' => $token, 'errors' => []]);
    }

    public function reset(): void
    {
        csrf_check();

        $token = (string)($_POST['token'] ?? '');
        $owner = $this->validOwner($token);        // checked again: the form could be old or forged
        if ($owner === null) {
            $this->showInvalid();
            return;
        }

        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');

        $errors = [];
        if (mb_strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if (strlen($password) > 72) {
            $errors[] = 'Password must be at most 72 bytes.';
        }
        if ($password !== $confirm) {
            $errors[] = 'The two passwords do not match.';
        }
        if ($errors) {
            http_response_code(422);
            render('auth/reset', ['title' => 'New password', 'valid' => true, 'token' => $token, 'errors' => $errors]);
            return;
        }

        $this->resets->complete((int)$owner['user_id'], password_hash($password, PASSWORD_DEFAULT), $this->now());

        // A heads-up to the owner, in case it was not them.
        $this->mailer->send(
            $owner['email'],
            'Your MemoDeck password was changed',
            "Hello {$owner['name']},\n\nThe password of your MemoDeck account has just been changed.\n"
            . "If this was not you, contact your administrator right away.\n"
        );

        flash('success', 'Your password has been changed. You can now log in.');
        redirect('/login');
    }
}
