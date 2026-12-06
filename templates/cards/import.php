<section class="narrow">
  <h1>Import cards</h1>
  <p class="meta">Deck: <?= e($deck['title']) ?></p>

  <?php if ($report): ?>
    <div class="flash flash-success" role="status">
      <strong><?= e($report['imported']) ?></strong> card(s) imported.
      <?php if ($report['skipped_total'] > 0): ?>
        <?= e($report['skipped_total']) ?> row(s) skipped.
      <?php endif; ?>
    </div>

    <?php if ($report['skipped']): ?>
      <ul class="errors">
        <?php foreach ($report['skipped'] as $s): ?>
          <li>Row <?= e($s['row']) ?>: <?= e($s['reason']) ?></li>
        <?php endforeach; ?>
        <?php if ($report['skipped_total'] > count($report['skipped'])): ?>
          <li>...and <?= e($report['skipped_total'] - count($report['skipped'])) ?> more.</li>
        <?php endif; ?>
      </ul>
    <?php endif; ?>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post" action="/cards/import?deck_id=<?= e($deck['id']) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <label for="csv">CSV file</label>
    <input type="file" id="csv" name="csv" accept=".csv,text/csv" required>

    <button type="submit">Import</button>
    <a href="/decks/view?id=<?= e($deck['id']) ?>">Back to the deck</a>
  </form>

  <h2>Format</h2>
  <ul>
    <li>One card per row: the <strong>front</strong> in the first column, the <strong>back</strong> in the second.</li>
    <li>The separator can be a comma or a semicolon. A first row <code>front,back</code> is ignored.</li>
    <li>Put text that contains the separator between double quotes.</li>
    <li>Each side: 500 characters maximum. File: 200 KB and 500 cards maximum.</li>
  </ul>
<pre class="pre">front,back
What is the capital of Tunisia?,Tunis
"Name two layout modes, please","Flexbox, and Grid"</pre>
</section>