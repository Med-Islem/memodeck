(() => {
  const reveal  = document.getElementById('reveal');
  const answer  = document.getElementById('answer');
  const form    = document.getElementById('rate-form');
  const card    = document.getElementById('study-card');
  const done    = document.getElementById('done-panel');
  if (!reveal || !answer || !form || !card || !done) return;

  const el = {
    due:        document.getElementById('stat-due'),
    fresh:      document.getElementById('stat-new'),
    reviewed:   document.getElementById('stat-reviewed'),
    deck:       document.getElementById('deck-title'),
    badge:      document.getElementById('new-badge'),
    front:      document.getElementById('card-front'),
    back:       document.getElementById('card-back'),
    cardId:     document.getElementById('card-id'),
    error:      document.getElementById('study-error'),
    status:     document.getElementById('study-status'),
    doneCount:  document.getElementById('done-reviewed'),
    doneWait:   document.getElementById('done-waiting'),
    hint:       document.querySelector('.study-hint'),
  };
  const ratingButtons = form.querySelectorAll('button[name="rating"]');
  const keys = { '1': 'again', '2': 'hard', '3': 'good', '4': 'easy' };

  let revealed = false;
  let busy     = false;

  /* ---------- UI helpers (always textContent, never innerHTML) ---------- */

  function showError(message) {
    el.error.textContent = message;
    el.error.hidden = false;
  }

  function clearError() {
    el.error.hidden = true;
    el.error.textContent = '';
  }

  function setBusy(value) {
    busy = value;
    card.setAttribute('aria-busy', String(value));
    ratingButtons.forEach((b) => { b.disabled = value; });
  }

  function showAnswer() {
    if (revealed || busy) return;
    revealed = true;
    reveal.hidden = true;
    answer.hidden = false;
    answer.focus();
  }

  function updateStats(data) {
    el.due.textContent      = data.due;
    el.fresh.textContent    = data.new;
    el.reviewed.textContent = data.reviewed;
  }

  function showCard(c) {
    el.deck.textContent  = c.deck_title;
    el.front.textContent = c.front;
    el.back.textContent  = c.back;
    el.cardId.value      = c.id;
    el.badge.hidden      = !c.is_new;

    revealed = false;
    answer.hidden = true;
    reveal.hidden = false;

    // Replay the entrance animation for the new card.
    card.classList.remove('enter');
    void card.offsetWidth;
    card.classList.add('enter');

    reveal.focus();
  }

  function showDone(data) {
    card.hidden = true;
    done.hidden = false;
    if (el.hint) el.hint.hidden = true;

    el.doneCount.textContent = data.reviewed > 0
      ? 'You reviewed ' + data.reviewed + ' card(s) today.'
      : '';

    if (data.waiting_new > 0) {
      el.doneWait.textContent =
        'You reached today\u2019s limit of ' + data.new_per_day + ' new cards. ' +
        data.waiting_new + ' new card(s) are waiting for tomorrow.';
      el.doneWait.hidden = false;
    } else {
      el.doneWait.hidden = true;
    }
    done.classList.remove('enter');
    void done.offsetWidth;
    done.classList.add('enter');
    done.focus();
  }

  /* ---------- Sending a rating ---------- */

  async function sendRating(rating) {
    if (busy || !revealed) return;
    clearError();
    setBusy(true);

    try {
      const response = await fetch('/api/review', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'Accept': 'application/json',
        },
        body: new URLSearchParams({
          id:     el.cardId.value,
          rating: rating,
          csrf:   form.elements['csrf'].value,
        }).toString(),
      });

      let data = null;
      try { data = await response.json(); } catch (_) { /* not JSON */ }

      if (response.status === 401) {
        window.location.href = '/login';
        return;
      }
      if (!response.ok || !data || data.ok !== true) {
        showError((data && data.error) || 'Something went wrong. Please try again.');
        return;
      }

      updateStats(data);
      if (data.card) {
        showCard(data.card);
        el.status.textContent = 'Card saved. Next card loaded.';
      } else {
        showDone(data);
      }
    } catch (_) {
      showError('Network problem. Your rating was not saved, please try again.');
    } finally {
      setBusy(false);
    }
  }

  /* ---------- Events ---------- */

  reveal.addEventListener('click', showAnswer);

  form.addEventListener('submit', (event) => {
    event.preventDefault();                       // no page reload
    const rating = event.submitter && event.submitter.value;
    if (rating) sendRating(rating);
  });

  document.addEventListener('keydown', (event) => {
    if (event.ctrlKey || event.metaKey || event.altKey || event.repeat) return;
    const t = event.target;
    // Leave the keys alone while the person is using a control outside the card (menu, links, form fields).
    if (t instanceof HTMLElement && t.closest('a, button, input, textarea, select, summary') && !t.closest('#study-card')) return;

    if (event.code === 'Space') {
      event.preventDefault();                     // stop the page from scrolling
      showAnswer();
      return;
    }
    if (revealed && keys[event.key]) {
      sendRating(keys[event.key]);
    }
  });
})();
