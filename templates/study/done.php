<section class="study">
  <article class="study-card">
    <h1>You're done for today 🎉</h1>
    <p>No card is due right now.
       <?php if ($reviewed > 0): ?>You reviewed <strong><?= e($reviewed) ?></strong> card(s) today.<?php endif; ?></p>

    <?php if ($waitingNew > 0): ?>
      <p>You reached today's limit of <?= e($newPerDay) ?> new cards.
         <?= e($waitingNew) ?> new card(s) are waiting for tomorrow.</p>
    <?php endif; ?>

    <p class="actions">
      <a class="button" href="/decks">Browse decks</a>
      <a class="button secondary" href="/dashboard">Dashboard</a>
    </p>
  </article>
</section>