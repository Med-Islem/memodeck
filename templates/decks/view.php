<section>
  <h1><?= e($deck['title']) ?></h1>
  <p class="meta">
    <?= e($deck['course']) ?> · by <?= e($deck['owner_name']) ?> ·
    <span class="badge"><?= $deck['is_public'] ? 'Public' : 'Private' ?></span>
    <?php if (Roles::isOfficial($deck)): ?><span class="badge badge-official">Official</span><?php endif; ?>
  </p>
  <?php if ($deck['description'] !== ''): ?>
    <p><?= e($deck['description']) ?></p>
  <?php endif; ?>

  <div class="actions">
    <?php if ($isOwner): ?>
      <a class="button" href="/cards/new?deck_id=<?= e($deck['id']) ?>">Add card</a>
      <a class="button secondary" href="/cards/import?deck_id=<?= e($deck['id']) ?>">Import CSV</a>
      <a class="button secondary" href="/decks/edit?id=<?= e($deck['id']) ?>">Edit deck</a>
      <form method="post" action="/decks/delete" data-confirm="Delete this deck and all its cards?">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($deck['id']) ?>">
        <button type="submit" class="danger">Delete deck</button>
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

  <h2>Cards (<?= count($cards) ?>)</h2>

  <?php if (!$cards): ?>
    <p>This deck has no cards yet.<?= $isOwner ? ' Use "Add card" to create the first one.' : '' ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="card-table">
        <thead>
          <tr>
            <th scope="col">Front</th>
            <th scope="col">Back</th>
            <?php if ($isOwner): ?><th scope="col">Actions</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($cards as $c): ?>
            <tr>
              <td class="pre"><?= e($c['front']) ?></td>
              <td class="pre"><?= e($c['back']) ?></td>
              <?php if ($isOwner): ?>
                <td class="row-actions">
                  <a href="/cards/edit?id=<?= e($c['id']) ?>">Edit</a>
                  <form method="post" action="/cards/delete" data-confirm="Delete this card?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                    <button type="submit" class="link-danger">Delete</button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <p><a href="/decks">← Back to decks</a></p>
</section>