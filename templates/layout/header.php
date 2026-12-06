<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'MemoDeck') ?> · MemoDeck</title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="site-header">
  <a class="logo" href="/">MemoDeck</a>
  <nav>
    <?php if (Auth::check()): ?>
      <a href="/dashboard">Dashboard</a>
      <a href="/decks">Decks</a>
      <a href="/study">Study</a>
      <a href="/stats">Stats</a>
      <a href="/profile">Profile</a>
      <form method="post" action="/logout" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="link-button">Log out (<?= e(Auth::user()['name']) ?>)</button>
      </form>
    <?php else: ?>
      <a href="/login">Log in</a>
      <a href="/register">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php foreach (take_flashes() as $f): ?>
  <p class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></p>
<?php endforeach; ?>