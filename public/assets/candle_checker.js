(function () {
  'use strict';

  const STORAGE_KEY = 'lyquant_candle_checker_v1';
  const TF_DURATIONS = {
    m1: 60,
    m2: 120,
    m3: 180,
    m5: 300,
    m15: 900,
    h1: 3600,
    h4: 14400,
  };
  const TF_ORDER = ['m1', 'm2', 'm3', 'm5', 'm15', 'h1', 'h4'];

  const state = {
    checkInUnix: null,
    view: 'm5',
    bellEnabled: true,
    prevCounts: null,
  };

  function loadState() {
    try {
      const raw = window.localStorage && window.localStorage.getItem(STORAGE_KEY);
      if (!raw) return;
      const parsed = JSON.parse(raw);
      if (parsed && typeof parsed === 'object') {
        if (Number.isFinite(Number(parsed.checkInUnix)) && Number(parsed.checkInUnix) > 0) {
          state.checkInUnix = Number(parsed.checkInUnix);
        }
        if (parsed.view && TF_DURATIONS[parsed.view]) {
          state.view = parsed.view;
        }
        if (typeof parsed.bellEnabled === 'boolean') {
          state.bellEnabled = parsed.bellEnabled;
        }
      }
    } catch (_) {}
  }

  function saveState() {
    try {
      if (window.localStorage) {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
          checkInUnix: state.checkInUnix,
          view: state.view,
          bellEnabled: state.bellEnabled,
        }));
      }
    } catch (_) {}
  }

  function playBellSound() {
    let rings = 0;
    function ringChime() {
      if (rings >= 15) return;
      try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const audioCtx = new AudioCtx();
        const osc1 = audioCtx.createOscillator();
        const osc2 = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();
        osc1.type = 'sine';
        osc2.type = 'triangle';
        osc1.frequency.setValueAtTime(1046.50, audioCtx.currentTime);
        osc2.frequency.setValueAtTime(523.25, audioCtx.currentTime);
        gainNode.gain.setValueAtTime(0.28, audioCtx.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.3);
        osc1.connect(gainNode);
        osc2.connect(gainNode);
        gainNode.connect(audioCtx.destination);
        osc1.start();
        osc2.start();
        osc1.stop(audioCtx.currentTime + 0.3);
        osc2.stop(audioCtx.currentTime + 0.3);
      } catch (_) {}
      rings++;
      if (rings < 15) {
        setTimeout(ringChime, 250);
      }
    }
    ringChime();
  }

  function fmtElapsed(diffSec) {
    const days = Math.floor(diffSec / 86400);
    const hours = Math.floor((diffSec % 86400) / 3600);
    const mins = Math.floor((diffSec % 3600) / 60);
    const secs = diffSec % 60;
    let out = '';
    if (days > 0) out += `${days}d `;
    if (hours > 0 || days > 0) out += `${hours}h `;
    if (mins > 0 || hours > 0 || days > 0) out += `${mins}m `;
    out += `${secs}s`;
    return out;
  }

  function fmtBdtTime12(unixSec) {
    try {
      return new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Dhaka',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true,
      }).format(new Date(unixSec * 1000));
    } catch (_) {
      return new Date(unixSec * 1000).toLocaleTimeString();
    }
  }

  function updateClocks() {
    const now = new Date();
    const bdtEl = document.getElementById('cc-clock-bdt');
    const nyEl = document.getElementById('cc-clock-ny');
    if (bdtEl) {
      bdtEl.textContent = 'BDT ' + new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Dhaka',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true,
      }).format(now);
    }
    if (nyEl) {
      nyEl.textContent = 'NY ' + new Intl.DateTimeFormat('en-US', {
        timeZone: 'America/New_York',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
      }).format(now);
    }
  }

  function alignToBdtHourStart(hh, mm) {
    const now = new Date();
    // Get current BDT date components
    const parts = new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Asia/Dhaka',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
      hour12: false,
    }).formatToParts(now).reduce((acc, p) => { acc[p.type] = p.value; return acc; }, {});

    const targetIso = `${parts.year}-${parts.month}-${parts.day}T${String(hh).padStart(2, '0')}:00:00+06:00`;
    let startSec = Math.floor(new Date(targetIso).getTime() / 1000);
    const nowSec = Math.floor(now.getTime() / 1000);
    if (startSec > nowSec) {
      startSec -= 86400;
    }
    return startSec;
  }

  function renderBellToggle() {
    const btn = document.getElementById('cc-btn-bell-toggle');
    if (!btn) return;
    if (state.bellEnabled) {
      btn.textContent = '🔔 15x Bell: ON';
      btn.className = 'px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-[11px] font-bold transition';
    } else {
      btn.textContent = '🔕 15x Bell: OFF';
      btn.className = 'px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-100 text-slate-600 text-[11px] font-bold transition';
    }
  }

  function renderTfButtons() {
    document.querySelectorAll('#cc-tf-buttons button[data-cc-tf]').forEach((btn) => {
      const tf = btn.getAttribute('data-cc-tf');
      if (tf === state.view) {
        btn.className = 'px-3 py-1.5 rounded-lg border border-indigo-600 bg-indigo-600 text-white text-xs font-bold shadow-xs transition';
      } else {
        btn.className = 'px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition';
      }
    });
    const lbl = document.getElementById('cc-view-label');
    const hdr = document.getElementById('cc-candle-header');
    if (lbl) lbl.textContent = state.view.toUpperCase();
    if (hdr) hdr.textContent = `${state.view.toUpperCase()} Candles`;
  }

  function tick() {
    updateClocks();
    const activePanel = document.getElementById('cc-active-panel');
    const statusBadge = document.getElementById('cc-status-badge');
    const liveCandlesEl = document.getElementById('cc-live-candles');
    const liveElapsedEl = document.getElementById('cc-live-elapsed');
    const liveCheckInEl = document.getElementById('cc-live-checkin');
    const progBar = document.getElementById('cc-progress-bar');
    const progMeta = document.getElementById('cc-progress-meta');
    const matrixGrid = document.getElementById('cc-matrix-grid');

    if (!state.checkInUnix) {
      if (activePanel) activePanel.classList.add('hidden');
      if (statusBadge) {
        statusBadge.textContent = 'NO ACTIVE CHECK-IN';
        statusBadge.className = 'px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold uppercase text-slate-500';
      }
      if (liveCandlesEl) liveCandlesEl.textContent = '—';
      if (liveElapsedEl) liveElapsedEl.textContent = '—';
      if (liveCheckInEl) liveCheckInEl.textContent = '—';
      if (progBar) progBar.style.width = '0%';
      if (progMeta) progMeta.textContent = '0.0% (0s / 300s)';
      state.prevCounts = null;
      return;
    }

    if (activePanel) activePanel.classList.remove('hidden');
    if (statusBadge) {
      statusBadge.textContent = 'ACTIVE FEED ONLINE';
      statusBadge.className = 'px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold uppercase text-emerald-700';
    }

    const nowSec = Math.floor(Date.now() / 1000);
    const diffSec = Math.max(0, nowSec - state.checkInUnix);
    const counts = {};
    TF_ORDER.forEach((k) => {
      counts[k] = Math.floor(diffSec / TF_DURATIONS[k]);
    });

    if (state.prevCounts !== null && state.bellEnabled) {
      if (counts[state.view] > state.prevCounts[state.view]) {
        playBellSound();
      }
    }
    state.prevCounts = counts;

    if (liveCheckInEl) liveCheckInEl.textContent = fmtBdtTime12(state.checkInUnix);
    if (liveElapsedEl) liveElapsedEl.textContent = fmtElapsed(diffSec);
    if (liveCandlesEl) liveCandlesEl.textContent = Number(counts[state.view] || 0).toLocaleString();

    const totalDur = TF_DURATIONS[state.view] || 300;
    const curSec = diffSec % totalDur;
    const pct = Math.min(100, Math.max(0, (curSec / totalDur) * 100)).toFixed(1);
    if (progBar) progBar.style.width = `${pct}%`;
    if (progMeta) progMeta.textContent = `${pct}% (${curSec}s / ${totalDur}s)`;

    if (matrixGrid) {
      matrixGrid.innerHTML = TF_ORDER.map((k) => {
        const isSel = k === state.view;
        const cls = isSel
          ? 'border-indigo-300 bg-indigo-50/70 text-indigo-800'
          : 'border-slate-200 bg-white text-slate-700';
        return `<div class="rounded-lg border px-2.5 py-2 text-center ${cls}">
          <div class="text-[10px] font-bold uppercase opacity-75">${k.toUpperCase()}</div>
          <div class="text-sm font-extrabold font-mono tabular-nums">${Number(counts[k]).toLocaleString()}</div>
        </div>`;
      }).join('');
    }
  }

  function init() {
    if (!document.getElementById('tab-capital-candle-checker')) return;
    loadState();
    renderBellToggle();
    renderTfButtons();
    tick();

    document.querySelectorAll('#cc-tf-buttons button[data-cc-tf]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const tf = btn.getAttribute('data-cc-tf');
        if (!tf || !TF_DURATIONS[tf]) return;
        state.view = tf;
        saveState();
        renderTfButtons();
        tick();
      });
    });

    const form = document.getElementById('cc-custom-form');
    if (form) {
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        const inp = document.getElementById('cc-custom-time');
        const val = inp ? String(inp.value || '').trim() : '';
        if (!val || !val.includes(':')) return;
        const [hh, mm] = val.split(':').map((x) => parseInt(x, 10));
        if (!Number.isFinite(hh)) return;
        state.checkInUnix = alignToBdtHourStart(hh, mm || 0);
        state.prevCounts = null;
        saveState();
        tick();
      });
    }

    const btnNow = document.getElementById('cc-btn-now');
    if (btnNow) {
      btnNow.addEventListener('click', () => {
        const bdtHour = parseInt(new Intl.DateTimeFormat('en-US', {
          timeZone: 'Asia/Dhaka',
          hour: '2-digit',
          hour12: false,
        }).format(new Date()), 10);
        state.checkInUnix = alignToBdtHourStart(Number.isFinite(bdtHour) ? bdtHour % 24 : new Date().getHours(), 0);
        state.prevCounts = null;
        saveState();
        tick();
      });
    }

    const btnClear = document.getElementById('cc-btn-clear');
    if (btnClear) {
      btnClear.addEventListener('click', () => {
        state.checkInUnix = null;
        state.prevCounts = null;
        saveState();
        tick();
      });
    }

    const btnBell = document.getElementById('cc-btn-bell-toggle');
    if (btnBell) {
      btnBell.addEventListener('click', () => {
        state.bellEnabled = !state.bellEnabled;
        saveState();
        renderBellToggle();
      });
    }

    const btnTestBell = document.getElementById('cc-btn-test-bell');
    if (btnTestBell) {
      btnTestBell.addEventListener('click', () => playBellSound());
    }

    setInterval(tick, 1000);
  }

  document.addEventListener('DOMContentLoaded', init);
})();
