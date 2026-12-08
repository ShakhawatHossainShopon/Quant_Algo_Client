(function () {
  'use strict';

  const ui = {
    open: false,
    loading: false,
    apiData: null,        // Full response data from GET /api/manual-trade/snapshot
    snapshot: null,       // manual_desk_live object
    focusedRole: 'main',  // 'main' | 'mss' | 'htf' | 'bias'
    optimisticMode: null,
    optimisticSymbol: null,
    blotterTab: 'open',   // 'open' | 'pending' | 'history'

    // Order ticket state
    orderMode: 'instant', // 'instant' | 'pending'
    pendingKind: 'LIMIT', // 'LIMIT' | 'STOP'
    side: 'BUY',          // 'BUY' | 'SELL'
    rrRatio: 2.0,
    tapMode: null,        // null | 'sl' | 'entry'

    // Chart handles
    primaryHandle: null,
    sideHandles: {},
    sideOrderKey: '',
    lastChartKey: '',
    previewLines: { entry: null, sl: null, tp: null },
    filters: { showMs: true, showLiq: true, showBias: true },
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

  // ---------- API Fetch & Command Queue Polling ----------
  async function fetchSnapshot() {
    if (ui.loading || !S().api) return;
    ui.loading = true;
    try {
      const res = await S().api('/manual-trade/snapshot');
      if (res && res.success && res.data) {
        ui.apiData = res.data;
        ui.snapshot = res.data.snapshot || null;
        if (ui.snapshot) {
          if (ui.optimisticMode && ui.snapshot.active_mode === ui.optimisticMode) {
            ui.optimisticMode = null;
          }
          if (ui.optimisticSymbol && String(ui.snapshot.active_symbol || '').toUpperCase() === ui.optimisticSymbol.toUpperCase()) {
            ui.optimisticSymbol = null;
          }
        }
        renderAll();
      }
    } catch (err) {
      console.error('ManualTrade snapshot fetch error:', err);
    } finally {
      ui.loading = false;
    }
  }

  async function sendManualCommand(action, payload, opts = {}) {
    const statusEl = document.getElementById('mt-last-cmd-status');
    try {
      if (statusEl) statusEl.textContent = `Sending ${action}…`;
      const res = await S().api('/manual-trade/command', {
        method: 'POST',
        body: { action, payload: payload || {} },
      });
      const cmd = res.data && res.data.command;
      if (opts.toastQueued !== false) {
        S().showToast(res.message || `Queued ${action}`);
      }
      if (cmd && cmd.id) {
        return await pollCommandResult(cmd.id, action);
      }
      return { ok: true, command: cmd };
    } catch (err) {
      if (statusEl) statusEl.textContent = `Error: ${err.message}`;
      S().showToast(err.message || `${action} failed`, true);
      return { ok: false, error: err.message };
    }
  }

  async function pollCommandResult(cmdId, action) {
    const statusEl = document.getElementById('mt-last-cmd-status');
    for (let i = 0; i < 12; i++) {
      await new Promise((r) => setTimeout(r, 1500));
      try {
        const res = await S().api(`/manual-trade/command?id=${cmdId}`);
        const cmd = res && res.data && res.data.command;
        if (cmd && cmd.status && cmd.status !== 'PENDING') {
          const isOk = cmd.status === 'DONE';
          if (statusEl) statusEl.textContent = `${action}: ${cmd.status} — ${cmd.message || ''}`;
          S().showToast(cmd.message || `${action} ${cmd.status}`, !isOk);
          await fetchSnapshot();
          return { ok: isOk, command: cmd };
        }
      } catch (_) {}
    }
    if (statusEl) statusEl.textContent = `${action} queued (#${cmdId}) — awaiting VPS sync`;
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
      accPill.className = `pill text-[10px] ${accMode === 'REAL' ? 'pill-rose' : accMode === 'DEMO' ? 'pill-emerald' : 'pill-neutral'}`;
    }

    const vpsSt = String(d.vps_status || 'OFFLINE').toUpperCase();
    const vpsPill = document.getElementById('mt-vps-state-pill');
    if (vpsPill) {
      vpsPill.textContent = vpsSt === 'ONLINE' ? 'VPS Online' : `VPS ${vpsSt}`;
      vpsPill.className = `pill text-[10px] ${vpsSt === 'ONLINE' ? 'pill-emerald' : 'pill-amber'}`;
    }

    const alloc = sum.allocated_capital ?? null;
    const valEq = sum.valuation_equity ?? null;
    const netPnl = (Number(sum.realized_pnl || 0) + Number(sum.floating_pnl || 0));

    const elAlloc = document.getElementById('mt-kpi-alloc');
    const elNet = document.getElementById('mt-kpi-netpnl');
    if (elAlloc) elAlloc.textContent = alloc !== null ? `${fmtUsd(alloc)} / ${fmtUsd(valEq)}` : 'Waiting for VPS…';
    if (elNet) {
      elNet.textContent = alloc !== null ? `Net: ${fmtSignedUsd(netPnl)}` : 'No snapshot yet';
      elNet.className = `text-[10px] font-mono mt-0.5 ${netPnl > 0 ? 'text-emerald-600 font-bold' : netPnl < 0 ? 'text-rose-600 font-bold' : 'text-slate-500'}`;
    }

    const elTier = document.getElementById('mt-kpi-tier');
    const elCycle = document.getElementById('mt-kpi-cycle');
    if (elTier) elTier.textContent = sum.current_tier || '—';
    if (elCycle) elCycle.textContent = sum.cycle_number ? `Cycle #${sum.cycle_number} · 1:${sum.default_rr || 2}` : '—';

    const elRisk = document.getElementById('mt-kpi-risk');
    const elBand = document.getElementById('mt-kpi-band');
    const band = Array.isArray(sum.next_risk_band) ? sum.next_risk_band : null;
    if (elRisk) elRisk.textContent = sum.next_trade_risk !== undefined ? fmtUsd(sum.next_trade_risk) : '—';
    if (elBand) elBand.textContent = band ? `Band: ${fmtUsd(band[0])}–${fmtUsd(band[1])}` : 'Band: —';

    const elSg = document.getElementById('mt-kpi-safeguard');
    const elSgSub = document.getElementById('mt-kpi-safeguard-sub');
    if (elSg) {
      const okSg = sg.allowed !== false;
      elSg.textContent = sg.max_trades_daily ? `${sg.trades_today || 0}/${sg.max_trades_daily}T · ${sg.losses_today || 0}/${sg.max_daily_losses}L` : '—';
      elSg.className = `text-xs sm:text-[13px] font-extrabold font-mono mt-0.5 ${okSg ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (elSgSub) elSgSub.textContent = sg.allowed === false ? `PAUSED: ${sg.reason || 'LIMIT'}` : `Allowed · WR ${sg.win_rate_pct ?? 0}%`;

    const elOpen = document.getElementById('mt-kpi-open');
    const elFloat = document.getElementById('mt-kpi-float');
    const openCnt = Number(sum.open_trades_count || 0);
    const pendCnt = Number(sum.pending_orders_count || 0);
    const flt = Number(sum.floating_pnl || 0);
    if (elOpen) elOpen.textContent = `${openCnt} / ${pendCnt}`;
    if (elFloat) {
      elFloat.textContent = `Float: ${fmtSignedUsd(flt)}`;
      elFloat.className = `text-[10px] font-mono mt-0.5 ${flt > 0 ? 'text-emerald-600 font-bold' : flt < 0 ? 'text-rose-600 font-bold' : 'text-slate-500'}`;
    }

    const liveBal = sum.live_balance_usd ?? d.live_balance_usd ?? null;
    const freePool = sum.available_pool_usd ?? (liveBal !== null ? Math.max(0, liveBal - Number(d.active_algo_valuation || 0) - Number(sum.cycle_balance || 0)) : null);
    const elPool = document.getElementById('mt-kpi-pool');
    const elPoolSub = document.getElementById('mt-kpi-pool-sub');
    if (elPool) elPool.textContent = freePool !== null ? fmtUsd(freePool) : '—';
    if (elPoolSub) elPoolSub.textContent = liveBal !== null ? `Live MT5: ${fmtUsd(liveBal)}` : 'Live Bal: —';
  }

  function renderWatchlistAndMode() {
    const esc = S().esc || ((x) => String(x ?? ''));
    const snap = ui.snapshot || {};
    const wl = Array.isArray(snap.watchlist) && snap.watchlist.length ? snap.watchlist : ['BTCUSDTm', 'XAUUSDm'];
    const activeSym = ui.optimisticSymbol || snap.active_symbol || wl[0];
    const activeMode = ui.optimisticMode || snap.active_mode || 'scalp';

    const wlBar = document.getElementById('mt-watchlist-bar');
    if (wlBar) {
      wlBar.innerHTML = wl
        .map((sym) => {
          const isAct = String(sym).toUpperCase() === String(activeSym).toUpperCase();
          return `
            <div class="inline-flex items-center rounded-xl border ${isAct ? 'border-indigo-500 bg-indigo-600 text-white shadow-xs' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'} shrink-0 transition">
              <button type="button" data-mt-select-sym="${esc(sym)}" class="px-2.5 py-1.5 text-xs font-mono font-bold">${esc(sym)}</button>
              ${wl.length > 1 ? `<button type="button" data-mt-remove-sym="${esc(sym)}" title="Remove ${esc(sym)}" class="pr-2 pl-0.5 py-1 text-[10px] ${isAct ? 'text-indigo-200 hover:text-white' : 'text-slate-400 hover:text-rose-600'}">✕</button>` : ''}
            </div>`;
        })
        .join('');
    }

    document.querySelectorAll('.mt-mode-btn').forEach((btn) => {
      const m = btn.dataset.mtMode;
      const isAct = m === activeMode;
      btn.className = isAct
        ? 'mt-mode-btn px-2.5 py-1.5 rounded-lg text-left sm:text-center bg-slate-900 text-white shadow-xs transition'
        : 'mt-mode-btn px-2.5 py-1.5 rounded-lg text-left sm:text-center text-slate-600 hover:text-slate-900 hover:bg-white/70 transition';
    });

    const bs = snap.bias_state || {};
    const bias = String(bs.bias || 'NEUTRAL').toUpperCase();
    const biasEl = document.getElementById('mt-bias-badge');
    if (biasEl) {
      const cls = bias === 'BULLISH' ? 'pill-emerald' : bias === 'BEARISH' ? 'pill-rose' : 'pill-neutral';
      biasEl.className = `pill ${cls}`;
      biasEl.textContent = `${bs.bias_tf || 'D1'} Bias: ${bias}${bs.reason ? ' · ' + bs.reason : ''}`;
    }

    const digits = getDigits();
    const lvEl = document.getElementById('mt-bias-levels');
    if (lvEl) {
      const hiLbl = bs.prev_high_label || 'PDH';
      const loLbl = bs.prev_low_label || 'PDL';
      lvEl.textContent = `${hiLbl}: ${fmtNum(bs.prev_high, digits)} · ${loLbl}: ${fmtNum(bs.prev_low, digits)}`;
    }

    const spec = snap.symbol_spec;
    const qEl = document.getElementById('mt-quote-strip');
    if (qEl) {
      qEl.textContent = spec
        ? `Bid ${fmtNum(spec.bid, digits)} · Ask ${fmtNum(spec.ask, digits)} · Sp ${fmtNum(spec.spread, digits)}`
        : 'Waiting for MT5 tick…';
    }

    const askBtnEl = document.getElementById('mt-btn-ask-px');
    const bidBtnEl = document.getElementById('mt-btn-bid-px');
    if (askBtnEl) askBtnEl.textContent = spec ? fmtNum(spec.ask, digits) : '—';
    if (bidBtnEl) bidBtnEl.textContent = spec ? fmtNum(spec.bid, digits) : '—';

    const subEl = document.getElementById('mt-ticket-sym-sub');
    if (subEl) {
      subEl.textContent = spec
        ? `${spec.symbol} · Min ${spec.volume_min} / Step ${spec.volume_step} · Tick $${spec.tick_value}`
        : activeSym;
    }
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
        ? 'mt-tf-tab px-2 py-1.5 rounded-lg text-[11px] font-extrabold bg-indigo-600 text-white shadow-xs transition text-center'
        : 'mt-tf-tab px-2 py-1.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-slate-100 transition text-center';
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

  function updatePreviewPriceLines(calc) {
    clearPreviewLines();
    if (!ui.primaryHandle || !ui.primaryHandle.candleSeries || !calc) return;
    const cs = ui.primaryHandle.candleSeries;
    const d = getDigits();
    if (Number.isFinite(calc.entry) && calc.entry > 0) {
      ui.previewLines.entry = cs.createPriceLine({
        price: calc.entry,
        color: '#4f46e5',
        lineWidth: 2,
        lineStyle: ui.orderMode === 'pending' ? 2 : 0,
        axisLabelVisible: true,
        title: `${getActiveOrderType()} ${calc.entry.toFixed(d)}`,
      });
    }
    if (Number.isFinite(calc.sl) && calc.sl > 0) {
      ui.previewLines.sl = cs.createPriceLine({
        price: calc.sl,
        color: '#e11d48',
        lineWidth: 2,
        lineStyle: 2,
        axisLabelVisible: true,
        title: `SL ${calc.estRisk > 0 ? '(-$' + calc.estRisk.toFixed(2) + ')' : ''}`,
      });
    }
    if (Number.isFinite(calc.tp) && calc.tp > 0) {
      ui.previewLines.tp = cs.createPriceLine({
        price: calc.tp,
        color: '#059669',
        lineWidth: 2,
        lineStyle: 2,
        axisLabelVisible: true,
        title: `TP 1:${calc.rr.toFixed(1)} ${calc.estReward > 0 ? '(+$' + calc.estReward.toFixed(2) + ')' : ''}`,
      });
    }
  }

  function bindChartClick(handle) {
    if (!handle || !handle.chart || !handle.candleSeries || handle._mtClickBound) return;
    handle._mtClickBound = true;
    handle.chart.subscribeClick((param) => {
      if (!ui.tapMode || !param || !param.point) return;
      const price = handle.candleSeries.coordinateToPrice(param.point.y);
      if (price === null || price === undefined || !Number.isFinite(Number(price)) || Number(price) <= 0) return;
      const rounded = roundPx(price);
      if (ui.tapMode === 'sl') {
        const slEl = document.getElementById('mt-input-sl');
        if (slEl) slEl.value = String(rounded);
        S().showToast(`Stop-Loss set to ${rounded} from chart`);
      } else if (ui.tapMode === 'entry') {
        const enEl = document.getElementById('mt-input-entry');
        if (enEl) enEl.value = String(rounded);
        S().showToast(`Pending Entry set to ${rounded} from chart`);
      }
      setTapMode(null);
      recalcOrderPreview();
    });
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
      const h = container.clientHeight || (window.innerWidth >= 1024 ? 505 : 395);
      ui.primaryHandle = LTC().createChartHandle(container, h, 9, true);
      bindChartClick(ui.primaryHandle);
    }

    const filters = {
      showMs: ui.filters.showMs,
      showLiq: ui.filters.showLiq,
      showStrat: false,
      showD1: ui.filters.showBias,
    };

    const tfSec = Number(pane.timeframe_seconds || 300);
    const zones = LTC().buildZonesList(pane.candles, tfSec, pane.analysis_primitives || [], [], filters);
    const openPos = ((snap.desk_summary && snap.desk_summary.open_positions) || []).filter(
      (p) => String(p.symbol || '').toUpperCase() === String(snap.active_symbol || '').toUpperCase()
    );
    const closedTr = ((snap.desk_summary && snap.desk_summary.recent_trades) || []).filter(
      (t) => String(t.symbol || '').toUpperCase() === String(snap.active_symbol || '').toUpperCase()
    );
    const positions = LTC().buildPositionsList(pane.candles, tfSec, openPos, closedTr);

    LTC().updateChartPane(ui.primaryHandle, {
      candles: pane.candles,
      series: pane.series || [],
      zones,
      positions,
      biasLevels: snap.bias_state,
      showD1: ui.filters.showBias,
      digits,
      symbolChanged,
    });

    const lastBar = pane.candles[pane.candles.length - 1];
    const lblEl = document.getElementById('mt-primary-pane-label');
    const cntEl = document.getElementById('mt-primary-overlay-count');
    const pxEl = document.getElementById('mt-primary-last-px');
    if (lblEl) lblEl.textContent = `${snap.active_symbol} · ${role.toUpperCase()} (${pane.timeframe})`;
    if (cntEl) cntEl.textContent = `${zones.length} overlay${zones.length === 1 ? '' : 's'} · ${pane.candles.length} bars`;
    if (pxEl) pxEl.textContent = `Last ${fmtNum(lastBar.close, digits)}`;

    renderDesktopSideRail(snap, filters, symbolChanged);
    ui.lastChartKey = chartKey;

    // Re-apply live preview price lines after chart update
    recalcOrderPreview();
  }

  function renderDesktopSideRail(snap, filters, symbolChanged) {
    const rail = document.getElementById('mt-desktop-side-rail');
    if (!rail || window.innerWidth < 1024) return;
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
                  <span id="mt-side-ov-${r}" class="text-slate-500">0 overlays</span>
                </div>
                <span id="mt-side-px-${r}" class="font-bold text-slate-700">—</span>
              </button>
              <div id="mt-side-chart-${r}" class="w-full h-[142px]"></div>
            </div>`;
        })
        .join('');
      sideRoles.forEach((r) => {
        const el = document.getElementById(`mt-side-chart-${r}`);
        if (el) ui.sideHandles[r] = LTC().createChartHandle(el, 142, 6, false);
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
      const zones = LTC().buildZonesList(p.candles, tfSec, p.analysis_primitives || [], [], filters);
      const ovEl = document.getElementById(`mt-side-ov-${r}`);
      if (ovEl) ovEl.textContent = `${zones.length} overlay${zones.length === 1 ? '' : 's'}`;
      LTC().updateChartPane(h, {
        candles: p.candles,
        series: p.series || [],
        zones,
        positions: [],
        biasLevels: snap.bias_state,
        showD1: ui.filters.showBias && (r === 'bias' || r === 'htf'),
        digits,
        symbolChanged,
      });
    });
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
      return { ready: false, rr, msg: `Enter a valid ${orderType} entry price (or tap the chart).` };
    }
    if (!Number.isFinite(slInput) || slInput <= 0) {
      return { ready: false, entry, rr, msg: 'Tap the chart or enter Stop-Loss to calculate exact MT5 lot & TP.' };
    }
    const sl = roundPx(slInput, digits);

    if (isBuy && sl >= entry) {
      return { ready: false, entry, sl, rr, msg: `Invalid BUY SL: SL (${sl.toFixed(digits)}) must be strictly below Entry (${entry.toFixed(digits)}).` };
    }
    if (!isBuy && sl <= entry) {
      return { ready: false, entry, sl, rr, msg: `Invalid SELL SL: SL (${sl.toFixed(digits)}) must be strictly above Entry (${entry.toFixed(digits)}).` };
    }

    if (orderType === 'BUY_LIMIT' && entry >= ask) {
      return { ready: false, entry, sl, rr, msg: `BUY_LIMIT entry (${entry.toFixed(digits)}) must be below current Ask (${ask.toFixed(digits)}).` };
    }
    if (orderType === 'SELL_LIMIT' && entry <= bid) {
      return { ready: false, entry, sl, rr, msg: `SELL_LIMIT entry (${entry.toFixed(digits)}) must be above current Bid (${bid.toFixed(digits)}).` };
    }
    if (orderType === 'BUY_STOP' && entry <= ask) {
      return { ready: false, entry, sl, rr, msg: `BUY_STOP entry (${entry.toFixed(digits)}) must be above current Ask (${ask.toFixed(digits)}).` };
    }
    if (orderType === 'SELL_STOP' && entry >= bid) {
      return { ready: false, entry, sl, rr, msg: `SELL_STOP entry (${entry.toFixed(digits)}) must be below current Bid (${bid.toFixed(digits)}).` };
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
          sizerMsg = `Risk band not matched: closest valid lot ${lot} = ${fmtUsd(estRisk)} (need ${fmtUsd(minAllowed)}–${fmtUsd(maxAllowed)}). Adjust SL distance.`;
        }
      }
    }

    const estReward = Number((estRisk * rr).toFixed(2));
    const sg = sum.daily_safeguard || {};
    const sgOk = sg.allowed !== false;
    const riskHalted = Boolean(sum.risk_halted);
    const openTotal = Number(sum.open_trades_count || 0) + Number(sum.pending_orders_count || 0);
    const maxOpen = Number(sum.max_open_trades || 1);
    const capOk = openTotal < maxOpen;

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
      msg = `Max open/pending trade cap reached (${openTotal}/${maxOpen}).`;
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

    const tpLbl = document.getElementById('mt-auto-tp-label');
    const lotEl = document.getElementById('mt-calc-lot');
    const distEl = document.getElementById('mt-calc-dist');
    const riskEl = document.getElementById('mt-calc-risk');
    const rewEl = document.getElementById('mt-calc-reward');
    const msgEl = document.getElementById('mt-calc-status-msg');
    const gatePill = document.getElementById('mt-ticket-gate-pill');
    const execBtn = document.getElementById('btn-mt-execute');

    if (tpLbl) tpLbl.textContent = Number.isFinite(calc.tp) ? `TP: ${fmtNum(calc.tp, d)}` : 'TP: —';
    if (lotEl) lotEl.textContent = calc.lot > 0 ? `${calc.lot} lot` : '—';
    if (distEl) distEl.textContent = Number.isFinite(calc.slDist) ? `${fmtNum(calc.slDist, d)}` : '—';
    if (riskEl) riskEl.textContent = calc.estRisk > 0 ? `-${fmtUsd(calc.estRisk)}` : '—';
    if (rewEl) rewEl.textContent = calc.estReward > 0 ? `+${fmtUsd(calc.estReward)}` : '—';
    if (msgEl) {
      msgEl.textContent = calc.msg || '';
      msgEl.className = `text-[11px] leading-snug pt-1.5 border-t border-slate-200/70 ${calc.ready ? 'text-emerald-700 font-semibold' : (calc.sl ? 'text-rose-600 font-medium' : 'text-slate-500')}`;
    }
    if (gatePill) {
      if (calc.ready) {
        gatePill.className = 'pill pill-emerald text-[10px]';
        gatePill.textContent = 'GATES PASSED';
      } else if (!calc.sl) {
        gatePill.className = 'pill pill-neutral text-[10px]';
        gatePill.textContent = 'SET SL';
      } else {
        gatePill.className = 'pill pill-rose text-[10px]';
        gatePill.textContent = 'BLOCKED';
      }
    }
    if (execBtn) {
      const oType = getActiveOrderType().replace('_', ' ');
      execBtn.textContent = ui.orderMode === 'instant' ? `Execute Market ${oType}` : `Place ${oType}`;
      execBtn.disabled = !calc.ready;
      const isBuy = ui.side === 'BUY';
      execBtn.className = `w-full py-3 rounded-xl font-extrabold text-xs sm:text-sm text-white ${isBuy ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'} disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed shadow-sm transition`;
    }

    updatePreviewPriceLines(calc);
    return calc;
  }

  function snapSwingLevel(kind) {
    const snap = ui.snapshot;
    if (!snap || !snap.panes) return;
    const pane = snap.panes[ui.focusedRole] || snap.panes.main;
    if (!pane || !Array.isArray(pane.candles) || !pane.candles.length) return;
    const spec = snap.symbol_spec || {};
    const digits = getDigits();
    const spreadBuf = Math.max(Number(spec.spread || 0) * 1.2, Number(spec.point || 0.01) * 5);
    const recent = pane.candles.slice(-20);
    let targetPx = null;

    // Prefer latest causal HH/LL structural level if valid relative to current price
    const prims = (pane.analysis_primitives || []).filter((p) =>
      kind === 'low' ? (p.kind === 'struct_ll' || p.kind === 'liq_ssl') : (p.kind === 'struct_hh' || p.kind === 'liq_bsl')
    );
    const refPx = ui.side === 'BUY' ? Number(spec.ask || recent[recent.length - 1].close) : Number(spec.bid || recent[recent.length - 1].close);
    for (let i = prims.length - 1; i >= 0; i--) {
      const lvl = Number(kind === 'low' ? prims[i].low : prims[i].high);
      if (kind === 'low' && lvl < refPx) { targetPx = lvl - spreadBuf; break; }
      if (kind === 'high' && lvl > refPx) { targetPx = lvl + spreadBuf; break; }
    }
    if (targetPx === null) {
      targetPx = kind === 'low'
        ? (Math.min(...recent.map((c) => Number(c.low))) - spreadBuf)
        : (Math.max(...recent.map((c) => Number(c.high))) + spreadBuf);
    }

    const slEl = document.getElementById('mt-input-sl');
    if (slEl && Number.isFinite(targetPx) && targetPx > 0) {
      slEl.value = String(roundPx(targetPx, digits));
      recalcOrderPreview();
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
        : 'Tap anywhere on the chart canvas to set Stop-Loss Price';
    }
    if (slBtn) {
      slBtn.className = mode === 'sl'
        ? 'px-2.5 py-1 rounded-lg border border-rose-600 bg-rose-600 text-[10px] font-bold text-white shadow-xs transition'
        : 'px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 text-[10px] font-bold text-rose-700 hover:bg-rose-100 transition';
    }
    if (enBtn) {
      enBtn.className = mode === 'entry'
        ? 'px-2 py-0.5 rounded-lg border border-indigo-600 bg-indigo-600 text-[10px] font-bold text-white shadow-xs transition'
        : 'px-2 py-0.5 rounded-lg border border-indigo-200 bg-indigo-50 text-[10px] font-bold text-indigo-700 hover:bg-indigo-100 transition';
    }
  }

  // ---------- Render: Open Positions, Pending Orders & Closed History ----------
  function renderBlotter() {
    const esc = S().esc || ((x) => String(x ?? ''));
    const sum = (ui.snapshot && ui.snapshot.desk_summary) || {};
    const openPos = Array.isArray(sum.open_positions) ? sum.open_positions : [];
    const pendOrd = Array.isArray(sum.pending_orders) ? sum.pending_orders : [];
    const trades = Array.isArray(sum.recent_trades) ? sum.recent_trades : [];

    const cOpen = document.getElementById('mt-cnt-open');
    const cPend = document.getElementById('mt-cnt-pending');
    const cHist = document.getElementById('mt-cnt-history');
    if (cOpen) cOpen.textContent = String(openPos.length);
    if (cPend) cPend.textContent = String(pendOrd.length);
    if (cHist) cHist.textContent = String(trades.length);

    const openEl = document.getElementById('mt-blotter-open');
    if (openEl) {
      if (!openPos.length) {
        openEl.innerHTML = `<div class="text-xs text-slate-400 text-center py-4">No open Manual Trade Desk positions (Magic #820001).</div>`;
      } else {
        openEl.innerHTML = `<div class="grid grid-cols-1 md:grid-cols-2 gap-3">${openPos.map((p) => {
          const isBuy = String(p.direction).toUpperCase() === 'BUY';
          const pnl = Number(p.floating_pnl || 0);
          return `
            <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3 space-y-2.5">
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold ${isBuy ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${esc(p.direction)}</span>
                  <strong class="text-xs font-mono text-slate-900">${esc(p.symbol)}</strong>
                  <span class="text-[11px] font-mono text-slate-500">${esc(p.lot)} lot · #${esc(p.ticket)}</span>
                </div>
                <strong class="text-xs font-mono ${pnl >= 0 ? 'text-emerald-600' : 'text-rose-600'}">${fmtSignedUsd(pnl)}</strong>
              </div>
              <div class="grid grid-cols-3 gap-2 text-[11px] font-mono bg-white rounded-lg border border-slate-200/70 px-2.5 py-1.5">
                <div><span class="text-slate-400 block text-[9px]">ENTRY</span>${esc(p.entry_price)}</div>
                <div><span class="text-rose-400 block text-[9px]">SL</span>${esc(p.sl || '—')}</div>
                <div><span class="text-emerald-500 block text-[9px]">TP</span>${esc(p.tp || '—')}</div>
              </div>
              <div class="flex items-center gap-1.5">
                <button type="button" data-mt-be="${esc(p.ticket)}" class="flex-1 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-[11px] font-bold text-indigo-700">BE</button>
                <button type="button" data-mt-edit-pos="${esc(p.ticket)}" data-sl="${esc(p.sl || '')}" data-tp="${esc(p.tp || '')}" data-sym="${esc(p.symbol)}" class="flex-1 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[11px] font-bold text-slate-700">Edit SL/TP</button>
                <button type="button" data-mt-close-pos="${esc(p.ticket)}" class="flex-1 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[11px] font-bold text-rose-700">Close</button>
              </div>
            </div>`;
        }).join('')}</div>`;
      }
    }

    const pendEl = document.getElementById('mt-blotter-pending');
    if (pendEl) {
      if (!pendOrd.length) {
        pendEl.innerHTML = `<div class="text-xs text-slate-400 text-center py-4">No active pending orders (Magic #820001).</div>`;
      } else {
        pendEl.innerHTML = `<div class="grid grid-cols-1 md:grid-cols-2 gap-3">${pendOrd.map((o) => {
          const isBuy = String(o.direction).toUpperCase() === 'BUY';
          return `
            <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3 space-y-2.5">
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold ${isBuy ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${esc(o.order_type)}</span>
                  <strong class="text-xs font-mono text-slate-900">${esc(o.symbol)}</strong>
                  <span class="text-[11px] font-mono text-slate-500">${esc(o.lot)} lot · #${esc(o.ticket)}</span>
                </div>
                <span class="text-[11px] font-mono text-slate-500">Risk ${fmtUsd(o.estimated_risk_usd)}</span>
              </div>
              <div class="grid grid-cols-3 gap-2 text-[11px] font-mono bg-white rounded-lg border border-slate-200/70 px-2.5 py-1.5">
                <div><span class="text-indigo-400 block text-[9px]">ENTRY</span>${esc(o.entry_price)}</div>
                <div><span class="text-rose-400 block text-[9px]">SL</span>${esc(o.sl || '—')}</div>
                <div><span class="text-emerald-500 block text-[9px]">TP</span>${esc(o.tp || '—')}</div>
              </div>
              <div class="flex items-center gap-1.5">
                <button type="button" data-mt-edit-pend="${esc(o.ticket)}" data-entry="${esc(o.entry_price)}" data-sl="${esc(o.sl || '')}" data-tp="${esc(o.tp || '')}" data-sym="${esc(o.symbol)}" class="flex-1 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[11px] font-bold text-slate-700">Edit</button>
                <button type="button" data-mt-cancel-ord="${esc(o.ticket)}" class="flex-1 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[11px] font-bold text-rose-700">Cancel</button>
              </div>
            </div>`;
        }).join('')}</div>`;
      }
    }

    const histEl = document.getElementById('mt-blotter-history');
    if (histEl) {
      if (!trades.length) {
        histEl.innerHTML = `<div class="text-xs text-slate-400 text-center py-4">No closed Manual Desk trades recorded yet.</div>`;
      } else {
        histEl.innerHTML = `
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
              <thead class="text-[10px] uppercase text-slate-400 border-b border-slate-200">
                <tr>
                  <th class="py-2 pr-3">Deal</th>
                  <th class="py-2 pr-3">Symbol</th>
                  <th class="py-2 pr-3">Side</th>
                  <th class="py-2 pr-3">Lot</th>
                  <th class="py-2 pr-3">Entry &rarr; Exit</th>
                  <th class="py-2 pr-3">PnL</th>
                  <th class="py-2">Bal After</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                ${trades.slice(0, 30).map((t) => {
                  const pnl = Number(t.pnl || 0);
                  return `
                    <tr>
                      <td class="py-2 pr-3 text-slate-500">#${esc(t.deal_ticket)}</td>
                      <td class="py-2 pr-3 font-bold text-slate-900">${esc(t.symbol)}</td>
                      <td class="py-2 pr-3"><span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${t.direction === 'BUY' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${esc(t.direction)}</span></td>
                      <td class="py-2 pr-3">${esc(t.lot)}</td>
                      <td class="py-2 pr-3">${esc(t.entry_price)} &rarr; ${esc(t.exit_price)}</td>
                      <td class="py-2 pr-3 font-bold ${pnl >= 0 ? 'text-emerald-600' : 'text-rose-600'}">${fmtSignedUsd(pnl)}</td>
                      <td class="py-2">${fmtUsd(t.balance_after)}</td>
                    </tr>`;
                }).join('')}
              </tbody>
            </table>
          </div>`;
      }
    }
  }

  function renderAll() {
    renderTopStrip();
    renderWatchlistAndMode();
    renderTfTabs();
    renderCharts();
    renderBlotter();
  }

  // ---------- Modals: Config, Add Symbol, Modify SL/TP ----------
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

    document.getElementById('mt-cfg-capital').value = cfg.allocated_capital ?? 200;
    document.getElementById('mt-cfg-rr').value = cfg.default_rr ?? 2.0;
    document.getElementById('mt-cfg-max-open').value = rc.max_open_trades ?? 1;
    document.getElementById('mt-cfg-target').value = rc.profit_target ?? 400;
    document.getElementById('mt-cfg-floor').value = rc.terminal_floor ?? 0;
    document.getElementById('mt-cfg-max-trades').value = dc.max_trades_daily ?? 6;
    document.getElementById('mt-cfg-max-losses').value = dc.max_daily_losses ?? 4;
    document.getElementById('mt-cfg-min-wr-trades').value = dc.min_trades_for_win_rate ?? 5;
    document.getElementById('mt-cfg-tol').value = sc.risk_tolerance ?? 2.0;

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

  // ---------- Event Wiring ----------
  function bindEvents() {
    const root = document.getElementById('tab-manual-trade');
    if (!root || root._mtBound) return;
    root._mtBound = true;

    document.getElementById('btn-mt-refresh').addEventListener('click', () => fetchSnapshot());
    document.getElementById('btn-mt-open-config').addEventListener('click', openConfigModal);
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
        ui.optimisticSymbol = sym;
        clearPreviewLines();
        const slEl = document.getElementById('mt-input-sl');
        const enEl = document.getElementById('mt-input-entry');
        if (slEl) slEl.value = '';
        if (enEl) enEl.value = '';
        renderWatchlistAndMode();
        await sendManualCommand('SET_ACTIVE', {
          active_symbol: sym,
          active_mode: ui.optimisticMode || (ui.snapshot && ui.snapshot.active_mode) || 'scalp',
        });
      }
    });

    // 3 Mode buttons (Swing / Intraday / Scalp)
    document.getElementById('mt-mode-switcher').addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-mt-mode]');
      if (!btn) return;
      const mode = btn.dataset.mtMode;
      ui.optimisticMode = mode;
      renderWatchlistAndMode();
      await sendManualCommand('SET_ACTIVE', {
        active_symbol: ui.optimisticSymbol || (ui.snapshot && ui.snapshot.active_symbol) || 'BTCUSDTm',
        active_mode: mode,
      });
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

    // Layer filter toggles + reset zoom
    ['mt-filter-ms', 'mt-filter-lq', 'mt-filter-bias'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener('change', () => {
          ui.filters.showMs = document.getElementById('mt-filter-ms').checked;
          ui.filters.showLiq = document.getElementById('mt-filter-lq').checked;
          ui.filters.showBias = document.getElementById('mt-filter-bias').checked;
          renderCharts();
        });
      }
    });
    document.getElementById('btn-mt-reset-zoom').addEventListener('click', () => {
      if (ui.primaryHandle && ui.primaryHandle.chart) {
        ui.primaryHandle.chart.timeScale().scrollToRealTime();
        ui.primaryHandle.requestRepaint();
      }
      Object.values(ui.sideHandles).forEach((h) => {
        if (h && h.chart) { h.chart.timeScale().scrollToRealTime(); h.requestRepaint(); }
      });
    });

    // Order Mode (Instant vs Pending)
    const setOrderMode = (m) => {
      ui.orderMode = m;
      const isPend = m === 'pending';
      document.getElementById('btn-mt-ordmode-instant').className = !isPend
        ? 'py-1.5 rounded-lg text-xs font-bold bg-white text-slate-900 shadow-xs transition'
        : 'py-1.5 rounded-lg text-xs font-bold text-slate-500 hover:text-slate-800 transition';
      document.getElementById('btn-mt-ordmode-pending').className = isPend
        ? 'py-1.5 rounded-lg text-xs font-bold bg-white text-slate-900 shadow-xs transition'
        : 'py-1.5 rounded-lg text-xs font-bold text-slate-500 hover:text-slate-800 transition';
      document.getElementById('mt-pending-type-wrap').classList.toggle('hidden', !isPend);
      document.getElementById('mt-entry-input-wrap').classList.toggle('hidden', !isPend);
      if (!isPend && ui.tapMode === 'entry') setTapMode(null);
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
          ? 'mt-pend-btn py-1.5 rounded-xl border border-indigo-300 bg-indigo-50 text-indigo-800 text-[11px] font-bold'
          : 'mt-pend-btn py-1.5 rounded-xl border border-slate-200 bg-white text-slate-600 text-[11px] font-bold';
      });
      recalcOrderPreview();
    });

    // Side toggle (BUY / SELL)
    const setSide = (s) => {
      ui.side = s;
      const isBuy = s === 'BUY';
      document.getElementById('btn-mt-side-buy').className = isBuy
        ? 'py-2.5 rounded-xl font-extrabold text-xs border-2 border-emerald-600 bg-emerald-600 text-white shadow-sm transition'
        : 'py-2.5 rounded-xl font-extrabold text-xs border-2 border-slate-200 bg-white text-emerald-700 hover:bg-emerald-50 transition';
      document.getElementById('btn-mt-side-sell').className = !isBuy
        ? 'py-2.5 rounded-xl font-extrabold text-xs border-2 border-rose-600 bg-rose-600 text-white shadow-sm transition'
        : 'py-2.5 rounded-xl font-extrabold text-xs border-2 border-slate-200 bg-white text-rose-700 hover:bg-rose-50 transition';
      recalcOrderPreview();
    };
    document.getElementById('btn-mt-side-buy').addEventListener('click', () => setSide('BUY'));
    document.getElementById('btn-mt-side-sell').addEventListener('click', () => setSide('SELL'));

    // Tap-chart toggles
    document.getElementById('btn-mt-tap-sl').addEventListener('click', () => setTapMode(ui.tapMode === 'sl' ? null : 'sl'));
    document.getElementById('btn-mt-tap-entry').addEventListener('click', () => setTapMode(ui.tapMode === 'entry' ? null : 'entry'));
    document.getElementById('btn-mt-cancel-tap').addEventListener('click', () => setTapMode(null));

    // Swing Low / High quick snap
    document.getElementById('btn-mt-snap-swing-lo').addEventListener('click', () => snapSwingLevel('low'));
    document.getElementById('btn-mt-snap-swing-hi').addEventListener('click', () => snapSwingLevel('high'));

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
          recalcOrderPreview();
        }
      });
    });

    // RR preset buttons & live numeric inputs
    root.querySelectorAll('.mt-rr-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const val = parseFloat(btn.dataset.mtRr);
        ui.rrRatio = val;
        document.getElementById('mt-input-rr').value = String(val);
        root.querySelectorAll('.mt-rr-btn').forEach((b) => {
          const act = b === btn;
          b.className = act
            ? 'mt-rr-btn py-1.5 rounded-lg border border-indigo-500 bg-indigo-50 text-[11px] font-mono font-bold text-indigo-800'
            : 'mt-rr-btn py-1.5 rounded-lg border border-slate-200 bg-white text-[11px] font-mono font-bold text-slate-700';
        });
        recalcOrderPreview();
      });
    });
    ['mt-input-entry', 'mt-input-sl', 'mt-input-rr', 'mt-input-lot-override'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.addEventListener('input', () => recalcOrderPreview());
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
        clearPreviewLines();
      }
      recalcOrderPreview();
    });

    // Blotter tabs
    document.getElementById('mt-blotter-tabs').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-mt-blotter]');
      if (!btn) return;
      ui.blotterTab = btn.dataset.mtBlotter;
      document.querySelectorAll('.mt-blotter-tab').forEach((b) => {
        const act = b.dataset.mtBlotter === ui.blotterTab;
        b.className = act
          ? 'mt-blotter-tab px-3 py-1 rounded-lg text-xs font-bold bg-slate-900 text-white'
          : 'mt-blotter-tab px-3 py-1 rounded-lg text-xs font-bold text-slate-600';
      });
      document.getElementById('mt-blotter-open').classList.toggle('hidden', ui.blotterTab !== 'open');
      document.getElementById('mt-blotter-pending').classList.toggle('hidden', ui.blotterTab !== 'pending');
      document.getElementById('mt-blotter-history').classList.toggle('hidden', ui.blotterTab !== 'history');
    });

    // Open positions & pending orders action buttons
    root.addEventListener('click', async (e) => {
      const beBtn = e.target.closest('[data-mt-be]');
      if (beBtn) {
        await sendManualCommand('MOVE_BREAKEVEN', { ticket: Number(beBtn.dataset.mtBe) });
        return;
      }
      const closeBtn = e.target.closest('[data-mt-close-pos]');
      if (closeBtn) {
        const tk = Number(closeBtn.dataset.mtClosePos);
        if (confirm(`Close Manual Desk position #${tk} at market?`)) {
          await sendManualCommand('CLOSE_POSITION', { ticket: tk });
        }
        return;
      }
      const cancelBtn = e.target.closest('[data-mt-cancel-ord]');
      if (cancelBtn) {
        const tk = Number(cancelBtn.dataset.mtCancelOrd);
        if (confirm(`Cancel pending order #${tk}?`)) {
          await sendManualCommand('CANCEL_ORDER', { ticket: tk });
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
    });

    // Save Desk Config form
    document.getElementById('form-mt-config').addEventListener('submit', async (e) => {
      e.preventDefault();
      const cap = parseFloat(document.getElementById('mt-cfg-capital').value);
      const rr = parseFloat(document.getElementById('mt-cfg-rr').value);
      const payload = {
        allocated_capital: cap,
        default_rr: rr,
        risk_model_id: document.getElementById('mt-cfg-rm-id').value,
        risk_config: {
          allocated_capital: cap,
          profit_target: parseFloat(document.getElementById('mt-cfg-target').value),
          terminal_floor: parseFloat(document.getElementById('mt-cfg-floor').value),
          max_open_trades: parseInt(document.getElementById('mt-cfg-max-open').value, 10) || 1,
          rr_ratio: rr,
        },
        daily_drawdown_id: document.getElementById('mt-cfg-dd-id').value,
        daily_drawdown_config: {
          max_trades_daily: parseInt(document.getElementById('mt-cfg-max-trades').value, 10) || 6,
          max_daily_losses: parseInt(document.getElementById('mt-cfg-max-losses').value, 10) || 4,
          min_trades_for_win_rate: parseInt(document.getElementById('mt-cfg-min-wr-trades').value, 10) || 5,
        },
        position_sizer_id: document.getElementById('mt-cfg-sz-id').value,
        position_sizer_config: {
          risk_tolerance: parseFloat(document.getElementById('mt-cfg-tol').value),
        },
      };
      document.getElementById('modal-mt-config').classList.add('hidden');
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

    window.addEventListener('resize', () => {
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
          showLiq: ui.filters.showLiq,
          showStrat: false,
          showD1: ui.filters.showBias,
        }, false);
      }
    });
  }

  window.ManualTradeUI = {
    onOpen() {
      ui.open = true;
      bindEvents();
      fetchSnapshot();
    },
    onLeave() {
      ui.open = false;
      setTapMode(null);
    },
    onTick() {
      if (ui.open) fetchSnapshot();
    },
    // Exposed for automated verification / debugging
    _debugState: () => ui,
  };
})();
