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
    <a href="/decks">Decks</a>
    <a href="/dashboard">Dashboard</a>
  </nav>
</header>
<main>
<?php foreach (take_flashes() as $f): ?>
  <p class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></p>
<?php endforeach; ?>