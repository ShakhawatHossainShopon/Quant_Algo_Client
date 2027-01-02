(function () {
  'use strict';

  const TF_DURATIONS = {
    m1: 60,
    m3: 180,
    m5: 300,
    m15: 900,
    m30: 1800,
    h1: 3600,
    h4: 14400,
  };
  const TF_ORDER = ['m1', 'm3', 'm5', 'm15', 'm30', 'h1', 'h4'];

  const state = {
    checkInUnix: null,
    view: 'm5',
    bellEnabled: true,
    prevCounts: null,
    loaded: false,
  };

  function apiReq(method, body) {
    const token = (window.localStorage && window.localStorage.getItem('quant_token')) || '';
    const opts = {
      method,
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    };
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch('/api/bar-watch', opts).then((r) => r.json());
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
    const bdtEl = document.getElementById('bw-clock-bdt');
    const nyEl = document.getElementById('bw-clock-ny');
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

  function alignToBdtHourStart(hh) {
    const nowSec = Math.floor(Date.now() / 1000);
    const bdtOffset = 6 * 3600;
    const bdtMidnight = Math.floor((nowSec + bdtOffset) / 86400) * 86400 - bdtOffset;
    let startSec = bdtMidnight + (Number(hh) * 3600);
    if (startSec > nowSec) {
      startSec -= 86400;
    }
    return startSec;
  }

  function renderBellUI() {
    const btn = document.getElementById('bw-btn-bell-toggle');
    if (btn) {
      if (state.bellEnabled) {
        btn.textContent = '🔔 15x Bell: ON';
        btn.className = 'px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-[11px] font-bold transition';
      } else {
        btn.textContent = '🔕 15x Bell: OFF';
        btn.className = 'px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-100 text-slate-600 text-[11px] font-bold transition';
      }
    }
    ['bw-nav-bell', 'bw-mob-bell'].forEach((id) => {
      const nb = document.getElementById(id);
      if (!nb) return;
      nb.textContent = state.bellEnabled ? '🔔' : '🔕';
      nb.title = state.bellEnabled ? 'Bar Watch Alarm: ON (Click to Mute)' : 'Bar Watch Alarm: OFF (Click to Enable)';
      nb.className = state.bellEnabled
        ? 'px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] leading-none hover:bg-emerald-100 transition'
        : 'px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-400 text-[11px] leading-none hover:bg-slate-200 transition';
    });
  }

  function renderTfButtons() {
    document.querySelectorAll('#bw-tf-buttons button[data-bw-tf]').forEach((btn) => {
      const tf = btn.getAttribute('data-bw-tf');
      if (tf === state.view) {
        btn.className = 'px-3 py-1.5 rounded-lg border border-indigo-600 bg-indigo-600 text-white text-xs font-bold shadow-xs transition';
      } else {
        btn.className = 'px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition';
      }
    });
    const lbl = document.getElementById('bw-view-label');
    const hdr = document.getElementById('bw-candle-header');
    if (lbl) lbl.textContent = state.view.toUpperCase();
    if (hdr) hdr.textContent = `${state.view.toUpperCase()} Candles`;
  }

  function tick() {
    updateClocks();

    const activePanel = document.getElementById('bw-active-panel');
    const statusBadge = document.getElementById('bw-status-badge');
    const liveCandlesEl = document.getElementById('bw-live-candles');
    const liveElapsedEl = document.getElementById('bw-live-elapsed');
    const liveCheckInEl = document.getElementById('bw-live-checkin');
    const progBar = document.getElementById('bw-progress-bar');
    const progMeta = document.getElementById('bw-progress-meta');
    const matrixGrid = document.getElementById('bw-matrix-grid');

    const navWidget = document.getElementById('bw-nav-widget');
    const navLabel = document.getElementById('bw-nav-label');
    const navBar = document.getElementById('bw-nav-bar');
    const navPct = document.getElementById('bw-nav-pct');
    const mobWidget = document.getElementById('bw-mob-widget');
    const mobEdge = document.getElementById('bw-mob-edge');
    const mobLabel = document.getElementById('bw-mob-label');
    const mobBar = document.getElementById('bw-mob-bar');
    const mobPct = document.getElementById('bw-mob-pct');

    if (!state.checkInUnix) {
      if (activePanel) activePanel.classList.add('hidden');
      if (statusBadge) {
        statusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span><span>STOPPED · NO CHECK-IN</span>';
        statusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold uppercase text-slate-500';
      }
      if (liveCandlesEl) liveCandlesEl.textContent = '—';
      if (liveElapsedEl) liveElapsedEl.textContent = '—';
      if (liveCheckInEl) liveCheckInEl.textContent = '—';
      if (progBar) progBar.style.width = '0%';
      if (progMeta) progMeta.textContent = '0.0% (0s / 300s)';
      if (navWidget) navWidget.classList.add('hidden');
      if (mobWidget) mobWidget.classList.add('hidden');
      if (mobEdge) mobEdge.classList.add('hidden');
      state.prevCounts = null;
      return;
    }

    if (activePanel) activePanel.classList.remove('hidden');
    if (statusBadge) {
      statusBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span><span>RUNNING · SINCE ${fmtBdtTime12(state.checkInUnix)}</span>`;
      statusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold uppercase text-emerald-700';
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

    const totalDur = TF_DURATIONS[state.view] || 300;
    const curSec = diffSec % totalDur;
    const pct = Math.min(100, Math.max(0, (curSec / totalDur) * 100)).toFixed(1);

    if (liveCheckInEl) liveCheckInEl.textContent = fmtBdtTime12(state.checkInUnix);
    if (liveElapsedEl) liveElapsedEl.textContent = fmtElapsed(diffSec);
    if (liveCandlesEl) liveCandlesEl.textContent = Number(counts[state.view] || 0).toLocaleString();
    if (progBar) progBar.style.width = `${pct}%`;
    if (progMeta) progMeta.textContent = `${pct}% (${curSec}s / ${totalDur}s)`;

    if (navWidget) navWidget.classList.remove('hidden');
    if (navLabel) navLabel.textContent = `${state.view.toUpperCase()} #${counts[state.view]}`;
    if (navBar) navBar.style.width = `${pct}%`;
    if (navPct) navPct.textContent = `${Math.round(Number(pct))}%`;

    if (mobWidget) mobWidget.classList.remove('hidden');
    if (mobEdge) mobEdge.classList.remove('hidden');
    if (mobLabel) mobLabel.textContent = `${state.view.toUpperCase()} #${counts[state.view]}`;
    if (mobBar) mobBar.style.width = `${pct}%`;
    if (mobPct) mobPct.textContent = `${Math.round(Number(pct))}%`;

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

  async function syncFromServer() {
    try {
      const res = await apiReq('GET');
      if (res && res.success && res.data) {
        const d = res.data;
        const changedCheckIn = state.checkInUnix !== (d.checkin_unix || null);
        state.checkInUnix = d.checkin_unix || null;
        if (d.view && TF_DURATIONS[d.view]) state.view = d.view;
        if (typeof d.bell_enabled === 'boolean') state.bellEnabled = d.bell_enabled;
        if (changedCheckIn && !state.loaded) state.prevCounts = null;
        state.loaded = true;
        renderBellUI();
        renderTfButtons();
        tick();
      }
    } catch (_) {}
  }

  function showFeedback(msg, isError) {
    const el = document.getElementById('bw-save-feedback');
    if (el) {
      el.textContent = msg;
      el.className = `text-[11px] font-semibold ${isError ? 'text-rose-600' : 'text-emerald-700'}`;
      el.classList.remove('hidden');
      clearTimeout(el._t);
      el._t = setTimeout(() => el.classList.add('hidden'), 3500);
    }
    if (window.QuantShared && typeof window.QuantShared.showToast === 'function') {
      window.QuantShared.showToast(msg, !!isError);
    }
  }

  async function withBtnLoader(btn, loadingText, fn) {
    if (!btn) return fn();
    if (btn.disabled) return;
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.classList.add('opacity-70', 'cursor-wait');
    btn.innerHTML = `<span class="inline-flex items-center gap-1.5"><svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg><span>${loadingText}</span></span>`;
    try {
      return await fn();
    } finally {
      btn.disabled = false;
      btn.classList.remove('opacity-70', 'cursor-wait');
      btn.innerHTML = origHtml;
    }
  }

  async function pushToServer(patch, feedbackMsg) {
    try {
      const res = await apiReq('POST', patch);
      if (res && res.success && res.data) {
        state.checkInUnix = res.data.checkin_unix || null;
        state.view = res.data.view || state.view;
        state.bellEnabled = Boolean(res.data.bell_enabled);
        renderBellUI();
        renderTfButtons();
        tick();
        if (feedbackMsg) showFeedback(feedbackMsg, false);
      } else {
        showFeedback((res && res.message) || 'Failed to save Bar Watch state', true);
      }
    } catch (err) {
      showFeedback((err && err.message) || 'Network error saving Bar Watch', true);
    }
  }

  function init() {
    renderBellUI();
    renderTfButtons();
    syncFromServer();

    document.querySelectorAll('#bw-tf-buttons button[data-bw-tf]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const tf = btn.getAttribute('data-bw-tf');
        if (!tf || !TF_DURATIONS[tf]) return;
        state.view = tf;
        renderTfButtons();
        tick();
        pushToServer({ view: tf }, `✓ Switched to ${tf.toUpperCase()} view`);
      });
    });

    const form = document.getElementById('bw-custom-form');
    if (form) {
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        const inp = document.getElementById('bw-custom-time');
        const val = inp ? String(inp.value || '').trim() : '';
        if (!val || !val.includes(':')) {
          showFeedback('Please select a valid BDT time', true);
          return;
        }
        const [hh] = val.split(':').map((x) => parseInt(x, 10));
        if (!Number.isFinite(hh)) return;
        const submitBtn = form.querySelector('button[type="submit"]');
        withBtnLoader(submitBtn, 'Saving…', async () => {
          const targetUnix = alignToBdtHourStart(hh);
          state.checkInUnix = targetUnix;
          state.prevCounts = null;
          tick();
          await pushToServer({ checkin_unix: targetUnix }, `✓ Running from ${fmtBdtTime12(targetUnix)} BDT`);
        });
      });
    }

    const btnNow = document.getElementById('bw-btn-now');
    if (btnNow) {
      btnNow.addEventListener('click', () => {
        withBtnLoader(btnNow, 'Checking in…', async () => {
          const nowSec = Math.floor(Date.now() / 1000);
          const targetUnix = Math.floor(nowSec / 3600) * 3600;
          state.checkInUnix = targetUnix;
          state.prevCounts = null;
          tick();
          await pushToServer({ checkin_unix: targetUnix }, `✓ Checked in · Running from ${fmtBdtTime12(targetUnix)} BDT`);
        });
      });
    }

    const btnClear = document.getElementById('bw-btn-clear');
    if (btnClear) {
      btnClear.addEventListener('click', () => {
        withBtnLoader(btnClear, 'Clearing…', async () => {
          state.checkInUnix = null;
          state.prevCounts = null;
          tick();
          await pushToServer({ checkin_unix: null }, 'Bar Watch cleared');
        });
      });
    }

    const toggleBell = () => {
      state.bellEnabled = !state.bellEnabled;
      renderBellUI();
      pushToServer({ bell_enabled: state.bellEnabled }, state.bellEnabled ? '🔔 Bar Watch 15x Bell: ON' : '🔕 Bar Watch Bell: Muted');
    };

    const btnBell = document.getElementById('bw-btn-bell-toggle');
    if (btnBell) btnBell.addEventListener('click', toggleBell);

    ['bw-nav-bell', 'bw-mob-bell'].forEach((id) => {
      const nb = document.getElementById(id);
      if (nb) nb.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleBell();
      });
    });

    ['bw-nav-jump', 'bw-mob-jump'].forEach((id) => {
      const nj = document.getElementById(id);
      if (nj) nj.addEventListener('click', () => {
        if (window.QuantShared && typeof window.QuantShared.switchToTab === 'function') {
          window.QuantShared.switchToTab('bar-watch');
        } else {
          const sideBtn = document.querySelector('[data-tab="bar-watch"]');
          if (sideBtn) sideBtn.click();
        }
      });
    });

    const btnTestBell = document.getElementById('bw-btn-test-bell');
    if (btnTestBell) btnTestBell.addEventListener('click', () => {
      playBellSound();
      showFeedback('🔔 Playing 15x Bell chime test', false);
    });

    setInterval(tick, 1000);
    setInterval(syncFromServer, 15000);
  }

  document.addEventListener('DOMContentLoaded', init);
})();
