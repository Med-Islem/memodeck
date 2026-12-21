<section class="study">
  <article class="study-card done enter">
    <svg viewBox="0 0 76 76" aria-hidden="true"><circle cx="38" cy="38" r="34" fill="none" stroke="var(--good)" stroke-width="4"/><path d="M24 39l10 10 19-21" fill="none" stroke="var(--good)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <h1>You're done for today</h1>
    <?php if ($reviewed > 0): ?>
      <p>You reviewed <strong><?= e($reviewed) ?></strong> card(s) today.</p>
    <?php else: ?>
      <p>No card is due right now.</p>
    <?php endif; ?>

    <?php if ($waitingNew > 0): ?>
      <p>You reached today's limit of <?= e($newPerDay) ?> new cards. <?= e($waitingNew) ?> new card(s) are waiting for tomorrow.</p>
    <?php endif; ?>

    <p class="actions center">
      <a class="button" href="/decks">Browse decks</a>
      <a class="button secondary" href="/dashboard">Dashboard</a>
    </p>
  </article>
</section>
