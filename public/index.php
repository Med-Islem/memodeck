<?php
declare(strict_types=1);

// PHP built-in server: let it serve real files (css, js) directly.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

session_start();

require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Database.php';

$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$path   = rtrim($path, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($path) {
        case '/':
            render('home', ['title' => 'Home']);
            break;

        default:
            http_response_code(404);
            render('error', ['title' => 'Not found', 'code' => 404, 'message' => 'Page not found.']);
    }
} catch (Throwable $ex) {
    // Generic message for the user, details only in the server log.
    error_log($ex->getMessage());
    http_response_code(500);
    render('error', [
        'title'   => 'Error',
        'code'    => 500,
        'message' => 'Something went wrong. Please try again.',
    ]);
}