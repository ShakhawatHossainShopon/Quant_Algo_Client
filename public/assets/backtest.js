(function () {
  'use strict';

  const shared = () => window.QuantShared;

  const bt = {
    initialized: false,
    view: 'history', // 'history' | 'wizard' | 'detail'
    resTab: 'overview', // 'overview' | 'performance' | 'daily' | 'analytics' | 'trades' | 'alerts' | 'config'
    step: 1,
    symbols: [],
    riskModels: [],
    ddModels: [],
    strategies: [],
    entryModules: [],
    positionSizers: [],
    jobs: [],
    wizardMode: 'single', // 'single' | 'multi'
    selectedTradeMode: 'scalp',
    multiSymbols: [],
    activeAssetView: 'ALL', // 'ALL' | specific symbol in Multi-Asset results
    activeJobId: null,
    activeJobData: null,
    tradeFilter: 'ALL',
    pollTimer: null,
    pollStartedAt: 0,
  };

  function isoDateOffset(daysAgo) {
    const d = new Date(Date.now() - daysAgo * 86400000);
    return d.toISOString().slice(0, 10);
  }

  function setView(viewName) {
    bt.view = viewName;
    document.getElementById('bt-history-view').classList.toggle('hidden', viewName !== 'history');
    document.getElementById('bt-wizard-card').classList.toggle('hidden', viewName !== 'wizard');
    document.getElementById('bt-detail-view').classList.toggle('hidden', viewName !== 'detail');
    document.getElementById('btn-bt-back-history').classList.toggle('hidden', viewName === 'history');
    document.getElementById('btn-bt-new-wizard').classList.toggle('hidden', viewName === 'wizard');
    if (viewName !== 'detail') {
      stopPollingJob();
    }
  }

  function setResTab(tabName) {
    const allowed = new Set(['overview', 'performance', 'daily', 'analytics', 'trades', 'alerts', 'config']);
    const next = allowed.has(tabName) ? tabName : 'overview';
    bt.resTab = next;
    document.querySelectorAll('[data-bt-res-tab]').forEach((btn) => {
      const isAct = btn.dataset.btResTab === next;
      btn.classList.toggle('active', isAct);
      btn.setAttribute('aria-selected', String(isAct));
    });
    document.querySelectorAll('[data-bt-res-pane]').forEach((pane) => {
      pane.classList.toggle('hidden', pane.dataset.btResPane !== next);
    });
  }

  function updateResTabBadge(id, count) {
    const el = document.getElementById(id);
    if (!el) return;
    const n = Number(count || 0);
    el.textContent = String(n);
    el.classList.toggle('hidden', n <= 0);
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
              <td><input type="number" step="any" class="rm-table-input" data-f="min" value="${esc(t.min)}" /></td>
              <td><input type="number" step="any" class="rm-table-input" data-f="max" value="${esc(t.max)}" /></td>
              <td><input type="number" step="any" class="rm-table-input" data-f="cushion" value="${esc(t.cushion)}" /></td>
              <td><input type="number" step="any" min="0.01" class="rm-table-input" data-f="risk" value="${esc(t.risk)}" /></td>
            </tr>`;
        }
        return `
          <tr data-bt-tier="dd" data-step="${step}">
            <td><span class="rm-step-badge">${esc(step)}</span></td>
            <td><input type="number" step="any" class="rm-table-input" data-f="max" value="${esc(t.max)}" /></td>
            <td><input type="number" step="any" class="rm-table-input" data-f="min" value="${esc(t.min)}" /></td>
            <td><input type="number" step="any" class="rm-table-input" data-f="cushion" value="${esc(t.cushion)}" /></td>
            <td><input type="number" step="any" min="0.01" class="rm-table-input" data-f="risk" value="${esc(t.risk)}" /></td>
          </tr>`;
      })
      .join('');
  }

  function normalizeFourStepCfg(rawCfg) {
    const c = rawCfg || {};
    const isOld2000 = Number(c.allocated_capital) === 2000 && Number(c.profit_target) === 2200 && Number(c.terminal_floor) === 1800;
    const isOld600 = Number(c.allocated_capital) === 600 && Number(c.profit_target) === 1200 && Number(c.terminal_floor) === 0;
    if (isOld2000 || isOld600) {
      return {
        ...c,
        allocated_capital: 200,
        profit_target: 400,
        terminal_floor: 0,
        profit_tiers: [
          { step: 1, min: 200, max: 280, cushion: 80, risk: 20 },
          { step: 2, min: 280, max: 340, cushion: 60, risk: 15 },
          { step: 3, min: 340, max: 380, cushion: 40, risk: 10 },
          { step: 4, min: 380, max: 400, cushion: 20, risk: 5 },
        ],
        dd_tiers: [
          { step: 1, max: 200, min: 120, cushion: -80, risk: 20 },
          { step: 2, max: 120, min: 60, cushion: -60, risk: 15 },
          { step: 3, max: 60, min: 20, cushion: -40, risk: 10 },
          { step: 4, max: 20, min: 0, cushion: -20, risk: 5 },
        ],
      };
    }
    return c;
  }

  function autoScaleRiskToCapital() {
    const cap = parseFloat(document.getElementById('bt-rm-capital').value);
    if (!Number.isFinite(cap) || cap <= 0) return;
    const scale = cap / 200.0;
    const r2 = (v) => Math.round(v * 100) / 100;

    document.getElementById('bt-rm-target').value = r2(400 * scale);
    document.getElementById('bt-rm-floor').value = 0;
    renderTierRows('bt-profit-tiers-tbody', [
      { step: 1, min: r2(200 * scale), max: r2(280 * scale), cushion: r2(80 * scale), risk: r2(20 * scale) },
      { step: 2, min: r2(280 * scale), max: r2(340 * scale), cushion: r2(60 * scale), risk: r2(15 * scale) },
      { step: 3, min: r2(340 * scale), max: r2(380 * scale), cushion: r2(40 * scale), risk: r2(10 * scale) },
      { step: 4, min: r2(380 * scale), max: r2(400 * scale), cushion: r2(20 * scale), risk: r2(5 * scale) },
    ], 'profit');
    renderTierRows('bt-dd-tiers-tbody', [
      { step: 1, max: r2(200 * scale), min: r2(120 * scale), cushion: r2(-80 * scale), risk: r2(20 * scale) },
      { step: 2, max: r2(120 * scale), min: r2(60 * scale), cushion: r2(-60 * scale), risk: r2(15 * scale) },
      { step: 3, max: r2(60 * scale), min: r2(20 * scale), cushion: r2(-40 * scale), risk: r2(10 * scale) },
      { step: 4, max: r2(20 * scale), min: 0, cushion: r2(-20 * scale), risk: r2(5 * scale) },
    ], 'dd');
    updateAllocatedPctBadge();
    shared().showToast(`Scaled Risk Ladder proportionally to ${shared().fmtMoney(cap)}`);
  }

  function applyRiskBlueprint(modelId) {
    const m = bt.riskModels.find((x) => x.model_id === modelId) || bt.riskModels[0];
    if (!m) return;
    const rawC = m.default_config || m.saved_config || {};
    const c = m.model_id === 'four_step_dynamic_risk_model' ? normalizeFourStepCfg(rawC) : rawC;
    document.getElementById('bt-rm-capital').value = c.allocated_capital ?? 200;
    document.getElementById('bt-rm-target').value = c.profit_target ?? 400;
    document.getElementById('bt-rm-floor').value = c.terminal_floor ?? 0;
    document.getElementById('bt-rm-max-open').value = c.max_open_trades ?? 1;
    renderTierRows('bt-profit-tiers-tbody', c.profit_tiers || [], 'profit');
    renderTierRows('bt-dd-tiers-tbody', c.dd_tiers || [], 'dd');
    updateAllocatedPctBadge();
  }

  function applyDdBlueprint(modelId) {
    const m = bt.ddModels.find((x) => x.model_id === modelId) || bt.ddModels[0];
    if (!m) return;
    const c = m.default_config || m.saved_config || {};
    document.getElementById('bt-dd-reset-hour').value = c.reset_hour_bdt ?? 3;
    document.getElementById('bt-dd-max-trades').value = c.max_trades_daily ?? 6;
    document.getElementById('bt-dd-max-losses').value = c.max_daily_losses ?? 4;
    document.getElementById('bt-dd-min-trades-wr').value = c.min_trades_for_win_rate ?? 5;
    document.getElementById('bt-dd-min-wr').value = c.min_win_rate_pct ?? 40;
    updateDdResetBadge();
  }

  function applyStrategyBlueprint(modelId) {
    const esc = shared().esc;
    const m = bt.strategies.find((x) => x.model_id === modelId) || bt.strategies[0];
    const container = document.getElementById('bt-strategy-fields');
    if (!m || !container) return;
    const c = m.default_config || m.saved_config || {};
    let fields = (m.config_schema && Array.isArray(m.config_schema.fields)) ? m.config_schema.fields : [];
    if (!fields.length) {
      fields = Object.entries(c).map(([key, val]) => ({
        key,
        label: key.replace(/_/g, ' '),
        type: typeof val === 'number' ? (Number.isInteger(val) ? 'integer' : 'number') : 'text',
        default: val,
      }));
    }
    container.innerHTML = fields.map((f) => {
      const val = c[f.key] !== undefined ? c[f.key] : (f.default ?? '');
      if (f.type === 'select' || f.type === 'entry_module') {
        const opts = f.type === 'entry_module'
          ? (bt.entryModules && bt.entryModules.length ? bt.entryModules : [{ model_id: 'mss_fibo_entry', display_name: 'MSS + 50% Fibo Entry Module' }])
              .map((em) => ({ value: em.model_id, label: em.display_name || em.model_id }))
          : (Array.isArray(f.options) ? f.options : []);
        return `
          <div class="rm-field" title="${esc(f.help || '')}">
            <label>${esc(f.label || f.key)}</label>
            <select class="bt-select" id="bt-st-field-${esc(f.key)}" data-bt-st-key="${esc(f.key)}" data-bt-st-type="${esc(f.type)}">
              ${opts.map((o) => `<option value="${esc(o.value)}" ${String(o.value) === String(val) ? 'selected' : ''}>${esc(o.label)}</option>`).join('')}
            </select>
          </div>`;
      }
      const fType = f.type === 'integer' || f.type === 'number' ? 'number' : 'text';
      const stepAttr = f.step !== undefined ? `step="${esc(f.step)}"` : (f.type === 'integer' ? 'step="1"' : 'step="any"');
      const minAttr = f.min !== undefined ? `min="${esc(f.min)}"` : '';
      return `
        <div class="rm-field" title="${esc(f.help || '')}">
          <label>${esc(f.label || f.key)}</label>
          <input type="${fType}" id="bt-st-field-${esc(f.key)}" data-bt-st-key="${esc(f.key)}" data-bt-st-type="${esc(f.type || 'number')}" ${fType === 'number' ? `${stepAttr} ${minAttr}` : ''} value="${esc(val)}" required />
        </div>`;
    }).join('');
    const modeField = document.getElementById('bt-st-field-mode');
    if (modeField) {
      if (bt.selectedTradeMode) modeField.value = bt.selectedTradeMode;
      modeField.addEventListener('change', (e) => setBtTradeMode(e.target.value, false));
    }
  }

  function setBtTradeMode(mode, syncField = true) {
    const m = (mode === 'intraday' || mode === 'swing') ? mode : 'scalp';
    bt.selectedTradeMode = m;
    const tfMap = { scalp: 'M5', intraday: 'M15', swing: 'H1' };
    const tfEl = document.getElementById('bt-timeframe');
    if (tfEl && tfEl.value !== tfMap[m]) tfEl.value = tfMap[m];
    if (syncField) {
      const modeField = document.getElementById('bt-st-field-mode');
      if (modeField) modeField.value = m;
    }
    document.querySelectorAll('[data-bt-trade-mode]').forEach((b) => {
      const active = b.dataset.btTradeMode === m;
      b.className = active
        ? 'px-2 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white'
        : 'px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-indigo-700';
    });
  }

  function applySizerBlueprint() {
    const m = bt.positionSizers[0];
    if (!m) return;
    const c = m.default_config || m.saved_config || {};
    document.getElementById('bt-ps-tolerance').value = c.risk_tolerance ?? 2.0;
  }

  // ---------- Multi-Asset Backtest Wizard Helpers (v10.1) ----------
  function setWizardAssetMode(mode) {
    bt.wizardMode = mode === 'multi' ? 'multi' : 'single';
    const isMulti = bt.wizardMode === 'multi';
    const btnSingle = document.getElementById('btn-bt-mode-single');
    const btnMulti = document.getElementById('btn-bt-mode-multi');
    const singleWrap = document.getElementById('bt-single-symbol-wrap');
    const multiWrap = document.getElementById('bt-multi-symbol-wrap');
    const hint = document.getElementById('bt-mode-hint');
    if (btnSingle && btnMulti) {
      btnSingle.className = isMulti
        ? 'px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition-colors'
        : 'px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow-sm transition-colors';
      btnMulti.className = isMulti
        ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow-sm transition-colors'
        : 'px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition-colors';
    }
    if (singleWrap) singleWrap.classList.toggle('hidden', isMulti);
    if (multiWrap) multiWrap.classList.toggle('hidden', !isMulti);
    if (hint) {
      hint.textContent = isMulti
        ? 'Multi-Asset (2–5): Strictly causal chronological bar loop across 2–5 symbols sharing ONE Risk Model & Daily Safeguard.'
        : 'Single-Asset: Historical simulation on 1 MT5 symbol (classic mode).';
    }
    const maxOpenEl = document.getElementById('bt-rm-max-open');
    if (maxOpenEl) {
      if (isMulti) {
        maxOpenEl.max = '5';
        const cur = parseInt(maxOpenEl.value, 10) || 1;
        if (cur < 2) maxOpenEl.value = Math.min(5, Math.max(2, bt.multiSymbols.length || 3));
      } else {
        maxOpenEl.removeAttribute('max');
        maxOpenEl.value = 1;
      }
    }
    renderMultiChips();
    updateReviewStrip();
  }

  function renderMultiChips() {
    const esc = shared().esc;
    const chipsEl = document.getElementById('bt-multi-chips');
    const badgeEl = document.getElementById('bt-multi-count-badge');
    if (!chipsEl) return;
    if (badgeEl) badgeEl.textContent = `${bt.multiSymbols.length} / 5`;
    if (!bt.multiSymbols.length) {
      chipsEl.innerHTML = '<span class="text-[11px] text-slate-400 px-1">Select 2 to 5 symbols below...</span>';
      return;
    }
    chipsEl.innerHTML = bt.multiSymbols
      .map((s) => `
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 text-[11px] font-mono font-bold text-indigo-700">
          ${esc(s)}
          <button type="button" data-bt-rm-multi-sym="${esc(s)}" class="text-indigo-500 hover:text-rose-600 font-bold leading-none ml-0.5" aria-label="Remove ${esc(s)}">&times;</button>
        </span>`)
      .join('');
  }

  function addMultiSymbol(sym) {
    const clean = String(sym || '').trim();
    if (!clean) return;
    if (bt.multiSymbols.some((s) => s.toUpperCase() === clean.toUpperCase())) return;
    if (bt.multiSymbols.length >= 5) {
      shared().showToast('Maximum 5 unique symbols allowed in Multi-Asset Backtest.', true);
      return;
    }
    bt.multiSymbols.push(clean);
    renderMultiChips();
    const maxOpenEl = document.getElementById('bt-rm-max-open');
    if (maxOpenEl && bt.wizardMode === 'multi') {
      maxOpenEl.value = Math.min(5, Math.max(1, bt.multiSymbols.length));
    }
    updateReviewStrip();
  }

  function removeMultiSymbol(sym) {
    const up = String(sym || '').toUpperCase();
    bt.multiSymbols = bt.multiSymbols.filter((s) => s.toUpperCase() !== up);
    renderMultiChips();
    updateReviewStrip();
  }

  function renderMultiSymbolDropdown(query) {
    const esc = shared().esc;
    const dd = document.getElementById('bt-multi-symbol-dropdown');
    if (!dd) return;
    const pickedSet = new Set(bt.multiSymbols.map((s) => s.toUpperCase()));
    const q = (query || '').trim().toLowerCase();
    const filtered = q
      ? bt.symbols.filter(
          (s) =>
            (s.name || '').toLowerCase().includes(q) ||
            (s.description || '').toLowerCase().includes(q) ||
            (s.category || '').toLowerCase().includes(q)
        )
      : bt.symbols.slice(0, 40);

    if (!filtered.length) {
      dd.innerHTML = '<div class="bt-sym-option"><span>No matching MT5 symbols</span></div>';
    } else {
      dd.innerHTML = filtered
        .slice(0, 40)
        .map((s) => {
          const picked = pickedSet.has((s.name || '').toUpperCase());
          return `
            <div class="bt-sym-option ${picked ? 'ac-sym-disabled' : ''}" ${picked ? '' : `data-bt-pick-multi-sym="${esc(s.name)}"`}>
              <div><strong>${esc(s.name)}</strong><span class="bt-sym-desc">${esc(s.description || '')}</span></div>
              ${picked ? '<span class="pill pill-indigo">Added</span>' : s.category ? `<span class="pill pill-neutral">${esc(s.category)}</span>` : ''}
            </div>`;
        })
        .join('');
    }
    dd.classList.remove('hidden');
  }

  function updateReviewStrip() {
    const esc = shared().esc;
    const isMulti = bt.wizardMode === 'multi';
    const sym = isMulti
      ? (bt.multiSymbols.length ? `Multi (${bt.multiSymbols.length}): ${bt.multiSymbols.join(', ')}` : '—')
      : (document.getElementById('bt-symbol-search').value.trim() || '—');
    const tf = document.getElementById('bt-timeframe').value;
    const df = document.getElementById('bt-date-from').value;
    const dt = document.getElementById('bt-date-to').value;
    const cap = parseFloat(document.getElementById('bt-rm-capital').value) || 0;
    const rrEl = document.querySelector('#bt-strategy-fields [data-bt-st-key="rr_ratio"]');
    const rr = (rrEl ? parseFloat(rrEl.value) : 1.5) || 1.5;
    const tol = parseFloat(document.getElementById('bt-ps-tolerance').value) || 2.0;
    const roll = document.getElementById('bt-auto-rollover').checked ? 'Auto-Rollover' : 'Halt at Target';
    document.getElementById('bt-review-strip').innerHTML = `
      <div class="rm-summary-chip"><span>${isMulti ? 'Multi-Asset Pool' : 'Asset'}</span><strong>${esc(sym)} (${esc(tf)})</strong></div>
      <div class="rm-summary-chip"><span>Window</span><strong>${esc(df)} &rarr; ${esc(dt)}</strong></div>
      <div class="rm-summary-chip"><span>Capital</span><strong>${esc(shared().fmtMoney(cap))} · ${esc(roll)}</strong></div>
      <div class="rm-summary-chip"><span>R:R / Sizer Tol</span><strong>1:${esc(rr)} · &plusmn;${esc(shared().fmtMoney(tol))}</strong></div>
    `;
  }

  function collectStrategyConfig() {
    const cfg = {};
    document.querySelectorAll('#bt-strategy-fields [data-bt-st-key]').forEach((el) => {
      const k = el.dataset.btStKey;
      const t = el.dataset.btStType || 'number';
      if (t === 'integer') cfg[k] = parseInt(el.value, 10);
      else if (t === 'number') cfg[k] = parseFloat(el.value);
      else cfg[k] = String(el.value || '').trim();
    });
    return cfg;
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

    const strategyConfig = collectStrategyConfig();
    const rr = Number(strategyConfig.rr_ratio || 1.5);
    const isMulti = bt.wizardMode === 'multi';
    const syms = isMulti ? [...bt.multiSymbols] : [document.getElementById('bt-symbol-search').value.trim()].filter(Boolean);
    return {
      run_name: document.getElementById('bt-run-name').value.trim(),
      asset_mode: isMulti ? 'multi' : 'single',
      symbol: syms[0] || '',
      symbols: syms,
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
        max_open_per_asset: 1,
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
      daily_bias_id: (document.getElementById('bt-bias-mode')?.value || 'enforce') === 'none' ? 'none' : 'ict_d1_daily_bias',
      daily_bias_config: {
        enforce_filter: (document.getElementById('bt-bias-mode')?.value || 'enforce') === 'enforce' ? 1 : 0,
      },
      strategy_id: document.getElementById('bt-strategy-select').value || 'ema_pullback_ms_mss_less_dd',
      strategy_config: strategyConfig,
    };
  }

  // ---------- Deep Analytics Computation (Day-by-Day, Risk Stages, Strategy BUY/SELL, Streaks) ----------
  function bdtTradingDayFromIso(iso, resetHourBdt) {
    const ms = Date.parse(iso);
    if (!Number.isFinite(ms)) return 'Unknown';
    // Shift UTC -> BDT (+6h) and subtract resetHourBdt so trading day aligns with DailyTradeSafeguard
    const shifted = new Date(ms + (6 - resetHourBdt) * 3600000);
    return shifted.toISOString().slice(0, 10);
  }

  function computeDeepAnalytics(job, overrideTrades = null, overrideBlocked = null) {
    const res = job.result || {};
    const trades = Array.isArray(overrideTrades) ? overrideTrades : (Array.isArray(res.trades) ? res.trades : []);
    const blocked = Array.isArray(overrideBlocked) ? overrideBlocked : (Array.isArray(res.blocked_events) ? res.blocked_events : []);
    const cfg = job.config || {};
    const ddCfg = cfg.daily_drawdown_config || {};
    const resetHr = Number(ddCfg.reset_hour_bdt ?? 3);
    const maxDailyTrades = Number(ddCfg.max_trades_daily ?? 6);
    const maxDailyLosses = Number(ddCfg.max_daily_losses ?? 4);
    const minTradesWr = Number(ddCfg.min_trades_for_win_rate ?? 5);
    const minWrPct = Number(ddCfg.min_win_rate_pct ?? 40.0);

    // 1. Day-by-Day + Daily Drawdown Breakdown
    const dayMap = new Map();
    for (const t of trades) {
      const dayKey = bdtTradingDayFromIso(t.exit_time || t.entry_time, resetHr);
      if (!dayMap.has(dayKey)) {
        dayMap.set(dayKey, {
          day: dayKey,
          trades: 0,
          wins: 0,
          losses: 0,
          pnl: 0,
          spread: 0,
          end_equity: Number(t.equity || 0),
          guard_triggers: [],
        });
      }
      const d = dayMap.get(dayKey);
      const p = Number(t.pnl || 0);
      d.trades += 1;
      if (p > 0) d.wins += 1;
      else d.losses += 1;
      d.pnl += p;
      d.spread += Number(t.spread_usd || 0);
      d.end_equity = Number(t.equity || d.end_equity);
    }

    const dailyRows = Array.from(dayMap.values())
      .sort((a, b) => a.day.localeCompare(b.day))
      .map((d) => {
        const wr = d.trades > 0 ? Math.round((1000 * d.wins) / d.trades) / 10 : 0;
        const triggers = [];
        if (d.trades >= maxDailyTrades) triggers.push(`Max Trades (${d.trades}/${maxDailyTrades})`);
        if (d.losses >= maxDailyLosses) triggers.push(`Max Losses (${d.losses}/${maxDailyLosses})`);
        if (d.trades >= minTradesWr && wr < minWrPct) triggers.push(`WR < ${minWrPct}% (${wr}%)`);
        return {
          ...d,
          win_rate_pct: wr,
          pnl: Math.round(d.pnl * 100) / 100,
          spread: Math.round(d.spread * 100) / 100,
          guard_status: triggers.length > 0 ? `PAUSED: ${triggers.join(' · ')}` : 'Active / Safe',
          guard_triggered: triggers.length > 0,
        };
      });

    // 2. Risk Stage Breakdown
    const stageMap = new Map();
    for (const t of trades) {
      const stage = String(t.tier || 'Unknown');
      if (!stageMap.has(stage)) {
        stageMap.set(stage, { stage, trades: 0, wins: 0, losses: 0, riskSum: 0, pnl: 0 });
      }
      const st = stageMap.get(stage);
      const p = Number(t.pnl || 0);
      st.trades += 1;
      if (p > 0) st.wins += 1;
      else st.losses += 1;
      st.riskSum += Number(t.risk || 0);
      st.pnl += p;
    }
    const riskStageRows = Array.from(stageMap.values()).map((st) => ({
      stage: st.stage,
      trades: st.trades,
      wins: st.wins,
      losses: st.losses,
      win_rate_pct: st.trades > 0 ? Math.round((1000 * st.wins) / st.trades) / 10 : 0,
      avg_risk: st.trades > 0 ? Math.round((st.riskSum / st.trades) * 100) / 100 : 0,
      net_pnl: Math.round(st.pnl * 100) / 100,
      avg_pnl: st.trades > 0 ? Math.round((st.pnl / st.trades) * 100) / 100 : 0,
    }));

    // 3. Strategy BUY vs SELL + Streaks + Expectancy
    const calcSide = (label, list) => {
      const n = list.length;
      const wList = list.filter((x) => Number(x.pnl) > 0);
      const lList = list.filter((x) => Number(x.pnl) <= 0);
      const gp = wList.reduce((acc, x) => acc + Number(x.pnl), 0);
      const gl = Math.abs(lList.reduce((acc, x) => acc + Number(x.pnl), 0));
      const net = gp - gl;
      return {
        side: label,
        trades: n,
        wins: wList.length,
        losses: lList.length,
        win_rate_pct: n > 0 ? Math.round((1000 * wList.length) / n) / 10 : 0,
        avg_win: wList.length > 0 ? Math.round((gp / wList.length) * 100) / 100 : 0,
        avg_loss: lList.length > 0 ? Math.round((gl / lList.length) * 100) / 100 : 0,
        pf: gl > 0 ? Math.round((gp / gl) * 100) / 100 : gp > 0 ? Math.round(gp * 100) / 100 : 0,
        net_pnl: Math.round(net * 100) / 100,
      };
    };

    const dirRows = [
      calcSide('BUY', trades.filter((t) => t.direction === 'BUY')),
      calcSide('SELL', trades.filter((t) => t.direction === 'SELL')),
      calcSide('ALL', trades),
    ];

    let maxWinStreak = 0;
    let maxLossStreak = 0;
    let curW = 0;
    let curL = 0;
    let bestTrade = 0;
    let worstTrade = 0;
    for (const t of trades) {
      const p = Number(t.pnl || 0);
      if (p > bestTrade) bestTrade = p;
      if (p < worstTrade) worstTrade = p;
      if (p > 0) {
        curW += 1;
        curL = 0;
        if (curW > maxWinStreak) maxWinStreak = curW;
      } else {
        curL += 1;
        curW = 0;
        if (curL > maxLossStreak) maxLossStreak = curL;
      }
    }

    const allRow = dirRows[2];
    const expectancy = allRow.trades > 0 ? Math.round((allRow.net_pnl / allRow.trades) * 100) / 100 : 0;
    const realizedRR = allRow.avg_loss > 0 ? Math.round((allRow.avg_win / allRow.avg_loss) * 100) / 100 : 0;

    return {
      resetHr,
      maxDailyTrades,
      dailyRows,
      riskStageRows,
      dirRows,
      maxWinStreak,
      maxLossStreak,
      bestTrade: Math.round(bestTrade * 100) / 100,
      worstTrade: Math.round(worstTrade * 100) / 100,
      expectancy,
      realizedRR,
      avgWin: allRow.avg_win,
      avgLoss: allRow.avg_loss,
      blockedCount: blocked.length,
    };
  }

  // ---------- 6-Sheet Multi-Tab Excel Export (.xls SpreadsheetML — Zero External Libraries) ----------
  function xmlEsc(v) {
    return String(v ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&apos;');
  }

  function makeXmlSheet(name, headers, rows) {
    const safeName = name.replace(/[\\/?*[\]:]/g, '').slice(0, 31);
    const cellXml = (val, isHeader = false) => {
      const style = isHeader ? ' ss:StyleID="hdr"' : '';
      if (!isHeader && typeof val === 'number' && Number.isFinite(val)) {
        return `<Cell${style}><Data ss:Type="Number">${val}</Data></Cell>`;
      }
      return `<Cell${style}><Data ss:Type="String">${xmlEsc(val)}</Data></Cell>`;
    };
    const headerRow = `<Row>${headers.map((h) => cellXml(h, true)).join('')}</Row>`;
    const bodyRows = rows.map((r) => `<Row>${r.map((c) => cellXml(c, false)).join('')}</Row>`).join('');
    return `<Worksheet ss:Name="${xmlEsc(safeName)}"><Table>${headerRow}${bodyRows}</Table></Worksheet>`;
  }

  function exportJobToExcel(job) {
    if (!job || !job.result || !job.result.summary) {
      shared().showToast('Only completed backtests can be exported to Excel', true);
      return;
    }
    const s = job.result.summary;
    const cfg = job.config || {};
    const rmCfg = cfg.risk_config || {};
    const ddCfg = cfg.daily_drawdown_config || {};
    const stCfg = cfg.strategy_config || {};
    const psCfg = cfg.position_sizer_config || {};
    const deep = computeDeepAnalytics(job);

    const summaryRows = [
      ['Run ID', job.id],
      ['Run Name', job.run_name],
      ['Symbol', s.symbol],
      ['Timeframe', s.timeframe],
      ['Date Range', `${s.date_from} to ${s.date_to}`],
      ['Bars Scanned', Number(s.bars_scanned || 0)],
      ['Auto-Rollover', s.auto_rollover ? 'Yes' : 'No (Halt at Target)'],
      ['Allocated Capital ($)', Number(s.allocated_capital || 0)],
      ['Live MT5 Balance Ref ($)', s.live_balance_usd ?? 'N/A'],
      ['Allocated % of Main Balance', s.allocated_pct_of_main ?? 'N/A'],
      ['Final Equity ($)', Number(s.final_equity || 0)],
      ['Net PnL ($)', Number(s.net_pnl || 0)],
      ['Return (%)', Number(s.return_pct || 0)],
      ['Total Trades', Number(s.total_trades || 0)],
      ['Wins', Number(s.wins || 0)],
      ['Losses', Number(s.losses || 0)],
      ['Win Rate (%)', Number(s.win_rate_pct || 0)],
      ['Profit Factor', Number(s.profit_factor || 0)],
      ['Expectancy / Trade ($)', deep.expectancy],
      ['Realized Avg R:R', deep.realizedRR],
      ['Best Trade ($)', deep.bestTrade],
      ['Worst Trade ($)', deep.worstTrade],
      ['Max Win Streak', deep.maxWinStreak],
      ['Max Loss Streak', deep.maxLossStreak],
      ['Max Drawdown ($)', Number(s.max_drawdown_usd || 0)],
      ['Real Spread Paid ($)', Number(s.total_spread_paid_usd || 0)],
      ['Ending Risk Stage', s.current_tier || ''],
      ['Next Trade Risk ($)', Number(s.next_trade_risk || 0)],
      ['Halt Reason', s.halt_reason || 'None'],
      ['Cycles Completed', Number(s.cycles_completed || 0)],
      ['Blocked: Daily Safeguard', Number(s.blocked_daily_safeguard || 0)],
      ['Blocked: Position Sizer (RISK_RANGE_NOT_MATCHED)', Number(s.blocked_position_sizer || 0)],
      ['Blocked: Spread Guard', Number(s.blocked_spread_guard || 0)],
      ['--- STRATEGY CONFIG ---', cfg.strategy_id || 'ema_trend_pullback_atr'],
      ['Fast EMA / Slow EMA', `${stCfg.fast_ema ?? 20} / ${stCfg.slow_ema ?? 50}`],
      ['ATR Period / Multiplier', `${stCfg.atr_period ?? 14} / ${stCfg.atr_sl_multiplier ?? 1.5}x`],
      ['Risk-to-Reward (1:X)', Number(stCfg.rr_ratio ?? 1.5)],
      ['Max Spread / SL Ratio', Number(stCfg.max_spread_to_sl_pct ?? 0.15)],
      ['--- RISK & SIZER CONFIG ---', cfg.risk_model_id || 'four_step_dynamic_risk_model'],
      ['Profit Target / Terminal Floor ($)', `${rmCfg.profit_target ?? 400} / ${rmCfg.terminal_floor ?? 0}`],
      ['Max Open Trades', Number(rmCfg.max_open_trades ?? 1)],
      ['Position Sizer Tolerance ($)', Number(psCfg.risk_tolerance ?? 2.0)],
      ['--- DAILY DRAWDOWN CONFIG ---', cfg.daily_drawdown_id || 'daily_trade_safeguard'],
      ['Reset Hour (BDT)', shared().fmtBdtHour(ddCfg.reset_hour_bdt ?? 3)],
      ['Max Trades Daily / Max Daily Losses', `${ddCfg.max_trades_daily ?? 6} / ${ddCfg.max_daily_losses ?? 4}`],
      ['Min Trades for WR / Min WR (%)', `${ddCfg.min_trades_for_win_rate ?? 5} / ${ddCfg.min_win_rate_pct ?? 40}%`],
    ];

    const dayRows = deep.dailyRows.map((d) => [
      d.day, d.trades, d.wins, d.losses, d.win_rate_pct, d.spread, d.pnl, d.end_equity, d.guard_status,
    ]);

    const riskRows = deep.riskStageRows.map((r) => [
      r.stage, r.trades, r.wins, r.losses, r.win_rate_pct, r.avg_risk, r.net_pnl, r.avg_pnl,
    ]);

    const stratRows = deep.dirRows.map((r) => [
      r.side, r.trades, r.wins, r.losses, r.win_rate_pct, r.avg_win, r.avg_loss, r.pf, r.net_pnl,
    ]);

    const tradeRows = (job.result.trades || []).map((t) => [
      Number(t.trade_no),
      shared().fmtIsoToBdt(t.entry_time),
      shared().fmtIsoToBdt(t.exit_time),
      t.direction,
      Number(t.lot),
      Number(t.entry),
      Number(t.exit_price ?? ''),
      Number(t.sl),
      Number(t.tp),
      Number(t.spread_usd),
      t.tier,
      Number(t.risk),
      Number(t.pnl),
      Number(t.balance),
      Number(t.equity),
      t.outcome,
    ]);

    const blockedRows = (job.result.blocked_events || []).map((b) => [
      shared().fmtIsoToBdt(b.time),
      b.code,
      b.message,
    ]);

    const workbookXml = `<?xml version="1.0"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal"><Font ss:FontName="Calibri" ss:Size="11"/></Style>
  <Style ss:ID="hdr"><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F172A"/><Interior ss:Color="#EEF2FF" ss:Pattern="Solid"/></Style>
 </Styles>
 ${makeXmlSheet('Summary & Config', ['Metric / Setting', 'Value'], summaryRows)}
 ${makeXmlSheet('Day-by-Day & DD', ['Trading Day (BDT)', 'Trades', 'Wins', 'Losses', 'Daily WR (%)', 'Spread ($)', 'Daily PnL ($)', 'End Equity ($)', 'Daily Drawdown Guard Status'], dayRows)}
 ${makeXmlSheet('Risk Stages', ['Risk Stage', 'Trades', 'Wins', 'Losses', 'Win Rate (%)', 'Avg Risk ($)', 'Net PnL ($)', 'Avg PnL ($)'], riskRows)}
 ${makeXmlSheet('Strategy Breakdown', ['Direction', 'Trades', 'Wins', 'Losses', 'Win Rate (%)', 'Avg Win ($)', 'Avg Loss ($)', 'Profit Factor', 'Net PnL ($)'], stratRows)}
 ${makeXmlSheet('Trade History', ['Trade #', 'Entry (BDT)', 'Exit (BDT)', 'Direction', 'Lot', 'Entry', 'Exit', 'SL', 'TP', 'Spread ($)', 'Risk Stage', 'Risk ($)', 'PnL ($)', 'Cycle Balance ($)', 'Equity ($)', 'Outcome'], tradeRows)}
 ${makeXmlSheet('Blocked Alerts', ['Time (BDT)', 'Alert Code', 'Message'], blockedRows)}
</Workbook>`;

    const blob = new Blob([workbookXml], { type: 'application/vnd.ms-excel;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    const safeFile = `Backtest_${job.id}_${s.symbol}_${s.timeframe}_${s.date_from}_to_${s.date_to}.xls`.replace(/[^a-zA-Z0-9._-]/g, '_');
    a.href = url;
    a.download = safeFile;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
    shared().showToast(`Exported 6-sheet Excel report: ${safeFile}`);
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

  // ---------- History Table View (Default Backtest Home) ----------
  function statusPillMeta(status) {
    switch ((status || '').toUpperCase()) {
      case 'COMPLETED': return { text: 'Completed', cls: 'pill-emerald' };
      case 'RUNNING': return { text: 'Running on MT5...', cls: 'pill-indigo' };
      case 'QUEUED': return { text: 'Queued', cls: 'pill-amber' };
      default: return { text: 'Failed', cls: 'pill-rose' };
    }
  }

  function renderHistoryTable() {
    const esc = shared().esc;
    const fmtMoney = shared().fmtMoney;
    const container = document.getElementById('bt-history-container');
    const countPill = document.getElementById('bt-history-count');
    countPill.textContent = `${bt.jobs.length} Run${bt.jobs.length === 1 ? '' : 's'}`;

    if (!bt.jobs.length) {
      container.innerHTML = `
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
          No saved backtests yet. Click <strong class="text-slate-800">+ New Backtest</strong> above to configure your 4-step run on real MT5 historical data.
        </div>`;
      return;
    }

    container.innerHTML = `
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
        ${bt.jobs
          .map((j) => {
            const sm = statusPillMeta(j.status);
            const s = j.summary || null;
            const netNum = s ? Number(s.net_pnl || 0) : 0;
            const retNum = s ? Number(s.return_pct || 0) : 0;
            const netSign = netNum >= 0 ? '+' : '-';
            const retSign = retNum >= 0 ? '+' : '';
            const pnlCls = !s ? 'text-slate-400' : netNum > 0 ? 'text-emerald-600' : netNum < 0 ? 'text-rose-600' : 'text-slate-700';
            const retBg = !s
              ? 'bg-slate-100 border-slate-200/80 text-slate-500'
              : netNum > 0
              ? 'bg-emerald-50 border-emerald-200/80 text-emerald-700'
              : netNum < 0
              ? 'bg-rose-50 border-rose-200/80 text-rose-700'
              : 'bg-slate-100 border-slate-200/80 text-slate-600';
            const canExcel = j.status === 'COMPLETED';

            return `
              <article class="bg-white rounded-xl border border-slate-200/90 hover:border-indigo-300 shadow-sm hover:shadow-md transition-all p-3.5 flex flex-col justify-between gap-3">
                <!-- Card Top Header -->
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-900 text-white text-[10px] font-mono font-bold shrink-0">#${esc(j.id)}</span>
                      <h4 class="text-[13px] font-extrabold text-slate-900 truncate" title="${esc(j.run_name)}">${esc(j.run_name)}</h4>
                    </div>
                    <div class="flex flex-wrap items-center gap-1 mt-1.5">
                      ${
                        (j.asset_mode === 'multi' || (Array.isArray(j.symbols) && j.symbols.length > 1))
                          ? `<span class="inline-flex items-center px-1.5 py-0.5 rounded bg-violet-600 text-[10px] font-mono font-bold text-white">MULTI · ${(j.symbols || []).length} Assets · ${esc(j.timeframe)}</span>` +
                            (j.symbols || []).map((sy) => `<span class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200/80 text-[10px] font-mono font-semibold text-indigo-700">${esc(sy)}</span>`).join('')
                          : `<span class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200/80 text-[10px] font-mono font-bold text-indigo-700">${esc(j.symbol)} · ${esc(j.timeframe)}</span>`
                      }
                      <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200/80 text-[10px] font-mono font-medium text-slate-600">${esc(j.date_from)} &rarr; ${esc(j.date_to)}</span>
                    </div>
                  </div>
                  <span class="pill ${sm.cls} shrink-0 text-[10px]">${esc(sm.text)}</span>
                </div>

                <!-- Compact Key Metrics -->
                <div class="grid grid-cols-2 gap-2">
                  <div class="rounded-lg bg-slate-50/90 border border-slate-200/70 p-2.5">
                    <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Net PnL</div>
                    <div class="text-sm font-extrabold font-mono mt-0.5 tabular-nums ${pnlCls}">
                      ${s ? `${netSign}${esc(fmtMoney(Math.abs(netNum)))}` : '—'}
                    </div>
                    <div class="mt-1">
                      <span class="inline-flex items-center px-1.5 py-0.2 rounded border text-[10px] font-mono font-bold ${retBg}">
                        ${s ? `${retSign}${esc(retNum)}%` : esc(sm.text)}
                      </span>
                    </div>
                  </div>

                  <div class="rounded-lg bg-slate-50/90 border border-slate-200/70 p-2.5">
                    <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Win Rate</div>
                    <div class="text-sm font-extrabold font-mono text-slate-900 mt-0.5 tabular-nums">
                      ${s ? `${esc(s.win_rate_pct)}%` : '—'}
                    </div>
                    <div class="text-[10px] font-mono text-slate-500 mt-1">
                      ${s ? `${esc(s.total_trades)} Trades` : 'Pending'}
                    </div>
                  </div>

                  <div class="rounded-lg bg-slate-50/90 border border-slate-200/70 px-2.5 py-2 col-span-2">
                    <div class="flex items-center justify-between gap-2">
                      <div class="min-w-0">
                        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Ending Stage</div>
                        <div class="text-[11px] font-extrabold text-slate-900 truncate">${s ? esc(s.current_tier) : '—'}</div>
                      </div>
                      ${s && s.profit_factor !== undefined ? `<span class="inline-flex items-center px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700 shrink-0">PF ${esc(s.profit_factor)}</span>` : ''}
                    </div>
                  </div>
                </div>

                <!-- Compact Card Footer -->
                <div class="flex items-center justify-between gap-1.5 pt-2.5 border-t border-slate-100">
                  <button type="button" class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 hover:bg-rose-100 text-[11px] font-semibold text-rose-700 transition-colors" data-delete-job="${j.id}">Delete</button>
                  <div class="flex items-center gap-1.5">
                    ${canExcel ? `<button type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition-colors" data-excel-job="${j.id}">Excel</button>` : ''}
                    <button type="button" class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-[11px] font-semibold text-white shadow-sm transition-colors" data-open-job="${j.id}">
                      Details &rarr;
                    </button>
                  </div>
                </div>
              </article>`;
          })
          .join('')}
      </div>`;
  }

  // ---------- Deep Result Detail View ----------
  function getActiveJobViewContext(job) {
    const res = (job && job.result) || {};
    const cfg = (job && job.config) || {};
    const syms = (Array.isArray(res.symbols) && res.symbols.length)
      ? res.symbols
      : (Array.isArray(job && job.symbols) && job.symbols.length)
      ? job.symbols
      : (Array.isArray(cfg.symbols) && cfg.symbols.length)
      ? cfg.symbols
      : (job && job.symbol ? [job.symbol] : []);
    const isMulti = (res.asset_mode === 'multi' || (job && job.asset_mode === 'multi') || syms.length > 1) && res.assets_data && typeof res.assets_data === 'object';
    if (!isMulti) {
      return {
        isMulti: false,
        syms,
        selected: 'ALL',
        summary: res.summary || null,
        equityCurve: Array.isArray(res.equity_curve) ? res.equity_curve : [],
        trades: Array.isArray(res.trades) ? res.trades : [],
        blocked: Array.isArray(res.blocked_events) ? res.blocked_events : [],
      };
    }
    const sel = (bt.activeAssetView && bt.activeAssetView !== 'ALL' && res.assets_data[bt.activeAssetView])
      ? bt.activeAssetView
      : 'ALL';
    if (sel === 'ALL') {
      return {
        isMulti: true,
        syms,
        selected: 'ALL',
        summary: res.summary || res.central_summary || null,
        equityCurve: Array.isArray(res.equity_curve) ? res.equity_curve : [],
        trades: Array.isArray(res.trades) ? res.trades : [],
        blocked: Array.isArray(res.blocked_events) ? res.blocked_events : [],
      };
    }
    const ad = res.assets_data[sel] || {};
    return {
      isMulti: true,
      syms,
      selected: sel,
      summary: ad.summary || res.summary || null,
      equityCurve: Array.isArray(ad.equity_curve) ? ad.equity_curve : [],
      trades: Array.isArray(ad.trades) ? ad.trades : [],
      blocked: Array.isArray(ad.blocked_events) ? ad.blocked_events : [],
    };
  }

  function renderFilteredTrades() {
    const esc = shared().esc;
    const fmtMoney = shared().fmtMoney;
    const job = bt.activeJobData;
    const ctx = getActiveJobViewContext(job);
    const allTrades = ctx.trades || [];
    const tbody = document.getElementById('bt-trades-tbody');

    const list = allTrades.filter((t) => {
      if (bt.tradeFilter === 'WIN') return Number(t.pnl) > 0;
      if (bt.tradeFilter === 'LOSS') return Number(t.pnl) <= 0;
      if (bt.tradeFilter === 'BUY') return t.direction === 'BUY';
      if (bt.tradeFilter === 'SELL') return t.direction === 'SELL';
      return true;
    });

    document.getElementById('bt-trades-sub').textContent =
      `${ctx.isMulti ? `[${ctx.selected}] ` : ''}Showing ${list.length} of ${allTrades.length} simulated MT5 trades (exact Bid/Ask fills & real per-bar spread)`;

    if (!list.length) {
      tbody.innerHTML = '<tr><td colspan="14" class="empty-cell">No trades match this filter</td></tr>';
      return;
    }

    tbody.innerHTML = list
      .map((t) => {
        const p = Number(t.pnl || 0);
        const pCls = p >= 0 ? 'bt-pos' : 'bt-neg';
        const outPill = t.outcome === 'WIN' ? 'pill-emerald' : t.outcome === 'LOSS' ? 'pill-rose' : 'pill-neutral';
        return `
          <tr>
            <td>${esc(t.trade_no)}${ctx.isMulti && t.symbol ? `<div class="text-[10px] font-mono font-bold text-indigo-600">${esc(t.symbol)}</div>` : ''}</td>
            <td>${esc(shared().fmtIsoToBdt(t.entry_time))}</td>
            <td>${esc(shared().fmtIsoToBdt(t.exit_time))}</td>
            <td><span class="pill ${t.direction === 'BUY' ? 'pill-emerald' : 'pill-rose'}">${esc(t.direction)}</span></td>
            <td>${esc(t.lot)}</td>
            <td>${esc(t.entry)}</td>
            <td>${esc(t.exit_price ?? '—')}</td>
            <td>${esc(t.sl)} / ${esc(t.tp)}</td>
            <td>${esc(fmtMoney(t.spread_usd))}</td>
            <td>${esc(t.tier)}</td>
            <td>${esc(fmtMoney(t.risk))}</td>
            <td class="${pCls}"><strong>${p >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(p)))}</strong></td>
            <td><strong>${esc(fmtMoney(ctx.selected !== 'ALL' && t.asset_equity !== undefined ? t.asset_equity : t.equity))}</strong></td>
            <td><span class="pill ${outPill}">${esc(t.outcome)}</span></td>
          </tr>`;
      })
      .join('');
  }

  function computeBacktestDuration(job, s, trades, dailyRows) {
    const startMs = Date.parse(`${job.date_from}T00:00:00Z`) || (trades.length ? Date.parse(trades[0].entry_time) : Date.now());
    const winEndMs = Date.parse(`${job.date_to}T23:59:59Z`) || startMs;
    const totalWindowDays = Math.max(1, Math.round((winEndMs - startMs) / 86400000));
    const lastTrade = trades.length ? trades[trades.length - 1] : null;
    const lastTradeIso = lastTrade ? (lastTrade.exit_time || lastTrade.entry_time) : null;
    const isHalted = Boolean(s && s.halt_reason && lastTradeIso);
    const endMs = isHalted ? (Date.parse(lastTradeIso) || winEndMs) : winEndMs;
    const ranMs = Math.max(0, endMs - startMs);
    const ranDays = Math.floor(ranMs / 86400000);
    const ranHours = Math.floor((ranMs % 86400000) / 3600000);
    const ranDurationStr = ranDays > 0 ? `${ranDays}d ${ranHours}h` : `${Math.max(1, ranHours)}h`;
    const activeTradingDays = Array.isArray(dailyRows) ? dailyRows.length : 0;
    const haltedAtBdt = isHalted ? shared().fmtIsoToBdt(lastTradeIso) : null;
    return { totalWindowDays, ranDays, ranHours, ranDurationStr, activeTradingDays, isHalted, haltedAtBdt };
  }

  function renderActiveJob(job) {
    bt.activeJobData = job;
    const esc = shared().esc;
    const fmtMoney = shared().fmtMoney;

    const cfgObj = job.config || {};
    const titleName = job.run_name || cfgObj.strategy_id || 'Backtest Run';
    document.getElementById('bt-res-title').textContent = `#${job.id} · ${titleName}`;
    const sm = statusPillMeta(job.status);
    const pill = document.getElementById('bt-res-status-pill');
    pill.textContent = sm.text;
    pill.className = `pill ${sm.cls}`;
    const jobSyms = Array.isArray(job.symbols) && job.symbols.length > 1 ? `MULTI (${job.symbols.length}): ${job.symbols.join(', ')}` : job.symbol;
    document.getElementById('bt-res-meta').textContent =
      `${jobSyms} (${job.timeframe}) · ${job.date_from} to ${job.date_to} · Created ${shared().fmtIsoToBdt(job.created_at)}`;

    const isPending = job.status === 'QUEUED' || job.status === 'RUNNING';
    document.getElementById('bt-running-banner').classList.toggle('hidden', !isPending);
    if (isPending) {
      const sec = bt.pollStartedAt ? Math.max(0, Math.floor((Date.now() - bt.pollStartedAt) / 1000)) : 0;
      document.getElementById('bt-running-text').textContent =
        job.status === 'RUNNING'
          ? `Backtest Running on Laptop VPS MetaTrader 5 historical candles... (${sec}s elapsed)`
          : `Backtest Queued — waiting for Laptop VPS sync pickup... (${sec}s elapsed)`;
    }

    const errBanner = document.getElementById('bt-error-banner');
    if (job.status === 'FAILED') {
      errBanner.textContent = job.error_message || 'Backtest execution failed on Laptop VPS.';
      errBanner.classList.remove('hidden');
    } else {
      errBanner.classList.add('hidden');
    }

    const exportBtn = document.getElementById('btn-bt-export-excel');
    const compView = document.getElementById('bt-completed-view');
    if (job.status !== 'COMPLETED' || !job.result || !job.result.summary) {
      exportBtn.classList.add('hidden');
      compView.classList.add('hidden');
      return;
    }

    exportBtn.classList.remove('hidden');
    compView.classList.remove('hidden');

    const ctx = getActiveJobViewContext(job);
    const s = ctx.summary || job.result.summary;
    const deep = computeDeepAnalytics(job, ctx.trades, ctx.blocked);
    const dur = computeBacktestDuration(job, s, ctx.trades, deep.dailyRows);
    document.getElementById('bt-res-meta').textContent =
      `${jobSyms} (${job.timeframe}) · ${job.date_from} to ${job.date_to} · Ran ${dur.ranDurationStr} / ${dur.totalWindowDays}D (${dur.activeTradingDays} active days)${dur.haltedAtBdt ? ` · Halted ${dur.haltedAtBdt}` : ''} · Created ${shared().fmtIsoToBdt(job.created_at)}`;

    // Central Asset Switcher Bar for Multi-Asset Backtest Results
    const swBar = document.getElementById('bt-asset-switcher-bar');
    const swPills = document.getElementById('bt-asset-switcher-pills');
    if (swBar && swPills) {
      swBar.classList.toggle('hidden', !ctx.isMulti);
      if (ctx.isMulti) {
        const cs = job.result.central_summary || {};
        const perStats = Array.isArray(cs.per_asset_stats) ? cs.per_asset_stats : [];
        const statBySym = new Map(perStats.map((x) => [x.symbol, x]));
        const allAct = ctx.selected === 'ALL';
        const allBtn = `<button type="button" data-bt-pick-asset-view="ALL" class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors ${allAct ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">ALL (Central · ${ctx.syms.length})</button>`;
        const symBtns = ctx.syms
          .map((sym) => {
            const st = statBySym.get(sym) || {};
            const isAct = ctx.selected === sym;
            const np = Number(st.net_pnl || 0);
            const pnlBadge = `<span class="text-[10px] font-mono ${isAct ? 'text-indigo-100' : (np >= 0 ? 'text-emerald-600' : 'text-rose-600')}">${np >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(np)))}</span>`;
            return `<button type="button" data-bt-pick-asset-view="${esc(sym)}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-mono font-bold transition-colors ${isAct ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">${esc(sym)}${pnlBadge}</button>`;
          })
          .join('');
        swPills.innerHTML = allBtn + symBtns;
      }
    }

    // Per-Asset Performance Breakdown Table (Shown in ALL Central mode)
    const perAssetCard = document.getElementById('bt-multi-per-asset-card');
    const perAssetTbody = document.getElementById('bt-multi-per-asset-tbody');
    const poolBadge = document.getElementById('bt-multi-pool-badge');
    if (perAssetCard && perAssetTbody) {
      const showPer = ctx.isMulti && ctx.selected === 'ALL';
      perAssetCard.classList.toggle('hidden', !showPer);
      if (showPer) {
        const cs = job.result.central_summary || {};
        if (poolBadge) {
          poolBadge.textContent = `${ctx.syms.length} Assets · ${s.total_trades} Total Trades · PF ${s.profit_factor}`;
        }
        const rows = Array.isArray(cs.per_asset_stats) ? cs.per_asset_stats : [];
        perAssetTbody.innerHTML = rows
          .map((r) => {
            const np = Number(r.net_pnl || 0);
            const ret = Number(r.return_pct || 0);
            return `
              <tr>
                <td><strong class="font-mono text-indigo-700">${esc(r.symbol)}</strong></td>
                <td class="font-mono">${esc(r.trades || 0)}</td>
                <td class="font-mono">${esc(r.wins || 0)}W / ${esc(r.losses || 0)}L</td>
                <td class="font-mono">${esc(r.win_rate ?? 0)}%</td>
                <td class="font-mono font-bold ${np >= 0 ? 'bt-pos' : 'bt-neg'}">${np >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(np)))}</td>
                <td class="font-mono ${ret >= 0 ? 'bt-pos' : 'bt-neg'}">${ret >= 0 ? '+' : ''}${esc(ret)}%</td>
                <td class="font-mono">${esc(r.profit_factor ?? 0)}</td>
                <td class="font-mono text-rose-600">-${esc(fmtMoney(r.max_drawdown || 0))}</td>
                <td><button type="button" data-bt-pick-asset-view="${esc(r.symbol)}" class="px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-[11px] font-bold text-indigo-700">Inspect &rarr;</button></td>
              </tr>`;
          })
          .join('');
      }
    }
    const netNum = Number(s.net_pnl || 0);
    const netCls = netNum >= 0 ? 'bt-pos' : 'bt-neg';
    const netSign = netNum >= 0 ? '+' : '-';
    const allocPctStr =
      s.allocated_pct_of_main !== null && s.allocated_pct_of_main !== undefined
        ? `${s.allocated_pct_of_main}% of $${Number(s.live_balance_usd || 0).toLocaleString('en-US')}`
        : 'Isolated Capital';

    document.getElementById('bt-res-kpis').innerHTML = `
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Final Equity &amp; Net PnL</div>
        <div class="text-xl sm:text-2xl font-extrabold font-mono mt-1.5 tabular-nums ${netNum >= 0 ? 'text-emerald-600' : 'text-rose-600'}">${esc(fmtMoney(s.final_equity))}</div>
        <div class="text-xs font-mono text-slate-500 mt-1.5"><strong class="${netNum >= 0 ? 'text-emerald-600' : 'text-rose-600'}">${netSign}${esc(fmtMoney(Math.abs(netNum)))} (${netSign}${esc(Math.abs(Number(s.return_pct || 0)))}%)</strong> · ${esc(s.bars_scanned)} bars · Ran ${esc(dur.ranDurationStr)}/${esc(dur.totalWindowDays)}D</div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Ending Risk Stage &amp; Duration</div>
        <div class="text-lg sm:text-xl font-extrabold text-slate-900 mt-1.5 leading-tight">${esc(s.current_tier)}</div>
        <div class="text-xs font-mono text-slate-500 mt-1.5">Ran: <strong class="text-indigo-700">${esc(dur.ranDurationStr)}</strong> (${esc(dur.activeTradingDays)}d active) · Next: <strong class="text-slate-800">${esc(fmtMoney(s.next_trade_risk))}</strong>${s.cycles_completed ? ` · Cycles: ${esc(s.cycles_completed)}` : ''}${dur.isHalted ? `<div class="mt-1 text-[11px] font-bold text-amber-700">Halted: ${esc(s.halt_reason)} @ ${esc(dur.haltedAtBdt)}</div>` : ''}</div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Allocated % of Main Balance</div>
        <div class="text-xl sm:text-2xl font-extrabold font-mono text-slate-900 mt-1.5 tabular-nums">${esc(fmtMoney(s.allocated_capital))}</div>
        <div class="text-xs font-mono text-slate-500 mt-1.5">${esc(allocPctStr)}</div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Win Rate &amp; Profit Factor</div>
        <div class="text-xl sm:text-2xl font-extrabold font-mono text-slate-900 mt-1.5 tabular-nums">${esc(s.win_rate_pct)}% · PF ${esc(s.profit_factor)}</div>
        <div class="text-xs font-mono text-slate-500 mt-1.5">${esc(s.total_trades)} Trades (${esc(s.wins)}W / ${esc(s.losses)}L)</div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Max Drawdown &amp; Spread Paid</div>
        <div class="text-xl sm:text-2xl font-extrabold font-mono text-rose-600 mt-1.5 tabular-nums">-${esc(fmtMoney(s.max_drawdown_usd))}</div>
        <div class="text-xs font-mono text-slate-500 mt-1.5">Real MT5 Spread Paid: <strong class="text-slate-800">${esc(fmtMoney(s.total_spread_paid_usd))}</strong></div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Blocked Entries</div>
        <div class="text-xl sm:text-2xl font-extrabold font-mono text-slate-900 mt-1.5 tabular-nums">${esc((s.blocked_daily_safeguard || 0) + (s.blocked_position_sizer || 0) + (s.blocked_spread_guard || 0))}</div>
        <div class="text-xs font-mono text-slate-500 mt-1.5">Safeguard: ${esc(s.blocked_daily_safeguard || 0)} · Sizer: ${esc(s.blocked_position_sizer || 0)} · Spread: ${esc(s.blocked_spread_guard || 0)}</div>
      </div>
    `;

    // Deep Analytics Strip
    document.getElementById('bt-deep-analytics').innerHTML = `
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Expectancy / Trade</div>
        <div class="text-base sm:text-lg font-extrabold font-mono mt-1 tabular-nums ${deep.expectancy >= 0 ? 'text-emerald-600' : 'text-rose-600'}">${deep.expectancy >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(deep.expectancy)))}</div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Avg Win / Loss (Realized R:R)</div>
        <div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1 tabular-nums">+${esc(fmtMoney(deep.avgWin))} / -${esc(fmtMoney(deep.avgLoss))} <span class="text-indigo-600">(1:${esc(deep.realizedRR)})</span></div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Best / Worst Trade</div>
        <div class="text-sm sm:text-base font-extrabold font-mono mt-1 tabular-nums"><span class="text-emerald-600">+${esc(fmtMoney(deep.bestTrade))}</span> / <span class="text-rose-600">-${esc(fmtMoney(Math.abs(deep.worstTrade)))}</span></div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Longest Win / Loss Streak</div>
        <div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1 tabular-nums">${esc(deep.maxWinStreak)} Wins / ${esc(deep.maxLossStreak)} Losses</div>
      </div>
    `;

    renderEquityChart(ctx.equityCurve || [], s.allocated_capital);

    // REPORT 1: Day-by-Day & Daily Drawdown Table
    document.getElementById('bt-daily-sub').textContent =
      `${deep.dailyRows.length} active BDT trading days (daily reset at ${shared().fmtBdtHour(deep.resetHr)} · cap ${deep.maxDailyTrades} trades/day)`;
    const dailyTbody = document.getElementById('bt-daily-tbody');
    if (!deep.dailyRows.length) {
      dailyTbody.innerHTML = '<tr><td colspan="8" class="empty-cell">No trading days recorded</td></tr>';
    } else {
      dailyTbody.innerHTML = deep.dailyRows
        .map((d) => {
          const pCls = d.pnl >= 0 ? 'bt-pos' : 'bt-neg';
          const badge = d.guard_triggered
            ? `<span class="pill pill-amber">${esc(d.guard_status)}</span>`
            : `<span class="pill pill-emerald">${esc(d.guard_status)}</span>`;
          return `
            <tr>
              <td><strong>${esc(d.day)}</strong></td>
              <td><strong>${esc(d.trades)}</strong> / ${esc(deep.maxDailyTrades)}</td>
              <td>${esc(d.wins)}W / ${esc(d.losses)}L</td>
              <td>${esc(d.win_rate_pct)}%</td>
              <td>${esc(fmtMoney(d.spread))}</td>
              <td class="${pCls}"><strong>${d.pnl >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(d.pnl)))}</strong></td>
              <td><strong>${esc(fmtMoney(d.end_equity))}</strong></td>
              <td>${badge}</td>
            </tr>`;
        })
        .join('');
    }

    // REPORT 2: Risk Management Stage Breakdown
    const stageTbody = document.getElementById('bt-risk-stage-tbody');
    if (!deep.riskStageRows.length) {
      stageTbody.innerHTML = '<tr><td colspan="6" class="empty-cell">No risk stage data</td></tr>';
    } else {
      stageTbody.innerHTML = deep.riskStageRows
        .map((r) => {
          const pCls = r.net_pnl >= 0 ? 'bt-pos' : 'bt-neg';
          return `
            <tr>
              <td><strong>${esc(r.stage)}</strong></td>
              <td>${esc(r.trades)}</td>
              <td>${esc(r.wins)}W / ${esc(r.losses)}L</td>
              <td>${esc(r.win_rate_pct)}%</td>
              <td>${esc(fmtMoney(r.avg_risk))}</td>
              <td class="${pCls}"><strong>${r.net_pnl >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(r.net_pnl)))}</strong></td>
            </tr>`;
        })
        .join('');
    }

    // REPORT 3: Strategy Direction Breakdown (BUY vs SELL)
    const dirTbody = document.getElementById('bt-strat-dir-tbody');
    dirTbody.innerHTML = deep.dirRows
      .map((r) => {
        const pCls = r.net_pnl >= 0 ? 'bt-pos' : 'bt-neg';
        const sideBadge =
          r.side === 'BUY'
            ? '<span class="pill pill-emerald">BUY</span>'
            : r.side === 'SELL'
            ? '<span class="pill pill-rose">SELL</span>'
            : '<span class="pill pill-indigo">ALL</span>';
        return `
          <tr>
            <td>${sideBadge}</td>
            <td><strong>${esc(r.trades)}</strong></td>
            <td>${esc(r.wins)}W / ${esc(r.losses)}L</td>
            <td>${esc(r.win_rate_pct)}%</td>
            <td>+${esc(fmtMoney(r.avg_win))} / -${esc(fmtMoney(r.avg_loss))}</td>
            <td>${esc(r.pf)}</td>
            <td class="${pCls}"><strong>${r.net_pnl >= 0 ? '+' : '-'}${esc(fmtMoney(Math.abs(r.net_pnl)))}</strong></td>
          </tr>`;
      })
      .join('');

    // Run Configuration Snapshot
    const cfg = job.config || {};
    const rmCfg = cfg.risk_config || {};
    const ddCfg = cfg.daily_drawdown_config || {};
    const stCfg = cfg.strategy_config || {};
    const psCfg = cfg.position_sizer_config || {};
    document.getElementById('bt-config-grid').innerHTML = `
      <div class="bt-config-box">
        <h5>Strategy (${esc(cfg.strategy_id || 'ema_trend_pullback_atr')})</h5>
        <div class="bt-config-kv"><span>EMA Fast / Slow</span><strong>${esc(stCfg.fast_ema ?? 20)} / ${esc(stCfg.slow_ema ?? 50)}</strong></div>
        <div class="bt-config-kv"><span>ATR Period / Mult</span><strong>${esc(stCfg.atr_period ?? 14)} / ${esc(stCfg.atr_sl_multiplier ?? 1.5)}x</strong></div>
        <div class="bt-config-kv"><span>R:R / Max Spread</span><strong>1:${esc(stCfg.rr_ratio ?? 1.5)} / ${esc(((stCfg.max_spread_to_sl_pct ?? 0.15) * 100).toFixed(0))}%</strong></div>
      </div>
      <div class="bt-config-box">
        <h5>Risk Model (${esc(cfg.risk_model_id || 'four_step')})</h5>
        <div class="bt-config-kv"><span>Allocated Capital</span><strong>${esc(fmtMoney(rmCfg.allocated_capital ?? 200))}</strong></div>
        <div class="bt-config-kv"><span>Target / Floor</span><strong>${esc(fmtMoney(rmCfg.profit_target ?? 400))} / ${esc(fmtMoney(rmCfg.terminal_floor ?? 0))}</strong></div>
        <div class="bt-config-kv"><span>Max Open / Rollover</span><strong>${esc(rmCfg.max_open_trades ?? 1)} / ${cfg.auto_rollover ? 'Auto' : 'Halt'}</strong></div>
      </div>
      <div class="bt-config-box">
        <h5>Position Sizer</h5>
        <div class="bt-config-kv"><span>Model</span><strong>${esc(cfg.position_sizer_id || 'universal')}</strong></div>
        <div class="bt-config-kv"><span>Risk Tolerance</span><strong>&plusmn;${esc(fmtMoney(psCfg.risk_tolerance ?? 2.0))}</strong></div>
        <div class="bt-config-kv"><span>Lot Rule</span><strong>Highest valid &le; Target</strong></div>
      </div>
      <div class="bt-config-box">
        <h5>Daily Drawdown</h5>
        <div class="bt-config-kv"><span>Reset (BDT)</span><strong>${esc(shared().fmtBdtHour(ddCfg.reset_hour_bdt ?? 3))}</strong></div>
        <div class="bt-config-kv"><span>Max Trades / Losses</span><strong>${esc(ddCfg.max_trades_daily ?? 6)} / ${esc(ddCfg.max_daily_losses ?? 4)}</strong></div>
        <div class="bt-config-kv"><span>WR Guard</span><strong>&ge; ${esc(ddCfg.min_win_rate_pct ?? 40)}% after ${esc(ddCfg.min_trades_for_win_rate ?? 5)}T</strong></div>
      </div>
    `;

    // Trade History (with filter reset to ALL)
    bt.tradeFilter = 'ALL';
    document.querySelectorAll('#bt-trade-filters [data-bt-filter]').forEach((b) => {
      b.classList.toggle('active', b.dataset.btFilter === 'ALL');
    });
    renderFilteredTrades();

    // Blocked Alerts
    const blocked = ctx.blocked || [];
    const blEl = document.getElementById('bt-blocked-list');
    if (!blocked.length) {
      blEl.innerHTML = '<div class="rounded-xl bg-slate-50 border border-slate-200/80 p-6 text-center text-xs text-slate-500">Zero blocked alerts during this backtest run.</div>';
    } else {
      blEl.innerHTML = blocked
        .slice()
        .reverse()
        .map(
          (b) => `
          <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center gap-2 text-xs">
            <div class="flex items-center gap-2 shrink-0">
              <span class="pill pill-amber">${esc(b.code)}</span>
              <span class="font-mono text-[11px] text-slate-500">${esc(shared().fmtIsoToBdt(b.time))}</span>
            </div>
            <span class="text-slate-800 leading-relaxed">${esc(b.message)}</span>
          </div>`
        )
        .join('');
    }

    // Sync Live Sub-Tab Count Badges
    const allTradesCount = Array.isArray(ctx.trades) ? ctx.trades.length : 0;
    updateResTabBadge('bt-tab-badge-daily', deep.dailyRows.length);
    updateResTabBadge('bt-tab-badge-trades', allTradesCount);
    updateResTabBadge('bt-tab-badge-alerts', blocked.length);
  }

  function stopPollingJob() {
    if (bt.pollTimer) {
      clearInterval(bt.pollTimer);
      bt.pollTimer = null;
    }
  }

  async function openJob(jobId) {
    const isSwitchingJob = bt.activeJobId !== jobId || bt.view !== 'detail';
    bt.activeJobId = jobId;
    bt.pollStartedAt = Date.now();
    if (isSwitchingJob) {
      bt.activeAssetView = 'ALL';
      setResTab('overview');
    }
    setView('detail');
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
                  loadJobs();
                }
              }
            } catch (_) {
              stopPollingJob();
            }
          }, 1500);
        }
      }
    } catch (err) {
      shared().showToast(err.message || 'Failed loading backtest job', true);
      setView('history');
    }
  }

  async function deleteJobById(jobId) {
    if (!confirm(`Permanently delete Backtest #${jobId} from history?`)) return;
    try {
      await shared().api(`/backtest/jobs/${jobId}`, { method: 'DELETE' });
      shared().showToast(`Deleted Backtest #${jobId}`);
      if (bt.activeJobId === jobId) {
        bt.activeJobId = null;
        bt.activeJobData = null;
        stopPollingJob();
        setView('history');
      }
      await loadJobs();
    } catch (err) {
      shared().showToast(err.message || 'Failed deleting backtest', true);
    }
  }

  async function exportJobById(jobId) {
    try {
      const res = await shared().api(`/backtest/jobs/${jobId}`);
      if (res.success && res.data) {
        exportJobToExcel(res.data);
      }
    } catch (err) {
      shared().showToast(err.message || 'Failed fetching backtest for Excel export', true);
    }
  }

  async function loadJobs() {
    try {
      const res = await shared().api('/backtest/jobs');
      bt.jobs = Array.isArray(res.data) ? res.data : [];
      renderHistoryTable();
    } catch (err) {
      shared().showToast(err.message || 'Failed loading backtest history', true);
    }
  }

  async function loadBlueprintsAndSymbols() {
    const api = shared().api;
    const [symRes, rmRes, ddRes, stRes, emRes, psRes] = await Promise.all([
      api('/mt5/symbols').catch(() => ({ data: [] })),
      api('/risk-models').catch(() => ({ data: [] })),
      api('/daily-drawdown-models').catch(() => ({ data: [] })),
      api('/strategies').catch(() => ({ data: [] })),
      api('/entry-modules').catch(() => ({ data: [] })),
      api('/position-sizers').catch(() => ({ data: [] })),
    ]);

    bt.symbols = Array.isArray(symRes.data) ? symRes.data : [];
    bt.riskModels = Array.isArray(rmRes.data) ? rmRes.data : [];
    bt.ddModels = Array.isArray(ddRes.data) ? ddRes.data : [];
    bt.strategies = Array.isArray(stRes.data) ? stRes.data : [];
    bt.entryModules = Array.isArray(emRes.data) && emRes.data.length
      ? emRes.data
      : [{ model_id: 'mss_fibo_entry', display_name: 'MSS + 50% Fibo Entry Module' }];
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
      const mDd = document.getElementById('bt-multi-symbol-dropdown');
      if (mDd && !e.target.closest('.bt-multi-symbol-field')) mDd.classList.add('hidden');
    });

    // Multi-Asset Backtest Mode Toggle & Multi-Symbol Picker Events (v10.1)
    document.querySelectorAll('[data-bt-asset-mode]').forEach((b) => {
      b.addEventListener('click', () => setWizardAssetMode(b.dataset.btAssetMode));
    });
    document.querySelectorAll('[data-bt-trade-mode]').forEach((btn) => {
      btn.addEventListener('click', () => setBtTradeMode(btn.dataset.btTradeMode, true));
    });
    const btTfEl = document.getElementById('bt-timeframe');
    if (btTfEl) {
      btTfEl.addEventListener('change', () => {
        const revMap = { M5: 'scalp', M15: 'intraday', H1: 'swing' };
        if (revMap[btTfEl.value]) setBtTradeMode(revMap[btTfEl.value], true);
      });
    }
    const multiSymInput = document.getElementById('bt-multi-symbol-search');
    const multiSymDd = document.getElementById('bt-multi-symbol-dropdown');
    if (multiSymInput && multiSymDd) {
      multiSymInput.addEventListener('focus', () => renderMultiSymbolDropdown(multiSymInput.value));
      multiSymInput.addEventListener('input', () => renderMultiSymbolDropdown(multiSymInput.value));
      multiSymDd.addEventListener('click', (e) => {
        const opt = e.target.closest('[data-bt-pick-multi-sym]');
        if (!opt) return;
        addMultiSymbol(opt.dataset.btPickMultiSym);
        multiSymInput.value = '';
        renderMultiSymbolDropdown('');
      });
    }
    const multiChips = document.getElementById('bt-multi-chips');
    if (multiChips) {
      multiChips.addEventListener('click', (e) => {
        const rm = e.target.closest('[data-bt-rm-multi-sym]');
        if (rm) removeMultiSymbol(rm.dataset.btRmMultiSym);
      });
    }

    // Central Asset Switcher Bar & Per-Asset Table Click Delegation
    const handleBtAssetViewPick = (e) => {
      const btn = e.target.closest('[data-bt-pick-asset-view]');
      if (!btn || !bt.activeJobData) return;
      bt.activeAssetView = btn.dataset.btPickAssetView || 'ALL';
      renderActiveJob(bt.activeJobData);
    };
    const btSwPills = document.getElementById('bt-asset-switcher-pills');
    if (btSwPills) btSwPills.addEventListener('click', handleBtAssetViewPick);
    const btPerAssetTbody = document.getElementById('bt-multi-per-asset-tbody');
    if (btPerAssetTbody) btPerAssetTbody.addEventListener('click', handleBtAssetViewPick);

    document.getElementById('bt-rm-capital').addEventListener('input', updateAllocatedPctBadge);
    document.getElementById('btn-bt-autoscale').addEventListener('click', autoScaleRiskToCapital);
    document.getElementById('bt-dd-reset-hour').addEventListener('input', updateDdResetBadge);
    document.getElementById('bt-risk-model-select').addEventListener('change', (e) => applyRiskBlueprint(e.target.value));
    document.getElementById('bt-dd-model-select').addEventListener('change', (e) => applyDdBlueprint(e.target.value));
    document.getElementById('bt-strategy-select').addEventListener('change', (e) => applyStrategyBlueprint(e.target.value));

    document.getElementById('btn-bt-new-wizard').addEventListener('click', async () => {
      await loadBlueprintsAndSymbols();
      document.getElementById('bt-run-name').value = '';
      bt.multiSymbols = [];
      setWizardAssetMode('single');
      setStep(1);
      setView('wizard');
    });
    document.getElementById('btn-bt-cancel-wizard').addEventListener('click', () => setView('history'));
    document.getElementById('btn-bt-back-history').addEventListener('click', async () => {
      setView('history');
      await loadJobs();
    });
    document.getElementById('btn-bt-refresh').addEventListener('click', () => {
      if (bt.view === 'detail' && bt.activeJobId) openJob(bt.activeJobId);
      else loadJobs();
    });

    function validateWizardPayload(p) {
      if (p.asset_mode === 'multi') {
        const syms = Array.isArray(p.symbols) ? p.symbols : [];
        if (syms.length < 2 || syms.length > 5) {
          return { step: 1, focusId: 'bt-multi-symbol-search', msg: 'Multi-Asset Backtest requires between 2 and 5 unique MT5 symbols.' };
        }
      } else if (!p.symbol) {
        return { step: 1, focusId: 'bt-symbol-search', msg: 'Please select an MT5 Asset symbol.' };
      }
      if (!p.date_from || !p.date_to) return { step: 1, focusId: 'bt-date-from', msg: 'Please select Date From and Date To.' };
      if (p.date_to < p.date_from) return { step: 1, focusId: 'bt-date-to', msg: 'End Date must be on or after Start Date.' };

      const rc = p.risk_config;
      if (!Number.isFinite(rc.allocated_capital) || rc.allocated_capital <= 0) {
        return { step: 2, focusId: 'bt-rm-capital', msg: 'Allocated Capital must be greater than 0.' };
      }
      if (!Number.isFinite(rc.profit_target) || rc.profit_target <= rc.allocated_capital) {
        return { step: 2, focusId: 'bt-rm-target', msg: 'Profit Target must be greater than Allocated Capital.' };
      }
      if (!Number.isFinite(rc.terminal_floor) || rc.terminal_floor < 0 || rc.terminal_floor >= rc.allocated_capital) {
        return { step: 2, focusId: 'bt-rm-floor', msg: 'Terminal Floor must be >= 0 and less than Allocated Capital.' };
      }
      if (!Number.isFinite(rc.max_open_trades) || rc.max_open_trades < 1) {
        return { step: 2, focusId: 'bt-rm-max-open', msg: 'Max Open Trades must be at least 1.' };
      }
      if (!Number.isFinite(p.position_sizer_config.risk_tolerance) || p.position_sizer_config.risk_tolerance < 0) {
        return { step: 2, focusId: 'bt-ps-tolerance', msg: 'Position Sizer Tolerance must be >= 0.' };
      }
      for (const t of [...(rc.profit_tiers || []), ...(rc.dd_tiers || [])]) {
        if (!Number.isFinite(t.min) || !Number.isFinite(t.max) || !Number.isFinite(t.risk) || t.risk <= 0 || t.max <= t.min) {
          return { step: 2, focusId: 'bt-rm-capital', msg: `Invalid Risk Tier Step ${t.step}: check Min < Max and Risk > 0 (or click Auto-Scale to Capital).` };
        }
      }

      const dd = p.daily_drawdown_config;
      if (!Number.isFinite(dd.reset_hour_bdt) || dd.reset_hour_bdt < 0 || dd.reset_hour_bdt > 23) {
        return { step: 3, focusId: 'bt-dd-reset-hour', msg: 'Reset Hour (BDT) must be between 0 and 23.' };
      }
      if (!Number.isFinite(dd.max_trades_daily) || dd.max_trades_daily < 1) {
        return { step: 3, focusId: 'bt-dd-max-trades', msg: 'Max Trades Daily must be at least 1.' };
      }
      if (!Number.isFinite(dd.max_daily_losses) || dd.max_daily_losses < 1) {
        return { step: 3, focusId: 'bt-dd-max-losses', msg: 'Max Daily Losses must be at least 1.' };
      }

      const sc = p.strategy_config;
      const stInputs = document.querySelectorAll('#bt-strategy-fields [data-bt-st-key]');
      for (const el of stInputs) {
        const key = el.dataset.btStKey;
        const t = el.dataset.btStType;
        if (t === 'integer' || t === 'number') {
          const val = sc[key];
          const minAttr = el.getAttribute('min');
          if (!Number.isFinite(val)) {
            return { step: 4, focusId: el.id, msg: `${key} must be a valid number.` };
          }
          if (minAttr !== null && val < Number(minAttr)) {
            return { step: 4, focusId: el.id, msg: `${key} must be >= ${minAttr}.` };
          }
        }
      }
      if (sc.fast_ema !== undefined && sc.slow_ema !== undefined && sc.slow_ema <= sc.fast_ema) {
        return { step: 4, focusId: 'bt-st-field-slow_ema', msg: 'Slow EMA must be greater than Fast EMA.' };
      }
      return null;
    }

    document.getElementById('bt-wizard-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = collectWizardPayload();
      const err = validateWizardPayload(payload);
      if (err) {
        setStep(err.step);
        shared().showToast(err.msg, true);
        const focusEl = document.getElementById(err.focusId);
        if (focusEl) setTimeout(() => focusEl.focus(), 60);
        return;
      }

      const submitBtn = document.getElementById('btn-bt-submit');
      const loader = document.getElementById('bt-submit-loader');
      submitBtn.disabled = true;
      submitBtn.textContent = 'Running Backtest...';
      loader.classList.remove('hidden');
      try {
        const res = await shared().api('/backtest/jobs', { method: 'POST', body: payload });
        shared().showToast(res.message || 'Backtest queued — running on Laptop MT5');
        await loadJobs();
        if (res.data && res.data.id) {
          openJob(res.data.id);
        }
      } catch (errResp) {
        shared().showToast(errResp.message || 'Failed to queue backtest', true);
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Run Backtest';
        loader.classList.add('hidden');
      }
    });

    // History table actions: View Details / Excel / Delete
    document.getElementById('bt-history-container').addEventListener('click', (e) => {
      const openBtn = e.target.closest('[data-open-job]');
      if (openBtn) {
        openJob(Number(openBtn.dataset.openJob));
        return;
      }
      const exBtn = e.target.closest('[data-excel-job]');
      if (exBtn) {
        exportJobById(Number(exBtn.dataset.excelJob));
        return;
      }
      const delBtn = e.target.closest('[data-delete-job]');
      if (delBtn) {
        deleteJobById(Number(delBtn.dataset.deleteJob));
      }
    });

    document.getElementById('btn-bt-export-excel').addEventListener('click', () => {
      if (bt.activeJobData) exportJobToExcel(bt.activeJobData);
    });
    document.getElementById('btn-bt-delete-active').addEventListener('click', () => {
      if (bt.activeJobId) deleteJobById(bt.activeJobId);
    });

    document.querySelectorAll('[data-bt-res-tab]').forEach((b) => {
      b.addEventListener('click', () => setResTab(b.dataset.btResTab));
    });

    document.getElementById('bt-trade-filters').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-bt-filter]');
      if (!btn) return;
      bt.tradeFilter = btn.dataset.btFilter;
      document.querySelectorAll('#bt-trade-filters [data-bt-filter]').forEach((b) => {
        b.classList.toggle('active', b === btn);
      });
      renderFilteredTrades();
    });
  }

  window.BacktestUI = {
    async onOpen() {
      if (!bt.initialized) {
        bt.initialized = true;
        setQuickDates(7);
        wireEvents();
      }
      setView('history');
      await Promise.all([loadBlueprintsAndSymbols(), loadJobs()]);
    },
    async startWizardWithBlueprint(kind, modelId) {
      if (!bt.initialized) {
        bt.initialized = true;
        setQuickDates(7);
        wireEvents();
      }
      await loadBlueprintsAndSymbols();
      if (kind === 'risk' && modelId) {
        document.getElementById('bt-risk-model-select').value = modelId;
        applyRiskBlueprint(modelId);
      } else if (kind === 'dd' && modelId) {
        document.getElementById('bt-dd-model-select').value = modelId;
        applyDdBlueprint(modelId);
      } else if (kind === 'strategy' && modelId) {
        document.getElementById('bt-strategy-select').value = modelId;
        applyStrategyBlueprint(modelId);
      }
      document.getElementById('bt-run-name').value = '';
      setStep(1);
      setView('wizard');
    },
  };
})();
