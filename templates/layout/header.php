<?php
$uri      = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$user     = Auth::check() ? Auth::user() : null;
$initial  = $user ? mb_strtoupper(mb_substr(trim((string)$user['name']), 0, 1)) : '';
$sections = [
    'Dashboard' => ['/dashboard', ['/dashboard']],
    'Study'     => ['/study',     ['/study']],
    'Decks'     => ['/decks',     ['/decks', '/cards']],
    'Stats'     => ['/stats',     ['/stats']],
];
// Extra section for teachers and admins (F28). The page itself is also protected on the server.
if ($user && in_array($user['role'], [Roles::TEACHER, Roles::ADMIN], true)) {
    $sections['Class'] = ['/teacher/class', ['/teacher']];
}
if ($user && $user['role'] === Roles::ADMIN) {
    $sections['Admin'] = ['/admin/users', ['/admin']];
}
$isActive = function (array $prefixes) use ($uri): bool {
    foreach ($prefixes as $p) {
        if ($uri === $p || str_starts_with($uri, $p . '/')) { return true; }
    }
    return false;
};
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'MemoDeck') ?> · MemoDeck</title>
  <meta name="description" content="MemoDeck: spaced-repetition flashcards for your class. A personal review schedule for every student.">
  <meta name="theme-color" content="#f4f2ec">
  <link rel="icon" href="/img/logo-mark.svg" type="image/svg+xml">
  <link rel="preload" href="/fonts/bricolage-grotesque-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="/fonts/figtree-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/css/style.css">
  <script>
    /* Runs before first paint: no flash of the wrong theme. */
    (function () {
      var d = document.documentElement, t = null;
      d.classList.add('js');
      try { t = localStorage.getItem('md-theme'); } catch (e) {}
      if (t !== 'light' && t !== 'dark') {
        t = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      }
      d.dataset.theme = t;
      var m = document.querySelector('meta[name="theme-color"]');
      if (m) { m.setAttribute('content', t === 'dark' ? '#0c1124' : '#f4f2ec'); }
    })();
  </script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>

<div class="ambient" aria-hidden="true">
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>
  <div class="orb orb-3"></div>
  <span class="tile"      style="--s:150px;--x:-3%;--y:58%;--d:-6s"></span>
  <span class="tile q1"   style="--s:230px;--x:82%;--y:10%;--d:-18s"></span>
  <span class="tile q2"   style="--s:120px;--x:70%;--y:78%;--d:-30s"></span>
  <span class="tile q1"   style="--s:90px;--x:3%;--y:14%;--d:-12s"></span>
  <div class="rain"></div>
</div>

<header class="site-header">
  <div class="bar">
    <a class="brand" href="<?= $user ? '/dashboard' : '/' ?>" aria-label="MemoDeck, home">
      <img class="brand-mark" src="/img/logo-mark.svg" alt="" width="34" height="34">
      <span class="brand-name">MemoDeck</span>
    </a>

    <?php if ($user): ?>
    <nav class="main-nav" aria-label="Main">
      <?php foreach ($sections as $label => [$href, $prefixes]): ?>
        <a href="<?= e($href) ?>"<?= $isActive($prefixes) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <div class="tools">
      <button type="button" class="icon-btn" id="ambience-toggle" aria-expanded="false" aria-controls="ambience-panel" aria-label="Study ambience" title="Study ambience">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><path d="M4 14h3v5H5.5A1.5 1.5 0 0 1 4 17.5V14zM20 14h-3v5h1.5a1.5 1.5 0 0 0 1.5-1.5V14z"/></svg>
      </button>

      <button type="button" class="icon-btn theme-toggle" id="theme-toggle" aria-label="Switch to night mode" title="Switch to night mode">
        <svg class="moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
        <svg class="sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>

      <?php if ($user): ?>
        <a class="avatar" href="/profile" aria-label="Your profile, <?= e($user['name']) ?>" title="Your profile"><?= e($initial) ?></a>
        <form method="post" action="/logout" class="inline-form">
          <?= csrf_field() ?>
          <button type="submit" class="link-button" aria-label="Log out">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3M16 8l4 4-4 4M20 12H9"/></svg>
            <span class="logout-text">Log out</span>
          </button>
        </form>
      <?php else: ?>
        <a class="nav-login" href="/login">Log in</a>
        <a class="button nav-cta" href="/register">Create account</a>
      <?php endif; ?>

      <div class="ambience-panel" id="ambience-panel" role="group" aria-labelledby="ambience-title" hidden>
        <h2 id="ambience-title">Study ambience</h2>
        <p>Calm sound generated in your browser. Nothing is downloaded.</p>
        <fieldset>
          <legend>Sound</legend>
          <label class="sound-opt"><input type="radio" name="sound" value="off" checked> Off</label>
          <label class="sound-opt"><input type="radio" name="sound" value="rain"> Rain</label>
          <label class="sound-opt"><input type="radio" name="sound" value="brown"> Deep focus</label>
          <label class="sound-opt"><input type="radio" name="sound" value="waves"> Waves</label>
        </fieldset>
        <label class="volume" for="ambience-volume">Volume
          <input type="range" id="ambience-volume" min="0" max="100" value="35">
        </label>
        <p class="sound-status" id="ambience-status" role="status"></p>
      </div>
    </div>
  </div>
</header>

<main id="main" tabindex="-1">
<?php foreach (take_flashes() as $f): ?>
  <p class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></p>
<?php endforeach; ?>
