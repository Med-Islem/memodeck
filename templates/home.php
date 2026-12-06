<section>
  <h1>Revise the right card at the right time</h1>
  <p>MemoDeck gives every student a personal review schedule, computed with the SM-2
     spaced-repetition algorithm: easy cards come back rarely, hard cards come back often.</p>

  <p class="actions">
    <?php if (Auth::check()): ?>
      <a class="button" href="/dashboard">Go to my dashboard</a>
      <a class="button secondary" href="/study">Study now</a>
    <?php else: ?>
      <a class="button" href="/register">Create an account</a>
      <a class="button secondary" href="/login">Log in</a>
    <?php endif; ?>
  </p>
</section>

<section>
  <h2>How it works</h2>
  <ol>
    <li>Create a deck of cards, or add a public deck made by your teacher.</li>
    <li>Each day, MemoDeck shows the cards that are due. Reveal the answer, then rate it.</li>
    <li>The better you know a card, the longer you wait before seeing it again.</li>
  </ol>
</section>