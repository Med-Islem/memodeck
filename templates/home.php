<section class="hero" data-enter>
  <div class="hero-copy">
    <h1>Revise the card you are <em>about to forget</em></h1>
    <p class="lead">MemoDeck is spaced-repetition flashcards for your class. Rate a card Good and it comes back tomorrow, then in 6 days, then in 15.</p>
    <p class="actions">
      <?php if (Auth::check()): ?>
        <a class="button big" href="/dashboard">Go to my dashboard</a>
        <a class="button big secondary" href="/study">Study now</a>
      <?php else: ?>
        <a class="button big" href="/register">Create your account</a>
        <a class="button big secondary" href="/login">Log in</a>
      <?php endif; ?>
    </p>
  </div>

  <div class="hero-demo">
    <div class="demo-card" id="demo">
      <div class="demo-top">
        <span id="demo-deck">HTML &amp; CSS Basics</span>
        <span id="demo-count">Card 1 of 3</span>
      </div>
      <p class="demo-q" id="demo-q">Which HTML element holds the main content of a page?</p>
      <div id="demo-answer" hidden>
        <p class="demo-a">Answer: <code id="demo-a">&lt;main&gt;</code></p>
      </div>
      <button type="button" class="reveal-btn" id="demo-reveal">Show answer</button>
      <div class="rating" id="demo-rating" hidden>
        <button type="button" class="r-again" data-rate="again">Again</button>
        <button type="button" class="r-hard"  data-rate="hard">Hard</button>
        <button type="button" class="r-good"  data-rate="good">Good</button>
        <button type="button" class="r-easy"  data-rate="easy">Easy</button>
      </div>
      <p class="demo-note" id="demo-note" role="status">Try it: show the answer, then rate how well you knew it.</p>
    </div>
  </div>
</section>

<section class="ladder-section">
  <div>
    <h2>Cards you know wait longer</h2>
    <p class="lead">Every rating reschedules the card for you alone. Answer a card well five times in a row and it stays away for more than three months. Miss it, and it starts again tomorrow.</p>
  </div>
  <ol class="ladder" aria-label="Days until the next review when a card is rated Good every time">
    <li style="--i:0;--w:3%"><span class="when">Review 1</span><span class="track"><span class="fill">1d</span></span></li>
    <li style="--i:1;--w:8%"><span class="when">Review 2</span><span class="track"><span class="fill">6d</span></span></li>
    <li style="--i:2;--w:17%"><span class="when">Review 3</span><span class="track"><span class="fill">15d</span></span></li>
    <li style="--i:3;--w:40%"><span class="when">Review 4</span><span class="track"><span class="fill">38d</span></span></li>
    <li style="--i:4;--w:100%"><span class="when">Review 5</span><span class="track"><span class="fill">95d</span></span></li>
  </ol>
</section>

<section class="features">
  <h2>Built for exam weeks</h2>
  <ul class="points">
    <li><strong>Your own schedule</strong><p>Two students in one class never see the same cards on the same day. Each of you reviews what you are about to forget.</p></li>
    <li><strong>Keyboard first</strong><p>Space shows the answer and 1 to 4 rate it. A review takes a few seconds, with no page reload.</p></li>
    <li><strong>Teachers publish, students follow</strong><p>Add a public deck to your list and study it right away, or write your own cards and import them from a CSV file.</p></li>
    <li><strong>A streak that keeps you honest</strong><p>See your streak, today's progress and a 14-day chart on your dashboard.</p></li>
  </ul>
</section>

<section class="cta-band">
  <h2>Your first review is a minute away</h2>
  <p class="actions">
    <?php if (Auth::check()): ?>
      <a class="button big" href="/study">Start studying</a>
    <?php else: ?>
      <a class="button big" href="/register">Create your account</a>
    <?php endif; ?>
  </p>
</section>
