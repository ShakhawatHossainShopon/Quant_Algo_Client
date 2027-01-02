(function () {
  'use strict';

  const ui = {
    open: false,
    loading: false,
    apiData: null,        // Full response data from GET /api/manual-trade/snapshot
    snapshot: null,       // manual_desk_live object
    focusedRole: 'main',  // 'main' | 'mss' | 'htf' | 'bias' (always defaults to Main)
    pendingSwitch: null,  // { symbol, mode, expiresAt, seq }
    switchSeq: 0,
    paneCache: {},        // key "SYM|mode" -> { timeframes, bias_state, panes, symbol_spec }
    blotterTab: 'open',   // 'open' | 'equity' | 'risk' | 'drawdown' | 'history' | 'logs'
    analyticsAssetFilter: 'ALL',

    // EA v4.10 controls state
    orderMode: 'instant', // 'instant' | 'pending'
    pendingKind: 'LIMIT', // 'LIMIT' | 'STOP'
    side: 'BUY',          // 'BUY' | 'SELL'
    rrRatio: 2.0,
    rrOverridden: false,
    lastSyncedDefaultRr: null,
    tapMode: null,        // null | 'sl' | 'entry'
    linesVisible: true,   // BTN_LINES ON/OFF
    slTpLocked: true,     // SL & TP lines locked by default to prevent accidental drags during analysis
    fullscreen: false,
    fsAssetsOpen: false,
    splitMtf: false,
    drawerOpen: false,
    layersOpen: false,
    mobileDockOpen: true,
    trailDrawerOpen: false,
    selectedTicket: null,
    activeNCandle: null,  // 1 | 2 | 3 | 5 | 10 | null
    swingIndex: 1,        // 1..5 structural swing snap index

    // Chart handles & price lines
    primaryHandle: null,
    rsiHandle: null,
    macdHandle: null,
    adxHandle: null,
    rsiExpanded: false,
    macdExpanded: false,
    adxExpanded: false,
    sideHandles: {},
    sideOrderKey: '',
    lastChartKey: '',
    previewLines: { entry: null, sl: null, tp: null },
    positionLines: { entry: null, sl: null, tp: null, ticket: null, kind: null },
    poiDraft: null,       // { symbol, direction, price, mssTf } | null
    dzDraft: null,        // { triggerId, symbol, direction, price } | null
    mssDraft: null,       // { triggerId, symbol, direction, price } | null (Manual MSS override on POI)
    poiLines: { draft: null, dzDraft: null, mssDraft: null, armed: [] },
    poiLocked: (function () {
      try {
        const raw = localStorage.getItem('quant_mt_poi_ui_v1');
        if (raw) {
          const p = JSON.parse(raw);
          if (typeof p.poiLocked === 'boolean') return p.poiLocked;
        }
      } catch (_) {}
      return true;
    })(),
    poiVisible: (function () {
      try {
        const raw = localStorage.getItem('quant_mt_poi_ui_v1');
        if (raw) {
          const p = JSON.parse(raw);
          if (typeof p.poiVisible === 'boolean') return p.poiVisible;
        }
      } catch (_) {}
      return true;
    })(),
    radarHistoryOpen: false,
    filters: (function () {
      const def = { showMs: false, showHhLl: false, showInternalMs: false, showInternalHhLl: false, showMssFvg: false, showBsl: false, showSsl: false, showBias: false, showTrades: true, showKillZones: false, showSupertrend: false, showRsi: false, showMacd: false, showAdx: false, showEstSl: true };
      try {
        const raw = localStorage.getItem('quant_mt_filters_v7');
        if (raw) return { ...def, ...JSON.parse(raw) };
      } catch (_) {}
      return def;
    })(),
    indCfg: (function () {
      const def = { stPeriod: 10, stMult: 3.0, rsiPeriod: 14, rsiLow: 40, rsiHigh: 60, macdFast: 12, macdSlow: 26, macdSig: 9, adxPeriod: 14, adxLevel: 25 };
      try {
        const raw = localStorage.getItem('quant_mt_ind_cfg_v1');
        if (raw) return { ...def, ...JSON.parse(raw) };
      } catch (_) {}
      return def;
    })(),

    // Interactive chart line drag state
    drag: null,           // { target, currentPrice, moved, pointerId }
    suppressClickUntil: 0,
  };

  function S() {
    return window.QuantShared || {};
  }
  function LTC() {
    return window.LiveTrackingChart || {};
  }

  function fmtNum(v, digits = 2) {
    if (v === null || v === undefined || v === '' || !Number.isFinite(Number(v))) return '—';
    return Number(v).toLocaleString('en-US', { minimumFractionDigits: digits, maximumFractionDigits: digits });
  }

  function fmtUsd(v) {
    if (v === null || v === undefined || !Number.isFinite(Number(v))) return '—';
    const n = Number(v);
    return `${n < 0 ? '-' : ''}$${Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function fmtPxClean(v) {
    if (v === null || v === undefined || v === '' || Number(v) === 0 || !Number.isFinite(Number(v))) return '—';
    return String(Number(Number(v).toFixed(6)));
  }

  function fmtSignedUsd(v) {
    if (v === null || v === undefined || !Number.isFinite(Number(v))) return '—';
    const n = Number(v);
    return `${n >= 0 ? '+' : '-'}$${Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function getDigits() {
    const spec = ui.snapshot && ui.snapshot.symbol_spec;
    return spec && Number.isFinite(Number(spec.digits)) ? Number(spec.digits) : 2;
  }

  function roundPx(val, digits) {
    const d = digits !== undefined ? digits : getDigits();
    return Number(Number(val).toFixed(d));
  }

  function getActiveOrderType() {
    if (ui.orderMode === 'instant') return ui.side;
    return `${ui.side}_${ui.pendingKind}`;
  }

  function syncRrButtons(val) {
    const num = Number(val);
    document.querySelectorAll('#tab-manual-trade .mt-rr-btn').forEach((b) => {
      const btnVal = parseFloat(b.dataset.mtRr);
      const act = Number.isFinite(num) && Number.isFinite(btnVal) && Math.abs(btnVal - num) < 1e-6;
      b.className = act
        ? 'mt-rr-btn mt-touch-btn h-7 rounded border border-indigo-500 bg-indigo-50 text-[10px] font-mono font-bold text-indigo-800'
        : 'mt-rr-btn mt-touch-btn h-7 rounded border border-slate-300 bg-white text-[10px] font-mono font-bold text-slate-700';
    });
  }

  function syncDefaultRr(newRr, force = false) {
    const val = Number(newRr);
    if (!Number.isFinite(val) || val <= 0) return;
    const serverChanged = ui.lastSyncedDefaultRr !== null && Math.abs(ui.lastSyncedDefaultRr - val) > 1e-6;
    if (force || !ui.rrOverridden || serverChanged) {
      ui.rrRatio = val;
      ui.lastSyncedDefaultRr = val;
      if (force || serverChanged) ui.rrOverridden = false;
      const rrEl = document.getElementById('mt-input-rr');
      if (rrEl) rrEl.value = String(val);
      syncRrButtons(val);
    }
  }

  function cacheKey(sym, mode) {
    return `${String(sym || '').toUpperCase()}|${String(mode || 'intraday').toLowerCase()}`;
  }

  const MODE_TF_DESC = {
    swing: 'MN1 · 1D · 1H · 15M',
    intraday: '1W · 4H · 15M · 3M',
    scalp: '1D · 1H · 5M · 1M',
    custom: '1H · 30M · 15M · 5M',
  };

  function setSwitchSpinner(visible) {
    const el = document.getElementById('mt-switch-spinner');
    if (el) el.classList.toggle('hidden', !visible);
  }

  function setChartLoader(visible, title, sub) {
    const el = document.getElementById('mt-chart-loader');
    const tEl = document.getElementById('mt-chart-loader-title');
    const sEl = document.getElementById('mt-chart-loader-sub');
    if (tEl && title) tEl.textContent = title;
    if (sEl && sub) sEl.textContent = sub;
    if (el) el.classList.toggle('hidden', !visible);
  }

  function setSplitMtf(enabled, persist = true) {
    ui.splitMtf = Boolean(enabled);
    if (persist) {
      try { localStorage.setItem('quant_mt_split_v1', ui.splitMtf ? '1' : '0'); } catch (_) {}
    }
    const card = document.getElementById('mt-workspace-card');
    if (card) card.classList.toggle('mt-split-open', ui.splitMtf);
    const btn = document.getElementById('btn-mt-toggle-split');
    if (btn) {
      btn.className = ui.splitMtf
        ? 'mt-desktop-only-btn mt-touch-btn h-7 px-2 items-center gap-1 rounded border border-indigo-500 bg-indigo-50 text-indigo-700 font-bold'
        : 'mt-desktop-only-btn mt-touch-btn h-7 px-2 items-center gap-1 rounded border border-slate-200 bg-white hover:bg-slate-100 font-bold text-slate-700';
      btn.textContent = ui.splitMtf ? '⊞ Split ON' : '⊞ Split';
    }
    if (!ui.splitMtf) {
      Object.keys(ui.sideHandles).forEach((k) => LTC().destroyChartHandle(ui.sideHandles[k]));
      ui.sideHandles = {};
      ui.sideOrderKey = '';
    }
    requestAnimationFrame(() => {
      if (ui.primaryHandle && ui.primaryHandle.container && ui.primaryHandle.container.clientWidth > 50) {
        ui.primaryHandle.chart.applyOptions({
          width: ui.primaryHandle.container.clientWidth,
          height: ui.primaryHandle.container.clientHeight || 515,
        });
        ui.primaryHandle.requestRepaint();
      }
      if (ui.splitMtf && ui.snapshot) {
        renderDesktopSideRail(ui.snapshot, {
          showMs: ui.filters.showMs,
          showHhLl: ui.filters.showHhLl,
          showInternalMs: ui.filters.showInternalMs,
          showInternalHhLl: ui.filters.showInternalHhLl,
          showMssFvg: ui.filters.showMssFvg,
          showBsl: ui.filters.showBsl,
          showSsl: ui.filters.showSsl,
          showStrat: false,
          showD1: ui.filters.showBias,
        }, false);
      }
    });
  }

  function cacheSnapshotPanes(snap) {
    if (!snap || !snap.active_symbol || !snap.active_mode || !snap.panes) return;
    const key = cacheKey(snap.active_symbol, snap.active_mode);
    ui.paneCache[key] = {
      timeframes: snap.timeframes,
      bias_state: snap.bias_state,
      panes: snap.panes,
      symbol_spec: snap.symbol_spec,
    };
  }

  function applyIncomingSnapshot(snap, fromCommandDone = false, cmdSeq = null) {
    if (!snap || typeof snap !== 'object') return;
    cacheSnapshotPanes(snap);

    if (ui.pendingSwitch) {
      // If a newer switch was started after this command, ignore older command responses
      if (cmdSeq !== null && cmdSeq < ui.switchSeq) {
        return;
      }
      const wantSym = String(ui.pendingSwitch.symbol || '').toUpperCase();
      const wantMode = String(ui.pendingSwitch.mode || '').toLowerCase();
      const gotSym = String(snap.active_symbol || '').toUpperCase();
      const gotMode = String(snap.active_mode || '').toLowerCase();
      const matches = (gotSym === wantSym && gotMode === wantMode);

      if (!fromCommandDone && !matches && Date.now() < ui.pendingSwitch.expiresAt) {
        if (ui.snapshot && snap.desk_summary) {
          ui.snapshot = { ...ui.snapshot, desk_summary: snap.desk_summary };
          renderTopStrip();
          renderTrailPanel();
          renderBlotter();
        }
        return;
      }
      if (matches || fromCommandDone || Date.now() >= ui.pendingSwitch.expiresAt) {
        ui.pendingSwitch = null;
        setSwitchSpinner(false);
        setChartLoader(false);
      }
    } else {
      setChartLoader(false);
    }

    ui.snapshot = snap;
    renderAll();
  }

  // ---------- API Fetch & Fast 300ms Command Polling ----------
  async function fetchSnapshot() {
    if (ui.loading || !S().api) return;
    ui.loading = true;
    try {
      const res = await S().api('/manual-trade/snapshot');
      if (res && res.success && res.data) {
        ui.apiData = res.data;
        if (res.data.snapshot) {
          applyIncomingSnapshot(res.data.snapshot, false);
        } else {
          renderAll();
        }
      }
    } catch (err) {
      console.error('ManualTrade snapshot fetch error:', err);
    } finally {
      ui.loading = false;
    }
  }

  const MT_SPINNER_SVG = '<svg class="inline-block w-3 h-3 mr-1 animate-spin align-text-bottom shrink-0" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>';
  let _mtBusyCount = 0;

  function _mtEsc(v) {
    return (S().esc ? S().esc(v) : String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'));
  }

  function _actionBusyText(action, custom) {
    if (custom) return custom;
    switch (String(action || '').toUpperCase()) {
      case 'ARM_MSS_TRIGGER': return 'Arming…';
      case 'CANCEL_MSS_TRIGGER': return 'Disarming…';
      case 'UPDATE_MSS_TRIGGER': return 'Updating…';
      case 'CLOSE_POSITION': return 'Closing…';
      case 'CANCEL_ORDER': return 'Canceling…';
      case 'MOVE_BREAKEVEN': return 'Moving BE…';
      case 'TRAIL_TP': return 'Trailing…';
      case 'UNDO_TRAIL': return 'Undoing…';
      case 'MODIFY_SL_TP': return 'Saving…';
      case 'OPEN_TRADE': return 'Placing…';
      default: return 'Working…';
    }
  }

  function _setCmdBusyPill(show, label) {
    try {
      let pill = document.getElementById('mt-cmd-busy-pill');
      if (show) {
        _mtBusyCount += 1;
        if (!pill) {
          pill = document.createElement('div');
          pill.id = 'mt-cmd-busy-pill';
          pill.className = 'fixed top-3 left-1/2 -translate-x-1/2 z-[9999] pointer-events-none flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-900/95 text-white text-xs font-semibold shadow-lg border border-slate-700/80 backdrop-blur-xs';
          document.body.appendChild(pill);
        }
        pill.innerHTML = `${MT_SPINNER_SVG}<span>${_mtEsc(label || 'Working…')}</span>`;
        pill.classList.remove('hidden');
      } else {
        _mtBusyCount = Math.max(0, _mtBusyCount - 1);
        if (pill && _mtBusyCount === 0) {
          pill.classList.add('hidden');
        }
      }
    } catch (_) {}
  }

  async function sendManualCommand(action, payload, opts = {}) {
    const statusEl = document.getElementById('mt-last-cmd-status');
    const useLoader = action !== 'SET_ACTIVE' && opts.noLoader !== true;
    const busyText = _actionBusyText(action, opts.busyLabel);
    const targetBtn = useLoader
      ? (opts.btn && opts.btn.tagName ? opts.btn : (opts.skipBtnLoader ? null : (document.activeElement && document.activeElement.tagName === 'BUTTON' ? document.activeElement : null)))
      : null;

    let btnOrigHtml = '';
    let btnOrigDisabled = false;
    try {
      if (targetBtn && targetBtn.dataset.mtBusy !== '1') {
        btnOrigHtml = targetBtn.innerHTML;
        btnOrigDisabled = targetBtn.disabled;
        targetBtn.dataset.mtBusy = '1';
        targetBtn.disabled = true;
        targetBtn.classList.add('opacity-75', 'cursor-wait');
        targetBtn.innerHTML = `${MT_SPINNER_SVG}<span>${_mtEsc(busyText)}</span>`;
      }
    } catch (_) {}
    if (useLoader) _setCmdBusyPill(true, busyText);

    try {
      if (statusEl) statusEl.textContent = `Sending ${action}…`;
      const res = await S().api('/manual-trade/command', {
        method: 'POST',
        body: { action, payload: payload || {} },
      });
      const cmd = res.data && res.data.command;
      if (opts.toastQueued === true) {
        S().showToast(res.message || `Queued ${action}`);
      }
      if (cmd && cmd.id) {
        return await pollCommandResult(cmd.id, action, opts);
      }
      return { ok: true, command: cmd };
    } catch (err) {
      if (statusEl) statusEl.textContent = `Error: ${err.message}`;
      S().showToast(err.message || `${action} failed`, true);
      if (action === 'SET_ACTIVE') {
        ui.pendingSwitch = null;
        setSwitchSpinner(false);
        setChartLoader(false);
        renderWatchlistAndMode();
      }
      return { ok: false, error: err.message };
    } finally {
      if (useLoader) _setCmdBusyPill(false);
      if (targetBtn && targetBtn.dataset.mtBusy === '1') {
        targetBtn.disabled = btnOrigDisabled;
        targetBtn.classList.remove('opacity-75', 'cursor-wait');
        targetBtn.innerHTML = btnOrigHtml;
        delete targetBtn.dataset.mtBusy;
      }
    }
  }

  async function pollCommandResult(cmdId, action, opts = {}) {
    const statusEl = document.getElementById('mt-last-cmd-status');
    const cmdSeq = opts.switchSeq ?? null;
    const maxTries = 60; // 60 * 200ms = 12s ultra-responsive polling
    for (let i = 0; i < maxTries; i++) {
      await new Promise((r) => setTimeout(r, 200));
      if (cmdSeq !== null && cmdSeq < ui.switchSeq) {
        return { ok: true, superseded: true };
      }
      try {
        const res = await S().api(`/manual-trade/command?id=${cmdId}`);
        const cmd = res && res.data && res.data.command;
        if (cmd && cmd.status && cmd.status !== 'PENDING') {
          if (cmdSeq !== null && cmdSeq < ui.switchSeq) {
            return { ok: true, superseded: true };
          }
          const isOk = cmd.status === 'DONE';
          if (statusEl) statusEl.textContent = `${action}: ${cmd.status} — ${cmd.message || ''}`;
          if (!opts.silentSuccess || !isOk) {
            S().showToast(cmd.message || `${action} ${cmd.status}`, !isOk);
          }
          if (res.data && res.data.snapshot) {
            applyIncomingSnapshot(res.data.snapshot, true, cmdSeq);
          } else {
            if (action === 'SET_ACTIVE' && (cmdSeq === null || cmdSeq === ui.switchSeq)) {
              ui.pendingSwitch = null;
              setSwitchSpinner(false);
              setChartLoader(false);
            }
            await fetchSnapshot();
          }
          return { ok: isOk, command: cmd, snapshot: res.data && res.data.snapshot };
        }
      } catch (_) {}
    }
    if (statusEl) statusEl.textContent = `${action} queued (#${cmdId}) — awaiting VPS sync`;
    if (action === 'SET_ACTIVE' && (cmdSeq === null || cmdSeq === ui.switchSeq)) {
      ui.pendingSwitch = null;
      setSwitchSpinner(false);
      setChartLoader(false);
    }
    await fetchSnapshot();
    return { ok: true, pending: true };
  }

  // ---------- Render: Header Strip, Watchlist, Mode & Quote ----------
  function renderTopStrip() {
    const d = ui.apiData || {};
    const snap = ui.snapshot || {};
    const sum = snap.desk_summary || {};
    const sg = sum.daily_safeguard || {};

    const accMode = String(d.mt5_account_mode || 'UNKNOWN').toUpperCase();
    const accPill = document.getElementById('mt-account-mode-pill');
    if (accPill) {
      accPill.textContent = `MT5: ${accMode}`;
      accPill.className = `px-1.5 py-0.5 rounded border font-mono text-[10px] font-bold ${accMode === 'REAL' ? 'bg-rose-50 border-rose-200 text-rose-700' : accMode === 'DEMO' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-slate-100 border-slate-200 text-slate-700'}`;
    }

    const vpsSt = String(d.vps_status || 'OFFLINE').toUpperCase();
    const vpsPill = document.getElementById('mt-vps-state-pill');
    if (vpsPill) {
      vpsPill.textContent = vpsSt === 'ONLINE' ? 'VPS Online' : `VPS ${vpsSt}`;
      vpsPill.className = `px-1.5 py-0.5 rounded border font-mono text-[10px] font-bold ${vpsSt === 'ONLINE' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-200 text-amber-700'}`;
    }

    const alloc = sum.allocated_capital ?? null;
    const valEq = sum.valuation_equity ?? null;
    const netPnl = (Number(sum.realized_pnl || 0) + Number(sum.floating_pnl || 0));

    const elAlloc = document.getElementById('mt-kpi-alloc');
    const elNet = document.getElementById('mt-kpi-netpnl');
    if (elAlloc) elAlloc.textContent = alloc !== null ? `${fmtUsd(alloc)} / ${fmtUsd(valEq)}` : 'Waiting…';
    if (elNet) {
      elNet.textContent = alloc !== null ? `Net ${fmtSignedUsd(netPnl)}` : 'No snapshot';
      elNet.className = `text-[10px] font-mono truncate leading-tight ${netPnl > 0 ? 'text-emerald-600 font-bold' : netPnl < 0 ? 'text-rose-600 font-bold' : 'text-slate-500'}`;
    }

    const elTier = document.getElementById('mt-kpi-tier');
    const elCycle = document.getElementById('mt-kpi-cycle');
    if (elTier) elTier.textContent = sum.current_tier || '—';
    if (elCycle) elCycle.textContent = sum.cycle_number ? `Cycle #${sum.cycle_number} · 1:${sum.default_rr || 2}` : '—';
    if (Number.isFinite(Number(sum.default_rr)) && Number(sum.default_rr) > 0) {
      syncDefaultRr(Number(sum.default_rr), false);
    }

    const elRisk = document.getElementById('mt-kpi-risk');
    const elBand = document.getElementById('mt-kpi-band');
    const band = Array.isArray(sum.next_risk_band) ? sum.next_risk_band : null;
    if (elRisk) elRisk.textContent = sum.next_trade_risk !== undefined ? fmtUsd(sum.next_trade_risk) : '—';
    if (elBand) elBand.textContent = band ? `Band ${fmtUsd(band[0])}–${fmtUsd(band[1])}` : 'Band —';

    const elSg = document.getElementById('mt-kpi-safeguard');
    const elSgSub = document.getElementById('mt-kpi-safeguard-sub');
    if (elSg) {
      const okSg = sg.allowed !== false;
      elSg.textContent = sg.max_trades_daily ? `${sg.trades_today || 0}/${sg.max_trades_daily}T · ${sg.losses_today || 0}/${sg.max_daily_losses}L` : '—';
      elSg.className = `font-extrabold font-mono truncate leading-tight mt-0.5 ${okSg ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (elSgSub) {
      const dpnl = sg.daily_pnl !== undefined ? ` · ${fmtSignedUsd(sg.daily_pnl)}` : '';
      elSgSub.textContent = sg.allowed === false ? `PAUSED: ${sg.reason || 'LIMIT'}` : `WR ${sg.win_rate_pct ?? 0}%${dpnl}`;
    }

    const elOpen = document.getElementById('mt-kpi-open');
    const elFloat = document.getElementById('mt-kpi-float');
    const openCnt = Number(sum.open_trades_count || 0);
    const pendCnt = Number(sum.pending_orders_count || 0);
    const flt = Number(sum.floating_pnl || 0);
    if (elOpen) elOpen.textContent = `${openCnt} / ${pendCnt}`;
    if (elFloat) {
      elFloat.textContent = `Float ${fmtSignedUsd(flt)}`;
      elFloat.className = `text-[10px] font-mono truncate leading-tight ${flt > 0 ? 'text-emerald-600 font-bold' : flt < 0 ? 'text-rose-600 font-bold' : 'text-slate-500'}`;
    }

    const liveBal = sum.live_balance_usd ?? d.live_balance_usd ?? null;
    const appCap = d.app_capital_usd !== undefined && d.app_capital_usd !== null ? Number(d.app_capital_usd) : null;
    const freePool = (d.unbudgeted_free_pool !== undefined && d.unbudgeted_free_pool !== null)
      ? Number(d.unbudgeted_free_pool)
      : (sum.available_pool_usd ?? (liveBal !== null ? Math.max(0, liveBal - Number(d.active_algo_valuation || 0) - Number(sum.cycle_balance || 0)) : null));
    const elPool = document.getElementById('mt-kpi-pool');
    const elPoolSub = document.getElementById('mt-kpi-pool-sub');
    if (elPool) elPool.textContent = freePool !== null ? fmtUsd(freePool) : '—';
    if (elPoolSub) {
      elPoolSub.textContent = appCap !== null
        ? `App Cap ${fmtUsd(appCap)}`
        : (liveBal !== null ? `Live ${fmtUsd(liveBal)}` : 'Live —');
    }
  }

  function renderWatchlistAndMode() {
    const esc = S().esc || ((x) => String(x ?? ''));
    const snap = ui.snapshot || {};
    const wl = Array.isArray(snap.watchlist) && snap.watchlist.length ? snap.watchlist : ['BTCUSDTm', 'XAUUSDm'];
    const activeSym = (ui.pendingSwitch && ui.pendingSwitch.symbol) || snap.active_symbol || wl[0];
    const activeMode = (ui.pendingSwitch && ui.pendingSwitch.mode) || snap.active_mode || 'intraday';

    const wlBar = document.getElementById('mt-watchlist-bar');
    if (wlBar) {
      wlBar.innerHTML = wl
        .map((sym) => {
          const isAct = String(sym).toUpperCase() === String(activeSym).toUpperCase();
          return `
            <div class="inline-flex items-center rounded border ${isAct ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100'} shrink-0 transition">
              <button type="button" data-mt-select-sym="${esc(sym)}" class="mt-touch-btn h-7 px-2 text-[11px] font-mono font-bold">${esc(sym)}</button>
              ${wl.length > 1 ? `<button type="button" data-mt-remove-sym="${esc(sym)}" title="Remove ${esc(sym)}" class="mt-touch-btn pr-1.5 pl-0.5 h-7 text-[10px] ${isAct ? 'text-blue-200 hover:text-white' : 'text-slate-400 hover:text-rose-600'}">✕</button>` : ''}
            </div>`;
        })
        .join('');
    }

    document.querySelectorAll('.mt-mode-btn').forEach((btn) => {
      const m = btn.dataset.mtMode;
      const isAct = m === activeMode;
      btn.className = isAct
        ? 'mt-mode-btn mt-touch-btn px-2 py-1 rounded text-center bg-slate-900 text-white transition'
        : 'mt-mode-btn mt-touch-btn px-2 py-1 rounded text-center text-slate-600 hover:text-slate-900 hover:bg-white/70 transition';
    });

    const bs = snap.bias_state || {};
    const bias = String(bs.bias || 'NEUTRAL').toUpperCase();
    const biasEl = document.getElementById('mt-bias-badge');
    if (biasEl) {
      const cls = bias === 'BULLISH'
        ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
        : bias === 'BEARISH'
          ? 'bg-rose-50 border-rose-200 text-rose-700'
          : 'bg-slate-100 border-slate-200 text-slate-700';
      const fullTxt = `${bs.bias_tf || 'D1'} ${bias}${bs.reason ? ' · ' + bs.reason : ''}`;
      biasEl.className = `px-1.5 py-0.5 rounded border font-bold text-[9px] leading-tight max-w-[140px] truncate ${cls}`;
      biasEl.textContent = fullTxt;
      biasEl.title = fullTxt;
    }

    const digits = getDigits();
    const lvEl = document.getElementById('mt-bias-levels');
    if (lvEl) {
      const hiLbl = bs.prev_high_label || 'PDH';
      const loLbl = bs.prev_low_label || 'PDL';
      lvEl.textContent = `${hiLbl}: ${fmtNum(bs.prev_high, digits)} · ${loLbl}: ${fmtNum(bs.prev_low, digits)}`;
    }

    const spec = snap.symbol_spec;
    const qText = spec
      ? `Bid ${fmtNum(spec.bid, digits)} · Ask ${fmtNum(spec.ask, digits)} · Sp ${fmtNum(spec.spread, digits)}`
      : 'Waiting for MT5 tick…';
    const qEl = document.getElementById('mt-quote-strip');
    if (qEl) qEl.textContent = qText;

    // Sync fullscreen topbar & compact fullscreen asset/mode drawer
    const fsSym = document.getElementById('mt-fs-sym');
    const fsMode = document.getElementById('mt-fs-mode');
    const fsQuote = document.getElementById('mt-fs-quote');
    if (fsSym) fsSym.textContent = activeSym;
    if (fsMode) fsMode.textContent = String(activeMode).toUpperCase();
    if (fsQuote) fsQuote.textContent = qText;

    const fsWl = document.getElementById('mt-fs-watchlist');
    if (fsWl) {
      fsWl.innerHTML = wl
        .map((sym) => {
          const isAct = String(sym).toUpperCase() === String(activeSym).toUpperCase();
          return `<button type="button" data-mt-fs-sym="${esc(sym)}" class="mt-touch-btn h-5 px-2 rounded font-mono text-[10px] font-bold shrink-0 transition ${isAct ? 'bg-blue-600 text-white border border-blue-500' : 'bg-slate-700/80 text-slate-200 border border-slate-600 hover:bg-slate-600'}">${esc(sym)}</button>`;
        })
        .join('');
    }
    document.querySelectorAll('.mt-fs-mode-btn').forEach((btn) => {
      const m = btn.dataset.mtFsMode;
      const isAct = m === activeMode;
      btn.className = isAct
        ? 'mt-fs-mode-btn mt-touch-btn h-5 px-1.5 rounded text-[9px] font-extrabold bg-indigo-600 text-white'
        : 'mt-fs-mode-btn mt-touch-btn h-5 px-1.5 rounded text-[9px] font-bold text-slate-300 hover:text-white';
    });

    const askBtnEl = document.getElementById('mt-btn-ask-px');
    const bidBtnEl = document.getElementById('mt-btn-bid-px');
    if (askBtnEl) askBtnEl.textContent = spec ? fmtNum(spec.ask, digits) : '—';
    if (bidBtnEl) bidBtnEl.textContent = spec ? fmtNum(spec.bid, digits) : '—';

    const subEl = document.getElementById('mt-ticket-sym-sub');
    if (subEl) {
      const stopNote = spec && Number(spec.min_stop_dist || 0) > 0 ? ` · MinStop ${fmtNum(spec.min_stop_dist, digits)}` : '';
      subEl.textContent = spec
        ? `${spec.symbol} · Min ${spec.volume_min} / Step ${spec.volume_step}${stopNote}`
        : activeSym;
    }
  }

  // ---------- Active Position / Pending Order Helper ----------
  function getActiveDeskTrade() {
    const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
    const openPos = Array.isArray(sum.open_positions) ? sum.open_positions : [];
    const pendOrd = Array.isArray(sum.pending_orders) ? sum.pending_orders : [];
    const actSym = String((ui.snapshot && ui.snapshot.active_symbol) || '').toUpperCase();

    if (ui.selectedTicket) {
      const selPos = openPos.find((p) => Number(p.ticket) === Number(ui.selectedTicket));
      if (selPos && String(selPos.symbol || '').toUpperCase() === actSym) {
        return { kind: 'position', item: selPos, onActiveChart: true };
      }
      const selPend = pendOrd.find((o) => Number(o.ticket) === Number(ui.selectedTicket));
      if (selPend && String(selPend.symbol || '').toUpperCase() === actSym) {
        return { kind: 'pending', item: selPend, onActiveChart: true };
      }
    }

    const symPos = openPos.find((p) => String(p.symbol || '').toUpperCase() === actSym);
    if (symPos) return { kind: 'position', item: symPos, onActiveChart: true };
    if (openPos.length) return { kind: 'position', item: openPos[0], onActiveChart: false };

    const symPend = pendOrd.find((o) => String(o.symbol || '').toUpperCase() === actSym);
    if (symPend) return { kind: 'pending', item: symPend, onActiveChart: true };
    if (pendOrd.length) return { kind: 'pending', item: pendOrd[0], onActiveChart: false };

    return null;
  }

  // ---------- Render: Charts (Mobile Tabbed + Desktop Multi-Pane) ----------
  function renderTfTabs() {
    const snap = ui.snapshot || {};
    const tfs = snap.timeframes || { main: 'M5', mss: 'M1', htf: 'H1', bias: 'D1' };
    const panes = snap.panes || {};
    const labels = {
      main: `Main (${tfs.main || '—'})`,
      mss: `MSS (${tfs.mss || '—'})`,
      htf: `HTF (${tfs.htf || '—'})`,
      bias: `Bias (${tfs.bias || '—'})`,
    };
    document.querySelectorAll('.mt-tf-tab').forEach((btn) => {
      const r = btn.dataset.mtPane;
      const isAct = r === ui.focusedRole;
      const pCount = (panes[r] && Array.isArray(panes[r].analysis_primitives)) ? panes[r].analysis_primitives.length : 0;
      btn.textContent = labels[r] || r.toUpperCase();
      btn.title = `${labels[r]} · ${pCount} overlays`;
      btn.className = isAct
        ? 'mt-tf-tab mt-touch-btn h-6 px-1.5 sm:px-2 rounded text-[10px] font-extrabold bg-blue-600 text-white transition text-center truncate'
        : 'mt-tf-tab mt-touch-btn h-6 px-1.5 sm:px-2 rounded text-[10px] font-bold text-slate-600 hover:bg-slate-100 transition text-center truncate';
    });
  }

  function clearPreviewLines() {
    if (!ui.primaryHandle || !ui.primaryHandle.candleSeries) {
      ui.previewLines = { entry: null, sl: null, tp: null };
      return;
    }
    ['entry', 'sl', 'tp'].forEach((k) => {
      if (ui.previewLines[k]) {
        try { ui.primaryHandle.candleSeries.removePriceLine(ui.previewLines[k]); } catch (_) {}
        ui.previewLines[k] = null;
      }
    });
  }

  function clearPositionLines() {
    if (!ui.primaryHandle || !ui.primaryHandle.candleSeries) {
      ui.positionLines = { entry: null, sl: null, tp: null, ticket: null, kind: null };
      return;
    }
    ['entry', 'sl', 'tp'].forEach((k) => {
      if (ui.positionLines[k]) {
        try { ui.primaryHandle.candleSeries.removePriceLine(ui.positionLines[k]); } catch (_) {}
        ui.positionLines[k] = null;
      }
    });
    ui.positionLines.ticket = null;
    ui.positionLines.kind = null;
  }

  function updatePreviewPriceLines(calc) {
    clearPreviewLines();
    if (!ui.linesVisible || !ui.primaryHandle || !ui.primaryHandle.candleSeries || !calc) return;
    const cs = ui.primaryHandle.candleSeries;
    const d = getDigits();
    if (Number.isFinite(calc.entry) && calc.entry > 0) {
      ui.previewLines.entry = cs.createPriceLine({
        price: calc.entry,
        color: '#2563EB',
        lineWidth: 2,
        lineStyle: ui.orderMode === 'pending' ? 2 : 1,
        axisLabelVisible: true,
        title: `${ui.orderMode === 'pending' ? '⇅ ' : ''}${getActiveOrderType()} ${calc.entry.toFixed(d)}`,
      });
    }
    if (Number.isFinite(calc.sl) && calc.sl > 0) {
      ui.previewLines.sl = cs.createPriceLine({
        price: calc.sl,
        color: '#e11d48',
        lineWidth: 2,
        lineStyle: 2,
        axisLabelVisible: true,
        title: `⇅ SL ${calc.estRisk > 0 ? '(-$' + calc.estRisk.toFixed(2) + ')' : ''}`,
      });
    }
    if (Number.isFinite(calc.tp) && calc.tp > 0) {
      ui.previewLines.tp = cs.createPriceLine({
        price: calc.tp,
        color: '#059669',
        lineWidth: 2,
        lineStyle: 2,
        axisLabelVisible: true,
        title: `⇅ TP 1:${calc.rr.toFixed(1)} ${calc.estReward > 0 ? '(+$' + calc.estReward.toFixed(2) + ')' : ''}`,
      });
    }
  }

  function updatePositionPriceLines() {
    clearPositionLines();
    if (!ui.linesVisible || !ui.primaryHandle || !ui.primaryHandle.candleSeries) return;
    const active = getActiveDeskTrade();
    if (!active || !active.onActiveChart) return;
    const cs = ui.primaryHandle.candleSeries;
    const item = active.item;
    const isPend = active.kind === 'pending';

    ui.positionLines.ticket = Number(item.ticket);
    ui.positionLines.kind = active.kind;

    const entryPx = Number(item.entry_price || 0);
    const slPx = Number(item.sl || 0);
    const tpPx = Number(item.tp || 0);

    if (entryPx > 0) {
      ui.positionLines.entry = cs.createPriceLine({
        price: entryPx,
        color: '#4f46e5',
        lineWidth: 2,
        lineStyle: isPend ? 2 : 0,
        axisLabelVisible: true,
        title: `${isPend ? '⇅ PEND' : 'POS'} #${item.ticket} ${item.direction || ''}`,
      });
    }
    if (slPx > 0) {
      ui.positionLines.sl = cs.createPriceLine({
        price: slPx,
        color: '#be123c',
        lineWidth: 2,
        lineStyle: 0,
        axisLabelVisible: true,
        title: `⇅ SL #${item.ticket}`,
      });
    }
    if (tpPx > 0) {
      ui.positionLines.tp = cs.createPriceLine({
        price: tpPx,
        color: '#047857',
        lineWidth: 2,
        lineStyle: 0,
        axisLabelVisible: true,
        title: `⇅ TP #${item.ticket}`,
      });
    }
  }

  // ---------- Draggable Auto POI -> MSS Trigger Lines & Status Bar ----------
  function getActiveSymbolPoiTriggers() {
    const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
    const all = Array.isArray(sum.active_mss_triggers) ? sum.active_mss_triggers : [];
    const actSym = String((ui.snapshot && ui.snapshot.active_symbol) || '').toUpperCase();
    return all.filter((t) => String(t.symbol || '').toUpperCase() === actSym);
  }

  function savePoiUiPrefs() {
    try {
      localStorage.setItem('quant_mt_poi_ui_v1', JSON.stringify({
        poiLocked: Boolean(ui.poiLocked),
        poiVisible: Boolean(ui.poiVisible),
      }));
    } catch (_) {}
  }

  function refreshAllPoiVisuals() {
    updatePoiPriceLines();
    renderPoiBar();
    Object.entries(ui.sideHandles || {}).forEach(([role, h]) => {
      syncSidePoiLines(h, role);
    });
    if (ui.snapshot) renderDeskSummary();
    if (ui.fullscreen) setFullscreen(true);
  }

  function togglePoiLock() {
    ui.poiLocked = !ui.poiLocked;
    savePoiUiPrefs();
    refreshAllPoiVisuals();
    S().showToast(ui.poiLocked ? '🔒 POI & Dead Zone lines LOCKED (safe to zoom/scroll)' : '🔓 POI & Dead Zone Drag UNLOCKED');
  }

  function togglePoiVisible() {
    ui.poiVisible = !ui.poiVisible;
    savePoiUiPrefs();
    refreshAllPoiVisuals();
    S().showToast(ui.poiVisible ? '👁️ Armed POI & Dead Zone lines shown' : '🙈 Armed POI & Dead Zone lines hidden (triggers stay active)');
  }

  function clearPoiLines() {
    if (ui.primaryHandle && ui.primaryHandle.candleSeries) {
      const cs = ui.primaryHandle.candleSeries;
      if (ui.poiLines.draft) {
        try { cs.removePriceLine(ui.poiLines.draft); } catch (_) {}
      }
      if (ui.poiLines.dzDraft) {
        try { cs.removePriceLine(ui.poiLines.dzDraft); } catch (_) {}
      }
      if (ui.poiLines.mssDraft) {
        try { cs.removePriceLine(ui.poiLines.mssDraft); } catch (_) {}
      }
      (ui.poiLines.armed || []).forEach((it) => {
        if (it && it.line) {
          try { cs.removePriceLine(it.line); } catch (_) {}
        }
      });
    }
    ui.poiLines = { draft: null, dzDraft: null, mssDraft: null, armed: [] };
  }

  function formatTriggerStatus(tr) {
    const st = String((tr && tr.status) || '').toUpperCase();
    const isDirect = String((tr && tr.trigger_mode) || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
    if (st === 'WAIT_FIBO') {
      return { label: 'Waiting 50% Retrace', solidCls: 'bg-violet-600 text-white', softCls: 'bg-violet-100 text-violet-800' };
    }
    if (st === 'TOUCHED') {
      return { label: 'Touched · Waiting MSS', solidCls: 'bg-indigo-600 text-white', softCls: 'bg-indigo-100 text-indigo-800' };
    }
    if (st === 'ARMED') {
      return isDirect
        ? { label: 'Waiting for MSS Break', solidCls: 'bg-violet-600 text-white', softCls: 'bg-violet-100 text-violet-800' }
        : { label: 'Waiting for Touch', solidCls: 'bg-amber-500 text-white', softCls: 'bg-amber-100 text-amber-800' };
    }
    if (st === 'FILLED') {
      return { label: 'Filled · Open', solidCls: 'bg-emerald-600 text-white', softCls: 'bg-emerald-100 text-emerald-800' };
    }
    if (st === 'COMPLETED') {
      return { label: 'Completed', solidCls: 'bg-emerald-600 text-white', softCls: 'bg-emerald-100 text-emerald-800' };
    }
    if (st === 'DEAD_ZONE') {
      return { label: 'Dead Zone Hit', solidCls: 'bg-orange-600 text-white', softCls: 'bg-orange-100 text-orange-800' };
    }
    if (st === 'INVALIDATED') {
      return { label: 'Invalidated (SL Hit)', solidCls: 'bg-rose-600 text-white', softCls: 'bg-rose-100 text-rose-800' };
    }
    if (st === 'CANCELLED') {
      return { label: 'Disarmed', solidCls: 'bg-slate-500 text-white', softCls: 'bg-slate-100 text-slate-700' };
    }
    if (st === 'OVERRIDDEN') {
      return { label: 'Superseded', solidCls: 'bg-slate-500 text-white', softCls: 'bg-slate-100 text-slate-600' };
    }
    if (st === 'FAILED') {
      return { label: 'Failed', solidCls: 'bg-rose-600 text-white', softCls: 'bg-rose-100 text-rose-800' };
    }
    return { label: st || 'Unknown', solidCls: 'bg-slate-500 text-white', softCls: 'bg-slate-100 text-slate-700' };
  }

  async function toggleTriggerDeadZone(tid, btnEl = null) {
    const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
    const allTr = Array.isArray(sum.active_mss_triggers) ? sum.active_mss_triggers : [];
    const tr = allTr.find((t) => Number(t.id) === Number(tid));
    if (!tr) return;

    const existingDz = Number(tr.dead_zone_price || 0);
    if (existingDz > 0) {
      await sendManualCommand('UPDATE_MSS_TRIGGER', { id: Number(tid), dead_zone_price: 0 }, { btn: btnEl, busyLabel: 'Clearing DZ…' });
      updatePoiPriceLines();
      renderPoiBar();
      return;
    }

    const isBuy = String(tr.direction || '').toUpperCase() === 'BUY';
    const actSym = String((ui.snapshot && ui.snapshot.active_symbol) || '').toUpperCase();
    const sameSym = String(tr.symbol || '').toUpperCase() === actSym;
    const spec = sameSym ? ((ui.snapshot && ui.snapshot.symbol_spec) || {}) : {};
    const digits = sameSym ? getDigits() : (() => {
      const s = String(tr.poi_price || '');
      const idx = s.indexOf('.');
      return idx >= 0 ? Math.min(6, Math.max(2, s.length - idx - 1)) : 2;
    })();
    const poiPx = Number(tr.poi_price || 0);
    const slPx = Number(tr.sl_price || 0);
    const curBid = sameSym ? Number(spec.bid || 0) : 0;
    const curAsk = sameSym ? Number(spec.ask || 0) : 0;

    let anchor = poiPx;
    if (isBuy) {
      if (slPx > 0) anchor = Math.min(anchor, slPx);
      if (curBid > 0) anchor = Math.min(anchor, curBid);
    } else {
      if (slPx > 0) anchor = Math.max(anchor, slPx);
      if (curAsk > 0) anchor = Math.max(anchor, curAsk);
    }

    let offset = Math.max(anchor * 0.002, Math.pow(10, -digits) * 20);
    if (sameSym) {
      const pane = (ui.snapshot && ui.snapshot.panes && (ui.snapshot.panes[ui.focusedRole] || ui.snapshot.panes.main)) || {};
      const bars = Array.isArray(pane.candles) ? pane.candles : [];
      if (bars.length >= 10) {
        const recent = bars.slice(-30);
        const hiMax = Math.max(...recent.map((b) => Number(b.high || 0)));
        const loMin = Math.min(...recent.map((b) => Number(b.low || Infinity)));
        if (Number.isFinite(hiMax) && Number.isFinite(loMin) && hiMax > loMin) {
          offset = Math.max((hiMax - loMin) * 0.2, Math.pow(10, -digits) * 10);
        }
      }
    }

    const dzPx = roundPx(isBuy ? Math.max(Math.pow(10, -digits), anchor - offset) : (anchor + offset), digits);
    if (sameSym && ui.primaryHandle && ui.primaryHandle.candleSeries) {
      ui.poiDraft = null;
      ui.dzDraft = {
        triggerId: Number(tid),
        symbol: String(tr.symbol || actSym),
        direction: isBuy ? 'BUY' : 'SELL',
        price: dzPx,
      };
      setTapMode('dz');
      updatePoiPriceLines();
      renderPoiBar();
      S().showToast(`Drag orange Dead Zone line (or tap chart), then click Apply Dead Zone`);
      return;
    }

    const res = await sendManualCommand('UPDATE_MSS_TRIGGER', { id: Number(tid), dead_zone_price: dzPx }, { btn: btnEl, busyLabel: 'Setting DZ…' });
    if (res && res.ok) {
      S().showToast(`Dead Zone set @ ${fmtNum(dzPx, digits)} — unlock POI to drag on chart`);
      updatePoiPriceLines();
      renderPoiBar();
    }
  }

  async function toggleTriggerManualMss(tid, btnEl = null) {
    const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
    const allTr = Array.isArray(sum.active_mss_triggers) ? sum.active_mss_triggers : [];
    const tr = allTr.find((t) => Number(t.id) === Number(tid));
    if (!tr) return;
    if (String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS') return;

    const existingMm = Number(tr.manual_mss_price || 0);
    if (existingMm > 0) {
      await sendManualCommand('UPDATE_MSS_TRIGGER', { id: Number(tid), manual_mss_price: 0 }, { btn: btnEl, busyLabel: 'Clearing MSS…' });
      updatePoiPriceLines();
      renderPoiBar();
      return;
    }

    const isBuy = String(tr.direction || '').toUpperCase() === 'BUY';
    const actSym = String((ui.snapshot && ui.snapshot.active_symbol) || '').toUpperCase();
    const sameSym = String(tr.symbol || '').toUpperCase() === actSym;
    const spec = sameSym ? ((ui.snapshot && ui.snapshot.symbol_spec) || {}) : {};
    const digits = sameSym ? getDigits() : 2;
    const curRef = sameSym ? Number(isBuy ? (spec.ask || spec.bid || tr.poi_price) : (spec.bid || spec.ask || tr.poi_price)) : Number(tr.poi_price || 0);

    let offset = Math.max(curRef * 0.0015, Math.pow(10, -digits) * 15);
    if (sameSym) {
      const pane = (ui.snapshot && ui.snapshot.panes && (ui.snapshot.panes[ui.focusedRole] || ui.snapshot.panes.main)) || {};
      const bars = Array.isArray(pane.candles) ? pane.candles : [];
      if (bars.length >= 10) {
        const recent = bars.slice(-30);
        const hiMax = Math.max(...recent.map((b) => Number(b.high || 0)));
        const loMin = Math.min(...recent.map((b) => Number(b.low || Infinity)));
        if (Number.isFinite(hiMax) && Number.isFinite(loMin) && hiMax > loMin) {
          offset = Math.max((hiMax - loMin) * 0.15, Math.pow(10, -digits) * 10);
        }
      }
    }

    const mmPx = roundPx(isBuy ? (curRef + offset) : Math.max(Math.pow(10, -digits), curRef - offset), digits);
    if (sameSym && ui.primaryHandle && ui.primaryHandle.candleSeries) {
      ui.poiDraft = null;
      ui.dzDraft = null;
      ui.mssDraft = {
        triggerId: Number(tid),
        symbol: String(tr.symbol || actSym),
        direction: isBuy ? 'BUY' : 'SELL',
        price: mmPx,
      };
      setTapMode('poi_mss');
      updatePoiPriceLines();
      renderPoiBar();
      S().showToast(`Drag purple MSS line (or tap chart), then click Apply MSS`);
      return;
    }

    const res = await sendManualCommand('UPDATE_MSS_TRIGGER', { id: Number(tid), manual_mss_price: mmPx }, { btn: btnEl, busyLabel: 'Setting MSS…' });
    if (res && res.ok) {
      S().showToast(`Manual MSS set @ ${fmtNum(mmPx, digits)}`);
      updatePoiPriceLines();
      renderPoiBar();
    }
  }

  function syncSidePoiLines(h, role) {
    if (!h || !h.candleSeries) return;
    if (Array.isArray(h._sidePoiLines)) {
      h._sidePoiLines.forEach((ln) => { try { h.candleSeries.removePriceLine(ln); } catch (_) {} });
    }
    h._sidePoiLines = [];
    if (role !== 'mss' || !ui.poiVisible) return;
    getActiveSymbolPoiTriggers().forEach((tr) => {
      const st = String(tr.status || '').toUpperCase();
      const isWaitFibo = st === 'WAIT_FIBO';
      const px = Number((isWaitFibo && tr.fibo_50) ? tr.fibo_50 : (tr.poi_price || 0));
      if (!Number.isFinite(px) || px <= 0) return;
      const isDirect = String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
      const isTouched = st === 'TOUCHED';
      const ln = h.candleSeries.createPriceLine({
        price: px,
        color: (isWaitFibo || isDirect || isTouched) ? '#7c3aed' : '#d97706',
        lineWidth: 1,
        lineStyle: (isTouched || isWaitFibo) ? 0 : 2,
        axisLabelVisible: true,
        title: isWaitFibo
          ? `50% FIBO ${tr.direction}`
          : isDirect
            ? `MSS TRIG ${tr.direction}`
            : isTouched
              ? `WAIT MSS ${tr.direction}`
              : `POI ${tr.direction}`,
      });
      h._sidePoiLines.push(ln);
      if (Number(tr.dead_zone_price) > 0) {
        const dzLn = h.candleSeries.createPriceLine({
          price: Number(tr.dead_zone_price),
          color: '#c2410c',
          lineWidth: 1,
          lineStyle: 3,
          axisLabelVisible: true,
          title: `DEAD ZONE #${tr.id}`,
        });
        h._sidePoiLines.push(dzLn);
      }
      if (Number(tr.manual_mss_price) > 0 && !isWaitFibo && String(tr.trigger_mode || 'POI_MSS').toUpperCase() !== 'DIRECT_MSS') {
        const mmLn = h.candleSeries.createPriceLine({
          price: Number(tr.manual_mss_price),
          color: '#7c3aed',
          lineWidth: 1,
          lineStyle: 2,
          axisLabelVisible: true,
          title: `MANUAL MSS #${tr.id}`,
        });
        h._sidePoiLines.push(mmLn);
      }
      if (ui.filters.showEstSl && !isWaitFibo && Number(tr.preview_est_sl) > 0) {
        const prevSlLn = h.candleSeries.createPriceLine({
          price: Number(tr.preview_est_sl),
          color: 'rgba(225, 29, 72, 0.85)',
          lineWidth: 1,
          lineStyle: 3,
          axisLabelVisible: true,
          title: `PREVIEW EST SL (${tr.preview_sl_source || 'AUTO'})`,
        });
        h._sidePoiLines.push(prevSlLn);
      }
      if (isWaitFibo && Number(tr.sl_price) > 0) {
        const slPx = Number(tr.sl_price);
        const slLn = h.candleSeries.createPriceLine({
          price: slPx,
          color: '#e11d48',
          lineWidth: 1,
          lineStyle: 2,
          axisLabelVisible: true,
          title: `⇅ EST SL (${tr.sl_source || 'FVG'})`,
        });
        h._sidePoiLines.push(slLn);
        const fibo50 = Number(tr.fibo_50 || 0);
        const rr = Number(tr.rr_ratio || 2.0);
        const isBuyTr = String(tr.direction || '').toUpperCase() === 'BUY';
        const slDist = isBuyTr ? (fibo50 - slPx) : (slPx - fibo50);
        if (fibo50 > 0 && slDist > 0 && rr > 0) {
          const estTp = roundPx(isBuyTr ? (fibo50 + slDist * rr) : (fibo50 - slDist * rr), getDigits());
          const tpLn = h.candleSeries.createPriceLine({
            price: estTp,
            color: '#059669',
            lineWidth: 1,
            lineStyle: 2,
            axisLabelVisible: true,
            title: `EST TP 1:${rr.toFixed(1).replace(/\.0$/, '')}`,
          });
          h._sidePoiLines.push(tpLn);
        }
      }
    });
  }

  function updatePoiPriceLines() {
    clearPoiLines();
    if (!ui.primaryHandle || !ui.primaryHandle.candleSeries) return;
    const cs = ui.primaryHandle.candleSeries;
    const actSym = String((ui.snapshot && ui.snapshot.active_symbol) || '').toUpperCase();

    // 1) Armed / Touched / Wait-Fibo VPS triggers on active symbol (locked by default unless unlocked!)
    if (ui.poiVisible) {
      const dragIco = ui.poiLocked ? '🔒' : '⇅';
      getActiveSymbolPoiTriggers().forEach((tr) => {
        const st = String(tr.status || '').toUpperCase();
        const isWaitFibo = st === 'WAIT_FIBO';
        const px = Number((isWaitFibo && tr.fibo_50) ? tr.fibo_50 : (tr.poi_price || 0));
        if (!Number.isFinite(px) || px <= 0) return;
        const isDirect = String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
        const isTouched = st === 'TOUCHED';
        const line = cs.createPriceLine({
          price: px,
          color: isWaitFibo ? '#7c3aed' : (isDirect ? '#7c3aed' : (isTouched ? '#7c3aed' : '#d97706')),
          lineWidth: 1,
          lineStyle: (isTouched || isWaitFibo) ? 0 : 2,
          axisLabelVisible: true,
          title: isWaitFibo
            ? `${dragIco} WAIT 50% FIBO ${tr.direction} (${tr.mss_timeframe})`
            : isDirect
              ? `${dragIco} MSS TRIGGER ${tr.direction} (${tr.mss_timeframe})`
              : isTouched
                ? `${dragIco} TOUCHED · WAIT ${tr.mss_timeframe} ${tr.direction} MSS`
                : `${dragIco} ARMED ${tr.direction} POI (${tr.mss_timeframe} MSS)`,
        });
        ui.poiLines.armed.push({ id: Number(tr.id), trigger: tr, price: px, line });
        if (Number(tr.dead_zone_price) > 0) {
          const dzPx = Number(tr.dead_zone_price);
          const dzLine = cs.createPriceLine({
            price: dzPx,
            color: '#c2410c',
            lineWidth: 1,
            lineStyle: 3,
            axisLabelVisible: true,
            title: `${dragIco} DEAD ZONE ${tr.direction} (#${tr.id})`,
          });
          ui.poiLines.armed.push({ id: Number(tr.id), trigger: tr, price: dzPx, line: dzLine, isDeadZone: true });
        }
        if (Number(tr.manual_mss_price) > 0 && !isWaitFibo && String(tr.trigger_mode || 'POI_MSS').toUpperCase() !== 'DIRECT_MSS') {
          const mmPx = Number(tr.manual_mss_price);
          const mmLine = cs.createPriceLine({
            price: mmPx,
            color: '#7c3aed',
            lineWidth: 1,
            lineStyle: 2,
            axisLabelVisible: true,
            title: `${dragIco} MANUAL MSS ${tr.direction} (#${tr.id})`,
          });
          ui.poiLines.armed.push({ id: Number(tr.id), trigger: tr, price: mmPx, line: mmLine, isManualMss: true });
        }
        if (ui.filters.showEstSl && !isWaitFibo && Number(tr.preview_est_sl) > 0) {
          const pSlPx = Number(tr.preview_est_sl);
          const pSlLine = cs.createPriceLine({
            price: pSlPx,
            color: 'rgba(225, 29, 72, 0.85)',
            lineWidth: 1,
            lineStyle: 3,
            axisLabelVisible: true,
            title: `${dragIco} PREVIEW EST SL (${tr.preview_sl_source || 'SWING'} · #${tr.id})`,
          });
          ui.poiLines.armed.push({ id: Number(tr.id), trigger: tr, price: pSlPx, line: pSlLine, isPreviewEstSl: true });
        }
        if (isWaitFibo && Number(tr.sl_price) > 0) {
          const slPx = Number(tr.sl_price);
          const fibo50 = Number(tr.fibo_50 || 0);
          const rr = Number(tr.rr_ratio || 2.0);
          const isBuyTr = String(tr.direction || '').toUpperCase() === 'BUY';
          const slDist = isBuyTr ? (fibo50 - slPx) : (slPx - fibo50);
          let estTpLine = null;
          if (fibo50 > 0 && slDist > 0 && rr > 0) {
            const estTp = roundPx(isBuyTr ? (fibo50 + slDist * rr) : (fibo50 - slDist * rr), getDigits());
            estTpLine = cs.createPriceLine({
              price: estTp,
              color: '#059669',
              lineWidth: 1,
              lineStyle: 2,
              axisLabelVisible: true,
              title: `EST TP 1:${rr.toFixed(1).replace(/\.0$/, '')}`,
            });
            ui.poiLines.armed.push({ id: Number(tr.id), trigger: tr, price: estTp, line: estTpLine, isPreviewTp: true });
          }
          const estSlLine = cs.createPriceLine({
            price: slPx,
            color: '#e11d48',
            lineWidth: 1,
            lineStyle: 2,
            axisLabelVisible: true,
            title: `${dragIco} EST SL (${tr.sl_source || 'SWING'})`,
          });
          const extLvl = Number((isBuyTr ? tr.fibo_high : tr.fibo_low) || tr.mss_level || 0);
          ui.poiLines.armed.push({ id: Number(tr.id), trigger: tr, price: slPx, line: estSlLine, isPreviewSl: true, fiboLine: line, mssLvl: extLvl, tpLine: estTpLine, rr });
        }
      });
    }

    // 2) Draft POI / Direct MSS trigger (before clicking Arm)
    if (ui.poiDraft && String(ui.poiDraft.symbol || '').toUpperCase() === actSym && Number(ui.poiDraft.price) > 0) {
      const isDirect = ui.poiDraft.triggerMode === 'DIRECT_MSS';
      ui.poiLines.draft = cs.createPriceLine({
        price: Number(ui.poiDraft.price),
        color: isDirect ? '#7c3aed' : '#ea580c',
        lineWidth: 1,
        lineStyle: 2,
        axisLabelVisible: true,
        title: isDirect
          ? `⇅ DRAG MSS ${ui.poiDraft.direction} (${ui.poiDraft.mssTf})`
          : `⇅ DRAG POI ${ui.poiDraft.direction} (${ui.poiDraft.mssTf} MSS)`,
      });
    }

    // 3) Draft Dead Zone line (ALWAYS draggable before clicking Apply, even when armed POI is locked!)
    if (ui.dzDraft && String(ui.dzDraft.symbol || '').toUpperCase() === actSym && Number(ui.dzDraft.price) > 0) {
      ui.poiLines.dzDraft = cs.createPriceLine({
        price: Number(ui.dzDraft.price),
        color: '#ea580c',
        lineWidth: 1,
        lineStyle: 3,
        axisLabelVisible: true,
        title: `⇅ DRAG DEAD ZONE #${ui.dzDraft.triggerId}`,
      });
    }

    // 4) Draft Manual MSS override line for a POI trigger (ALWAYS draggable before clicking Apply!)
    if (ui.mssDraft && String(ui.mssDraft.symbol || '').toUpperCase() === actSym && Number(ui.mssDraft.price) > 0) {
      ui.poiLines.mssDraft = cs.createPriceLine({
        price: Number(ui.mssDraft.price),
        color: '#7c3aed',
        lineWidth: 1,
        lineStyle: 2,
        axisLabelVisible: true,
        title: `⇅ DRAG MSS #${ui.mssDraft.triggerId}`,
      });
    }
  }

  function renderPoiBar() {
    const bar = document.getElementById('mt-poi-bar');
    const poiBtn = document.getElementById('btn-mt-poi-mss');
    const mssBtn = document.getElementById('btn-mt-direct-mss');
    if (!bar) return;

    const snap = ui.snapshot || {};
    const actSym = String(snap.active_symbol || '');
    const digits = getDigits();
    const rrEl = document.getElementById('mt-input-rr');
    const rrVal = Number.isFinite(parseFloat((rrEl || {}).value)) && parseFloat((rrEl || {}).value) > 0
      ? parseFloat(rrEl.value)
      : Number((snap.desk_summary && snap.desk_summary.default_rr) || ui.rrRatio || 2.0);
    const armedList = getActiveSymbolPoiTriggers();
    const hasArmedPoi = armedList.some((t) => String(t.trigger_mode || 'POI_MSS').toUpperCase() !== 'DIRECT_MSS');
    const hasArmedDirect = armedList.some((t) => String(t.trigger_mode || '').toUpperCase() === 'DIRECT_MSS');

    if (poiBtn) {
      const activeMode = Boolean((ui.poiDraft && ui.poiDraft.triggerMode !== 'DIRECT_MSS') || hasArmedPoi);
      poiBtn.className = activeMode
        ? 'mt-touch-btn h-[26px] px-1.5 rounded border border-amber-500 bg-amber-500 text-white text-[10px] font-bold shrink-0'
        : 'mt-touch-btn h-[26px] px-1.5 rounded border border-amber-300 bg-amber-50 hover:bg-amber-100 text-[10px] font-bold text-amber-800 shrink-0';
    }
    if (mssBtn) {
      const activeDirect = Boolean((ui.poiDraft && ui.poiDraft.triggerMode === 'DIRECT_MSS') || hasArmedDirect);
      mssBtn.className = activeDirect
        ? 'mt-touch-btn h-[26px] px-1.5 rounded border border-violet-600 bg-violet-600 text-white text-[10px] font-bold shrink-0'
        : 'mt-touch-btn h-[26px] px-1.5 rounded border border-violet-300 bg-violet-50 hover:bg-violet-100 text-[10px] font-bold text-violet-800 shrink-0';
    }
    const lockBtn = document.getElementById('btn-mt-poi-lock');
    if (lockBtn) {
      lockBtn.classList.toggle('hidden', armedList.length === 0);
      lockBtn.textContent = ui.poiLocked ? '🔒 Locked' : '🔓 Drag ON';
      lockBtn.className = `${armedList.length === 0 ? 'hidden ' : ''}mt-touch-btn h-[26px] px-1.5 rounded border text-[10px] font-bold shrink-0 ${ui.poiLocked ? 'border-slate-300 bg-slate-100 hover:bg-slate-200 text-slate-700' : 'border-amber-500 bg-amber-500 hover:bg-amber-600 text-white'}`;
    }
    const visBtn = document.getElementById('btn-mt-poi-vis');
    if (visBtn) {
      visBtn.classList.toggle('hidden', armedList.length === 0);
      visBtn.textContent = ui.poiVisible ? '👁️ Lines' : '🙈 Hidden';
      visBtn.className = `${armedList.length === 0 ? 'hidden ' : ''}mt-touch-btn h-[26px] px-1.5 rounded border text-[10px] font-bold shrink-0 ${ui.poiVisible ? 'border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700' : 'border-slate-300 bg-slate-200 hover:bg-slate-300 text-slate-600'}`;
    }

    if (ui.mssDraft && String(ui.mssDraft.symbol || '').toUpperCase() === actSym.toUpperCase()) {
      const d = ui.mssDraft;
      const isBuy = d.direction === 'BUY';
      bar.className = 'flex flex-wrap items-center justify-between gap-1.5 px-2 py-1 rounded border border-violet-500 bg-violet-50 text-[10px] font-mono';
      bar.innerHTML = `
        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
          <span class="font-extrabold text-violet-900">🎯 DRAG POI MSS #${d.triggerId}</span>
          <span class="px-1.5 py-0.5 rounded text-[9.5px] font-extrabold ${isBuy ? 'bg-blue-600 text-white' : 'bg-slate-900 text-white'}">${d.direction}</span>
          <span class="font-extrabold text-slate-900">@ ${fmtNum(d.price, digits)}</span>
          <span class="text-slate-600 truncate">Drag purple line or tap chart, then Apply</span>
        </div>
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" id="btn-mt-mss-confirm" class="mt-touch-btn h-6 px-2.5 rounded bg-violet-600 hover:bg-violet-700 text-white font-extrabold text-[10px]">✓ Apply MSS</button>
          <button type="button" id="btn-mt-mss-cancel" class="mt-touch-btn h-6 px-1.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-[10px]">✕</button>
        </div>`;
      bar.classList.remove('hidden');
      return;
    }

    if (ui.dzDraft && String(ui.dzDraft.symbol || '').toUpperCase() === actSym.toUpperCase()) {
      const d = ui.dzDraft;
      const isBuy = d.direction === 'BUY';
      bar.className = 'flex flex-wrap items-center justify-between gap-1.5 px-2 py-1 rounded border border-orange-500 bg-orange-50 text-[10px] font-mono';
      bar.innerHTML = `
        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
          <span class="font-extrabold text-orange-900">☣ DRAG DEAD ZONE #${d.triggerId}</span>
          <span class="px-1.5 py-0.5 rounded text-[9.5px] font-extrabold ${isBuy ? 'bg-blue-600 text-white' : 'bg-slate-900 text-white'}">${d.direction}</span>
          <span class="font-extrabold text-slate-900">@ ${fmtNum(d.price, digits)}</span>
          <span class="text-slate-600 truncate">Drag orange line or tap chart, then Apply</span>
        </div>
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" id="btn-mt-dz-confirm" class="mt-touch-btn h-6 px-2.5 rounded bg-orange-600 hover:bg-orange-700 text-white font-extrabold text-[10px]">✓ Apply Dead Zone</button>
          <button type="button" id="btn-mt-dz-cancel" class="mt-touch-btn h-6 px-1.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-[10px]">✕</button>
        </div>`;
      bar.classList.remove('hidden');
      return;
    }

    if (ui.poiDraft && String(ui.poiDraft.symbol || '').toUpperCase() === actSym.toUpperCase()) {
      const d = ui.poiDraft;
      const isBuy = d.direction === 'BUY';
      const isDirect = d.triggerMode === 'DIRECT_MSS';
      const tfChoices = ['M1', 'M3', 'M5', 'M15', 'M30', 'H1', 'H4'];
      const tfOpts = tfChoices
        .map((tf) => `<option value="${tf}" ${tf === d.mssTf ? 'selected' : ''}>${tf}</option>`)
        .join('');
      bar.className = isDirect
        ? 'flex flex-wrap items-center justify-between gap-1.5 px-2 py-1 rounded border border-violet-400 bg-violet-50 text-[10px] font-mono'
        : 'flex flex-wrap items-center justify-between gap-1.5 px-2 py-1 rounded border border-amber-400 bg-amber-50 text-[10px] font-mono';
      bar.innerHTML = `
        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
          <span class="font-extrabold ${isDirect ? 'text-violet-900' : 'text-amber-900'}">${isDirect ? '🎯 MSS TRIGGER' : '⚡ DRAG POI'}</span>
          <button type="button" id="btn-mt-poi-flip" class="mt-touch-btn h-5 px-1.5 rounded text-[9.5px] font-extrabold ${isBuy ? 'bg-blue-600 text-white' : 'bg-slate-900 text-white'}" title="Click to toggle BUY / SELL">${d.direction}</button>
          <span class="font-extrabold text-slate-900">@ ${fmtNum(d.price, digits)}</span>
          <label class="inline-flex items-center gap-1 text-slate-700 font-bold">
            <span>TF</span>
            <select id="mt-poi-tf" class="h-5 px-1 rounded border border-slate-300 bg-white text-[10px] font-mono font-bold text-slate-900">${tfOpts}</select>
          </label>
          <span class="text-slate-600 truncate">${isDirect ? `Close Break → OB SL · 1:${rrVal}` : `Touch → MSS → OB SL · 1:${rrVal}`}</span>
        </div>
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" id="btn-mt-poi-confirm" class="mt-touch-btn h-6 px-2 rounded ${isDirect ? 'bg-violet-600 hover:bg-violet-700' : 'bg-emerald-600 hover:bg-emerald-700'} text-white font-extrabold text-[10px]">${isDirect ? 'Arm MSS' : 'Arm Auto'}</button>
          <button type="button" id="btn-mt-poi-cancel-draft" class="mt-touch-btn h-6 px-1.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-[10px]">✕</button>
        </div>`;
      bar.classList.remove('hidden');
      return;
    }

    if (armedList.length > 0 && window.innerWidth >= 1024 && !ui.fullscreen) {
      const tr = armedList[0];
      const st = String(tr.status || '').toUpperCase();
      const isDirect = String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
      const isTouched = st === 'TOUCHED';
      const isWaitFibo = st === 'WAIT_FIBO';
      const isBuy = String(tr.direction || '').toUpperCase() === 'BUY';
      bar.className = (isDirect || isTouched || isWaitFibo)
        ? 'flex flex-wrap items-center justify-between gap-1.5 px-2 py-1 rounded border border-violet-300 bg-violet-50 text-[10px] font-mono'
        : 'flex flex-wrap items-center justify-between gap-1.5 px-2 py-1 rounded border border-amber-300 bg-amber-50/90 text-[10px] font-mono';
      const stMeta = formatTriggerStatus(tr);
      const badgeTxt = stMeta.label;
      const hasDz = Number(tr.dead_zone_price) > 0;
      const hasMm = !isDirect && Number(tr.manual_mss_price) > 0;
      const canManualMss = !isDirect && (st === 'ARMED' || st === 'TOUCHED');
      const descTxt = isWaitFibo
        ? esc(tr.note || `MSS Broken · Waiting 50% Retrace @ ${fmtNum(tr.fibo_50, digits)}`)
        : isDirect
          ? `Drag line · Watch <strong>${tr.mss_timeframe} close break</strong> → 50% Fibo (1:${tr.rr_ratio})`
          : isTouched
            ? `POI Hit · Waiting <strong>${tr.mss_timeframe} ${hasMm ? 'Manual MSS' : 'MSS'}</strong> → 50% Fibo (1:${tr.rr_ratio})`
            : `Drag line · Watch <strong>${tr.mss_timeframe} ${hasMm ? 'Manual MSS' : 'MSS'}</strong> → 50% Fibo (1:${tr.rr_ratio})`;
      const extraBadge = armedList.length > 1
        ? `<span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-slate-200 text-slate-800">+${armedList.length - 1} more</span>`
        : '';
      bar.innerHTML = `
        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
          <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${stMeta.solidCls}">${badgeTxt}</span>
          ${extraBadge}
          <span class="px-1 py-0.5 rounded text-[9px] font-extrabold ${isBuy ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${tr.direction}</span>
          <span class="font-extrabold text-slate-900">@ ${fmtNum(isWaitFibo && tr.fibo_50 ? tr.fibo_50 : tr.poi_price, digits)}</span>
          ${hasDz ? `<span class="px-1.5 py-0.5 rounded bg-orange-100 text-orange-800 font-bold text-[9px]">DZ ${fmtNum(tr.dead_zone_price, digits)}</span>` : ''}
          ${hasMm ? `<span class="px-1.5 py-0.5 rounded bg-violet-100 text-violet-800 font-bold text-[9px]">MSS ${fmtNum(tr.manual_mss_price, digits)}</span>` : ''}
          <span class="text-slate-600 truncate">${descTxt}</span>
        </div>
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" data-mt-poi-lock-toggle class="mt-touch-btn h-6 px-2 rounded border ${ui.poiLocked ? 'border-slate-300 bg-white hover:bg-slate-100 text-slate-700' : 'border-amber-500 bg-amber-500 text-white hover:bg-amber-600'} font-bold text-[10px]" title="Toggle Drag Lock on Armed POI & Dead Zone">${ui.poiLocked ? '🔒 Locked' : '🔓 Drag ON'}</button>
          <button type="button" data-mt-poi-vis-toggle class="mt-touch-btn h-6 px-2 rounded border ${ui.poiVisible ? 'border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700' : 'border-slate-300 bg-slate-200 text-slate-700'} font-bold text-[10px]" title="Hide/Show Armed POI & Dead Zone lines on chart">${ui.poiVisible ? '👁️ Hide' : '👁️ Show'}</button>
          ${canManualMss ? `<button type="button" data-mt-manual-mss="${Number(tr.id)}" class="mt-touch-btn h-6 px-2 rounded border ${hasMm ? 'border-violet-600 bg-violet-600 text-white hover:bg-violet-700' : 'border-violet-300 bg-violet-50 hover:bg-violet-100 text-violet-800'} font-bold text-[10px]" title="Set or Clear Manual MSS level for this POI (empty = Auto MSS)">${hasMm ? '✕ MSS' : 'MSS'}</button>` : ''}
          ${(String(tr.sl_source || '').toUpperCase() === 'MANUAL' && !isWaitFibo) ? `<button type="button" data-mt-reset-auto-sl="${Number(tr.id)}" class="mt-touch-btn h-6 px-2 rounded border border-rose-400 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[10px]" title="Reset Manual PREVIEW EST SL back to Auto Main-TF Swing">↺ Auto SL</button>` : ''}
          <button type="button" data-mt-dead-zone="${Number(tr.id)}" class="mt-touch-btn h-6 px-2 rounded border ${hasDz ? 'border-orange-500 bg-orange-500 text-white hover:bg-orange-600' : 'border-orange-300 bg-orange-50 hover:bg-orange-100 text-orange-800'} font-bold text-[10px]">${hasDz ? '✕ Dead Zone' : 'Dead Zone'}</button>
          <button type="button" data-mt-cancel-poi="${Number(tr.id)}" class="mt-touch-btn h-6 px-2 rounded border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[10px]">✕ Disarm</button>
        </div>`;
      bar.classList.remove('hidden');
      return;
    }

    bar.classList.add('hidden');
    bar.innerHTML = '';
  }

  // ---------- Interactive Mouse + Touch Chart Line Dragging (Pre-Trade & Post-Trade) ----------
  function getDraggableTargets() {
    const targets = [];

    // 0) Draggable Auto POI -> MSS & Dead Zone draft lines (drafts ALWAYS draggable; armed lines respect poiLocked & poiVisible)
    if (ui.poiDraft && ui.poiLines.draft && Number(ui.poiDraft.price) > 0) {
      targets.push({ mode: 'poi_draft', field: 'poi', price: Number(ui.poiDraft.price), line: ui.poiLines.draft });
    }
    if (ui.dzDraft && ui.poiLines.dzDraft && Number(ui.dzDraft.price) > 0) {
      targets.push({ mode: 'dz_draft', field: 'dead zone', triggerId: ui.dzDraft.triggerId, price: Number(ui.dzDraft.price), line: ui.poiLines.dzDraft });
    }
    if (ui.mssDraft && ui.poiLines.mssDraft && Number(ui.mssDraft.price) > 0) {
      targets.push({ mode: 'mss_draft', field: 'manual mss', triggerId: ui.mssDraft.triggerId, price: Number(ui.mssDraft.price), line: ui.poiLines.mssDraft });
    }
    if (ui.poiVisible && !ui.poiLocked) {
      (ui.poiLines.armed || []).forEach((it) => {
        if (!it || !it.line || !(Number(it.price) > 0)) return;
        if (it.isPreviewTp) return;
        if (it.isDeadZone) {
          targets.push({ mode: 'poi_dead_zone', field: 'dead zone', triggerId: it.id, price: Number(it.price), line: it.line });
          return;
        }
        if (it.isManualMss) {
          targets.push({ mode: 'poi_manual_mss', field: 'manual mss', triggerId: it.id, price: Number(it.price), line: it.line });
          return;
        }
        if (it.isPreviewEstSl) {
          targets.push({
            mode: 'poi_preview_sl',
            field: 'est sl',
            triggerId: it.id,
            direction: String((it.trigger && it.trigger.direction) || 'BUY').toUpperCase(),
            price: Number(it.price),
            line: it.line,
          });
          return;
        }
        if (it.isPreviewSl && String((it.trigger && it.trigger.status) || '').toUpperCase() === 'WAIT_FIBO') {
          targets.push({
            mode: 'poi_wait_sl',
            field: 'sl',
            triggerId: it.id,
            direction: String((it.trigger && it.trigger.direction) || 'BUY').toUpperCase(),
            fibo50: Number((it.trigger && it.trigger.fibo_50) || 0),
            mssLvl: Number(it.mssLvl || (it.trigger && it.trigger.mss_level) || 0),
            fiboLine: it.fiboLine || null,
            rr: Number(it.rr || (it.trigger && it.trigger.rr_ratio) || 2.0),
            tpLine: it.tpLine || null,
            price: Number(it.price),
            line: it.line,
          });
        } else if (!it.isPreviewSl && String((it.trigger && it.trigger.status) || '').toUpperCase() !== 'WAIT_FIBO') {
          targets.push({ mode: 'poi_armed', field: 'poi', triggerId: it.id, price: Number(it.price), line: it.line });
        }
      });
    }

    if (!ui.linesVisible || ui.slTpLocked) return targets;

    // 1) Post-trade open position or pending order on active symbol
    const active = getActiveDeskTrade();
    if (active && active.onActiveChart) {
      const it = active.item;
      const mode = active.kind === 'pending' ? 'pending' : 'open';
      const tk = Number(it.ticket);
      const dir = String(it.direction || '').toUpperCase() || (String(it.order_type || '').startsWith('BUY') ? 'BUY' : 'SELL');
      if (Number(it.sl) > 0 && ui.positionLines.sl) {
        targets.push({ mode, field: 'sl', price: Number(it.sl), ticket: tk, direction: dir, entryPrice: Number(it.entry_price || 0), line: ui.positionLines.sl });
      }
      if (Number(it.tp) > 0 && ui.positionLines.tp) {
        targets.push({ mode, field: 'tp', price: Number(it.tp), ticket: tk, direction: dir, entryPrice: Number(it.entry_price || 0), line: ui.positionLines.tp });
      }
      if (mode === 'pending' && Number(it.entry_price) > 0 && ui.positionLines.entry) {
        targets.push({ mode, field: 'entry', price: Number(it.entry_price), ticket: tk, direction: dir, entryPrice: Number(it.entry_price || 0), line: ui.positionLines.entry });
      }
    }

    // 2) Pre-trade SL, TP, and Pending Entry lines
    const slVal = parseFloat((document.getElementById('mt-input-sl') || {}).value);
    const enVal = parseFloat((document.getElementById('mt-input-entry') || {}).value);
    if (Number.isFinite(slVal) && slVal > 0 && ui.previewLines.sl) {
      targets.push({ mode: 'pre', field: 'sl', price: slVal, line: ui.previewLines.sl });
    }
    if (ui.previewLines.tp) {
      const calc = computeOrderCalc();
      if (calc && Number.isFinite(calc.tp) && calc.tp > 0) {
        targets.push({ mode: 'pre', field: 'tp', price: calc.tp, line: ui.previewLines.tp });
      }
    }
    if (ui.orderMode === 'pending' && Number.isFinite(enVal) && enVal > 0 && ui.previewLines.entry) {
      targets.push({ mode: 'pre', field: 'entry', price: enVal, line: ui.previewLines.entry });
    }

    return targets;
  }

  function findHitDragTarget(relY, isTouch) {
    if (!ui.primaryHandle || !ui.primaryHandle.candleSeries) return null;
    const cs = ui.primaryHandle.candleSeries;
    const threshold = isTouch ? 26 : 20;
    let best = null;
    let bestDist = Infinity;
    getDraggableTargets().forEach((t) => {
      const py = cs.priceToCoordinate(t.price);
      if (py === null || py === undefined || !Number.isFinite(py)) return;
      const dist = Math.abs(relY - py);
      if (dist <= threshold && dist < bestDist) {
        bestDist = dist;
        best = t;
      }
    });
    return best;
  }

  function setDragPill(text) {
    const pill = document.getElementById('mt-drag-pill');
    if (!pill) return;
    if (!text) {
      pill.classList.add('hidden');
      pill.textContent = '';
    } else {
      pill.textContent = text;
      pill.classList.remove('hidden');
    }
  }

  function bindChartInteractions(handle) {
    if (!handle || !handle.chart || !handle.candleSeries || handle._mtInteractionsBound) return;
    handle._mtInteractionsBound = true;
    const container = handle.container;
    const cs = handle.candleSeries;
    const chart = handle.chart;

    const applyChartTapPrice = (rawPrice) => {
      if (!ui.tapMode) return false;
      if (rawPrice === null || rawPrice === undefined || !Number.isFinite(Number(rawPrice)) || Number(rawPrice) <= 0) return false;
      const digits = getDigits();
      const rounded = roundPx(rawPrice, digits);
      if (ui.tapMode === 'sl') {
        const spec = ui.snapshot && ui.snapshot.symbol_spec;
        const isBuy = ui.side === 'BUY';
        const enInput = parseFloat((document.getElementById('mt-input-entry') || {}).value);
        const refEntry = ui.orderMode === 'instant'
          ? Number(isBuy ? (spec && spec.ask) : (spec && spec.bid))
          : enInput;
        if (Number.isFinite(refEntry) && refEntry > 0) {
          if (isBuy && rounded >= refEntry) {
            S().showToast(`BUY SL must be below ${fmtNum(refEntry, digits)} — tap below price`, true);
            return true;
          }
          if (!isBuy && rounded <= refEntry) {
            S().showToast(`SELL SL must be above ${fmtNum(refEntry, digits)} — tap above price`, true);
            return true;
          }
        }
        const slEl = document.getElementById('mt-input-sl');
        if (slEl) slEl.value = String(rounded);
        ui.activeNCandle = null;
        highlightNCandleButtons();
        if (!ui.linesVisible) setLinesVisible(true);
        S().showToast(`Stop-Loss set to ${fmtNum(rounded, digits)} from chart`);
      } else if (ui.tapMode === 'entry') {
        const enEl = document.getElementById('mt-input-entry');
        if (enEl) enEl.value = String(rounded);
        if (!ui.linesVisible) setLinesVisible(true);
        S().showToast(`Pending Entry set to ${fmtNum(rounded, digits)} from chart`);
      } else if (ui.tapMode === 'poi' && ui.poiDraft) {
        ui.poiDraft.price = rounded;
        updatePoiPriceLines();
        renderPoiBar();
        S().showToast(`POI trigger moved to ${fmtNum(rounded, digits)} — drag or click Arm Auto`);
        setTapMode(null);
        return true;
      } else if (ui.tapMode === 'dz' && ui.dzDraft) {
        ui.dzDraft.price = rounded;
        updatePoiPriceLines();
        renderPoiBar();
        S().showToast(`Dead Zone moved to ${fmtNum(rounded, digits)} — drag to fine-tune or click Apply Dead Zone`);
        return true;
      } else if (ui.tapMode === 'poi_mss' && ui.mssDraft) {
        ui.mssDraft.price = rounded;
        updatePoiPriceLines();
        renderPoiBar();
        S().showToast(`Manual MSS moved to ${fmtNum(rounded, digits)} — drag to fine-tune or click Apply MSS`);
        return true;
      }
      setTapMode(null);
      recalcOrderPreview();
      return true;
    };

    // 1) Tap-to-Set Click (SL / Entry) — suppressed right after dragging or pointerup tap
    chart.subscribeClick((param) => {
      if (Date.now() < ui.suppressClickUntil) return;
      if (!ui.tapMode || !param || !param.point) return;
      const price = cs.coordinateToPrice(param.point.y);
      applyChartTapPrice(price);
    });

    const getRelY = (clientY) => clientY - container.getBoundingClientRect().top;

    const finishDrag = async () => {
      const d = ui.drag;
      if (!d) return;
      ui.drag = null;
      container.style.touchAction = '';
      container.style.cursor = 'crosshair';
      chart.applyOptions({ handleScroll: true, handleScale: true });
      setDragPill(null);
      ui.suppressClickUntil = Date.now() + 260;

      if (!d.moved || !Number.isFinite(d.currentPrice) || d.currentPrice <= 0) return;

      const t = d.target;
      if (t.mode === 'poi_draft') {
        if (ui.poiDraft) {
          ui.poiDraft.price = roundPx(d.currentPrice, getDigits());
          updatePoiPriceLines();
          renderPoiBar();
        }
        return;
      }
      if (t.mode === 'dz_draft') {
        if (ui.dzDraft) {
          ui.dzDraft.price = roundPx(d.currentPrice, getDigits());
          updatePoiPriceLines();
          renderPoiBar();
        }
        return;
      }
      if (t.mode === 'mss_draft') {
        if (ui.mssDraft) {
          ui.mssDraft.price = roundPx(d.currentPrice, getDigits());
          updatePoiPriceLines();
          renderPoiBar();
        }
        return;
      }
      if (t.mode === 'poi_armed') {
        const px = roundPx(d.currentPrice, getDigits());
        const res = await sendManualCommand('UPDATE_MSS_TRIGGER', { id: t.triggerId, poi_price: px });
        if (!res || !res.ok) {
          updatePoiPriceLines();
        }
        return;
      }
      if (t.mode === 'poi_dead_zone') {
        const px = roundPx(d.currentPrice, getDigits());
        const res = await sendManualCommand('UPDATE_MSS_TRIGGER', { id: t.triggerId, dead_zone_price: px });
        if (!res || !res.ok) {
          updatePoiPriceLines();
        }
        return;
      }
      if (t.mode === 'poi_manual_mss') {
        const px = roundPx(d.currentPrice, getDigits());
        const res = await sendManualCommand('UPDATE_MSS_TRIGGER', { id: t.triggerId, manual_mss_price: px });
        if (!res || !res.ok) {
          updatePoiPriceLines();
        }
        return;
      }
      if (t.mode === 'poi_preview_sl') {
        const px = roundPx(d.currentPrice, getDigits());
        const res = await sendManualCommand('UPDATE_MSS_TRIGGER', { id: t.triggerId, sl_price: px });
        if (!res || !res.ok) {
          updatePoiPriceLines();
        }
        return;
      }
      if (t.mode === 'poi_wait_sl') {
        const px = roundPx(d.currentPrice, getDigits());
        const isBuy = t.direction === 'BUY';
        const refLvl = t.mssLvl > 0 ? t.mssLvl : t.fibo50;
        if (refLvl > 0 && ((isBuy && px >= refLvl) || (!isBuy && px <= refLvl))) {
          S().showToast(`EST SL must be ${isBuy ? 'below HH' : 'above LL'} (${refLvl})`, true);
          updatePoiPriceLines();
          return;
        }
        const res = await sendManualCommand('UPDATE_MSS_TRIGGER', { id: t.triggerId, sl_price: px });
        if (!res || !res.ok) {
          updatePoiPriceLines();
        }
        return;
      }
      if (t.mode === 'open' || t.mode === 'pending') {
        const spec = (ui.snapshot && ui.snapshot.symbol_spec) || {};
        const digits = getDigits();
        const bid = Number(spec.bid || 0);
        const ask = Number(spec.ask || 0);
        const minDist = Math.max(Number(spec.min_stop_dist || 0), Number(spec.point || 0));
        const isBuy = t.direction === 'BUY';
        const px = roundPx(d.currentPrice, digits);

        // Client-side broker min stop distance guard before firing MT5 command
        if (t.mode === 'open' && bid > 0 && ask > 0) {
          if (t.field === 'sl') {
            if (isBuy && px >= (bid - minDist)) {
              S().showToast(`Invalid BUY SL: must stay below Bid - MinStop (${fmtNum(bid - minDist, digits)})`, true);
              updatePositionPriceLines();
              return;
            }
            if (!isBuy && px <= (ask + minDist)) {
              S().showToast(`Invalid SELL SL: must stay above Ask + MinStop (${fmtNum(ask + minDist, digits)})`, true);
              updatePositionPriceLines();
              return;
            }
          } else if (t.field === 'tp') {
            if (isBuy && px <= (bid + minDist)) {
              S().showToast(`Invalid BUY TP: must stay above Bid + MinStop (${fmtNum(bid + minDist, digits)})`, true);
              updatePositionPriceLines();
              return;
            }
            if (!isBuy && px >= (ask - minDist)) {
              S().showToast(`Invalid SELL TP: must stay below Ask - MinStop (${fmtNum(ask - minDist, digits)})`, true);
              updatePositionPriceLines();
              return;
            }
          }
        }

        const payload = { ticket: t.ticket };
        if (t.field === 'sl') payload.sl_price = px;
        if (t.field === 'tp') payload.tp_price = px;
        if (t.field === 'entry') payload.entry_price = px;

        const res = await sendManualCommand('MODIFY_SL_TP', payload);
        if (!res || !res.ok) {
          updatePositionPriceLines();
        }
      }
    };

    // 2) PointerDown (Mouse + Touch unified) — also handles reliable Tap SL/Entry anywhere on canvas
    let tapStart = null;
    container.addEventListener('pointerdown', (e) => {
      if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') return;
      const relY = getRelY(e.clientY);
      if (ui.tapMode === 'sl' || ui.tapMode === 'entry') {
        tapStart = { x: e.clientX, y: e.clientY, relY, id: e.pointerId };
        return;
      }
      const hit = findHitDragTarget(relY, e.pointerType === 'touch');
      if (!hit) return;

      e.preventDefault();
      e.stopPropagation();
      ui.drag = {
        target: hit,
        currentPrice: hit.price,
        moved: false,
        pointerId: e.pointerId,
      };
      container.style.touchAction = 'none';
      container.style.cursor = 'ns-resize';
      chart.applyOptions({ handleScroll: false, handleScale: false });
      try { container.setPointerCapture(e.pointerId); } catch (_) {}
      setDragPill(`Dragging ${hit.field.toUpperCase()}: ${fmtNum(hit.price, getDigits())}`);
    });

    container.addEventListener('pointermove', (e) => {
      const relY = getRelY(e.clientY);
      if (!ui.drag) {
        if (e.pointerType === 'mouse') {
          const hover = findHitDragTarget(relY, false);
          container.style.cursor = hover ? 'ns-resize' : 'crosshair';
        }
        return;
      }
      e.preventDefault();
      const rawPx = cs.coordinateToPrice(relY);
      if (rawPx === null || rawPx === undefined || !Number.isFinite(Number(rawPx)) || Number(rawPx) <= 0) return;
      const digits = getDigits();
      const px = roundPx(rawPx, digits);
      ui.drag.currentPrice = px;
      ui.drag.moved = true;

      const t = ui.drag.target;
      const dragTag = t.mode === 'pre'
        ? ''
        : (t.mode === 'poi_draft' || t.mode === 'poi_armed'
            ? 'POI '
            : t.mode === 'poi_dead_zone' || t.mode === 'poi_manual_mss'
              ? `#${t.triggerId} `
              : (t.mode === 'poi_wait_sl' || t.mode === 'poi_preview_sl')
                ? `#${t.triggerId} EST `
                : '#' + t.ticket + ' ');
      setDragPill(`Dragging ${dragTag}${t.field.toUpperCase()}: ${fmtNum(px, digits)}`);

      if (t.mode === 'poi_draft') {
        if (ui.poiDraft) {
          ui.poiDraft.price = px;
          renderPoiBar();
        }
        if (t.line) {
          try { t.line.applyOptions({ price: px }); } catch (_) {}
        }
      } else if (t.mode === 'poi_armed' || t.mode === 'poi_wait_sl' || t.mode === 'poi_preview_sl' || t.mode === 'poi_dead_zone' || t.mode === 'poi_manual_mss') {
        if (t.line) {
          try { t.line.applyOptions({ price: px }); } catch (_) {}
        }
        if (t.mode === 'poi_wait_sl' && (t.mssLvl > 0 || t.fibo50 > 0)) {
          const isBuyD = t.direction === 'BUY';
          const newFibo50 = t.mssLvl > 0 ? roundPx((t.mssLvl + px) * 0.5, digits) : t.fibo50;
          const slDistD = isBuyD ? (newFibo50 - px) : (px - newFibo50);
          if (slDistD > 0) {
            if (t.fiboLine && t.mssLvl > 0) {
              try { t.fiboLine.applyOptions({ price: newFibo50 }); } catch (_) {}
            }
            if (t.tpLine) {
              const newTp = roundPx(isBuyD ? (newFibo50 + slDistD * (t.rr || 2.0)) : (newFibo50 - slDistD * (t.rr || 2.0)), digits);
              try { t.tpLine.applyOptions({ price: newTp }); } catch (_) {}
            }
          }
        }
      } else if (t.mode === 'pre') {
        if (t.field === 'sl') {
          const slEl = document.getElementById('mt-input-sl');
          if (slEl) slEl.value = String(px);
          ui.activeNCandle = null;
          highlightNCandleButtons();
          recalcOrderPreview();
        } else if (t.field === 'entry') {
          const enEl = document.getElementById('mt-input-entry');
          if (enEl) enEl.value = String(px);
          recalcOrderPreview();
        } else if (t.field === 'tp') {
          const calc = computeOrderCalc();
          if (calc && Number.isFinite(calc.entry) && Number.isFinite(calc.slDist) && calc.slDist > 0) {
            const isBuy = ui.side === 'BUY';
            const dist = isBuy ? (px - calc.entry) : (calc.entry - px);
            if (dist > 0) {
              const newRr = Math.max(0.2, Number((dist / calc.slDist).toFixed(2)));
              ui.rrRatio = newRr;
              ui.rrOverridden = true;
              const rrEl = document.getElementById('mt-input-rr');
              if (rrEl) rrEl.value = String(newRr);
              syncRrButtons(newRr);
              recalcOrderPreview();
            }
          }
        }
      } else if (t.line) {
        try { t.line.applyOptions({ price: px }); } catch (_) {}
      }
    });

    container.addEventListener('pointerup', (e) => {
      if (tapStart && tapStart.id === e.pointerId) {
        const dx = Math.abs(e.clientX - tapStart.x);
        const dy = Math.abs(e.clientY - tapStart.y);
        const relY = getRelY(e.clientY);
        tapStart = null;
        if (dx < 10 && dy < 10 && (ui.tapMode === 'sl' || ui.tapMode === 'entry')) {
          const price = cs.coordinateToPrice(relY);
          if (applyChartTapPrice(price)) {
            ui.suppressClickUntil = Date.now() + 350;
          }
          return;
        }
      }
      finishDrag();
    });
    container.addEventListener('pointercancel', () => { tapStart = null; finishDrag(); });
    window.addEventListener('pointerup', finishDrag);

    // Extra mobile Safari/Chrome touchmove guard so dragging never scrolls the page
    container.addEventListener('touchmove', (e) => {
      if (ui.drag) e.preventDefault();
    }, { passive: false });
  }

  // ---------- Lightweight Indicator Calculations (Exness/TV Supertrend 10/3, RSI 14 w/ 40-60, MACD 12/26/9, ADX 14) ----------
  function computeSupertrendExness(candles, atrPeriod = 10, factor = 3.0) {
    const n = Array.isArray(candles) ? candles.length : 0;
    if (n < atrPeriod + 2) return { line: [], markers: [], lastDir: 0 };
    const tr = new Array(n).fill(0);
    for (let i = 0; i < n; i++) {
      const h = Number(candles[i].high);
      const l = Number(candles[i].low);
      if (i === 0) {
        tr[i] = h - l;
      } else {
        const pc = Number(candles[i - 1].close);
        tr[i] = Math.max(h - l, Math.abs(h - pc), Math.abs(l - pc));
      }
    }
    const atr = new Array(n).fill(NaN);
    let sTr = 0;
    for (let i = 0; i < atrPeriod; i++) sTr += tr[i];
    atr[atrPeriod - 1] = sTr / atrPeriod;
    for (let i = atrPeriod; i < n; i++) {
      atr[i] = (atr[i - 1] * (atrPeriod - 1) + tr[i]) / atrPeriod;
    }

    const upper = new Array(n).fill(NaN);
    const lower = new Array(n).fill(NaN);
    const stVal = new Array(n).fill(NaN);
    const dir = new Array(n).fill(1);
    const markers = [];

    for (let i = atrPeriod - 1; i < n; i++) {
      const h = Number(candles[i].high);
      const l = Number(candles[i].low);
      const c = Number(candles[i].close);
      const src = (h + l) * 0.5;
      let uBand = src + factor * atr[i];
      let lBand = src - factor * atr[i];

      if (i === atrPeriod - 1) {
        upper[i] = uBand;
        lower[i] = lBand;
        dir[i] = c >= src ? 1 : -1;
        stVal[i] = dir[i] === 1 ? lower[i] : upper[i];
      } else {
        const prevC = Number(candles[i - 1].close);
        const prevU = upper[i - 1];
        const prevL = lower[i - 1];
        lBand = (lBand > prevL || prevC < prevL) ? lBand : prevL;
        uBand = (uBand < prevU || prevC > prevU) ? uBand : prevU;
        upper[i] = uBand;
        lower[i] = lBand;

        if (stVal[i - 1] === prevU) {
          dir[i] = c > uBand ? 1 : -1;
        } else {
          dir[i] = c < lBand ? -1 : 1;
        }
        stVal[i] = dir[i] === 1 ? lBand : uBand;

        if (dir[i] !== dir[i - 1]) {
          markers.push({
            time: candles[i].time,
            position: dir[i] === 1 ? 'belowBar' : 'aboveBar',
            color: dir[i] === 1 ? '#10b981' : '#ef4444',
            shape: dir[i] === 1 ? 'arrowUp' : 'arrowDown',
            text: dir[i] === 1 ? 'BUY' : 'SELL',
            size: 1,
          });
        }
      }
    }

    // Single LineSeries with transparent color on flip bar -> zero diagonal/vertical jump lines!
    const line = [];
    for (let i = atrPeriod - 1; i < n; i++) {
      const nextFlips = (i + 1 < n) && (dir[i + 1] !== dir[i]);
      const col = nextFlips ? 'rgba(0, 0, 0, 0)' : (dir[i] === 1 ? '#10b981' : '#ef4444');
      line.push({ time: candles[i].time, value: stVal[i], color: col });
    }
    return { line, markers, lastDir: dir[n - 1] };
  }

  function computeAdxSeries(candles, period = 14) {
    const n = Array.isArray(candles) ? candles.length : 0;
    if (n < period * 2 + 2) return { adx: [], pdi: [], mdi: [], lastAdx: null, lastPdi: null, lastMdi: null };
    const tr = new Array(n).fill(0);
    const dmP = new Array(n).fill(0);
    const dmM = new Array(n).fill(0);
    for (let i = 1; i < n; i++) {
      const h = Number(candles[i].high);
      const l = Number(candles[i].low);
      const ph = Number(candles[i - 1].high);
      const pl = Number(candles[i - 1].low);
      const pc = Number(candles[i - 1].close);
      tr[i] = Math.max(h - l, Math.abs(h - pc), Math.abs(l - pc));
      const upM = h - ph;
      const dnM = pl - l;
      dmP[i] = (upM > dnM && upM > 0) ? upM : 0;
      dmM[i] = (dnM > upM && dnM > 0) ? dnM : 0;
    }

    let rTr = 0, rP = 0, rM = 0;
    for (let i = 1; i <= period; i++) {
      rTr += tr[i];
      rP += dmP[i];
      rM += dmM[i];
    }
    const pdiArr = new Array(n).fill(NaN);
    const mdiArr = new Array(n).fill(NaN);
    const dxArr = new Array(n).fill(NaN);
    for (let i = period; i < n; i++) {
      if (i > period) {
        rTr = rTr - rTr / period + tr[i];
        rP = rP - rP / period + dmP[i];
        rM = rM - rM / period + dmM[i];
      }
      const pdi = rTr > 0 ? (100 * rP) / rTr : 0;
      const mdi = rTr > 0 ? (100 * rM) / rTr : 0;
      pdiArr[i] = pdi;
      mdiArr[i] = mdi;
      const denom = pdi + mdi;
      dxArr[i] = denom > 0 ? (100 * Math.abs(pdi - mdi)) / denom : 0;
    }

    const adxArr = new Array(n).fill(NaN);
    let dxSum = 0;
    for (let i = period; i < period * 2; i++) dxSum += dxArr[i];
    adxArr[period * 2 - 1] = dxSum / period;
    for (let i = period * 2; i < n; i++) {
      adxArr[i] = (adxArr[i - 1] * (period - 1) + dxArr[i]) / period;
    }

    const adx = [];
    const pdi = [];
    const mdi = [];
    let lastAdx = null, lastPdi = null, lastMdi = null;
    for (let i = 0; i < n; i++) {
      const t = candles[i].time;
      if (Number.isFinite(adxArr[i])) {
        const v = Number(adxArr[i].toFixed(2));
        adx.push({ time: t, value: v });
        lastAdx = Number(adxArr[i].toFixed(1));
      } else {
        adx.push({ time: t });
      }
      if (Number.isFinite(pdiArr[i])) {
        pdi.push({ time: t, value: Number(pdiArr[i].toFixed(2)) });
        mdi.push({ time: t, value: Number(mdiArr[i].toFixed(2)) });
        lastPdi = Number(pdiArr[i].toFixed(1));
        lastMdi = Number(mdiArr[i].toFixed(1));
      } else {
        pdi.push({ time: t });
        mdi.push({ time: t });
      }
    }
    return { adx, pdi, mdi, lastAdx, lastPdi, lastMdi };
  }

  function computeRsiSeries(candles, period = 14) {
    const n = Array.isArray(candles) ? candles.length : 0;
    if (n < period + 2) return { data: [], last: null };
    const data = [];
    let avgG = 0;
    let avgL = 0;
    for (let i = 1; i <= period; i++) {
      const ch = Number(candles[i].close) - Number(candles[i - 1].close);
      if (ch > 0) avgG += ch;
      else avgL += -ch;
    }
    avgG /= period;
    avgL /= period;
    for (let i = 0; i < period; i++) data.push({ time: candles[i].time });
    let rsi = avgL === 0 ? 100 : (100 - 100 / (1 + avgG / avgL));
    data.push({ time: candles[period].time, value: Number(rsi.toFixed(2)) });
    for (let i = period + 1; i < n; i++) {
      const ch = Number(candles[i].close) - Number(candles[i - 1].close);
      const g = ch > 0 ? ch : 0;
      const l = ch < 0 ? -ch : 0;
      avgG = (avgG * (period - 1) + g) / period;
      avgL = (avgL * (period - 1) + l) / period;
      rsi = avgL === 0 ? 100 : (100 - 100 / (1 + avgG / avgL));
      data.push({ time: candles[i].time, value: Number(rsi.toFixed(2)) });
    }
    return { data, last: Number(rsi.toFixed(1)) };
  }

  function computeMacdSeries(candles, fast = 12, slow = 26, sig = 9) {
    const n = Array.isArray(candles) ? candles.length : 0;
    if (n < slow + sig) return { hist: [], macd: [], signal: [], lastHist: null, lastMacd: null, lastSig: null };
    const kF = 2 / (fast + 1);
    const kS = 2 / (slow + 1);
    const kG = 2 / (sig + 1);
    let emaF = Number(candles[0].close);
    let emaS = Number(candles[0].close);
    const macdArr = new Array(n).fill(0);
    for (let i = 0; i < n; i++) {
      const c = Number(candles[i].close);
      emaF = i === 0 ? c : (c * kF + emaF * (1 - kF));
      emaS = i === 0 ? c : (c * kS + emaS * (1 - kS));
      macdArr[i] = emaF - emaS;
    }
    let emaSig = macdArr[0];
    const hist = [];
    const macd = [];
    const signal = [];
    let prevHist = 0;
    let lastHist = null;
    let lastMacd = null;
    let lastSig = null;
    for (let i = 0; i < n; i++) {
      emaSig = i === 0 ? macdArr[0] : (macdArr[i] * kG + emaSig * (1 - kG));
      const m = macdArr[i];
      const h = m - emaSig;
      const t = candles[i].time;
      if (i < slow - 1) {
        hist.push({ time: t });
        macd.push({ time: t });
        signal.push({ time: t });
      } else {
        const col = h >= 0
          ? (h >= prevHist ? 'rgba(16, 185, 129, 0.72)' : 'rgba(16, 185, 129, 0.32)')
          : (h <= prevHist ? 'rgba(244, 63, 94, 0.72)' : 'rgba(244, 63, 94, 0.32)');
        hist.push({ time: t, value: h, color: col });
        macd.push({ time: t, value: m });
        signal.push({ time: t, value: emaSig });
        lastHist = h;
        lastMacd = m;
        lastSig = emaSig;
      }
      prevHist = h;
    }
    return { hist, macd, signal, lastHist, lastMacd, lastSig };
  }

  function getSubChartHeight(kind) {
    const exp = kind === 'rsi' ? ui.rsiExpanded : (kind === 'adx' ? ui.adxExpanded : ui.macdExpanded);
    if (!exp) return 76;
    return window.innerWidth >= 1024 ? 210 : 165;
  }

  function createCompactSubChart(container, kind) {
    if (!container || !window.LightweightCharts) return null;
    const w = Math.max(220, container.clientWidth || 340);
    const h = getSubChartHeight(kind);
    const isMacd = kind === 'macd';
    const chart = window.LightweightCharts.createChart(container, {
      width: w,
      height: h,
      layout: {
        background: { type: 'solid', color: '#ffffff' },
        textColor: '#64748b',
        fontFamily: 'Inter, -apple-system, BlinkMacSystemFont, sans-serif',
        fontSize: 9,
      },
      grid: {
        vertLines: { color: 'rgba(148, 163, 184, 0.10)' },
        horzLines: { color: 'rgba(148, 163, 184, 0.10)' },
      },
      crosshair: { mode: window.LightweightCharts.CrosshairMode.Normal },
      rightPriceScale: {
        borderColor: '#cbd5e1',
        scaleMargins: { top: 0.10, bottom: 0.10 },
        minimumWidth: 56,
      },
      timeScale: {
        visible: false,
        rightOffset: 6,
        barSpacing: 9,
      },
      handleScroll: isMacd
        ? { mouseWheel: true, pressedMouseMove: true, horzTouchDrag: true, vertTouchDrag: true }
        : false,
      handleScale: isMacd
        ? { mouseWheel: true, pinch: true, axisPressedMouseMove: { time: true, price: true } }
        : false,
    });
    if (kind === 'rsi') {
      const loBand = Number(ui.indCfg.rsiLow || 40);
      const hiBand = Number(ui.indCfg.rsiHigh || 60);
      const series = chart.addLineSeries({
        color: '#7c3aed',
        lineWidth: 1,
        priceLineVisible: false,
        lastValueVisible: false,
        crosshairMarkerRadius: 3,
        autoscaleInfoProvider: (original) => {
          const res = original();
          const minV = res && res.priceRange ? Math.min(loBand - 10, res.priceRange.minValue) : (loBand - 10);
          const maxV = res && res.priceRange ? Math.max(hiBand + 10, res.priceRange.maxValue) : (hiBand + 10);
          return { priceRange: { minValue: minV, maxValue: maxV } };
        },
      });
      const hiLine = series.createPriceLine({ price: hiBand, color: '#0f172a', lineWidth: 2, lineStyle: 2, axisLabelVisible: true, title: String(hiBand) });
      const loLine = series.createPriceLine({ price: loBand, color: '#0f172a', lineWidth: 2, lineStyle: 2, axisLabelVisible: true, title: String(loBand) });
      return { container, chart, series, hiLine, loLine, hiBand, loBand };
    }
    if (kind === 'adx') {
      const adxLvl = Number(ui.indCfg.adxLevel || 25);
      const adxSeries = chart.addLineSeries({
        color: '#d97706',
        lineWidth: 1.5,
        priceLineVisible: false,
        lastValueVisible: false,
        crosshairMarkerRadius: 3,
      });
      const lvlLine = adxSeries.createPriceLine({ price: adxLvl, color: '#0f172a', lineWidth: 1.5, lineStyle: 2, axisLabelVisible: true, title: String(adxLvl) });
      return { container, chart, adxSeries, lvlLine, adxLvl };
    }
    const histSeries = chart.addHistogramSeries({
      priceLineVisible: false,
      lastValueVisible: false,
    });
    histSeries.createPriceLine({ price: 0, color: 'rgba(15, 23, 42, 0.55)', lineWidth: 1, lineStyle: 2, axisLabelVisible: false, title: '' });
    const macdSeries = chart.addLineSeries({
      color: '#2563eb',
      lineWidth: 1.2,
      priceLineVisible: false,
      lastValueVisible: false,
      crosshairMarkerRadius: 3,
    });
    const signalSeries = chart.addLineSeries({
      color: '#f97316',
      lineWidth: 1.1,
      priceLineVisible: false,
      lastValueVisible: false,
      crosshairMarkerRadius: 3,
    });
    return { container, chart, histSeries, macdSeries, signalSeries };
  }

  function syncSubChartRanges() {
    if (!ui.primaryHandle || !ui.primaryHandle.chart) return;
    const lr = ui.primaryHandle.chart.timeScale().getVisibleLogicalRange();
    if (!lr) return;
    if (ui.rsiHandle && ui.filters.showRsi) {
      try { ui.rsiHandle.chart.timeScale().setVisibleLogicalRange(lr); } catch (_) {}
    }
    if (ui.macdHandle && ui.filters.showMacd) {
      try { ui.macdHandle.chart.timeScale().setVisibleLogicalRange(lr); } catch (_) {}
    }
    if (ui.adxHandle && ui.filters.showAdx) {
      try { ui.adxHandle.chart.timeScale().setVisibleLogicalRange(lr); } catch (_) {}
    }
  }

  function renderIndicatorSubPanes(candles, digits) {
    const ic = ui.indCfg;
    const rsiWrap = document.getElementById('mt-ind-rsi-wrap');
    const rsiEl = document.getElementById('mt-ind-rsi-chart');
    const rsiValEl = document.getElementById('mt-ind-rsi-val');
    const rsiLblEl = document.getElementById('mt-ind-rsi-lbl');
    if (rsiLblEl) rsiLblEl.textContent = `RSI(${ic.rsiPeriod}) · ${ic.rsiLow}/${ic.rsiHigh}`;
    if (rsiWrap) rsiWrap.classList.toggle('hidden', !ui.filters.showRsi);
    if (ui.filters.showRsi && rsiEl) {
      const rsiBandsChanged = ui.rsiHandle && (ui.rsiHandle.loBand !== ic.rsiLow || ui.rsiHandle.hiBand !== ic.rsiHigh);
      if (!ui.rsiHandle || ui.rsiHandle.container !== rsiEl || rsiBandsChanged) {
        if (ui.rsiHandle && ui.rsiHandle.chart) { try { ui.rsiHandle.chart.remove(); } catch (_) {} }
        ui.rsiHandle = createCompactSubChart(rsiEl, 'rsi');
      }
      if (ui.rsiHandle) {
        const hRsi = getSubChartHeight('rsi');
        rsiEl.style.height = `${hRsi}px`;
        const w = rsiEl.clientWidth || (ui.primaryHandle && ui.primaryHandle.container ? ui.primaryHandle.container.clientWidth : 340);
        if (w > 50) ui.rsiHandle.chart.applyOptions({ width: w, height: hRsi });
        const rsiRes = computeRsiSeries(candles, ic.rsiPeriod);
        ui.rsiHandle.series.setData(rsiRes.data);
        if (rsiValEl) {
          rsiValEl.textContent = rsiRes.last !== null ? String(rsiRes.last) : '—';
          rsiValEl.className = `px-1 py-0.2 rounded bg-white/90 border border-slate-200/80 font-bold ${rsiRes.last >= ic.rsiHigh ? 'text-emerald-600' : rsiRes.last <= ic.rsiLow ? 'text-rose-600' : 'text-slate-700'}`;
        }
      }
    }

    const macdWrap = document.getElementById('mt-ind-macd-wrap');
    const macdEl = document.getElementById('mt-ind-macd-chart');
    const macdValEl = document.getElementById('mt-ind-macd-val');
    const macdLblEl = document.getElementById('mt-ind-macd-lbl');
    if (macdLblEl) macdLblEl.textContent = `MACD(${ic.macdFast},${ic.macdSlow},${ic.macdSig})`;
    if (macdWrap) macdWrap.classList.toggle('hidden', !ui.filters.showMacd);
    if (ui.filters.showMacd && macdEl) {
      if (!ui.macdHandle || ui.macdHandle.container !== macdEl) {
        if (ui.macdHandle && ui.macdHandle.chart) { try { ui.macdHandle.chart.remove(); } catch (_) {} }
        ui.macdHandle = createCompactSubChart(macdEl, 'macd');
      }
      if (ui.macdHandle) {
        const hMacd = getSubChartHeight('macd');
        macdEl.style.height = `${hMacd}px`;
        const w = macdEl.clientWidth || (ui.primaryHandle && ui.primaryHandle.container ? ui.primaryHandle.container.clientWidth : 340);
        if (w > 50) ui.macdHandle.chart.applyOptions({ width: w, height: hMacd });
        const macdRes = computeMacdSeries(candles, ic.macdFast, ic.macdSlow, ic.macdSig);
        ui.macdHandle.histSeries.setData(macdRes.hist);
        ui.macdHandle.macdSeries.setData(macdRes.macd);
        ui.macdHandle.signalSeries.setData(macdRes.signal);
        if (macdValEl) {
          const d = Math.min(5, Math.max(2, Number(digits ?? 2)));
          const bull = macdRes.lastMacd !== null && macdRes.lastSig !== null && macdRes.lastMacd >= macdRes.lastSig;
          macdValEl.textContent = macdRes.lastHist !== null
            ? `${bull ? '▲' : '▼'} H:${macdRes.lastHist >= 0 ? '+' : ''}${macdRes.lastHist.toFixed(d)}`
            : '—';
          macdValEl.className = `px-1 py-0.2 rounded bg-white/90 border border-slate-200/80 font-bold ${bull ? 'text-emerald-600' : 'text-rose-600'}`;
        }
      }
    }

    const adxWrap = document.getElementById('mt-ind-adx-wrap');
    const adxEl = document.getElementById('mt-ind-adx-chart');
    const adxValEl = document.getElementById('mt-ind-adx-val');
    const adxLblEl = document.getElementById('mt-ind-adx-lbl');
    if (adxLblEl) adxLblEl.textContent = `ADX(${ic.adxPeriod})`;
    if (adxWrap) adxWrap.classList.toggle('hidden', !ui.filters.showAdx);
    if (ui.filters.showAdx && adxEl) {
      const adxLvlChanged = ui.adxHandle && ui.adxHandle.adxLvl !== ic.adxLevel;
      if (!ui.adxHandle || ui.adxHandle.container !== adxEl || adxLvlChanged) {
        if (ui.adxHandle && ui.adxHandle.chart) { try { ui.adxHandle.chart.remove(); } catch (_) {} }
        ui.adxHandle = createCompactSubChart(adxEl, 'adx');
      }
      if (ui.adxHandle) {
        const hAdx = getSubChartHeight('adx');
        adxEl.style.height = `${hAdx}px`;
        const w = adxEl.clientWidth || (ui.primaryHandle && ui.primaryHandle.container ? ui.primaryHandle.container.clientWidth : 340);
        if (w > 50) ui.adxHandle.chart.applyOptions({ width: w, height: hAdx });
        const adxRes = computeAdxSeries(candles, ic.adxPeriod);
        ui.adxHandle.adxSeries.setData(adxRes.adx);
        if (adxValEl) {
          const strong = adxRes.lastAdx !== null && adxRes.lastAdx >= ic.adxLevel;
          adxValEl.textContent = adxRes.lastAdx !== null ? String(adxRes.lastAdx) : '—';
          adxValEl.className = `px-1 py-0.2 rounded bg-white/90 border border-slate-200/80 font-bold ${strong ? 'text-amber-700' : 'text-slate-600'}`;
        }
      }
    }

    requestAnimationFrame(syncSubChartRanges);
  }

  function renderCharts() {
    const snap = ui.snapshot;
    if (!snap || !snap.panes || !window.LightweightCharts || !LTC().createChartHandle) return;
    const container = document.getElementById('mt-primary-chart');
    if (!container) return;

    const role = ui.focusedRole;
    const pane = snap.panes[role] || snap.panes.main;
    if (!pane || !Array.isArray(pane.candles) || !pane.candles.length) return;

    const digits = Number(pane.digits ?? getDigits());
    const chartKey = `${snap.active_symbol}|${snap.active_mode}|${role}|${pane.timeframe}`;
    const symbolChanged = ui.lastChartKey !== chartKey;

    if (!ui.primaryHandle || ui.primaryHandle.container !== container) {
      if (ui.primaryHandle) LTC().destroyChartHandle(ui.primaryHandle);
      const h = container.clientHeight || (window.innerWidth >= 1024 ? 520 : 365);
      ui.primaryHandle = LTC().createChartHandle(container, h, 9, true);
      bindChartInteractions(ui.primaryHandle);
      ui.primaryHandle.chart.timeScale().subscribeVisibleLogicalRangeChange(syncSubChartRanges);
    }

    const filters = {
      showMs: ui.filters.showMs,
      showHhLl: ui.filters.showHhLl,
      showInternalMs: ui.filters.showInternalMs,
      showInternalHhLl: ui.filters.showInternalHhLl,
      showMssFvg: ui.filters.showMssFvg,
      showBsl: ui.filters.showBsl,
      showSsl: ui.filters.showSsl,
      showKillZones: ui.filters.showKillZones,
      showStrat: false,
      showD1: ui.filters.showBias,
    };

    const tfSec = Number(pane.timeframe_seconds || 300);
    const zones = LTC().buildZonesList(
      pane.candles,
      tfSec,
      pane.analysis_primitives || [],
      [],
      filters,
      pane.internal_primitives || [],
      pane.mss_primitives || [],
      pane.poi_mss_primitives || []
    );
    const openPos = ((snap.desk_summary && snap.desk_summary.open_positions) || []).filter(
      (p) => String(p.symbol || '').toUpperCase() === String(snap.active_symbol || '').toUpperCase()
    );
    const closedTr = ((snap.desk_summary && snap.desk_summary.recent_trades) || []).filter(
      (t) => String(t.symbol || '').toUpperCase() === String(snap.active_symbol || '').toUpperCase()
    );
    const positions = ui.filters.showTrades
      ? LTC().buildPositionsList(pane.candles, tfSec, openPos, closedTr)
      : [];

    const liveAsk = (snap.symbol_spec && Number(snap.symbol_spec.ask) > 0) ? Number(snap.symbol_spec.ask) : null;
    const seriesList = [...(pane.series || [])];
    let stMarkers = [];
    if (ui.filters.showSupertrend) {
      const stData = computeSupertrendExness(pane.candles, ui.indCfg.stPeriod, ui.indCfg.stMult);
      seriesList.push({ id: 'mt_st_line', color: '#10b981', lineWidth: 2, lineStyle: 0, data: stData.line });
      stMarkers = stData.markers || [];
    }
    LTC().updateChartPane(ui.primaryHandle, {
      candles: pane.candles,
      series: seriesList,
      zones,
      positions,
      biasLevels: snap.bias_state,
      showD1: ui.filters.showBias,
      liveAsk,
      digits,
      symbolChanged,
    });
    if (ui.primaryHandle && ui.primaryHandle.candleSeries && typeof ui.primaryHandle.candleSeries.setMarkers === 'function') {
      try { ui.primaryHandle.candleSeries.setMarkers(stMarkers); } catch (_) {}
    }
    renderIndicatorSubPanes(pane.candles, digits);

    const lastBar = pane.candles[pane.candles.length - 1];
    const lblEl = document.getElementById('mt-primary-pane-label');
    const cntEl = document.getElementById('mt-primary-overlay-count');
    const pxEl = document.getElementById('mt-primary-last-px');
    if (lblEl) lblEl.textContent = `${snap.active_symbol} · ${role.toUpperCase()} (${pane.timeframe})`;
    if (cntEl) cntEl.textContent = `${zones.length} ov`;
    if (pxEl) pxEl.textContent = `${fmtNum(lastBar.close, digits)}`;

    renderDesktopSideRail(snap, filters, symbolChanged);
    ui.lastChartKey = chartKey;

    if (!ui.drag) {
      updatePositionPriceLines();
      updatePoiPriceLines();
      renderPoiBar();
      recalcOrderPreview();
    }
    updateSwingLabelOnly();
    updateManualCandleCountdowns();
  }

  function fmtCandleCountdown(pane) {
    if (!pane || !Array.isArray(pane.candles) || !pane.candles.length) return '--:--';
    const tfSec = Math.max(60, Number(pane.timeframe_seconds || 300));
    const lastOpen = Number(pane.candles[pane.candles.length - 1].time || 0);
    if (!Number.isFinite(lastOpen) || lastOpen <= 0) return '--:--';
    const nowSec = Math.floor(Date.now() / 1000);
    // Always modulo into [0, tfSec - 1] so broker-vs-browser clock drift NEVER shows > 01:00 on M1!
    const rem = (((lastOpen + tfSec - nowSec) % tfSec) + tfSec) % tfSec;
    if (rem >= 86400) {
      const d = Math.floor(rem / 86400);
      const h = String(Math.floor((rem % 86400) / 3600)).padStart(2, '0');
      const m = String(Math.floor((rem % 3600) / 60)).padStart(2, '0');
      return `${d}d ${h}:${m}`;
    }
    if (rem >= 3600) {
      const h = Math.floor(rem / 3600);
      const m = String(Math.floor((rem % 3600) / 60)).padStart(2, '0');
      const s = String(rem % 60).padStart(2, '0');
      return `${h}:${m}:${s}`;
    }
    const m = String(Math.floor(rem / 60)).padStart(2, '0');
    const s = String(rem % 60).padStart(2, '0');
    return `${m}:${s}`;
  }

  function updateManualCandleCountdowns() {
    if (!ui.open || !ui.snapshot || !ui.snapshot.panes) return;
    const role = ui.focusedRole || 'main';
    const pPane = ui.snapshot.panes[role] || ui.snapshot.panes.main;
    const pEl = document.getElementById('mt-primary-countdown');
    if (pEl) pEl.textContent = fmtCandleCountdown(pPane);
    ['main', 'mss', 'htf', 'bias'].forEach((r) => {
      const el = document.getElementById(`mt-side-cd-${r}`);
      if (el && ui.snapshot.panes[r]) {
        el.textContent = fmtCandleCountdown(ui.snapshot.panes[r]);
      }
    });
  }
  setInterval(updateManualCandleCountdowns, 1000);

  function renderDesktopSideRail(snap, filters, symbolChanged) {
    const rail = document.getElementById('mt-desktop-side-rail');
    if (!rail || !ui.splitMtf || window.innerWidth < 1024) return;
    const allRoles = ['main', 'mss', 'htf', 'bias'];
    const sideRoles = allRoles.filter((r) => r !== ui.focusedRole && snap.panes && snap.panes[r]);
    const orderKey = `${snap.active_symbol}|${snap.active_mode}|${sideRoles.join(',')}`;
    const missingDom = sideRoles.some((r) => !document.getElementById(`mt-side-chart-${r}`));

    if (ui.sideOrderKey !== orderKey || missingDom) {
      Object.keys(ui.sideHandles).forEach((k) => LTC().destroyChartHandle(ui.sideHandles[k]));
      ui.sideHandles = {};
      rail.innerHTML = sideRoles
        .map((r) => {
          const p = snap.panes[r];
          return `
            <div class="flex flex-col bg-white">
              <button type="button" data-mt-promote="${r}" title="Click to promote ${r.toUpperCase()} (${p.timeframe}) to primary chart" class="flex items-center justify-between px-2.5 py-1.5 bg-slate-50/90 hover:bg-indigo-50/70 border-b border-slate-100 text-[10px] font-mono w-full text-left transition">
                <div class="flex items-center gap-1.5">
                  <span class="px-1.5 py-0.5 rounded bg-slate-800 text-white font-bold">${r.toUpperCase()} · ${p.timeframe}</span>
                  <span id="mt-side-ov-${r}" class="text-slate-500">0 ov</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span id="mt-side-cd-${r}" class="text-[9px] text-amber-600 font-bold tabular-nums">--:--</span>
                  <span id="mt-side-px-${r}" class="font-bold text-slate-700">—</span>
                </div>
              </button>
              <div id="mt-side-chart-${r}" class="w-full h-[146px]"></div>
            </div>`;
        })
        .join('');
      sideRoles.forEach((r) => {
        const el = document.getElementById(`mt-side-chart-${r}`);
        if (el) {
          const hPx = Math.max(146, el.clientHeight || 146);
          ui.sideHandles[r] = LTC().createChartHandle(el, hPx, 6, false);
        }
      });
      ui.sideOrderKey = orderKey;
    }

    const digits = getDigits();
    sideRoles.forEach((r) => {
      const h = ui.sideHandles[r];
      const p = snap.panes[r];
      if (!h || !p || !Array.isArray(p.candles) || !p.candles.length) return;
      const lastBar = p.candles[p.candles.length - 1];
      const pxEl = document.getElementById(`mt-side-px-${r}`);
      if (pxEl) pxEl.textContent = fmtNum(lastBar.close, digits);
      const tfSec = Number(p.timeframe_seconds || 300);
      const zones = LTC().buildZonesList(
        p.candles,
        tfSec,
        p.analysis_primitives || [],
        [],
        { ...filters, showKillZones: false },
        p.internal_primitives || [],
        p.mss_primitives || [],
        p.poi_mss_primitives || []
      );
      const ovEl = document.getElementById(`mt-side-ov-${r}`);
      if (ovEl) ovEl.textContent = `${zones.length} ov`;
      const sideAsk = (r === 'mss' || r === 'main') && snap.symbol_spec && Number(snap.symbol_spec.ask) > 0
        ? Number(snap.symbol_spec.ask)
        : null;
      LTC().updateChartPane(h, {
        candles: p.candles,
        series: p.series || [],
        zones,
        positions: [],
        biasLevels: snap.bias_state,
        showD1: ui.filters.showBias && (r === 'bias' || r === 'htf'),
        liveAsk: sideAsk,
        digits,
        symbolChanged,
      });
      syncSidePoiLines(h, r);
    });
  }

  // ---------- EA v4.10 Pre-Trade SL Snaps: 1C..10C & Structural Swing #1..#5 ----------
  function highlightNCandleButtons() {
    document.querySelectorAll('.mt-ncandle-btn').forEach((btn) => {
      const n = Number(btn.dataset.mtNcandle);
      const act = ui.activeNCandle === n;
      btn.className = act
        ? 'mt-ncandle-btn mt-touch-btn h-[26px] lg:min-w-[34px] px-1 rounded border border-blue-600 bg-blue-600 font-mono text-[10px] font-bold text-white transition'
        : 'mt-ncandle-btn mt-touch-btn h-[26px] lg:min-w-[34px] px-1 rounded border border-slate-300 bg-white hover:bg-indigo-50 font-mono text-[10px] font-bold text-slate-800 transition';
    });
  }

  function snapNCandleSL(n) {
    const snap = ui.snapshot;
    if (!snap || !snap.panes) return;
    const pane = snap.panes[ui.focusedRole] || snap.panes.main;
    if (!pane || !Array.isArray(pane.candles) || pane.candles.length < 2) return;

    // Use strictly completed candles (exclude forming last bar when enough bars exist)
    const count = Math.max(1, Math.min(20, Number(n) || 1));
    const slice = pane.candles.length > count
      ? pane.candles.slice(-(count + 1), -1)
      : pane.candles.slice(-count);

    const isBuy = ui.side === 'BUY';
    const rawPx = isBuy
      ? Math.min(...slice.map((c) => Number(c.low)))
      : Math.max(...slice.map((c) => Number(c.high)));

    if (!Number.isFinite(rawPx) || rawPx <= 0) return;
    const rounded = roundPx(rawPx, getDigits());
    const slEl = document.getElementById('mt-input-sl');
    if (slEl) slEl.value = String(rounded);
    ui.activeNCandle = count;
    highlightNCandleButtons();
    if (!ui.linesVisible) setLinesVisible(true);
    recalcOrderPreview();
  }

  function getStructuralSwingLevels(kind) {
    const snap = ui.snapshot;
    if (!snap || !snap.panes) return [];
    const pane = snap.panes[ui.focusedRole] || snap.panes.main;
    if (!pane || !Array.isArray(pane.candles) || !pane.candles.length) return [];

    const candles = pane.candles;
    const spec = snap.symbol_spec || {};
    const digits = getDigits();
    const minSep = Math.max(Number(spec.point || 0.01) * 3, Number(spec.spread || 0) * 0.5);
    const refPx = kind === 'low'
      ? Number(spec.ask || candles[candles.length - 1].close)
      : Number(spec.bid || candles[candles.length - 1].close);

    const candidates = [];

    // 1) Causal structural swing & liquidity primitives (newest first)
    const prims = pane.analysis_primitives || [];
    for (let i = prims.length - 1; i >= 0; i--) {
      const p = prims[i];
      const match = kind === 'low'
        ? (p.kind === 'swing_lo' || p.kind === 'struct_ll' || p.kind === 'liq_ssl')
        : (p.kind === 'swing_hi' || p.kind === 'struct_hh' || p.kind === 'liq_bsl');
      if (!match) continue;
      const lvl = Number(kind === 'low' ? p.low : p.high);
      if (!Number.isFinite(lvl) || lvl <= 0) continue;
      if (kind === 'low' && lvl >= refPx) continue;
      if (kind === 'high' && lvl <= refPx) continue;
      candidates.push({ price: roundPx(lvl, digits), time: Number(p.t1 || p.confirm_time || 0) });
    }

    // 2) Causal 3-bar fractal pivots from completed candles (newest first) so 1..5 swings are always populated
    for (let i = candles.length - 3; i >= 1; i--) {
      const prev = candles[i - 1];
      const cur = candles[i];
      const next = candles[i + 1];
      if (kind === 'low') {
        const lo = Number(cur.low);
        if (lo <= Number(prev.low) && lo <= Number(next.low) && lo < refPx) {
          candidates.push({ price: roundPx(lo, digits), time: Number(cur.time || 0) });
        }
      } else {
        const hi = Number(cur.high);
        if (hi >= Number(prev.high) && hi >= Number(next.high) && hi > refPx) {
          candidates.push({ price: roundPx(hi, digits), time: Number(cur.time || 0) });
        }
      }
    }

    // Sort newest-to-oldest & deduplicate close levels
    candidates.sort((a, b) => b.time - a.time);
    const unique = [];
    for (const c of candidates) {
      if (unique.some((u) => Math.abs(u.price - c.price) <= minSep)) continue;
      unique.push(c);
      if (unique.length >= 5) break;
    }

    // Fallback to rolling candle extremes if fewer than 5 found
    const windows = [3, 6, 12, 20, 35];
    for (let wIdx = 0; wIdx < windows.length && unique.length < 5; wIdx++) {
      const slice = candles.slice(-(windows[wIdx] + 1), -1);
      if (!slice.length) continue;
      const px = roundPx(
        kind === 'low' ? Math.min(...slice.map((c) => Number(c.low))) : Math.max(...slice.map((c) => Number(c.high))),
        digits
      );
      if ((kind === 'low' && px < refPx) || (kind === 'high' && px > refPx)) {
        if (!unique.some((u) => Math.abs(u.price - px) <= minSep)) {
          unique.push({ price: px, time: 0 });
        }
      }
    }

    return unique.slice(0, 5);
  }

  function updateSwingLabelOnly() {
    const lbl = document.getElementById('mt-swing-snap-label');
    if (!lbl) return;
    const kind = ui.side === 'BUY' ? 'low' : 'high';
    const levels = getStructuralSwingLevels(kind);
    const idx = Math.max(1, Math.min(5, ui.swingIndex));
    const chosen = levels[idx - 1] || levels[levels.length - 1];
    lbl.textContent = chosen
      ? `Swing #${idx} (${fmtNum(chosen.price, getDigits())})`
      : `Swing #${idx}`;
  }

  function applyStructuralSwingSnap(stepDelta = 0) {
    if (stepDelta !== 0) {
      ui.swingIndex = ((ui.swingIndex - 1 + stepDelta + 5) % 5) + 1;
    }
    const kind = ui.side === 'BUY' ? 'low' : 'high';
    const levels = getStructuralSwingLevels(kind);
    updateSwingLabelOnly();
    if (!levels.length) return;

    const chosen = levels[Math.min(ui.swingIndex - 1, levels.length - 1)];
    if (!chosen || !Number.isFinite(chosen.price) || chosen.price <= 0) return;

    const slEl = document.getElementById('mt-input-sl');
    if (slEl) slEl.value = String(chosen.price);
    ui.activeNCandle = null;
    highlightNCandleButtons();
    if (!ui.linesVisible) setLinesVisible(true);
    recalcOrderPreview();
  }

  // ---------- Exness-Style Live Auto-Lot & Auto-TP Calculator (1:1 with Python UniversalPositionSizer) ----------
  function computeOrderCalc() {
    const snap = ui.snapshot;
    const spec = snap && snap.symbol_spec;
    const sum = (snap && snap.desk_summary) || {};
    if (!spec) {
      return { ready: false, msg: 'Waiting for live MT5 symbol specification…' };
    }

    const digits = Number(spec.digits ?? 2);
    const ask = Number(spec.ask || 0);
    const bid = Number(spec.bid || 0);
    const isBuy = ui.side === 'BUY';
    const orderType = getActiveOrderType();

    const entryInput = parseFloat((document.getElementById('mt-input-entry') || {}).value);
    const slInput = parseFloat((document.getElementById('mt-input-sl') || {}).value);
    const rrInput = parseFloat((document.getElementById('mt-input-rr') || {}).value);
    const lotOvInput = parseFloat((document.getElementById('mt-input-lot-override') || {}).value);

    const rr = Number.isFinite(rrInput) && rrInput > 0 ? rrInput : Number(sum.default_rr || 2.0);
    const entry = ui.orderMode === 'instant'
      ? roundPx(isBuy ? ask : bid, digits)
      : (Number.isFinite(entryInput) && entryInput > 0 ? roundPx(entryInput, digits) : NaN);

    if (!Number.isFinite(entry) || entry <= 0) {
      return { ready: false, rr, msg: `Enter a valid ${orderType} entry price (open ⚙ Pending drawer or Tap Chart).` };
    }
    if (!Number.isFinite(slInput) || slInput <= 0) {
      return { ready: false, entry, rr, msg: 'Tap [1C..10C], [Swing #1..#5], or [Tap SL] to preview exact MT5 lot & Auto-TP.' };
    }
    const sl = roundPx(slInput, digits);

    if (isBuy && sl >= entry) {
      return { ready: false, entry, sl, rr, msg: `Invalid BUY SL: SL (${sl.toFixed(digits)}) must be strictly below Entry (${entry.toFixed(digits)}).` };
    }
    if (!isBuy && sl <= entry) {
      return { ready: false, entry, sl, rr, msg: `Invalid SELL SL: SL (${sl.toFixed(digits)}) must be strictly above Entry (${entry.toFixed(digits)}).` };
    }

    if (orderType === 'BUY_LIMIT' && entry >= ask) {
      return { ready: false, entry, sl, rr, msg: `BUY_LIMIT entry (${entry.toFixed(digits)}) must be below Ask (${ask.toFixed(digits)}).` };
    }
    if (orderType === 'SELL_LIMIT' && entry <= bid) {
      return { ready: false, entry, sl, rr, msg: `SELL_LIMIT entry (${entry.toFixed(digits)}) must be above Bid (${bid.toFixed(digits)}).` };
    }
    if (orderType === 'BUY_STOP' && entry <= ask) {
      return { ready: false, entry, sl, rr, msg: `BUY_STOP entry (${entry.toFixed(digits)}) must be above Ask (${ask.toFixed(digits)}).` };
    }
    if (orderType === 'SELL_STOP' && entry >= bid) {
      return { ready: false, entry, sl, rr, msg: `SELL_STOP entry (${entry.toFixed(digits)}) must be below Bid (${bid.toFixed(digits)}).` };
    }

    const slDist = Math.abs(entry - sl);
    const tpDist = slDist * rr;
    const tp = roundPx(isBuy ? (entry + tpDist) : (entry - tpDist), digits);

    const tickSize = Number(spec.tick_size || 0);
    const tickValue = Number(spec.tick_value || 0);
    const volMin = Number(spec.volume_min || 0.01);
    const volMax = Number(spec.volume_max || 100);
    const volStep = Number(spec.volume_step || 0.01);

    const targetRisk = Number(sum.next_trade_risk || 0);
    const tol = Number(sum.risk_tolerance ?? 2.0);
    const minAllowed = Math.max(0, Number((targetRisk - tol).toFixed(2)));
    const maxAllowed = Number(targetRisk.toFixed(2));

    const lossPerLot = (tickSize > 0 && tickValue > 0) ? (slDist / tickSize) * tickValue : 0;
    let lot = 0;
    let estRisk = 0;
    let sizerOk = false;
    let sizerMsg = '';
    const hasOverride = Number.isFinite(lotOvInput) && lotOvInput > 0;

    if (lossPerLot > 0 && volStep > 0) {
      if (hasOverride) {
        const steps = Math.floor((lotOvInput + 1e-12) / volStep);
        lot = Number(Math.min(steps * volStep, volMax).toFixed(8));
        estRisk = Number((lot * lossPerLot).toFixed(2));
        if (lot < volMin) {
          sizerOk = false;
          sizerMsg = `Lot override ${lotOvInput} is below symbol minimum ${volMin}.`;
        } else if (estRisk > maxAllowed + 1e-6) {
          sizerOk = false;
          sizerMsg = `Lot override ${lot} risks ${fmtUsd(estRisk)}, exceeding Risk Stage cap ${fmtUsd(maxAllowed)}.`;
        } else {
          sizerOk = true;
          sizerMsg = `Override locked: ${lot} lot -> Risk ${fmtUsd(estRisk)} (<= ${fmtUsd(maxAllowed)} cap).`;
        }
      } else {
        const rawLot = targetRisk / lossPerLot;
        const steps = Math.floor((rawLot + 1e-12) / volStep);
        lot = Number(Math.min(steps * volStep, volMax).toFixed(8));
        estRisk = Number((lot * lossPerLot).toFixed(2));
        if (lot >= volMin && estRisk >= minAllowed && estRisk <= maxAllowed + 1e-6) {
          sizerOk = true;
          sizerMsg = `Auto-lot matched: ${lot} lot -> Risk ${fmtUsd(estRisk)} (band ${fmtUsd(minAllowed)}–${fmtUsd(maxAllowed)}).`;
        } else {
          sizerOk = false;
          sizerMsg = `Risk band not matched: closest valid lot ${lot} = ${fmtUsd(estRisk)} (need ${fmtUsd(minAllowed)}–${fmtUsd(maxAllowed)}). Drag SL on chart to adjust.`;
        }
      }
    }

    const estReward = Number((estRisk * rr).toFixed(2));
    const sg = sum.daily_safeguard || {};
    const sgOk = sg.allowed !== false;
    const riskHalted = Boolean(sum.risk_halted);
    const openTotal = Number(sum.open_trades_count || 0) + Number(sum.pending_orders_count || 0);
    const tradesToday = Number(sg.trades_today || 0);
    const maxDaily = Number(sg.max_trades_daily || sum.max_open_trades || 6);
    const dailyTotalUsed = Number(sum.daily_total_used ?? (tradesToday + openTotal));
    const effBal = Number(sum.effective_balance ?? sum.cycle_balance ?? 0);
    const termFloor = Number(sum.terminal_floor ?? 0);
    const capOk = dailyTotalUsed < maxDaily;
    const floorOk = effBal > termFloor;

    let ready = true;
    let msg = sizerMsg;
    if (!sgOk) {
      ready = false;
      msg = `Daily Safeguard paused: ${sg.reason || 'Daily limit reached'}`;
    } else if (riskHalted) {
      ready = false;
      msg = `Risk Model halted: ${sum.halt_reason || 'Target/Floor reached'}`;
    } else if (!capOk) {
      ready = false;
      msg = `Daily Trade Cap reached (${tradesToday} closed + ${openTotal} open/pending = ${dailyTotalUsed}/${maxDaily}).`;
    } else if (!floorOk) {
      ready = false;
      msg = `Open risk reached Terminal Floor ($${termFloor.toFixed(2)}).`;
    } else if (!sizerOk) {
      ready = false;
    }

    return {
      ready,
      orderType,
      entry,
      sl,
      tp,
      slDist,
      tpDist,
      rr,
      lot,
      hasOverride,
      estRisk,
      estReward,
      msg,
      sgOk,
      riskOk: !riskHalted && capOk,
      sizerOk,
    };
  }

  function recalcOrderPreview() {
    const calc = computeOrderCalc();
    const d = getDigits();

    const pEntry = document.getElementById('mt-prev-entry');
    const pSl = document.getElementById('mt-prev-sl');
    const pRr = document.getElementById('mt-prev-rr');
    const tpLbl = document.getElementById('mt-auto-tp-label');
    const lotEl = document.getElementById('mt-calc-lot');
    const distEl = document.getElementById('mt-calc-dist');
    const riskEl = document.getElementById('mt-calc-risk');
    const rewEl = document.getElementById('mt-calc-reward');
    const msgEl = document.getElementById('mt-calc-status-msg');
    const gatePill = document.getElementById('mt-ticket-gate-pill');
    const execBtn = document.getElementById('btn-mt-execute');

    if (pEntry) pEntry.textContent = Number.isFinite(calc.entry) ? fmtNum(calc.entry, d) : '—';
    if (pSl) pSl.textContent = Number.isFinite(calc.sl) ? fmtNum(calc.sl, d) : '—';
    if (pRr) pRr.textContent = `1:${Number(calc.rr || 2).toFixed(1).replace(/\.0$/, '')}`;
    if (tpLbl) tpLbl.textContent = Number.isFinite(calc.tp) ? `TP: ${fmtNum(calc.tp, d)}` : 'TP: —';
    if (lotEl) lotEl.textContent = calc.lot > 0 ? `${calc.lot}` : '—';
    if (distEl) distEl.textContent = Number.isFinite(calc.slDist) ? `Dist: ${fmtNum(calc.slDist, d)}` : 'Dist: —';
    if (riskEl) riskEl.textContent = calc.estRisk > 0 ? `-${fmtUsd(calc.estRisk)}` : '—';
    if (rewEl) rewEl.textContent = calc.estReward > 0 ? `+${fmtUsd(calc.estReward)}` : '—';
    if (msgEl) {
      const showWarn = Boolean(!calc.ready && calc.sl && calc.msg);
      msgEl.classList.toggle('hidden', !showWarn);
      msgEl.textContent = showWarn ? calc.msg : '';
      msgEl.className = `${showWarn ? '' : 'hidden '}text-[9.5px] leading-tight text-rose-600 font-medium px-0.5 truncate`;
    }
    if (gatePill) {
      if (calc.ready) {
        gatePill.className = 'px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-[9px] font-extrabold text-emerald-700';
        gatePill.textContent = 'READY';
      } else if (!calc.sl) {
        gatePill.className = 'px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[9px] font-extrabold text-slate-600';
        gatePill.textContent = 'SET SL';
      } else {
        gatePill.className = 'px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-[9px] font-extrabold text-rose-700';
        gatePill.textContent = 'BLOCKED';
      }
    }
    if (execBtn) {
      const oType = getActiveOrderType().replace('_', ' ');
      execBtn.textContent = ui.orderMode === 'instant' ? `OPEN ${oType}` : `PLACE ${oType}`;
      execBtn.disabled = !calc.ready;
      const isBuy = ui.side === 'BUY';
      execBtn.className = `flex-1 min-w-0 mt-touch-btn mt-raw-btn text-white ${isBuy ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'} disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed truncate`;
    }

    const clearBtn = document.getElementById('btn-mt-clear-sl');
    if (clearBtn) {
      const hasSl = String((document.getElementById('mt-input-sl') || {}).value || '').trim() !== '';
      const hasPendEn = ui.orderMode === 'pending' && String((document.getElementById('mt-input-entry') || {}).value || '').trim() !== '';
      clearBtn.classList.toggle('hidden', !hasSl && !hasPendEn);
    }

    updatePreviewPriceLines(calc);
    return calc;
  }

  function clearSlPreview(silent = false) {
    const slEl = document.getElementById('mt-input-sl');
    if (slEl) slEl.value = '';
    if (ui.orderMode === 'pending') {
      const enEl = document.getElementById('mt-input-entry');
      if (enEl) enEl.value = '';
    }
    ui.activeNCandle = null;
    highlightNCandleButtons();
    if (ui.tapMode === 'sl' || ui.tapMode === 'entry') setTapMode(null);
    clearPreviewLines();
    recalcOrderPreview();
    if (!silent) S().showToast('SL / TP preview cleared');
  }

  // ---------- Render: Slim 1-Line Active Trade Bar + Slide-Open Trail Drawer ----------
  function renderTrailPanel() {
    const panel = document.getElementById('mt-ea-trail-panel');
    if (!panel) return;
    const wasHidden = panel.classList.contains('hidden');
    const active = getActiveDeskTrade();
    if (!active) {
      panel.classList.add('hidden');
      if (!wasHidden && ui.fullscreen) setFullscreen(true);
      return;
    }

    panel.classList.remove('hidden');
    if (wasHidden && ui.fullscreen) setFullscreen(true);

    const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
    const it = active.item;
    const isPos = active.kind === 'position';
    const pnl = isPos ? Number(it.floating_pnl || 0) : 0;

    const sumEl = document.getElementById('mt-trail-pos-summary');
    if (sumEl) {
      if (isPos) {
        const pnlCls = pnl >= 0 ? 'text-emerald-400' : 'text-rose-400';
        sumEl.innerHTML = `${S().esc ? S().esc(it.direction) : it.direction} ${S().esc ? S().esc(it.symbol) : it.symbol} ${it.lot}L <span class="${pnlCls}">${fmtSignedUsd(pnl)}</span>`;
      } else {
        sumEl.textContent = `PEND ${it.order_type} ${it.symbol} ${it.lot}L @ ${it.entry_price}`;
      }
    }

    // Strict Breakeven Gate check
    const posCanBe = isPos
      ? (it.can_breakeven !== undefined ? Boolean(it.can_breakeven) : Boolean(sum.can_breakeven)) && (pnl > 0)
      : false;
    const beReason = isPos
      ? (it.be_block_reason || sum.be_block_reason || (pnl <= 0 ? `Loss (${fmtSignedUsd(pnl)})` : 'BE Ready'))
      : 'Pending order';

    const badgeEl = document.getElementById('mt-be-status-badge');
    if (badgeEl) {
      if (posCanBe) {
        badgeEl.textContent = 'BE Ready (In Profit)';
        badgeEl.className = 'text-[9px] font-bold text-emerald-400 truncate';
      } else {
        badgeEl.textContent = `BE Blocked: ${beReason}`;
        badgeEl.className = 'text-[9px] font-semibold text-rose-300 truncate';
      }
    }

    const btnBe = document.getElementById('btn-mt-trail-be');
    const btn1c = document.getElementById('btn-mt-trail-1c');
    const btn2c = document.getElementById('btn-mt-trail-2c');
    const btnTp = document.getElementById('btn-mt-trail-tp');
    const btnUndo = document.getElementById('btn-mt-undo-trail');
    const btnClose = document.getElementById('btn-mt-close-active');
    const undoHint = document.getElementById('mt-undo-hint');

    if (btnBe) {
      btnBe.disabled = !posCanBe;
      btnBe.title = posCanBe ? 'Move SL to Breakeven (Entry)' : `Disabled: ${beReason}`;
    }
    if (btn1c) btn1c.disabled = !isPos;
    if (btn2c) btn2c.disabled = !isPos;
    if (btnTp) btnTp.disabled = !isPos;

    const undo = sum.undo_available && typeof sum.undo_available === 'object' ? sum.undo_available : null;
    if (btnUndo) {
      btnUndo.disabled = !undo;
      btnUndo.title = undo ? `Restore #${undo.ticket} SL=${undo.previous_sl} TP=${undo.previous_tp}` : 'No trail/drag to undo';
    }
    if (undoHint) {
      undoHint.classList.toggle('hidden', !undo);
      undoHint.textContent = undo ? `Undo: SL ${undo.previous_sl}` : '';
    }
    if (btnClose) {
      btnClose.textContent = isPos ? '✕ Close' : '✕ Cancel';
    }
  }

  function setTapMode(mode) {
    ui.tapMode = mode;
    const hint = document.getElementById('mt-tap-hint');
    const hintText = document.getElementById('mt-tap-hint-text');
    const slBtn = document.getElementById('btn-mt-tap-sl');
    const enBtn = document.getElementById('btn-mt-tap-entry');

    if (hint) hint.classList.toggle('hidden', !mode);
    if (hintText) {
      hintText.textContent = mode === 'entry'
        ? 'Tap anywhere on the chart canvas to set Pending Entry Price'
        : mode === 'poi'
          ? 'Drag orange POI line (or tap chart) to set Auto-MSS trigger price'
          : mode === 'dz'
            ? 'Drag orange Dead Zone line (or tap chart), then click Apply Dead Zone'
            : mode === 'poi_mss'
              ? 'Drag purple MSS line (or tap chart), then click Apply MSS'
              : (ui.side === 'BUY'
                  ? 'Tap chart BELOW live price to set BUY Stop-Loss'
                  : 'Tap chart ABOVE live price to set SELL Stop-Loss');
    }
    if (slBtn) {
      slBtn.textContent = mode === 'sl' ? 'Tap SL…' : 'Tap SL';
      slBtn.className = mode === 'sl'
        ? 'mt-touch-btn h-[26px] px-2 rounded border border-rose-600 bg-rose-600 text-[10px] font-bold text-white shrink-0'
        : 'mt-touch-btn h-[26px] px-2 rounded border border-rose-300 bg-rose-50 hover:bg-rose-100 text-[10px] font-bold text-rose-700 shrink-0';
    }
    if (enBtn) {
      enBtn.className = mode === 'entry'
        ? 'mt-touch-btn px-2 py-0.5 rounded border border-indigo-600 bg-indigo-600 text-[10px] font-bold text-white'
        : 'mt-touch-btn px-2 py-0.5 rounded border border-indigo-200 bg-indigo-50 text-[10px] font-bold text-indigo-700';
    }
  }

  function syncSlTpLockBtn() {
    const btn = document.getElementById('btn-mt-sltp-lock');
    if (!btn) return;
    if (ui.slTpLocked) {
      btn.textContent = '🔒 SL/TP';
      btn.className = 'mt-touch-btn h-[26px] px-1.5 rounded border border-slate-300 bg-slate-100 hover:bg-slate-200 text-[10px] font-bold text-slate-700 shrink-0';
    } else {
      btn.textContent = '🔓 SL/TP';
      btn.className = 'mt-touch-btn h-[26px] px-1.5 rounded border border-amber-400 bg-amber-50 hover:bg-amber-100 text-[10px] font-bold text-amber-800 shrink-0';
    }
  }

  function toggleSlTpLock() {
    ui.slTpLocked = !ui.slTpLocked;
    syncSlTpLockBtn();
    S().showToast(ui.slTpLocked ? 'SL & TP locked (safe for chart analysis)' : 'SL & TP unlocked — drag lines on chart to adjust');
  }

  function setLinesVisible(vis) {
    ui.linesVisible = Boolean(vis);
    const btn = document.getElementById('btn-mt-toggle-lines');
    if (btn) {
      btn.textContent = ui.linesVisible ? 'Lines' : 'Lines Off';
      btn.className = ui.linesVisible
        ? 'mt-touch-btn mt-raw-btn border border-indigo-300 bg-indigo-50 text-indigo-800 shrink-0'
        : 'mt-touch-btn mt-raw-btn border border-slate-300 bg-slate-100 text-slate-500 shrink-0';
    }
    if (!ui.linesVisible) {
      clearPreviewLines();
      clearPositionLines();
    } else {
      updatePositionPriceLines();
      recalcOrderPreview();
    }
  }

  function setFsAssetsOpen(open) {
    ui.fsAssetsOpen = Boolean(open);
    const drawer = document.getElementById('mt-fs-asset-drawer');
    const btn = document.getElementById('btn-mt-fs-assets');
    const caret = document.getElementById('mt-fs-assets-caret');
    if (drawer) drawer.classList.toggle('mt-fs-assets-open', ui.fsAssetsOpen);
    if (btn) btn.setAttribute('aria-expanded', String(ui.fsAssetsOpen));
    if (caret) caret.textContent = ui.fsAssetsOpen ? '▴' : '▾';
  }

  function setFullscreen(enabled) {
    ui.fullscreen = Boolean(enabled);
    if (!ui.fullscreen) setFsAssetsOpen(false);
    else if (window.innerWidth >= 1024) setFsAssetsOpen(true);
    const card = document.getElementById('mt-workspace-card');
    if (card) card.classList.toggle('mt-is-fullscreen', ui.fullscreen);
    document.body.classList.toggle('mt-fullscreen-open', ui.fullscreen);

    const btn = document.getElementById('btn-mt-fullscreen');
    if (btn) btn.textContent = ui.fullscreen ? '✕ Exit' : '⛶ Full';
    renderPoiBar();

    // Resize chart cleanly & repaint primitive boxes
    const resizeAll = () => {
      if (ui.primaryHandle && ui.primaryHandle.container) {
        const cw = ui.primaryHandle.container.clientWidth;
        const ch = ui.primaryHandle.container.clientHeight;
        if (cw > 50 && ch > 50) {
          ui.primaryHandle.chart.applyOptions({ width: cw, height: ch });
          ui.primaryHandle.requestRepaint();
        }
      }
      if (ui.rsiHandle && ui.rsiHandle.container && ui.filters.showRsi && ui.rsiHandle.container.clientWidth > 50) {
        const hRsi = getSubChartHeight('rsi');
        ui.rsiHandle.container.style.height = `${hRsi}px`;
        ui.rsiHandle.chart.applyOptions({ width: ui.rsiHandle.container.clientWidth, height: hRsi });
      }
      if (ui.macdHandle && ui.macdHandle.container && ui.filters.showMacd && ui.macdHandle.container.clientWidth > 50) {
        const hMacd = getSubChartHeight('macd');
        ui.macdHandle.container.style.height = `${hMacd}px`;
        ui.macdHandle.chart.applyOptions({ width: ui.macdHandle.container.clientWidth, height: hMacd });
      }
      if (ui.adxHandle && ui.adxHandle.container && ui.filters.showAdx && ui.adxHandle.container.clientWidth > 50) {
        const hAdx = getSubChartHeight('adx');
        ui.adxHandle.container.style.height = `${hAdx}px`;
        ui.adxHandle.chart.applyOptions({ width: ui.adxHandle.container.clientWidth, height: hAdx });
      }
      syncSubChartRanges();
      Object.values(ui.sideHandles).forEach((h) => {
        if (h && h.container && h.container.clientWidth > 50) {
          h.chart.applyOptions({ width: h.container.clientWidth, height: h.container.clientHeight || 146 });
          h.requestRepaint();
        }
      });
    };
    requestAnimationFrame(() => {
      resizeAll();
      setTimeout(resizeAll, 120);
    });
  }

  // ---------- Helpers for BDT Timestamps ----------
  function fmtBdtShort(iso) {
    if (!iso) return '—';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return String(iso).slice(0, 16);
    const bdt = new Date(d.getTime() + 6 * 3600 * 1000);
    const mm = String(bdt.getUTCMonth() + 1).padStart(2, '0');
    const dd = String(bdt.getUTCDate()).padStart(2, '0');
    const hh = String(bdt.getUTCHours()).padStart(2, '0');
    const mi = String(bdt.getUTCMinutes()).padStart(2, '0');
    return `${mm}-${dd} ${hh}:${mi}`;
  }

  function getBdtTradingDay(iso, resetHour = 3) {
    if (!iso) return '';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    const shifted = new Date(d.getTime() + (6 - Number(resetHour || 3)) * 3600 * 1000);
    const y = shifted.getUTCFullYear();
    const m = String(shifted.getUTCMonth() + 1).padStart(2, '0');
    const day = String(shifted.getUTCDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  // ---------- Render: Equity Curve SVG + Performance Stats ----------
  function renderEquityAndStats() {
    const esc = S().esc || ((x) => String(x ?? ''));
    const snap = ui.snapshot || {};
    const sum = snap.desk_summary || {};
    const allTrades = Array.isArray(sum.recent_trades) ? sum.recent_trades : [];
    const fSym = String(ui.analyticsAssetFilter || 'ALL').toUpperCase();
    const trades = fSym === 'ALL' ? allTrades : allTrades.filter((t) => String((t && t.symbol) || '').toUpperCase() === fSym);
    const chron = [...trades].sort((a, b) => Number(a.deal_ticket || 0) - Number(b.deal_ticket || 0));

    const alloc = Number(sum.allocated_capital ?? 200);
    const valEq = Number(sum.valuation_equity ?? alloc);
    const realPnl = Number(sum.realized_pnl ?? 0);
    const floatPnl = Number(sum.floating_pnl ?? 0);
    const totalPnl = realPnl + floatPnl;
    const retPct = alloc > 0 ? (totalPnl / alloc) * 100 : 0;

    let wins = 0;
    let losses = 0;
    let grossWin = 0;
    let grossLoss = 0;
    let bestTr = null;
    let worstTr = null;
    let peak = alloc;
    let maxDdUsd = 0;
    let maxDdPct = 0;

    const points = [{ idx: 0, equity: alloc, label: 'Start', pnl: 0, symbol: 'INIT', tier: 'Allocated', isLive: false }];
    chron.forEach((t, i) => {
      const p = Number(t.pnl || 0);
      const balAfter = Number.isFinite(Number(t.balance_after)) ? Number(t.balance_after) : (points[points.length - 1].equity + p);
      if (p > 0) { wins++; grossWin += p; }
      else if (p < 0) { losses++; grossLoss += Math.abs(p); }
      if (bestTr === null || p > bestTr) bestTr = p;
      if (worstTr === null || p < worstTr) worstTr = p;
      if (balAfter > peak) peak = balAfter;
      const ddUsd = Math.max(0, peak - balAfter);
      const ddPct = peak > 0 ? (ddUsd / peak) * 100 : 0;
      if (ddUsd > maxDdUsd) maxDdUsd = ddUsd;
      if (ddPct > maxDdPct) maxDdPct = ddPct;
      points.push({
        idx: i + 1,
        equity: balAfter,
        label: `#${t.deal_ticket}`,
        pnl: p,
        symbol: t.symbol || '',
        side: t.direction || '',
        tier: t.risk_tier || '',
        time: fmtBdtShort(t.closed_at),
        isLive: false,
      });
    });

    if (Math.abs(floatPnl) > 0.001 || (sum.open_trades_count || 0) > 0) {
      points.push({
        idx: points.length,
        equity: valEq,
        label: 'LIVE',
        pnl: floatPnl,
        symbol: 'FLOAT',
        tier: sum.current_tier || '',
        time: 'Now',
        isLive: true,
      });
    }

    const totalTrades = chron.length;
    const wr = totalTrades > 0 ? (wins / totalTrades) * 100 : 0;
    const pf = grossLoss > 0 ? (grossWin / grossLoss) : (grossWin > 0 ? Infinity : 0);
    const avgWin = wins > 0 ? grossWin / wins : 0;
    const avgLoss = losses > 0 ? grossLoss / losses : 0;
    const expectancy = totalTrades > 0 ? (grossWin - grossLoss) / totalTrades : 0;

    const kpiEl = document.getElementById('mt-perf-kpis');
    if (kpiEl) {
      const card = (lbl, val, sub, valCls = 'text-slate-900') => `
        <div class="rounded border border-slate-200 bg-slate-50/70 px-2 py-1.5 min-w-0">
          <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400 truncate">${lbl}</div>
          <div class="text-xs font-extrabold font-mono ${valCls} truncate mt-0.5">${val}</div>
          <div class="text-[9px] font-mono text-slate-500 truncate">${sub}</div>
        </div>`;
      kpiEl.innerHTML = [
        card('Net Return', `${retPct >= 0 ? '+' : ''}${retPct.toFixed(2)}%`, fmtSignedUsd(totalPnl), totalPnl >= 0 ? 'text-emerald-700' : 'text-rose-700'),
        card('Closed Trades', `${totalTrades}`, `${wins}W · ${losses}L`),
        card('Win Rate', `${wr.toFixed(1)}%`, totalTrades ? `${wins}/${totalTrades} wins` : 'No closed deals', wr >= 50 ? 'text-emerald-700' : 'text-slate-900'),
        card('Profit Factor', pf === Infinity ? '∞' : pf.toFixed(2), `Exp ${fmtSignedUsd(expectancy)}/T`, pf >= 1.2 ? 'text-emerald-700' : 'text-slate-900'),
        card('Avg Win / Loss', `${fmtUsd(avgWin)}`, `Loss -${fmtUsd(avgLoss)}`),
        card('Best / Worst', bestTr !== null ? fmtSignedUsd(bestTr) : '—', worstTr !== null ? `Min ${fmtSignedUsd(worstTr)}` : '—'),
        card('Max Drawdown', `-${fmtUsd(maxDdUsd)}`, `${maxDdPct.toFixed(2)}% peak-DD`, maxDdUsd > 0 ? 'text-rose-700' : 'text-slate-700'),
        card('Live Equity', fmtUsd(valEq), `Real ${fmtSignedUsd(realPnl)}`, valEq >= alloc ? 'text-emerald-700' : 'text-rose-700'),
      ].join('');
    }

    const subEl = document.getElementById('mt-eq-curve-sub');
    if (subEl) {
      subEl.textContent = `${totalTrades} closed deal${totalTrades === 1 ? '' : 's'} · Start ${fmtUsd(alloc)} → Valuation ${fmtUsd(valEq)}`;
    }

    const svg = document.getElementById('mt-equity-svg');
    const tip = document.getElementById('mt-equity-tooltip');
    if (!svg) return;

    const W = 820;
    const H = 240;
    const padL = 58;
    const padR = 20;
    const padT = 18;
    const padB = 26;
    const plotW = W - padL - padR;
    const plotH = H - padT - padB;

    const target = Number(sum.profit_target ?? alloc * 2);
    const floor = Number(sum.terminal_floor ?? 0);
    const vals = points.map((p) => p.equity);
    vals.push(alloc);
    let minY = Math.min(...vals);
    let maxY = Math.max(...vals);
    if (maxY - minY < Math.max(20, alloc * 0.15)) {
      const mid = (maxY + minY) / 2;
      const span = Math.max(25, alloc * 0.12);
      minY = Math.max(floor, mid - span);
      maxY = mid + span;
    } else {
      const m = (maxY - minY) * 0.14;
      minY = Math.max(floor, minY - m);
      maxY = maxY + m;
    }

    const xOf = (i) => padL + (points.length <= 1 ? plotW / 2 : (i / (points.length - 1)) * plotW);
    const yOf = (v) => padT + ((maxY - v) / Math.max(1e-6, maxY - minY)) * plotH;

    let gridSvg = '';
    for (let g = 0; g <= 4; g++) {
      const v = minY + ((maxY - minY) * g) / 4;
      const yy = yOf(v);
      gridSvg += `<line x1="${padL}" y1="${yy.toFixed(1)}" x2="${W - padR}" y2="${yy.toFixed(1)}" stroke="#e2e8f0" stroke-width="1" />`;
      gridSvg += `<text x="${padL - 6}" y="${(yy + 3.5).toFixed(1)}" text-anchor="end" font-size="10" font-family="JetBrains Mono, monospace" fill="#64748b">$${v.toFixed(0)}</text>`;
    }

    // Starting capital baseline
    const yBase = yOf(alloc);
    gridSvg += `<line x1="${padL}" y1="${yBase.toFixed(1)}" x2="${W - padR}" y2="${yBase.toFixed(1)}" stroke="#94a3b8" stroke-dasharray="4,3" stroke-width="1" />`;
    if (target >= minY && target <= maxY) {
      const yT = yOf(target);
      gridSvg += `<line x1="${padL}" y1="${yT.toFixed(1)}" x2="${W - padR}" y2="${yT.toFixed(1)}" stroke="#10b981" stroke-dasharray="3,3" stroke-width="1" />`;
    }

    const pathPts = points.map((p, i) => `${xOf(i).toFixed(1)},${yOf(p.equity).toFixed(1)}`).join(' ');
    const areaPts = `${xOf(0).toFixed(1)},${(H - padB).toFixed(1)} ${pathPts} ${xOf(points.length - 1).toFixed(1)},${(H - padB).toFixed(1)}`;
    const lineCol = valEq >= alloc ? '#2563EB' : '#e11d48';
    const fillCol = valEq >= alloc ? 'rgba(37, 99, 235, 0.09)' : 'rgba(225, 29, 72, 0.08)';

    const dotsSvg = points.map((p, i) => {
      const cx = xOf(i).toFixed(1);
      const cy = yOf(p.equity).toFixed(1);
      const col = p.isLive ? '#4f46e5' : (i === 0 ? '#64748b' : (p.pnl >= 0 ? '#10b981' : '#e11d48'));
      const r = p.isLive ? 5 : 4;
      const xLbl = (i === 0 || i === points.length - 1 || (points.length <= 10) || i % Math.ceil(points.length / 8) === 0)
        ? `<text x="${cx}" y="${H - 8}" text-anchor="middle" font-size="9" font-family="JetBrains Mono, monospace" fill="#64748b">${esc(p.label)}</text>`
        : '';
      return `${xLbl}<circle class="mt-eq-dot cursor-pointer" data-pt-idx="${i}" cx="${cx}" cy="${cy}" r="${r}" fill="${col}" stroke="#ffffff" stroke-width="1.5" />`;
    }).join('');

    svg.innerHTML = `
      ${gridSvg}
      <polygon points="${areaPts}" fill="${fillCol}" />
      <polyline points="${pathPts}" fill="none" stroke="${lineCol}" stroke-width="2" stroke-linejoin="round" />
      ${dotsSvg}`;

    if (tip) {
      svg.querySelectorAll('.mt-eq-dot').forEach((dot) => {
        dot.addEventListener('mouseenter', (e) => {
          const p = points[Number(dot.dataset.ptIdx)];
          if (!p) return;
          tip.innerHTML = `
            <div class="font-bold text-slate-900">${esc(p.label)} ${esc(p.symbol)} ${esc(p.side || '')}</div>
            <div class="font-mono text-[10px]">Eq: <strong>${fmtUsd(p.equity)}</strong> · PnL: <strong class="${p.pnl >= 0 ? 'text-emerald-600' : 'text-rose-600'}">${fmtSignedUsd(p.pnl)}</strong></div>
            ${p.tier ? `<div class="text-[9px] text-slate-500">${esc(p.tier)}${p.time ? ' · ' + esc(p.time) : ''}</div>` : ''}`;
          tip.classList.remove('hidden');
          const wrapRect = svg.parentElement.getBoundingClientRect();
          const left = Math.min(wrapRect.width - 170, Math.max(8, e.clientX - wrapRect.left + 10));
          const top = Math.max(6, e.clientY - wrapRect.top - 48);
          tip.style.left = `${left}px`;
          tip.style.top = `${top}px`;
        });
        dot.addEventListener('mouseleave', () => tip.classList.add('hidden'));
      });
    }
  }

  // ---------- Render: Live 4-Step Risk Management Stage & Ladders ----------
  function renderRiskStagePanel() {
    const esc = S().esc || ((x) => String(x ?? ''));
    const snap = ui.snapshot || {};
    const sum = snap.desk_summary || {};
    const cfg = (snap.config && snap.config.risk_config) || {};

    const alloc = Number(sum.allocated_capital ?? cfg.allocated_capital ?? 200);
    const target = Number(sum.profit_target ?? cfg.profit_target ?? 400);
    const floor = Number(sum.terminal_floor ?? cfg.terminal_floor ?? 0);
    const cycBal = Number(sum.cycle_balance ?? alloc);
    const effBal = Number(sum.effective_balance ?? cycBal);
    const openRisk = Number(sum.open_risk_amount || 0) + Number(sum.pending_risk_amount || 0);
    const nextRisk = Number(sum.next_trade_risk || 0);
    const band = Array.isArray(sum.next_risk_band) ? sum.next_risk_band : [0, nextRisk];
    const rr = Number(sum.default_rr || cfg.rr_ratio || 2.0);
    const tierName = String(sum.current_tier || '—');
    const halted = Boolean(sum.risk_halted);

    const stBadge = document.getElementById('mt-risk-stage-badge');
    const cycBadge = document.getElementById('mt-risk-cycle-badge');
    const haltBadge = document.getElementById('mt-risk-halt-badge');
    if (stBadge) stBadge.textContent = `Stage: ${tierName}`;
    if (cycBadge) cycBadge.textContent = `Cycle #${sum.cycle_number || 1} · 1:${rr}`;
    if (haltBadge) {
      haltBadge.textContent = halted ? `HALTED: ${sum.halt_reason || 'LIMIT'}` : 'ACTIVE · PROTECTED';
      haltBadge.className = halted
        ? 'px-2 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 font-mono text-[10px] font-bold'
        : 'px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 font-mono text-[10px] font-bold';
    }

    // Manual Desk Halt Decision Banner
    const mtDec = document.getElementById('mt-halt-decision-banner');
    if (mtDec) {
      mtDec.classList.toggle('hidden', !halted);
      if (halted) {
        const isTarget = String(sum.halt_reason || '').toUpperCase().includes('TARGET');
        mtDec.className = isTarget
          ? 'rounded-lg border-2 border-emerald-300 bg-emerald-50/70 p-3 space-y-2'
          : 'rounded-lg border-2 border-rose-300 bg-rose-50/70 p-3 space-y-2';
        const openN = Array.isArray(sum.open_positions) ? sum.open_positions.length : 0;
        const mTitle = document.getElementById('mt-decision-title');
        const mSub = document.getElementById('mt-decision-sub');
        const mWarn = document.getElementById('mt-decision-open-warn');
        const mCap = document.getElementById('mt-decision-cap');
        const mBtn = document.getElementById('btn-mt-decision-restart');
        const mFree = document.getElementById('mt-decision-free-pill');

        if (!ui.freePoolFetched && S().api) {
          ui.freePoolFetched = true;
          S().api('/capital/overview').then((res) => {
            if (res && res.data && res.data.budgets) {
              ui.freePoolUsd = Number(res.data.budgets.unbudgeted_free_pool || 0);
              renderRiskStagePanel();
            }
          }).catch(() => {});
        }
        const freeAvail = Number(ui.freePoolUsd || 0);
        if (mFree) mFree.textContent = `Free Pool: ${fmtUsd(freeAvail)}`;
        if (mTitle) {
          mTitle.textContent = isTarget ? '🎯 Manual Profit Target Reached — Start Next Cycle' : '🛑 Manual Max DD / Floor Hit — Refill from Free Pool';
          mTitle.className = `text-xs font-extrabold ${isTarget ? 'text-emerald-900' : 'text-rose-900'}`;
        }
        if (mSub) {
          mSub.textContent = isTarget
            ? 'Profit secured. Choose next cycle capital & start fresh.'
            : (freeAvail > 0 ? 'Set next cycle capital from Free Pool and start fresh.' : 'No Free Pool available — move profit or add funds first.');
        }
        if (mCap && document.activeElement !== mCap) mCap.value = String(alloc);
        if (mWarn) {
          mWarn.classList.toggle('hidden', openN === 0);
          if (openN > 0) mWarn.textContent = `⚠️ ${openN} open position(s) — Close all positions before resetting cycle.`;
        }
        const canStart = openN === 0 && (isTarget || freeAvail > 0);
        if (mBtn) {
          mBtn.disabled = !canStart;
          mBtn.classList.toggle('opacity-50', !canStart);
          mBtn.classList.toggle('cursor-not-allowed', !canStart);
          mBtn.textContent = isTarget ? 'Lock Profit & Start Next Cycle' : 'Refill & Start New Cycle';
        }
      }
    }

    const gridEl = document.getElementById('mt-risk-metrics-grid');
    if (gridEl) {
      const box = (k, v, s, cls = 'text-slate-900') => `
        <div class="rounded border border-slate-200 bg-slate-50/70 px-2 py-1.5 min-w-0">
          <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400 truncate">${k}</div>
          <div class="text-xs font-extrabold font-mono ${cls} truncate mt-0.5">${v}</div>
          <div class="text-[9px] font-mono text-slate-500 truncate">${s}</div>
        </div>`;
      gridEl.innerHTML = [
        box('Allocated Base', fmtUsd(alloc), `Floor ${fmtUsd(floor)}`),
        box('Cycle Balance', fmtUsd(cycBal), `Target ${fmtUsd(target)}`, cycBal >= alloc ? 'text-emerald-700' : 'text-rose-700'),
        box('Open+Pend Risk', fmtUsd(openRisk), `Max ${sum.max_open_trades || 1} trade(s)`),
        box('Effective Bal', fmtUsd(effBal), 'Used for tier step', effBal >= alloc ? 'text-emerald-700' : 'text-amber-700'),
        box('Next Trade Risk', fmtUsd(nextRisk), `Band ${fmtUsd(band[0])}–${fmtUsd(band[1])}`, 'text-indigo-700'),
        box('Locked Profit', fmtUsd(sum.locked_profit_total || 0), `Real ${fmtSignedUsd(sum.realized_pnl || 0)}`),
      ].join('');
    }

    // Floor-to-Target progress bar
    const fLbl = document.getElementById('mt-ft-floor-lbl');
    const bLbl = document.getElementById('mt-ft-base-lbl');
    const tLbl = document.getElementById('mt-ft-target-lbl');
    const cFloor = document.getElementById('mt-ft-cushion-floor');
    const eLbl = document.getElementById('mt-ft-eff-bal');
    const rTgt = document.getElementById('mt-ft-rem-target');
    const fill = document.getElementById('mt-ft-fill');
    const dot = document.getElementById('mt-ft-dot');

    if (fLbl) fLbl.textContent = `Floor: ${fmtUsd(floor)}`;
    if (bLbl) bLbl.textContent = `Base: ${fmtUsd(alloc)}`;
    if (tLbl) tLbl.textContent = `Target: ${fmtUsd(target)}`;
    if (cFloor) cFloor.textContent = `Above Floor: ${fmtUsd(Math.max(0, effBal - floor))}`;
    if (eLbl) eLbl.textContent = `Effective: ${fmtUsd(effBal)}`;
    if (rTgt) rTgt.textContent = `To Target: ${fmtUsd(Math.max(0, target - effBal))}`;

    const span = Math.max(1e-6, target - floor);
    const pct = Math.max(0, Math.min(100, ((effBal - floor) / span) * 100));
    const basePct = Math.max(0, Math.min(100, ((alloc - floor) / span) * 100));
    if (dot) dot.style.left = `${pct.toFixed(1)}%`;
    if (fill) {
      const leftPct = Math.min(pct, basePct);
      const wPct = Math.abs(pct - basePct);
      fill.style.left = `${leftPct.toFixed(1)}%`;
      fill.style.width = `${wPct.toFixed(1)}%`;
      fill.style.background = effBal >= alloc ? '#10b981' : '#f59e0b';
    }

    // Profit Scaling & Drawdown Defense Ladders
    const pTiers = Array.isArray(cfg.profit_tiers) ? cfg.profit_tiers : [];
    const dTiers = Array.isArray(cfg.dd_tiers) ? cfg.dd_tiers : [];

    const pBody = document.getElementById('mt-live-profit-ladder');
    if (pBody) {
      pBody.innerHTML = pTiers.length
        ? pTiers.map((t) => {
            const isAct = effBal >= Number(t.min) && effBal < Number(t.max);
            const passed = effBal >= Number(t.max);
            const rew = Number(t.risk) * rr;
            const stHtml = isAct
              ? `<span class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[9px] font-extrabold">ACTIVE</span>`
              : (passed ? `<span class="text-emerald-600 text-[9px] font-bold">PASSED</span>` : `<span class="text-slate-400 text-[9px]">NEXT</span>`);
            return `<tr class="${isAct ? 'mt-row-active' : ''}">
              <td>Profit #${esc(t.step)}</td>
              <td>${fmtUsd(t.min)} – ${fmtUsd(t.max)}</td>
              <td>+${fmtUsd(t.cushion)}</td>
              <td class="text-rose-600 font-bold">${fmtUsd(t.risk)}</td>
              <td class="text-emerald-600 font-bold">${fmtUsd(rew)}</td>
              <td>${stHtml}</td>
            </tr>`;
          }).join('')
        : `<tr><td colspan="6" class="text-center text-slate-400 py-2">No profit tiers configured</td></tr>`;
    }

    const dBody = document.getElementById('mt-live-dd-ladder');
    if (dBody) {
      dBody.innerHTML = dTiers.length
        ? dTiers.map((t) => {
            const isAct = effBal < alloc && effBal > Number(t.min) && effBal <= Number(t.max);
            const breached = effBal <= Number(t.min);
            const rew = Number(t.risk) * rr;
            const stHtml = isAct
              ? `<span class="px-1.5 py-0.5 rounded bg-amber-500 text-slate-950 text-[9px] font-extrabold">ACTIVE</span>`
              : (breached ? `<span class="text-rose-600 text-[9px] font-bold">BREACHED</span>` : `<span class="text-slate-400 text-[9px]">STANDBY</span>`);
            return `<tr class="${isAct ? 'mt-row-active' : ''}">
              <td>DD #${esc(t.step)}</td>
              <td>${fmtUsd(t.min)} – ${fmtUsd(t.max)}</td>
              <td>${fmtUsd(t.cushion)}</td>
              <td class="text-rose-600 font-bold">${fmtUsd(t.risk)}</td>
              <td class="text-emerald-600 font-bold">${fmtUsd(rew)}</td>
              <td>${stHtml}</td>
            </tr>`;
          }).join('')
        : `<tr><td colspan="6" class="text-center text-slate-400 py-2">No drawdown tiers configured</td></tr>`;
    }
  }

  // ---------- Render: Overall Daily Drawdown Safeguard Dashboard ----------
  function renderDailyDrawdownPanel() {
    const esc = S().esc || ((x) => String(x ?? ''));
    const snap = ui.snapshot || {};
    const sum = snap.desk_summary || {};
    const sg = sum.daily_safeguard || {};
    const allTrades = Array.isArray(sum.recent_trades) ? sum.recent_trades : [];
    const fSym = String(ui.analyticsAssetFilter || 'ALL').toUpperCase();
    const trades = fSym === 'ALL' ? allTrades : allTrades.filter((t) => String((t && t.symbol) || '').toUpperCase() === fSym);

    const allowed = sg.allowed !== false;
    const tToday = Number(sg.trades_today || 0);
    const wToday = Number(sg.wins_today || 0);
    const lToday = Number(sg.losses_today || 0);
    const maxT = Number(sg.max_trades_daily || 6);
    const maxL = Number(sg.max_daily_losses || 4);
    const minWrT = Number(sg.min_trades_for_win_rate || 5);
    const minWrPct = Number(sg.min_win_rate_pct || 40);
    const wrPct = Number(sg.win_rate_pct || 0);
    const dailyPnl = Number(sg.daily_pnl || 0);
    const resetHr = Number(sg.reset_hour_bdt ?? 3);
    const dayKey = String(sg.trading_day || '');

    const banner = document.getElementById('mt-dd-banner');
    const bTitle = document.getElementById('mt-dd-banner-title');
    const bSub = document.getElementById('mt-dd-banner-sub');
    const bPnl = document.getElementById('mt-dd-daily-pnl');
    if (banner) {
      banner.className = allowed
        ? 'flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-md border bg-emerald-50 border-emerald-200 text-emerald-900'
        : 'flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-md border bg-rose-50 border-rose-200 text-rose-900';
    }
    if (bTitle) {
      bTitle.textContent = allowed
        ? `Daily Trade Safeguard: SAFE TO TRADE (${sg.reason || 'ALLOWED'})`
        : `Daily Trade Safeguard: PAUSED — ${sg.reason || 'DAILY LIMIT REACHED'}`;
    }
    if (bSub) {
      const hrStr = String(resetHr).padStart(2, '0') + ':00 AM BDT';
      bSub.textContent = `Trading Day: ${dayKey || 'Today'} · Auto Reset: ${hrStr} · W/L: ${wToday}W / ${lToday}L`;
    }
    if (bPnl) {
      bPnl.textContent = `Today: ${fmtSignedUsd(dailyPnl)}`;
      bPnl.className = `px-2 py-0.5 rounded bg-white border font-mono text-xs font-extrabold ${dailyPnl >= 0 ? 'border-emerald-200 text-emerald-700' : 'border-rose-200 text-rose-700'}`;
    }

    const gaugesEl = document.getElementById('mt-dd-gauges');
    if (gaugesEl) {
      const tradePct = Math.min(100, maxT > 0 ? (tToday / maxT) * 100 : 0);
      const lossPct = Math.min(100, maxL > 0 ? (lToday / maxL) * 100 : 0);
      const wrBarPct = Math.min(100, wrPct);
      const remT = Math.max(0, maxT - tToday);
      const remL = Math.max(0, maxL - lToday);

      const tCol = tradePct >= 100 ? 'bg-rose-600' : tradePct >= 75 ? 'bg-amber-500' : 'bg-blue-600';
      const lCol = lossPct >= 100 ? 'bg-rose-600' : lossPct >= 75 ? 'bg-amber-500' : 'bg-emerald-500';
      const wrActive = tToday >= minWrT;
      const wrOk = !wrActive || wrPct >= minWrPct;
      const wrCol = wrOk ? 'bg-emerald-500' : 'bg-rose-600';

      gaugesEl.innerHTML = `
        <div class="rounded-md border border-slate-200 bg-slate-50/70 p-2.5 space-y-1.5">
          <div class="flex items-center justify-between text-[11px]">
            <span class="font-bold text-slate-700">1. Daily Trades Cap</span>
            <span class="font-mono font-extrabold text-slate-900">${tToday} / ${maxT}</span>
          </div>
          <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden"><div class="h-full ${tCol}" style="width:${tradePct.toFixed(0)}%"></div></div>
          <div class="text-[10px] font-mono text-slate-500">${remT > 0 ? `${remT} trade${remT === 1 ? '' : 's'} remaining today` : 'Daily trade limit reached'}</div>
        </div>
        <div class="rounded-md border border-slate-200 bg-slate-50/70 p-2.5 space-y-1.5">
          <div class="flex items-center justify-between text-[11px]">
            <span class="font-bold text-slate-700">2. Daily Loss Lockout</span>
            <span class="font-mono font-extrabold ${remL <= 1 ? 'text-rose-700' : 'text-slate-900'}">${lToday} / ${maxL}</span>
          </div>
          <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden"><div class="h-full ${lCol}" style="width:${lossPct.toFixed(0)}%"></div></div>
          <div class="text-[10px] font-mono ${remL <= 1 ? 'text-rose-600 font-bold' : 'text-slate-500'}">${remL > 0 ? `${remL} loss${remL === 1 ? '' : 'es'} before lockout` : 'Locked out until next reset'}</div>
        </div>
        <div class="rounded-md border border-slate-200 bg-slate-50/70 p-2.5 space-y-1.5">
          <div class="flex items-center justify-between text-[11px]">
            <span class="font-bold text-slate-700">3. Win Rate Gate (&ge;${minWrPct}%)</span>
            <span class="font-mono font-extrabold ${wrOk ? 'text-emerald-700' : 'text-rose-700'}">${wrPct.toFixed(1)}%</span>
          </div>
          <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden"><div class="h-full ${wrCol}" style="width:${wrBarPct.toFixed(0)}%"></div></div>
          <div class="text-[10px] font-mono text-slate-500">${wrActive ? (wrOk ? 'WR gate passing' : `Below ${minWrPct}% min — paused`) : `Activates at ${minWrT} trades (${tToday}/${minWrT})`}</div>
        </div>`;
    }

    // Filter today's trades
    const todayTrades = dayKey
      ? trades.filter((t) => getBdtTradingDay(t.closed_at, resetHr) === dayKey)
      : trades.slice(0, tToday);

    const sumLbl = document.getElementById('mt-dd-today-summary');
    if (sumLbl) sumLbl.textContent = `${todayTrades.length} closed today · ${wToday}W / ${lToday}L · ${fmtSignedUsd(dailyPnl)}`;

    const ttEl = document.getElementById('mt-dd-today-trades');
    if (ttEl) {
      if (!todayTrades.length) {
        ttEl.innerHTML = `<div class="text-[11px] text-slate-400 text-center py-3">No closed trades recorded for trading day ${esc(dayKey || 'today')}.</div>`;
      } else {
        ttEl.innerHTML = `
          <table class="mt-table font-mono">
            <thead><tr><th>Deal</th><th>Closed (BDT)</th><th>Symbol</th><th>Side</th><th>Lot</th><th>Entry → Exit</th><th>Stage</th><th>PnL</th><th>Bal</th></tr></thead>
            <tbody>${todayTrades.map((t) => {
              const p = Number(t.pnl || 0);
              const rowCls = p > 0 ? 'mt-row-profit' : (p < 0 ? 'mt-row-loss' : '');
              const pillCls = p > 0 ? 'mt-pnl-pill-win' : (p < 0 ? 'mt-pnl-pill-loss' : 'mt-pnl-pill-flat');
              return `<tr class="${rowCls}">
                <td class="text-slate-500">#${esc(t.deal_ticket)}</td>
                <td>${esc(fmtBdtShort(t.closed_at))}</td>
                <td class="font-bold">${esc(t.symbol)}</td>
                <td><span class="px-1.5 py-0.5 rounded text-[9px] font-bold ${t.direction === 'BUY' ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(t.direction)}</span></td>
                <td>${esc(t.lot)}</td>
                <td>${esc(t.entry_price)} → ${esc(t.exit_price)}</td>
                <td class="text-slate-600">${esc(t.risk_tier || '—')}</td>
                <td><span class="mt-pnl-pill ${pillCls}">${fmtSignedUsd(p)}</span></td>
                <td>${fmtUsd(t.balance_after)}</td>
              </tr>`;
            }).join('')}</tbody>
          </table>`;
      }
    }
  }

  // ---------- Render: Open Positions, Pending Orders, Closed History & Event Logs ----------
  function renderDailyProfile() {
    const esc = S().esc || ((x) => String(x ?? ''));
    const snap = ui.snapshot || {};
    const rawDp = snap.daily_profile;
    const rawDps = (snap.daily_profiles && typeof snap.daily_profiles === 'object') ? snap.daily_profiles : {};
    const dps = { ...rawDps };
    if (rawDp && rawDp.symbol && !dps[rawDp.symbol]) dps[rawDp.symbol] = rawDp;

    const badge = document.getElementById('mt-profile-tab-badge');
    const box = document.getElementById('mt-blotter-profile');
    const fSym = String(ui.analyticsAssetFilter || 'ALL').toUpperCase();
    const keys = Object.keys(dps).filter((k) => dps[k] && dps[k].top_case);

    let dp = null;
    if (fSym === 'ALL') {
      const actSym = String(snap.active_symbol || '').toUpperCase();
      const matchKey = keys.find((k) => k.toUpperCase() === actSym) || keys[0];
      dp = matchKey ? dps[matchKey] : null;
    } else {
      const matchKey = keys.find((k) => k.toUpperCase() === fSym);
      dp = matchKey ? dps[matchKey] : null;
    }

    if (!dp || !dp.top_case) {
      if (badge) badge.textContent = '—';
      const targetLbl = fSym === 'ALL' ? (snap.active_symbol || 'অ্যাসেট') : ui.analyticsAssetFilter;
      if (box) box.innerHTML = `<div class="text-[11px] text-slate-400 text-center py-4">${esc(targetLbl)}-এর লাইভ নিউ ইয়র্ক সেশন ডেটার জন্য অপেক্ষা করা হচ্ছে…</div>`;
      return;
    }

    const bnCases = {
      1: { name: 'এক্সপ্যানশন (ট্রেন্ড চলমান)', ny: 'নিউ ইয়র্ক সেশনে লন্ডনের হাই বা লো ব্রেক করে সামান্য পুলব্যাক নিবে (লন্ডনের বিপরীত প্রান্ত না ভেঙে), তারপর একই দিকে শক্তিশালী মুভ দিবে।' },
      2: { name: 'লন্ডন রেঞ্জ, নিউ ইয়র্ক ম্যানিপুলেশন', ny: 'নিউ ইয়র্ক সেশনে লন্ডনের লিকুইডিটি সুইপ করবে, মার্কেট স্ট্রাকচার শিফট (MSS) হবে, এরপর মূল দিকে দ্রুত মুভ করবে।' },
      3: { name: 'লন্ডন বিস্তার ও নিউ ইয়র্ক চলমান', ny: 'লন্ডন এশিয়ার লিকুইডিটি নিয়ে মুভ দেওয়ার পর নিউ ইয়র্কে পুলব্যাক নিবে এবং কিলজোনের বাইরে আবার বিস্তার শুরু করবে।' },
      4: { name: 'লন্ডন বিস্তার, নিউ ইয়র্ক কনসলিডেশন', ny: 'লন্ডন সেশনে এশিয়ার লিকুইডিটি নিয়ে বড় মুভ হয়ে যাওয়ার পর নিউ ইয়র্কে মার্কেট সাইডওয়েজ রেঞ্জে আটকে থাকবে।' },
      5: { name: 'এশিয়া-লন্ডন বিস্তার, নিউ ইয়র্ক রেঞ্জ', ny: 'এশিয়া ও লন্ডন দুই সেশনেই বড় মুভ হয়ে যাওয়ায় নিউ ইয়র্কে মার্কেট ক্লান্ত হয়ে কনসলিডেশনে থাকবে।' },
      6: { name: 'নিউ ইয়র্ক ম্যানিপুলেশন (ডুয়াল সুইপ)', ny: 'এশিয়া ও লন্ডন দুই সেশনই রেঞ্জে থাকার পর নিউ ইয়র্ক উভয় সেশনের লিকুইডিটি সুইপ করে একদিকে শক্তিশালী মুভ দিবে।' },
      7: { name: 'নিউ ইয়র্ক সম্পূর্ণ রিভার্সাল', ny: 'লন্ডনের মুভের বিপরীতে নিউ ইয়র্ক সেশন সম্পূর্ণ ঘুরে যাবে এবং মূল বায়াসের দিকে শক্তিশালী বিস্তার দিবে।' },
      8: { name: 'কিলজোনের বাইরে বিস্তার', ny: 'এশিয়া ও লন্ডন দুই সেশনই রেঞ্জে থাকবে এবং নির্ধারিত কিলজোনের বাইরে গিয়ে মূল মুভ (বিস্তার) শুরু হবে।' },
      9: { name: 'সিক অ্যান্ড ডেস্ট্রয় (চপি মার্কেট)', ny: 'এশিয়া ও লন্ডন লিকুইডিটি সুইপ করলেও নিউ ইয়র্কে বড় কোনো ট্রেন্ড তৈরি হবে না — ট্রেড এড়িয়ে চলাই নিরাপদ।' },
    };
    const bnBiasAct = {
      continuation: 'ট্রেন্ড চলবে',
      manipulation_reversal: 'ম্যানিপুলেশন রিভার্সাল',
      consolidation_caution: 'কনসলিডেশন (সতর্কতা)',
      dual_sweep_reversal: 'ডুয়াল সুইপ রিভার্সাল',
      full_reversal: 'সম্পূর্ণ রিভার্সাল',
      delayed_expansion: 'বিলম্বিত বিস্তার',
      avoid_chop: 'চপি মার্কেট (এড়িয়ে চলুন)',
    };
    const bnValMap = {
      EXPAND: 'বিস্তার',
      RANGE: 'রেঞ্জ',
      CONTINUE: 'চলমান',
      REVERSE: 'রিভার্সাল',
      DIRECTIONAL: 'একমুখী',
      LIQUIDITY: 'লিকুইডিটি',
      BULL: 'বুলিশ ↑',
      BEAR: 'বিয়ারিশ ↓',
      YES: 'হ্যাঁ',
      NO: 'না',
      NEUTRAL: 'নিরপেক্ষ',
      UNKNOWN: 'অজানা',
    };
    const trCase = (c) => bnCases[Number(c && c.id)] || { name: (c && c.name) || '', ny: (c && c.ny) || '' };

    const top = dp.top_case;
    const topBn = trCase(top);
    if (badge) {
      badge.textContent = (fSym === 'ALL' && keys.length > 1)
        ? `${keys.length} অ্যাসেট`
        : `#${top.id} ${top.score}%`;
    }
    if (!box) return;

    const allStrip = (fSym === 'ALL' && keys.length > 1) ? `
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
        ${keys.map((k) => {
          const item = dps[k];
          const t = item.top_case || {};
          const tBn = trCase(t);
          const isCur = item.symbol === dp.symbol;
          return `
            <button type="button" data-ma-prof-sym="${esc(item.symbol)}" class="text-left rounded-md border ${isCur ? 'border-indigo-400 bg-indigo-50/70' : 'border-slate-200 bg-white hover:bg-slate-50'} p-2 transition">
              <div class="flex items-center justify-between gap-1.5">
                <span class="px-1.5 py-0.5 rounded bg-slate-900 text-white text-[10px] font-mono font-extrabold">${esc(item.symbol)}</span>
                <span class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-mono font-extrabold">${esc(t.score)}%</span>
              </div>
              <div class="text-[11px] font-extrabold text-slate-900 truncate mt-1">#${esc(t.id)} ${esc(tBn.name)}</div>
              <div class="text-[10px] text-slate-500 truncate">${esc(tBn.ny || '')}</div>
            </button>`;
        }).join('')}
      </div>` : '';

    const si = dp.session_inputs || {};
    const ar = dp.asian_range || {};
    const lr = dp.london_range || {};
    const cases = Array.isArray(dp.cases) ? dp.cases : [];

    const pill = (lbl, val) => {
      const v = String(val || 'unknown').toUpperCase();
      const vBn = bnValMap[v] || v;
      const cls = v === 'BULL' || v === 'YES' || v === 'EXPAND' || v === 'CONTINUE'
        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
        : v === 'BEAR' || v === 'REVERSE'
          ? 'bg-rose-50 text-rose-800 border-rose-200'
          : 'bg-slate-50 text-slate-700 border-slate-200';
      return `<span class="px-1.5 py-0.5 rounded border text-[10px] font-bold ${cls}">${esc(lbl)}: ${esc(vBn)}</span>`;
    };

    box.innerHTML = `
      ${allStrip}
      <div class="rounded-md border border-indigo-200 bg-indigo-50/70 p-2.5 flex flex-wrap items-center justify-between gap-2">
        <div class="min-w-0">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-extrabold font-mono">${esc(dp.symbol)}</span>
            <span class="text-xs font-extrabold text-slate-900">সেরা প্রোফাইল: #${esc(top.id)} ${esc(topBn.name)}</span>
            <span class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-extrabold font-mono">${esc(top.score)}%</span>
            <span class="text-[10px] font-mono text-slate-500">(নিয়ম ${esc(top.rule_score)}% · ML ${esc(top.ml_prob)}%)</span>
          </div>
          <div class="text-[11px] text-slate-700 mt-1"><strong>নিউ ইয়র্ক পূর্বাভাস:</strong> ${esc(topBn.ny)}</div>
        </div>
        <div class="text-[10px] font-mono text-slate-600 shrink-0">
          ${ar.range_points ? `এশিয়ান রেঞ্জ: <strong>${esc(ar.range_points)}</strong>` : ''}
          ${lr.range_points ? ` · লন্ডন রেঞ্জ: <strong>${esc(lr.range_points)}</strong>` : ''}
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-1.5">
        ${pill('এশিয়া', si.asia)}
        ${pill('এশিয়া দিক', si.asiaDir)}
        ${pill('লন্ডন', si.london)}
        ${pill('লন্ডন দিক', si.londonDir)}
        ${pill('সুইপ', si.sweep)}
        ${pill('শক্তিশালী', si.strong)}
        ${pill('বায়াস', si.bias)}
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
        ${cases.map((c, idx) => {
          const isTop = idx === 0;
          const barW = Math.max(4, Math.min(100, Number(c.score || 0)));
          const cBn = trCase(c);
          const actBn = bnBiasAct[String(c.bias_action || '')] || c.bias_action || '';
          return `
            <div class="rounded border ${isTop ? 'border-indigo-400 bg-indigo-50/40' : 'border-slate-200 bg-white'} p-2 space-y-1">
              <div class="flex items-center justify-between gap-1 text-[11px]">
                <span class="font-extrabold text-slate-900 truncate">#${esc(c.id)} ${esc(cBn.name)}</span>
                <span class="font-mono font-extrabold ${isTop ? 'text-indigo-700' : 'text-slate-700'}">${esc(c.score)}%</span>
              </div>
              <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full ${isTop ? 'bg-indigo-600' : 'bg-slate-400'}" style="width:${barW}%"></div>
              </div>
              <div class="text-[10px] text-slate-500">নিয়ম ${esc(c.rule_score)}% · ML ${esc(c.ml_prob)}% · <span class="font-bold text-slate-700">${esc(actBn)}</span></div>
              <div class="text-[10px] text-slate-600 leading-snug">${esc(cBn.ny)}</div>
            </div>`;
        }).join('')}
      </div>`;
    box.querySelectorAll('[data-ma-prof-sym]').forEach((btn) => {
      btn.addEventListener('click', () => {
        ui.analyticsAssetFilter = btn.getAttribute('data-ma-prof-sym') || 'ALL';
        renderBlotter();
        renderEquityAndStats();
      });
    });
  }

  function renderAnalyticsAssetFilter(openPos, pendOrd, trades) {
    const pillsEl = document.getElementById('ma-desk-asset-pills');
    if (!pillsEl) return;
    const esc = S().esc || ((x) => String(x ?? ''));
    const symSet = new Set();
    const wl = Array.isArray(ui.snapshot && ui.snapshot.watchlist) ? ui.snapshot.watchlist : [];
    wl.forEach((s) => { if (s) symSet.add(String(s)); });
    openPos.forEach((p) => { if (p && p.symbol) symSet.add(String(p.symbol)); });
    pendOrd.forEach((o) => { if (o && o.symbol) symSet.add(String(o.symbol)); });
    trades.forEach((t) => { if (t && t.symbol) symSet.add(String(t.symbol)); });
    const syms = ['ALL', ...Array.from(symSet)];
    if (!syms.includes(ui.analyticsAssetFilter)) ui.analyticsAssetFilter = 'ALL';

    pillsEl.innerHTML = syms.map((s) => {
      const isAct = s === ui.analyticsAssetFilter;
      const lbl = s === 'ALL' ? 'All Assets' : s;
      return `<button type="button" data-ma-desk-asset="${esc(s)}" class="px-2.5 py-1 rounded-md text-[11px] font-mono font-bold transition ${isAct ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">${esc(lbl)}</button>`;
    }).join('');

    pillsEl.querySelectorAll('[data-ma-desk-asset]').forEach((btn) => {
      btn.addEventListener('click', () => {
        ui.analyticsAssetFilter = btn.getAttribute('data-ma-desk-asset') || 'ALL';
        renderBlotter();
        renderEquityAndStats();
      });
    });
  }

  function renderBlotter() {
    const esc = S().esc || ((x) => String(x ?? ''));
    const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
    const allOpenPos = Array.isArray(sum.open_positions) ? sum.open_positions : [];
    const allPendOrd = Array.isArray(sum.pending_orders) ? sum.pending_orders : [];
    const allTrades = Array.isArray(sum.recent_trades) ? sum.recent_trades : [];
    const events = Array.isArray(sum.events) ? sum.events : [];

    renderAnalyticsAssetFilter(allOpenPos, allPendOrd, allTrades);
    const fSym = String(ui.analyticsAssetFilter || 'ALL').toUpperCase();
    const matchSym = (row) => fSym === 'ALL' || String((row && row.symbol) || '').toUpperCase() === fSym;
    const openPos = allOpenPos.filter(matchSym);
    const pendOrd = allPendOrd.filter(matchSym);
    const trades = allTrades.filter(matchSym);

    const cOpen = document.getElementById('mt-cnt-open');
    const cPend = document.getElementById('mt-cnt-pending');
    const cHist = document.getElementById('mt-cnt-history');
    const cLogs = document.getElementById('mt-cnt-logs');
    if (cOpen) cOpen.textContent = String(openPos.length);
    if (cPend) cPend.textContent = String(pendOrd.length);
    if (cHist) cHist.textContent = String(trades.length);
    if (cLogs) cLogs.textContent = String(events.length);
    renderDailyProfile();

    const openEl = document.getElementById('mt-open-pos-list');
    if (openEl) {
      if (!openPos.length) {
        openEl.innerHTML = `<div class="text-[11px] text-slate-400 text-center py-3">No open Manual Trade Desk positions (Magic #820001).</div>`;
      } else {
        openEl.innerHTML = `
          <div class="overflow-x-auto rounded border border-slate-200">
            <table class="mt-table font-mono">
              <thead>
                <tr>
                  <th>Ticket</th>
                  <th>Symbol</th>
                  <th>Side</th>
                  <th>Lot</th>
                  <th>Entry</th>
                  <th>Live</th>
                  <th>SL</th>
                  <th>TP</th>
                  <th>Risk</th>
                  <th>Float PnL</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                ${openPos.map((p, idx) => {
                  const isBuy = String(p.direction).toUpperCase() === 'BUY';
                  const pnl = Number(p.floating_pnl || 0);
                  const rowCls = pnl > 0 ? 'mt-row-profit' : (pnl < 0 ? 'mt-row-loss' : '');
                  const pillCls = pnl > 0 ? 'mt-pnl-pill-win' : (pnl < 0 ? 'mt-pnl-pill-loss' : 'mt-pnl-pill-flat');
                  const canBe = (p.can_breakeven !== undefined ? Boolean(p.can_breakeven) : pnl > 0) && pnl > 0;
                  const beTip = canBe ? 'Move SL to Breakeven' : (p.be_block_reason || 'Requires positive floating profit');
                  return `
                    <tr class="${rowCls}">
                      <td class="text-slate-500">#${esc(p.ticket)}</td>
                      <td class="font-bold text-slate-900">${esc(p.symbol)}</td>
                      <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isBuy ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(p.direction)}</span></td>
                      <td>${esc(p.lot)}</td>
                      <td>${esc(fmtPxClean(p.entry_price))}</td>
                      <td>${esc(fmtPxClean(p.current_price))}</td>
                      <td class="text-rose-600 font-semibold">${esc(fmtPxClean(p.sl))}</td>
                      <td class="text-emerald-600 font-semibold">${esc(fmtPxClean(p.tp))}</td>
                      <td class="text-slate-600">${p.open_risk_usd !== undefined ? fmtUsd(p.open_risk_usd) : '—'}</td>
                      <td><span class="mt-pnl-pill ${pillCls}">${fmtSignedUsd(pnl)}</span></td>
                      <td class="text-right">
                        <div class="inline-flex items-center gap-1">
                          <button type="button" data-mt-view-sym="${esc(p.symbol)}" data-mt-view-ticket="${esc(p.ticket)}" title="Open ${esc(p.symbol)} chart &amp; focus #${esc(p.ticket)}" class="mt-touch-btn h-6 px-1.5 rounded border border-sky-200 bg-sky-50 hover:bg-sky-100 text-[10px] font-bold text-sky-700">View</button>
                          <button type="button" data-mt-snap-open="${idx}" title="Open interactive chart snapshot #${esc(p.ticket)}" class="mt-touch-btn h-6 px-1.5 rounded border border-violet-200 bg-violet-50 hover:bg-violet-100 text-[10px] font-bold text-violet-700">Snap</button>
                          <button type="button" data-mt-be="${esc(p.ticket)}" ${canBe ? '' : 'disabled'} title="${esc(beTip)}" class="mt-touch-btn h-6 px-1.5 rounded border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 disabled:bg-slate-100 disabled:text-slate-400 disabled:border-slate-200 disabled:cursor-not-allowed text-[10px] font-bold text-indigo-700">BE</button>
                          <button type="button" data-mt-edit-pos="${esc(p.ticket)}" data-sl="${esc(p.sl || '')}" data-tp="${esc(p.tp || '')}" data-sym="${esc(p.symbol)}" class="mt-touch-btn h-6 px-1.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[10px] font-bold text-slate-700">Edit</button>
                          <button type="button" data-mt-close-pos="${esc(p.ticket)}" class="mt-touch-btn h-6 px-1.5 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[10px] font-bold text-rose-700">Close</button>
                        </div>
                      </td>
                    </tr>`;
                }).join('')}
              </tbody>
            </table>
          </div>`;
      }
    }

    const pendWrap = document.getElementById('mt-pend-ord-wrap');
    const pendEl = document.getElementById('mt-pend-ord-list');
    if (pendWrap && pendEl) {
      pendWrap.classList.toggle('hidden', !pendOrd.length);
      if (pendOrd.length) {
        pendEl.innerHTML = `
          <div class="overflow-x-auto rounded border border-slate-200">
            <table class="mt-table font-mono">
              <thead>
                <tr>
                  <th>Ticket</th>
                  <th>Symbol</th>
                  <th>Type</th>
                  <th>Lot</th>
                  <th>Entry</th>
                  <th>SL</th>
                  <th>TP</th>
                  <th>Est. Risk</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                ${pendOrd.map((o) => {
                  const isBuy = String(o.direction).toUpperCase() === 'BUY';
                  return `
                    <tr>
                      <td class="text-slate-500">#${esc(o.ticket)}</td>
                      <td class="font-bold text-slate-900">${esc(o.symbol)}</td>
                      <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isBuy ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(o.order_type)}</span></td>
                      <td>${esc(o.lot)}</td>
                      <td class="text-indigo-700 font-semibold">${esc(fmtPxClean(o.entry_price))}</td>
                      <td class="text-rose-600">${esc(fmtPxClean(o.sl))}</td>
                      <td class="text-emerald-600">${esc(fmtPxClean(o.tp))}</td>
                      <td class="text-slate-600">${fmtUsd(o.estimated_risk_usd)}</td>
                      <td class="text-right">
                        <div class="inline-flex items-center gap-1">
                          <button type="button" data-mt-view-sym="${esc(o.symbol)}" data-mt-view-ticket="${esc(o.ticket)}" title="Open ${esc(o.symbol)} chart &amp; focus #${esc(o.ticket)}" class="mt-touch-btn h-6 px-1.5 rounded border border-sky-200 bg-sky-50 hover:bg-sky-100 text-[10px] font-bold text-sky-700">View</button>
                          <button type="button" data-mt-edit-pend="${esc(o.ticket)}" data-entry="${esc(o.entry_price)}" data-sl="${esc(o.sl || '')}" data-tp="${esc(o.tp || '')}" data-sym="${esc(o.symbol)}" class="mt-touch-btn h-6 px-1.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[10px] font-bold text-slate-700">Edit</button>
                          <button type="button" data-mt-cancel-ord="${esc(o.ticket)}" class="mt-touch-btn h-6 px-1.5 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[10px] font-bold text-rose-700">Cancel</button>
                        </div>
                      </td>
                    </tr>`;
                }).join('')}
              </tbody>
            </table>
          </div>`;
      }
    }

    const allPoiTriggers = Array.isArray(sum.active_mss_triggers) ? sum.active_mss_triggers : [];
    const actSymUpper = String((ui.snapshot && ui.snapshot.active_symbol) || '').toUpperCase();
    const poiTriggers = actSymUpper
      ? allPoiTriggers.filter((tr) => String(tr.symbol || '').toUpperCase() === actSymUpper)
      : allPoiTriggers;
    const poiWrap = document.getElementById('mt-poi-triggers-wrap');
    const poiTitle = document.getElementById('mt-poi-triggers-title');
    const poiEl = document.getElementById('mt-poi-triggers-list');
    if (poiTitle) {
      poiTitle.textContent = actSymUpper
        ? `⚡ Armed Auto-MSS POI Triggers · ${actSymUpper} (${poiTriggers.length})`
        : `⚡ Armed Auto-MSS POI Triggers (${poiTriggers.length})`;
    }
    if (poiWrap && poiEl) {
      poiWrap.classList.toggle('hidden', !poiTriggers.length);
      if (poiTriggers.length) {
        const mobCards = poiTriggers.map((tr) => {
          const isBuy = String(tr.direction).toUpperCase() === 'BUY';
          const isDirect = String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
          const st = String(tr.status).toUpperCase();
          const isWaitFibo = st === 'WAIT_FIBO';
          const stMeta = formatTriggerStatus(tr);
          const lvlPx = (isWaitFibo && tr.fibo_50) ? tr.fibo_50 : tr.poi_price;
          const slTxt = (isWaitFibo && tr.sl_price) ? `${fmtPxClean(tr.sl_price)} (${tr.sl_source || 'FVG'})` : '';
          const hasDz = Number(tr.dead_zone_price) > 0;
          return `
            <div class="rounded-lg border ${isDirect || isWaitFibo ? 'border-violet-200 bg-violet-50/40' : 'border-amber-200 bg-amber-50/40'} p-2 space-y-1.5 font-mono text-[11px]">
              <div class="flex items-center justify-between gap-1.5">
                <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                  <span class="text-[10px] text-slate-400">#${esc(tr.id)}</span>
                  <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isBuy ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(tr.direction)}</span>
                  <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${stMeta.solidCls}">${esc(stMeta.label)}</span>
                </div>
                <div class="flex items-center gap-1 flex-wrap shrink-0">
                  <button type="button" data-mt-poi-lock-toggle class="mt-touch-btn h-7 px-2 rounded border ${ui.poiLocked ? 'border-slate-300 bg-white text-slate-700' : 'border-amber-500 bg-amber-500 text-white'} text-[10px] font-extrabold">${ui.poiLocked ? '🔒 Lock' : '🔓 Drag'}</button>
                  <button type="button" data-mt-poi-vis-toggle class="mt-touch-btn h-7 px-2 rounded border ${ui.poiVisible ? 'border-indigo-200 bg-indigo-50 text-indigo-700' : 'border-slate-300 bg-slate-200 text-slate-700'} text-[10px] font-extrabold">${ui.poiVisible ? '👁️ Hide' : '👁️ Show'}</button>
                  ${(String(tr.trigger_mode || 'POI_MSS').toUpperCase() !== 'DIRECT_MSS' && (String(tr.status || '').toUpperCase() === 'ARMED' || String(tr.status || '').toUpperCase() === 'TOUCHED')) ? `<button type="button" data-mt-manual-mss="${esc(tr.id)}" class="mt-touch-btn h-7 px-2 rounded border ${Number(tr.manual_mss_price) > 0 ? 'border-violet-600 bg-violet-600 text-white' : 'border-violet-300 bg-violet-50 active:bg-violet-100 text-violet-800'} text-[10px] font-extrabold">${Number(tr.manual_mss_price) > 0 ? '✕ MSS' : 'MSS'}</button>` : ''}
                  <button type="button" data-mt-dead-zone="${esc(tr.id)}" class="mt-touch-btn h-7 px-2 rounded border ${hasDz ? 'border-orange-500 bg-orange-500 text-white' : 'border-orange-300 bg-orange-50 active:bg-orange-100 text-orange-800'} text-[10px] font-extrabold">${hasDz ? '✕ DZ' : 'Dead Zone'}</button>
                  <button type="button" data-mt-cancel-poi="${esc(tr.id)}" class="mt-touch-btn h-7 px-2.5 rounded border border-rose-300 bg-rose-50 active:bg-rose-100 text-[10px] font-extrabold text-rose-700">✕ Disarm</button>
                </div>
              </div>
              <div class="grid grid-cols-2 gap-1.5 bg-white rounded border border-slate-200/80 px-2 py-1.5 text-[10px]">
                <div><span class="text-slate-400 block text-[9px]">${isWaitFibo ? '50% FIBO' : (isDirect ? 'MSS LEVEL' : 'POI LEVEL')}</span><strong class="text-slate-900 text-[11px]">${esc(fmtPxClean(lvlPx))}</strong></div>
                <div><span class="text-slate-400 block text-[9px]">${slTxt ? 'EST SL' : (hasDz ? 'DEAD ZONE' : 'TF / R:R')}</span><strong class="${slTxt ? 'text-rose-600' : (hasDz ? 'text-orange-700' : 'text-indigo-700')} text-[11px]">${slTxt ? esc(slTxt) : (hasDz ? esc(fmtPxClean(tr.dead_zone_price)) : `${esc(tr.mss_timeframe)} · 1:${esc(tr.rr_ratio)}`)}</strong></div>
              </div>
              ${(slTxt || hasDz) ? `<div class="text-[10px] text-slate-500 flex items-center justify-between gap-2"><span>${esc(tr.mss_timeframe)} · 1:${esc(tr.rr_ratio)}${hasDz && slTxt ? ` · <strong class="text-orange-700">DZ ${esc(fmtPxClean(tr.dead_zone_price))}</strong>` : ''}</span><span class="truncate">${esc(tr.note || '')}</span></div>` : ''}
            </div>`;
        }).join('');
        poiEl.innerHTML = `
          <div class="mt-mobile-cards-only space-y-2">${mobCards}</div>
          <div class="mt-desktop-table-only overflow-x-auto rounded border border-amber-200">
            <table class="mt-table font-mono">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Symbol</th>
                  <th>Side</th>
                  <th>Level / 50% Fibo</th>
                  <th>Dead Zone</th>
                  <th>MSS TF</th>
                  <th>R:R</th>
                  <th>Status</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                ${poiTriggers.map((tr) => {
                  const isBuy = String(tr.direction).toUpperCase() === 'BUY';
                  const isDirect = String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
                  const st = String(tr.status).toUpperCase();
                  const isWaitFibo = st === 'WAIT_FIBO';
                  const stMeta = formatTriggerStatus(tr);
                  const hasDz = Number(tr.dead_zone_price) > 0;
                  return `
                    <tr>
                      <td class="text-slate-500">#${esc(tr.id)}</td>
                      <td class="font-bold text-slate-900">${esc(tr.symbol)}</td>
                      <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isBuy ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(tr.direction)}</span></td>
                      <td class="font-bold ${isDirect || isWaitFibo ? 'text-violet-800' : 'text-amber-800'}">${esc(fmtPxClean(isWaitFibo && tr.fibo_50 ? tr.fibo_50 : tr.poi_price))}</td>
                      <td class="font-bold ${hasDz ? 'text-orange-700' : 'text-slate-400'}">${hasDz ? esc(fmtPxClean(tr.dead_zone_price)) : '—'}</td>
                      <td class="font-bold text-indigo-700">${esc(tr.mss_timeframe)} ${isDirect ? 'Break' : 'MSS'} → 50% Fibo</td>
                      <td>1:${esc(tr.rr_ratio)}</td>
                      <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${stMeta.softCls}" title="${esc(tr.note || '')}">${esc(stMeta.label)}</span></td>
                      <td class="text-right">
                        <div class="inline-flex items-center gap-1">
                          <button type="button" data-mt-poi-lock-toggle class="mt-touch-btn h-6 px-1.5 rounded border ${ui.poiLocked ? 'border-slate-300 bg-white hover:bg-slate-100 text-slate-700' : 'border-amber-500 bg-amber-500 text-white hover:bg-amber-600'} text-[10px] font-bold" title="Lock/Unlock Drag">${ui.poiLocked ? '🔒 Lock' : '🔓 Drag'}</button>
                          <button type="button" data-mt-poi-vis-toggle class="mt-touch-btn h-6 px-1.5 rounded border ${ui.poiVisible ? 'border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700' : 'border-slate-300 bg-slate-200 text-slate-700'} text-[10px] font-bold" title="Hide/Show on Chart">${ui.poiVisible ? '👁️ Hide' : '👁️ Show'}</button>
                          <button type="button" data-mt-view-sym="${esc(tr.symbol)}" class="mt-touch-btn h-6 px-1.5 rounded border border-sky-200 bg-sky-50 hover:bg-sky-100 text-[10px] font-bold text-sky-700">View</button>
                          ${(String(tr.trigger_mode || 'POI_MSS').toUpperCase() !== 'DIRECT_MSS' && (String(tr.status || '').toUpperCase() === 'ARMED' || String(tr.status || '').toUpperCase() === 'TOUCHED')) ? `<button type="button" data-mt-manual-mss="${esc(tr.id)}" class="mt-touch-btn h-6 px-1.5 rounded border ${Number(tr.manual_mss_price) > 0 ? 'border-violet-600 bg-violet-600 text-white hover:bg-violet-700' : 'border-violet-300 bg-violet-50 hover:bg-violet-100 text-violet-800'} text-[10px] font-bold" title="Manual MSS override (empty = Auto MSS)">${Number(tr.manual_mss_price) > 0 ? '✕ MSS' : 'MSS'}</button>` : ''}
                          ${(String(tr.sl_source || '').toUpperCase() === 'MANUAL' && (String(tr.status || '').toUpperCase() === 'ARMED' || String(tr.status || '').toUpperCase() === 'TOUCHED')) ? `<button type="button" data-mt-reset-auto-sl="${esc(tr.id)}" class="mt-touch-btn h-6 px-1.5 rounded border border-rose-400 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-bold" title="Reset Manual PREVIEW EST SL to Auto Main-TF Swing">↺ Auto SL</button>` : ''}
                          <button type="button" data-mt-dead-zone="${esc(tr.id)}" class="mt-touch-btn h-6 px-1.5 rounded border ${hasDz ? 'border-orange-500 bg-orange-500 text-white hover:bg-orange-600' : 'border-orange-300 bg-orange-50 hover:bg-orange-100 text-orange-800'} text-[10px] font-bold">${hasDz ? '✕ DZ' : 'Dead Zone'}</button>
                          <button type="button" data-mt-cancel-poi="${esc(tr.id)}" class="mt-touch-btn h-6 px-1.5 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[10px] font-bold text-rose-700">Disarm</button>
                        </div>
                      </td>
                    </tr>`;
                }).join('')}
              </tbody>
            </table>
          </div>`;
      }
    }

    const histEl = document.getElementById('mt-blotter-history');
    if (histEl) {
      if (!trades.length) {
        histEl.innerHTML = `<div class="text-[11px] text-slate-400 text-center py-4">No closed Manual Desk trades recorded yet.</div>`;
      } else {
        histEl.innerHTML = `
          <div class="overflow-x-auto rounded border border-slate-200 max-h-[380px] overflow-y-auto">
            <table class="mt-table font-mono">
              <thead>
                <tr>
                  <th>Deal</th>
                  <th>Closed (BDT)</th>
                  <th>Symbol</th>
                  <th>Side</th>
                  <th>Lot</th>
                  <th>Entry &rarr; Exit</th>
                  <th>Stage</th>
                  <th>Risk</th>
                  <th>PnL</th>
                  <th>Bal After</th>
                  <th class="text-right">Snap</th>
                </tr>
              </thead>
              <tbody>
                ${trades.map((t, idx) => {
                  const pnl = Number(t.pnl || 0);
                  const rowCls = pnl > 0 ? 'mt-row-profit' : (pnl < 0 ? 'mt-row-loss' : '');
                  const pillCls = pnl > 0 ? 'mt-pnl-pill-win' : (pnl < 0 ? 'mt-pnl-pill-loss' : 'mt-pnl-pill-flat');
                  return `
                    <tr class="${rowCls}">
                      <td class="text-slate-500">#${esc(t.deal_ticket)}</td>
                      <td>${esc(fmtBdtShort(t.closed_at))}</td>
                      <td class="font-bold text-slate-900">${esc(t.symbol)}</td>
                      <td><span class="px-1.5 py-0.5 rounded text-[9px] font-bold ${t.direction === 'BUY' ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(t.direction)}</span></td>
                      <td>${esc(t.lot)}</td>
                      <td>${esc(t.entry_price)} &rarr; ${esc(t.exit_price)}</td>
                      <td class="text-slate-600">${esc(t.risk_tier || '—')}</td>
                      <td class="text-slate-500">${t.risk_amount !== null && t.risk_amount !== undefined ? fmtUsd(t.risk_amount) : '—'}</td>
                      <td><span class="mt-pnl-pill ${pillCls}">${fmtSignedUsd(pnl)}</span></td>
                      <td class="font-semibold">${fmtUsd(t.balance_after)}</td>
                      <td class="text-right"><button type="button" data-mt-snap-hist="${idx}" title="View trade snapshot #${esc(t.deal_ticket)}" class="mt-touch-btn h-6 px-1.5 rounded border border-violet-200 bg-violet-50 hover:bg-violet-100 text-[10px] font-bold text-violet-700">Snap</button></td>
                    </tr>`;
                }).join('')}
              </tbody>
            </table>
          </div>`;
      }
    }

    const logsEl = document.getElementById('mt-blotter-logs');
    if (logsEl) {
      if (!events.length) {
        logsEl.innerHTML = `<div class="text-[11px] text-slate-400 text-center py-4">No desk events recorded yet.</div>`;
      } else {
        logsEl.innerHTML = `
          <div class="overflow-x-auto rounded border border-slate-200 max-h-[340px] overflow-y-auto">
            <table class="mt-table font-mono">
              <thead><tr><th>Time (BDT)</th><th>Level</th><th>Type</th><th>Message</th></tr></thead>
              <tbody>${events.slice(0, 50).map((ev) => {
                const sev = String(ev.severity || 'info').toLowerCase();
                const badge = sev === 'error'
                  ? 'bg-rose-100 text-rose-800'
                  : sev === 'warn' || sev === 'warning'
                    ? 'bg-amber-100 text-amber-800'
                    : sev === 'success'
                      ? 'bg-emerald-100 text-emerald-800'
                      : 'bg-slate-100 text-slate-700';
                return `<tr>
                  <td class="text-slate-500">${esc(fmtBdtShort(ev.created_at))}</td>
                  <td><span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase ${badge}">${esc(sev)}</span></td>
                  <td class="font-bold text-slate-700">${esc(ev.event_type)}</td>
                  <td class="whitespace-normal text-slate-800">${esc(ev.message)}</td>
                </tr>`;
              }).join('')}</tbody>
            </table>
          </div>`;
      }
    }

    renderEquityAndStats();
    renderRiskStagePanel();
    renderDailyDrawdownPanel();
  }

  function getTriggerProximity(tr, snap) {
    const isBuy = String(tr.direction || '').toUpperCase() === 'BUY';
    const st = String(tr.status || '').toUpperCase();
    const isWaitFibo = st === 'WAIT_FIBO';
    const targetPx = Number((isWaitFibo && tr.fibo_50) ? tr.fibo_50 : (tr.poi_price || 0));
    const actSym = String((snap && snap.active_symbol) || '').toUpperCase();
    const sameSym = String(tr.symbol || '').toUpperCase() === actSym;
    const spec = sameSym ? ((snap && snap.symbol_spec) || {}) : {};
    const liveBid = Number(tr.live_bid || spec.bid || 0);
    const liveAsk = Number(tr.live_ask || spec.ask || 0);
    const curPx = (isBuy && liveAsk > 0) ? liveAsk : (liveBid > 0 ? liveBid : liveAsk);
    const d = Number.isFinite(Number(tr.digits)) ? Number(tr.digits) : (sameSym ? getDigits() : 2);
    if (!(curPx > 0) || !(targetPx > 0)) return null;
    const diff = Math.abs(curPx - targetPx);
    const pct = (diff / curPx) * 100;
    let badge = 'FAR';
    let badgeCls = 'bg-slate-100 border-slate-200 text-slate-600';
    if (pct <= 0.15) {
      badge = '🔥 VERY NEAR';
      badgeCls = 'bg-emerald-50 border-emerald-300 text-emerald-700';
    } else if (pct <= 0.40) {
      badge = '⚡ NEAR';
      badgeCls = 'bg-amber-50 border-amber-300 text-amber-800';
    }
    return {
      curPx,
      diff,
      pct,
      digits: d,
      badge,
      badgeCls,
      distTxt: `${diff.toFixed(Math.min(5, Math.max(2, d)))} (${pct.toFixed(2)}%)`,
      liveTxt: fmtNum(curPx, d),
    };
  }

  function renderTriggerRadar() {
    const esc = S().esc || ((x) => String(x ?? ''));
    const snap = ui.snapshot || {};
    const sum = snap.desk_summary || {};
    const allTriggers = Array.isArray(sum.active_mss_triggers) ? sum.active_mss_triggers : [];
    const openPos = Array.isArray(sum.open_positions) ? sum.open_positions : [];

    // Update sidebar + mobile sheet live badge count
    ['nav-trigger-radar-cnt', 'sheet-trigger-radar-cnt'].forEach((id) => {
      const el = document.getElementById(id);
      if (!el) return;
      el.textContent = String(allTriggers.length);
      el.classList.toggle('hidden', allTriggers.length === 0);
    });

    const grid = document.getElementById('tr-radar-grid');
    if (!grid) return;

    const bySym = new Map();
    const ensureSym = (sym) => {
      const k = String(sym || '').toUpperCase();
      if (!k) return null;
      if (!bySym.has(k)) bySym.set(k, { symbol: sym, triggers: [], positions: [] });
      return bySym.get(k);
    };
    allTriggers.forEach((tr) => {
      const g = ensureSym(tr.symbol);
      if (g) g.triggers.push(tr);
    });
    openPos.forEach((p) => {
      const g = ensureSym(p.symbol);
      if (g) g.positions.push(p);
    });

    const armedCnt = allTriggers.filter((t) => String(t.status || '').toUpperCase() === 'ARMED').length;
    const touchedCnt = allTriggers.filter((t) => String(t.status || '').toUpperCase() === 'TOUCHED').length;
    const fiboCnt = allTriggers.filter((t) => String(t.status || '').toUpperCase() === 'WAIT_FIBO').length;

    const setT = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = String(v); };
    setT('tr-kpi-assets', bySym.size);
    setT('tr-kpi-armed', armedCnt);
    setT('tr-kpi-touched', touchedCnt);
    setT('tr-kpi-fibo', fiboCnt);
    setT('tr-kpi-open', openPos.length);
    const updEl = document.getElementById('tr-radar-updated');
    if (updEl) updEl.textContent = `Updated ${new Date().toLocaleTimeString()}`;

    const groups = Array.from(bySym.values()).sort((a, b) => a.symbol.localeCompare(b.symbol));
    if (!groups.length) {
      grid.innerHTML = `
        <div class="bg-white rounded-lg border border-slate-200 p-8 text-center space-y-2">
          <div class="text-sm font-extrabold text-slate-700">No Active POI / MSS Triggers or Open Positions</div>
          <div class="text-xs text-slate-400 font-mono">Arm a POI or MSS Trigger on any asset in Manual Trade to observe it here live.</div>
        </div>`;
    } else {
      grid.innerHTML = groups.map((g) => {
        const posBadges = g.positions.map((p) => {
          const pnl = Number(p.floating_pnl || 0);
          const cls = pnl >= 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700';
          return `<span class="px-1.5 py-0.5 rounded border ${cls} font-mono text-[10px] font-extrabold">${esc(p.direction)} ${esc(p.lot)}L · ${fmtSignedUsd(pnl)}</span>`;
        }).join('');

        const mobileCardsHtml = g.triggers.length
          ? `<div class="mt-mobile-cards-only p-2 space-y-2">${g.triggers.map((tr) => {
              const isBuy = String(tr.direction || '').toUpperCase() === 'BUY';
              const isDirect = String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
              const st = String(tr.status || '').toUpperCase();
              const isWaitFibo = st === 'WAIT_FIBO';
              const stMeta = formatTriggerStatus(tr);
              const lvlPx = (isWaitFibo && tr.fibo_50) ? tr.fibo_50 : tr.poi_price;
              const slTxt = (isWaitFibo && tr.sl_price) ? `${fmtPxClean(tr.sl_price)} (${tr.sl_source || 'FVG'})` : '—';
              const hasDz = Number(tr.dead_zone_price) > 0;
              const prox = getTriggerProximity(tr, snap);
              return `
                <div class="rounded-lg border ${isDirect || isWaitFibo ? 'border-violet-200 bg-violet-50/35' : 'border-amber-200 bg-amber-50/35'} p-2.5 space-y-2 font-mono text-[11px]">
                  <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                      <span class="text-[10px] text-slate-400">#${esc(tr.id)}</span>
                      <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isDirect ? 'bg-violet-50 border border-violet-200 text-violet-800' : 'bg-amber-50 border border-amber-200 text-amber-800'}">${isDirect ? 'MSS TRIG' : 'POI'}</span>
                      <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isBuy ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(tr.direction)}</span>
                      <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${stMeta.solidCls}">${esc(stMeta.label)}</span>
                      ${prox ? `<span class="px-1.5 py-0.5 rounded border text-[9px] font-extrabold ${prox.badgeCls}">${prox.badge}</span>` : ''}
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                      <button type="button" data-tr-dead-zone="${Number(tr.id)}" class="mt-touch-btn h-7 px-2 rounded border ${hasDz ? 'border-orange-500 bg-orange-500 text-white' : 'border-orange-300 bg-orange-50 active:bg-orange-100 text-orange-800'} font-extrabold text-[10px]">${hasDz ? '✕ DZ' : 'Dead Zone'}</button>
                      <button type="button" data-tr-disarm="${Number(tr.id)}" class="mt-touch-btn h-7 px-2.5 rounded border border-rose-300 bg-rose-50 active:bg-rose-100 text-rose-700 font-extrabold text-[10px]">Disarm</button>
                    </div>
                  </div>
                  <div class="grid grid-cols-3 gap-1.5 bg-white rounded border border-slate-200/80 px-2 py-1.5 text-[10px]">
                    <div><span class="text-slate-400 block text-[9px]">${isWaitFibo ? '50% FIBO' : 'LEVEL'}</span><strong class="text-slate-900">${esc(fmtPxClean(lvlPx))}</strong></div>
                    <div><span class="text-slate-400 block text-[9px]">DISTANCE</span><strong class="${prox && prox.pct <= 0.15 ? 'text-emerald-700' : (prox && prox.pct <= 0.40 ? 'text-amber-700' : 'text-slate-700')}">${prox ? esc(prox.distTxt) : '—'}</strong></div>
                    <div><span class="text-slate-400 block text-[9px]">${hasDz ? 'DEAD ZONE' : 'TF / R:R'}</span><strong class="${hasDz ? 'text-orange-700' : 'text-indigo-700'}">${hasDz ? esc(fmtPxClean(tr.dead_zone_price)) : `${esc(tr.mss_timeframe)} · 1:${esc(tr.rr_ratio)}`}</strong></div>
                  </div>
                  ${prox ? `<div class="text-[10px] text-slate-500 flex items-center justify-between gap-2"><span>Live: <strong class="text-slate-800">${esc(prox.liveTxt)}</strong> · ${esc(tr.mss_timeframe)} · 1:${esc(tr.rr_ratio)}</span>${slTxt !== '—' ? `<span class="text-rose-600 font-bold">SL ${esc(slTxt)}</span>` : ''}</div>` : ''}
                  ${tr.note ? `<div class="text-[10px] text-slate-500 leading-snug">${esc(tr.note)}</div>` : ''}
                </div>`;
            }).join('')}</div>`
          : '';

        const rowsHtml = g.triggers.length
          ? `
            ${mobileCardsHtml}
            <div class="mt-desktop-table-only overflow-x-auto">
              <table class="mt-table font-mono">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Type</th>
                    <th>Side</th>
                    <th>Level / 50% Fibo</th>
                    <th>Distance (Live)</th>
                    <th>EST SL</th>
                    <th>Dead Zone</th>
                    <th>TF</th>
                    <th>R:R</th>
                    <th>Status</th>
                    <th>Note</th>
                    <th class="text-right">Action</th>
                  </tr>
                </thead>
                <tbody>
                  ${g.triggers.map((tr) => {
                    const isBuy = String(tr.direction || '').toUpperCase() === 'BUY';
                    const isDirect = String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
                    const st = String(tr.status || '').toUpperCase();
                    const isWaitFibo = st === 'WAIT_FIBO';
                    const stMeta = formatTriggerStatus(tr);
                    const lvlPx = (isWaitFibo && tr.fibo_50) ? tr.fibo_50 : tr.poi_price;
                    const slTxt = (isWaitFibo && tr.sl_price) ? `${fmtPxClean(tr.sl_price)} (${tr.sl_source || 'FVG'})` : '—';
                    const hasDz = Number(tr.dead_zone_price) > 0;
                    const prox = getTriggerProximity(tr, snap);
                    return `
                      <tr>
                        <td class="text-slate-500">#${esc(tr.id)}</td>
                        <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isDirect ? 'bg-violet-50 border border-violet-200 text-violet-800' : 'bg-amber-50 border border-amber-200 text-amber-800'}">${isDirect ? 'MSS TRIG' : 'POI'}</span></td>
                        <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isBuy ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(tr.direction)}</span></td>
                        <td class="font-bold text-slate-900">${esc(fmtPxClean(lvlPx))}</td>
                        <td>${prox ? `<div class="inline-flex items-center gap-1.5"><span class="px-1.5 py-0.5 rounded border text-[9px] font-extrabold ${prox.badgeCls}">${prox.badge}</span><span class="text-[10px] font-bold text-slate-700" title="Live ${esc(prox.liveTxt)}">${esc(prox.distTxt)}</span></div>` : '<span class="text-slate-400">—</span>'}</td>
                        <td class="font-bold text-rose-600">${esc(slTxt)}</td>
                        <td class="font-bold ${hasDz ? 'text-orange-700' : 'text-slate-400'}">${hasDz ? esc(fmtPxClean(tr.dead_zone_price)) : '—'}</td>
                        <td class="font-bold text-indigo-700">${esc(tr.mss_timeframe)}</td>
                        <td>1:${esc(tr.rr_ratio)}</td>
                        <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${stMeta.softCls}">${esc(stMeta.label)}</span></td>
                        <td class="text-[10px] text-slate-500 max-w-[240px] truncate" title="${esc(tr.note || '')}">${esc(tr.note || '—')}</td>
                        <td class="text-right">
                          <div class="inline-flex items-center gap-1">
                            <button type="button" data-tr-dead-zone="${Number(tr.id)}" class="mt-touch-btn px-2 py-0.5 rounded border ${hasDz ? 'border-orange-500 bg-orange-500 text-white hover:bg-orange-600' : 'border-orange-300 bg-orange-50 hover:bg-orange-100 text-orange-800'} font-bold text-[10px]">${hasDz ? '✕ DZ' : 'Dead Zone'}</button>
                            <button type="button" data-tr-disarm="${Number(tr.id)}" class="mt-touch-btn px-2 py-0.5 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[10px]">Disarm</button>
                          </div>
                        </td>
                      </tr>`;
                  }).join('')}
                </tbody>
              </table>
            </div>`
          : `<div class="px-3 py-2 text-[11px] text-slate-400 font-mono">No pending POI / MSS triggers (active position running).</div>`;

        return `
          <section class="bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-slate-50/90 border-b border-slate-200">
              <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="font-mono text-xs sm:text-sm font-extrabold text-slate-900">${esc(g.symbol)}</span>
                <span class="px-1.5 py-0.5 rounded bg-slate-200/80 font-mono text-[10px] font-bold text-slate-700">${g.triggers.length} trigger${g.triggers.length === 1 ? '' : 's'}</span>
                ${posBadges}
              </div>
              <button type="button" data-tr-open-sym="${esc(g.symbol)}" class="mt-touch-btn px-2.5 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[10px] shrink-0">Open Chart →</button>
            </div>
            ${rowsHtml}
          </section>`;
      }).join('');
    }

    // 24-Hour Trigger History Memory (Hidden by default; lazy-rendered only when expanded!)
    const histWrap = document.getElementById('tr-radar-history');
    const histCntEl = document.getElementById('tr-history-count');
    const histToggleBtn = document.getElementById('btn-tr-toggle-history');
    const recentHist = Array.isArray(sum.recent_mss_triggers) ? sum.recent_mss_triggers : [];
    if (histCntEl) histCntEl.textContent = String(recentHist.length);
    if (histToggleBtn) {
      histToggleBtn.textContent = ui.radarHistoryOpen ? 'Hide History ▴' : `Show History (${recentHist.length}) ▾`;
    }
    if (histWrap) {
      histWrap.classList.toggle('hidden', !ui.radarHistoryOpen);
      if (!ui.radarHistoryOpen) {
        return;
      }
      if (!recentHist.length) {
        histWrap.innerHTML = `<div class="p-4 text-center text-xs text-slate-400 font-mono">No trigger history in the last 24 hours.</div>`;
      } else {
        const histCards = recentHist.map((tr) => {
          const isBuy = String(tr.direction || '').toUpperCase() === 'BUY';
          const isDirect = String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
          const stMeta = formatTriggerStatus(tr);
          const lvlPx = tr.entry_price || tr.fibo_50 || tr.poi_price;
          const dzTxt = Number(tr.dead_zone_price) > 0 ? fmtPxClean(tr.dead_zone_price) : '—';
          return `
            <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-2.5 space-y-1.5 font-mono text-[11px] text-left">
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                  <span class="text-[10px] text-slate-400">#${esc(tr.id)}</span>
                  <span class="font-extrabold text-slate-900">${esc(tr.symbol)}</span>
                  <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isDirect ? 'bg-violet-50 border border-violet-200 text-violet-800' : 'bg-amber-50 border border-amber-200 text-amber-800'}">${isDirect ? 'MSS' : 'POI'}</span>
                  <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isBuy ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(tr.direction)}</span>
                </div>
                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold shrink-0 ${stMeta.softCls}">${esc(stMeta.label)}</span>
              </div>
              <div class="grid grid-cols-3 gap-1.5 bg-white rounded border border-slate-200/80 px-2 py-1 text-[10px]">
                <div><span class="text-slate-400 block text-[9px]">LEVEL</span><strong class="text-slate-900">${esc(fmtPxClean(lvlPx))}</strong></div>
                <div><span class="text-slate-400 block text-[9px]">SL / DZ</span><strong class="text-slate-700">${tr.sl_price ? esc(fmtPxClean(tr.sl_price)) : esc(dzTxt)}</strong></div>
                <div><span class="text-slate-400 block text-[9px]">TIME (BDT)</span><strong class="text-slate-600">${esc(fmtBdtShort(tr.updated_at || tr.created_at))}</strong></div>
              </div>
              ${tr.note ? `<div class="text-[10px] text-slate-500 leading-snug">${esc(tr.note)}</div>` : ''}
            </div>`;
        }).join('');

        histWrap.innerHTML = `
          <div class="mt-mobile-cards-only p-2 space-y-2">${histCards}</div>
          <div class="mt-desktop-table-only overflow-x-auto">
            <table class="mt-table font-mono text-left">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Updated (BDT)</th>
                  <th>Symbol</th>
                  <th>Type</th>
                  <th>Side</th>
                  <th>POI / Entry</th>
                  <th>SL</th>
                  <th>Dead Zone</th>
                  <th>Status</th>
                  <th>Note</th>
                </tr>
              </thead>
              <tbody>
                ${recentHist.map((tr) => {
                  const isBuy = String(tr.direction || '').toUpperCase() === 'BUY';
                  const isDirect = String(tr.trigger_mode || 'POI_MSS').toUpperCase() === 'DIRECT_MSS';
                  const stMeta = formatTriggerStatus(tr);
                  const lvlPx = tr.entry_price || tr.fibo_50 || tr.poi_price;
                  const dzTxt = Number(tr.dead_zone_price) > 0 ? fmtPxClean(tr.dead_zone_price) : '—';
                  return `
                    <tr>
                      <td class="text-slate-500">#${esc(tr.id)}</td>
                      <td class="text-slate-500">${esc(fmtBdtShort(tr.updated_at || tr.created_at))}</td>
                      <td class="font-bold text-slate-900">${esc(tr.symbol)}</td>
                      <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isDirect ? 'bg-violet-50 border border-violet-200 text-violet-800' : 'bg-amber-50 border border-amber-200 text-amber-800'}">${isDirect ? 'MSS TRIG' : 'POI'}</span></td>
                      <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${isBuy ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(tr.direction)}</span></td>
                      <td class="font-bold text-slate-900">${esc(fmtPxClean(lvlPx))}</td>
                      <td class="text-rose-600">${tr.sl_price ? esc(fmtPxClean(tr.sl_price)) : '—'}</td>
                      <td class="text-orange-700">${esc(dzTxt)}</td>
                      <td><span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${stMeta.softCls}">${esc(stMeta.label)}</span></td>
                      <td class="text-[10px] text-slate-500 max-w-[260px] truncate" title="${esc(tr.note || '')}">${esc(tr.note || '—')}</td>
                    </tr>`;
                }).join('')}
              </tbody>
            </table>
          </div>`;
      }
    }
  }

  function renderAll() {
    renderTriggerRadar();
    if (!ui.open) return;
    renderTopStrip();
    renderWatchlistAndMode();
    renderTfTabs();
    renderCharts();
    renderTrailPanel();
    renderBlotter();
  }

  // ---------- Modals: Style, Config, Add Symbol, Modify SL/TP ----------
  function openStyleModal() {
    const st = (LTC().getChartStyle && LTC().getChartStyle()) || {};
    const setVal = (id, v) => { const el = document.getElementById(id); if (el && v) el.value = v; };
    setVal('mt-style-up', st.upColor || '#2563EB');
    setVal('mt-style-down', st.downColor || '#000000');
    setVal('mt-style-border', st.borderUpColor || '#000000');
    setVal('mt-style-wick', st.wickUpColor || '#000000');
    setVal('mt-style-bg', st.bg || '#ffffff');
    const bv = document.getElementById('mt-style-border-vis');
    if (bv) bv.checked = st.borderVisible !== false;
    document.getElementById('modal-mt-style').classList.remove('hidden');
  }

  function buildAutoScaledLadders(alloc, target, floor) {
    const a = Number(alloc) > 0 ? Number(alloc) : 200;
    const t = Number(target) > a ? Number(target) : Number((a * 2).toFixed(2));
    const f = Number(floor) >= 0 && Number(floor) < a ? Number(floor) : 0;
    const weights = [0.40, 0.30, 0.20, 0.10];

    const upSpan = t - a;
    const profit_tiers = [];
    let pCur = a;
    weights.forEach((w, idx) => {
      const step = idx + 1;
      const nxt = step === 4 ? t : Number((pCur + upSpan * w).toFixed(2));
      const cush = Number((nxt - pCur).toFixed(2));
      profit_tiers.push({
        step,
        min: Number(pCur.toFixed(2)),
        max: nxt,
        cushion: cush,
        risk: Number(Math.max(0.01, cush / 4).toFixed(2)),
      });
      pCur = nxt;
    });

    const dnSpan = a - f;
    const dd_tiers = [];
    let dCur = a;
    weights.forEach((w, idx) => {
      const step = idx + 1;
      const nxt = step === 4 ? f : Number((dCur - dnSpan * w).toFixed(2));
      const cush = Number((-(dCur - nxt)).toFixed(2));
      dd_tiers.push({
        step,
        max: Number(dCur.toFixed(2)),
        min: nxt,
        cushion: cush,
        risk: Number(Math.max(0.01, (dCur - nxt) / 4).toFixed(2)),
      });
      dCur = nxt;
    });
    return { profit_tiers, dd_tiers };
  }

  function renderConfigLadders(profitTiers, ddTiers) {
    const pBody = document.getElementById('mt-cfg-profit-tbody');
    const dBody = document.getElementById('mt-cfg-dd-tbody');
    const inpCls = 'w-16 h-6 px-1 rounded border border-slate-300 font-mono text-[10px] font-bold text-slate-900 focus:outline-none focus:border-indigo-500';

    if (pBody) {
      pBody.innerHTML = (profitTiers || []).slice(0, 4).map((t, idx) => {
        const s = idx + 1;
        return `<tr data-cfg-ptier="${s}">
          <td class="font-bold text-emerald-700">#${s}</td>
          <td><input type="number" step="any" data-field="min" value="${Number(t.min ?? 0)}" class="${inpCls}" /></td>
          <td><input type="number" step="any" data-field="max" value="${Number(t.max ?? 0)}" class="${inpCls}" /></td>
          <td><input type="number" step="any" data-field="cushion" value="${Number(t.cushion ?? 0)}" class="${inpCls}" /></td>
          <td><input type="number" step="any" min="0.01" data-field="risk" value="${Number(t.risk ?? 0)}" class="${inpCls} text-rose-700" /></td>
        </tr>`;
      }).join('');
    }
    if (dBody) {
      dBody.innerHTML = (ddTiers || []).slice(0, 4).map((t, idx) => {
        const s = idx + 1;
        return `<tr data-cfg-dtier="${s}">
          <td class="font-bold text-amber-700">#${s}</td>
          <td><input type="number" step="any" data-field="max" value="${Number(t.max ?? 0)}" class="${inpCls}" /></td>
          <td><input type="number" step="any" data-field="min" value="${Number(t.min ?? 0)}" class="${inpCls}" /></td>
          <td><input type="number" step="any" data-field="cushion" value="${Number(t.cushion ?? 0)}" class="${inpCls}" /></td>
          <td><input type="number" step="any" min="0.01" data-field="risk" value="${Number(t.risk ?? 0)}" class="${inpCls} text-rose-700" /></td>
        </tr>`;
      }).join('');
    }
  }

  function readConfigLadders() {
    const readRows = (sel) => Array.from(document.querySelectorAll(sel)).map((tr, idx) => {
      const getVal = (f) => parseFloat((tr.querySelector(`[data-field="${f}"]`) || {}).value);
      return {
        step: idx + 1,
        min: getVal('min'),
        max: getVal('max'),
        cushion: getVal('cushion'),
        risk: getVal('risk'),
      };
    });
    return {
      profit_tiers: readRows('#mt-cfg-profit-tbody tr[data-cfg-ptier]'),
      dd_tiers: readRows('#mt-cfg-dd-tbody tr[data-cfg-dtier]'),
    };
  }

  function openConfigModal() {
    const d = ui.apiData || {};
    const cfg = (ui.snapshot && ui.snapshot.config) || {};
    const rc = cfg.risk_config || {};
    const dc = cfg.daily_drawdown_config || {};
    const sc = cfg.position_sizer_config || {};
    const esc = S().esc || ((x) => String(x ?? ''));

    const fillSelect = (id, list, selected, fallbackId, fallbackName) => {
      const sel = document.getElementById(id);
      if (!sel) return;
      const items = (Array.isArray(list) && list.length) ? list : [{ model_id: fallbackId, display_name: fallbackName }];
      sel.innerHTML = items.map((m) => `<option value="${esc(m.model_id)}" ${m.model_id === selected ? 'selected' : ''}>${esc(m.display_name || m.model_id)}</option>`).join('');
    };

    fillSelect('mt-cfg-rm-id', d.risk_models, cfg.risk_model_id || 'four_step_dynamic_risk_model', 'four_step_dynamic_risk_model', 'Four-Step Dynamic Risk Model');
    fillSelect('mt-cfg-dd-id', d.daily_drawdown_models, cfg.daily_drawdown_id || 'daily_trade_safeguard', 'daily_trade_safeguard', 'Daily Trade Safeguard');
    fillSelect('mt-cfg-sz-id', d.position_sizers, cfg.position_sizer_id || 'universal_position_sizer', 'universal_position_sizer', 'Universal Position Sizer');

    const alloc = Number(cfg.allocated_capital ?? 200);
    const target = Number(rc.profit_target ?? alloc * 2);
    const floor = Number(rc.terminal_floor ?? 0);

    document.getElementById('mt-cfg-capital').value = alloc;
    document.getElementById('mt-cfg-rr').value = cfg.default_rr ?? 2.0;
    document.getElementById('mt-cfg-max-open').value = dc.max_trades_daily ?? rc.max_open_trades ?? 6;
    document.getElementById('mt-cfg-target').value = target;
    document.getElementById('mt-cfg-floor').value = floor;
    document.getElementById('mt-cfg-max-trades').value = dc.max_trades_daily ?? 6;
    document.getElementById('mt-cfg-max-losses').value = dc.max_daily_losses ?? 4;
    document.getElementById('mt-cfg-min-wr-trades').value = dc.min_trades_for_win_rate ?? 5;
    const minWrPctEl = document.getElementById('mt-cfg-min-wr-pct');
    if (minWrPctEl) minWrPctEl.value = dc.min_win_rate_pct ?? 40;
    const resetHrEl = document.getElementById('mt-cfg-reset-hr');
    if (resetHrEl) resetHrEl.value = dc.reset_hour_bdt ?? 3;
    document.getElementById('mt-cfg-tol').value = sc.risk_tolerance ?? 2.0;

    const resetCyc = document.getElementById('mt-cfg-reset-cycle');
    const resetDd = document.getElementById('mt-cfg-reset-dd');
    if (resetCyc) resetCyc.checked = false;
    if (resetDd) resetDd.checked = false;

    const fallbackLadders = buildAutoScaledLadders(alloc, target, floor);
    const pTiers = Array.isArray(rc.profit_tiers) && rc.profit_tiers.length === 4 ? rc.profit_tiers : fallbackLadders.profit_tiers;
    const dTiers = Array.isArray(rc.dd_tiers) && rc.dd_tiers.length === 4 ? rc.dd_tiers : fallbackLadders.dd_tiers;
    renderConfigLadders(pTiers, dTiers);

    // Populate Chart Indicator Settings
    const ic = ui.indCfg;
    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = String(v); };
    setVal('mt-cfg-st-period', ic.stPeriod);
    setVal('mt-cfg-st-mult', ic.stMult);
    setVal('mt-cfg-rsi-period', ic.rsiPeriod);
    setVal('mt-cfg-rsi-low', ic.rsiLow);
    setVal('mt-cfg-rsi-high', ic.rsiHigh);
    setVal('mt-cfg-macd-fast', ic.macdFast);
    setVal('mt-cfg-macd-slow', ic.macdSlow);
    setVal('mt-cfg-macd-sig', ic.macdSig);
    setVal('mt-cfg-adx-period', ic.adxPeriod);
    setVal('mt-cfg-adx-lvl', ic.adxLevel);

    document.getElementById('modal-mt-config').classList.remove('hidden');
  }

  function renderSymbolPickerList(query = '') {
    const esc = S().esc || ((x) => String(x ?? ''));
    const listEl = document.getElementById('mt-symbol-list');
    if (!listEl) return;
    const allSyms = (ui.apiData && Array.isArray(ui.apiData.mt5_symbols)) ? ui.apiData.mt5_symbols : [];
    const q = query.trim().toLowerCase();
    const filtered = allSyms
      .filter((s) => !q || String(s.name || '').toLowerCase().includes(q) || String(s.description || '').toLowerCase().includes(q))
      .slice(0, 40);

    if (!filtered.length) {
      listEl.innerHTML = `<div class="p-3 text-xs text-slate-400 text-center">No matching MT5 symbols cached. Type exact symbol below.</div>`;
      return;
    }
    listEl.innerHTML = filtered
      .map((s) => `
        <button type="button" data-mt-pick-sym="${esc(s.name)}" class="w-full flex items-center justify-between px-3 py-2 text-left hover:bg-indigo-50/70 transition">
          <div>
            <div class="text-xs font-mono font-bold text-slate-900">${esc(s.name)}</div>
            <div class="text-[10px] text-slate-500 truncate max-w-[230px]">${esc(s.description || s.category || '')}</div>
          </div>
          <span class="text-[10px] font-bold text-indigo-600">+ Add</span>
        </button>`)
      .join('');
  }

  function openModifyModal(ticket, isPending, sym, entry, sl, tp) {
    document.getElementById('mt-mod-title').textContent = `${isPending ? 'Modify Pending Order' : 'Modify Position'} #${ticket} (${sym})`;
    document.getElementById('mt-mod-ticket').value = String(ticket);
    document.getElementById('mt-mod-is-pending').value = isPending ? '1' : '0';
    const entryWrap = document.getElementById('mt-mod-entry-wrap');
    entryWrap.classList.toggle('hidden', !isPending);
    document.getElementById('mt-mod-entry').value = entry || '';
    document.getElementById('mt-mod-sl').value = sl || '';
    document.getElementById('mt-mod-tp').value = tp || '';
    document.getElementById('modal-mt-modify').classList.remove('hidden');
  }

  // ---------- Instant Optimistic Switch Helper (Symbol or Mode) ----------
  async function triggerActiveSwitch(nextSym, nextMode, symbolChanged) {
    ui.switchSeq += 1;
    const seq = ui.switchSeq;
    ui.pendingSwitch = {
      symbol: nextSym,
      mode: nextMode,
      expiresAt: Date.now() + 15000,
      seq,
    };
    setSwitchSpinner(true);

    const tfDesc = MODE_TF_DESC[String(nextMode || 'intraday').toLowerCase()] || 'MTF';
    const cached = ui.paneCache[cacheKey(nextSym, nextMode)];
    setChartLoader(
      true,
      `Switching to ${nextSym} · ${String(nextMode).toUpperCase()}…`,
      cached ? `Refreshing live MT5 bars (${tfDesc})` : `Loading ${tfDesc} structure & liquidity from MT5`
    );

    if (symbolChanged) {
      ui.focusedRole = 'main';
      renderTfTabs();
      clearPreviewLines();
      ui.poiDraft = null;
      ui.dzDraft = null;
      ui.mssDraft = null;
      if (ui.tapMode === 'poi' || ui.tapMode === 'dz' || ui.tapMode === 'poi_mss') setTapMode(null);
      const slEl = document.getElementById('mt-input-sl');
      const enEl = document.getElementById('mt-input-entry');
      if (slEl) slEl.value = '';
      if (enEl) enEl.value = '';
      ui.activeNCandle = null;
      ui.swingIndex = 1;
      highlightNCandleButtons();
    }

    // Apply client-side pane cache immediately if available for instant preview under loader
    if (cached && ui.snapshot) {
      ui.snapshot = {
        ...ui.snapshot,
        active_symbol: nextSym,
        active_mode: nextMode,
        timeframes: cached.timeframes,
        bias_state: cached.bias_state,
        panes: cached.panes,
        symbol_spec: cached.symbol_spec || ui.snapshot.symbol_spec,
      };
      renderAll();
    } else {
      renderWatchlistAndMode();
    }

    await sendManualCommand(
      'SET_ACTIVE',
      { active_symbol: nextSym, active_mode: nextMode },
      { silentSuccess: true, switchSeq: seq }
    );
  }

  // ---------- Event Wiring ----------
  function bindEvents() {
    const root = document.getElementById('tab-manual-trade');
    if (!root || root._mtBound) return;
    root._mtBound = true;

    document.getElementById('btn-mt-refresh').addEventListener('click', () => fetchSnapshot());
    document.getElementById('btn-mt-open-config').addEventListener('click', openConfigModal);
    document.getElementById('btn-mt-open-style').addEventListener('click', openStyleModal);
    document.getElementById('btn-mt-fullscreen').addEventListener('click', () => setFullscreen(!ui.fullscreen));
    document.getElementById('btn-mt-exit-fullscreen').addEventListener('click', () => setFullscreen(false));

    // Fullscreen Asset & Mode Toggle Bar (0px on Mobile until tapped; auto-collapses after asset switch on Mobile)
    const fsAssetsBtn = document.getElementById('btn-mt-fs-assets');
    if (fsAssetsBtn) {
      fsAssetsBtn.addEventListener('click', () => {
        setFsAssetsOpen(!ui.fsAssetsOpen);
        if (ui.fullscreen) setFullscreen(true);
      });
    }
    const fsDrawer = document.getElementById('mt-fs-asset-drawer');
    if (fsDrawer) {
      fsDrawer.addEventListener('click', async (e) => {
        const symBtn = e.target.closest('[data-mt-fs-sym]');
        if (symBtn) {
          const sym = symBtn.dataset.mtFsSym;
          const curMode = (ui.pendingSwitch && ui.pendingSwitch.mode) || (ui.snapshot && ui.snapshot.active_mode) || 'intraday';
          if (window.innerWidth < 1024) setFsAssetsOpen(false);
          if (ui.fullscreen) setFullscreen(true);
          await triggerActiveSwitch(sym, curMode, true);
          return;
        }
        const modeBtn = e.target.closest('[data-mt-fs-mode]');
        if (modeBtn) {
          const mode = modeBtn.dataset.mtFsMode;
          const curSym = (ui.pendingSwitch && ui.pendingSwitch.symbol) || (ui.snapshot && ui.snapshot.active_symbol) || 'BTCUSDTm';
          if (window.innerWidth < 1024) setFsAssetsOpen(false);
          if (ui.fullscreen) setFullscreen(true);
          await triggerActiveSwitch(curSym, mode, false);
        }
      });
    }
    const fsAddSymBtn = document.getElementById('btn-mt-fs-add-sym');
    if (fsAddSymBtn) {
      fsAddSymBtn.addEventListener('click', () => {
        document.getElementById('mt-symbol-search').value = '';
        renderSymbolPickerList('');
        document.getElementById('modal-mt-add-symbol').classList.remove('hidden');
      });
    }
    document.getElementById('btn-mt-toggle-lines').addEventListener('click', () => setLinesVisible(!ui.linesVisible));
    const splitBtn = document.getElementById('btn-mt-toggle-split');
    if (splitBtn) splitBtn.addEventListener('click', () => setSplitMtf(!ui.splitMtf, true));
    setSplitMtf(ui.splitMtf, false);

    // Slide-open Trail Drawer toggle (collapsed by default so mobile chart stays huge)
    const trailToggleBtn = document.getElementById('btn-mt-toggle-trail');
    if (trailToggleBtn) {
      trailToggleBtn.addEventListener('click', () => {
        ui.trailDrawerOpen = !ui.trailDrawerOpen;
        const td = document.getElementById('mt-trail-drawer');
        if (td) td.classList.toggle('hidden', !ui.trailDrawerOpen);
        trailToggleBtn.setAttribute('aria-expanded', String(ui.trailDrawerOpen));
        trailToggleBtn.textContent = ui.trailDrawerOpen ? 'Trail ▾' : 'Trail ▴';
        if (ui.fullscreen) setFullscreen(true);
      });
    }

    // Mobile Quick Layers Strip toggle (collapsed by default on mobile to maximize chart height; always inline on desktop)
    const syncMobileLayersToggle = () => {
      const bar = document.getElementById('mt-quick-layers');
      const btn = document.getElementById('btn-mt-toggle-layers');
      const cntEl = document.getElementById('mt-layers-cnt');
      const activeCnt = [
        ui.filters.showMs,
        ui.filters.showHhLl,
        ui.filters.showInternalMs,
        ui.filters.showInternalHhLl,
        ui.filters.showMssFvg,
        ui.filters.showBsl,
        ui.filters.showSsl,
        ui.filters.showBias,
        ui.filters.showKillZones,
        ui.filters.showSupertrend,
        ui.filters.showRsi,
        ui.filters.showMacd,
        ui.filters.showAdx,
        ui.filters.showEstSl,
      ].filter(Boolean).length;
      if (bar) {
        bar.classList.toggle('mt-layers-open', ui.layersOpen);
      }
      if (cntEl) {
        cntEl.textContent = String(activeCnt);
        cntEl.classList.toggle('hidden', activeCnt === 0);
      }
      if (btn) {
        btn.setAttribute('aria-expanded', String(ui.layersOpen));
        btn.className = ui.layersOpen
          ? 'mt-mobile-only-btn mt-touch-btn mt-raw-btn border border-indigo-500 bg-indigo-600 text-white shrink-0 gap-0.5'
          : activeCnt > 0
            ? 'mt-mobile-only-btn mt-touch-btn mt-raw-btn border border-indigo-300 bg-indigo-50 text-indigo-700 shrink-0 gap-0.5'
            : 'mt-mobile-only-btn mt-touch-btn mt-raw-btn border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 shrink-0 gap-0.5';
      }
    };
    const layersToggleBtn = document.getElementById('btn-mt-toggle-layers');
    if (layersToggleBtn) {
      layersToggleBtn.addEventListener('click', () => {
        ui.layersOpen = !ui.layersOpen;
        syncMobileLayersToggle();
        if (ui.fullscreen) setFullscreen(true);
      });
    }

    // Mobile Bottom Execution Dock toggle (maximizes mobile chart space for analysis; PC unaffected)
    const syncMobileDockToggle = () => {
      const dock = document.getElementById('mt-ea-sl-panel');
      if (dock) dock.classList.toggle('mt-mobile-dock-hidden', !ui.mobileDockOpen);
      ['btn-mt-fs-dock-toggle', 'btn-mt-mobile-dock-toggle'].forEach((id) => {
        const b = document.getElementById(id);
        if (!b) return;
        b.setAttribute('aria-expanded', String(ui.mobileDockOpen));
        b.textContent = ui.mobileDockOpen ? '▾ Tools' : '▴ Tools';
      });
    };
    ['btn-mt-fs-dock-toggle', 'btn-mt-mobile-dock-toggle'].forEach((id) => {
      const b = document.getElementById(id);
      if (b) {
        b.addEventListener('click', () => {
          ui.mobileDockOpen = !ui.mobileDockOpen;
          syncMobileDockToggle();
          if (ui.fullscreen) setFullscreen(true);
          else if (ui.primaryHandle && ui.primaryHandle.container) {
            const cw = ui.primaryHandle.container.clientWidth;
            const ch = ui.primaryHandle.container.clientHeight;
            if (cw > 50 && ch > 50) ui.primaryHandle.chart.applyOptions({ width: cw, height: ch });
            ui.primaryHandle.requestRepaint();
          }
        });
      }
    });
    syncMobileDockToggle();

    // Collapsible Advanced Drawer toggle (⚙)
    document.getElementById('btn-mt-toggle-drawer').addEventListener('click', () => {
      ui.drawerOpen = !ui.drawerOpen;
      const drawer = document.getElementById('mt-advanced-drawer');
      const btn = document.getElementById('btn-mt-toggle-drawer');
      if (drawer) drawer.classList.toggle('hidden', !ui.drawerOpen);
      if (btn) {
        btn.setAttribute('aria-expanded', String(ui.drawerOpen));
        btn.className = ui.drawerOpen
          ? 'mt-touch-btn mt-raw-btn border border-indigo-500 bg-indigo-50 text-indigo-700 shrink-0'
          : 'mt-touch-btn mt-raw-btn border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 shrink-0';
      }
      if (ui.fullscreen) setFullscreen(true);
    });

    // Style modal live color inputs & reset
    const applyStyleInputs = () => {
      if (!LTC().setChartStyle) return;
      const bCol = document.getElementById('mt-style-border').value;
      const wCol = document.getElementById('mt-style-wick').value;
      LTC().setChartStyle({
        upColor: document.getElementById('mt-style-up').value,
        downColor: document.getElementById('mt-style-down').value,
        borderUpColor: bCol,
        borderDownColor: bCol,
        wickUpColor: wCol,
        wickDownColor: wCol,
        bg: document.getElementById('mt-style-bg').value,
        borderVisible: document.getElementById('mt-style-border-vis').checked,
      });
    };
    ['mt-style-up', 'mt-style-down', 'mt-style-border', 'mt-style-wick', 'mt-style-bg', 'mt-style-border-vis'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.addEventListener('input', applyStyleInputs);
      if (el) el.addEventListener('change', applyStyleInputs);
    });
    document.getElementById('btn-mt-style-reset').addEventListener('click', () => {
      if (!LTC().resetChartStyle) return;
      const def = LTC().resetChartStyle();
      document.getElementById('mt-style-up').value = def.upColor;
      document.getElementById('mt-style-down').value = def.downColor;
      document.getElementById('mt-style-border').value = def.borderUpColor;
      document.getElementById('mt-style-wick').value = def.wickUpColor;
      document.getElementById('mt-style-bg').value = def.bg;
      document.getElementById('mt-style-border-vis').checked = def.borderVisible !== false;
      S().showToast('Chart style reset to Blue/Black institutional default');
    });

    // Add Asset modal
    document.getElementById('btn-mt-add-symbol').addEventListener('click', () => {
      document.getElementById('mt-symbol-search').value = '';
      renderSymbolPickerList('');
      document.getElementById('modal-mt-add-symbol').classList.remove('hidden');
    });
    document.getElementById('mt-symbol-search').addEventListener('input', (e) => renderSymbolPickerList(e.target.value));
    document.getElementById('mt-symbol-list').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-mt-pick-sym]');
      if (!btn) return;
      const sym = btn.dataset.mtPickSym;
      document.getElementById('modal-mt-add-symbol').classList.add('hidden');
      await sendManualCommand('ADD_SYMBOL', { symbol: sym });
    });
    document.getElementById('btn-mt-add-custom-sym').addEventListener('click', async () => {
      const inp = document.getElementById('mt-custom-symbol');
      const sym = inp.value.trim();
      if (!sym) return;
      inp.value = '';
      document.getElementById('modal-mt-add-symbol').classList.add('hidden');
      await sendManualCommand('ADD_SYMBOL', { symbol: sym });
    });

    // Watchlist click & remove
    document.getElementById('mt-watchlist-bar').addEventListener('click', async (e) => {
      const rem = e.target.closest('[data-mt-remove-sym]');
      if (rem) {
        await sendManualCommand('REMOVE_SYMBOL', { symbol: rem.dataset.mtRemoveSym });
        return;
      }
      const sel = e.target.closest('[data-mt-select-sym]');
      if (sel) {
        const sym = sel.dataset.mtSelectSym;
        const curMode = (ui.pendingSwitch && ui.pendingSwitch.mode) || (ui.snapshot && ui.snapshot.active_mode) || 'intraday';
        await triggerActiveSwitch(sym, curMode, true);
      }
    });

    // 3 Mode buttons (Swing / Intraday / Scalp)
    document.getElementById('mt-mode-switcher').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-mt-mode]');
      if (!btn) return;
      const mode = btn.dataset.mtMode;
      const curSym = (ui.pendingSwitch && ui.pendingSwitch.symbol) || (ui.snapshot && ui.snapshot.active_symbol) || 'BTCUSDTm';
      await triggerActiveSwitch(curSym, mode, false);
    });

    // Mobile & unified TF Tabs
    document.getElementById('mt-tf-tabs').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-mt-pane]');
      if (!btn) return;
      ui.focusedRole = btn.dataset.mtPane;
      renderTfTabs();
      renderCharts();
    });

    // Desktop side rail promote click
    document.getElementById('mt-desktop-side-rail').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-mt-promote]');
      if (!btn) return;
      ui.focusedRole = btn.dataset.mtPromote;
      renderTfTabs();
      renderCharts();
    });

    // Layer filter toggles (Trades, BOS/CHoCH, HH/LL, iBOS/iCHoCH, iHH/iLL, MSS/FVG, LQ (X), Prev H/L, Kill Zones) + reset zoom
    const syncFilterCheckboxes = () => {
      const fTr = document.getElementById('mt-filter-trades');
      const fMs = document.getElementById('mt-filter-ms');
      const fHhLl = document.getElementById('mt-filter-hhll');
      const fInt = document.getElementById('mt-filter-int-ms');
      const fIntHhLl = document.getElementById('mt-filter-int-hhll');
      const fMss = document.getElementById('mt-filter-mss');
      const fBx = document.getElementById('mt-filter-bx');
      const fSx = document.getElementById('mt-filter-sx');
      const fBias = document.getElementById('mt-filter-bias');
      const fKz = document.getElementById('mt-filter-kz');
      const fSt = document.getElementById('mt-filter-st');
      const fRsi = document.getElementById('mt-filter-rsi');
      const fMacd = document.getElementById('mt-filter-macd');
      const fAdx = document.getElementById('mt-filter-adx');
      const fEstSl = document.getElementById('mt-filter-est-sl');
      if (fTr) fTr.checked = ui.filters.showTrades;
      if (fMs) fMs.checked = ui.filters.showMs;
      if (fHhLl) fHhLl.checked = ui.filters.showHhLl;
      if (fInt) fInt.checked = ui.filters.showInternalMs;
      if (fIntHhLl) fIntHhLl.checked = ui.filters.showInternalHhLl;
      if (fMss) fMss.checked = ui.filters.showMssFvg;
      if (fBx) fBx.checked = Boolean(ui.filters.showBsl);
      if (fSx) fSx.checked = Boolean(ui.filters.showSsl);
      if (fBias) fBias.checked = ui.filters.showBias;
      if (fKz) fKz.checked = ui.filters.showKillZones;
      if (fSt) fSt.checked = Boolean(ui.filters.showSupertrend);
      if (fRsi) fRsi.checked = Boolean(ui.filters.showRsi);
      if (fMacd) fMacd.checked = Boolean(ui.filters.showMacd);
      if (fAdx) fAdx.checked = Boolean(ui.filters.showAdx);
      if (fEstSl) fEstSl.checked = ui.filters.showEstSl !== false;
      syncMobileLayersToggle();
    };
    syncFilterCheckboxes();
    ['mt-filter-trades', 'mt-filter-ms', 'mt-filter-hhll', 'mt-filter-int-ms', 'mt-filter-int-hhll', 'mt-filter-mss', 'mt-filter-bx', 'mt-filter-sx', 'mt-filter-bias', 'mt-filter-kz', 'mt-filter-st', 'mt-filter-rsi', 'mt-filter-macd', 'mt-filter-adx', 'mt-filter-est-sl'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener('change', () => {
          ui.filters.showTrades = Boolean((document.getElementById('mt-filter-trades') || {}).checked);
          ui.filters.showMs = Boolean((document.getElementById('mt-filter-ms') || {}).checked);
          ui.filters.showHhLl = Boolean((document.getElementById('mt-filter-hhll') || {}).checked);
          ui.filters.showInternalMs = Boolean((document.getElementById('mt-filter-int-ms') || {}).checked);
          ui.filters.showInternalHhLl = Boolean((document.getElementById('mt-filter-int-hhll') || {}).checked);
          ui.filters.showMssFvg = Boolean((document.getElementById('mt-filter-mss') || {}).checked);
          ui.filters.showBsl = Boolean((document.getElementById('mt-filter-bx') || {}).checked);
          ui.filters.showSsl = Boolean((document.getElementById('mt-filter-sx') || {}).checked);
          ui.filters.showBias = Boolean((document.getElementById('mt-filter-bias') || {}).checked);
          ui.filters.showKillZones = Boolean((document.getElementById('mt-filter-kz') || {}).checked);
          ui.filters.showSupertrend = Boolean((document.getElementById('mt-filter-st') || {}).checked);
          ui.filters.showRsi = Boolean((document.getElementById('mt-filter-rsi') || {}).checked);
          ui.filters.showMacd = Boolean((document.getElementById('mt-filter-macd') || {}).checked);
          ui.filters.showAdx = Boolean((document.getElementById('mt-filter-adx') || {}).checked);
          ui.filters.showEstSl = Boolean((document.getElementById('mt-filter-est-sl') || {}).checked);
          try { localStorage.setItem('quant_mt_filters_v7', JSON.stringify(ui.filters)); } catch (_) {}
          syncMobileLayersToggle();
          updatePoiPriceLines();
          renderCharts();
          if (ui.fullscreen && (id === 'mt-filter-rsi' || id === 'mt-filter-macd' || id === 'mt-filter-adx')) setFullscreen(true);
        });
      }
    });
    // Indicator Sub-Pane Expand & Reset Zoom controls (RSI & MACD)
    const btnRsiExp = document.getElementById('btn-mt-rsi-expand');
    if (btnRsiExp) {
      btnRsiExp.addEventListener('click', () => {
        ui.rsiExpanded = !ui.rsiExpanded;
        btnRsiExp.textContent = ui.rsiExpanded ? '⤡ Small' : '⤢ Big';
        const rsiEl = document.getElementById('mt-ind-rsi-chart');
        const h = getSubChartHeight('rsi');
        if (rsiEl) rsiEl.style.height = `${h}px`;
        if (ui.rsiHandle && rsiEl && rsiEl.clientWidth > 50) {
          ui.rsiHandle.chart.applyOptions({ width: rsiEl.clientWidth, height: h });
        }
        if (ui.fullscreen) setFullscreen(true);
        requestAnimationFrame(syncSubChartRanges);
      });
    }
    const btnMacdExp = document.getElementById('btn-mt-macd-expand');
    if (btnMacdExp) {
      btnMacdExp.addEventListener('click', () => {
        ui.macdExpanded = !ui.macdExpanded;
        btnMacdExp.textContent = ui.macdExpanded ? '⤡ Small' : '⤢ Big';
        const macdEl = document.getElementById('mt-ind-macd-chart');
        const h = getSubChartHeight('macd');
        if (macdEl) macdEl.style.height = `${h}px`;
        if (ui.macdHandle && macdEl && macdEl.clientWidth > 50) {
          ui.macdHandle.chart.applyOptions({ width: macdEl.clientWidth, height: h });
        }
        if (ui.fullscreen) setFullscreen(true);
        requestAnimationFrame(syncSubChartRanges);
      });
    }
    const btnMacdReset = document.getElementById('btn-mt-macd-reset');
    if (btnMacdReset) {
      btnMacdReset.addEventListener('click', () => {
        if (ui.macdHandle && ui.macdHandle.chart) {
          try { ui.macdHandle.chart.priceScale('right').applyOptions({ autoScale: true }); } catch (_) {}
          syncSubChartRanges();
        }
      });
    }
    const btnAdxExp = document.getElementById('btn-mt-adx-expand');
    if (btnAdxExp) {
      btnAdxExp.addEventListener('click', () => {
        ui.adxExpanded = !ui.adxExpanded;
        btnAdxExp.textContent = ui.adxExpanded ? '⤡ Small' : '⤢ Big';
        const adxEl = document.getElementById('mt-ind-adx-chart');
        const h = getSubChartHeight('adx');
        if (adxEl) adxEl.style.height = `${h}px`;
        if (ui.adxHandle && adxEl && adxEl.clientWidth > 50) {
          ui.adxHandle.chart.applyOptions({ width: adxEl.clientWidth, height: h });
        }
        if (ui.fullscreen) setFullscreen(true);
        requestAnimationFrame(syncSubChartRanges);
      });
    }

    document.getElementById('btn-mt-reset-zoom').addEventListener('click', () => {
      if (ui.primaryHandle && ui.primaryHandle.chart) {
        if (typeof ui.primaryHandle.resetView === 'function') ui.primaryHandle.resetView();
        else ui.primaryHandle.chart.timeScale().scrollToRealTime();
        ui.primaryHandle.requestRepaint();
      }
      if (ui.rsiHandle && ui.rsiHandle.container && ui.filters.showRsi && ui.rsiHandle.container.clientWidth > 50) {
        const hRsi = getSubChartHeight('rsi');
        ui.rsiHandle.container.style.height = `${hRsi}px`;
        ui.rsiHandle.chart.applyOptions({ width: ui.rsiHandle.container.clientWidth, height: hRsi });
      }
      if (ui.macdHandle && ui.macdHandle.container && ui.filters.showMacd && ui.macdHandle.container.clientWidth > 50) {
        const hMacd = getSubChartHeight('macd');
        ui.macdHandle.container.style.height = `${hMacd}px`;
        ui.macdHandle.chart.applyOptions({ width: ui.macdHandle.container.clientWidth, height: hMacd });
      }
      if (ui.adxHandle && ui.adxHandle.container && ui.filters.showAdx && ui.adxHandle.container.clientWidth > 50) {
        const hAdx = getSubChartHeight('adx');
        ui.adxHandle.container.style.height = `${hAdx}px`;
        ui.adxHandle.chart.applyOptions({ width: ui.adxHandle.container.clientWidth, height: hAdx });
      }
      syncSubChartRanges();
      Object.values(ui.sideHandles).forEach((h) => {
        if (h && h.chart) {
          if (typeof h.resetView === 'function') h.resetView();
          else h.chart.timeScale().scrollToRealTime();
          h.requestRepaint();
        }
      });
    });

    // Order Mode (Instant vs Pending)
    const setOrderMode = (m) => {
      ui.orderMode = m;
      const isPend = m === 'pending';
      document.getElementById('btn-mt-ordmode-instant').className = !isPend
        ? 'mt-touch-btn h-[22px] px-1.5 rounded text-[9.5px] font-bold bg-white text-slate-900'
        : 'mt-touch-btn h-[22px] px-1.5 rounded text-[9.5px] font-bold text-slate-600';
      document.getElementById('btn-mt-ordmode-pending').className = isPend
        ? 'mt-touch-btn h-[22px] px-1.5 rounded text-[9.5px] font-bold bg-white text-slate-900'
        : 'mt-touch-btn h-[22px] px-1.5 rounded text-[9.5px] font-bold text-slate-600';
      document.getElementById('mt-pending-type-wrap').classList.toggle('hidden', !isPend);

      if (isPend) {
        ui.drawerOpen = true;
        document.getElementById('mt-advanced-drawer').classList.remove('hidden');
        const btn = document.getElementById('btn-mt-toggle-drawer');
        if (btn) {
          btn.setAttribute('aria-expanded', 'true');
          btn.className = 'mt-touch-btn mt-raw-btn border border-indigo-500 bg-indigo-50 text-indigo-700 shrink-0';
        }
      } else if (ui.tapMode === 'entry') {
        setTapMode(null);
      }
      recalcOrderPreview();
    };
    document.getElementById('btn-mt-ordmode-instant').addEventListener('click', () => setOrderMode('instant'));
    document.getElementById('btn-mt-ordmode-pending').addEventListener('click', () => setOrderMode('pending'));

    // Pending kind (Limit / Stop)
    document.getElementById('mt-pending-type-wrap').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-mt-pend]');
      if (!btn) return;
      ui.pendingKind = btn.dataset.mtPend;
      document.querySelectorAll('.mt-pend-btn').forEach((b) => {
        const act = b.dataset.mtPend === ui.pendingKind;
        b.className = act
          ? 'mt-pend-btn mt-touch-btn mt-raw-btn border border-indigo-300 bg-indigo-50 text-indigo-800'
          : 'mt-pend-btn mt-touch-btn mt-raw-btn border border-slate-200 bg-white text-slate-600';
      });
      recalcOrderPreview();
    });

    // Side toggle (BUY / SELL)
    const setSide = (s) => {
      ui.side = s;
      const isBuy = s === 'BUY';
      document.getElementById('btn-mt-side-buy').className = isBuy
        ? 'mt-touch-btn mt-raw-btn border border-blue-600 bg-blue-600 text-white shrink-0'
        : 'mt-touch-btn mt-raw-btn border border-slate-300 bg-white text-blue-700 hover:bg-blue-50 shrink-0';
      document.getElementById('btn-mt-side-sell').className = !isBuy
        ? 'mt-touch-btn mt-raw-btn border border-slate-900 bg-slate-900 text-white shrink-0'
        : 'mt-touch-btn mt-raw-btn border border-slate-300 bg-white text-slate-900 hover:bg-slate-50 shrink-0';

      if (ui.activeNCandle) {
        snapNCandleSL(ui.activeNCandle);
      } else {
        updateSwingLabelOnly();
        recalcOrderPreview();
      }
    };
    document.getElementById('btn-mt-side-buy').addEventListener('click', () => setSide('BUY'));
    document.getElementById('btn-mt-side-sell').addEventListener('click', () => setSide('SELL'));

    // N-Candle SL buttons (1C, 2C, 3C, 5C, 10C)
    root.querySelectorAll('.mt-ncandle-btn').forEach((btn) => {
      btn.addEventListener('click', () => snapNCandleSL(Number(btn.dataset.mtNcandle)));
    });

    // Structural Swing Snap Stepper (◀ Swing #1..#5 ▶)
    document.getElementById('btn-mt-swing-prev').addEventListener('click', () => applyStructuralSwingSnap(-1));
    document.getElementById('btn-mt-swing-next').addEventListener('click', () => applyStructuralSwingSnap(1));
    document.getElementById('btn-mt-swing-apply').addEventListener('click', () => applyStructuralSwingSnap(0));

    // Tap-chart toggles & Draggable Auto-MSS POI button
    document.getElementById('btn-mt-tap-sl').addEventListener('click', () => setTapMode(ui.tapMode === 'sl' ? null : 'sl'));
    const clearSlBtn = document.getElementById('btn-mt-clear-sl');
    if (clearSlBtn) clearSlBtn.addEventListener('click', () => clearSlPreview(false));
    const slTpLockBtn = document.getElementById('btn-mt-sltp-lock');
    if (slTpLockBtn) slTpLockBtn.addEventListener('click', toggleSlTpLock);
    syncSlTpLockBtn();
    document.getElementById('btn-mt-tap-entry').addEventListener('click', () => setTapMode(ui.tapMode === 'entry' ? null : 'entry'));
    document.getElementById('btn-mt-cancel-tap').addEventListener('click', () => setTapMode(null));

    const startTriggerDraft = (triggerMode) => {
      const snap = ui.snapshot || {};
      const spec = snap.symbol_spec || {};
      const sym = String(snap.active_symbol || '');
      if (!sym || (!spec.bid && !spec.ask)) {
        S().showToast('Waiting for live MT5 quote…', true);
        return;
      }
      if (ui.poiDraft && ui.poiDraft.triggerMode === triggerMode) {
        ui.poiDraft = null;
        if (ui.tapMode === 'poi') setTapMode(null);
        updatePoiPriceLines();
        renderPoiBar();
        if (ui.fullscreen) setFullscreen(true);
        return;
      }
      const digits = getDigits();
      const isBuy = ui.side === 'BUY';
      const isDirect = triggerMode === 'DIRECT_MSS';
      const refPx = Number(isBuy ? (isDirect ? (spec.ask || spec.bid) : (spec.bid || spec.ask)) : (isDirect ? (spec.bid || spec.ask) : (spec.ask || spec.bid)));
      const pane = (snap.panes && (snap.panes[ui.focusedRole] || snap.panes.main)) || null;
      let offset = Math.max(Number(spec.spread || 0) * 6, Number(spec.point || 0.01) * 50);
      if (pane && Array.isArray(pane.candles) && pane.candles.length >= 5) {
        const tail = pane.candles.slice(-20);
        const rng = Math.max(...tail.map((c) => Number(c.high))) - Math.min(...tail.map((c) => Number(c.low)));
        if (rng > 0) offset = rng * 0.18;
      }
      // For POI: BUY below Bid, SELL above Ask. For DIRECT MSS: BUY break above Ask, SELL break below Bid!
      const rawPx = isDirect
        ? (isBuy ? (refPx + offset) : Math.max(Number(spec.point || 0.01), refPx - offset))
        : (isBuy ? Math.max(Number(spec.point || 0.01), refPx - offset) : (refPx + offset));
      const initPx = roundPx(rawPx, digits);
      const defTf = (snap.timeframes && snap.timeframes.mss) || 'M1';
      ui.poiDraft = { symbol: sym, direction: ui.side, price: initPx, mssTf: defTf, triggerMode };
      setTapMode('poi');
      updatePoiPriceLines();
      renderPoiBar();
      if (ui.fullscreen) setFullscreen(true);
      S().showToast(
        isDirect
          ? `Drag violet MSS line (or tap chart), choose TF (${defTf}), then click Arm MSS`
          : `Drag orange POI line (or tap chart), then click Arm Auto (${defTf} MSS → OB SL)`
      );
    };

    const poiBtn = document.getElementById('btn-mt-poi-mss');
    if (poiBtn) poiBtn.addEventListener('click', () => startTriggerDraft('POI_MSS'));
    const directMssBtn = document.getElementById('btn-mt-direct-mss');
    if (directMssBtn) directMssBtn.addEventListener('click', () => startTriggerDraft('DIRECT_MSS'));
    const poiLockBtn = document.getElementById('btn-mt-poi-lock');
    if (poiLockBtn) poiLockBtn.addEventListener('click', togglePoiLock);
    const poiVisBtn = document.getElementById('btn-mt-poi-vis');
    if (poiVisBtn) poiVisBtn.addEventListener('click', togglePoiVisible);

    const poiBarEl = document.getElementById('mt-poi-bar');
    if (poiBarEl) {
      poiBarEl.addEventListener('change', (e) => {
        if (e.target && e.target.id === 'mt-poi-tf' && ui.poiDraft) {
          ui.poiDraft.mssTf = String(e.target.value || 'M1').toUpperCase();
          updatePoiPriceLines();
          renderPoiBar();
        }
      });
      poiBarEl.addEventListener('click', async (e) => {
        if (e.target.closest('#btn-mt-poi-flip') && ui.poiDraft) {
          ui.poiDraft.direction = ui.poiDraft.direction === 'BUY' ? 'SELL' : 'BUY';
          updatePoiPriceLines();
          renderPoiBar();
          return;
        }
        if (e.target.closest('#btn-mt-mss-cancel')) {
          ui.mssDraft = null;
          if (ui.tapMode === 'poi_mss') setTapMode(null);
          updatePoiPriceLines();
          renderPoiBar();
          if (ui.fullscreen) setFullscreen(true);
          return;
        }
        const mssConfirmBtn = e.target.closest('#btn-mt-mss-confirm');
        if (mssConfirmBtn && ui.mssDraft) {
          const d = ui.mssDraft;
          const res = await sendManualCommand('UPDATE_MSS_TRIGGER', {
            id: Number(d.triggerId),
            manual_mss_price: Number(d.price),
          }, { btn: mssConfirmBtn, busyLabel: 'Applying MSS…' });
          if (res && res.ok) {
            ui.mssDraft = null;
            if (ui.tapMode === 'poi_mss') setTapMode(null);
            updatePoiPriceLines();
            renderPoiBar();
            if (ui.fullscreen) setFullscreen(true);
            S().showToast(`Manual MSS #${d.triggerId} applied @ ${fmtNum(d.price, getDigits())}`);
          }
          return;
        }
        if (e.target.closest('#btn-mt-dz-cancel')) {
          ui.dzDraft = null;
          if (ui.tapMode === 'dz') setTapMode(null);
          updatePoiPriceLines();
          renderPoiBar();
          if (ui.fullscreen) setFullscreen(true);
          return;
        }
        const dzConfirmBtn = e.target.closest('#btn-mt-dz-confirm');
        if (dzConfirmBtn && ui.dzDraft) {
          const d = ui.dzDraft;
          const res = await sendManualCommand('UPDATE_MSS_TRIGGER', {
            id: Number(d.triggerId),
            dead_zone_price: Number(d.price),
          }, { btn: dzConfirmBtn, busyLabel: 'Applying DZ…' });
          if (res && res.ok) {
            ui.dzDraft = null;
            if (ui.tapMode === 'dz') setTapMode(null);
            updatePoiPriceLines();
            renderPoiBar();
            if (ui.fullscreen) setFullscreen(true);
            S().showToast(`Dead Zone #${d.triggerId} applied & locked @ ${fmtNum(d.price, getDigits())}`);
          }
          return;
        }
        if (e.target.closest('#btn-mt-poi-cancel-draft')) {
          ui.poiDraft = null;
          if (ui.tapMode === 'poi') setTapMode(null);
          updatePoiPriceLines();
          renderPoiBar();
          if (ui.fullscreen) setFullscreen(true);
          return;
        }
        const confirmBtn = e.target.closest('#btn-mt-poi-confirm');
        if (confirmBtn && ui.poiDraft) {
          const d = ui.poiDraft;
          const tfSel = document.getElementById('mt-poi-tf');
          const useTf = tfSel ? String(tfSel.value || d.mssTf).toUpperCase() : d.mssTf;
          const rrInput = parseFloat((document.getElementById('mt-input-rr') || {}).value);
          const rr = Number.isFinite(rrInput) && rrInput > 0 ? rrInput : Number(ui.rrRatio || 2.0);
          const res = await sendManualCommand('ARM_MSS_TRIGGER', {
            symbol: d.symbol,
            direction: d.direction,
            poi_price: d.price,
            mss_timeframe: useTf,
            rr_ratio: rr,
            trigger_mode: d.triggerMode || 'POI_MSS',
          }, { btn: confirmBtn, busyLabel: d.triggerMode === 'DIRECT_MSS' ? 'Arming MSS…' : 'Arming POI…' });
          if (res && res.ok) {
            ui.poiDraft = null;
            if (ui.tapMode === 'poi') setTapMode(null);
            updatePoiPriceLines();
            renderPoiBar();
            if (ui.fullscreen) setFullscreen(true);
          }
          return;
        }
        if (e.target.closest('[data-mt-poi-lock-toggle]')) {
          togglePoiLock();
          return;
        }
        if (e.target.closest('[data-mt-poi-vis-toggle]')) {
          togglePoiVisible();
          return;
        }
        const resetSlBtn = e.target.closest('[data-mt-reset-auto-sl]');
        if (resetSlBtn) {
          const tid = Number(resetSlBtn.dataset.mtResetAutoSl || 0);
          if (tid > 0) {
            await sendManualCommand('UPDATE_MSS_TRIGGER', { id: tid, sl_price: 0 }, { btn: resetSlBtn, busyLabel: 'Resetting…' });
          }
          return;
        }
        const mmBtn = e.target.closest('[data-mt-manual-mss]');
        if (mmBtn) {
          const tid = Number(mmBtn.dataset.mtManualMss || 0);
          if (tid > 0) {
            await toggleTriggerManualMss(tid, mmBtn);
            if (ui.fullscreen) setFullscreen(true);
          }
          return;
        }
        const dzBtn = e.target.closest('[data-mt-dead-zone]');
        if (dzBtn) {
          const tid = Number(dzBtn.dataset.mtDeadZone || 0);
          if (tid > 0) {
            await toggleTriggerDeadZone(tid, dzBtn);
            if (ui.fullscreen) setFullscreen(true);
          }
          return;
        }
        const cancelBtn = e.target.closest('[data-mt-cancel-poi]');
        if (cancelBtn) {
          const tid = Number(cancelBtn.dataset.mtCancelPoi || 0);
          if (tid > 0) {
            await sendManualCommand('CANCEL_MSS_TRIGGER', { id: tid }, { btn: cancelBtn, busyLabel: 'Disarming…' });
            updatePoiPriceLines();
            renderPoiBar();
            if (ui.fullscreen) setFullscreen(true);
          }
        }
      });
    }

    // +/- step nudge buttons
    root.querySelectorAll('[data-nudge]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.nudge;
        const dir = Number(btn.dataset.dir || 1);
        const input = document.getElementById(target === 'entry' ? 'mt-input-entry' : 'mt-input-sl');
        const spec = (ui.snapshot && ui.snapshot.symbol_spec) || {};
        const digits = getDigits();
        const step = Math.max(Number(spec.point || 0.01) * 10, Number(spec.spread || 0) * 0.25);
        const cur = parseFloat(input.value);
        const base = Number.isFinite(cur) && cur > 0 ? cur : Number(ui.side === 'BUY' ? spec.ask : spec.bid) || 0;
        if (base > 0) {
          input.value = String(roundPx(base + dir * step, digits));
          if (target === 'sl') {
            ui.activeNCandle = null;
            highlightNCandleButtons();
          }
          recalcOrderPreview();
        }
      });
    });

    // RR preset buttons & live numeric inputs
    root.querySelectorAll('.mt-rr-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const val = parseFloat(btn.dataset.mtRr);
        ui.rrRatio = val;
        ui.rrOverridden = true;
        document.getElementById('mt-input-rr').value = String(val);
        syncRrButtons(val);
        recalcOrderPreview();
      });
    });
    ['mt-input-entry', 'mt-input-sl', 'mt-input-rr', 'mt-input-lot-override'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener('input', () => {
          if (id === 'mt-input-sl') {
            ui.activeNCandle = null;
            highlightNCandleButtons();
          } else if (id === 'mt-input-rr') {
            ui.rrOverridden = true;
            const v = parseFloat(el.value);
            if (Number.isFinite(v) && v > 0) {
              ui.rrRatio = v;
              syncRrButtons(v);
            }
          }
          recalcOrderPreview();
        });
      }
    });

    // Execute order button
    document.getElementById('btn-mt-execute').addEventListener('click', async () => {
      const calc = recalcOrderPreview();
      if (!calc || !calc.ready) {
        S().showToast((calc && calc.msg) || 'Order is not ready', true);
        return;
      }
      const btn = document.getElementById('btn-mt-execute');
      btn.disabled = true;
      const payload = {
        symbol: (ui.snapshot && ui.snapshot.active_symbol) || 'BTCUSDTm',
        order_type: calc.orderType,
        sl_price: calc.sl,
        rr_ratio: calc.rr,
        tp_price: calc.tp,
      };
      if (ui.orderMode === 'pending') payload.entry_price = calc.entry;
      if (calc.hasOverride) payload.lot_override = calc.lot;

      const res = await sendManualCommand('PLACE_ORDER', payload);
      if (res && res.ok) {
        document.getElementById('mt-input-sl').value = '';
        document.getElementById('mt-input-entry').value = '';
        document.getElementById('mt-input-lot-override').value = '';
        ui.activeNCandle = null;
        highlightNCandleButtons();
        clearPreviewLines();
      }
      recalcOrderPreview();
    });

    // EA v4.10 Position Trail Grid buttons
    document.getElementById('btn-mt-trail-be').addEventListener('click', async () => {
      const active = getActiveDeskTrade();
      if (!active || active.kind !== 'position') return;
      await sendManualCommand('MOVE_BREAKEVEN', { ticket: Number(active.item.ticket) });
    });
    document.getElementById('btn-mt-trail-1c').addEventListener('click', async () => {
      const active = getActiveDeskTrade();
      if (!active || active.kind !== 'position') return;
      await sendManualCommand('TRAIL_CANDLE', { ticket: Number(active.item.ticket), candle_count: 1 });
    });
    document.getElementById('btn-mt-trail-2c').addEventListener('click', async () => {
      const active = getActiveDeskTrade();
      if (!active || active.kind !== 'position') return;
      await sendManualCommand('TRAIL_CANDLE', { ticket: Number(active.item.ticket), candle_count: 2 });
    });
    document.getElementById('btn-mt-trail-tp').addEventListener('click', async () => {
      const active = getActiveDeskTrade();
      if (!active || active.kind !== 'position') return;
      await sendManualCommand('TRAIL_TP', { ticket: Number(active.item.ticket) });
    });
    document.getElementById('btn-mt-undo-trail').addEventListener('click', async () => {
      const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
      const undo = sum.undo_available;
      if (!undo || !undo.ticket) return;
      await sendManualCommand('UNDO_TRAIL', { ticket: Number(undo.ticket) });
    });
    document.getElementById('btn-mt-close-active').addEventListener('click', async () => {
      const active = getActiveDeskTrade();
      if (!active) return;
      const tk = Number(active.item.ticket);
      if (active.kind === 'position') {
        if (confirm(`Close Manual Desk position #${tk} (${active.item.symbol}) at market?`)) {
          await sendManualCommand('CLOSE_POSITION', { ticket: tk });
        }
      } else {
        if (confirm(`Cancel pending order #${tk} (${active.item.symbol})?`)) {
          await sendManualCommand('CANCEL_ORDER', { ticket: tk });
        }
      }
    });

    // Blotter & Analytics Dock tabs (open / equity / risk / drawdown / history / logs / profile)
    const blotterPanes = ['open', 'equity', 'risk', 'drawdown', 'history', 'logs', 'profile'];
    document.getElementById('mt-blotter-tabs').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-mt-blotter]');
      if (!btn) return;
      ui.blotterTab = btn.dataset.mtBlotter;
      document.querySelectorAll('.mt-blotter-tab').forEach((b) => {
        const act = b.dataset.mtBlotter === ui.blotterTab;
        b.className = act
          ? 'mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold bg-slate-900 text-white shrink-0'
          : 'mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold text-slate-600 hover:bg-slate-100 shrink-0';
      });
      blotterPanes.forEach((p) => {
        const el = document.getElementById(`mt-blotter-${p}`);
        if (el) el.classList.toggle('hidden', ui.blotterTab !== p);
      });
    });

    // Open positions & pending orders action buttons in Blotter (both Manual Trade & Manual Analytics)
    const handleBlotterActionClick = async (e) => {
      const snapOpenBtn = e.target.closest('[data-mt-snap-open]');
      if (snapOpenBtn) {
        const idx = Number(snapOpenBtn.dataset.mtSnapOpen);
        const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
        const p = (Array.isArray(sum.open_positions) ? sum.open_positions : [])[idx];
        if (p && LTC().openTradeSnapshotModal) {
          const mssTf = (ui.snapshot && ui.snapshot.panes && ui.snapshot.panes.mss && ui.snapshot.panes.mss.timeframe)
            || (ui.snapshot && ui.snapshot.timeframes && ui.snapshot.timeframes.mss)
            || 'M1';
          LTC().openTradeSnapshotModal({
            source: 'manual',
            ticket: p.ticket,
            symbol: p.symbol,
            side: p.direction,
            lot: p.lot,
            entry_price: p.entry_price,
            sl_price: p.sl,
            tp_price: p.tp,
            pnl: p.floating_pnl,
            open_risk_usd: p.open_risk_usd ?? null,
            open_time_unix: p.open_time_unix || null,
            reason: p.reason || p.comment || null,
            status: 'OPEN',
            timeframe: mssTf,
          });
        }
        return;
      }

      const snapHistBtn = e.target.closest('[data-mt-snap-hist]');
      if (snapHistBtn) {
        const idx = Number(snapHistBtn.dataset.mtSnapHist);
        const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
        const tr = (Array.isArray(sum.recent_trades) ? sum.recent_trades : [])[idx];
        if (tr && LTC().openTradeSnapshotModal) {
          const mssTf = (ui.snapshot && ui.snapshot.panes && ui.snapshot.panes.mss && ui.snapshot.panes.mss.timeframe)
            || (ui.snapshot && ui.snapshot.timeframes && ui.snapshot.timeframes.mss)
            || 'M1';
          LTC().openTradeSnapshotModal({
            source: 'manual',
            ticket: tr.deal_ticket || tr.position_ticket || 0,
            position_ticket: tr.position_ticket || 0,
            symbol: tr.symbol,
            side: tr.direction,
            lot: tr.lot,
            entry_price: tr.entry_price,
            sl_price: tr.sl_price ?? tr.sl ?? null,
            tp_price: tr.tp_price ?? tr.tp ?? null,
            close_price: tr.exit_price,
            pnl: tr.pnl,
            open_time_unix: tr.open_time_unix || null,
            close_time_unix: tr.closed_at_unix || null,
            open_time: tr.opened_at || null,
            close_time: tr.closed_at || null,
            reason: tr.reason || tr.comment || null,
            status: 'CLOSED',
            timeframe: mssTf,
          });
        }
        return;
      }

      const viewBtn = e.target.closest('[data-mt-view-sym]');
      if (viewBtn) {
        const sym = String(viewBtn.dataset.mtViewSym || '').trim();
        const tk = Number(viewBtn.dataset.mtViewTicket || 0);
        if (tk > 0) ui.selectedTicket = tk;
        const ws = document.getElementById('mt-workspace-card');
        if (ws) ws.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const curSym = (ui.pendingSwitch && ui.pendingSwitch.symbol) || (ui.snapshot && ui.snapshot.active_symbol) || '';
        const curMode = (ui.pendingSwitch && ui.pendingSwitch.mode) || (ui.snapshot && ui.snapshot.active_mode) || 'intraday';
        if (sym && sym.toUpperCase() !== String(curSym).toUpperCase()) {
          await triggerActiveSwitch(sym, curMode, true);
        } else {
          renderTrailPanel();
          updatePositionPriceLines();
          if (ui.primaryHandle && ui.primaryHandle.chart) {
            if (typeof ui.primaryHandle.resetView === 'function') ui.primaryHandle.resetView();
            else ui.primaryHandle.chart.timeScale().scrollToRealTime();
            ui.primaryHandle.requestRepaint();
          }
          if (sym) S().showToast(`Viewing ${sym}${tk > 0 ? ' · #' + tk : ''}`);
        }
        return;
      }
      if (e.target.closest('[data-mt-poi-lock-toggle]') && !e.target.closest('#mt-poi-bar')) {
        togglePoiLock();
        return;
      }
      if (e.target.closest('[data-mt-poi-vis-toggle]') && !e.target.closest('#mt-poi-bar')) {
        togglePoiVisible();
        return;
      }
      const resetSlPoi = e.target.closest('[data-mt-reset-auto-sl]');
      if (resetSlPoi && !e.target.closest('#mt-poi-bar')) {
        const tid = Number(resetSlPoi.dataset.mtResetAutoSl || 0);
        if (tid > 0) {
          await sendManualCommand('UPDATE_MSS_TRIGGER', { id: tid, sl_price: 0 }, { btn: resetSlPoi, busyLabel: 'Resetting…' });
        }
        return;
      }
      const mmPoi = e.target.closest('[data-mt-manual-mss]');
      if (mmPoi && !e.target.closest('#mt-poi-bar')) {
        const tid = Number(mmPoi.dataset.mtManualMss || 0);
        if (tid > 0) {
          await toggleTriggerManualMss(tid, mmPoi);
        }
        return;
      }
      const dzPoi = e.target.closest('[data-mt-dead-zone]');
      if (dzPoi && !e.target.closest('#mt-poi-bar')) {
        const tid = Number(dzPoi.dataset.mtDeadZone || 0);
        if (tid > 0) {
          await toggleTriggerDeadZone(tid, dzPoi);
        }
        return;
      }
      const cancelPoi = e.target.closest('[data-mt-cancel-poi]');
      if (cancelPoi && !e.target.closest('#mt-poi-bar')) {
        const tid = Number(cancelPoi.dataset.mtCancelPoi || 0);
        if (tid > 0) {
          await sendManualCommand('CANCEL_MSS_TRIGGER', { id: tid }, { btn: cancelPoi, busyLabel: 'Disarming…' });
          updatePoiPriceLines();
          renderPoiBar();
        }
        return;
      }
      const beBtn = e.target.closest('[data-mt-be]');
      if (beBtn && !beBtn.disabled) {
        await sendManualCommand('MOVE_BREAKEVEN', { ticket: Number(beBtn.dataset.mtBe) }, { btn: beBtn, busyLabel: 'BE…' });
        return;
      }
      const closeBtn = e.target.closest('[data-mt-close-pos]');
      if (closeBtn) {
        const tk = Number(closeBtn.dataset.mtClosePos);
        if (confirm(`Close Manual Desk position #${tk} at market?`)) {
          await sendManualCommand('CLOSE_POSITION', { ticket: tk }, { btn: closeBtn, busyLabel: 'Closing…' });
        }
        return;
      }
      const cancelBtn = e.target.closest('[data-mt-cancel-ord]');
      if (cancelBtn) {
        const tk = Number(cancelBtn.dataset.mtCancelOrd);
        if (confirm(`Cancel pending order #${tk}?`)) {
          await sendManualCommand('CANCEL_ORDER', { ticket: tk }, { btn: cancelBtn, busyLabel: 'Canceling…' });
        }
        return;
      }
      const editPos = e.target.closest('[data-mt-edit-pos]');
      if (editPos) {
        openModifyModal(Number(editPos.dataset.mtEditPos), false, editPos.dataset.sym, '', editPos.dataset.sl, editPos.dataset.tp);
        return;
      }
      const editPend = e.target.closest('[data-mt-edit-pend]');
      if (editPend) {
        openModifyModal(Number(editPend.dataset.mtEditPend), true, editPend.dataset.sym, editPend.dataset.entry, editPend.dataset.sl, editPend.dataset.tp);
      }
    };
    root.addEventListener('click', handleBlotterActionClick);
    const analyticsRoot = document.getElementById('tab-manual-analytics');
    if (analyticsRoot) analyticsRoot.addEventListener('click', handleBlotterActionClick);

    // Quick Edit Risk, Reset Risk Cycle & Reset Daily Safeguard actions
    const runQuickReset = async (resetCycle, resetDaily) => {
      const openList = (ui.snapshot && ui.snapshot.desk_summary && ui.snapshot.desk_summary.open_positions) || [];
      if (resetCycle && openList.length > 0) {
        S().showToast(`Close all ${openList.length} open position(s) before resetting Risk Cycle!`, true);
        return;
      }
      const label = resetCycle && resetDaily
        ? 'Reset BOTH Risk Cycle & Daily Drawdown counters?'
        : resetCycle
          ? 'Reset Risk Management Cycle back to Allocated Capital ($0 realized PnL, Cycle #1)?'
          : 'Reset Daily Drawdown Safeguard counters (0 trades, 0 losses, un-pause today)?';
      if (!confirm(label)) return;
      document.getElementById('modal-mt-config').classList.add('hidden');
      await sendManualCommand('CONFIGURE_DESK', {
        reset_cycle: Boolean(resetCycle),
        reset_daily_safeguard: Boolean(resetDaily),
      });
    };

    const btnRiskEdit = document.getElementById('btn-mt-risk-edit');
    if (btnRiskEdit) btnRiskEdit.addEventListener('click', openConfigModal);
    const btnMtDecRestart = document.getElementById('btn-mt-decision-restart');
    if (btnMtDecRestart) {
      btnMtDecRestart.addEventListener('click', async () => {
        const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
        const openN = Array.isArray(sum.open_positions) ? sum.open_positions.length : 0;
        if (openN > 0) {
          S().showToast(`Close all ${openN} open position(s) before starting a new cycle!`, true);
          return;
        }
        const newCap = parseFloat(document.getElementById('mt-decision-cap')?.value || '0');
        const oldCap = Number(sum.allocated_capital || 200);
        const freeAvail = Number(ui.freePoolUsd || 0);
        const isTarget = String(sum.halt_reason || '').toUpperCase().includes('TARGET');
        if (!Number.isFinite(newCap) || newCap <= 0) {
          S().showToast('Enter a valid positive capital amount', true);
          return;
        }
        const maxAllowed = isTarget ? (oldCap + freeAvail) : freeAvail;
        if (newCap > maxAllowed + 0.01) {
          S().showToast(`Insufficient Free Pool (Max allowed: ${fmtUsd(maxAllowed)})`, true);
          return;
        }
        btnMtDecRestart.disabled = true;
        try {
          await sendManualCommand('CONFIGURE_DESK', {
            allocated_capital: newCap,
            reset_cycle: true,
            reset_daily_safeguard: true,
          });
          ui.freePoolFetched = false;
        } finally {
          btnMtDecRestart.disabled = false;
        }
      });
    }
    const btnResetCycle = document.getElementById('btn-mt-reset-cycle');
    if (btnResetCycle) btnResetCycle.addEventListener('click', () => runQuickReset(true, false));
    const btnResetDaily = document.getElementById('btn-mt-reset-daily');
    if (btnResetDaily) btnResetDaily.addEventListener('click', () => runQuickReset(false, true));
    const btnModalResetCycle = document.getElementById('btn-mt-modal-reset-cycle');
    if (btnModalResetCycle) btnModalResetCycle.addEventListener('click', () => runQuickReset(true, false));
    const btnModalResetDd = document.getElementById('btn-mt-modal-reset-dd');
    if (btnModalResetDd) btnModalResetDd.addEventListener('click', () => runQuickReset(false, true));

    // Auto-Scale 4-Step Ladders from Capital / Target / Floor
    const btnAutoScale = document.getElementById('btn-mt-cfg-autoscale');
    if (btnAutoScale) {
      btnAutoScale.addEventListener('click', () => {
        const cap = parseFloat(document.getElementById('mt-cfg-capital').value);
        const tgt = parseFloat(document.getElementById('mt-cfg-target').value);
        const flr = parseFloat(document.getElementById('mt-cfg-floor').value);
        if (!Number.isFinite(cap) || cap <= 0) {
          S().showToast('Enter a valid positive Allocated Capital first', true);
          return;
        }
        const safeTgt = Number.isFinite(tgt) && tgt > cap ? tgt : Number((cap * 2).toFixed(2));
        const safeFlr = Number.isFinite(flr) && flr >= 0 && flr < cap ? flr : 0;
        document.getElementById('mt-cfg-target').value = safeTgt;
        document.getElementById('mt-cfg-floor').value = safeFlr;
        const scaled = buildAutoScaledLadders(cap, safeTgt, safeFlr);
        renderConfigLadders(scaled.profit_tiers, scaled.dd_tiers);
        S().showToast('4-Step Profit & Drawdown ladders auto-scaled');
      });
    }

    // Auto-update Cushion cell when user edits Min or Max inside either ladder table
    ['mt-cfg-profit-tbody', 'mt-cfg-dd-tbody'].forEach((tbodyId) => {
      const tb = document.getElementById(tbodyId);
      if (!tb) return;
      tb.addEventListener('input', (e) => {
        const inp = e.target.closest('input[data-field]');
        if (!inp) return;
        const f = inp.dataset.field;
        if (f !== 'min' && f !== 'max') return;
        const tr = inp.closest('tr');
        if (!tr) return;
        const mn = parseFloat((tr.querySelector('[data-field="min"]') || {}).value);
        const mx = parseFloat((tr.querySelector('[data-field="max"]') || {}).value);
        const cInp = tr.querySelector('[data-field="cushion"]');
        if (cInp && Number.isFinite(mn) && Number.isFinite(mx)) {
          cInp.value = tbodyId === 'mt-cfg-profit-tbody'
            ? Number((mx - mn).toFixed(2))
            : Number((-(mx - mn)).toFixed(2));
        }
      });
    });

    const btnIndDef = document.getElementById('btn-mt-cfg-ind-defaults');
    if (btnIndDef) {
      btnIndDef.addEventListener('click', () => {
        const defs = {
          'mt-cfg-st-period': 10, 'mt-cfg-st-mult': 3.0,
          'mt-cfg-rsi-period': 14, 'mt-cfg-rsi-low': 40, 'mt-cfg-rsi-high': 60,
          'mt-cfg-macd-fast': 12, 'mt-cfg-macd-slow': 26, 'mt-cfg-macd-sig': 9,
          'mt-cfg-adx-period': 14, 'mt-cfg-adx-lvl': 25,
        };
        Object.entries(defs).forEach(([id, v]) => {
          const el = document.getElementById(id);
          if (el) el.value = String(v);
        });
      });
    }

    // Save Desk Config form (full independent 4-step ladders + daily safeguard + indicator settings + optional resets)
    document.getElementById('form-mt-config').addEventListener('submit', async (e) => {
      e.preventDefault();
      const cap = parseFloat(document.getElementById('mt-cfg-capital').value);
      const target = parseFloat(document.getElementById('mt-cfg-target').value);
      const floor = parseFloat(document.getElementById('mt-cfg-floor').value);
      const rr = parseFloat(document.getElementById('mt-cfg-rr').value);
      const maxTrades = parseInt(document.getElementById('mt-cfg-max-trades').value, 10) || 6;
      const maxLosses = parseInt(document.getElementById('mt-cfg-max-losses').value, 10) || 4;
      const minWrTrades = parseInt(document.getElementById('mt-cfg-min-wr-trades').value, 10) || 5;
      const minWrPct = parseFloat((document.getElementById('mt-cfg-min-wr-pct') || {}).value);
      const resetHr = parseInt((document.getElementById('mt-cfg-reset-hr') || {}).value, 10);

      if (!Number.isFinite(cap) || cap <= 0) {
        S().showToast('Allocated Capital must be > 0', true);
        return;
      }
      if (!Number.isFinite(target) || target <= cap) {
        S().showToast('Profit Target must be strictly greater than Allocated Capital', true);
        return;
      }
      if (!Number.isFinite(floor) || floor < 0 || floor >= cap) {
        S().showToast('Terminal Floor must be >= 0 and strictly less than Allocated Capital', true);
        return;
      }

      const { profit_tiers, dd_tiers } = readConfigLadders();
      for (const t of profit_tiers) {
        if (!Number.isFinite(t.min) || !Number.isFinite(t.max) || !Number.isFinite(t.risk) || t.max <= t.min || t.risk <= 0) {
          S().showToast(`Invalid Profit Step #${t.step}: require Max > Min and Risk > 0`, true);
          return;
        }
      }
      for (const t of dd_tiers) {
        if (!Number.isFinite(t.min) || !Number.isFinite(t.max) || !Number.isFinite(t.risk) || t.max <= t.min || t.risk <= 0) {
          S().showToast(`Invalid Drawdown Step #${t.step}: require Max > Min and Risk > 0`, true);
          return;
        }
      }

      const payload = {
        allocated_capital: cap,
        default_rr: rr,
        reset_cycle: Boolean((document.getElementById('mt-cfg-reset-cycle') || {}).checked),
        reset_daily_safeguard: Boolean((document.getElementById('mt-cfg-reset-dd') || {}).checked),
        risk_model_id: document.getElementById('mt-cfg-rm-id').value,
        risk_config: {
          allocated_capital: cap,
          profit_target: target,
          terminal_floor: floor,
          max_open_trades: maxTrades,
          rr_ratio: rr,
          profit_tiers,
          dd_tiers,
        },
        daily_drawdown_id: document.getElementById('mt-cfg-dd-id').value,
        daily_drawdown_config: {
          max_trades_daily: maxTrades,
          max_daily_losses: maxLosses,
          min_trades_for_win_rate: minWrTrades,
          min_win_rate_pct: Number.isFinite(minWrPct) ? minWrPct : 40,
          reset_hour_bdt: Number.isFinite(resetHr) && resetHr >= 0 && resetHr <= 23 ? resetHr : 3,
        },
        position_sizer_id: document.getElementById('mt-cfg-sz-id').value,
        position_sizer_config: {
          risk_tolerance: parseFloat(document.getElementById('mt-cfg-tol').value),
        },
      };
      // Save Chart Indicator Settings locally & re-render immediately
      const readInt = (id, fb, minV, maxV) => {
        const v = parseInt((document.getElementById(id) || {}).value, 10);
        return Number.isFinite(v) ? Math.max(minV, Math.min(maxV, v)) : fb;
      };
      const readFlt = (id, fb, minV, maxV) => {
        const v = parseFloat((document.getElementById(id) || {}).value);
        return Number.isFinite(v) ? Math.max(minV, Math.min(maxV, v)) : fb;
      };
      const rsiLo = readInt('mt-cfg-rsi-low', 40, 5, 49);
      const rsiHi = Math.max(rsiLo + 2, readInt('mt-cfg-rsi-high', 60, 51, 95));
      const mFast = readInt('mt-cfg-macd-fast', 12, 2, 100);
      const mSlow = Math.max(mFast + 1, readInt('mt-cfg-macd-slow', 26, 3, 200));
      ui.indCfg = {
        stPeriod: readInt('mt-cfg-st-period', 10, 2, 100),
        stMult: readFlt('mt-cfg-st-mult', 3.0, 0.5, 20),
        rsiPeriod: readInt('mt-cfg-rsi-period', 14, 2, 100),
        rsiLow: rsiLo,
        rsiHigh: rsiHi,
        macdFast: mFast,
        macdSlow: mSlow,
        macdSig: readInt('mt-cfg-macd-sig', 9, 2, 100),
        adxPeriod: readInt('mt-cfg-adx-period', 14, 2, 100),
        adxLevel: readInt('mt-cfg-adx-lvl', 25, 5, 80),
      };
      try { localStorage.setItem('quant_mt_ind_cfg_v1', JSON.stringify(ui.indCfg)); } catch (_) {}

      document.getElementById('modal-mt-config').classList.add('hidden');
      if (Number.isFinite(rr) && rr > 0) {
        syncDefaultRr(rr, true);
        recalcOrderPreview();
      }
      renderCharts();
      await sendManualCommand('CONFIGURE_DESK', payload);
    });

    // Modify SL/TP form
    document.getElementById('form-mt-modify').addEventListener('submit', async (e) => {
      e.preventDefault();
      const ticket = parseInt(document.getElementById('mt-mod-ticket').value, 10);
      const isPend = document.getElementById('mt-mod-is-pending').value === '1';
      const sl = parseFloat(document.getElementById('mt-mod-sl').value);
      const tpRaw = parseFloat(document.getElementById('mt-mod-tp').value);
      const entryRaw = parseFloat(document.getElementById('mt-mod-entry').value);

      const payload = { ticket, sl_price: sl };
      if (Number.isFinite(tpRaw) && tpRaw >= 0) payload.tp_price = tpRaw;
      if (isPend && Number.isFinite(entryRaw) && entryRaw > 0) payload.entry_price = entryRaw;

      document.getElementById('modal-mt-modify').classList.add('hidden');
      await sendManualCommand('MODIFY_SL_TP', payload);
    });

    // Keyboard Escape exits fullscreen
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && ui.fullscreen) setFullscreen(false);
    });

    // Resize & orientationchange handler
    const handleViewportResize = () => {
      if (!ui.open) return;
      if (ui.primaryHandle && ui.primaryHandle.container && ui.primaryHandle.container.clientWidth > 50) {
        ui.primaryHandle.chart.applyOptions({
          width: ui.primaryHandle.container.clientWidth,
          height: ui.primaryHandle.container.clientHeight || 400,
        });
        ui.primaryHandle.requestRepaint();
      }
      if (ui.snapshot) {
        renderDesktopSideRail(ui.snapshot, {
          showMs: ui.filters.showMs,
          showHhLl: ui.filters.showHhLl,
          showInternalMs: ui.filters.showInternalMs,
          showInternalHhLl: ui.filters.showInternalHhLl,
          showMssFvg: ui.filters.showMssFvg,
          showBsl: ui.filters.showBsl,
          showSsl: ui.filters.showSsl,
          showStrat: false,
          showD1: ui.filters.showBias,
        }, false);
      }
    };
    window.addEventListener('resize', handleViewportResize);
    window.addEventListener('orientationchange', () => setTimeout(handleViewportResize, 180));

    // Trigger Radar navigation & actions
    const openRadarBtn = document.getElementById('btn-mt-open-radar');
    if (openRadarBtn) {
      openRadarBtn.addEventListener('click', () => {
        const navBtn = document.querySelector('[data-tab="trigger-radar"]');
        if (navBtn) navBtn.click();
      });
    }
    const radarGoDesk = document.getElementById('btn-tr-radar-go-desk');
    if (radarGoDesk) {
      radarGoDesk.addEventListener('click', () => {
        const navBtn = document.querySelector('[data-tab="manual-trade"]');
        if (navBtn) navBtn.click();
      });
    }
    const radarRefresh = document.getElementById('btn-tr-radar-refresh');
    if (radarRefresh) {
      radarRefresh.addEventListener('click', () => fetchSnapshot());
    }
    const radarHistToggle = document.getElementById('btn-tr-toggle-history');
    if (radarHistToggle) {
      radarHistToggle.addEventListener('click', () => {
        ui.radarHistoryOpen = !ui.radarHistoryOpen;
        renderTriggerRadar();
      });
    }
    const radarTab = document.getElementById('tab-trigger-radar');
    if (radarTab) {
      radarTab.addEventListener('click', async (e) => {
        const dzBtn = e.target.closest('[data-tr-dead-zone]');
        if (dzBtn) {
          const tid = Number(dzBtn.dataset.trDeadZone || 0);
          if (tid > 0) {
            await toggleTriggerDeadZone(tid, dzBtn);
          }
          return;
        }
        const disarmBtn = e.target.closest('[data-tr-disarm]');
        if (disarmBtn) {
          const tid = Number(disarmBtn.dataset.trDisarm || 0);
          if (tid > 0) {
            await sendManualCommand('CANCEL_MSS_TRIGGER', { id: tid }, { btn: disarmBtn, busyLabel: 'Disarming…' });
          }
          return;
        }
        const openSymBtn = e.target.closest('[data-tr-open-sym]');
        if (openSymBtn) {
          const sym = String(openSymBtn.dataset.trOpenSym || '').trim();
          const navBtn = document.querySelector('[data-tab="manual-trade"]');
          if (navBtn) navBtn.click();
          if (sym && String((ui.snapshot && ui.snapshot.active_symbol) || '').toUpperCase() !== sym.toUpperCase()) {
            await triggerActiveSwitch(sym, (ui.snapshot && ui.snapshot.active_mode) || 'intraday', true);
          }
        }
      });
    }
  }

  window.ManualTradeUI = {
    onOpen() {
      ui.open = true;
      ui.focusedRole = 'main';
      bindEvents();
      renderTfTabs();
      if (!ui.snapshot) {
        setChartLoader(true, 'Connecting to MT5 Manual Desk…', 'Loading live bars & market structure');
      } else {
        renderCharts();
      }
      fetchSnapshot();
    },
    onLeave() {
      ui.open = false;
      setTapMode(null);
      if (ui.fullscreen) setFullscreen(false);
    },
    onRadarOpen() {
      ui.radarOpen = true;
      bindEvents();
      renderTriggerRadar();
      fetchSnapshot();
    },
    onRadarLeave() {
      ui.radarOpen = false;
    },
    onTick() {
      if ((ui.open || ui.radarOpen) && !ui.drag) fetchSnapshot();
    },
    async openSymbol(rawSym) {
      const clean = String(rawSym || '').trim().toUpperCase();
      if (window.QuantShared && typeof window.QuantShared.switchToTab === 'function') {
        window.QuantShared.switchToTab('manual-trade');
      } else {
        const navBtn = document.querySelector('[data-tab="manual-trade"]');
        if (navBtn) navBtn.click();
      }
      if (!clean) return;
      const snap = ui.snapshot || {};
      const wl = Array.isArray(snap.watchlist) ? snap.watchlist : [];
      const baseOf = (s) => {
        const u = String(s || '').trim().toUpperCase();
        return (u.length > 4 && (u.endsWith('M') || u.endsWith('C'))) ? u.slice(0, -1) : u;
      };
      const cleanBase = baseOf(clean);
      const matched =
        wl.find((w) => String(w).toUpperCase() === clean) ||
        wl.find((w) => baseOf(w) === cleanBase) ||
        wl.find((w) => baseOf(w).startsWith(cleanBase) || cleanBase.startsWith(baseOf(w))) ||
        clean;
      const curSym = String(snap.active_symbol || '').toUpperCase();
      if (String(matched).toUpperCase() !== curSym) {
        await triggerActiveSwitch(matched, snap.active_mode || 'intraday', true);
      }
    },
    _debugState: () => ui,
  };
})();
