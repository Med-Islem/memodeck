<section>
  <h1>Hello, <?= e($user['name']) ?></h1>

  <div class="stats">
    <div class="stat">
      <span class="stat-value"><?= e($due + $newToday) ?></span>
      <span class="stat-label">Cards to study today</span>
      <span class="stat-detail"><?= e($due) ?> due · <?= e($newToday) ?> new</span>
    </div>
    <div class="stat">
      <span class="stat-value"><?= e($reviewed) ?></span>
      <span class="stat-label">Studied today</span>
    </div>
    <div class="stat">
      <span class="stat-value"><?= e($streak) ?> 🔥</span>
      <span class="stat-label">Day streak</span>
      <span class="stat-detail">
        <?= $streak === 0 ? 'Study today to start one!' : 'Keep it going!' ?>
      </span>
    </div>
  </div>

  <p>
    <?php if ($due + $newToday > 0): ?>
      <a class="button" href="/study">Start studying</a>
    <?php else: ?>
      Nothing left to study today. Come back tomorrow, or <a href="/decks">follow more decks</a>.
    <?php endif; ?>
  </p>

  <h2>Reviews in the last 14 days</h2>

  <?php if ($activityTotal === 0): ?>
    <p>No reviews in the last 14 days yet. Study a few cards and your chart will appear here.</p>
  <?php else: ?>
    <figure class="chart">
      <div id="activity-chart" data-points="<?= e(json_encode($activity, JSON_THROW_ON_ERROR)) ?>"></div>
      <figcaption class="meta">
        <?= e($activityTotal) ?> review(s) in total. The last bar is today.
      </figcaption>

      <details class="chart-table">
        <summary>View the data as a table</summary>
        <div class="table-wrap">
          <table class="card-table">
            <caption class="sr-only">Reviews per day over the last 14 days</caption>
            <thead>
              <tr><th scope="col">Day</th><th scope="col">Reviews</th></tr>
            </thead>
            <tbody>
              <?php foreach (array_reverse($activity) as $a): ?>
                <tr>
                  <td><?= e($a['full']) ?><?= $a['today'] ? ' (today)' : '' ?></td>
                  <td><?= e($a['count']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </details>
    </figure>
  <?php endif; ?>
  
  <h2>My decks</h2>
  <?php if (!$decks): ?>
    <p>You don't follow any deck yet. <a href="/decks/new">Create one</a> or
       <a href="/decks">browse public decks</a>.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="card-table">
        <thead>
          <tr>
            <th scope="col">Deck</th>
            <th scope="col">Course</th>
            <th scope="col">Cards</th>
            <th scope="col">Due</th>
            <th scope="col">New</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($decks as $d): ?>
            <tr>
              <td><a href="/decks/view?id=<?= e($d['id']) ?>"><?= e($d['title']) ?></a></td>
              <td><?= e($d['course']) ?></td>
              <td><?= e($d['card_count']) ?></td>
              <td><?= e($d['due_count']) ?></td>
              <td><?= e($d['new_count']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>