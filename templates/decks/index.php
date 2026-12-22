<section>
  <div class="page-head">
    <h1>Decks</h1>
    <a class="button" href="/decks/new">New deck</a>
  </div>

  <div class="filters">
    <div>
      <label for="search">Search</label>
      <input type="search" id="search" placeholder="Title, course or description">
    </div>
    <div>
      <label for="course-filter">Course</label>
      <select id="course-filter">
        <option value="">All courses</option>
        <?php foreach ($courses as $c): ?>
          <option value="<?= e($c) ?>"><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <?php if (!$decks): ?>
    <p>No decks yet. Create the first one!</p>
  <?php endif; ?>

  <p id="no-results" hidden>No deck matches your search.</p>

  <ul class="deck-list" id="deck-list">
    <?php foreach ($decks as $d): ?>
      <?php $isOwner = (int)$d['owner_id'] === $userId; ?>
      <li class="deck-card"
          data-course="<?= e($d['course']) ?>"
          data-text="<?= e(mb_strtolower($d['title'] . ' ' . $d['course'] . ' ' . $d['description'])) ?>">
        <span class="deck-cover" data-tone="<?= e((int)$d['id'] % 4) ?>" aria-hidden="true"></span>
        <h2><a href="/decks/view?id=<?= e($d['id']) ?>"><?= e($d['title']) ?></a></h2>
        <p class="meta">
          <?= e($d['course']) ?> · by <?= e($d['owner_name']) ?> ·
          <?= e($d['card_count']) ?> card(s) ·
          <span class="badge"><?= $d['is_public'] ? 'Public' : 'Private' ?></span>
          <?php if (Roles::isOfficial($d)): ?><span class="badge badge-official">Official</span><?php endif; ?>
        </p>
        <?php if ($d['description'] !== ''): ?>
          <p><?= e($d['description']) ?></p>
        <?php endif; ?>

        <?php if ($isOwner): ?>
          <p class="meta">Your deck</p>
        <?php elseif ((int)$d['followed'] === 1): ?>
          <form method="post" action="/decks/unfollow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($d['id']) ?>">
            <button type="submit" class="secondary">Remove from my decks</button>
          </form>
        <?php else: ?>
          <form method="post" action="/decks/follow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($d['id']) ?>">
            <button type="submit">Add to my decks</button>
          </form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
