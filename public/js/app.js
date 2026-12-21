(() => {
  const root = document.documentElement;
  const btn  = document.getElementById('theme-toggle');
  const meta = document.querySelector('meta[name="theme-color"]');

  /* ---------- Day / night theme ---------- */
  function applyTheme(theme, save) {
    root.dataset.theme = theme;
    if (meta) meta.setAttribute('content', theme === 'dark' ? '#0c1124' : '#f4f2ec');
    if (btn) {
      const label = theme === 'dark' ? 'Switch to day mode' : 'Switch to night mode';
      btn.setAttribute('aria-label', label);
      btn.title = label;
    }
    if (save) {
      try { localStorage.setItem('md-theme', theme); } catch (_) { /* private mode: ignore */ }
    }
  }

  applyTheme(root.dataset.theme === 'dark' ? 'dark' : 'light', false);

  if (btn) {
    btn.addEventListener('click', () => {
      applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark', true);
    });
  }

  /* ---------- Confirmation before dangerous actions ---------- */
  document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
      event.preventDefault();
    }
  });
})();
