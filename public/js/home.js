(() => {
  /* ---------- Interactive demo card (no network, nothing is saved) ---------- */
  const demo = document.getElementById('demo');
  if (demo) {
    const cards = [
      { deck: 'HTML & CSS Basics', q: 'Which HTML element holds the main content of a page?', a: '<main>' },
      { deck: 'SQL Essentials',    q: 'Which clause filters groups after GROUP BY?',          a: 'HAVING' },
      { deck: 'PHP Fundamentals',  q: 'Which PHP function hashes a password?',               a: 'password_hash()' },
    ];
    // Third review of a card whose last interval was 6 days (SM-2, ease 2.5).
    const outcome = {
      again: ['Again.', ' It comes back tomorrow.'],
      hard:  ['Hard.',  ' Back in 15 days. Its ease drops, so later gaps grow more slowly.'],
      good:  ['Good.',  ' Back in 15 days.'],
      easy:  ['Easy.',  ' Back in 15 days. Its ease rises, so later gaps grow faster.'],
    };

    const el = {
      deck:   document.getElementById('demo-deck'),
      count:  document.getElementById('demo-count'),
      q:      document.getElementById('demo-q'),
      answer: document.getElementById('demo-answer'),
      a:      document.getElementById('demo-a'),
      reveal: document.getElementById('demo-reveal'),
      rating: document.getElementById('demo-rating'),
      note:   document.getElementById('demo-note'),
    };
    let index = 0;

    function show(i) {
      const c = cards[i];
      el.deck.textContent  = c.deck;
      el.count.textContent = 'Card ' + (i + 1) + ' of ' + cards.length;
      el.q.textContent     = c.q;
      el.a.textContent     = c.a;
      el.answer.hidden = true;
      el.rating.hidden = true;
      el.reveal.hidden = false;
    }

    el.reveal.addEventListener('click', () => {
      el.answer.hidden = false;
      el.reveal.hidden = true;
      el.rating.hidden = false;
      el.rating.querySelector('button').focus();
    });

    el.rating.addEventListener('click', (event) => {
      const button = event.target.closest('button[data-rate]');
      if (!button) return;
      const [label, rest] = outcome[button.dataset.rate];
      el.note.textContent = '';
      const strong = document.createElement('strong');
      strong.textContent = label;
      el.note.append(strong, rest);

      index = (index + 1) % cards.length;
      show(index);
      el.reveal.focus();
    });
  }

  /* ---------- The ladder grows once, when it scrolls into view ---------- */
  const ladder = document.querySelector('.ladder');
  if (ladder) {
    if ('IntersectionObserver' in window) {
      const io = new IntersectionObserver((entries) => {
        if (entries.some((e) => e.isIntersecting)) {
          ladder.classList.add('is-in');
          io.disconnect();
        }
      }, { threshold: 0.35 });
      io.observe(ladder);
    } else {
      ladder.classList.add('is-in');
    }
  }
})();
