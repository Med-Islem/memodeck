(() => {
  const container = document.getElementById('activity-chart');
  if (!container) return;

  let points;
  try {
    points = JSON.parse(container.dataset.points || '[]');
  } catch (_) {
    return;                                   // bad data: leave the table fallback
  }
  if (!Array.isArray(points) || points.length === 0) return;

  const NS = 'http://www.w3.org/2000/svg';
  const W = 420, H = 240;
  const M = { top: 18, right: 8, bottom: 30, left: 34 };
  const plotW = W - M.left - M.right;
  const plotH = H - M.top - M.bottom;

  /** Creates an SVG element. Text always goes through textContent (never innerHTML). */
  function make(name, attrs = {}, text) {
    const node = document.createElementNS(NS, name);
    for (const [key, value] of Object.entries(attrs)) {
      node.setAttribute(key, String(value));
    }
    if (text !== undefined) node.textContent = text;
    return node;
  }

  /** Picks a readable step (1, 2, 5, 10, 20...) so the axis has at most 4 intervals. */
  function niceScale(max) {
    const steps = [1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000];
    const step = steps.find((s) => max / s <= 4) || 10000;
    return { step, top: Math.ceil(max / step) * step };
  }

  const counts = points.map((p) => Math.max(0, Number(p.count) || 0));
  const total  = counts.reduce((a, b) => a + b, 0);
  const { step, top } = niceScale(Math.max(1, ...counts));
  const y = (value) => M.top + plotH - (value / top) * plotH;

  const svg = make('svg', {
    viewBox: `0 0 ${W} ${H}`,
    role: 'img',
    focusable: 'false',
    'aria-label': `Bar chart of reviews per day over the last ${points.length} days. Total: ${total} reviews.`,
  });

  // Horizontal gridlines and y-axis labels
  for (let v = 0; v <= top; v += step) {
    svg.appendChild(make('line', {
      class: v === 0 ? 'chart-axis' : 'chart-grid',
      x1: M.left, x2: W - M.right, y1: y(v), y2: y(v),
    }));
    svg.appendChild(make('text', {
      class: 'chart-label', x: M.left - 6, y: y(v), 'text-anchor': 'end', dy: '0.35em',
    }, v));
  }

  // Bars, value labels and x-axis labels
  const slot = plotW / points.length;
  const barW = slot * 0.66;

  points.forEach((p, i) => {
    const count = counts[i];
    const cx    = M.left + slot * (i + 0.5);
    const barH  = (count / top) * plotH;

    if (count > 0) {
      const bar = make('rect', {
        class: p.today ? 'chart-bar chart-bar-today' : 'chart-bar',
        x: cx - barW / 2, y: y(count), width: barW, height: barH, rx: 2,
      });
      bar.appendChild(make('title', {}, `${p.full}: ${count} review${count === 1 ? '' : 's'}`));
      svg.appendChild(bar);

      svg.appendChild(make('text', {
        class: 'chart-value', x: cx, y: y(count) - 4, 'text-anchor': 'middle',
      }, count));
    }

    svg.appendChild(make('text', {
      class: p.today ? 'chart-label chart-label-today' : 'chart-label',
      x: cx, y: H - 10, 'text-anchor': 'middle',
    }, p.label));
  });

  container.replaceChildren(svg);
})();