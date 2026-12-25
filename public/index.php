<?php
declare(strict_types=1);
date_default_timezone_set('Africa/Tunis');   

// PHP built-in server: let it serve real files (css, js) directly.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}
header('X-Content-Type-Options: nosniff');   // browsers must not guess file types
header('X-Frame-Options: DENY');             // the site cannot be embedded in another page
header('Referrer-Policy: same-origin');      // no URL leaks to other sites
// Load classes automatically from src/, src/Repository/, src/Controller/.
spl_autoload_register(function (string $class): void {
    foreach (['src/', 'src/Repository/', 'src/Controller/'] as $dir) {
        $file = __DIR__ . '/../' . $dir . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

require __DIR__ . '/../src/helpers.php';
$config = require __DIR__ . '/../config.php';

$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$path   = rtrim($path, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

$authController = fn() => new AuthController(new UserRepository(Database::pdo()));
$deckController = fn() => new DeckController(new DeckRepository(Database::pdo()), new CardRepository(Database::pdo()));
$cardController = fn() => new CardController(new CardRepository(Database::pdo()), new DeckRepository(Database::pdo()));
$studyService    = fn() => new StudyService(
    new ReviewRepository(Database::pdo()),
    new CardRepository(Database::pdo()),
    (int)($config['new_cards_per_day'] ?? 10)
);
$studyController = fn() => new StudyController($studyService());
$apiController   = fn() => new ApiController($studyService());
$dashboardController = fn() => new DashboardController(
    new ReviewRepository(Database::pdo()),
    (int)($config['new_cards_per_day'] ?? 10)
);
$statsController   = fn() => new StatsController(new ReviewRepository(Database::pdo()));
$profileController = fn() => new ProfileController(new UserRepository(Database::pdo()));
$teacherController = fn() => new TeacherController(
    new ClassStatsRepository(Database::pdo()),
    new DeckRepository(Database::pdo())
);
$adminController = fn() => new AdminController(
    new UserRepository(Database::pdo()),
    new DeckRepository(Database::pdo()),
    new CardRepository(Database::pdo())
);
$resetController = fn() => new PasswordResetController(
    new UserRepository(Database::pdo()),
    new PasswordResetRepository(Database::pdo()),
    new Mailer($config),
    (string)($config['app_url'] ?? 'http://localhost:8000')
);
try {
    switch ($path) {
        case '/':
            render('home', ['title' => 'Home', 'scripts' => ['home.js']]);
            break;

        case '/register':
            if (Auth::check()) { redirect('/dashboard'); }
            $method === 'POST' ? $authController()->register() : $authController()->showRegister();
            break;

        case '/login':
            if (Auth::check()) { redirect('/dashboard'); }
            $method === 'POST' ? $authController()->login() : $authController()->showLogin();
            break;

        case '/logout':
            if ($method !== 'POST') { redirect('/'); }
            $authController()->logout();
            break;

        case '/dashboard':
            Auth::requireLogin();
            $dashboardController()->index();
            break;
        
        case '/decks':
            Auth::requireLogin();
            $deckController()->index();
            break;

        case '/decks/view':
            Auth::requireLogin();
            $deckController()->view();
            break;

        case '/decks/new':
            Auth::requireLogin();
            $method === 'POST' ? $deckController()->create() : $deckController()->showNew();
            break;

        case '/decks/edit':
            Auth::requireLogin();
            $method === 'POST' ? $deckController()->edit() : $deckController()->showEdit();
            break;

        case '/decks/delete':
            Auth::requireLogin();
            if ($method !== 'POST') { redirect('/decks'); }
            $deckController()->delete();
            break;

        case '/decks/follow':
            Auth::requireLogin();
            if ($method !== 'POST') { redirect('/decks'); }
            $deckController()->follow();
            break;

        case '/decks/unfollow':
            Auth::requireLogin();
            if ($method !== 'POST') { redirect('/decks'); }
            $deckController()->unfollow();
            break;
        
                case '/cards/new':
            Auth::requireLogin();
            $method === 'POST' ? $cardController()->create() : $cardController()->showNew();
            break;

        case '/cards/edit':
            Auth::requireLogin();
            $method === 'POST' ? $cardController()->edit() : $cardController()->showEdit();
            break;

        case '/cards/delete':
            Auth::requireLogin();
            if ($method !== 'POST') { redirect('/decks'); }
            $cardController()->delete();
            break;
        
        case '/study':
            Auth::requireLogin();
            $studyController()->index();
            break;

        case '/study/rate':
            Auth::requireLogin();
            if ($method !== 'POST') { redirect('/study'); }
            $studyController()->rate();
            break;
        
        case '/stats':
            Auth::requireLogin();
            $statsController()->index();
            break;

        case '/profile':
            Auth::requireLogin();
            $method === 'POST' ? $profileController()->update() : $profileController()->show();
            break;
         
        case '/api/review':
            if ($method !== 'POST') {
                header('Allow: POST');
                json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
            }
            $apiController()->review();
            break;
        
        case '/cards/import':
            Auth::requireLogin();
            $method === 'POST' ? $cardController()->import() : $cardController()->showImport();
            break;
            
        case '/teacher/class':
            isset($_GET['deck']) ? $teacherController()->deck() : $teacherController()->index();
            break;        
        case '/admin/users':
            $adminController()->users();
            break;

        case '/admin/users/role':
            if ($method !== 'POST') { redirect('/admin/users'); }
            $adminController()->changeRole();
            break;

        case '/admin/decks':
            $adminController()->decks();
            break;

        case '/admin/decks/delete':
            if ($method !== 'POST') { redirect('/admin/decks'); }
            $adminController()->deleteDeck();
            break;
            
        case '/forgot-password':
            $method === 'POST' ? $resetController()->request() : $resetController()->showRequest();
            break;

        case '/reset-password':
            $method === 'POST' ? $resetController()->reset() : $resetController()->showReset();
            break;
            
        default:
            http_response_code(404);
            render('error', ['title' => 'Not found', 'code' => 404, 'message' => 'Page not found.']);
    }
} catch (Throwable $ex) {
    error_log($ex->getMessage());

    if (str_starts_with($path, '/api/')) {
        json_response(['ok' => false, 'error' => 'Server error. Please try again.'], 500);
    }

    http_response_code(500);
    render('error', [
        'title'   => 'Error',
        'code'    => 500,
        'message' => 'Something went wrong. Please try again.',
    ]);
}