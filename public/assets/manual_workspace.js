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
              : ''}
            <button type="button" data-mw-status-id="${esc(a.id)}" data-mw-status-val="traded" class="px-2 py-1 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-[10.5px] font-bold transition">&#10003; Traded</button>
            <button type="button" data-mw-status-id="${esc(a.id)}" data-mw-status-val="pending" class="px-1.5 py-1 rounded-md border border-slate-200 bg-white hover:bg-slate-100 text-slate-500 text-[10.5px] font-bold transition" title="Back to Pending">&times;</button>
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
        <div class="p-8 text-center space-y-2">
          <div class="text-xs font-bold text-slate-600">No assets added yet</div>
          <p class="text-[11px] text-slate-400">Click <strong>+ Add Asset</strong> above to add your assets with TradingView links and persistent Bias.</p>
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

    // Order in "All" view: Pending & Interested first, Traded next, Not Interested dimmed at bottom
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
        return `<button type="button" data-mw-bias-id="${esc(a.id)}" data-mw-bias-val="${val}" class="px-2 py-1 rounded text-[10px] font-mono font-bold transition ${
          active ? activeCls : 'bg-white text-slate-500 hover:bg-slate-100 border border-slate-200'
        }">${label}</button>`;
      };

      const statusBtn = (val, label, activeCls) => {
        const active = ds === val;
        // Clicking an already-active daily status toggles back to pending
        const nextVal = active ? 'pending' : val;
        return `<button type="button" data-mw-status-id="${esc(a.id)}" data-mw-status-val="${nextVal}" class="px-2.5 py-1 rounded-md text-[10.5px] font-bold transition ${
          active ? activeCls : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200'
        }">${label}</button>`;
      };

      const rowBg = isInt
        ? 'bg-emerald-50/30'
        : (isTrd ? 'bg-indigo-50/25' : (isNot ? 'bg-slate-50/70 opacity-65 hover:opacity-100' : 'bg-white'));

      return `
        <div class="px-3.5 py-2.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5 transition ${rowBg}">
          <!-- Asset, Manual Chart & TradingView Link -->
          <div class="flex items-center justify-between lg:justify-start gap-2 min-w-0 lg:w-72 shrink-0">
            <div class="flex items-center gap-1.5 min-w-0">
              <strong class="font-mono text-xs sm:text-sm font-extrabold text-slate-900 truncate">${esc(a.symbol)}</strong>
              ${viewed ? '<span class="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-[9px] font-mono font-bold text-sky-700">Viewed</span>' : ''}
            </div>
            <div class="flex items-center gap-1 shrink-0">
              <button type="button" data-mw-view-sym="${esc(a.symbol)}" class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-[10.5px] font-bold transition" title="Open ${esc(a.symbol)} in Manual Trade chart">View Now</button>
              ${a.tv_url
                ? `<a href="${esc(a.tv_url)}" target="_blank" rel="noopener noreferrer" data-mw-tv="${esc(a.id)}" class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 text-[10.5px] font-bold transition">TV &#8599;</a>`
                : ''}
            </div>
          </div>

          <!-- Persistent Bias (Never resets at 3 AM) -->
          <div class="flex items-center gap-1.5 shrink-0">
            <span class="text-[9.5px] font-mono uppercase font-bold text-slate-400 mr-0.5">Bias:</span>
            ${biasBtn('up', '&#9650; UP', 'bg-emerald-600 text-white border border-emerald-600 shadow-xs')}
            ${biasBtn('down', '&#9660; DOWN', 'bg-rose-600 text-white border border-rose-600 shadow-xs')}
            ${biasBtn('neutral', '—', 'bg-slate-700 text-white border border-slate-700')}
          </div>

          <!-- Today's Status (Resets 3 AM BDT) + Edit/Delete -->
          <div class="flex flex-wrap items-center justify-between lg:justify-end gap-1.5 flex-1">
            <div class="flex flex-wrap items-center gap-1">
              ${statusBtn('interested', 'Interested', 'bg-emerald-600 text-white border border-emerald-600 shadow-xs')}
              ${statusBtn('traded', 'Traded', 'bg-indigo-600 text-white border border-indigo-600 shadow-xs')}
              ${statusBtn('not_interested', 'Not Interested Today', 'bg-slate-700 text-white border border-slate-700 shadow-xs')}
            </div>
            <div class="flex items-center gap-1 ml-1 shrink-0">
              <button type="button" data-mw-edit="${esc(a.id)}" class="px-2 py-1 rounded border border-slate-200 bg-white hover:bg-slate-100 text-[10px] font-semibold text-slate-600 transition" title="Edit asset & TradingView link">Edit</button>
              <button type="button" data-mw-del="${esc(a.id)}" class="px-2 py-1 rounded border border-rose-200 bg-white hover:bg-rose-50 text-[10px] font-semibold text-rose-600 transition" title="Remove asset">&times;</button>
            </div>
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

  function openForm(asset = null) {
    const form = document.getElementById('form-mw-asset');
    if (!form) return;
    form.classList.remove('hidden');
    document.getElementById('mw-form-id').value = asset ? asset.id : '';
    document.getElementById('mw-form-symbol').value = asset ? asset.symbol : '';
    document.getElementById('mw-form-tv').value = asset ? (asset.tv_url || '') : '';
    document.getElementById('mw-form-bias').value = asset ? (asset.bias || 'neutral') : 'neutral';
    document.getElementById('btn-mw-save').textContent = asset ? 'Update' : 'Save';
    document.getElementById('mw-form-symbol').focus();
  }

  function closeForm() {
    const form = document.getElementById('form-mw-asset');
    if (form) form.classList.add('hidden');
    document.getElementById('mw-form-id').value = '';
    document.getElementById('mw-form-symbol').value = '';
    document.getElementById('mw-form-tv').value = '';
    document.getElementById('mw-form-bias').value = 'neutral';
  }

  async function saveStatusPatch(id, patch, btn) {
    if (!S().api) return;
    if (btn) btn.disabled = true;
    try {
      const res = await S().api('/manual-workspace/status', {
        method: 'POST',
        body: Object.assign({ id }, patch),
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

    const addBtn = document.getElementById('btn-mw-toggle-add');
    if (addBtn) {
      addBtn.addEventListener('click', () => {
        const form = document.getElementById('form-mw-asset');
        if (form && !form.classList.contains('hidden') && !document.getElementById('mw-form-id').value) {
          closeForm();
        } else {
          openForm(null);
        }
      });
    }

    const cancelBtn = document.getElementById('btn-mw-cancel');
    if (cancelBtn) cancelBtn.addEventListener('click', closeForm);

    const form = document.getElementById('form-mw-asset');
    if (form) {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const saveBtn = document.getElementById('btn-mw-save');
        const id = document.getElementById('mw-form-id').value.trim();
        const symbol = document.getElementById('mw-form-symbol').value.trim().toUpperCase();
        const tv_url = document.getElementById('mw-form-tv').value.trim();
        const bias = document.getElementById('mw-form-bias').value;
        if (!symbol) return;

        if (saveBtn) {
          saveBtn.disabled = true;
          saveBtn.textContent = 'Saving…';
        }
        try {
          const res = await S().api('/manual-workspace/asset', {
            method: 'POST',
            body: { id, symbol, tv_url, bias },
          });
          if (res && res.data) {
            applyStatePayload(res.data);
            closeForm();
            toast(res.message || `${symbol} saved`);
          }
        } catch (err) {
          toast(err.message || 'Failed to save asset', true);
        } finally {
          if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.textContent = id ? 'Update' : 'Save';
          }
        }
      });
    }

    const resetBtn = document.getElementById('btn-mw-reset-today');
    if (resetBtn) {
      resetBtn.addEventListener('click', async () => {
        if (!window.confirm("Reset today's daily statuses to Pending? (Your Bias UP/DOWN will stay saved)")) return;
        resetBtn.disabled = true;
        try {
          const res = await S().api('/manual-workspace/reset-today', { method: 'POST', body: {} });
          if (res && res.data) {
            st.viewedIds.clear();
            applyStatePayload(res.data);
            toast("Today's statuses reset (Bias preserved)");
          }
        } catch (err) {
          toast(err.message || 'Reset failed', true);
        } finally {
          resetBtn.disabled = false;
        }
      });
    }

    root.addEventListener('click', async (e) => {
      const fltBtn = e.target.closest('[data-mw-filter]');
      if (fltBtn) {
        st.filter = fltBtn.getAttribute('data-mw-filter') || 'all';
        renderAll();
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

      const biasBtn = e.target.closest('[data-mw-bias-id]');
      if (biasBtn) {
        const id = biasBtn.getAttribute('data-mw-bias-id');
        const bias = biasBtn.getAttribute('data-mw-bias-val');
        if (id && bias) saveStatusPatch(id, { bias }, biasBtn);
        return;
      }

      const statusBtn = e.target.closest('[data-mw-status-id]');
      if (statusBtn) {
        const id = statusBtn.getAttribute('data-mw-status-id');
        const daily_status = statusBtn.getAttribute('data-mw-status-val');
        if (id && daily_status) saveStatusPatch(id, { daily_status }, statusBtn);
        return;
      }

      const editBtn = e.target.closest('[data-mw-edit]');
      if (editBtn) {
        const id = editBtn.getAttribute('data-mw-edit');
        const item = st.assets.find((a) => a.id === id);
        if (item) openForm(item);
        return;
      }

      const delBtn = e.target.closest('[data-mw-del]');
      if (delBtn) {
        const id = delBtn.getAttribute('data-mw-del');
        const item = st.assets.find((a) => a.id === id);
        if (!item) return;
        if (!window.confirm(`Remove ${item.symbol} from Daily Workspace?`)) return;
        delBtn.disabled = true;
        try {
          const res = await S().api('/manual-workspace/delete', { method: 'POST', body: { id } });
          if (res && res.data) {
            applyStatePayload(res.data);
            toast(`${item.symbol} removed`);
          }
        } catch (err) {
          toast(err.message || 'Delete failed', true);
          delBtn.disabled = false;
        }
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
