(() => {
  const toggle = document.getElementById('ambience-toggle');
  const panel  = document.getElementById('ambience-panel');
  if (!toggle || !panel) return;

  const root    = document.documentElement;
  const radios  = panel.querySelectorAll('input[name="sound"]');
  const volume  = document.getElementById('ambience-volume');
  const status  = document.getElementById('ambience-status');
  const KEY     = 'md-ambience';
  const LABEL   = { off: 'Off', rain: 'Rain', brown: 'Deep focus', waves: 'Waves' };
  const Audio_  = window.AudioContext || window.webkitAudioContext;

  let mode = 'off';
  let vol  = 0.35;
  let ctx = null, master = null, current = null;

  /* ---------- Saved preference ---------- */
  try {
    const saved = JSON.parse(localStorage.getItem(KEY) || '{}');
    if (LABEL[saved.mode]) mode = saved.mode;
    if (typeof saved.vol === 'number' && saved.vol >= 0 && saved.vol <= 1) vol = saved.vol;
  } catch (_) { /* ignore */ }

  function save() {
    try { localStorage.setItem(KEY, JSON.stringify({ mode, vol })); } catch (_) { /* ignore */ }
  }

  /* ---------- Sound generation (Web Audio, nothing is downloaded) ---------- */

  /** An 8 second noise buffer whose end blends into its start, so the loop has no click. */
  function noiseBuffer(kind) {
    const rate = ctx.sampleRate;
    const len  = rate * 8;
    const xf   = Math.floor(rate * 0.5);
    const buf  = ctx.createBuffer(2, len, rate);

    for (let ch = 0; ch < 2; ch++) {
      const raw = new Float32Array(len + xf);
      let last = 0;
      for (let i = 0; i < raw.length; i++) {
        const white = Math.random() * 2 - 1;
        if (kind === 'brown') {
          last = (last + 0.02 * white) / 1.02;
          raw[i] = last * 3.5;
        } else {
          raw[i] = white;
        }
      }
      const out = buf.getChannelData(ch);
      for (let i = 0; i < len; i++) {
        out[i] = i < xf ? raw[i] * (i / xf) + raw[len + i] * (1 - i / xf) : raw[i];
      }
    }
    return buf;
  }

  function loop(kind) {
    const src = ctx.createBufferSource();
    src.buffer = noiseBuffer(kind);
    src.loop = true;
    return src;
  }

  function filter(type, freq, q) {
    const f = ctx.createBiquadFilter();
    f.type = type;
    f.frequency.value = freq;
    if (q) f.Q.value = q;
    return f;
  }

  /** Builds the graph for one mode. Returns { stop() }. */
  function build(kind) {
    const out = ctx.createGain();
    out.gain.value = 0;
    out.connect(master);
    const stoppers = [];

    if (kind === 'rain') {
      const src = loop('white');
      const hp = filter('highpass', 700);
      const lp = filter('lowpass', 8000);
      const g = ctx.createGain(); g.gain.value = 0.5;
      src.connect(hp); hp.connect(lp); lp.connect(g); g.connect(out);
      src.start(); stoppers.push(src);
    } else if (kind === 'brown') {
      const src = loop('brown');
      const lp = filter('lowpass', 1100);
      const g = ctx.createGain(); g.gain.value = 0.9;
      src.connect(lp); lp.connect(g); g.connect(out);
      src.start(); stoppers.push(src);
    } else if (kind === 'waves') {
      const src = loop('white');
      const lp = filter('lowpass', 900);
      const swell = ctx.createGain(); swell.gain.value = 0.45;
      const lfo = ctx.createOscillator(); lfo.frequency.value = 0.11;
      const depth = ctx.createGain(); depth.gain.value = 0.4;
      lfo.connect(depth); depth.connect(swell.gain);
      src.connect(lp); lp.connect(swell); swell.connect(out);
      src.start(); lfo.start(); stoppers.push(src, lfo);
    }

    out.gain.setTargetAtTime(1, ctx.currentTime, 0.6);   // fade in

    return {
      stop() {
        out.gain.setTargetAtTime(0, ctx.currentTime, 0.25);   // fade out, then free everything
        window.setTimeout(() => {
          stoppers.forEach((s) => { try { s.stop(); } catch (_) { /* already stopped */ } });
          out.disconnect();
        }, 1500);
      },
    };
  }

  function ensureContext() {
    if (!Audio_) return false;
    if (!ctx) {
      ctx = new Audio_();
      master = ctx.createGain();
      master.gain.value = vol * 0.6;
      master.connect(ctx.destination);
    }
    if (ctx.state === 'suspended') ctx.resume();
    return true;
  }

  /* ---------- State and interface ---------- */

  function setStatus(text) { status.textContent = text; }

  function render(playing) {
    root.dataset.ambience = mode;
    toggle.dataset.playing = String(mode !== 'off');
    radios.forEach((r) => { r.checked = r.value === mode; });
    volume.value = String(Math.round(vol * 100));
    if (mode === 'off') setStatus('');
    else if (playing) setStatus(LABEL[mode] + ' is playing.');
    else setStatus(LABEL[mode] + ' is ready. Press any key or click anywhere to start it.');
  }

  function play() {
    if (current) { current.stop(); current = null; }
    if (mode === 'off') { render(false); return; }
    if (!ensureContext()) { setStatus('Your browser cannot play ambience.'); return; }
    current = build(mode);
    render(true);
  }

  function setMode(next) {
    mode = next;
    save();
    play();
  }

  radios.forEach((r) => r.addEventListener('change', () => setMode(r.value)));

  volume.addEventListener('input', () => {
    vol = Number(volume.value) / 100;
    if (master) master.gain.setTargetAtTime(vol * 0.6, ctx.currentTime, 0.1);
    save();
  });

  /* A saved mode starts only after the first click or key press (browsers block autoplay). */
  if (!Audio_) {
    radios.forEach((r) => { r.disabled = true; });
    volume.disabled = true;
    setStatus('Your browser cannot play ambience.');
  } else {
    render(false);
    if (mode !== 'off') {
      const resume = () => {
        document.removeEventListener('pointerdown', resume, true);
        document.removeEventListener('keydown', resume, true);
        if (mode !== 'off' && !current) play();
      };
      document.addEventListener('pointerdown', resume, true);
      document.addEventListener('keydown', resume, true);
    }
  }

  /* ---------- Panel open / close ---------- */

  function setOpen(open) {
    panel.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
  }

  toggle.addEventListener('click', () => setOpen(panel.hidden));

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !panel.hidden) {
      setOpen(false);
      toggle.focus();
    }
  });

  document.addEventListener('pointerdown', (event) => {
    if (!panel.hidden && !panel.contains(event.target) && !toggle.contains(event.target)) {
      setOpen(false);
    }
  });
})();
