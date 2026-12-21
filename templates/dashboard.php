<?php
$hour     = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$first    = explode(' ', trim((string)$user['name']))[0];
$total    = $due + $newToday;
$week     = array_slice($activity, -7);
?>
<section class="today panel" data-enter>
  <div>
    <h1><?= e($greeting) ?>, <?= e($first) ?></h1>
    <?php if ($total > 0): ?>
      <p class="lead">You have <strong><?= e($total) ?> card<?= $total === 1 ? '' : 's' ?></strong> to review today<?php if ($due > 0 && $newToday > 0): ?> (<?= e($due) ?> due, <?= e($newToday) ?> new)<?php endif; ?>.</p>
      <a class="button big" href="/study">Start studying</a>
    <?php else: ?>
      <p class="lead">Nothing left to review today. Come back tomorrow, or follow more decks.</p>
      <a class="button big secondary" href="/decks">Browse decks</a>
    <?php endif; ?>
    <?php if ($reviewed > 0): ?>
      <p class="done-note">Studied today: <?= e($reviewed) ?> card<?= $reviewed === 1 ? '' : 's' ?>.</p>
    <?php endif; ?>
  </div>

  <div>
    <p class="streak-count">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2s1 3-1.5 6C8.6 10.3 7 12 7 14.5a5 5 0 0 0 10 0c0-2-.9-3.6-2-4.8-.3 1.5-1 2.4-2 2.8C13.6 9.2 13.4 5 12 2z"/></svg>
      <strong><?= e($streak) ?></strong> day streak
    </p>
    <ol class="week" aria-label="Reviews in the last 7 days">
      <?php foreach ($week as $d): ?>
        <li class="<?= $d['count'] > 0 ? 'on' : '' ?> <?= $d['today'] ? 'is-today' : '' ?>">
          <span class="dot"></span>
          <span><?= e(substr($d['full'], 0, 3)) ?></span>
          <span class="sr-only"><?= $d['count'] > 0 ? e($d['count']) . ' reviews' : 'no reviews' ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
    <p class="streak-hint"><?= $streak === 0 ? 'Study today to start a streak.' : 'Study today to keep it going.' ?></p>
  </div>
</section>

<div class="dash-grid">
<div>
<h2>Reviews in the last 14 days</h2>
<?php if ($activityTotal === 0): ?>
  <p>No reviews in the last 14 days yet. Study a few cards and your chart will appear here.</p>
<?php else: ?>
  <figure class="chart">
    <div id="activity-chart" data-points="<?= e(json_encode($activity, JSON_THROW_ON_ERROR)) ?>"></div>
    <figcaption class="meta"><?= e($activityTotal) ?> review(s) in total. The last bar is today.</figcaption>

    <details class="chart-table">
      <summary>View the data as a table</summary>
      <div class="table-wrap">
        <table class="card-table">
          <caption class="sr-only">Reviews per day over the last 14 days</caption>
          <thead><tr><th scope="col">Day</th><th scope="col">Reviews</th></tr></thead>
          <tbody>
            <?php foreach (array_reverse($activity) as $a): ?>
              <tr><td><?= e($a['full']) ?><?= $a['today'] ? ' (today)' : '' ?></td><td><?= e($a['count']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </details>
  </figure>
<?php endif; ?>
</div>

<div>
<h2>My decks</h2>
<?php if (!$decks): ?>
  <p>You don't follow any deck yet. <a href="/decks/new">Create one</a> or <a href="/decks">browse public decks</a>.</p>
<?php else: ?>
  <ul class="deck-rows">
    <?php foreach ($decks as $d): ?>
      <li class="deck-row">
        <span class="deck-cover" data-tone="<?= e((int)$d['id'] % 4) ?>" aria-hidden="true"></span>
        <div>
          <h3><a href="/decks/view?id=<?= e($d['id']) ?>"><?= e($d['title']) ?></a></h3>
          <p class="meta"><?= e($d['course']) ?> · <?= e($d['card_count']) ?> cards · <?= e($d['new_count']) ?> new</p>
        </div>
        <span class="due-pill<?= (int)$d['due_count'] === 0 ? ' zero' : '' ?>"><?= e($d['due_count']) ?> due</span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
</div>
</div>
