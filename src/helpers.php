<?php
declare(strict_types=1);

/** Security rule 1: escape every displayed value. */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** True if the CSRF token sent with the request matches the session's token. */
function csrf_valid(): bool
{
    $sent  = $_POST['csrf'] ?? '';
    $known = $_SESSION['csrf'] ?? '';
    // An empty token never counts: without this, "no token in the session" and "no token sent" would match.
    return is_string($sent) && is_string($known) && $known !== '' && hash_equals($known, $sent);
}

/** For HTML forms: stop with a 403 page if the token is wrong. */
function csrf_check(): void
{
    if (!csrf_valid()) {
        http_response_code(403);
        exit('Invalid request (CSRF).');
    }
}
/* ---------- Flash messages ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Templates ---------- */

function render(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../templates/layout/header.php';
    require __DIR__ . '/../templates/' . $template . '.php';
    require __DIR__ . '/../templates/layout/footer.php';
}

/** Show an error page and stop (unknown id, access denied...). */
function abort(int $code, string $message): never
{
    http_response_code($code);
    render('error', ['title' => 'Error', 'code' => $code, 'message' => $message]);
    exit;
}

/** Read a positive integer from $_GET / $_POST. Returns 0 if missing or invalid. */
function int_param(array $source, string $key): int
{
    $v = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT);
    return ($v === false || $v < 1) ? 0 : $v;
}

/** Send a JSON response and stop. Used by the /api/* endpoints. */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
    exit;
}