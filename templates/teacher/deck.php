<section>
  <p class="meta"><a href="/teacher/class">← All decks</a></p>

  <div class="page-head">
    <h1><?= e($deck['title']) ?></h1>
    <a class="button secondary" href="/decks/view?id=<?= e($deck['id']) ?>">Open the deck</a>
  </div>
  <p class="meta">
    <?= e($deck['course']) ?> ·
    <span class="badge"><?= $deck['is_public'] ? 'Public' : 'Private' ?></span>
    <?php if (Roles::isOfficial($deck)): ?><span class="badge badge-official">Official</span><?php endif; ?>
  </p>

  <div class="kpis">
    <div class="kpi">
      <span class="kpi-value"><?= e($overview['students']) ?></span>
      <span class="kpi-label">Students following</span>
    </div>
    <div class="kpi">
      <span class="kpi-value"><?= e($overview['reviews_recent']) ?></span>
      <span class="kpi-label">Reviews in the last 7 days</span>
    </div>
    <div class="kpi">
      <span class="kpi-value"><?= $overview['retention'] === null ? '–' : e($overview['retention']) . '%' ?></span>
      <span class="kpi-label">Retention (ratings other than Again)</span>
    </div>
  </div>

  <h2>Students</h2>
  <?php if (!$students): ?>
    <p>No student follows this deck yet. Students add it with "Add to my decks".</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="card-table">
        <caption class="sr-only">Progress of each student on this deck</caption>
        <thead>
          <tr>
            <th scope="col">Student</th>
            <th scope="col" class="num">Cards seen</th>
            <th scope="col" class="num">Mastered</th>
            <th scope="col" class="num">Retention</th>
            <th scope="col" class="num">Last review</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $s): ?>
            <tr>
              <td><?= e($s['name']) ?></td>
              <td class="num"><?= e($s['cards_seen']) ?> of <?= e($overview['card_count']) ?></td>
              <td class="num"><?= e($s['mastered']) ?></td>
              <td class="num">
                <?php if ($s['retention'] === null): ?>
                  <span class="meta">–</span>
                <?php else: ?>
                  <span class="meter" style="--v: <?= (int)$s['retention'] ?>" aria-hidden="true"></span><?= e($s['retention']) ?>%
                <?php endif; ?>
              </td>
              <td class="num"><?= e($s['last_label']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="meta">Mastered = cards whose next review is 21 days or more away.</p>
  <?php endif; ?>

  <h2>Cards the class misses most</h2>
  <?php if (!$hardest): ?>
    <p>Not enough data yet. A card appears here once it has at least 3 ratings.</p>
  <?php else: ?>
    <ol class="hard-list">
      <?php foreach ($hardest as $c): ?>
        <li>
          <span class="pre"><?= e(mb_strimwidth((string)$c['front'], 0, 110, '…')) ?></span>
          <p class="meta"><?= e($c['retention']) ?>% remembered · <?= e($c['ratings']) ?> ratings · <?= e($c['again_count']) ?> Again</p>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</section>
