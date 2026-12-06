<section>
  <h1>Your progress</h1>

  <?php if (!$rows): ?>
    <p>You don't follow any deck yet. <a href="/decks">Browse decks</a>.</p>
  <?php else: ?>
    <ul class="deck-list">
      <?php foreach ($rows as $r): ?>
        <?php
          $total    = (int)$r['total'];
          $pctNew   = $total ? (int)round(100 * (int)$r['new_count'] / $total) : 0;
          $pctLearn = $total ? (int)round(100 * (int)$r['learning_count'] / $total) : 0;
          $pctMast  = $total ? max(0, 100 - $pctNew - $pctLearn) : 0;
        ?>
        <li class="deck-card">
          <h2><a href="/decks/view?id=<?= e($r['id']) ?>"><?= e($r['title']) ?></a></h2>
          <p class="meta"><?= e($r['course']) ?> · <?= e($total) ?> card(s)</p>

          <div class="progress" role="img"
               aria-label="<?= e($r['new_count']) ?> new, <?= e($r['learning_count']) ?> learning, <?= e($r['mastered_count']) ?> mastered">
            <span class="seg seg-new"    style="width: <?= $pctNew ?>%"></span>
            <span class="seg seg-learn"  style="width: <?= $pctLearn ?>%"></span>
            <span class="seg seg-master" style="width: <?= $pctMast ?>%"></span>
          </div>

          <p class="meta">
            New: <strong><?= e($r['new_count']) ?></strong> ·
            Learning: <strong><?= e($r['learning_count']) ?></strong> ·
            Mastered: <strong><?= e($r['mastered_count']) ?></strong>
          </p>
          <p class="meta">
            Retention:
            <?php if ($r['retention'] === null): ?>
              no reviews yet
            <?php else: ?>
              <strong><?= e($r['retention']) ?>%</strong> (<?= e($r['ratings']) ?> ratings)
            <?php endif; ?>
          </p>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="meta">Learning = interval under 21 days. Mastered = interval of 21 days or more.
       Retention = share of ratings other than "Again".</p>
  <?php endif; ?>
</section>