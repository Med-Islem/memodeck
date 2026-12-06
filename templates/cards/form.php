<section class="narrow">
  <h1><?= e($heading) ?></h1>
  <p class="meta">Deck: <?= e($deck['title']) ?></p>

  <?php if (!empty($errors)): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>

    <label for="front">Front (question)</label>
    <textarea id="front" name="front" rows="4" maxlength="500" required><?= e($card['front']) ?></textarea>

    <label for="back">Back (answer)</label>
    <textarea id="back" name="back" rows="4" maxlength="500" required><?= e($card['back']) ?></textarea>

    <button type="submit">Save</button>
    <a href="/decks/view?id=<?= e($deck['id']) ?>">Done</a>
  </form>
</section>