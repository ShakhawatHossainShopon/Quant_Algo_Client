(function () {
  'use strict';

  const ui = {
    open: false,
    activeTab: '',
    data: null,
    pollTimer: null,
    manualPollTimer: null,
    eventsBound: false,
    chart: null,
    chartSeries: null,
    accChart: null,
    accEqSeries: null,
    accBalSeries: null,
  };

  function S() {
    return window.QuantShared || {};
  }

  function esc(val) {
    return S().esc ? S().esc(val) : String(val ?? '');
  }

  function fmtUsd(val) {
    const n = Number(val || 0);
    if (!Number.isFinite(n)) return '$0.00';
    const sign = n < 0 ? '-' : '';
    return `${sign}$${Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function fmtSignedUsd(val) {
    const n = Number(val || 0);
    if (!Number.isFinite(n)) return '$0.00';
    const sign = n > 0 ? '+' : (n < 0 ? '-' : '');
    return `${sign}$${Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function pnlTextCls(val) {
    const n = Number(val || 0);
    if (n > 0) return 'text-emerald-700';
    if (n < 0) return 'text-rose-700';
    return 'text-slate-900';
  }

  function barToneCls(pct, baseColor = 'bg-indigo-600') {
    if (pct >= 95) return 'bg-rose-600';
    if (pct > 80) return 'bg-amber-500';
    return baseColor;
  }

  function fmtDateBdt(isoStr) {
    if (!isoStr) return '—';
    const ts = Date.parse(isoStr);
    if (!Number.isFinite(ts)) return String(isoStr).slice(0, 16);
    const d = new Date(ts + 21600 * 1000);
    const mon = d.toUTCString().slice(8, 11);
    const day = String(d.getUTCDate()).padStart(2, '0');
    const yr = d.getUTCFullYear();
    return `${day} ${mon} ${yr}`;
  }

  function todayIsoDate() {
    const d = new Date(Date.now() + 21600 * 1000);
    return d.toISOString().slice(0, 10);
  }

  function setText(id, txt) {
    const el = document.getElementById(id);
    if (el) el.textContent = String(txt);
  }

  async function loadOverview(silent = false) {
    if (!S().api) return;
    try {
      const res = await S().api('/capital/overview');
      if (res && res.data) {
        ui.data = res.data;
        renderAll(res.data);
      }
    } catch (err) {
      if (!silent && S().showToast) S().showToast(err.message || 'Failed to load capital overview', true);
    }
  }

  function getActiveBaseCapital() {
    const inp = document.getElementById('ca-base-capital-input');
    if (inp && inp.value !== '') {
      const v = parseFloat(inp.value);
      if (Number.isFinite(v) && v >= 0) return Math.round(v * 100) / 100;
    }
    const d = ui.data || {};
    const b = d.budgets || {};
    return Number(d.base_capital_usd ?? b.base_capital_usd ?? d.mt5_balance_usd ?? 0);
  }

  function updateBudgetLivePreview() {
    if (!ui.data) return;
    const baseCap = getActiveBaseCapital();
    const mt5Margin = Number(ui.data.mt5_margin || 0);
    const algoUsed = Number((ui.data.algo && ui.data.algo.used_valuation) || 0);

    const rawA = (document.getElementById('cap-budget-algo') || {}).value;
    const rawM = (document.getElementById('cap-budget-manual') || {}).value;
    const rawI = (document.getElementById('cap-budget-investment') || {}).value;
    const rawH = (document.getElementById('cap-budget-hedge') || {}).value;
    const rawMg = (document.getElementById('cap-budget-margin') || {}).value;

    const a = rawA === '' ? 0 : parseFloat(rawA);
    const m = rawM === '' ? 0 : parseFloat(rawM);
    const inv = rawI === '' ? 0 : parseFloat(rawI);
    const h = rawH === '' ? 0 : parseFloat(rawH);
    const mg = rawMg === '' ? 0 : parseFloat(rawMg);

    const hasNegOrInvalid = ![a, m, inv, h, mg].every((v) => Number.isFinite(v) && v >= 0);
    const safeA = Number.isFinite(a) && a > 0 ? a : 0;
    const safeM = Number.isFinite(m) && m > 0 ? m : 0;
    const safeInv = Number.isFinite(inv) && inv > 0 ? inv : 0;
    const safeH = Number.isFinite(h) && h > 0 ? h : 0;
    const safeMg = Number.isFinite(mg) && mg > 0 ? mg : 0;
    const tot = Math.round((safeA + safeM + safeInv + safeH + safeMg) * 100) / 100;
    const free = Math.max(0, Math.round((baseCap - tot) * 100) / 100);

    // Live stacked bar preview as user edits
    const denom = Math.max(baseCap, tot, 1);
    const algoBarPct = Math.max(0, Math.min(100, (safeA / denom) * 100));
    const manBarPct = Math.max(0, Math.min(100 - algoBarPct, (safeM / denom) * 100));
    const futBarPct = Math.max(0, Math.min(100 - algoBarPct - manBarPct, ((safeInv + safeH) / denom) * 100));
    const mgBarPct = Math.max(0, Math.min(100 - algoBarPct - manBarPct - futBarPct, (safeMg / denom) * 100));
    const utilPct = baseCap > 0 ? (tot / baseCap) * 100 : (tot > 0 ? 100 : 0);

    setText('ca-kpi-budgeted', fmtUsd(tot));
    setText('ca-kpi-util', `${Math.min(999, utilPct).toFixed(1)}% of Base Capital`);
    setText('ca-kpi-free', fmtUsd(free));
    setText('cap-master-util-pill', `${Math.min(999, utilPct).toFixed(1)}% Budgeted`);
    setText('cap-bar-algo-lbl', fmtUsd(safeA));
    setText('cap-bar-manual-lbl', fmtUsd(safeM));
    setText('cap-bar-future-lbl', fmtUsd(safeInv + safeH));
    setText('cap-bar-margin-lbl', fmtUsd(safeMg));
    setText('cap-bar-avail-lbl', fmtUsd(free));
    setText('cap-bar-total-lbl', `${fmtUsd(tot)} / ${fmtUsd(baseCap)}`);

    const bAlgo = document.getElementById('cap-bar-algo');
    const bMan = document.getElementById('cap-bar-manual');
    const bFut = document.getElementById('cap-bar-future');
    const bMg = document.getElementById('cap-bar-margin');
    if (bAlgo) bAlgo.style.width = `${algoBarPct.toFixed(2)}%`;
    if (bMan) bMan.style.width = `${manBarPct.toFixed(2)}%`;
    if (bFut) bFut.style.width = `${futBarPct.toFixed(2)}%`;
    if (bMg) bMg.style.width = `${mgBarPct.toFixed(2)}%`;

    // Live Margin Department progress bar preview
    const mgPct = safeMg > 0 ? (mt5Margin / safeMg) * 100 : (mt5Margin > 0 ? 100 : 0);
    const mgRem = Math.max(0, safeMg - mt5Margin);
    const mgOver = Math.max(0, mt5Margin - safeMg);
    setText('cap-dept-margin-pct', `${Math.min(999, mgPct).toFixed(1)}% used`);
    const mgSubEl = document.getElementById('cap-dept-margin-sub');
    if (mgSubEl) {
      mgSubEl.textContent = mgOver > 0.01
        ? `Cur Margin: ${fmtUsd(mt5Margin)} · OVER ${fmtUsd(mgOver)}`
        : `Cur Margin: ${fmtUsd(mt5Margin)} · Rem: ${fmtUsd(mgRem)}`;
      mgSubEl.className = mgOver > 0.01 ? 'text-[10px] font-mono font-bold text-rose-700' : 'text-[10px] font-mono text-slate-500';
    }
    const dMgBar = document.getElementById('cap-dept-margin-bar');
    if (dMgBar) {
      dMgBar.style.width = `${Math.max(0, Math.min(100, mgPct)).toFixed(1)}%`;
      dMgBar.className = `h-full transition-all duration-300 ${barToneCls(mgPct, 'bg-violet-600')}`;
    }

    // Strict Base Capital & Floor Validation — independent of live MT5 trading PnL fluctuations
    const el = document.getElementById('cap-budget-live-check');
    const saveBtn = document.getElementById('btn-cap-save-budgets');
    let blocked = false;

    if (hasNegOrInvalid) {
      blocked = true;
      if (el) {
        el.textContent = 'All department budgets must be valid non-negative numbers ($0 or higher).';
        el.className = 'text-[11px] font-mono font-bold text-rose-700';
      }
    } else if (safeA + 0.01 < algoUsed) {
      blocked = true;
      if (el) {
        el.textContent = `Algo Budget (${fmtUsd(safeA)}) cannot be lower than active Algo valuation (${fmtUsd(algoUsed)}).`;
        el.className = 'text-[11px] font-mono font-bold text-rose-700';
      }
    } else if (tot > baseCap + 0.01) {
      blocked = true;
      if (el) {
        el.textContent = `Exceeds Base Allocation Capital by ${fmtUsd(tot - baseCap)} (Total ${fmtUsd(tot)} / ${fmtUsd(baseCap)}) — reduce allocation to save.`;
        el.className = 'text-[11px] font-mono font-bold text-rose-700';
      }
    } else if (el) {
      el.textContent = `Total Budgeted: ${fmtUsd(tot)} / ${fmtUsd(baseCap)} · Unallocated Pool: ${fmtUsd(free)}`;
      el.className = 'text-[11px] font-mono text-slate-600';
    }

    if (saveBtn) {
      saveBtn.disabled = blocked;
      saveBtn.classList.toggle('opacity-50', blocked);
      saveBtn.classList.toggle('cursor-not-allowed', blocked);
    }
  }

  function renderAll(d) {
    if (!d) return;

    const mt5Bal = Number(d.mt5_balance_usd || 0);
    const mt5Eq = Number(d.mt5_equity_usd || 0);
    const mt5Margin = Number(d.mt5_margin || 0);
    const mt5MarginFree = Number(d.mt5_margin_free ?? Math.max(0, mt5Eq - mt5Margin));
    const mode = String(d.account_mode || 'UNKNOWN').toUpperCase();

    const b = d.budgets || {};
    const algoBudget = Number(b.algo || 0);
    const manualBudget = Number(b.manual || 0);
    const invBudget = Number(b.investment || 0);
    const hedgeBudget = Number(b.hedge || 0);
    const marginBudget = Number(b.margin || 0);
    const totalBudgeted = Number(b.total_budgeted || (algoBudget + manualBudget + invBudget + hedgeBudget + marginBudget));
    const freePool = Number(b.unbudgeted_free_pool ?? Math.max(0, mt5Bal - totalBudgeted));

    const algo = d.algo || {};
    const algoUsed = Number(algo.used_valuation || 0);
    const algoRem = Number(algo.remaining ?? Math.max(0, algoBudget - algoUsed));
    const algoNet = Number(algo.net_pnl || 0);
    const algoReal = Number(algo.realized_pnl || 0);
    const algoFlt = Number(algo.floating_pnl || 0);

    const manual = d.manual || {};
    const manualEq = Number(manual.valuation_equity || 0);
    const manualNet = Number(manual.net_pnl || 0);
    const manualReal = Number(manual.realized_pnl || 0);
    const manualFlt = Number(manual.floating_pnl || 0);

    const inv = d.investment || { budget: invBudget, used: 0, remaining: invBudget };
    const hedge = d.hedge || { budget: hedgeBudget, used: 0, remaining: hedgeBudget };

    const an = d.analytics || {};
    const combinedPnl = Number(an.combined_net_pnl ?? (algoNet + manualNet));
    const combinedRetPct = Number(an.combined_return_pct || 0);
    const combinedTrades = Number(an.combined_trades || 0);
    const combinedWr = Number(an.combined_win_rate_pct || 0);

    const ls = d.ledger_summary || {};
    const totalDep = Number(ls.total_deposited || 0);
    const totalPay = Number(ls.total_payouts || 0);
    const netPrin = Number(ls.net_principal || 0);
    const trueGrowth = Number(an.true_account_growth_usd ?? ls.true_account_growth_usd ?? 0);
    const trueGrowthPct = Number(an.true_growth_pct || 0);

    // Shared Header Pills across Capital pages
    document.querySelectorAll('[data-cap-mode-pill]').forEach((pill) => {
      pill.textContent = `MT5 · ${mode}`;
      pill.className = mode === 'REAL'
        ? 'px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold uppercase text-emerald-700'
        : 'px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700';
    });
    const updTxt = `Updated ${new Date().toLocaleTimeString()}`;
    document.querySelectorAll('[data-cap-updated]').forEach((el) => { el.textContent = updTxt; });

    // ---------- 1) Capital Allocation Page ----------
    const baseCap = Number(d.base_capital_usd ?? b.base_capital_usd ?? Math.max(mt5Bal, totalBudgeted));
    const baseFreePool = Math.max(0, Math.round((baseCap - totalBudgeted) * 100) / 100);
    const utilPct = baseCap > 0 ? Math.min(100, (totalBudgeted / baseCap) * 100) : 0;
    setText('ca-kpi-budgeted', fmtUsd(totalBudgeted));
    setText('ca-kpi-util', `${utilPct.toFixed(1)}% of Base Capital`);
    setText('ca-kpi-free', fmtUsd(baseFreePool));

    const setInp = (id, val) => {
      const el = document.getElementById(id);
      if (el && document.activeElement !== el) el.value = String(val);
    };
    setInp('ca-base-capital-input', baseCap);
    setInp('cap-budget-algo', algoBudget);
    setInp('cap-budget-manual', manualBudget);
    setInp('cap-budget-investment', invBudget);
    setInp('cap-budget-hedge', hedgeBudget);
    setInp('cap-budget-margin', marginBudget);
    updateBudgetLivePreview();

    const algoUsedPct = algoBudget > 0 ? Math.min(100, (algoUsed / algoBudget) * 100) : 0;
    setText('cap-dept-algo-pct', `${algoUsedPct.toFixed(1)}% used`);
    setText('cap-dept-algo-sub', `Used: ${fmtUsd(algoUsed)} · Rem: ${fmtUsd(algoRem)}`);
    const dAlgoBar = document.getElementById('cap-dept-algo-bar');
    if (dAlgoBar) {
      dAlgoBar.style.width = `${algoUsedPct.toFixed(1)}%`;
      dAlgoBar.className = `h-full transition-all duration-300 ${barToneCls(algoUsedPct, 'bg-indigo-600')}`;
    }

    const manUsedPct = manualBudget > 0 ? Math.min(100, (manualEq / manualBudget) * 100) : 0;
    setText('cap-dept-manual-pct', `${manUsedPct.toFixed(0)}%`);
    setText('cap-dept-manual-sub', `Desk Eq: ${fmtUsd(manualEq)} · Tier: ${manual.current_tier || '—'}`);
    const dManBar = document.getElementById('cap-dept-manual-bar');
    if (dManBar) {
      dManBar.style.width = `${manUsedPct.toFixed(1)}%`;
      dManBar.className = `h-full transition-all duration-300 ${barToneCls(manUsedPct, 'bg-emerald-600')}`;
    }

    const invDeptUsed = Number(inv.used || 0);
    const invDeptPct = invBudget > 0 ? Math.min(100, (invDeptUsed / invBudget) * 100) : 0;
    setText('cap-dept-inv-sub', `Used: ${fmtUsd(invDeptUsed)} · Rem: ${fmtUsd(inv.remaining ?? Math.max(0, invBudget - invDeptUsed))}`);
    const dInvBar = document.getElementById('cap-dept-inv-bar');
    if (dInvBar) dInvBar.style.width = `${invDeptPct.toFixed(1)}%`;
    const hedgeDeptUsed = Number(hedge.used || 0);
    const hedgeDeptPct = hedgeBudget > 0 ? Math.min(100, (hedgeDeptUsed / hedgeBudget) * 100) : 0;
    setText('cap-dept-hedge-sub', `Used: ${fmtUsd(hedgeDeptUsed)} · Rem: ${fmtUsd(hedge.remaining ?? Math.max(0, hedgeBudget - hedgeDeptUsed))}`);
    const dHedgeBar = document.getElementById('cap-dept-hedge-bar');
    if (dHedgeBar) dHedgeBar.style.width = `${hedgeDeptPct.toFixed(1)}%`;

    renderAlgoBreakdown(Array.isArray(algo.clients_breakdown) ? algo.clients_breakdown : []);

    // ---------- 2) Profit & Payouts Page ----------
    setText('pp-kpi-payouts', fmtUsd(totalPay));
    setText('pp-kpi-deposited', fmtUsd(totalDep));
    setText('pp-kpi-principal', fmtUsd(netPrin));
    const entries = Array.isArray(d.entries) ? d.entries : [];
    setText('cap-ledger-count-pill', `${ls.entry_count || entries.length} Entr${(ls.entry_count || entries.length) === 1 ? 'y' : 'ies'}`);
    renderLedgerList(entries);

    // ---------- 3) Account & Balance Health Page ----------
    const health = d.health || {};
    const hScore = Number(health.score ?? 100);
    const hGrade = String(health.grade || 'HEALTHY');
    const hPill = document.getElementById('acc-health-pill');
    if (hPill) {
      hPill.textContent = `Health: ${hScore}/100 · ${hGrade}`;
      hPill.className = hScore >= 85
        ? 'px-2.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-extrabold uppercase text-emerald-700'
        : hScore >= 65
          ? 'px-2.5 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-extrabold uppercase text-indigo-700'
          : hScore >= 45
            ? 'px-2.5 py-0.5 rounded-md bg-amber-50 border border-amber-200 font-mono text-[10px] font-extrabold uppercase text-amber-800'
            : 'px-2.5 py-0.5 rounded-md bg-rose-50 border border-rose-200 font-mono text-[10px] font-extrabold uppercase text-rose-700';
    }

    const mt5Flt = Number(d.mt5_floating_pnl_usd ?? (mt5Eq - mt5Bal));
    const fltDd = Number(health.floating_dd_pct || 0);
    const marginUsage = Number(health.margin_usage_pct ?? (mt5Eq > 0 ? (mt5Margin / mt5Eq) * 100 : 0));
    const marginLvl = d.mt5_margin_level_pct;
    const freeMarginPct = Number(health.free_margin_pct ?? (mt5Eq > 0 ? (mt5MarginFree / mt5Eq) * 100 : 100));
    const totExpUsd = Number(health.total_held_exposure_usd || 0);
    const totExpPct = Number(health.total_exposure_pct || 0);
    const overBud = Number(health.over_budget_usd || 0);

    setText('acc-mt5-balance', fmtUsd(mt5Bal));
    setText('acc-bal-reserve-sub', overBud > 0.01 ? `Over-Budgeted by ${fmtUsd(overBud)}` : `Free Reserve: ${fmtUsd(freePool)}`);
    setText('acc-mt5-equity', fmtUsd(mt5Eq));
    setText('acc-mt5-floating', `Floating: ${fmtSignedUsd(mt5Flt)}${fltDd > 0 ? ` (-${fltDd.toFixed(1)}% DD)` : ''}`);
    setText('acc-mt5-margin', fmtUsd(mt5Margin));
    setText('acc-margin-pct', `${marginUsage.toFixed(1)}% · Level: ${marginLvl != null ? `${Number(marginLvl).toFixed(0)}%` : 'Safe'}`);
    setText('acc-mt5-margin-free', fmtUsd(mt5MarginFree));
    setText('acc-free-margin-pct', `${freeMarginPct.toFixed(1)}% Cushion`);
    setText('acc-total-exposure', fmtUsd(totExpUsd));
    setText('acc-total-exposure-sub', `${totExpPct.toFixed(1)}% of Live Equity`);

    setText('acc-rec-dep', fmtUsd(totalDep));
    setText('acc-rec-pay', fmtUsd(totalPay));
    setText('acc-rec-prin', fmtUsd(netPrin));
    setText('acc-exp-reserve', fmtUsd(freePool));
    const accGr = document.getElementById('acc-rec-growth');
    if (accGr) {
      accGr.textContent = fmtSignedUsd(trueGrowth);
      accGr.className = pnlTextCls(trueGrowth);
    }

    renderAccountHealthVisuals(d, health, mt5Bal, mt5Eq, freePool, totalBudgeted);

    // ---------- 4) Account Analytics Page ----------
    const anPnl = document.getElementById('an-kpi-pnl');
    if (anPnl) {
      anPnl.textContent = fmtSignedUsd(combinedPnl);
      anPnl.className = `mt-1 text-xl font-extrabold font-mono tabular-nums ${pnlTextCls(combinedPnl)}`;
    }
    setText('an-kpi-ret', `Return: ${combinedRetPct >= 0 ? '+' : ''}${combinedRetPct.toFixed(2)}%`);
    const anGr = document.getElementById('an-kpi-growth');
    if (anGr) {
      anGr.textContent = fmtSignedUsd(trueGrowth);
      anGr.className = `mt-1 text-xl font-extrabold font-mono tabular-nums ${pnlTextCls(trueGrowth)}`;
    }
    setText('an-kpi-growth-pct', `Growth: ${trueGrowthPct >= 0 ? '+' : ''}${trueGrowthPct.toFixed(2)}%`);
    setText('an-kpi-trades', String(combinedTrades));
    setText('an-kpi-wr', `Win Rate: ${combinedWr.toFixed(1)}%`);
    setText('an-kpi-bal', fmtUsd(mt5Bal));
    setText('an-kpi-eq', `Equity: ${fmtUsd(mt5Eq)}`);

    setText('an-algo-ret-pill', `${Number(algo.return_pct || 0) >= 0 ? '+' : ''}${Number(algo.return_pct || 0).toFixed(2)}%`);
    const anAlgoNet = document.getElementById('an-algo-net');
    if (anAlgoNet) {
      anAlgoNet.textContent = fmtSignedUsd(algoNet);
      anAlgoNet.className = `font-extrabold mt-0.5 ${pnlTextCls(algoNet)}`;
    }
    setText('an-algo-split', `Real: ${fmtSignedUsd(algoReal)} · Flt: ${fmtSignedUsd(algoFlt)}`);
    setText('an-algo-wr', `${Number(algo.win_rate_pct || 0).toFixed(1)}%`);
    setText('an-algo-trades', `${algo.total_trades || 0} Trades (${algo.wins || 0} Wins)`);

    setText('an-manual-ret-pill', `${Number(manual.return_pct || 0) >= 0 ? '+' : ''}${Number(manual.return_pct || 0).toFixed(2)}%`);
    const anManNet = document.getElementById('an-manual-net');
    if (anManNet) {
      anManNet.textContent = fmtSignedUsd(manualNet);
      anManNet.className = `font-extrabold mt-0.5 ${pnlTextCls(manualNet)}`;
    }
    setText('an-manual-split', `Real: ${fmtSignedUsd(manualReal)} · Flt: ${fmtSignedUsd(manualFlt)}`);
    setText('an-manual-wr', `${Number(manual.win_rate_pct || 0).toFixed(1)}%`);
    setText('an-manual-trades', `${manual.total_trades || 0} Trades (${manual.wins || 0} Wins)`);

    if (ui.activeTab === 'capital-analytics') {
      renderGrowthChart(Array.isArray(an.growth_series) ? an.growth_series : []);
    }
  }

  function renderAccountDonut(containerId, slices, centerLabel) {
    const el = document.getElementById(containerId);
    if (!el) return;
    const total = slices.reduce((acc, s) => acc + Math.max(0, Number(s.value || 0)), 0) || 1;
    const r = 56;
    const circ = 2 * Math.PI * r;
    let offset = 0;
    const arcs = slices.map((s) => {
      const val = Math.max(0, Number(s.value || 0));
      const len = (val / total) * circ;
      const svg = `<circle cx="75" cy="75" r="${r}" fill="none" stroke="${s.color}" stroke-width="18" stroke-dasharray="${len.toFixed(2)} ${(circ - len).toFixed(2)}" stroke-dashoffset="${(-offset).toFixed(2)}" transform="rotate(-90 75 75)" />`;
      offset += len;
      return svg;
    }).join('');
    el.innerHTML = `<svg viewBox="0 0 150 150" class="w-full h-full"><circle cx="75" cy="75" r="${r}" fill="none" stroke="#e2e8f0" stroke-width="18" />${arcs}<text x="75" y="79" text-anchor="middle" class="fill-slate-800 text-[13px] font-extrabold font-mono">${esc(centerLabel)}</text></svg>`;
  }

  function renderAccountHealthVisuals(d, health, mt5Bal, mt5Eq, freePool, totalBudgeted) {
    const b = d.budgets || {};
    renderAccountDonut('acc-dept-donut', [
      { value: Number(b.algo || 0), color: '#4f46e5' },
      { value: Number(b.manual || 0), color: '#059669' },
      { value: Number(b.investment || 0), color: '#0ea5e9' },
      { value: Number(b.hedge || 0), color: '#f59e0b' },
      { value: Number(b.margin || 0), color: '#7c3aed' },
      { value: Math.max(0, freePool), color: '#cbd5e1' },
    ], `${Number(health.score ?? 100)}/100`);

    const gaugesEl = document.getElementById('acc-safety-gauges');
    if (gaugesEl) {
      const freeMarginPct = Number(health.free_margin_pct ?? 100);
      const baseCapForHealth = Number(d.base_capital_usd ?? b.base_capital_usd ?? mt5Bal);
      const budCoverPct = baseCapForHealth > 0 ? Math.min(100, (totalBudgeted / baseCapForHealth) * 100) : 0;
      const overBud = Number(health.over_budget_usd || 0) > 0.01;
      const expPct = Math.min(100, Number(health.total_exposure_pct || 0));
      const rows = [
        ['Free Margin Cushion', `${freeMarginPct.toFixed(1)}%`, freeMarginPct, freeMarginPct >= 70 ? 'bg-emerald-600' : freeMarginPct >= 40 ? 'bg-amber-500' : 'bg-rose-600'],
        ['Budgets / Base Capital', overBud ? `OVER (+${fmtUsd(health.over_budget_usd)})` : `${budCoverPct.toFixed(1)}%`, overBud ? 100 : budCoverPct, overBud ? 'bg-rose-600' : 'bg-indigo-600'],
        ['Active Desk Risk Load', `${Number(health.total_exposure_pct || 0).toFixed(1)}%`, expPct, expPct >= 85 ? 'bg-rose-600' : expPct >= 60 ? 'bg-amber-500' : 'bg-sky-600'],
      ];
      gaugesEl.innerHTML = rows.map(([lbl, valTxt, w, cls]) => `
        <div class="space-y-1">
          <div class="flex items-center justify-between text-[11px]">
            <span class="text-slate-600 font-semibold">${esc(lbl)}</span>
            <strong class="text-slate-900">${esc(valTxt)}</strong>
          </div>
          <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full ${cls}" style="width:${Math.max(0, Math.min(100, w)).toFixed(1)}%"></div></div>
        </div>
      `).join('');
    }

    // 5-Department Health Matrix (Algo · Manual · Investment · Hedge · Margin)
    const matEl = document.getElementById('acc-desk-matrix');
    const desks = health.desks || {};
    if (matEl) {
      const items = [
        ['Algo Desk', desks.algo || {}, '#4f46e5', 'bg-indigo-50 text-indigo-700 border-indigo-200', false],
        ['Manual Desk', desks.manual || {}, '#059669', 'bg-emerald-50 text-emerald-700 border-emerald-200', false],
        ['Investment Desk', desks.investment || {}, '#0ea5e9', 'bg-sky-50 text-sky-700 border-sky-200', false],
        ['Hedge Desk', desks.hedge || {}, '#f59e0b', 'bg-amber-50 text-amber-800 border-amber-200', false],
        ['Margin Dept', desks.margin || {}, '#7c3aed', 'bg-violet-50 text-violet-700 border-violet-200', true],
      ];
      matEl.innerHTML = items.map(([name, info, hex, pillCls, isMargin]) => {
        const bud = Number(info.budget || 0);
        const eq = Number(info.live_equity ?? bud);
        const used = Number(info.used || 0);
        const pnl = Number(info.net_pnl || 0);
        const avail = info.available_cap != null ? Number(info.available_cap) : Math.max(0, eq - used);
        const barPct = isMargin
          ? Math.max(0, Math.min(100, Number(info.used_pct ?? (bud > 0 ? (used / bud) * 100 : 0))))
          : (eq > 0 ? Math.max(0, Math.min(100, (avail / eq) * 100)) : 0);
        const barHex = isMargin && barPct >= 95 ? '#e11d48' : (isMargin && barPct >= 75 ? '#f59e0b' : hex);
        const bodyRows = isMargin
          ? `
              <div class="flex justify-between"><span>Margin Budget:</span><strong>${fmtUsd(bud)}</strong></div>
              <div class="flex justify-between"><span>Current Margin:</span><strong class="${Number(info.over_usd || 0) > 0.01 ? 'text-rose-700' : 'text-violet-700'}">${fmtUsd(used)}</strong></div>
              <div class="flex justify-between"><span>Remaining Cushion:</span><strong class="text-emerald-700">${fmtUsd(avail)}</strong></div>`
          : `
              <div class="flex justify-between"><span>Budget / Live Eq:</span><strong>${fmtUsd(bud)} / ${fmtUsd(eq)}</strong></div>
              <div class="flex justify-between"><span>Used / Held Risk:</span><strong class="text-amber-700">${fmtUsd(used)}</strong></div>
              <div class="flex justify-between"><span>Net PnL:</span><strong class="${pnlTextCls(pnl)}">${fmtSignedUsd(pnl)}</strong></div>`;
        return `
          <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <strong class="text-slate-900 font-sans text-xs">${esc(name)}</strong>
              <span class="px-1.5 py-0.5 rounded border text-[9px] font-bold ${pillCls}">${esc(info.active_label || 'Active')}</span>
            </div>
            <div class="space-y-0.5 text-[11px] text-slate-600">${bodyRows}</div>
            <div class="h-1.5 w-full rounded-full bg-slate-200 overflow-hidden"><div class="h-full rounded-full" style="background:${barHex};width:${barPct.toFixed(1)}%"></div></div>
          </div>`;
      }).join('');
    }

    // Actionable Health Diagnostics
    const diagEl = document.getElementById('acc-diagnostics-list');
    const diags = Array.isArray(health.diagnostics) ? health.diagnostics : [];
    setText('acc-diag-count', `${diags.length} Checks`);
    if (diagEl) {
      diagEl.innerHTML = diags.length
        ? diags.map((item) => {
          const lvl = String(item.level || 'ok');
          const cls = lvl === 'danger'
            ? 'border-rose-200 bg-rose-50/70 text-rose-900'
            : lvl === 'warn'
              ? 'border-amber-200 bg-amber-50/70 text-amber-900'
              : 'border-emerald-200 bg-emerald-50/60 text-emerald-900';
          const icon = lvl === 'danger' ? '✕' : (lvl === 'warn' ? '⚠' : '✓');
          return `
            <div class="rounded-lg border px-3 py-2 flex items-start gap-2.5 ${cls}">
              <span class="font-extrabold text-xs mt-0.5">${icon}</span>
              <div class="min-w-0">
                <div class="font-bold text-xs">${esc(item.title)}</div>
                <div class="text-[11px] opacity-90 font-mono mt-0.5">${esc(item.detail)}</div>
              </div>
            </div>`;
        }).join('')
        : '<div class="text-slate-400 font-mono">No diagnostics available.</div>';
    }

    // Account Balance & Equity Chart
    if (ui.activeTab === 'capital-account') {
      renderAccountEquityChart(Array.isArray(health.equity_curve) ? health.equity_curve : [], mt5Bal, mt5Eq);
    }
  }

  function renderAccountEquityChart(curvePts, mt5Bal, mt5Eq) {
    const el = document.getElementById('acc-equity-chart');
    if (!el || el.offsetParent === null || typeof window.LightweightCharts === 'undefined') return;

    let pts = curvePts
      .filter((p) => p && Number.isFinite(Number(p.time)) && Number.isFinite(Number(p.value)))
      .map((p) => ({ time: Number(p.time), value: Number(p.value) }))
      .sort((a, b) => a.time - b.time);

    if (pts.length < 2) {
      const nowT = Math.floor(Date.now() / 1000);
      pts = [{ time: nowT - 3600, value: mt5Bal }, { time: nowT, value: mt5Eq }];
    }
    const clean = [];
    let lastT = 0;
    pts.forEach((p) => {
      const t = p.time <= lastT ? lastT + 1 : p.time;
      lastT = t;
      clean.push({ time: t, value: p.value });
    });

    setText('acc-eq-pts-pill', `${clean.length} pts · Live`);
    if (ui.accChart) { ui.accChart.remove(); ui.accChart = null; }
    ui.accChart = window.LightweightCharts.createChart(el, {
      width: el.clientWidth || 560,
      height: 205,
      layout: { background: { type: 'solid', color: '#ffffff' }, textColor: '#475569', fontFamily: 'JetBrains Mono, ui-monospace, monospace' },
      grid: { vertLines: { color: '#f1f5f9' }, horzLines: { color: '#f1f5f9' } },
      rightPriceScale: { borderColor: '#e2e8f0' },
      timeScale: { borderColor: '#e2e8f0', timeVisible: true, secondsVisible: false },
    });
    const eqColor = mt5Eq >= mt5Bal ? '#059669' : '#e11d48';
    ui.accEqSeries = ui.accChart.addAreaSeries({
      lineColor: eqColor,
      topColor: mt5Eq >= mt5Bal ? 'rgba(5,150,105,0.22)' : 'rgba(225,29,72,0.2)',
      bottomColor: 'rgba(255,255,255,0.01)',
      lineWidth: 2,
      title: 'Equity',
    });
    ui.accBalSeries = ui.accChart.addLineSeries({
      color: '#4f46e5',
      lineWidth: 1,
      lineStyle: 2,
      title: 'Balance',
    });
    ui.accEqSeries.setData(clean);
    ui.accBalSeries.setData(clean.map((p) => ({ time: p.time, value: mt5Bal })));
    ui.accChart.timeScale().fitContent();
  }

  function renderGrowthChart(seriesPts) {
    const container = document.getElementById('cap-growth-chart');
    if (!container || typeof window.LightweightCharts === 'undefined') return;
    setText('an-chart-points-pill', `${seriesPts.length} pts`);

    if (!ui.chart) {
      ui.chart = window.LightweightCharts.createChart(container, {
        width: container.clientWidth || 640,
        height: container.clientHeight || 280,
        layout: {
          background: { type: 'solid', color: '#ffffff' },
          textColor: '#475569',
          fontFamily: 'JetBrains Mono, ui-monospace, monospace',
        },
        grid: {
          vertLines: { color: '#f1f5f9' },
          horzLines: { color: '#f1f5f9' },
        },
        rightPriceScale: { borderColor: '#e2e8f0' },
        timeScale: { borderColor: '#e2e8f0', timeVisible: true, secondsVisible: false },
      });
      ui.chartSeries = ui.chart.addAreaSeries({
        lineColor: '#4f46e5',
        topColor: 'rgba(79, 70, 229, 0.22)',
        bottomColor: 'rgba(79, 70, 229, 0.02)',
        lineWidth: 2,
      });
    } else if (container.clientWidth > 100) {
      ui.chart.applyOptions({ width: container.clientWidth, height: container.clientHeight || 280 });
    }

    const cleanPts = seriesPts
      .filter((p) => p && Number.isFinite(Number(p.time)) && Number.isFinite(Number(p.value)))
      .map((p) => ({ time: Number(p.time), value: Number(p.value) }))
      .sort((a, b) => a.time - b.time);

    if (cleanPts.length && ui.chartSeries) {
      ui.chartSeries.setData(cleanPts);
      ui.chart.timeScale().fitContent();
    }
  }

  function renderAlgoBreakdown(clients) {
    const wrap = document.getElementById('cap-algo-control-list');
    if (!wrap) return;
    if (!clients.length) {
      wrap.innerHTML = `<div class="rounded-lg border border-slate-200/80 bg-slate-50 py-5 px-3 text-center text-xs text-slate-500 font-mono">No Algo Clients created yet. Create one inside the Algo workspace.</div>`;
      return;
    }

    const statusCls = (st) => {
      const u = String(st || '').toUpperCase();
      if (u === 'RUNNING') return 'bg-emerald-50 border-emerald-200 text-emerald-700';
      if (u === 'PAUSED') return 'bg-amber-50 border-amber-200 text-amber-700';
      return 'bg-slate-100 border-slate-200 text-slate-600';
    };

    const mobileCards = clients.map((c) => `
      <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3 space-y-2 text-left">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-xs font-extrabold text-slate-900 truncate">#${esc(c.id)} · ${esc(c.name)}</div>
            <div class="text-[10px] font-mono text-slate-500">${esc(c.symbol)} · ${esc(c.timeframe)}</div>
          </div>
          <span class="px-1.5 py-0.5 rounded border font-mono text-[9px] font-bold uppercase shrink-0 ${statusCls(c.status)}">${esc(c.status)}</span>
        </div>
        <div class="grid grid-cols-3 gap-1.5 rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5 font-mono text-[10px]">
          <div><span class="block text-[9px] text-slate-400">ALLOCATED</span><strong class="text-slate-900">${esc(fmtUsd(c.allocated_capital))}</strong></div>
          <div><span class="block text-[9px] text-slate-400">VALUATION</span><strong class="text-indigo-700">${esc(fmtUsd(c.valuation))}</strong></div>
          <div><span class="block text-[9px] text-slate-400">NET PNL</span><strong class="${pnlTextCls(c.net_pnl)}">${esc(fmtSignedUsd(c.net_pnl))}</strong></div>
        </div>
      </div>`).join('');

    const desktopRows = clients.map((c) => `
      <tr>
        <td class="text-slate-500">#${esc(c.id)}</td>
        <td class="font-bold text-slate-900">${esc(c.name)}</td>
        <td class="font-mono font-semibold text-indigo-700">${esc(c.symbol)} · ${esc(c.timeframe)}</td>
        <td><span class="px-1.5 py-0.5 rounded border font-mono text-[9px] font-bold uppercase ${statusCls(c.status)}">${esc(c.status)}</span></td>
        <td class="font-mono text-slate-700">${esc(fmtUsd(c.allocated_capital))}</td>
        <td class="font-mono font-bold text-slate-900">${esc(fmtUsd(c.valuation))}</td>
        <td class="font-mono font-bold ${pnlTextCls(c.net_pnl)}">${esc(fmtSignedUsd(c.net_pnl))}</td>
        <td class="font-mono text-slate-600">${esc(c.total_trades)}T (${esc(Number(c.win_rate_pct || 0).toFixed(0))}%)</td>
      </tr>`).join('');

    wrap.innerHTML = `
      <div class="mt-mobile-cards-only space-y-2.5">${mobileCards}</div>
      <div class="mt-desktop-table-only overflow-x-auto rounded-lg border border-slate-200">
        <table class="mt-table text-left">
          <thead>
            <tr>
              <th>ID</th>
              <th>Client</th>
              <th>Market</th>
              <th>Status</th>
              <th>Allocated</th>
              <th>Valuation</th>
              <th>Net PnL</th>
              <th>Stats</th>
            </tr>
          </thead>
          <tbody>${desktopRows}</tbody>
        </table>
      </div>`;
  }

  function renderLedgerList(entries) {
    const wrap = document.getElementById('cap-ledger-list');
    if (!wrap) return;
    if (!entries.length) {
      wrap.innerHTML = `<div class="rounded-lg border border-slate-200/80 bg-slate-50 py-5 px-3 text-center text-xs text-slate-400 font-mono">No payouts, deposits, or profit distributions recorded yet.</div>`;
      return;
    }

    const typeBadge = (et) => String(et || '').toUpperCase() === 'DEPOSIT'
      ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
      : 'bg-amber-50 border-amber-200 text-amber-800';

    const mobileCards = entries.map((e) => {
      const isDep = String(e.entry_type).toUpperCase() === 'DEPOSIT';
      return `
        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3 space-y-1.5 text-left">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 min-w-0">
              <span class="px-1.5 py-0.5 rounded border font-mono text-[9px] font-extrabold uppercase ${typeBadge(e.entry_type)}">${esc(e.entry_type)}</span>
              <strong class="font-mono text-sm ${isDep ? 'text-emerald-700' : 'text-amber-800'}">${isDep ? '+' : '-'}${esc(fmtUsd(e.amount_usd))}</strong>
            </div>
            <button type="button" data-cap-del-ledger="${esc(e.id)}" class="px-2 py-1 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-bold">Delete</button>
          </div>
          <div class="flex items-center justify-between text-[11px] font-mono text-slate-500">
            <span>${esc(e.method || '—')}</span>
            <span>${esc(fmtDateBdt(e.recorded_at))}</span>
          </div>
          ${e.note ? `<div class="text-[11px] text-slate-600 leading-snug">${esc(e.note)}</div>` : ''}
        </div>`;
    }).join('');

    const desktopRows = entries.map((e) => {
      const isDep = String(e.entry_type).toUpperCase() === 'DEPOSIT';
      return `
        <tr>
          <td class="text-slate-500 font-mono">#${esc(e.id)}</td>
          <td class="font-mono text-slate-600">${esc(fmtDateBdt(e.recorded_at))}</td>
          <td><span class="px-1.5 py-0.5 rounded border font-mono text-[9px] font-extrabold uppercase ${typeBadge(e.entry_type)}">${esc(e.entry_type)}</span></td>
          <td class="font-mono font-extrabold ${isDep ? 'text-emerald-700' : 'text-amber-800'}">${isDep ? '+' : '-'}${esc(fmtUsd(e.amount_usd))}</td>
          <td class="text-slate-700">${esc(e.method || '—')}</td>
          <td class="text-slate-600 max-w-[260px] truncate" title="${esc(e.note || '')}">${esc(e.note || '—')}</td>
          <td class="text-right">
            <button type="button" data-cap-del-ledger="${esc(e.id)}" class="px-2 py-0.5 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-bold">Delete</button>
          </td>
        </tr>`;
    }).join('');

    wrap.innerHTML = `
      <div class="mt-mobile-cards-only space-y-2">${mobileCards}</div>
      <div class="mt-desktop-table-only overflow-x-auto rounded-lg border border-slate-200">
        <table class="mt-table text-left">
          <thead>
            <tr>
              <th>ID</th>
              <th>Date (BDT)</th>
              <th>Type</th>
              <th>Amount</th>
              <th>Method</th>
              <th>Note</th>
              <th class="text-right">Action</th>
            </tr>
          </thead>
          <tbody>${desktopRows}</tbody>
        </table>
      </div>`;
  }

  async function loadManualBudgetStrip() {
    const strip = document.getElementById('manual-budget-strip');
    if (!strip || !S().api) return;
    try {
      const res = await S().api('/manual-trade/snapshot');
      if (!res || !res.data) return;
      const d = res.data;
      const snap = d.snapshot || {};
      const sum = snap.desk_summary || {};
      const manualBudget = Number(d.manual_budget ?? sum.allocated_capital ?? 0);
      const deskEq = Number(sum.valuation_equity ?? sum.allocated_capital ?? 0);
      const pct = manualBudget > 0 ? Math.min(100, (deskEq / manualBudget) * 100) : 0;

      const lbl = document.getElementById('manual-budget-summary');
      const bar = document.getElementById('manual-budget-bar');
      const eqLbl = document.getElementById('manual-budget-equity');
      if (lbl) lbl.textContent = `Manual Budget: ${fmtUsd(manualBudget)}`;
      if (eqLbl) eqLbl.textContent = `Desk Equity: ${fmtUsd(deskEq)} (${pct.toFixed(0)}%)`;
      if (bar) {
        bar.style.width = `${pct.toFixed(1)}%`;
        bar.className = `h-full rounded-full transition-all duration-300 ${barToneCls(pct, 'bg-emerald-600')}`;
      }
    } catch (_) {}
  }

  function bindEvents() {
    if (ui.eventsBound) return;
    ui.eventsBound = true;

    const dateInput = document.getElementById('cap-ledger-date');
    if (dateInput && !dateInput.value) {
      dateInput.value = todayIsoDate();
    }

    document.querySelectorAll('[data-cap-refresh]').forEach((btn) => {
      btn.addEventListener('click', () => loadOverview(false));
    });

    ['ca-base-capital-input', 'cap-budget-algo', 'cap-budget-manual', 'cap-budget-investment', 'cap-budget-hedge', 'cap-budget-margin'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.addEventListener('input', updateBudgetLivePreview);
    });

    const btnSaveBase = document.getElementById('btn-ca-save-base');
    if (btnSaveBase) {
      btnSaveBase.addEventListener('click', async () => {
        const val = parseFloat((document.getElementById('ca-base-capital-input') || {}).value);
        if (!Number.isFinite(val) || val < 0) {
          S().showToast('Enter a valid non-negative Base Allocation Capital', true);
          return;
        }
        btnSaveBase.disabled = true;
        try {
          const res = await S().api('/capital/base-capital', {
            method: 'POST',
            body: { base_capital_usd: Number(val.toFixed(2)) },
          });
          S().showToast((res && res.message) || 'Base Allocation Capital updated');
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed to update Base Allocation Capital', true);
        } finally {
          btnSaveBase.disabled = false;
        }
      });
    }

    const budgetForm = document.getElementById('form-cap-budgets');
    if (budgetForm) {
      budgetForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btn-cap-save-budgets');
        const algo = parseFloat((document.getElementById('cap-budget-algo') || {}).value);
        const manual = parseFloat((document.getElementById('cap-budget-manual') || {}).value);
        const investment = parseFloat((document.getElementById('cap-budget-investment') || {}).value) || 0;
        const hedge = parseFloat((document.getElementById('cap-budget-hedge') || {}).value) || 0;
        const margin = parseFloat((document.getElementById('cap-budget-margin') || {}).value) || 0;
        const baseCap = getActiveBaseCapital();
        const tot = Math.round((algo + manual + investment + hedge + margin) * 100) / 100;

        if (!Number.isFinite(algo) || algo < 0 || !Number.isFinite(manual) || manual < 0 || investment < 0 || hedge < 0 || margin < 0) {
          S().showToast('Enter valid non-negative department budgets', true);
          return;
        }
        if (tot > baseCap + 0.01) {
          S().showToast(`Total Department Budgets (${fmtUsd(tot)}) cannot exceed Base Allocation Capital (${fmtUsd(baseCap)})`, true);
          updateBudgetLivePreview();
          return;
        }
        if (btn) btn.disabled = true;
        try {
          const res = await S().api('/capital/budgets', {
            method: 'POST',
            body: { base_capital_usd: baseCap, algo, manual, investment, hedge, margin },
          });
          S().showToast((res && res.message) || 'Department budgets saved');
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed to save department budgets', true);
        } finally {
          if (btn) btn.disabled = false;
          updateBudgetLivePreview();
        }
      });
    }

    const ledgerForm = document.getElementById('form-cap-ledger');
    if (ledgerForm) {
      ledgerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const typeEl = document.getElementById('cap-ledger-type');
        const amtEl = document.getElementById('cap-ledger-amount');
        const methodEl = document.getElementById('cap-ledger-method');
        const dateEl = document.getElementById('cap-ledger-date');
        const noteEl = document.getElementById('cap-ledger-note');
        const btn = document.getElementById('btn-cap-ledger-submit');

        const amountUsd = parseFloat((amtEl && amtEl.value) || '');
        if (!Number.isFinite(amountUsd) || amountUsd <= 0) {
          S().showToast('Enter a positive USD amount', true);
          return;
        }
        if (btn) btn.disabled = true;
        try {
          const res = await S().api('/capital/ledger', {
            method: 'POST',
            body: {
              entry_type: (typeEl && typeEl.value) || 'PAYOUT',
              amount_usd: Number(amountUsd.toFixed(2)),
              method: (methodEl && methodEl.value.trim()) || '',
              note: (noteEl && noteEl.value.trim()) || '',
              recorded_at: (dateEl && dateEl.value) ? `${dateEl.value}T12:00:00Z` : undefined,
            },
          });
          if (amtEl) amtEl.value = '';
          if (noteEl) noteEl.value = '';
          S().showToast((res && res.message) || 'Ledger entry recorded');
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed to record ledger entry', true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    }

    const ledgerList = document.getElementById('cap-ledger-list');
    if (ledgerList) {
      ledgerList.addEventListener('click', async (e) => {
        const delBtn = e.target.closest('[data-cap-del-ledger]');
        if (!delBtn) return;
        const id = parseInt(delBtn.dataset.capDelLedger || '0', 10);
        if (!id) return;
        delBtn.disabled = true;
        try {
          const res = await S().api(`/capital/ledger/${id}`, { method: 'DELETE' });
          S().showToast((res && res.message) || `Deleted entry #${id}`);
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed to delete entry', true);
          delBtn.disabled = false;
        }
      });
    }
  }

  window.CapitalAnalyticsUI = {
    onOpen(tabName) {
      ui.open = true;
      ui.activeTab = tabName || ui.activeTab || 'capital-allocation';
      bindEvents();
      loadOverview(false);
      clearInterval(ui.pollTimer);
      ui.pollTimer = setInterval(() => {
        if (ui.open) loadOverview(true);
      }, 6000);
    },
    onLeave() {
      ui.open = false;
      clearInterval(ui.pollTimer);
      ui.pollTimer = null;
    },
    onManualOpen() {
      loadManualBudgetStrip();
      clearInterval(ui.manualPollTimer);
      ui.manualPollTimer = setInterval(loadManualBudgetStrip, 8000);
    },
    onManualLeave() {
      clearInterval(ui.manualPollTimer);
      ui.manualPollTimer = null;
    },
  };
})();
