(function () {
  'use strict';

  const st = {
    open: false,
    eventsBound: false,
    filter: 'interested',
    tradingDay: '',
    nextResetUnix: 0,
    clockOffsetSec: 0,
    assets: [],
    viewedIds: new Set(),
    timer: null,
    resetReloadTriggered: false,
  };

  function S() {
    return window.QuantShared || {};
  }

  function esc(v) {
    return S().esc ? S().esc(v) : String(v ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
  }

  function toast(msg, isErr = false) {
    if (S().showToast) S().showToast(msg, isErr);
  }

  function applyStatePayload(data) {
    if (!data || typeof data !== 'object') return;
    st.tradingDay = String(data.trading_day || '');
    st.nextResetUnix = Number(data.next_reset_unix || 0);
    const srvNow = Number(data.server_now_unix || 0);
    if (srvNow > 0) {
      st.clockOffsetSec = srvNow - (Date.now() / 1000);
    }
    st.assets = Array.isArray(data.assets) ? data.assets : [];
    st.resetReloadTriggered = false;
    renderAll();
  }

  async function loadWorkspace(silent = false) {
    if (!S().api) return;
    try {
      const res = await S().api('/manual-workspace');
      if (res && res.data) {
        applyStatePayload(res.data);
      }
    } catch (err) {
      if (!silent) toast(err.message || 'Failed to load Daily Workspace', true);
    }
  }

  function updateCountdown() {
    const el = document.getElementById('mw-reset-countdown');
    if (!el || !st.nextResetUnix) return;
    const nowUnix = Math.floor((Date.now() / 1000) + (st.clockOffsetSec || 0));
    const rem = st.nextResetUnix - nowUnix;
    if (rem <= 0) {
      el.textContent = 'Resetting (3:00 AM BDT)…';
      if (!st.resetReloadTriggered && st.open) {
        st.resetReloadTriggered = true;
        setTimeout(() => loadWorkspace(true), 1200);
      }
      return;
    }
    const h = Math.floor(rem / 3600);
    const m = Math.floor((rem % 3600) / 60);
    const s = rem % 60;
    const pad = (n) => String(n).padStart(2, '0');
    el.textContent = `Resets in ${pad(h)}h ${pad(m)}m ${pad(s)}s (3:00 AM BDT)`;
  }

  function biasBadgeHtml(bias) {
    if (bias === 'up') {
      return '<span class="px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-extrabold text-emerald-700">&#9650; UP</span>';
    }
    if (bias === 'down') {
      return '<span class="px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 font-mono text-[10px] font-extrabold text-rose-700">&#9660; DOWN</span>';
    }
    return '<span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-500">— NEUTRAL</span>';
  }

  function renderFocusSection() {
    const sec = document.getElementById('mw-focus-section');
    const grid = document.getElementById('mw-focus-grid');
    const pill = document.getElementById('mw-focus-pill');
    if (!sec || !grid) return;

    const interested = st.assets.filter((a) => a.daily_status === 'interested');
    // Avoid duplicate cards when already viewing the Interested tab directly
    if (!interested.length || st.filter === 'interested') {
      sec.classList.add('hidden');
      grid.innerHTML = '';
      return;
    }
    sec.classList.remove('hidden');
    if (pill) pill.textContent = `${interested.length} Selected`;

    grid.innerHTML = interested.map((a) => {
      const hasTv = Boolean(a.tv_url);
      return `
        <div class="rounded-lg border border-emerald-200/90 bg-emerald-50/25 p-2.5 flex items-center justify-between gap-2">
          <div class="min-w-0 flex items-center gap-2">
            <strong class="font-mono text-xs font-extrabold text-slate-900 truncate">${esc(a.symbol)}</strong>
            ${biasBadgeHtml(a.bias)}
          </div>
          <div class="flex items-center gap-1 shrink-0">
            <button type="button" data-mw-view-sym="${esc(a.symbol)}" class="px-2 py-1 rounded-md border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-[10.5px] font-bold transition">View Now</button>
            ${hasTv
              ? `<a href="${esc(a.tv_url)}" target="_blank" rel="noopener noreferrer" data-mw-tv="${esc(a.id)}" class="px-2 py-1 rounded-md border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 text-[10.5px] font-bold transition">TV &#8599;</a>`
              : `<button type="button" data-mw-tv-edit="${esc(a.symbol)}" class="px-2 py-1 rounded-md border border-dashed border-sky-300 bg-sky-50/50 hover:bg-sky-100 text-sky-700 text-[10.5px] font-bold transition" title="Add TradingView link">+ TV</button>`}
            <button type="button" data-mw-status-sym="${esc(a.symbol)}" data-mw-status-val="traded" class="px-2 py-1 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-[10.5px] font-bold transition">&#10003; Traded</button>
            <button type="button" data-mw-status-sym="${esc(a.symbol)}" data-mw-status-val="pending" class="px-1.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-slate-500 text-[10.5px] font-bold transition" title="Back to Pending">&times;</button>
          </div>
        </div>
      `;
    }).join('');
  }

  function renderFilterButtons(counts) {
    const activeAllCount = Math.max(0, counts.total - counts.not_interested);
    const labels = {
      interested: `Interested (${counts.interested})`,
      all: `All (${activeAllCount})`,
      pending: `Pending (${counts.pending})`,
      traded: `Traded (${counts.traded})`,
      not_interested: `Not Interested Today (${counts.not_interested})`,
    };
    document.querySelectorAll('.mw-flt-btn').forEach((btn) => {
      const f = btn.getAttribute('data-mw-filter') || 'interested';
      btn.textContent = labels[f] || f;
      if (f === st.filter) {
        btn.className = 'mw-flt-btn px-2.5 py-1 rounded-md text-[11px] font-bold bg-slate-900 text-white transition';
      } else {
        btn.className = 'mw-flt-btn px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:bg-slate-200/70 transition';
      }
    });
  }

  function renderAssetsList() {
    const wrap = document.getElementById('mw-assets-list');
    if (!wrap) return;

    const total = st.assets.length;
    // In "All", exclude "not_interested" assets (show Interested, Pending & Traded only)
    const filtered = st.filter === 'all'
      ? st.assets.filter((a) => a.daily_status !== 'not_interested')
      : st.assets.filter((a) => a.daily_status === st.filter);

    if (!total) {
      wrap.innerHTML = `
        <div class="p-8 text-center space-y-2.5">
          <div class="text-xs font-bold text-slate-600">No assets in Manual Trade watchlist yet</div>
          <p class="text-[11px] text-slate-400">Assets added inside <strong>Manual Trade</strong> automatically sync here. Add your symbols there, then attach TradingView links &amp; Bias here.</p>
          <button type="button" data-mw-open-manual="1" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">Open Manual Trade &rarr;</button>
        </div>
      `;
      return;
    }

    if (!filtered.length) {
      const activeCnt = st.assets.filter((a) => a.daily_status !== 'not_interested').length;
      if (st.filter === 'interested' && activeCnt > 0) {
        wrap.innerHTML = `
          <div class="p-7 text-center space-y-2.5">
            <div class="text-xs font-bold text-slate-600">No assets marked Interested yet today</div>
            <button type="button" data-mw-filter="all" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">View All Active Assets (${activeCnt}) &rarr;</button>
          </div>
        `;
      } else {
        wrap.innerHTML = `<div class="p-6 text-center text-xs text-slate-400 font-mono">No assets in this filter.</div>`;
      }
      return;
    }

    // Order in "All" view: Interested & Pending first, Traded next
    const orderRank = { interested: 0, pending: 1, traded: 2, not_interested: 3 };
    const sorted = st.filter === 'all'
      ? [...filtered].sort((a, b) => (orderRank[a.daily_status] ?? 9) - (orderRank[b.daily_status] ?? 9))
      : filtered;

    wrap.innerHTML = sorted.map((a) => {
      const ds = a.daily_status || 'pending';
      const isNot = ds === 'not_interested';
      const isInt = ds === 'interested';
      const isTrd = ds === 'traded';
      const viewed = st.viewedIds.has(a.id);

      const biasBtn = (val, label, activeCls) => {
        const active = a.bias === val;
        return `<button type="button" data-mw-bias-sym="${esc(a.symbol)}" data-mw-bias-val="${val}" class="px-2 py-1 rounded text-[10px] font-mono font-bold transition ${
          active ? activeCls : 'bg-white text-slate-500 hover:bg-slate-100 border border-slate-200'
        }">${label}</button>`;
      };

      const statusBtn = (val, label, activeCls) => {
        const active = ds === val;
        // Clicking an already-active daily status toggles back to pending
        const nextVal = active ? 'pending' : val;
        return `<button type="button" data-mw-status-sym="${esc(a.symbol)}" data-mw-status-val="${nextVal}" class="px-2.5 py-1 rounded-md text-[10.5px] font-bold transition ${
          active ? activeCls : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'
        }">${label}</button>`;
      };

      const rowBg = isInt
        ? 'bg-emerald-50/30'
        : (isTrd ? 'bg-indigo-50/25' : (isNot ? 'bg-slate-50/70 opacity-65 hover:opacity-100' : 'bg-white'));

      return `
        <div class="px-3.5 py-2.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5 transition ${rowBg}">
          <!-- Asset, Manual Chart & TradingView Link -->
          <div class="flex items-center justify-between lg:justify-start gap-2 min-w-0 lg:w-80 shrink-0">
            <div class="flex items-center gap-1.5 min-w-0">
              <strong class="font-mono text-xs sm:text-sm font-extrabold text-slate-900 truncate">${esc(a.symbol)}</strong>
              ${viewed ? '<span class="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-[9px] font-mono font-bold text-sky-700">Viewed</span>' : ''}
            </div>
            <div class="flex items-center gap-1 shrink-0">
              <button type="button" data-mw-view-sym="${esc(a.symbol)}" class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-[10.5px] font-bold transition" title="Open ${esc(a.symbol)} in Manual Trade chart">View Now</button>
              ${a.tv_url
                ? `<a href="${esc(a.tv_url)}" target="_blank" rel="noopener noreferrer" data-mw-tv="${esc(a.id)}" class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 text-[10.5px] font-bold transition">TV &#8599;</a>
                   <button type="button" data-mw-tv-edit="${esc(a.symbol)}" class="px-1.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-slate-500 text-[10px] font-bold transition" title="Edit TradingView link">&#9998;</button>`
                : `<button type="button" data-mw-tv-edit="${esc(a.symbol)}" class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-dashed border-sky-300 bg-sky-50/50 hover:bg-sky-100 text-sky-700 text-[10.5px] font-bold transition" title="Add TradingView chart link">+ TV Link</button>`}
            </div>
          </div>

          <!-- Persistent Bias (Never resets at 3 AM) -->
          <div class="flex items-center gap-1.5 shrink-0">
            <span class="text-[9.5px] font-mono uppercase font-bold text-slate-400 mr-0.5">Bias:</span>
            ${biasBtn('up', '&#9650; UP', 'bg-emerald-600 text-white border border-emerald-600 shadow-xs')}
            ${biasBtn('down', '&#9660; DOWN', 'bg-rose-600 text-white border border-rose-600 shadow-xs')}
            ${biasBtn('neutral', '—', 'bg-slate-700 text-white border border-slate-700')}
          </div>

          <!-- Today's Status (Resets 3 AM BDT) -->
          <div class="flex flex-wrap items-center justify-start lg:justify-end gap-1 flex-1">
            ${statusBtn('interested', 'Interested', 'bg-emerald-600 text-white border border-emerald-600 shadow-xs')}
            ${statusBtn('traded', 'Traded', 'bg-indigo-600 text-white border border-indigo-600 shadow-xs')}
            ${statusBtn('not_interested', 'Not Interested Today', 'bg-slate-700 text-white border border-slate-700 shadow-xs')}
          </div>
        </div>
      `;
    }).join('');
  }

  function renderAll() {
    const counts = { total: st.assets.length, pending: 0, interested: 0, traded: 0, not_interested: 0 };
    st.assets.forEach((a) => {
      const k = a.daily_status || 'pending';
      if (Object.prototype.hasOwnProperty.call(counts, k)) counts[k] += 1;
      else counts.pending += 1;
    });
    const reviewed = counts.total - counts.pending;
    const pct = counts.total > 0 ? Math.round((reviewed / counts.total) * 100) : 0;

    const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v); };
    setTxt('mw-trading-day', st.tradingDay ? `Day ${st.tradingDay}` : 'Day —');
    setTxt('mw-progress-label', `Reviewed Today: ${reviewed} / ${counts.total} (${pct}%)`);
    setTxt('mw-cnt-interested', counts.interested);
    setTxt('mw-cnt-traded', counts.traded);
    setTxt('mw-cnt-not', counts.not_interested);
    setTxt('mw-cnt-pending', counts.pending);
    setTxt('mw-total-pill', `${counts.total} Asset${counts.total === 1 ? '' : 's'}`);
    const bar = document.getElementById('mw-progress-bar');
    if (bar) bar.style.width = `${pct}%`;

    updateCountdown();
    renderFocusSection();
    renderFilterButtons(counts);
    renderAssetsList();
  }

  function openTvForm(asset) {
    const form = document.getElementById('form-mw-asset');
    if (!form || !asset) return;
    form.classList.remove('hidden');
    document.getElementById('mw-form-symbol').value = asset.symbol;
    const lbl = document.getElementById('mw-form-symbol-lbl');
    if (lbl) lbl.textContent = asset.symbol;
    const tvInp = document.getElementById('mw-form-tv');
    if (tvInp) tvInp.value = asset.tv_url || '';
    const clearBtn = document.getElementById('btn-mw-clear-tv');
    if (clearBtn) clearBtn.classList.toggle('hidden', !asset.tv_url);
    const saveBtn = document.getElementById('btn-mw-save');
    if (saveBtn) saveBtn.textContent = asset.tv_url ? 'Update Link' : 'Save Link';
    try { form.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (_) {}
    if (tvInp) tvInp.focus();
  }

  function closeTvForm() {
    const form = document.getElementById('form-mw-asset');
    if (form) form.classList.add('hidden');
    const symInp = document.getElementById('mw-form-symbol');
    if (symInp) symInp.value = '';
    const tvInp = document.getElementById('mw-form-tv');
    if (tvInp) tvInp.value = '';
    const clearBtn = document.getElementById('btn-mw-clear-tv');
    if (clearBtn) clearBtn.classList.add('hidden');
  }

  async function saveTvLink(symbol, tvUrl, btn) {
    if (!S().api || !symbol) return;
    const origText = btn ? btn.textContent : '';
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Saving…';
    }
    try {
      const res = await S().api('/manual-workspace/asset', {
        method: 'POST',
        body: { symbol, tv_url: tvUrl },
      });
      if (res && res.data) {
        applyStatePayload(res.data);
        closeTvForm();
        toast(res.message || (tvUrl ? `${symbol} TradingView link saved` : `${symbol} TradingView link cleared`));
      }
    } catch (err) {
      toast(err.message || 'Failed to save TradingView link', true);
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = origText;
      }
    }
  }

  async function saveStatusPatch(symbol, patch, btn) {
    if (!S().api || !symbol) return;
    if (btn) btn.disabled = true;
    try {
      const res = await S().api('/manual-workspace/status', {
        method: 'POST',
        body: Object.assign({ symbol }, patch),
      });
      if (res && res.data) applyStatePayload(res.data);
    } catch (err) {
      toast(err.message || 'Failed to update status', true);
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  function bindEvents() {
    if (st.eventsBound) return;
    st.eventsBound = true;

    const root = document.getElementById('tab-manual-workspace');
    if (!root) return;

    const refreshBtn = document.getElementById('btn-mw-refresh');
    if (refreshBtn) {
      refreshBtn.addEventListener('click', async () => {
        refreshBtn.disabled = true;
        refreshBtn.textContent = 'Syncing…';
        try {
          await loadWorkspace(false);
          toast('Synced with Manual Trade watchlist');
        } finally {
          refreshBtn.disabled = false;
          refreshBtn.textContent = 'Refresh';
        }
      });
    }

    const manageBtn = document.getElementById('btn-mw-manage-assets');
    if (manageBtn) {
      manageBtn.addEventListener('click', () => {
        if (S().switchToTab) S().switchToTab('manual-trade');
      });
    }

    const cancelBtn = document.getElementById('btn-mw-cancel');
    if (cancelBtn) cancelBtn.addEventListener('click', closeTvForm);

    const clearBtn = document.getElementById('btn-mw-clear-tv');
    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        const symbol = (document.getElementById('mw-form-symbol').value || '').trim();
        if (!symbol) return;
        saveTvLink(symbol, '', clearBtn);
      });
    }

    const form = document.getElementById('form-mw-asset');
    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const saveBtn = document.getElementById('btn-mw-save');
        const symbol = (document.getElementById('mw-form-symbol').value || '').trim();
        const tvUrl = (document.getElementById('mw-form-tv').value || '').trim();
        if (!symbol) return;
        await saveTvLink(symbol, tvUrl, saveBtn);
      });
    }

    const resetBtn = document.getElementById('btn-mw-reset-today');
    if (resetBtn) {
      resetBtn.addEventListener('click', async () => {
        if (!window.confirm("Reset today's daily statuses to Pending? (Your Bias UP/DOWN & TradingView links will stay saved)")) return;
        resetBtn.disabled = true;
        try {
          const res = await S().api('/manual-workspace/reset-today', { method: 'POST', body: {} });
          if (res && res.data) {
            st.viewedIds.clear();
            applyStatePayload(res.data);
            toast("Today's statuses reset (Bias & TV links preserved)");
          }
        } catch (err) {
          toast(err.message || 'Reset failed', true);
        } finally {
          resetBtn.disabled = false;
        }
      });
    }

    root.addEventListener('click', (e) => {
      const fltBtn = e.target.closest('[data-mw-filter]');
      if (fltBtn) {
        st.filter = fltBtn.getAttribute('data-mw-filter') || 'interested';
        renderAll();
        return;
      }

      const openManBtn = e.target.closest('[data-mw-open-manual]');
      if (openManBtn) {
        if (S().switchToTab) S().switchToTab('manual-trade');
        return;
      }

      const viewBtn = e.target.closest('[data-mw-view-sym]');
      if (viewBtn) {
        const sym = viewBtn.getAttribute('data-mw-view-sym') || '';
        if (window.ManualTradeUI && typeof window.ManualTradeUI.openSymbol === 'function') {
          window.ManualTradeUI.openSymbol(sym);
        } else if (S().switchToTab) {
          S().switchToTab('manual-trade');
        }
        return;
      }

      const tvLink = e.target.closest('[data-mw-tv]');
      if (tvLink) {
        const aid = tvLink.getAttribute('data-mw-tv');
        if (aid) {
          st.viewedIds.add(aid);
          setTimeout(renderAssetsList, 150);
        }
        return;
      }

      const tvEditBtn = e.target.closest('[data-mw-tv-edit]');
      if (tvEditBtn) {
        const sym = (tvEditBtn.getAttribute('data-mw-tv-edit') || '').toUpperCase();
        const item = st.assets.find((a) => String(a.symbol || '').toUpperCase() === sym);
        if (item) openTvForm(item);
        return;
      }

      const biasBtn = e.target.closest('[data-mw-bias-sym]');
      if (biasBtn) {
        const sym = biasBtn.getAttribute('data-mw-bias-sym');
        const bias = biasBtn.getAttribute('data-mw-bias-val');
        if (sym && bias) saveStatusPatch(sym, { bias }, biasBtn);
        return;
      }

      const statusBtn = e.target.closest('[data-mw-status-sym]');
      if (statusBtn) {
        const sym = statusBtn.getAttribute('data-mw-status-sym');
        const daily_status = statusBtn.getAttribute('data-mw-status-val');
        if (sym && daily_status) saveStatusPatch(sym, { daily_status }, statusBtn);
      }
    });
  }

  window.ManualWorkspaceUI = {
    onOpen() {
      st.open = true;
      bindEvents();
      loadWorkspace(false);
      clearInterval(st.timer);
      st.timer = setInterval(updateCountdown, 1000);
    },
    onLeave() {
      st.open = false;
      clearInterval(st.timer);
      st.timer = null;
    },
  };
})();
