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