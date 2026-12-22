<section>
  <div class="page-head">
    <h1>Class statistics</h1>
    <a class="button" href="/decks/new">New deck</a>
  </div>
  <p class="lead"><?= $isAdmin ? 'Every deck on MemoDeck.' : 'How your students are doing on your decks.' ?> Reviews made by a deck's owner are not counted.</p>

  <?php if (!$rows): ?>
    <p>You have no decks yet. Create a public deck and your students can add it to their decks.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="card-table">
        <caption class="sr-only">Class statistics per deck</caption>
        <thead>
          <tr>
            <th scope="col">Deck</th>
            <th scope="col" class="num">Students</th>
            <th scope="col" class="num">Reviews, last 7 days</th>
            <th scope="col" class="num">Retention</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td>
                <a href="/teacher/class?deck=<?= e($r['id']) ?>"><?= e($r['title']) ?></a>
                <span class="badge"><?= $r['is_public'] ? 'Public' : 'Private' ?></span><br>
                <span class="meta"><?= e($r['course']) ?> · <?= e($r['card_count']) ?> cards</span>
              </td>
              <td class="num"><?= e($r['students']) ?></td>
              <td class="num"><?= e($r['reviews_recent']) ?></td>
              <td class="num">
                <?php if ($r['retention'] === null): ?>
                  <span class="meta">no reviews</span>
                <?php else: ?>
                  <span class="meter" style="--v: <?= (int)$r['retention'] ?>" aria-hidden="true"></span><?= e($r['retention']) ?>%
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="meta">Retention = share of ratings other than "Again".</p>
  <?php endif; ?>
</section>
