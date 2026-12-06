(() => {
  const reveal = document.getElementById('reveal');
  const answer = document.getElementById('answer');
  const form   = document.getElementById('rate-form');

  if (!reveal || !answer || !form) return;

  let revealed  = false;
  let submitted = false;

  const showAnswer = () => {
    if (revealed) return;
    revealed = true;
    reveal.hidden = true;
    answer.hidden = false;
    answer.focus();                 // move focus away from the hidden button
  };

  reveal.addEventListener('click', showAnswer);

  // Block double submissions (double click / key repeat).
  form.addEventListener('submit', (event) => {
    if (submitted) event.preventDefault();
    submitted = true;
  });

  const keys = { '1': 'again', '2': 'hard', '3': 'good', '4': 'easy' };

  document.addEventListener('keydown', (event) => {
    if (event.ctrlKey || event.metaKey || event.altKey) return;

    if (event.code === 'Space') {
      event.preventDefault();       // stop the page from scrolling
      showAnswer();
      return;
    }

    if (revealed && keys[event.key]) {
      const button = answer.querySelector('button[value="' + keys[event.key] + '"]');
      if (button) button.click();
    }
  });
})();