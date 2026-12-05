<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private UserRepository $users) {}

    /* ---------- Register ---------- */

    public function showRegister(array $errors = [], array $old = []): void
    {
        render('auth/register', [
            'title'  => 'Register',
            'errors' => $errors,
            'old'    => $old + ['name' => '', 'email' => ''],
        ]);
    }

    public function register(): void
    {
        csrf_check();

        $name     = trim((string)($_POST['name'] ?? ''));
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');

        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Name is required (100 characters maximum).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (mb_strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if (strlen($password) > 72) {
            $errors[] = 'Password must be at most 72 bytes.';
        }
        if ($password !== $confirm) {
            $errors[] = 'The two passwords do not match.';
        }
        if (!$errors && $this->users->findByEmail($email) !== null) {
            $errors[] = 'This email is already registered.';
        }

        if ($errors) {
            http_response_code(422);
            $this->showRegister($errors, ['name' => $name, 'email' => $email]);
            return;
        }

        try {
            $id = $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {   // UNIQUE violation: someone registered in between
                http_response_code(422);
                $this->showRegister(['This email is already registered.'], ['name' => $name, 'email' => $email]);
                return;
            }
            throw $ex;
        }

        Auth::login($id);
        flash('success', 'Welcome to MemoDeck!');
        redirect('/dashboard');
    }

    /* ---------- Login / Logout ---------- */

    public function showLogin(array $errors = [], string $email = ''): void
    {
        render('auth/login', ['title' => 'Log in', 'errors' => $errors, 'email' => $email]);
    }

    public function login(): void
    {
        csrf_check();

        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            http_response_code(401);
            // Same message in both cases: never reveal which emails exist.
            $this->showLogin(['Invalid email or password.'], $email);
            return;
        }

        Auth::login((int)$user['id']);
        redirect('/dashboard');
    }

    public function logout(): void
    {
        csrf_check();
        Auth::logout();
        redirect('/');
    }
}