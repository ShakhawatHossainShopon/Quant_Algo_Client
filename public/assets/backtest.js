(function () {
  'use strict';

  const shared = () => window.QuantShared;

  const bt = {
    initialized: false,
    step: 1,
    symbols: [],
    riskModels: [],
    ddModels: [],
    strategies: [],
    positionSizers: [],
    jobs: [],
    activeJobId: null,
    pollTimer: null,
  };

  function isoDateOffset(daysAgo) {
    const d = new Date(Date.now() - daysAgo * 86400000);
    return d.toISOString().slice(0, 10);
  }

  function setQuickDates(days) {
    document.getElementById('bt-date-from').value = isoDateOffset(days);
    document.getElementById('bt-date-to').value = isoDateOffset(0);
    updateReviewStrip();
  }

  function setStep(n) {
    bt.step = Math.min(4, Math.max(1, n));
    document.querySelectorAll('[data-bt-pane]').forEach((el) => {
      el.classList.toggle('hidden', Number(el.dataset.btPane) !== bt.step);
    });
    document.querySelectorAll('[data-bt-step]').forEach((pill) => {
      const sn = Number(pill.dataset.btStep);
      pill.classList.toggle('active', sn === bt.step);
      pill.classList.toggle('done', sn < bt.step);
    });
    document.getElementById('btn-bt-prev').classList.toggle('hidden', bt.step === 1);
    document.getElementById('btn-bt-next').classList.toggle('hidden', bt.step === 4);
    document.getElementById('btn-bt-submit').classList.toggle('hidden', bt.step !== 4);
    if (bt.step === 2) updateAllocatedPctBadge();
    if (bt.step === 3) updateDdResetBadge();
    if (bt.step === 4) updateReviewStrip();
  }

  function updateAllocatedPctBadge() {
    const badge = document.getElementById('bt-alloc-pct-badge');
    const cap = parseFloat(document.getElementById('bt-rm-capital').value) || 0;
    const liveBal = shared().getLiveBalanceUsd();
    if (liveBal && liveBal > 0 && cap > 0) {
      const pct = ((cap / liveBal) * 100).toFixed(1);
      badge.textContent = `Allocated: ${pct}% of Live MT5 ($${liveBal.toLocaleString('en-US')})`;
      badge.className = Number(pct) > 100 ? 'pill pill-amber' : 'pill pill-indigo';
    } else {
      badge.textContent = `Allocated: ${shared().fmtMoney(cap)}`;
      badge.className = 'pill pill-indigo';
    }
  }

  function updateDdResetBadge() {
    const hr = parseInt(document.getElementById('bt-dd-reset-hour').value, 10) || 0;
    document.getElementById('bt-dd-reset-badge').textContent = `Auto Reset: ${shared().fmtBdtHour(hr)}`;
  }

  function renderTierRows(tbodyId, tiers, type) {
    const esc = shared().esc;
    const tbody = document.getElementById(tbodyId);
    tbody.innerHTML = (tiers || [])
      .map((t, idx) => {
        const step = Number(t.step ?? idx + 1);
        if (type === 'profit') {
          return `
            <tr data-bt-tier="profit" data-step="${step}">
              <td><span class="rm-step-badge">${esc(step)}</span></td>
              <td><input type="number" step="0.01" class="rm-table-input" data-f="min" value="${esc(t.min)}" required /></td>
              <td><input type="number" step="0.01" class="rm-table-input" data-f="max" value="${esc(t.max)}" required /></td>
              <td><input type="number" step="0.01" class="rm-table-input" data-f="cushion" value="${esc(t.cushion)}" required /></td>
              <td><input type="number" step="0.01" min="0.01" class="rm-table-input" data-f="risk" value="${esc(t.risk)}" required /></td>
            </tr>`;
        }
        return `
          <tr data-bt-tier="dd" data-step="${step}">
            <td><span class="rm-step-badge">${esc(step)}</span></td>
            <td><input type="number" step="0.01" class="rm-table-input" data-f="max" value="${esc(t.max)}" required /></td>
            <td><input type="number" step="0.01" class="rm-table-input" data-f="min" value="${esc(t.min)}" required /></td>
            <td><input type="number" step="0.01" class="rm-table-input" data-f="cushion" value="${esc(t.cushion)}" required /></td>
            <td><input type="number" step="0.01" min="0.01" class="rm-table-input" data-f="risk" value="${esc(t.risk)}" required /></td>
          </tr>`;
      })
      .join('');
  }

  function autoScaleRiskToCapital() {
    const cap = parseFloat(document.getElementById('bt-rm-capital').value);
    if (!Number.isFinite(cap) || cap <= 0) return;
    const scale = cap / 2000.0;
    const r2 = (v) => Math.round(v * 100) / 100;

    document.getElementById('bt-rm-target').value = r2(2200 * scale);
    document.getElementById('bt-rm-floor').value = r2(1800 * scale);
    renderTierRows('bt-profit-tiers-tbody', [
      { step: 1, min: r2(2000 * scale), max: r2(2080 * scale), cushion: r2(80 * scale), risk: r2(20 * scale) },
      { step: 2, min: r2(2080 * scale), max: r2(2140 * scale), cushion: r2(60 * scale), risk: r2(15 * scale) },
      { step: 3, min: r2(2140 * scale), max: r2(2180 * scale), cushion: r2(40 * scale), risk: r2(10 * scale) },
      { step: 4, min: r2(2180 * scale), max: r2(2200 * scale), cushion: r2(20 * scale), risk: r2(5 * scale) },
    ], 'profit');
    renderTierRows('bt-dd-tiers-tbody', [
      { step: 1, max: r2(2000 * scale), min: r2(1920 * scale), cushion: r2(-80 * scale), risk: r2(20 * scale) },
      { step: 2, max: r2(1920 * scale), min: r2(1860 * scale), cushion: r2(-60 * scale), risk: r2(15 * scale) },
      { step: 3, max: r2(1860 * scale), min: r2(1820 * scale), cushion: r2(-40 * scale), risk: r2(10 * scale) },
      { step: 4, max: r2(1820 * scale), min: r2(1800 * scale), cushion: r2(-20 * scale), risk: r2(5 * scale) },
    ], 'dd');
    updateAllocatedPctBadge();
    shared().showToast(`Scaled Risk Ladder proportionally to ${shared().fmtMoney(cap)}`);
  }

  function applyRiskBlueprint(modelId) {
    const m = bt.riskModels.find((x) => x.model_id === modelId) || bt.riskModels[0];
    if (!m) return;
    const c = m.saved_config || m.default_config || {};
    document.getElementById('bt-rm-capital').value = c.allocated_capital ?? 2000;
    document.getElementById('bt-rm-target').value = c.profit_target ?? 2200;
    document.getElementById('bt-rm-floor').value = c.terminal_floor ?? 1800;
    document.getElementById('bt-rm-max-open').value = c.max_open_trades ?? 1;
    renderTierRows('bt-profit-tiers-tbody', c.profit_tiers || [], 'profit');
    renderTierRows('bt-dd-tiers-tbody', c.dd_tiers || [], 'dd');
    updateAllocatedPctBadge();
  }

  function applyDdBlueprint(modelId) {
    const m = bt.ddModels.find((x) => x.model_id === modelId) || bt.ddModels[0];
    if (!m) return;
    const c = m.saved_config || m.default_config || {};
    document.getElementById('bt-dd-reset-hour').value = c.reset_hour_bdt ?? 3;
    document.getElementById('bt-dd-max-trades').value = c.max_trades_daily ?? 6;
    document.getElementById('bt-dd-max-losses').value = c.max_daily_losses ?? 4;
    document.getElementById('bt-dd-min-trades-wr').value = c.min_trades_for_win_rate ?? 5;
    document.getElementById('bt-dd-min-wr').value = c.min_win_rate_pct ?? 40;
    updateDdResetBadge();
  }

  function applyStrategyBlueprint(modelId) {
    const m = bt.strategies.find((x) => x.model_id === modelId) || bt.strategies[0];
    if (!m) return;
    const c = m.saved_config || m.default_config || {};
    document.getElementById('bt-st-fast-ema').value = c.fast_ema ?? 20;
    document.getElementById('bt-st-slow-ema').value = c.slow_ema ?? 50;
    document.getElementById('bt-st-atr-period').value = c.atr_period ?? 14;
    document.getElementById('bt-st-atr-mult').value = c.atr_sl_multiplier ?? 1.5;
    document.getElementById('bt-st-rr').value = c.rr_ratio ?? 1.5;
    document.getElementById('bt-st-spread').value = c.max_spread_to_sl_pct ?? 0.15;
  }

  function applySizerBlueprint() {
    const m = bt.positionSizers[0];
    if (!m) return;
    const c = m.saved_config || m.default_config || {};
    document.getElementById('bt-ps-tolerance').value = c.risk_tolerance ?? 2.0;
  }

  function updateReviewStrip() {
    const esc = shared().esc;
    const sym = document.getElementById('bt-symbol-search').value.trim() || '—';
    const tf = document.getElementById('bt-timeframe').value;
    const df = document.getElementById('bt-date-from').value;
    const dt = document.getElementById('bt-date-to').value;
    const cap = parseFloat(document.getElementById('bt-rm-capital').value) || 0;
    const rr = parseFloat(document.getElementById('bt-st-rr').value) || 1.5;
    const tol = parseFloat(document.getElementById('bt-ps-tolerance').value) || 2.0;
    const roll = document.getElementById('bt-auto-rollover').checked ? 'Auto-Rollover' : 'Halt at Target';
    document.getElementById('bt-review-strip').innerHTML = `
      <div class="rm-summary-chip"><span>Asset</span><strong>${esc(sym)} (${esc(tf)})</strong></div>
      <div class="rm-summary-chip"><span>Window</span><strong>${esc(df)} &rarr; ${esc(dt)}</strong></div>
      <div class="rm-summary-chip"><span>Capital</span><strong>${esc(shared().fmtMoney(cap))} · ${esc(roll)}</strong></div>
      <div class="rm-summary-chip"><span>R:R / Sizer Tol</span><strong>1:${esc(rr)} · &plusmn;${esc(shared().fmtMoney(tol))}</strong></div>
    `;
  }

  function collectWizardPayload() {
    const readTiers = (type) =>
      Array.from(document.querySelectorAll(`tr[data-bt-tier="${type}"]`)).map((tr) => ({
        step: parseInt(tr.dataset.step, 10),
        min: parseFloat(tr.querySelector('[data-f="min"]').value),
        max: parseFloat(tr.querySelector('[data-f="max"]').value),
        cushion: parseFloat(tr.querySelector('[data-f="cushion"]').value),
        risk: parseFloat(tr.querySelector('[data-f="risk"]').value),
      }));

    const rr = parseFloat(document.getElementById('bt-st-rr').value);
    return {
      run_name: document.getElementById('bt-run-name').value.trim(),
      symbol: document.getElementById('bt-symbol-search').value.trim(),
      timeframe: document.getElementById('bt-timeframe').value,
      date_from: document.getElementById('bt-date-from').value,
      date_to: document.getElementById('bt-date-to').value,
      auto_rollover: document.getElementById('bt-auto-rollover').checked,
      risk_model_id: document.getElementById('bt-risk-model-select').value || 'four_step_dynamic_risk_model',
      risk_config: {
        allocated_capital: parseFloat(document.getElementById('bt-rm-capital').value),
        profit_target: parseFloat(document.getElementById('bt-rm-target').value),
        terminal_floor: parseFloat(document.getElementById('bt-rm-floor').value),
        rr_ratio: rr,
        max_open_trades: parseInt(document.getElementById('bt-rm-max-open').value, 10),
        profit_tiers: readTiers('profit'),
        dd_tiers: readTiers('dd'),
      },
      position_sizer_id: (bt.positionSizers[0] && bt.positionSizers[0].model_id) || 'universal_position_sizer',
      position_sizer_config: {
        risk_tolerance: parseFloat(document.getElementById('bt-ps-tolerance').value),
      },
      daily_drawdown_id: document.getElementById('bt-dd-model-select').value || 'daily_trade_safeguard',
      daily_drawdown_config: {
        reset_hour_bdt: parseInt(document.getElementById('bt-dd-reset-hour').value, 10),
        max_trades_daily: parseInt(document.getElementById('bt-dd-max-trades').value, 10),
        max_daily_losses: parseInt(document.getElementById('bt-dd-max-losses').value, 10),
        min_trades_for_win_rate: parseInt(document.getElementById('bt-dd-min-trades-wr').value, 10),
        min_win_rate_pct: parseFloat(document.getElementById('bt-dd-min-wr').value),
      },
      strategy_id: document.getElementById('bt-strategy-select').value || 'ema_trend_pullback_atr',
      strategy_config: {
        fast_ema: parseInt(document.getElementById('bt-st-fast-ema').value, 10),
        slow_ema: parseInt(document.getElementById('bt-st-slow-ema').value, 10),
        atr_period: parseInt(document.getElementById('bt-st-atr-period').value, 10),
        atr_sl_multiplier: parseFloat(document.getElementById('bt-st-atr-mult').value),
        rr_ratio: rr,
        max_spread_to_sl_pct: parseFloat(document.getElementById('bt-st-spread').value),
      },
    };
  }

  // ---------- Searchable Symbol Picker ----------
  function renderSymbolDropdown(query) {
    const esc = shared().esc;
    const dd = document.getElementById('bt-symbol-dropdown');
    const q = (query || '').trim().toLowerCase();
    const filtered = q
      ? bt.symbols.filter(
          (s) =>
            (s.name || '').toLowerCase().includes(q) ||
            (s.description || '').toLowerCase().includes(q) ||
            (s.category || '').toLowerCase().includes(q)
        )
      : bt.symbols.slice(0, 40);

    if (filtered.length === 0) {
      dd.innerHTML = `<div class="bt-sym-option"><span>No matching MT5 symbols</span></div>`;
    } else {
      dd.innerHTML = filtered
        .slice(0, 40)
        .map(
          (s) => `
          <div class="bt-sym-option" data-pick-sym="${esc(s.name)}">
            <div><strong>${esc(s.name)}</strong><span class="bt-sym-desc">${esc(s.description || '')}</span></div>
            ${s.category ? `<span class="pill pill-neutral">${esc(s.category)}</span>` : ''}
          </div>`
        )
        .join('');
    }
    dd.classList.remove('hidden');
  }

  // ---------- Pure Light-Mode Interactive SVG Equity Curve ----------
  function renderEquityChart(points, allocatedCapital) {
    const svg = document.getElementById('bt-equity-svg');
    const tooltip = document.getElementById('bt-chart-tooltip');
    const esc = shared().esc;
    const fmtMoney = shared().fmtMoney;
    tooltip.classList.add('hidden');

    if (!Array.isArray(points) || points.length < 2) {
      svg.innerHTML = `<text x="410" y="140" text-anchor="middle" fill="#64748B" font-size="13">Not enough closed trades to plot equity curve</text>`;
      return;
    }

    const W = 820;
    const H = 280;
    const padL = 66;
    const padR = 20;
    const padT = 20;
    const padB = 32;
    const plotW = W - padL - padR;
    const plotH = H - padT - padB;

    const equities = points.map((p) => Number(p.equity));
    equities.push(Number(allocatedCapital));
    let minY = Math.min(...equities);
    let maxY = Math.max(...equities);
    const span = Math.max(10, maxY - minY);
    minY = minY - span * 0.1;
    maxY = maxY + span * 0.1;

    const xOf = (idx) => padL + (idx / Math.max(1, points.length - 1)) * plotW;
    const yOf = (val) => padT + (1 - (val - minY) / (maxY - minY)) * plotH;

    // Horizontal gridlines (4 ticks)
    let gridHtml = '';
    for (let g = 0; g <= 4; g++) {
      const val = minY + ((maxY - minY) * g) / 4;
      const y = yOf(val).toFixed(1);
      gridHtml += `<line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="#E2E8F0" stroke-width="1" />`;
      gridHtml += `<text x="${padL - 8}" y="${Number(y) + 4}" text-anchor="end" fill="#64748B" font-size="11">${esc(fmtMoney(val))}</text>`;
    }

    const baseLineY = yOf(Number(allocatedCapital)).toFixed(1);
    const coords = points.map((p, idx) => ({ x: xOf(idx), y: yOf(Number(p.equity)), p, idx }));
    const linePath = coords.map((c, idx) => `${idx === 0 ? 'M' : 'L'}${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ');
    const areaPath = `${linePath} L${coords[coords.length - 1].x.toFixed(1)},${(H - padB).toFixed(1)} L${coords[0].x.toFixed(1)},${(H - padB).toFixed(1)} Z`;

    const dotsHtml = coords
      .map((c) => {
        if (c.p.outcome === 'START') {
          return `<circle cx="${c.x.toFixed(1)}" cy="${c.y.toFixed(1)}" r="4" fill="#4F46E5" stroke="#FFFFFF" stroke-width="1.5" data-pt-idx="${c.idx}" />`;
        }
        const isWin = Number(c.p.pnl) > 0;
        const fill = isWin ? '#059669' : '#E11D48';
        return `<circle class="bt-dot-hit" cx="${c.x.toFixed(1)}" cy="${c.y.toFixed(1)}" r="5" fill="${fill}" stroke="#FFFFFF" stroke-width="1.5" style="cursor:pointer;" data-pt-idx="${c.idx}" />`;
      })
      .join('');

    svg.innerHTML = `
      <defs>
        <linearGradient id="btEqGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#4F46E5" stop-opacity="0.16" />
          <stop offset="100%" stop-color="#4F46E5" stop-opacity="0.01" />
        </linearGradient>
      </defs>
      ${gridHtml}
      <line x1="${padL}" y1="${baseLineY}" x2="${W - padR}" y2="${baseLineY}" stroke="#94A3B8" stroke-dasharray="4 4" stroke-width="1" />
      <path d="${areaPath}" fill="url(#btEqGrad)" />
      <path d="${linePath}" fill="none" stroke="#4F46E5" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" />
      ${dotsHtml}
      <text x="${padL}" y="${H - 8}" fill="#64748B" font-size="11">Start</text>
      <text x="${W - padR}" y="${H - 8}" text-anchor="end" fill="#64748B" font-size="11">Trade #${points.length - 1}</text>
    `;

    const wrap = document.getElementById('bt-equity-chart-wrap');
    svg.querySelectorAll('[data-pt-idx]').forEach((circle) => {
      circle.addEventListener('mouseenter', () => {
        const idx = Number(circle.dataset.ptIdx);
        const pt = points[idx];
        if (!pt) return;
        const pnlNum = Number(pt.pnl || 0);
        const pnlStr = `${pnlNum >= 0 ? '+' : '-'}${fmtMoney(Math.abs(pnlNum))}`;
        tooltip.innerHTML =
          pt.outcome === 'START'
            ? `<strong>Start · Allocated Capital</strong><br/>Equity: <strong>${esc(fmtMoney(pt.equity))}</strong><br/>Time: ${esc(shared().fmtIsoToBdt(pt.time))}`
            : `<strong>Trade #${esc(pt.trade_no)} · ${esc(pt.direction)} (${esc(pt.outcome)})</strong><br/>
               Stage: <strong>${esc(pt.tier)}</strong><br/>
               Risk: ${esc(fmtMoney(pt.risk))} · Lot: ${esc(pt.lot)}<br/>
               PnL: <strong class="${pnlNum >= 0 ? 'bt-pos' : 'bt-neg'}">${esc(pnlStr)}</strong><br/>
               Equity: <strong>${esc(fmtMoney(pt.equity))}</strong>`;
        const rect = wrap.getBoundingClientRect();
        const cx = (coords[idx].x / W) * rect.width;
        const cy = (coords[idx].y / H) * rect.height;
        tooltip.classList.remove('hidden');
        tooltip.style.left = `${Math.min(Math.max(8, cx + 12), Math.max(8, rect.width - 205))}px`;
        tooltip.style.top = `${Math.max(8, cy - 70)}px`;
      });
      circle.addEventListener('mouseleave', () => tooltip.classList.add('hidden'));
    });
  }

  // ---------- Jobs List & Active Result View ----------
  function statusPillMeta(status) {
    switch ((status || '').toUpperCase()) {
      case 'COMPLETED': return { text: 'Completed', cls: 'pill-emerald' };
      case 'RUNNING': return { text: 'Running on MT5...', cls: 'pill-indigo' };
      case 'QUEUED': return { text: 'Queued', cls: 'pill-amber' };
      default: return { text: 'Failed', cls: 'pill-rose' };
    }
  }

  function renderJobsList() {
    const esc = shared().esc;
    const fmtMoney = shared().fmtMoney;
    const listEl = document.getElementById('bt-jobs-list');
    if (!bt.jobs.length) {
      listEl.innerHTML = '<div class="empty-banner">No backtest runs yet. Launch your first real MT5 backtest above.</div>';
      return;
    }

    listEl.innerHTML = bt.jobs
      .map((j) => {
        const sm = statusPillMeta(j.status);
        const s = j.summary || null;
        const pnlText = s
          ? `${Number(s.net_pnl) >= 0 ? '+' : '-'}${fmtMoney(Math.abs(Number(s.net_pnl)))} (${s.total_trades}T)`
          : sm.text;
        const pnlCls = s ? (Number(s.net_pnl) >= 0 ? 'bt-pos' : 'bt-neg') : '';
        return `
          <div class="bt-job-item ${j.id === bt.activeJobId ? 'active' : ''}" data-open-job="${j.id}">
            <div class="bt-job-top">
              <div class="bt-job-title">#${esc(j.id)} ${esc(j.run_name)}</div>
              <span class="pill ${sm.cls}">${esc(sm.text)}</span>
            </div>
            <div class="bt-job-sub">
              <span>${esc(j.symbol)} · ${esc(j.timeframe)} · ${esc(j.date_from)}</span>
              <strong class="${pnlCls}">${esc(pnlText)}</strong>
            </div>
          </div>`;
      })
      .join('');
  }

  function renderActiveJob(job) {
    const esc = shared().esc;
    const fmtMoney = shared().fmtMoney;
    document.getElementById('bt-result-empty').classList.add('hidden');
    document.getElementById('bt-result-body').classList.remove('hidden');

    document.getElementById('bt-res-title').textContent = `#${job.id} · ${job.run_name}`;
    const sm = statusPillMeta(job.status);
    const pill = document.getElementById('bt-res-status-pill');
    pill.textContent = sm.text;
    pill.className = `pill ${sm.cls}`;
    document.getElementById('bt-res-meta').textContent = `${job.symbol} (${job.timeframe}) · ${job.date_from} to ${job.date_to} · Created ${shared().fmtIsoToBdt(job.created_at)}`;

    const isPending = job.status === 'QUEUED' || job.status === 'RUNNING';
    document.getElementById('bt-running-banner').classList.toggle('hidden', !isPending);
    if (isPending) {
      document.getElementById('bt-running-text').textContent =
        job.status === 'RUNNING'
          ? 'Executing on Laptop VPS MetaTrader 5 historical candles...'
          : 'Queued — waiting for next 3s Laptop VPS sync heartbeat...';
    }

    const errBanner = document.getElementById('bt-error-banner');
    if (job.status === 'FAILED') {
      errBanner.textContent = job.error_message || 'Backtest execution failed on Laptop VPS.';
      errBanner.classList.remove('hidden');
    } else {
      errBanner.classList.add('hidden');
    }

    const compView = document.getElementById('bt-completed-view');
    if (job.status !== 'COMPLETED' || !job.result || !job.result.summary) {
      compView.classList.add('hidden');
      return;
    }

    compView.classList.remove('hidden');
    const s = job.result.summary;
    const netNum = Number(s.net_pnl || 0);
    const netCls = netNum >= 0 ? 'bt-pos' : 'bt-neg';
    const netSign = netNum >= 0 ? '+' : '-';
    const allocPctStr = s.allocated_pct_of_main !== null && s.allocated_pct_of_main !== undefined
      ? `${s.allocated_pct_of_main}% of $${Number(s.live_balance_usd || 0).toLocaleString('en-US')}`
      : 'Isolated Capital';

    document.getElementById('bt-res-kpis').innerHTML = `
      <div class="bt-kpi-tile">
        <div class="kpi-label">Final Equity &amp; Net PnL</div>
        <div class="bt-kpi-val ${netCls}">${esc(fmtMoney(s.final_equity))}</div>
        <div class="kpi-sub">${netSign}${esc(fmtMoney(Math.abs(netNum)))} (${netSign}${esc(Math.abs(Number(s.return_pct || 0)))}%) · ${esc(s.bars_scanned)} bars</div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Ending Risk Stage &amp; Next Risk</div>
        <div class="bt-kpi-val">${esc(s.current_tier)}</div>
        <div class="kpi-sub">Next Trade Risk: <strong>${esc(fmtMoney(s.next_trade_risk))}</strong>${s.halt_reason ? ` · ${esc(s.halt_reason)}` : ''}${s.cycles_completed ? ` · Cycles: ${esc(s.cycles_completed)}` : ''}</div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Allocated % of Main Balance</div>
        <div class="bt-kpi-val">${esc(fmtMoney(s.allocated_capital))}</div>
        <div class="kpi-sub">${esc(allocPctStr)}</div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Win Rate &amp; Profit Factor</div>
        <div class="bt-kpi-val">${esc(s.win_rate_pct)}% · PF ${esc(s.profit_factor)}</div>
        <div class="kpi-sub">${esc(s.total_trades)} Trades (${esc(s.wins)}W / ${esc(s.losses)}L)</div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Max Drawdown &amp; Spread Paid</div>
        <div class="bt-kpi-val bt-neg">-${esc(fmtMoney(s.max_drawdown_usd))}</div>
        <div class="kpi-sub">Real MT5 Spread Paid: <strong>${esc(fmtMoney(s.total_spread_paid_usd))}</strong></div>
      </div>
      <div class="bt-kpi-tile">
        <div class="kpi-label">Blocked Entries</div>
        <div class="bt-kpi-val">${esc((s.blocked_daily_safeguard || 0) + (s.blocked_position_sizer || 0) + (s.blocked_spread_guard || 0))}</div>
        <div class="kpi-sub">Safeguard: ${esc(s.blocked_daily_safeguard || 0)} · Sizer: ${esc(s.blocked_position_sizer || 0)} · Spread: ${esc(s.blocked_spread_guard || 0)}</div>
      </div>
    `;

    renderEquityChart(job.result.equity_curve || [], s.allocated_capital);

    const trades = job.result.trades || [];
    const tbody = document.getElementById('bt-trades-tbody');
    if (!trades.length) {
      tbody.innerHTML = '<tr><td colspan="13" class="empty-cell">No trades triggered in this date window</td></tr>';
    } else {
      tbody.innerHTML = trades
        .map((t) => {
          const p = Number(t.pnl || 0);
          const pCls = p >= 0 ? 'bt-pos' : 'bt-neg';
          const outPill = t.outcome === 'WIN' ? 'pill-emerald' : t.outcome === 'LOSS' ? 'pill-rose' : 'pill-neutral';
          return `
            <tr>
              <td>${esc(t.trade_no)}</td>
              <td>${esc(shared().fmtIsoToBdt(t.entry_time))}</td>
              <td>${esc(shared().fmtIsoToBdt(t.exit_time))}</td>
              <td><span class="pill ${t.direction === 'BUY' ? 'pill-emerald' : 'pill-rose'}">${esc(t.direction)}</span></td>
              <td>${esc(t.lot)}</td>
              <td>${esc(t.entry)}</td>
              <td>${esc(t.sl)} / ${esc(t.tp)}</td>
              <td>${esc(fmtMoney(t.spread_usd))}</td>
              <td>${esc(t.tier)}</td>
              <td>${esc(fmtMoney(t.risk))}</td>
              <td class="${pCls}"><strong>${p >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(p)))}</strong></td>
              <td><strong>${esc(fmtMoney(t.equity))}</strong></td>
              <td><span class="pill ${outPill}">${esc(t.outcome)}</span></td>
            </tr>`;
        })
        .join('');
    }

    const blocked = job.result.blocked_events || [];
    const blEl = document.getElementById('bt-blocked-list');
    if (!blocked.length) {
      blEl.innerHTML = '<div class="empty-banner">Zero blocked alerts during this backtest run.</div>';
    } else {
      blEl.innerHTML = blocked
        .slice()
        .reverse()
        .map(
          (b) => `
          <div class="bt-blocked-row">
            <span class="pill pill-amber">${esc(b.code)}</span>
            <span style="color:var(--text-muted);">${esc(shared().fmtIsoToBdt(b.time))}</span>
            <span>${esc(b.message)}</span>
          </div>`
        )
        .join('');
    }
  }

  function stopPollingJob() {
    if (bt.pollTimer) {
      clearInterval(bt.pollTimer);
      bt.pollTimer = null;
    }
  }

  async function openJob(jobId) {
    bt.activeJobId = jobId;
    renderJobsList();
    stopPollingJob();
    try {
      const res = await shared().api(`/backtest/jobs/${jobId}`);
      if (res.success && res.data) {
        renderActiveJob(res.data);
        if (res.data.status === 'QUEUED' || res.data.status === 'RUNNING') {
          bt.pollTimer = setInterval(async () => {
            try {
              const r = await shared().api(`/backtest/jobs/${jobId}`);
              if (r.success && r.data) {
                renderActiveJob(r.data);
                if (r.data.status !== 'QUEUED' && r.data.status !== 'RUNNING') {
                  stopPollingJob();
                  loadJobs(false);
                }
              }
            } catch (_) {
              stopPollingJob();
            }
          }, 2000);
        }
      }
    } catch (err) {
      shared().showToast(err.message || 'Failed loading backtest job', true);
    }
  }

  async function loadJobs(autoOpenFirst = true) {
    try {
      const res = await shared().api('/backtest/jobs');
      bt.jobs = Array.isArray(res.data) ? res.data : [];
      renderJobsList();
      if (autoOpenFirst && !bt.activeJobId && bt.jobs.length > 0) {
        openJob(bt.jobs[0].id);
      }
    } catch (err) {
      shared().showToast(err.message || 'Failed loading backtest history', true);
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

    bt.symbols = Array.isArray(symRes.data) ? symRes.data : [];
    bt.riskModels = Array.isArray(rmRes.data) ? rmRes.data : [];
    bt.ddModels = Array.isArray(ddRes.data) ? ddRes.data : [];
    bt.strategies = Array.isArray(stRes.data) ? stRes.data : [];
    bt.positionSizers = Array.isArray(psRes.data) ? psRes.data : [];

    const symInput = document.getElementById('bt-symbol-search');
    const symMeta = document.getElementById('bt-symbol-meta');
    if (bt.symbols.length > 0) {
      symMeta.textContent = `${bt.symbols.length} tradable MT5 symbols synced`;
      if (!symInput.value.trim()) {
        const preferred = bt.symbols.find((s) => /^BTCUSD/i.test(s.name)) || bt.symbols[0];
        symInput.value = preferred.name;
      }
    } else {
      symMeta.textContent = 'Type any MT5 symbol (e.g. BTCUSDm)';
      if (!symInput.value.trim()) symInput.value = 'BTCUSDm';
    }

    const fillSel = (id, list) => {
      const el = document.getElementById(id);
      el.innerHTML = list.map((m) => `<option value="${shared().esc(m.model_id)}">${shared().esc(m.display_name)}</option>`).join('');
    };
    fillSel('bt-risk-model-select', bt.riskModels);
    fillSel('bt-dd-model-select', bt.ddModels);
    fillSel('bt-strategy-select', bt.strategies);

    applyRiskBlueprint(document.getElementById('bt-risk-model-select').value);
    applyDdBlueprint(document.getElementById('bt-dd-model-select').value);
    applyStrategyBlueprint(document.getElementById('bt-strategy-select').value);
    applySizerBlueprint();
  }

  function wireEvents() {
    document.querySelectorAll('[data-bt-step]').forEach((btn) => {
      btn.addEventListener('click', () => setStep(Number(btn.dataset.btStep)));
    });
    document.getElementById('btn-bt-prev').addEventListener('click', () => setStep(bt.step - 1));
    document.getElementById('btn-bt-next').addEventListener('click', () => setStep(bt.step + 1));

    document.querySelectorAll('[data-bt-days]').forEach((btn) => {
      btn.addEventListener('click', () => setQuickDates(Number(btn.dataset.btDays)));
    });

    const symInput = document.getElementById('bt-symbol-search');
    const symDd = document.getElementById('bt-symbol-dropdown');
    symInput.addEventListener('focus', () => renderSymbolDropdown(symInput.value));
    symInput.addEventListener('input', () => renderSymbolDropdown(symInput.value));
    symDd.addEventListener('click', (e) => {
      const opt = e.target.closest('[data-pick-sym]');
      if (!opt) return;
      symInput.value = opt.dataset.pickSym;
      symDd.classList.add('hidden');
      updateReviewStrip();
    });
    document.addEventListener('click', (e) => {
      if (!e.target.closest('.bt-symbol-field')) symDd.classList.add('hidden');
    });

    document.getElementById('bt-rm-capital').addEventListener('input', updateAllocatedPctBadge);
    document.getElementById('btn-bt-autoscale').addEventListener('click', autoScaleRiskToCapital);
    document.getElementById('bt-dd-reset-hour').addEventListener('input', updateDdResetBadge);
    document.getElementById('bt-risk-model-select').addEventListener('change', (e) => applyRiskBlueprint(e.target.value));
    document.getElementById('bt-dd-model-select').addEventListener('change', (e) => applyDdBlueprint(e.target.value));
    document.getElementById('bt-strategy-select').addEventListener('change', (e) => applyStrategyBlueprint(e.target.value));

    document.getElementById('btn-bt-new-wizard').addEventListener('click', () => {
      document.getElementById('bt-wizard-card').classList.remove('hidden');
      setStep(1);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    document.getElementById('btn-bt-refresh').addEventListener('click', () => loadJobs(false));

    document.getElementById('bt-wizard-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const submitBtn = document.getElementById('btn-bt-submit');
      submitBtn.disabled = true;
      try {
        const payload = collectWizardPayload();
        const res = await shared().api('/backtest/jobs', { method: 'POST', body: payload });
        shared().showToast(res.message || 'Backtest queued');
        await loadJobs(false);
        if (res.data && res.data.id) {
          openJob(res.data.id);
        }
      } catch (err) {
        shared().showToast(err.message || 'Failed to queue backtest', true);
      } finally {
        submitBtn.disabled = false;
      }
    });

    document.getElementById('bt-jobs-list').addEventListener('click', (e) => {
      const row = e.target.closest('[data-open-job]');
      if (!row) return;
      openJob(Number(row.dataset.openJob));
    });

    document.getElementById('btn-bt-delete-active').addEventListener('click', async () => {
      if (!bt.activeJobId) return;
      if (!confirm(`Delete Backtest #${bt.activeJobId}?`)) return;
      try {
        await shared().api(`/backtest/jobs/${bt.activeJobId}`, { method: 'DELETE' });
        shared().showToast(`Deleted Backtest #${bt.activeJobId}`);
        stopPollingJob();
        bt.activeJobId = null;
        document.getElementById('bt-result-body').classList.add('hidden');
        document.getElementById('bt-result-empty').classList.remove('hidden');
        await loadJobs(true);
      } catch (err) {
        shared().showToast(err.message || 'Failed deleting backtest', true);
      }
    });
  }

  window.BacktestUI = {
    async onOpen() {
      if (!bt.initialized) {
        bt.initialized = true;
        setQuickDates(7);
        wireEvents();
        setStep(1);
      }
      await Promise.all([loadBlueprintsAndSymbols(), loadJobs(true)]);
      updateAllocatedPctBadge();
      updateReviewStrip();
    },
  };
})();
