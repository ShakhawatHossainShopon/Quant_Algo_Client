(function () {
  'use strict';

  const shared = () => window.QuantShared;

  const ac = {
    initialized: false,
    view: 'list', // 'list' | 'wizard' | 'detail'
    step: 1,
    clients: [],
    activeSymbols: [],
    totalAllocated: 0,
    liveBalanceUsd: null,
    unallocatedUsd: null,
    accountMode: 'UNKNOWN',
    symbols: [],
    riskModels: [],
    ddModels: [],
    strategies: [],
    positionSizers: [],
    activeClientId: null,
    activeClientData: null,
    pollTimer: null,
  };

  function statusMeta(st) {
    switch ((st || '').toUpperCase()) {
      case 'RUNNING': return { text: 'Running Live', cls: 'pill-emerald' };
      case 'PAUSED': return { text: 'Paused (Option A)', cls: 'pill-amber' };
      case 'DAILY_PAUSED': return { text: 'Daily Safeguard Paused', cls: 'pill-amber' };
      case 'TARGET_HALTED': return { text: 'Profit Target Halted', cls: 'pill-indigo' };
      case 'FLOOR_HALTED': return { text: 'Terminal Floor Halted', cls: 'pill-rose' };
      default: return { text: 'Stopped', cls: 'pill-neutral' };
    }
  }

  function modeBadgeHtml(mode) {
    const m = (mode || 'UNKNOWN').toUpperCase();
    if (m === 'DEMO') return { text: 'MT5 DEMO ACCOUNT', cls: 'pill-emerald' };
    if (m === 'REAL') return { text: 'MT5 REAL ACCOUNT', cls: 'pill-rose' };
    return { text: `MT5 ${m}`, cls: 'pill-neutral' };
  }

  function stopPolling() {
    if (ac.pollTimer) {
      clearInterval(ac.pollTimer);
      ac.pollTimer = null;
    }
  }

  function setView(v) {
    ac.view = v;
    document.getElementById('ac-list-view').classList.toggle('hidden', v !== 'list');
    document.getElementById('ac-wizard-card').classList.toggle('hidden', v !== 'wizard');
    document.getElementById('ac-detail-view').classList.toggle('hidden', v !== 'detail');
    document.getElementById('btn-ac-back-list').classList.toggle('hidden', v === 'list');
    document.getElementById('btn-ac-new-wizard').classList.toggle('hidden', v === 'wizard');
    if (v !== 'detail') stopPolling();
  }

  function setStep(n) {
    ac.step = Math.min(4, Math.max(1, n));
    document.querySelectorAll('[data-ac-pane]').forEach((el) => {
      el.classList.toggle('hidden', Number(el.dataset.acPane) !== ac.step);
    });
    document.querySelectorAll('[data-ac-step]').forEach((pill) => {
      const sn = Number(pill.dataset.acStep);
      pill.classList.toggle('active', sn === ac.step);
      pill.classList.toggle('done', sn < ac.step);
    });
    document.getElementById('btn-ac-prev').classList.toggle('hidden', ac.step === 1);
    document.getElementById('btn-ac-next').classList.toggle('hidden', ac.step === 4);
    document.getElementById('btn-ac-submit').classList.toggle('hidden', ac.step !== 4);
    if (ac.step === 2) updateAllocBadge();
    if (ac.step === 3) updateDdResetBadge();
    if (ac.step === 4) updateReviewStrip();
  }

  function updateHeaderAllocationBar() {
    const fmtMoney = shared().fmtMoney;
    const modePill = document.getElementById('ac-account-mode-pill');
    const mm = modeBadgeHtml(ac.accountMode);
    modePill.textContent = mm.text;
    modePill.className = `pill ${mm.cls}`;

    const bal = ac.liveBalanceUsd ?? shared().getLiveBalanceUsd();
    const alloc = Number(ac.totalAllocated || 0);
    const rem = bal !== null ? Math.max(0, bal - alloc) : null;
    const pct = bal && bal > 0 ? Math.min(100, (alloc / bal) * 100) : 0;

    document.getElementById('ac-alloc-summary').textContent =
      `Total Allocated: ${fmtMoney(alloc)} / Live MT5 Balance: ${bal !== null ? fmtMoney(bal) : '—'} (${pct.toFixed(1)}%)`;
    document.getElementById('ac-unalloc-summary').textContent =
      `Remaining Unallocated: ${rem !== null ? fmtMoney(rem) : '—'}`;
    const bar = document.getElementById('ac-alloc-meter');
    bar.style.width = `${pct.toFixed(1)}%`;
    bar.className = `meter-fill ${pct >= 95 ? 'meter-rose' : pct >= 75 ? 'meter-amber' : 'meter-indigo'}`;
  }

  function updateAllocBadge() {
    const fmtMoney = shared().fmtMoney;
    const cap = parseFloat(document.getElementById('ac-rm-capital').value) || 0;
    const bal = ac.liveBalanceUsd ?? shared().getLiveBalanceUsd();
    const availBefore = bal !== null ? Math.max(0, bal - Number(ac.totalAllocated || 0)) : null;
    const badge = document.getElementById('ac-alloc-pct-badge');
    if (bal && bal > 0 && availBefore !== null) {
      const pct = ((cap / bal) * 100).toFixed(1);
      const remAfter = Math.round((availBefore - cap) * 100) / 100;
      if (remAfter < 0) {
        badge.textContent = `${pct}% of MT5 Balance (Exceeds by ${fmtMoney(Math.abs(remAfter))})`;
        badge.className = 'pill pill-rose';
      } else {
        badge.textContent = `${pct}% of MT5 Balance (Remaining: ${fmtMoney(remAfter)})`;
        badge.className = remAfter === 0 ? 'pill pill-amber' : 'pill pill-indigo';
      }
    } else {
      badge.textContent = `Allocated: ${fmtMoney(cap)}`;
      badge.className = 'pill pill-indigo';
    }
  }

  function updateDdResetBadge() {
    const hr = parseInt(document.getElementById('ac-dd-reset-hour').value, 10) || 0;
    document.getElementById('ac-dd-reset-badge').textContent = `Auto Reset: ${shared().fmtBdtHour(hr)}`;
  }

  function renderTierRows(tbodyId, tiers, type) {
    const esc = shared().esc;
    document.getElementById(tbodyId).innerHTML = (tiers || [])
      .map((t, idx) => {
        const step = Number(t.step ?? idx + 1);
        if (type === 'profit') {
          return `<tr data-ac-tier="profit" data-step="${step}">
            <td><span class="rm-step-badge">${esc(step)}</span></td>
            <td><input type="number" step="any" class="rm-table-input" data-f="min" value="${esc(t.min)}" /></td>
            <td><input type="number" step="any" class="rm-table-input" data-f="max" value="${esc(t.max)}" /></td>
            <td><input type="number" step="any" class="rm-table-input" data-f="cushion" value="${esc(t.cushion)}" /></td>
            <td><input type="number" step="any" min="0.01" class="rm-table-input" data-f="risk" value="${esc(t.risk)}" /></td>
          </tr>`;
        }
        return `<tr data-ac-tier="dd" data-step="${step}">
          <td><span class="rm-step-badge">${esc(step)}</span></td>
          <td><input type="number" step="any" class="rm-table-input" data-f="max" value="${esc(t.max)}" /></td>
          <td><input type="number" step="any" class="rm-table-input" data-f="min" value="${esc(t.min)}" /></td>
          <td><input type="number" step="any" class="rm-table-input" data-f="cushion" value="${esc(t.cushion)}" /></td>
          <td><input type="number" step="any" min="0.01" class="rm-table-input" data-f="risk" value="${esc(t.risk)}" /></td>
        </tr>`;
      })
      .join('');
  }

  function autoScaleToCapital(silent = false) {
    const cap = parseFloat(document.getElementById('ac-rm-capital').value);
    if (!Number.isFinite(cap) || cap <= 0) return;
    const scale = cap / 2000.0;
    const r2 = (v) => Math.round(v * 100) / 100;
    document.getElementById('ac-rm-target').value = r2(2200 * scale);
    document.getElementById('ac-rm-floor').value = r2(1800 * scale);
    renderTierRows('ac-profit-tiers-tbody', [
      { step: 1, min: r2(2000 * scale), max: r2(2080 * scale), cushion: r2(80 * scale), risk: r2(20 * scale) },
      { step: 2, min: r2(2080 * scale), max: r2(2140 * scale), cushion: r2(60 * scale), risk: r2(15 * scale) },
      { step: 3, min: r2(2140 * scale), max: r2(2180 * scale), cushion: r2(40 * scale), risk: r2(10 * scale) },
      { step: 4, min: r2(2180 * scale), max: r2(2200 * scale), cushion: r2(20 * scale), risk: r2(5 * scale) },
    ], 'profit');
    renderTierRows('ac-dd-tiers-tbody', [
      { step: 1, max: r2(2000 * scale), min: r2(1920 * scale), cushion: r2(-80 * scale), risk: r2(20 * scale) },
      { step: 2, max: r2(1920 * scale), min: r2(1860 * scale), cushion: r2(-60 * scale), risk: r2(15 * scale) },
      { step: 3, max: r2(1860 * scale), min: r2(1820 * scale), cushion: r2(-40 * scale), risk: r2(10 * scale) },
      { step: 4, max: r2(1820 * scale), min: r2(1800 * scale), cushion: r2(-20 * scale), risk: r2(5 * scale) },
    ], 'dd');
    updateAllocBadge();
    if (!silent) shared().showToast(`Scaled Risk Ladder proportionally to ${shared().fmtMoney(cap)}`);
  }

  function applyRiskBp(id) {
    const m = ac.riskModels.find((x) => x.model_id === id) || ac.riskModels[0];
    if (!m) return;
    const c = m.default_config || {};
    const bal = ac.liveBalanceUsd ?? shared().getLiveBalanceUsd();
    const rem = bal !== null ? Math.max(0, bal - Number(ac.totalAllocated || 0)) : null;
    const defCap = Number(c.allocated_capital ?? 2000);
    const chosenCap = rem !== null && rem > 0 && defCap > rem ? Math.floor(rem) : defCap;
    document.getElementById('ac-rm-capital').value = chosenCap;
    document.getElementById('ac-rm-max-open').value = c.max_open_trades ?? 1;
    if (chosenCap !== defCap) {
      autoScaleToCapital(true);
    } else {
      document.getElementById('ac-rm-target').value = c.profit_target ?? 2200;
      document.getElementById('ac-rm-floor').value = c.terminal_floor ?? 1800;
      renderTierRows('ac-profit-tiers-tbody', c.profit_tiers || [], 'profit');
      renderTierRows('ac-dd-tiers-tbody', c.dd_tiers || [], 'dd');
    }
    updateAllocBadge();
  }

  function applyDdBp(id) {
    const m = ac.ddModels.find((x) => x.model_id === id) || ac.ddModels[0];
    if (!m) return;
    const c = m.default_config || {};
    document.getElementById('ac-dd-reset-hour').value = c.reset_hour_bdt ?? 3;
    document.getElementById('ac-dd-max-trades').value = c.max_trades_daily ?? 6;
    document.getElementById('ac-dd-max-losses').value = c.max_daily_losses ?? 4;
    document.getElementById('ac-dd-min-trades-wr').value = c.min_trades_for_win_rate ?? 5;
    document.getElementById('ac-dd-min-wr').value = c.min_win_rate_pct ?? 40;
    updateDdResetBadge();
  }

  function applyStratBp(id) {
    const m = ac.strategies.find((x) => x.model_id === id) || ac.strategies[0];
    if (!m) return;
    const c = m.default_config || {};
    document.getElementById('ac-st-fast-ema').value = c.fast_ema ?? 20;
    document.getElementById('ac-st-slow-ema').value = c.slow_ema ?? 50;
    document.getElementById('ac-st-atr-period').value = c.atr_period ?? 14;
    document.getElementById('ac-st-atr-mult').value = c.atr_sl_multiplier ?? 1.5;
    document.getElementById('ac-st-rr').value = c.rr_ratio ?? 1.5;
    document.getElementById('ac-st-spread').value = c.max_spread_to_sl_pct ?? 0.15;
  }

  function updateReviewStrip() {
    const esc = shared().esc;
    const sym = document.getElementById('ac-symbol-search').value.trim() || '—';
    const tf = document.getElementById('ac-timeframe').value;
    const cap = parseFloat(document.getElementById('ac-rm-capital').value) || 0;
    const rr = parseFloat(document.getElementById('ac-st-rr').value) || 1.5;
    const tol = parseFloat(document.getElementById('ac-ps-tolerance').value) || 2.0;
    document.getElementById('ac-review-strip').innerHTML = `
      <div class="rm-summary-chip"><span>Asset</span><strong>${esc(sym)} (${esc(tf)})</strong></div>
      <div class="rm-summary-chip"><span>Allocated Capital</span><strong>${esc(shared().fmtMoney(cap))}</strong></div>
      <div class="rm-summary-chip"><span>R:R / Sizer Tol</span><strong>1:${esc(rr)} · &plusmn;${esc(shared().fmtMoney(tol))}</strong></div>
      <div class="rm-summary-chip"><span>Account Mode</span><strong>${esc(ac.accountMode)}</strong></div>
    `;
  }

  function renderSymbolDropdown(query) {
    const esc = shared().esc;
    const dd = document.getElementById('ac-symbol-dropdown');
    const activeSet = new Set((ac.activeSymbols || []).map((s) => s.toUpperCase()));
    const q = (query || '').trim().toLowerCase();
    const filtered = q
      ? ac.symbols.filter(
          (s) =>
            (s.name || '').toLowerCase().includes(q) ||
            (s.description || '').toLowerCase().includes(q) ||
            (s.category || '').toLowerCase().includes(q)
        )
      : ac.symbols.slice(0, 40);

    if (!filtered.length) {
      dd.innerHTML = '<div class="bt-sym-option"><span>No matching MT5 symbols</span></div>';
    } else {
      dd.innerHTML = filtered
        .slice(0, 40)
        .map((s) => {
          const inUse = activeSet.has((s.name || '').toUpperCase());
          return `
            <div class="bt-sym-option ${inUse ? 'ac-sym-disabled' : ''}" ${inUse ? '' : `data-ac-pick-sym="${esc(s.name)}"`}>
              <div><strong>${esc(s.name)}</strong><span class="bt-sym-desc">${esc(s.description || '')}</span></div>
              ${inUse ? '<span class="pill pill-rose">In Use</span>' : s.category ? `<span class="pill pill-neutral">${esc(s.category)}</span>` : ''}
            </div>`;
        })
        .join('');
    }
    dd.classList.remove('hidden');
  }

  function collectWizardPayload() {
    const readTiers = (type) =>
      Array.from(document.querySelectorAll(`tr[data-ac-tier="${type}"]`)).map((tr) => ({
        step: parseInt(tr.dataset.step, 10),
        min: parseFloat(tr.querySelector('[data-f="min"]').value),
        max: parseFloat(tr.querySelector('[data-f="max"]').value),
        cushion: parseFloat(tr.querySelector('[data-f="cushion"]').value),
        risk: parseFloat(tr.querySelector('[data-f="risk"]').value),
      }));
    const rr = parseFloat(document.getElementById('ac-st-rr').value);
    return {
      name: document.getElementById('ac-name').value.trim(),
      symbol: document.getElementById('ac-symbol-search').value.trim(),
      timeframe: document.getElementById('ac-timeframe').value,
      risk_model_id: document.getElementById('ac-risk-model-select').value || 'four_step_dynamic_risk_model',
      risk_config: {
        allocated_capital: parseFloat(document.getElementById('ac-rm-capital').value),
        profit_target: parseFloat(document.getElementById('ac-rm-target').value),
        terminal_floor: parseFloat(document.getElementById('ac-rm-floor').value),
        rr_ratio: rr,
        max_open_trades: parseInt(document.getElementById('ac-rm-max-open').value, 10),
        profit_tiers: readTiers('profit'),
        dd_tiers: readTiers('dd'),
      },
      position_sizer_id: (ac.positionSizers[0] && ac.positionSizers[0].model_id) || 'universal_position_sizer',
      position_sizer_config: { risk_tolerance: parseFloat(document.getElementById('ac-ps-tolerance').value) },
      daily_drawdown_id: document.getElementById('ac-dd-model-select').value || 'daily_trade_safeguard',
      daily_drawdown_config: {
        reset_hour_bdt: parseInt(document.getElementById('ac-dd-reset-hour').value, 10),
        max_trades_daily: parseInt(document.getElementById('ac-dd-max-trades').value, 10),
        max_daily_losses: parseInt(document.getElementById('ac-dd-max-losses').value, 10),
        min_trades_for_win_rate: parseInt(document.getElementById('ac-dd-min-trades-wr').value, 10),
        min_win_rate_pct: parseFloat(document.getElementById('ac-dd-min-wr').value),
      },
      strategy_id: document.getElementById('ac-strategy-select').value || 'ema_trend_pullback_atr',
      strategy_config: {
        fast_ema: parseInt(document.getElementById('ac-st-fast-ema').value, 10),
        slow_ema: parseInt(document.getElementById('ac-st-slow-ema').value, 10),
        atr_period: parseInt(document.getElementById('ac-st-atr-period').value, 10),
        atr_sl_multiplier: parseFloat(document.getElementById('ac-st-atr-mult').value),
        rr_ratio: rr,
        max_spread_to_sl_pct: parseFloat(document.getElementById('ac-st-spread').value),
      },
    };
  }

  function validateWizard(p) {
    const activeSet = new Set((ac.activeSymbols || []).map((s) => s.toUpperCase()));
    if (!p.symbol) return { step: 1, focusId: 'ac-symbol-search', msg: 'Select an MT5 Asset symbol.' };
    if (activeSet.has(p.symbol.toUpperCase())) {
      return { step: 1, focusId: 'ac-symbol-search', msg: `1 Asset = 1 Active Algo: ${p.symbol} is already in use.` };
    }
    const rc = p.risk_config;
    if (!Number.isFinite(rc.allocated_capital) || rc.allocated_capital <= 0) {
      return { step: 2, focusId: 'ac-rm-capital', msg: 'Allocated Capital must be > 0.' };
    }
    const bal = ac.liveBalanceUsd ?? shared().getLiveBalanceUsd();
    if (bal !== null && ac.totalAllocated + rc.allocated_capital > bal + 0.01) {
      return {
        step: 2,
        focusId: 'ac-rm-capital',
        msg: `Exceeds Live MT5 Balance (${shared().fmtMoney(bal)}). Remaining unallocated: ${shared().fmtMoney(Math.max(0, bal - ac.totalAllocated))}.`,
      };
    }
    if (!Number.isFinite(rc.profit_target) || rc.profit_target <= rc.allocated_capital) {
      return { step: 2, focusId: 'ac-rm-target', msg: 'Profit Target must exceed Allocated Capital.' };
    }
    if (!Number.isFinite(rc.terminal_floor) || rc.terminal_floor < 0 || rc.terminal_floor >= rc.allocated_capital) {
      return { step: 2, focusId: 'ac-rm-floor', msg: 'Terminal Floor must be >= 0 and < Allocated Capital.' };
    }
    for (const t of [...(rc.profit_tiers || []), ...(rc.dd_tiers || [])]) {
      if (!Number.isFinite(t.min) || !Number.isFinite(t.max) || !Number.isFinite(t.risk) || t.risk <= 0 || t.max <= t.min) {
        return { step: 2, focusId: 'ac-rm-capital', msg: `Invalid Risk Tier Step ${t.step} (click Auto-Scale to Capital).` };
      }
    }
    const sc = p.strategy_config;
    if (!Number.isFinite(sc.slow_ema) || sc.slow_ema <= sc.fast_ema) {
      return { step: 4, focusId: 'ac-st-slow-ema', msg: 'Slow EMA must exceed Fast EMA.' };
    }
    return null;
  }

  // ---------- Render Clients List ----------
  function renderClientsList() {
    const esc = shared().esc;
    const fmtMoney = shared().fmtMoney;
    const container = document.getElementById('ac-clients-container');
    document.getElementById('ac-count-pill').textContent = `${ac.clients.length} Client${ac.clients.length === 1 ? '' : 's'}`;

    if (!ac.clients.length) {
      container.innerHTML = `<div class="empty-banner">No Live Algo Clients running yet. Click <strong>+ Create Algo Client</strong> to deploy an isolated 4-pillar trading client on MT5.</div>`;
      return;
    }

    container.innerHTML = `
      <div class="table-wrap">
        <table class="noc-table">
          <thead>
            <tr>
              <th>Client</th>
              <th>Asset / TF</th>
              <th>Status</th>
              <th>Running</th>
              <th>Risk Stage / Next Risk</th>
              <th>Valuation Equity / PnL</th>
              <th>Open</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            ${ac.clients
              .map((c) => {
                const t = c.telemetry || {};
                const sm = statusMeta(t.status || c.status);
                const eq = Number(t.valuation_equity ?? c.allocated_capital);
                const net = Number(t.net_pnl ?? 0);
                const openN = Number(t.open_trades_count ?? 0);
                const dur = shared().fmtLiveTimer(t.active_seconds || 0);
                const canDel = String(t.status || c.status).toUpperCase() === 'STOPPED' && openN === 0;
                return `
                  <tr>
                    <td><strong>#${esc(c.id)} ${esc(c.name)}</strong><div style="font-size:0.72rem;color:var(--text-muted);">Magic ${esc(c.magic_number)}</div></td>
                    <td><span class="pill pill-neutral">${esc(c.symbol)} · ${esc(c.timeframe)}</span></td>
                    <td><span class="pill ${sm.cls}">${esc(sm.text)}</span></td>
                    <td>${esc(dur)}</td>
                    <td><strong>${esc(t.current_tier || 'Initializing')}</strong><div style="font-size:0.74rem;color:var(--text-muted);">Next: ${esc(fmtMoney(t.next_trade_risk || 0))}</div></td>
                    <td><strong>${esc(fmtMoney(eq))}</strong><div class="${net >= 0 ? 'bt-pos' : 'bt-neg'}" style="font-size:0.75rem;font-weight:700;">${net >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(net)))}</div></td>
                    <td><strong>${esc(openN)}</strong></td>
                    <td>
                      <div class="bt-row-actions">
                        <button type="button" class="btn btn-primary btn-xs" data-ac-open="${c.id}">Supervise</button>
                        ${canDel ? `<button type="button" class="btn btn-danger-soft" data-ac-del="${c.id}">Delete</button>` : ''}
                      </div>
                    </td>
                  </tr>`;
              })
              .join('')}
          </tbody>
        </table>
      </div>`;
  }

  // ---------- Render Live SVG Equity Chart ----------
  function renderLiveEquitySvg(points, allocated) {
    const svg = document.getElementById('ac-equity-svg');
    const tooltip = document.getElementById('ac-chart-tooltip');
    const esc = shared().esc;
    const fmtMoney = shared().fmtMoney;
    tooltip.classList.add('hidden');

    if (!Array.isArray(points) || points.length < 2) {
      svg.innerHTML = `<text x="410" y="140" text-anchor="middle" fill="#64748B" font-size="13">Waiting for first reconciled closed trade on MT5...</text>`;
      return;
    }

    const W = 820, H = 280, padL = 66, padR = 20, padT = 20, padB = 32;
    const plotW = W - padL - padR, plotH = H - padT - padB;
    const eqs = points.map((p) => Number(p.equity));
    eqs.push(Number(allocated));
    let minY = Math.min(...eqs), maxY = Math.max(...eqs);
    const span = Math.max(10, maxY - minY);
    minY -= span * 0.1; maxY += span * 0.1;

    const xOf = (i) => padL + (i / Math.max(1, points.length - 1)) * plotW;
    const yOf = (v) => padT + (1 - (v - minY) / (maxY - minY)) * plotH;

    let grid = '';
    for (let g = 0; g <= 4; g++) {
      const val = minY + ((maxY - minY) * g) / 4;
      const y = yOf(val).toFixed(1);
      grid += `<line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="#E2E8F0" stroke-width="1" />`;
      grid += `<text x="${padL - 8}" y="${Number(y) + 4}" text-anchor="end" fill="#64748B" font-size="11">${esc(fmtMoney(val))}</text>`;
    }

    const coords = points.map((p, idx) => ({ x: xOf(idx), y: yOf(Number(p.equity)), p, idx }));
    const linePath = coords.map((c, i) => `${i === 0 ? 'M' : 'L'}${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ');
    const baseLineY = yOf(Number(allocated)).toFixed(1);
    const dots = coords
      .map((c) => {
        const fill = c.p.outcome === 'START' ? '#4F46E5' : Number(c.p.pnl) > 0 ? '#059669' : '#E11D48';
        return `<circle cx="${c.x.toFixed(1)}" cy="${c.y.toFixed(1)}" r="5" fill="${fill}" stroke="#FFFFFF" stroke-width="1.5" style="cursor:pointer;" data-ac-pt="${c.idx}" />`;
      })
      .join('');

    svg.innerHTML = `${grid}<line x1="${padL}" y1="${baseLineY}" x2="${W - padR}" y2="${baseLineY}" stroke="#94A3B8" stroke-dasharray="4 4" /><path d="${linePath}" fill="none" stroke="#4F46E5" stroke-width="2.2" />${dots}`;

    const wrap = document.getElementById('ac-equity-chart-wrap');
    svg.querySelectorAll('[data-ac-pt]').forEach((el) => {
      el.addEventListener('mouseenter', () => {
        const idx = Number(el.dataset.acPt);
        const pt = points[idx];
        const pnl = Number(pt.pnl || 0);
        tooltip.innerHTML =
          pt.outcome === 'START'
            ? `<strong>Start</strong><br/>Equity: <strong>${esc(fmtMoney(pt.equity))}</strong>`
            : `<strong>Trade #${esc(pt.trade_no)} · ${esc(pt.direction)} (${esc(pt.outcome)})</strong><br/>Stage: ${esc(pt.tier)}<br/>Lot: ${esc(pt.lot)} | PnL: <strong class="${pnl >= 0 ? 'bt-pos' : 'bt-neg'}">${pnl >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(pnl)))}</strong><br/>Equity: <strong>${esc(fmtMoney(pt.equity))}</strong>`;
        const rect = wrap.getBoundingClientRect();
        const cx = (coords[idx].x / W) * rect.width;
        const cy = (coords[idx].y / H) * rect.height;
        tooltip.classList.remove('hidden');
        tooltip.style.left = `${Math.min(Math.max(8, cx + 12), Math.max(8, rect.width - 205))}px`;
        tooltip.style.top = `${Math.max(8, cy - 68)}px`;
      });
      el.addEventListener('mouseleave', () => tooltip.classList.add('hidden'));
    });
  }

  // ---------- Render Live Supervision Dashboard ----------
  function renderSupervision(client) {
    ac.activeClientData = client;
    const esc = shared().esc;
    const fmtMoney = shared().fmtMoney;
    const t = client.telemetry || {};
    const status = String(t.status || client.status || 'RUNNING').toUpperCase();
    const sm = statusMeta(status);
    const mm = modeBadgeHtml(ac.accountMode);

    document.getElementById('ac-sup-title').textContent = `#${client.id} · ${client.name}`;
    const sp = document.getElementById('ac-sup-status-pill');
    sp.textContent = sm.text;
    sp.className = `pill ${sm.cls}`;
    const mp = document.getElementById('ac-sup-mode-pill');
    mp.textContent = mm.text;
    mp.className = `pill ${mm.cls}`;
    document.getElementById('ac-sup-magic-pill').textContent = `Magic #${client.magic_number}`;
    document.getElementById('ac-sup-meta').textContent =
      `${client.symbol} (${client.timeframe}) · Running: ${shared().fmtLiveTimer(t.active_seconds || 0)} · Last Sync: ${shared().fmtIsoToBdt(t.updated_at || client.updated_at)}`;

    const openN = Number(t.open_trades_count || 0);
    const isHalted = status === 'TARGET_HALTED' || status === 'FLOOR_HALTED' || Boolean(t.risk_halted);
    document.getElementById('btn-ac-pause').classList.toggle('hidden', status !== 'RUNNING' && status !== 'DAILY_PAUSED');
    document.getElementById('btn-ac-resume').classList.toggle('hidden', (status !== 'PAUSED' && status !== 'STOPPED') || isHalted);
    document.getElementById('btn-ac-stop').classList.toggle('hidden', status === 'STOPPED');
    document.getElementById('btn-ac-force-close').classList.toggle('hidden', openN === 0);
    document.getElementById('btn-ac-rollover').classList.toggle('hidden', !isHalted);
    document.getElementById('btn-ac-delete').classList.toggle('hidden', !(status === 'STOPPED' && openN === 0));

    // Position Sizing Live Alert Banner
    const ls = t.last_sizing || null;
    const alertBanner = document.getElementById('ac-sizer-alert-banner');
    if (ls && ls.alert_code === 'RISK_RANGE_NOT_MATCHED') {
      document.getElementById('ac-sizer-alert-detail').textContent = `${ls.message} (${shared().fmtIsoToBdt(ls.time)})`;
      alertBanner.classList.remove('hidden');
    } else {
      alertBanner.classList.add('hidden');
    }

    // 6 Live KPI Cards
    const eq = Number(t.valuation_equity ?? client.allocated_capital);
    const net = Number(t.net_pnl ?? 0);
    const real = Number(t.realized_pnl ?? 0);
    const flt = Number(t.floating_pnl ?? 0);
    const band = Array.isArray(t.next_risk_band) ? t.next_risk_band : [0, 0];
    const dd = t.daily_safeguard || {};
    const stats = t.stats || { total_trades: 0, wins: 0, losses: 0, win_rate_pct: 0 };

    document.getElementById('ac-sup-kpis').innerHTML = `
      <div class="bt-kpi-tile">
        <div class="kpi-label">Valuation Balance &amp; Net PnL</div>
        <div class="bt-kpi-val ${net >= 0 ? 'bt-pos' : 'bt-neg'}">${esc(fmtMoney(eq))}</div>
        <div class="kpi-sub">Net ${net >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(net)))} (Real: ${real >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(real)))} · Float: ${flt >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(flt)))})</div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Current 4-Step Risk Stage</div>
        <div class="bt-kpi-val">${esc(t.current_tier || 'Initializing')}</div>
        <div class="kpi-sub">Cycle #${esc(t.cycle_number || 1)} · Locked: ${esc(fmtMoney(t.locked_profit_total || 0))}${t.halt_reason ? ` · ${esc(t.halt_reason)}` : ''}</div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Next Trade Risk &amp; Sizer Band</div>
        <div class="bt-kpi-val">${esc(fmtMoney(t.next_trade_risk || 0))}</div>
        <div class="kpi-sub">Allowed Band: ${esc(fmtMoney(band[0]))} – ${esc(fmtMoney(band[1]))} (&plusmn;${esc(fmtMoney(t.risk_tolerance ?? 2))})</div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Allocated % of Main Balance</div>
        <div class="bt-kpi-val">${esc(fmtMoney(t.allocated_capital ?? client.allocated_capital))}</div>
        <div class="kpi-sub">${t.allocated_pct_of_main ? `${esc(t.allocated_pct_of_main)}% of Live MT5 (${esc(fmtMoney(t.live_balance_usd))})` : 'Isolated Capital'}</div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Daily Safeguard Live</div>
        <div class="bt-kpi-val">${esc(dd.trades_today ?? 0)}/${esc(dd.max_trades_daily ?? 6)}T · ${esc(dd.losses_today ?? 0)}/${esc(dd.max_daily_losses ?? 4)}L</div>
        <div class="kpi-sub">WR ${esc(dd.win_rate_pct ?? 0)}% · Reset ${esc(shared().fmtBdtHour(dd.reset_hour_bdt ?? 3))} · ${esc(dd.reason || 'SAFE')}</div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Closed Performance</div>
        <div class="bt-kpi-val">${esc(stats.win_rate_pct)}% WR</div>
        <div class="kpi-sub">${esc(stats.total_trades)} Closed (${esc(stats.wins)}W / ${esc(stats.losses)}L) · Open Risk: ${esc(fmtMoney(t.open_risk_amount || 0))}</div>
      </div>
    `;

    // Live Open Positions Table
    const openPos = Array.isArray(t.open_positions) ? t.open_positions : [];
    document.getElementById('ac-open-sub').textContent =
      `${openPos.length} open position(s) · Committed Open Risk: ${fmtMoney(t.open_risk_amount || 0)} · Floating PnL: ${flt >= 0 ? '+' : '-'}${fmtMoney(Math.abs(flt))}`;
    const openTbody = document.getElementById('ac-open-tbody');
    if (!openPos.length) {
      openTbody.innerHTML = '<tr><td colspan="9" class="empty-cell">No open positions on MT5 for this Magic Number</td></tr>';
    } else {
      openTbody.innerHTML = openPos
        .map((p) => {
          const fp = Number(p.floating_pnl || 0);
          return `
            <tr>
              <td><strong>#${esc(p.ticket)}</strong></td>
              <td><span class="pill ${p.direction === 'BUY' ? 'pill-emerald' : 'pill-rose'}">${esc(p.direction)}</span></td>
              <td>${esc(p.lot)}</td>
              <td>${esc(p.entry_price)}</td>
              <td><strong>${esc(p.current_price)}</strong></td>
              <td>${esc(p.sl)}</td>
              <td>${esc(p.tp)}</td>
              <td><strong>${esc(fmtMoney(p.open_risk_usd))}</strong></td>
              <td class="${fp >= 0 ? 'bt-pos' : 'bt-neg'}"><strong>${fp >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(fp)))}</strong></td>
            </tr>`;
        })
        .join('');
    }

    // Live Strategy & Market Brain
    const mk = t.market || {};
    const dec = t.last_decision || {};
    const trendPill = document.getElementById('ac-brain-trend-pill');
    trendPill.textContent = mk.trend ? `Trend: ${mk.trend}` : 'Waiting for bar...';
    trendPill.className = `pill ${mk.trend === 'BULLISH' ? 'pill-emerald' : mk.trend === 'BEARISH' ? 'pill-rose' : 'pill-neutral'}`;
    document.getElementById('ac-brain-grid').innerHTML = `
      <div class="bt-deep-tile"><span>Last Closed Candle</span><strong>${esc(mk.candle_time ? shared().fmtIsoToBdt(mk.candle_time) : '—')}</strong></div>
      <div class="bt-deep-tile"><span>EMA Fast / Slow &amp; ATR</span><strong>${esc(mk.ema_fast ?? '—')} / ${esc(mk.ema_slow ?? '—')} · ATR ${esc(mk.atr ?? '—')}</strong></div>
      <div class="bt-deep-tile"><span>Live Bid / Ask &amp; Spread</span><strong>${esc(mk.bid ?? '—')} / ${esc(mk.ask ?? '—')} (${esc(mk.spread ?? '—')} · ${esc(mk.spread_pct_of_sl ?? 0)}% SL)</strong></div>
      <div class="bt-deep-tile"><span>Last Engine Decision</span><strong>${esc(dec.action || 'WAITING')} · ${esc(dec.reason || '—')}</strong></div>
    `;

    // Equity Curve
    renderLiveEquitySvg(t.equity_curve || [], t.allocated_capital ?? client.allocated_capital);

    // Reconciled Trade History
    const trades = Array.isArray(t.trades) ? t.trades : [];
    const trTbody = document.getElementById('ac-trades-tbody');
    if (!trades.length) {
      trTbody.innerHTML = '<tr><td colspan="8" class="empty-cell">No closed trades reconciled yet</td></tr>';
    } else {
      trTbody.innerHTML = trades
        .map((tr) => {
          const p = Number(tr.pnl || 0);
          return `
            <tr>
              <td>#${esc(tr.deal_ticket)}</td>
              <td>${esc(shared().fmtIsoToBdt(tr.closed_at))}</td>
              <td><span class="pill ${tr.direction === 'BUY' ? 'pill-emerald' : 'pill-rose'}">${esc(tr.direction)}</span></td>
              <td>${esc(tr.lot)}</td>
              <td>${esc(tr.entry_price)} &rarr; ${esc(tr.exit_price)}</td>
              <td>${esc(tr.risk_tier || '—')}</td>
              <td class="${p >= 0 ? 'bt-pos' : 'bt-neg'}"><strong>${p >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(p)))}</strong></td>
              <td><strong>${esc(fmtMoney(tr.balance_after))}</strong></td>
            </tr>`;
        })
        .join('');
    }

    // Live Decision & Alert Log
    const events = Array.isArray(t.events) ? t.events : [];
    const evEl = document.getElementById('ac-events-list');
    if (!events.length) {
      evEl.innerHTML = '<div class="empty-banner">No engine events logged yet.</div>';
    } else {
      evEl.innerHTML = events
        .map((ev) => {
          const cls = ev.severity === 'error' ? 'pill-rose' : ev.severity === 'warn' ? 'pill-amber' : ev.severity === 'success' ? 'pill-emerald' : 'pill-neutral';
          return `
            <div class="bt-blocked-row">
              <span class="pill ${cls}">${esc(ev.event_type)}</span>
              <span style="color:var(--text-muted);">${esc(shared().fmtIsoToBdt(ev.created_at))}</span>
              <span>${esc(ev.message)}</span>
            </div>`;
        })
        .join('');
    }
  }

  // ---------- Excel Export for Live Algo Client ----------
  function exportClientExcel(client) {
    const t = client.telemetry || {};
    const xmlEsc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const sheet = (name, hdrs, rows) => {
      const cell = (val, h) =>
        `<Cell${h ? ' ss:StyleID="h"' : ''}><Data ss:Type="${!h && typeof val === 'number' && Number.isFinite(val) ? 'Number' : 'String'}">${xmlEsc(val)}</Data></Cell>`;
      return `<Worksheet ss:Name="${xmlEsc(name)}"><Table><Row>${hdrs.map((x) => cell(x, true)).join('')}</Row>${rows.map((r) => `<Row>${r.map((c) => cell(c, false)).join('')}</Row>`).join('')}</Table></Worksheet>`;
    };
    const trades = (t.trades || []).map((tr) => [
      Number(tr.deal_ticket), shared().fmtIsoToBdt(tr.closed_at), tr.direction, Number(tr.lot), Number(tr.entry_price), Number(tr.exit_price), tr.risk_tier || '', Number(tr.pnl), Number(tr.balance_after),
    ]);
    const events = (t.events || []).map((ev) => [shared().fmtIsoToBdt(ev.created_at), ev.event_type, ev.severity, ev.message]);
    const xml = `<?xml version="1.0"?><?mso-application progid="Excel.Sheet"?><Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Styles><Style ss:ID="h"><Font ss:Bold="1"/></Style></Styles>${sheet('Summary', ['Metric', 'Value'], [['Client', `#${client.id} ${client.name}`], ['Symbol / TF', `${client.symbol} ${client.timeframe}`], ['Magic Number', client.magic_number], ['Status', t.status || client.status], ['Allocated Capital', Number(client.allocated_capital)], ['Valuation Equity', Number(t.valuation_equity ?? client.allocated_capital)], ['Net PnL', Number(t.net_pnl ?? 0)], ['Current Risk Stage', t.current_tier || '']])}${sheet('Live Trades', ['Deal #', 'Closed (BDT)', 'Direction', 'Lot', 'Entry', 'Exit', 'Stage', 'PnL ($)', 'Balance After ($)'], trades)}${sheet('Events', ['Time (BDT)', 'Type', 'Severity', 'Message'], events)}</Workbook>`;
    const blob = new Blob([xml], { type: 'application/vnd.ms-excel;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `AlgoClient_${client.id}_${client.symbol}.xls`.replace(/[^a-zA-Z0-9._-]/g, '_');
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
    shared().showToast(`Exported Live Algo #${client.id} Excel report`);
  }

  // ---------- API Loaders ----------
  async function loadClients() {
    try {
      const res = await shared().api('/algo-clients');
      if (res.success && res.data) {
        ac.clients = res.data.clients || [];
        ac.activeSymbols = res.data.active_symbols || [];
        ac.totalAllocated = Number(res.data.total_allocated || 0);
        ac.liveBalanceUsd = res.data.live_balance_usd;
        ac.unallocatedUsd = res.data.unallocated_balance_usd;
        ac.accountMode = res.data.mt5_account_mode || 'UNKNOWN';
        updateHeaderAllocationBar();
        renderClientsList();
      }
    } catch (err) {
      shared().showToast(err.message || 'Failed loading Algo Clients', true);
    }
  }

  async function openSupervision(clientId) {
    ac.activeClientId = clientId;
    setView('detail');
    stopPolling();

    const fetchOne = async () => {
      try {
        const res = await shared().api(`/algo-clients/${clientId}`);
        if (res.success && res.data && res.data.client) {
          ac.liveBalanceUsd = res.data.live_balance_usd;
          ac.accountMode = res.data.mt5_account_mode || ac.accountMode;
          updateHeaderAllocationBar();
          renderSupervision(res.data.client);
        }
      } catch (err) {
        stopPolling();
        shared().showToast(err.message || 'Failed loading client supervision', true);
      }
    };

    await fetchOne();
    ac.pollTimer = setInterval(fetchOne, 3000);
  }

  async function sendAction(clientId, actionName, extra = {}) {
    try {
      const res = await shared().api(`/algo-clients/${clientId}/action`, {
        method: 'POST',
        body: { action: actionName, ...extra },
      });
      shared().showToast(res.message || `Action ${actionName} queued`);
      if (ac.view === 'detail' && ac.activeClientId === clientId) {
        setTimeout(() => openSupervision(clientId), 1200);
      }
      await loadClients();
    } catch (err) {
      shared().showToast(err.message || `Failed ${actionName}`, true);
    }
  }

  async function deleteClient(clientId) {
    if (!confirm(`Permanently delete stopped Algo Client #${clientId}?`)) return;
    try {
      await shared().api(`/algo-clients/${clientId}`, { method: 'DELETE' });
      shared().showToast(`Deleted Algo Client #${clientId}`);
      if (ac.activeClientId === clientId) {
        ac.activeClientId = null;
        setView('list');
      }
      await loadClients();
    } catch (err) {
      shared().showToast(err.message || 'Failed deleting Algo Client', true);
    }
  }

  async function loadBlueprintsAndSymbols() {
    const api = shared().api;
    const [symRes, rmRes, ddRes, stRes, psRes] = await Promise.all([
      api('/mt5/symbols').catch(() => ({ data: [] })),
      api('/risk-models').catch(() => ({ data: [] })),
      api('/daily-drawdown-models').catch(() => ({ data: [] })),
      api('/strategies').catch(() => ({ data: [] })),
      api('/position-sizers').catch(() => ({ data: [] })),
    ]);
    ac.symbols = symRes.data || [];
    ac.riskModels = rmRes.data || [];
    ac.ddModels = ddRes.data || [];
    ac.strategies = stRes.data || [];
    ac.positionSizers = psRes.data || [];

    const fillSel = (id, list) => {
      document.getElementById(id).innerHTML = list.map((m) => `<option value="${shared().esc(m.model_id)}">${shared().esc(m.display_name)}</option>`).join('');
    };
    fillSel('ac-risk-model-select', ac.riskModels);
    fillSel('ac-dd-model-select', ac.ddModels);
    fillSel('ac-strategy-select', ac.strategies);

    applyRiskBp(document.getElementById('ac-risk-model-select').value);
    applyDdBp(document.getElementById('ac-dd-model-select').value);
    applyStratBp(document.getElementById('ac-strategy-select').value);
    const ps = ac.positionSizers[0];
    if (ps && ps.default_config) document.getElementById('ac-ps-tolerance').value = ps.default_config.risk_tolerance ?? 2.0;

    // Pick first available non-active symbol (preferring BTCUSDm if free)
    const activeSet = new Set((ac.activeSymbols || []).map((s) => s.toUpperCase()));
    const symInput = document.getElementById('ac-symbol-search');
    const freeBtc = ac.symbols.find((s) => /^BTCUSD/i.test(s.name) && !activeSet.has(s.name.toUpperCase()));
    const firstFree = ac.symbols.find((s) => !activeSet.has(s.name.toUpperCase()));
    symInput.value = (freeBtc && freeBtc.name) || (firstFree && firstFree.name) || '';
  }

  function wireEvents() {
    document.querySelectorAll('[data-ac-step]').forEach((b) => b.addEventListener('click', () => setStep(Number(b.dataset.acStep))));
    document.getElementById('btn-ac-prev').addEventListener('click', () => setStep(ac.step - 1));
    document.getElementById('btn-ac-next').addEventListener('click', () => setStep(ac.step + 1));

    const symInput = document.getElementById('ac-symbol-search');
    const symDd = document.getElementById('ac-symbol-dropdown');
    symInput.addEventListener('focus', () => renderSymbolDropdown(symInput.value));
    symInput.addEventListener('input', () => renderSymbolDropdown(symInput.value));
    symDd.addEventListener('click', (e) => {
      const opt = e.target.closest('[data-ac-pick-sym]');
      if (!opt) return;
      symInput.value = opt.dataset.acPickSym;
      symDd.classList.add('hidden');
      updateReviewStrip();
    });
    document.addEventListener('click', (e) => {
      if (!e.target.closest('.ac-symbol-field')) symDd.classList.add('hidden');
    });

    document.getElementById('ac-rm-capital').addEventListener('input', updateAllocBadge);
    document.getElementById('btn-ac-autoscale').addEventListener('click', () => autoScaleToCapital(false));
    document.getElementById('ac-dd-reset-hour').addEventListener('input', updateDdResetBadge);
    document.getElementById('ac-risk-model-select').addEventListener('change', (e) => applyRiskBp(e.target.value));
    document.getElementById('ac-dd-model-select').addEventListener('change', (e) => applyDdBp(e.target.value));
    document.getElementById('ac-strategy-select').addEventListener('change', (e) => applyStratBp(e.target.value));

    document.getElementById('btn-ac-new-wizard').addEventListener('click', async () => {
      await loadClients();
      await loadBlueprintsAndSymbols();
      document.getElementById('ac-name').value = '';
      setStep(1);
      setView('wizard');
    });
    document.getElementById('btn-ac-cancel-wizard').addEventListener('click', () => setView('list'));
    document.getElementById('btn-ac-back-list').addEventListener('click', async () => {
      setView('list');
      await loadClients();
    });
    document.getElementById('btn-ac-refresh').addEventListener('click', () => {
      if (ac.view === 'detail' && ac.activeClientId) openSupervision(ac.activeClientId);
      else loadClients();
    });

    document.getElementById('ac-wizard-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = collectWizardPayload();
      const err = validateWizard(payload);
      if (err) {
        setStep(err.step);
        shared().showToast(err.msg, true);
        const f = document.getElementById(err.focusId);
        if (f) setTimeout(() => f.focus(), 60);
        return;
      }
      const btn = document.getElementById('btn-ac-submit');
      const loader = document.getElementById('ac-submit-loader');
      btn.disabled = true;
      btn.textContent = 'Starting...';
      loader.classList.remove('hidden');
      try {
        const res = await shared().api('/algo-clients', { method: 'POST', body: payload });
        shared().showToast(res.message || 'Algo Client started');
        await loadClients();
        if (res.data && res.data.client && res.data.client.id) {
          openSupervision(res.data.client.id);
        }
      } catch (errResp) {
        shared().showToast(errResp.message || 'Failed creating Algo Client', true);
      } finally {
        btn.disabled = false;
        btn.textContent = 'Create & Start Algo Client';
        loader.classList.add('hidden');
      }
    });

    document.getElementById('ac-clients-container').addEventListener('click', (e) => {
      const openBtn = e.target.closest('[data-ac-open]');
      if (openBtn) { openSupervision(Number(openBtn.dataset.acOpen)); return; }
      const delBtn = e.target.closest('[data-ac-del]');
      if (delBtn) deleteClient(Number(delBtn.dataset.acDel));
    });

    document.getElementById('btn-ac-pause').addEventListener('click', () => ac.activeClientId && sendAction(ac.activeClientId, 'pause'));
    document.getElementById('btn-ac-resume').addEventListener('click', () => ac.activeClientId && sendAction(ac.activeClientId, 'resume'));
    document.getElementById('btn-ac-stop').addEventListener('click', () => {
      if (ac.activeClientId && confirm('Stop this Algo Client? (Option A: halts new entries; existing open trades remain managed by broker SL/TP.)')) {
        sendAction(ac.activeClientId, 'stop');
      }
    });
    document.getElementById('btn-ac-force-close').addEventListener('click', () => {
      if (ac.activeClientId && confirm('FORCE CLOSE all open MT5 positions for this Algo Client Magic Number at market price?')) {
        sendAction(ac.activeClientId, 'force_close');
      }
    });
    document.getElementById('btn-ac-rollover').addEventListener('click', () => {
      if (ac.activeClientId && confirm('Execute Manual Rollover to lock cycle profits and restart fresh cycle?')) {
        sendAction(ac.activeClientId, 'rollover');
      }
    });
    document.getElementById('btn-ac-delete').addEventListener('click', () => ac.activeClientId && deleteClient(ac.activeClientId));
    document.getElementById('btn-ac-excel').addEventListener('click', () => ac.activeClientData && exportClientExcel(ac.activeClientData));

    // Edit Config Modal
    document.getElementById('btn-ac-edit-cfg').addEventListener('click', () => {
      const c = ac.activeClientData;
      if (!c) return;
      const cfg = c.config || {};
      const rc = cfg.risk_config || {};
      const dd = cfg.daily_drawdown_config || {};
      const st = cfg.strategy_config || {};
      const ps = cfg.position_sizer_config || {};
      document.getElementById('edit-ac-capital').value = rc.allocated_capital ?? c.allocated_capital;
      document.getElementById('edit-ac-target').value = rc.profit_target ?? 2200;
      document.getElementById('edit-ac-floor').value = rc.terminal_floor ?? 1800;
      document.getElementById('edit-ac-max-open').value = rc.max_open_trades ?? 1;
      document.getElementById('edit-ac-tol').value = ps.risk_tolerance ?? 2.0;
      document.getElementById('edit-ac-rr').value = st.rr_ratio ?? 1.5;
      document.getElementById('edit-ac-max-trades').value = dd.max_trades_daily ?? 6;
      document.getElementById('edit-ac-max-losses').value = dd.max_daily_losses ?? 4;
      document.getElementById('modal-edit-algo').classList.remove('hidden');
    });

    document.getElementById('form-edit-algo').addEventListener('submit', async (e) => {
      e.preventDefault();
      const c = ac.activeClientData;
      if (!c) return;
      const cfg = JSON.parse(JSON.stringify(c.config || {}));
      cfg.risk_config = cfg.risk_config || {};
      cfg.daily_drawdown_config = cfg.daily_drawdown_config || {};
      cfg.strategy_config = cfg.strategy_config || {};
      cfg.position_sizer_config = cfg.position_sizer_config || {};

      cfg.risk_config.allocated_capital = parseFloat(document.getElementById('edit-ac-capital').value);
      cfg.risk_config.profit_target = parseFloat(document.getElementById('edit-ac-target').value);
      cfg.risk_config.terminal_floor = parseFloat(document.getElementById('edit-ac-floor').value);
      cfg.risk_config.max_open_trades = parseInt(document.getElementById('edit-ac-max-open').value, 10);
      cfg.risk_config.rr_ratio = parseFloat(document.getElementById('edit-ac-rr').value);
      cfg.strategy_config.rr_ratio = parseFloat(document.getElementById('edit-ac-rr').value);
      cfg.position_sizer_config.risk_tolerance = parseFloat(document.getElementById('edit-ac-tol').value);
      cfg.daily_drawdown_config.max_trades_daily = parseInt(document.getElementById('edit-ac-max-trades').value, 10);
      cfg.daily_drawdown_config.max_daily_losses = parseInt(document.getElementById('edit-ac-max-losses').value, 10);

      try {
        const res = await shared().api(`/algo-clients/${c.id}/config`, { method: 'POST', body: cfg });
        document.getElementById('modal-edit-algo').classList.add('hidden');
        shared().showToast(res.message || 'Client config updated');
        await loadClients();
        openSupervision(c.id);
      } catch (err) {
        shared().showToast(err.message || 'Failed updating client config', true);
      }
    });
  }

  window.AlgoClientsUI = {
    async onOpen() {
      if (!ac.initialized) {
        ac.initialized = true;
        wireEvents();
      }
      setView('list');
      await loadClients();
    },
    onLeave() {
      stopPolling();
    },
    async startWizardWithBlueprint(kind, modelId) {
      if (!ac.initialized) {
        ac.initialized = true;
        wireEvents();
      }
      await loadClients();
      await loadBlueprintsAndSymbols();
      if (kind === 'risk' && modelId) {
        document.getElementById('ac-risk-model-select').value = modelId;
        applyRiskBp(modelId);
      } else if (kind === 'dd' && modelId) {
        document.getElementById('ac-dd-model-select').value = modelId;
        applyDdBp(modelId);
      } else if (kind === 'strategy' && modelId) {
        document.getElementById('ac-strategy-select').value = modelId;
        applyStratBp(modelId);
      }
      document.getElementById('ac-name').value = '';
      setStep(1);
      setView('wizard');
    },
  };
})();
