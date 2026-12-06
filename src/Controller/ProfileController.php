<?php
declare(strict_types=1);

final class ProfileController
{
    public function __construct(private UserRepository $users) {}

    public function show(array $errors = [], ?string $name = null): void
    {
        $user = Auth::user();
        render('profile', [
            'title'  => 'Profile',
            'errors' => $errors,
            'user'   => $user,
            'name'   => $name ?? $user['name'],
        ]);
    }

    public function update(): void
    {
        csrf_check();

        $user    = Auth::user();
        $name    = trim((string)($_POST['name'] ?? ''));
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['new_password_confirm'] ?? '');

        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Name is required (100 characters maximum).';
        }

        $changePassword = $new !== '' || $confirm !== '';
        if ($changePassword) {
            if (!password_verify($current, $user['password_hash'])) {
                $errors[] = 'Your current password is incorrect.';
            }
            if (mb_strlen($new) < 8) {
                $errors[] = 'The new password must be at least 8 characters.';
            }
            if (strlen($new) > 72) {
                $errors[] = 'The new password must be at most 72 bytes.';
            }
            if ($new !== $confirm) {
                $errors[] = 'The two new passwords do not match.';
            }
        }

        if ($errors) {
            http_response_code(422);
            $this->show($errors, $name);
            return;
        }

        $id = (int)$user['id'];
        $this->users->updateName($id, $name);

        if ($changePassword) {
            $this->users->updatePasswordHash($id, password_hash($new, PASSWORD_DEFAULT));
            Auth::login($id);   // new session id after a credential change
        }

        flash('success', 'Profile updated.');
        redirect('/profile');
    }
}