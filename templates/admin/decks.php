<section>
  <h1>Admin</h1>
  <?php require __DIR__ . '/_tabs.php'; ?>

  <?php if ($preview): ?>
    <div class="panel" id="preview" tabindex="-1">
      <h2>Preview: <?= e($preview['deck']['title']) ?></h2>
      <p class="meta">
        <?= e($preview['deck']['course']) ?> · by <?= e($preview['deck']['owner_name']) ?> ·
        <span class="badge"><?= $preview['deck']['is_public'] ? 'Public' : 'Private' ?></span>
        · <?= count($preview['cards']) ?> card(s). Read-only.
      </p>

      <?php if (!$preview['cards']): ?>
        <p>This deck has no cards.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="card-table">
            <caption class="sr-only">Cards of the previewed deck</caption>
            <thead><tr><th scope="col">Front</th><th scope="col">Back</th></tr></thead>
            <tbody>
              <?php foreach ($preview['cards'] as $c): ?>
                <tr><td class="pre"><?= e($c['front']) ?></td><td class="pre"><?= e($c['back']) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <div class="actions">
        <form method="post" action="/admin/decks/delete"
              data-confirm="Delete this deck and all its cards? This cannot be undone.">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= e($preview['deck']['id']) ?>">
          <button type="submit" class="danger">Delete this deck</button>
        </form>
        <a href="/admin/decks">Close preview</a>
      </div>
    </div>
  <?php endif; ?>

  <p class="lead">Every deck on the site. Preview a deck to read its cards, then delete it if it is inappropriate.</p>

  <?php if (!$decks): ?>
    <p>There are no decks yet.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="card-table">
        <caption class="sr-only">All decks</caption>
        <thead>
          <tr>
            <th scope="col">Deck</th>
            <th scope="col">Owner</th>
            <th scope="col" class="num">Cards</th>
            <th scope="col" class="num">Followers</th>
            <th scope="col" class="num">Created</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($decks as $d): ?>
            <tr>
              <td>
                <?= e($d['title']) ?><br>
                <span class="badge"><?= $d['is_public'] ? 'Public' : 'Private' ?></span>
                <?php if (Roles::isOfficial($d)): ?><span class="badge badge-official">Official</span><?php endif; ?>
                <span class="meta"><?= e($d['course']) ?></span>
              </td>
              <td><?= e($d['owner_name']) ?><br><span class="meta"><?= e(ucfirst($d['owner_role'])) ?></span></td>
              <td class="num"><?= e($d['card_count']) ?></td>
              <td class="num"><?= e($d['followers']) ?></td>
              <td class="num"><?= e(substr((string)$d['created_at'], 0, 10)) ?></td>
              <td class="row-actions">
                <a href="/admin/decks?preview=<?= e($d['id']) ?>#preview">Preview</a>
                <form method="post" action="/admin/decks/delete"
                      data-confirm="Delete the deck <?= e($d['title']) ?> and all its cards? This cannot be undone.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= e($d['id']) ?>">
                  <button type="submit" class="link-danger">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
