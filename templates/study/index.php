<section class="study">
  <p class="meta" aria-live="polite">
    Due: <?= e($dueCount) ?> · New: <?= e($newCount) ?> · Reviewed today: <?= e($reviewed) ?>
  </p>

  <article class="study-card">
    <p class="meta">
      <?= e($card['deck_title']) ?>
      <?php if ((int)$card['is_new'] === 1): ?><span class="badge">New</span><?php endif; ?>
    </p>

    <h1 class="pre"><?= e($card['front']) ?></h1>

    <button type="button" id="reveal">Show answer <kbd>Space</kbd></button>

    <div id="answer" tabindex="-1" hidden>
      <hr>
      <p class="pre answer-text"><?= e($card['back']) ?></p>

      <form method="post" action="/study/rate" id="rate-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($card['id']) ?>">
        <div class="rating">
          <button type="submit" name="rating" value="again" class="r-again">Again <kbd>1</kbd></button>
          <button type="submit" name="rating" value="hard"  class="r-hard">Hard <kbd>2</kbd></button>
          <button type="submit" name="rating" value="good"  class="r-good">Good <kbd>3</kbd></button>
          <button type="submit" name="rating" value="easy"  class="r-easy">Easy <kbd>4</kbd></button>
        </div>
      </form>
    </div>
  </article>
</section>