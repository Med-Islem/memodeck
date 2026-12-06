<section class="study">
  <p class="meta">
    Due: <span id="stat-due"><?= e($dueCount) ?></span> ·
    New: <span id="stat-new"><?= e($newCount) ?></span> ·
    Reviewed today: <span id="stat-reviewed"><?= e($reviewed) ?></span>
  </p>

  <p id="study-error" class="errors" role="alert" hidden></p>
  <p id="study-status" class="sr-only" role="status"></p>

  <article class="study-card" id="study-card">
    <p class="meta">
      <span id="deck-title"><?= e($card['deck_title']) ?></span>
      <span class="badge" id="new-badge" <?= $card['is_new'] ? '' : 'hidden' ?>>New</span>
    </p>

    <h1 class="pre" id="card-front"><?= e($card['front']) ?></h1>

    <button type="button" id="reveal">Show answer <kbd>Space</kbd></button>

    <div id="answer" tabindex="-1" hidden>
      <hr>
      <p class="pre answer-text" id="card-back"><?= e($card['back']) ?></p>

      <form method="post" action="/study/rate" id="rate-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="card-id" value="<?= e($card['id']) ?>">
        <div class="rating">
          <button type="submit" name="rating" value="again" class="r-again">Again <kbd>1</kbd></button>
          <button type="submit" name="rating" value="hard"  class="r-hard">Hard <kbd>2</kbd></button>
          <button type="submit" name="rating" value="good"  class="r-good">Good <kbd>3</kbd></button>
          <button type="submit" name="rating" value="easy"  class="r-easy">Easy <kbd>4</kbd></button>
        </div>
      </form>
    </div>
  </article>

  <article class="study-card" id="done-panel" tabindex="-1" hidden>
    <h1>You're done for today 🎉</h1>
    <p id="done-reviewed"></p>
    <p id="done-waiting" hidden></p>
    <p class="actions">
      <a class="button" href="/decks">Browse decks</a>
      <a class="button secondary" href="/dashboard">Dashboard</a>
    </p>
  </article>
</section>