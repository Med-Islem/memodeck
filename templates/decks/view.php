<section>
  <h1><?= e($deck['title']) ?></h1>
  <p class="meta">
    <?= e($deck['course']) ?> · by <?= e($deck['owner_name']) ?> ·
    <span class="badge"><?= $deck['is_public'] ? 'Public' : 'Private' ?></span>
  </p>
  <?php if ($deck['description'] !== ''): ?>
    <p><?= e($deck['description']) ?></p>
  <?php endif; ?>

  <div class="actions">
    <?php if ($isOwner): ?>
      <a class="button" href="/decks/edit?id=<?= e($deck['id']) ?>">Edit</a>
      <form method="post" action="/decks/delete" data-confirm="Delete this deck and all its cards?">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($deck['id']) ?>">
        <button type="submit" class="danger">Delete</button>
      </form>
    <?php elseif ($following): ?>
      <form method="post" action="/decks/unfollow">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($deck['id']) ?>">
        <button type="submit" class="secondary">Remove from my decks</button>
      </form>
    <?php else: ?>
      <form method="post" action="/decks/follow">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($deck['id']) ?>">
        <button type="submit">Add to my decks</button>
      </form>
    <?php endif; ?>
  </div>

  <p><a href="/decks">← Back to decks</a></p>
</section>