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
    pnlChart: null,
    pnlPeriod: 'monthly',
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

  function updateBudgetLivePreview() {
    if (!ui.data) return;
    const mt5Bal = Number(ui.data.mt5_balance_usd || 0);
    const mt5Margin = Number(ui.data.mt5_margin || 0);
    const algoUsed = Number((ui.data.algo && (ui.data.algo.allocated_capital ?? ui.data.algo.used_valuation)) || 0);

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
    const pb = (ui.data && ui.data.profit_bucket) || {};
    const bucketHeld = Math.max(0, Number(pb.available_usd || 0) + Number(pb.pending_payouts || 0));
    const appSetup = (ui.data && ui.data.app_setup) || {};
    const tradingCap = appSetup.effective_trading_capital_usd !== undefined
      ? Math.max(0, Number(appSetup.effective_trading_capital_usd || 0))
      : Math.max(0, Math.round((mt5Bal - bucketHeld) * 100) / 100);
    const free = Math.max(0, Math.round((tradingCap - tot) * 100) / 100);

    // Live stacked bar preview as user edits (uses Trading Capital = MT5 - Profit Bucket)
    const denom = Math.max(tradingCap, tot, 1);
    const algoBarPct = Math.max(0, Math.min(100, (safeA / denom) * 100));
    const manBarPct = Math.max(0, Math.min(100 - algoBarPct, (safeM / denom) * 100));
    const invBarPct = Math.max(0, Math.min(100 - algoBarPct - manBarPct, (safeInv / denom) * 100));
    const hedgeBarPct = Math.max(0, Math.min(100 - algoBarPct - manBarPct - invBarPct, (safeH / denom) * 100));
    const mgBarPct = Math.max(0, Math.min(100 - algoBarPct - manBarPct - invBarPct - hedgeBarPct, (safeMg / denom) * 100));
    const utilPct = tradingCap > 0 ? (tot / tradingCap) * 100 : (tot > 0 ? 100 : 0);

    setText('cap-master-util-pill', `${Math.min(999, utilPct).toFixed(1)}% Budgeted`);
    setText('cap-bar-algo-lbl', fmtUsd(safeA));
    setText('cap-bar-manual-lbl', fmtUsd(safeM));
    setText('cap-bar-inv-lbl', fmtUsd(safeInv));
    setText('cap-bar-hedge-lbl', fmtUsd(safeH));
    setText('cap-bar-margin-lbl', fmtUsd(safeMg));
    setText('cap-bar-avail-lbl', fmtUsd(free));
    setText('cap-bar-total-lbl', `${fmtUsd(tot)} / ${fmtUsd(tradingCap)}`);

    const bAlgo = document.getElementById('cap-bar-algo');
    const bMan = document.getElementById('cap-bar-manual');
    const bInv = document.getElementById('cap-bar-inv');
    const bHedge = document.getElementById('cap-bar-hedge');
    const bMg = document.getElementById('cap-bar-margin');
    if (bAlgo) bAlgo.style.width = `${algoBarPct.toFixed(2)}%`;
    if (bMan) bMan.style.width = `${manBarPct.toFixed(2)}%`;
    if (bInv) bInv.style.width = `${invBarPct.toFixed(2)}%`;
    if (bHedge) bHedge.style.width = `${hedgeBarPct.toFixed(2)}%`;
    if (bMg) bMg.style.width = `${mgBarPct.toFixed(2)}%`;

    const propData = (ui.data && ui.data.prop_hypothesis) || {};
    const notionalCap = Number(propData.virtual_account_size || 0) > 0
      ? Number(propData.virtual_account_size)
      : (tradingCap > 0 ? tradingCap * 10 : mt5Bal * 10);
    const realPctStr = (val) => `${(notionalCap > 0 ? (val / notionalCap) * 100 : 0).toFixed(2)}% of Notional`;
    setText('cap-prop-pct-algo', realPctStr(safeA));
    setText('cap-prop-pct-manual', realPctStr(safeM));
    setText('cap-prop-pct-investment', realPctStr(safeInv));
    setText('cap-prop-pct-hedge', realPctStr(safeH));
    setText('cap-prop-pct-margin', realPctStr(safeMg));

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
    const mgGuardPill = document.getElementById('cap-margin-guard-pill');
    if (mgGuardPill) {
      if (safeMg <= 0) {
        mgGuardPill.textContent = 'Margin Guard: OFF ($0)';
        mgGuardPill.className = 'px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600';
      } else if (mt5Margin >= safeMg) {
        mgGuardPill.textContent = `MARGIN FULL — New Entries Paused (${fmtUsd(mt5Margin)} / ${fmtUsd(safeMg)})`;
        mgGuardPill.className = 'px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-300 font-mono text-[10px] font-bold text-rose-700';
      } else {
        mgGuardPill.textContent = `Margin Guard: ACTIVE (${fmtUsd(mt5Margin)} / ${fmtUsd(safeMg)})`;
        mgGuardPill.className = 'px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700';
      }
    }

    // Strict Balance & Floor Validation — disable Save when invalid or over Live MT5 Balance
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
        el.textContent = `Algo Budget (${fmtUsd(safeA)}) cannot be lower than active Algo allocated capital (${fmtUsd(algoUsed)}).`;
        el.className = 'text-[11px] font-mono font-bold text-rose-700';
      }
    } else if (tot > tradingCap + 0.01) {
      blocked = true;
      if (el) {
        el.textContent = `Exceeds Trading Capital by ${fmtUsd(tot - tradingCap)} (Total ${fmtUsd(tot)} / ${fmtUsd(tradingCap)}) — reduce allocation or move Profit Bucket to Free Reserve.`;
        el.className = 'text-[11px] font-mono font-bold text-rose-700';
      }
    } else if (el) {
      el.textContent = `Total Budgeted: ${fmtUsd(tot)} / ${fmtUsd(tradingCap)} · Free Pool: ${fmtUsd(free)}`;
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
    const algoUsed = Number((algo.allocated_capital ?? algo.used_valuation) || 0);
    const algoVal = Number(algo.used_valuation ?? algoUsed);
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

    // ---------- 1) Capital Allocation & App Setup Pages ----------
    const pbTop = d.profit_bucket || {};
    const bucketHeldTop = Math.max(0, Number(pbTop.available_usd || 0) + Number(pbTop.pending_payouts || 0));
    const appSetup = d.app_setup || {};
    const isFixedCap = !!appSetup.is_fixed_active;
    const tradingCapTop = appSetup.effective_trading_capital_usd !== undefined
      ? Math.max(0, Number(appSetup.effective_trading_capital_usd || 0))
      : Math.max(0, Math.round((mt5Bal - bucketHeldTop) * 100) / 100);
    const utilPct = tradingCapTop > 0 ? Math.min(100, (totalBudgeted / tradingCapTop) * 100) : 0;
    const propVirtualTop = Number((d.prop_hypothesis && d.prop_hypothesis.virtual_account_size) || 0);
    const notionalHero = propVirtualTop > 0 ? propVirtualTop : (isFixedCap ? tradingCapTop * 10 : mt5Bal * 10);
    setText('ca-kpi-balance-title', 'Notional Account Size (10x)');
    setText('ca-kpi-balance', fmtUsd(notionalHero));
    setText('ca-kpi-equity', isFixedCap
      ? `10% Max DD Pool: ${fmtUsd(tradingCapTop)} · Live MT5: ${fmtUsd(mt5Bal)}`
      : `10% Max DD Pool: ${fmtUsd(mt5Bal)} · Equity: ${fmtUsd(mt5Eq)}`);
    setText('ca-kpi-budgeted', fmtUsd(totalBudgeted));
    setText('ca-kpi-util', `${utilPct.toFixed(1)}% of Max DD Pool (${fmtUsd(tradingCapTop)})`);
    setText('ca-kpi-free', fmtUsd(freePool));

    const caSetupPill = document.getElementById('ca-app-setup-pill');
    if (caSetupPill) {
      if (isFixedCap) {
        caSetupPill.textContent = `Notional: ${fmtUsd(propVirtualTop)} · App Cap: ${fmtUsd(appSetup.base_app_capital_usd || 0)}`;
        caSetupPill.className = 'px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 text-indigo-700 font-mono text-[10px] font-bold';
      } else {
        caSetupPill.textContent = `Notional: ${fmtUsd(propVirtualTop)} · Auto (MT5)`;
        caSetupPill.className = 'px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 font-mono text-[10px] font-bold';
      }
    }

    // App Setup page KPIs & Open-Positions Reset Guard
    setText('app-setup-mt5-bal', fmtUsd(mt5Bal));
    setText('app-setup-mt5-eq', `Equity: ${fmtUsd(mt5Eq)} (${fmtSignedUsd(mt5Eq - mt5Bal)})`);
    setText('app-setup-fixed-cap', isFixedCap ? fmtUsd(tradingCapTop) : 'Not Set');
    setText('app-setup-fixed-sub', isFixedCap
      ? `Base: ${fmtUsd(appSetup.base_app_capital_usd || 0)} · Reserve Added: ${fmtUsd(appSetup.bucket_to_reserve_usd || 0)}`
      : 'Click Start From Fresh to begin');
    const modePill = document.getElementById('app-setup-mode-pill');
    if (modePill) {
      modePill.textContent = isFixedCap ? 'ACTIVE' : 'NOT SET';
      modePill.className = isFixedCap
        ? 'px-2 py-0.5 rounded bg-emerald-100 border border-emerald-300 text-[10px] font-mono font-bold text-emerald-800'
        : 'px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-mono font-bold text-slate-600';
    }
    setText('app-setup-reserve', fmtUsd(isFixedCap ? (appSetup.mt5_reserve_unallocated_usd ?? Math.max(0, mt5Bal - tradingCapTop)) : mt5Bal));
    setText('app-setup-reserve-sub', isFixedCap ? 'Held outside Running Capital in MT5' : 'Full MT5 Balance available');

    const defRatio = appSetup.default_ratio || { algo: 30, manual: 20, investment: 30, hedge: 10, margin: 5 };
    const setRatioInp = (id, val) => {
      const el = document.getElementById(id);
      if (el && document.activeElement !== el && el.dataset.dirty !== '1') {
        el.value = String(val);
      }
    };
    setRatioInp('ratio-algo', defRatio.algo ?? 30);
    setRatioInp('ratio-manual', defRatio.manual ?? 20);
    setRatioInp('ratio-investment', defRatio.investment ?? 30);
    setRatioInp('ratio-hedge', defRatio.hedge ?? 10);
    setRatioInp('ratio-margin', defRatio.margin ?? 5);
    const ratioSum = Number(defRatio.algo || 0) + Number(defRatio.manual || 0) + Number(defRatio.investment || 0) + Number(defRatio.hedge || 0) + Number(defRatio.margin || 0);
    const ratioFree = Math.max(0, 100 - ratioSum);
    setText('ratio-free-preview', `${ratioFree.toFixed(1)}%`);
    setText('ratio-live-check', `Total: ${ratioSum.toFixed(1)}% allocated · ${ratioFree.toFixed(1)}% Free`);

    const algoCount = Number(appSetup.algo_clients_count ?? ((d.algo && Array.isArray(d.algo.breakdown) ? d.algo.breakdown.length : 0)));
    const algoBadge = document.getElementById('app-setup-algo-badge');
    if (algoBadge) {
      if (algoCount > 0) {
        algoBadge.textContent = `${algoCount} Algo Client${algoCount === 1 ? '' : 's'} — Delete first`;
        algoBadge.className = 'px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 font-mono text-[11px] font-bold text-rose-700';
      } else {
        algoBadge.textContent = '0 Algo Clients';
        algoBadge.className = 'px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 font-mono text-[11px] font-bold text-emerald-700';
      }
    }

    const openPosCount = Number(appSetup.open_positions_count ?? ((d.drawdown_control && d.drawdown_control.live_mt5_positions_count) || 0));
    const openPosBadge = document.getElementById('app-setup-open-pos-badge');
    if (openPosBadge) {
      if (openPosCount > 0) {
        openPosBadge.textContent = `${openPosCount} Open Position${openPosCount === 1 ? '' : 's'} — Close trades`;
        openPosBadge.className = 'px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 font-mono text-[11px] font-bold text-rose-700';
      } else {
        openPosBadge.textContent = '0 Open Positions';
        openPosBadge.className = 'px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 font-mono text-[11px] font-bold text-emerald-700';
      }
    }
    const freshResetBlocked = algoCount > 0 || openPosCount > 0;
    const openFreshBtn = document.getElementById('btn-open-fresh-modal');
    const lockReasonEl = document.getElementById('app-setup-lock-reason');
    if (openFreshBtn) {
      openFreshBtn.disabled = freshResetBlocked;
      openFreshBtn.title = algoCount > 0
        ? `Blocked: ${algoCount} Algo client(s) exist — delete all Algo clients first`
        : (openPosCount > 0
          ? `Blocked: ${openPosCount} open position(s) must be closed first`
          : 'Start fresh with a new Running Capital and wipe all previous profits & history');
    }
    if (lockReasonEl) {
      if (freshResetBlocked) {
        const parts = [];
        if (algoCount > 0) parts.push(`${algoCount} Algo client(s) active`);
        if (openPosCount > 0) parts.push(`${openPosCount} open position(s)`);
        lockReasonEl.textContent = `Locked: ${parts.join(' & ')} — clear to unlock`;
        lockReasonEl.classList.remove('hidden');
      } else {
        lockReasonEl.textContent = '';
        lockReasonEl.classList.add('hidden');
      }
    }

    // Starting Balance Baseline & Balance-Aligned MT5 PnL (v10.1.3)
    const bl = d.baseline || {};
    const blBal = bl.balance_usd !== null && bl.balance_usd !== undefined ? Number(bl.balance_usd) : null;
    const blInp = document.getElementById('ca-baseline-input');
    if (blInp && document.activeElement !== blInp && blBal !== null) {
      blInp.value = String(blBal);
    }
    const blBadge = document.getElementById('ca-aligned-pnl-badge');
    if (blBadge) {
      if (blBal !== null && bl.aligned_mt5_pnl_usd !== null && bl.aligned_mt5_pnl_usd !== undefined) {
        const ap = Number(bl.aligned_mt5_pnl_usd);
        const unt = Number(bl.untracked_mt5_delta_usd || 0);
        const untStr = Math.abs(unt) >= 0.01 ? ` · Untracked MT5: ${fmtSignedUsd(unt)}` : '';
        blBadge.textContent = `Actual MT5 PnL: ${fmtSignedUsd(ap)} (vs ${fmtUsd(blBal)})${untStr}`;
        blBadge.className = `px-2.5 py-1 rounded-lg border font-mono text-[11px] font-bold ${ap >= 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700'}`;
      } else {
        blBadge.textContent = 'Actual MT5 PnL: Enter Starting Balance (e.g. $2500) & click Set Baseline';
        blBadge.className = 'px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-mono text-[11px] font-bold text-slate-600';
      }
    }

    const denom = Math.max(tradingCapTop, totalBudgeted, 1);
    const algoBarPct = Math.max(0, Math.min(100, (algoBudget / denom) * 100));
    const manBarPct = Math.max(0, Math.min(100 - algoBarPct, (manualBudget / denom) * 100));
    const futBarPct = Math.max(0, Math.min(100 - algoBarPct - manBarPct, ((invBudget + hedgeBudget) / denom) * 100));

    setText('cap-master-util-pill', `${utilPct.toFixed(1)}% Budgeted`);
    setText('cap-bar-algo-lbl', fmtUsd(algoBudget));
    setText('cap-bar-manual-lbl', fmtUsd(manualBudget));
    setText('cap-bar-future-lbl', fmtUsd(invBudget + hedgeBudget));
    setText('cap-bar-avail-lbl', fmtUsd(freePool));
    setText('cap-bar-total-lbl', `${fmtUsd(totalBudgeted)} / ${fmtUsd(tradingCapTop)}`);

    const bAlgo = document.getElementById('cap-bar-algo');
    const bMan = document.getElementById('cap-bar-manual');
    const bFut = document.getElementById('cap-bar-future');
    if (bAlgo) bAlgo.style.width = `${algoBarPct.toFixed(2)}%`;
    if (bMan) bMan.style.width = `${manBarPct.toFixed(2)}%`;
    if (bFut) bFut.style.width = `${futBarPct.toFixed(2)}%`;

    const setInp = (id, val) => {
      const el = document.getElementById(id);
      if (el && document.activeElement !== el && el.dataset.dirty !== '1') {
        el.value = String(val);
      }
    };
    setInp('cap-budget-algo', algoBudget);
    setInp('cap-budget-manual', manualBudget);
    setInp('cap-budget-investment', invBudget);
    setInp('cap-budget-hedge', hedgeBudget);
    setInp('cap-budget-margin', marginBudget);
    updateBudgetLivePreview();

    const algoUsedPct = algoBudget > 0 ? Math.min(100, (algoUsed / algoBudget) * 100) : 0;
    setText('cap-dept-algo-pct', `${algoUsedPct.toFixed(1)}% used`);
    const algoEqSuffix = Math.abs(algoVal - algoUsed) > 0.01 ? ` · Eq: ${fmtUsd(algoVal)}` : '';
    setText('cap-dept-algo-sub', `Used: ${fmtUsd(algoUsed)} · Rem: ${fmtUsd(algoRem)}${algoEqSuffix}`);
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

    // Prop-Firm Hypothesis (Theory of Drawdown) Card & Department % Badges
    const prop = d.prop_hypothesis || {};
    const propEnabled = prop.enabled !== false;
    const propDdPct = Number(prop.dd_pct || 10);
    const propReal = Number(prop.real_capital_usd ?? mt5Bal);
    const propVirtual = Number(prop.virtual_account_size || 0);
    setText('app-setup-notional', fmtUsd(propVirtual));
    setText('app-setup-notional-sub', `Max DD: ${propDdPct.toFixed(1)}% · Risk Pool: ${fmtUsd(propReal)}`);
    const propNetPct = Number(prop.net_pnl_pct || 0);
    const propMaxDdPct = Number(prop.max_dd_used_pct || 0);
    const propRemDdPct = Number(prop.remaining_dd_pct ?? propDdPct);
    const propRemDdUsd = Number(prop.remaining_dd_usd ?? propReal);

    const propEnEl = document.getElementById('prop-hyp-enabled');
    if (propEnEl && document.activeElement !== propEnEl) propEnEl.checked = propEnabled;
    const propDdInp = document.getElementById('prop-hyp-dd-pct');
    if (propDdInp && document.activeElement !== propDdInp && propDdInp.dataset.dirty !== '1') {
      propDdInp.value = String(propDdPct);
    }
    const propMinWd = Number(prop.min_withdraw_usd || 0);
    const propMinWdInp = document.getElementById('prop-hyp-min-withdraw');
    if (propMinWdInp && document.activeElement !== propMinWdInp && propMinWdInp.dataset.dirty !== '1') {
      propMinWdInp.value = String(propMinWd);
    }
    const propMinWdPill = document.getElementById('prop-hyp-min-wd-pill');
    if (propMinWdPill) {
      if (propMinWd > 0) {
        propMinWdPill.textContent = `Min Withdraw: ${fmtUsd(propMinWd)}`;
        propMinWdPill.classList.remove('hidden');
      } else {
        propMinWdPill.classList.add('hidden');
      }
    }
    setText('prop-hyp-status-pill', propEnabled ? `${propDdPct}% Max DD Cap` : 'Paused');
    const target5Usd = propVirtual * 0.05;
    setText('prop-hyp-target-badge', `5% Target: +${fmtUsd(target5Usd)}`);
    setText('prop-hyp-real', fmtUsd(propReal));
    setText('prop-hyp-virtual', fmtUsd(propVirtual));
    setText('prop-hyp-dd-label', `DD Used: ${propMaxDdPct.toFixed(2)}%`);
    setText('prop-hyp-dd-rem', prop.breached ? 'BREACHED' : `${propRemDdPct.toFixed(2)}% Left ($${propRemDdUsd.toFixed(0)})`);
    const propDdBar = document.getElementById('prop-hyp-dd-bar');
    if (propDdBar) {
      const barPct = propDdPct > 0 ? Math.min(100, (propMaxDdPct / propDdPct) * 100) : 0;
      propDdBar.style.width = `${barPct.toFixed(1)}%`;
      propDdBar.className = 'h-full bg-rose-600 transition-all duration-300';
    }
    const pDepts = prop.departments || {};
    ['algo', 'manual', 'investment', 'hedge', 'margin'].forEach((k) => {
      const info = pDepts[k] || {};
      const nPct = propVirtual > 0
        ? ((Number(info.budget_usd || 0) / propVirtual) * 100).toFixed(2)
        : Number(info.budget_virtual_pct || 0).toFixed(2);
      setText(`cap-prop-pct-${k}`, `${nPct}% of Notional`);
    });
    const resInfo = pDepts.reserve || {};
    setText(
      'ca-kpi-free-prop',
      propEnabled && propVirtual > 0
        ? `Available (${Number(resInfo.budget_virtual_pct || 0).toFixed(2)}% Scaled)`
        : 'Available to allocate'
    );

    renderAlgoBreakdown(Array.isArray(algo.clients_breakdown) ? algo.clients_breakdown : []);

    // ---------- 2) Profit & Payouts + Profit Bucket ----------
    const pb = d.profit_bucket || {};
    ui.profitBucketAvail = Number(pb.available_usd || 0);
    setText('ca-bucket-pill', `Profit Bucket: ${fmtUsd(pb.available_usd || 0)}`);
    setText('pb-free-pool-pill', `Free Pool: ${fmtUsd(freePool)}`);
    setText('pb-available', fmtUsd(pb.available_usd || 0));
    setText('pb-sources-sub', `Algo: ${fmtUsd(pb.algo_profit || 0)} · Manual: ${fmtUsd(pb.manual_profit || 0)}`);
    setText('pb-pending', fmtUsd(pb.pending_payouts || 0));
    setText('pb-confirmed', fmtUsd(pb.confirmed_payouts || 0));
    setText('pb-moved', fmtUsd(pb.moved_to_reserve || 0));
    const btnPbPay = document.getElementById('btn-pb-pay-submit');
    const btnPbRes = document.getElementById('btn-pb-move-reserve');
    const pbPayInp = document.getElementById('pb-pay-amount');
    const pbResInp = document.getElementById('pb-res-amount');
    const maxAvailStr = ui.profitBucketAvail > 0 ? ui.profitBucketAvail.toFixed(2) : '0';
    if (pbPayInp) pbPayInp.max = maxAvailStr;
    if (pbResInp) pbResInp.max = maxAvailStr;
    const validatePbAmt = (inp, btn) => {
      if (!btn) return;
      const v = inp ? parseFloat(inp.value) : NaN;
      const invalid = ui.profitBucketAvail <= 0 || (inp && inp.value !== '' && (!Number.isFinite(v) || v <= 0 || v > ui.profitBucketAvail + 0.01));
      btn.disabled = invalid;
      btn.classList.toggle('opacity-50', invalid);
      btn.classList.toggle('cursor-not-allowed', invalid);
    };
    validatePbAmt(pbPayInp, btnPbPay);
    validatePbAmt(pbResInp, btnPbRes);
    setText('pb-gross-lbl', `Gross Realized Profit: ${fmtUsd(pb.gross_profit || 0)}`);
    const grossDen = Math.max(0.01, Number(pb.gross_profit || 0));
    const setBarW = (id, v) => {
      const bEl = document.getElementById(id);
      if (bEl) bEl.style.width = `${Math.min(100, Math.max(0, (Number(v || 0) / grossDen) * 100)).toFixed(1)}%`;
    };
    setBarW('pb-bar-avail', pb.available_usd);
    setBarW('pb-bar-pending', pb.pending_payouts);
    setBarW('pb-bar-confirmed', pb.confirmed_payouts);
    setBarW('pb-bar-moved', pb.moved_to_reserve);

    setText('pp-kpi-payouts', fmtUsd(totalPay));
    setText('pp-kpi-deposited', fmtUsd(totalDep));
    setText('pp-kpi-principal', fmtUsd(netPrin));
    const entries = Array.isArray(d.entries) ? d.entries : [];
    setText('cap-ledger-count-pill', `${ls.entry_count || entries.length} Entr${(ls.entry_count || entries.length) === 1 ? 'y' : 'ies'}`);
    renderLedgerList(entries);
    const pbEntries = entries.filter((e) => {
      const et = String(e.entry_type || '').toUpperCase();
      return et === 'PAYOUT' || et === 'BUCKET_TO_RESERVE';
    });
    setText('pb-ledger-count-pill', `${pbEntries.length} Entr${pbEntries.length === 1 ? 'y' : 'ies'}`);
    renderLedgerList(pbEntries, 'pb-ledger-list');

    // ---------- 2b) Drawdown Control (Universal Zero-Floor + 80%/90% Daily DD) ----------
    const dc = d.drawdown_control || {};
    const dcCfg = dc.config || {};
    const uEn = dcCfg.universal_enabled !== false;
    const uEq = Number(dc.live_equity_usd ?? mt5Eq);
    setText('dc-univ-equity', fmtUsd(uEq));
    const uPill = document.getElementById('dc-univ-pill');
    if (uPill) {
      if (!uEn) {
        uPill.textContent = 'Universal: OFF';
        uPill.className = 'px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600';
      } else if (dc.universal_hit) {
        uPill.textContent = 'UNIVERSAL HIT (Equity ≤ $0)';
        uPill.className = 'px-2.5 py-0.5 rounded-full bg-rose-600 border border-rose-700 font-mono text-[10px] font-bold text-white';
      } else {
        uPill.textContent = 'Universal: ARMED (Floor $0)';
        uPill.className = 'px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-300 font-mono text-[10px] font-bold text-slate-800';
      }
    }

    const dEn = dcCfg.daily_enabled !== false;
    const dLim = Number(dcCfg.daily_limit_usd ?? 100);
    const dRiskTaken = Number(dc.algo_manual_risk_taken_usd || 0);
    const d80 = Number(dc.entry_80_usd ?? dLim * 0.8);
    const dLoss = Number(dc.daily_loss_usd || 0);
    const d90 = Number(dc.hedge_90_usd ?? dLim * 0.9);
    const dNet = Number(dc.daily_net_usd || 0);
    const dFloat = Number(dc.live_floating_usd ?? mt5Float);
    const dRealLoss = Number(dc.today_am_realized_loss_usd || 0);
    const dOpenRisk = Number(dc.open_sl_risk_usd || 0);
    const pct80 = d80 > 0 ? Math.min(100, (dRiskTaken / d80) * 100) : 0;
    const pct90 = d90 > 0 ? Math.min(100, (dLoss / d90) * 100) : 0;

    setText('dc-daily-risk-taken', `${fmtUsd(dRiskTaken)} / ${fmtUsd(d80)}`);
    setText('dc-80-pct', `(${pct80.toFixed(0)}%)`);
    setText('dc-80-rem', `${fmtUsd(Math.max(0, d80 - dRiskTaken))} left`);
    setText('dc-am-realized-loss', fmtUsd(dRealLoss));
    setText('dc-am-open-risk', fmtUsd(dOpenRisk));
    const b80 = document.getElementById('dc-80-bar');
    if (b80) {
      b80.style.width = `${pct80.toFixed(1)}%`;
      b80.className = `h-full transition-all duration-300 rounded-full ${dc.hit_80 ? 'bg-rose-600' : 'bg-indigo-600'}`;
    }
    const badge80 = document.getElementById('dc-80-status-badge');
    if (badge80) {
      if (!dEn || dLim <= 0) {
        badge80.textContent = 'OFF';
        badge80.className = 'px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600';
      } else if (dc.hit_80) {
        badge80.textContent = 'ENTRIES BLOCKED';
        badge80.className = 'px-2 py-0.5 rounded-full bg-rose-600 border border-rose-700 font-mono text-[10px] font-bold text-white';
      } else {
        badge80.textContent = 'ENTRIES OPEN';
        badge80.className = 'px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700';
      }
    }

    setText('dc-daily-loss', `-${fmtUsd(dLoss)} / -${fmtUsd(d90)}`);
    setText('dc-90-pct', `(${pct90.toFixed(0)}%)`);
    setText('dc-90-rem', `${fmtUsd(Math.max(0, d90 - dLoss))} buffer`);
    const floatEl = document.getElementById('dc-live-float');
    if (floatEl) {
      floatEl.textContent = `${dFloat >= 0 ? '+' : '-'}${fmtUsd(Math.abs(dFloat))}`;
      floatEl.className = dFloat < 0 ? 'text-rose-700' : 'text-emerald-700';
    }
    setText('dc-daily-net', `${dNet >= 0 ? '+' : '-'}${fmtUsd(Math.abs(dNet))}`);
    setText('dc-100-cap', fmtUsd(dLim));
    const b90 = document.getElementById('dc-90-bar');
    if (b90) {
      b90.style.width = `${pct90.toFixed(1)}%`;
      b90.className = `h-full transition-all duration-300 rounded-full ${dc.hit_90 ? 'bg-rose-600' : 'bg-amber-500'}`;
    }
    const badge90 = document.getElementById('dc-90-status-badge');
    if (badge90) {
      if (!dEn || dLim <= 0 || dcCfg.daily_hedge_90_enabled === false) {
        badge90.textContent = 'HEDGE OFF';
        badge90.className = 'px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600';
      } else if (dc.hit_90) {
        badge90.textContent = '90% HEDGED';
        badge90.className = 'px-2 py-0.5 rounded-full bg-amber-500 border border-amber-600 font-mono text-[10px] font-bold text-white';
      } else {
        badge90.textContent = 'MONITORING';
        badge90.className = 'px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700';
      }
    }
    setText('dc-80-limit-lbl', `(${fmtUsd(d80)})`);
    setText('dc-90-limit-lbl', `(-${fmtUsd(d90)})`);
    setText('dc-preview-80', fmtUsd(d80));
    setText('dc-preview-90', fmtUsd(d90));

    const dPill = document.getElementById('dc-daily-pill');
    if (dPill) {
      if (!dEn || dLim <= 0) {
        dPill.textContent = 'Daily: OFF';
        dPill.className = 'px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600';
      } else if (dc.hit_90) {
        dPill.textContent = `90% HEDGED (-${fmtUsd(dLoss)} / -${fmtUsd(d90)})`;
        dPill.className = 'px-2.5 py-0.5 rounded-full bg-amber-500 border border-amber-600 font-mono text-[10px] font-bold text-white';
      } else if (dc.hit_80) {
        dPill.textContent = `80% ENTRIES PAUSED (${fmtUsd(dRiskTaken)} / ${fmtUsd(d80)})`;
        dPill.className = 'px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-300 font-mono text-[10px] font-bold text-rose-700';
      } else {
        dPill.textContent = `Daily: OK ($${dLim.toFixed(0)} Limit)`;
        dPill.className = 'px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700';
      }
    }
    const mt5LivePill = document.getElementById('dc-mt5-live-pill');
    if (mt5LivePill) {
      const totalMt5 = Number(dc.live_mt5_positions_count || 0);
      const untracked = Number(dc.untracked_positions_count || 0);
      if (untracked > 0) {
        mt5LivePill.textContent = `⚠ MT5 Live: ${totalMt5} Open (${untracked} Untracked)`;
        mt5LivePill.className = 'px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-300 font-mono text-[10px] font-bold text-amber-800';
      } else {
        mt5LivePill.textContent = `MT5 Live: ${totalMt5} Open`;
        mt5LivePill.className = 'px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700';
      }
    }

    const setDcVal = (id, val, isChk) => {
      const el = document.getElementById(id);
      if (!el || document.activeElement === el || el.dataset.dirty === '1') return;
      if (isChk) el.checked = !!val;
      else el.value = String(val);
    };
    const dPct = Number(dcCfg.daily_limit_pct ?? 5);
    setDcVal('dc-univ-enabled', uEn, true);
    setDcVal('dc-daily-enabled', dEn, true);
    setDcVal('dc-daily-pct', dPct, false);
    setText('dc-daily-usd-preview', `= ${fmtUsd(dLim)} on ${fmtUsd(dcCfg.notional_account_size || propVirtual || 0)} Notional`);
    setDcVal('dc-daily-hedge-90', dcCfg.daily_hedge_90_enabled !== false, true);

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

    // Prop-Firm Hypothesis Strip on Account Health
    setText('acc-prop-virtual-eq', fmtUsd(Number(prop.virtual_equity ?? propVirtual)));
    const accPropRet = document.getElementById('acc-prop-ret-pct');
    if (accPropRet) {
      accPropRet.textContent = `${propNetPct >= 0 ? '+' : ''}${propNetPct.toFixed(2)}% (vs ${Number(prop.real_roi_pct || 0).toFixed(1)}% Real)`;
      accPropRet.className = `text-sm font-extrabold mt-0.5 ${pnlTextCls(propNetPct)}`;
    }
    const accPropRem = document.getElementById('acc-prop-rem-dd');
    if (accPropRem) {
      accPropRem.textContent = prop.breached ? 'BREACHED (0.00% Left)' : `${propRemDdPct.toFixed(2)}% (${fmtUsd(propRemDdUsd)})`;
      accPropRem.className = `text-sm font-extrabold mt-0.5 ${prop.breached ? 'text-rose-700' : 'text-emerald-700'}`;
    }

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

    // ---------- 5) Time-Based PnL Page (Monthly Focus + Daily / Weekly / Yearly) ----------
    renderTimeBasedPnl(d);
  }

  function renderTimeBasedPnl(d) {
    if (window.CapitalForecastUI && typeof window.CapitalForecastUI.onCapitalData === 'function') {
      window.CapitalForecastUI.onCapitalData(d);
    }
    if (window.CapitalWeeklyUI && typeof window.CapitalWeeklyUI.onCapitalData === 'function') {
      window.CapitalWeeklyUI.onCapitalData(d);
    }
    if (window.CapitalYearlyUI && typeof window.CapitalYearlyUI.onCapitalData === 'function') {
      window.CapitalYearlyUI.onCapitalData(d);
    }
    const pt = d && d.pnl_timeline ? d.pnl_timeline : null;
    if (!pt) return;
    const hero = pt.current_month_hero || {};
    const periods = pt.periods || {};

    // 1) Monthly Hero Spotlight
    setText('pnl-hero-title', `Time-Based PnL — ${hero.month_label || 'Current Month'}`);
    setText('pnl-hero-month-lbl', `${hero.month_label || 'Current Month'} Realized PnL`);
    const heroReal = Number(hero.realized_pnl || 0);
    const heroFlt = Number(hero.floating_pnl || 0);
    const heroNet = Number(hero.net_pnl ?? (heroReal + heroFlt));
    const heroRoi = Number(hero.roi_pct || 0);
    const heroRealEl = document.getElementById('pnl-hero-realized');
    if (heroRealEl) {
      heroRealEl.textContent = fmtSignedUsd(heroReal);
      heroRealEl.className = `text-3xl sm:text-4xl font-extrabold font-mono tracking-tight tabular-nums ${pnlTextCls(heroReal)}`;
    }
    const heroPropPct = Number(hero.prop_pnl_pct || 0);
    const heroPropEl = document.getElementById('pnl-hero-prop-pct');
    if (heroPropEl) {
      const propInfo = d.prop_hypothesis || {};
      heroPropEl.textContent = `${heroPropPct >= 0 ? '+' : ''}${heroPropPct.toFixed(2)}% Scaled`;
      heroPropEl.className = `px-2.5 py-0.5 rounded-full border font-mono text-xs font-extrabold ${heroPropPct >= 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700'}`;
      if (propInfo.enabled === false) heroPropEl.classList.add('hidden');
      else heroPropEl.classList.remove('hidden');
    }
    setText('pnl-hero-sub', `Net (incl. Floating ${fmtSignedUsd(heroFlt)}): ${fmtSignedUsd(heroNet)} · ROI: ${heroRoi >= 0 ? '+' : ''}${heroRoi.toFixed(2)}%`);
    setText('pnl-hero-wr', `${Number(hero.win_rate_pct || 0).toFixed(1)}% WR (${hero.trades || 0}T · ${hero.wins || 0}W/${hero.losses || 0}L)`);
    setText('pnl-hero-days', `${hero.green_days || 0} Green · ${hero.red_days || 0} Red Days`);

    const deskObj = hero.by_desk || {};
    const desksEl = document.getElementById('pnl-hero-desks');
    if (desksEl) {
      const deskPairs = [
        ['Algo', Number(deskObj.algo || 0)],
        ['Manual', Number(deskObj.manual || 0)],
        ['Invest', Number(deskObj.investment || 0)],
        ['Hedge', Number(deskObj.hedge || 0)],
      ];
      desksEl.innerHTML = deskPairs.map(([lbl, val]) => `
        <div class="rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5">
          <span class="text-slate-400 block text-[10px]">${esc(lbl)}</span>
          <strong class="${pnlTextCls(val)}">${fmtSignedUsd(val)}</strong>
        </div>`).join('');
    }

    setText('pnl-hero-day-progress', `Day ${hero.day_of_month || 1} / ${hero.days_in_month || 30} (${Number(hero.month_progress_pct || 0).toFixed(0)}%)`);
    setText('pnl-hero-days-left', `${hero.days_remaining ?? 0} days left in ${hero.month_label || 'month'}`);
    const mBar = document.getElementById('pnl-hero-month-bar');
    if (mBar) mBar.style.width = `${Math.max(0, Math.min(100, Number(hero.month_progress_pct || 0))).toFixed(1)}%`;
    setText(
      'pnl-hero-reset-note',
      `Auto-saves ${hero.month_label || 'month'} statement & resets fresh to $0.00 on ${hero.next_reset_label || '1st of next month (00:00 BDT)'}`
    );
    const dlCurBtn = document.getElementById('btn-pnl-download-cur');
    if (dlCurBtn) dlCurBtn.dataset.monthKey = hero.month_key || '';
    const prCurBtn = document.getElementById('btn-pnl-print-cur');
    if (prCurBtn) prCurBtn.dataset.monthKey = hero.month_key || '';

    const bl = d.baseline || {};
    const pnlBlEl = document.getElementById('pnl-baseline-summary');
    if (pnlBlEl) {
      if (bl.balance_usd !== null && bl.balance_usd !== undefined && bl.aligned_mt5_pnl_usd !== null && bl.aligned_mt5_pnl_usd !== undefined) {
        const ap = Number(bl.aligned_mt5_pnl_usd);
        const unt = Number(bl.untracked_mt5_delta_usd || 0);
        pnlBlEl.innerHTML = `Baseline: <strong>${esc(fmtUsd(bl.balance_usd))}</strong> · MT5 Aligned PnL: <strong class="${pnlTextCls(ap)}">${esc(fmtSignedUsd(ap))}</strong>${Math.abs(unt) >= 0.01 ? ` <span class="text-slate-400">(Desk ${esc(fmtSignedUsd(heroNet))} / MT5 Direct ${esc(fmtSignedUsd(unt))})</span>` : ''}`;
      } else {
        pnlBlEl.textContent = 'Baseline: Not set · Set Starting Balance in Capital Allocation to align with MT5';
      }
    }

    // Monthly Payout Calculator Box
    const payTaken = Number(hero.payouts_taken || 0);
    const payElig = Number(hero.payout_eligible_usd ?? Math.max(0, heroReal - payTaken));
    const payRealEl = document.getElementById('pnl-pay-realized');
    if (payRealEl) {
      payRealEl.textContent = fmtSignedUsd(heroReal);
      payRealEl.className = pnlTextCls(heroReal);
    }
    setText('pnl-pay-taken', fmtUsd(payTaken));
    setText('pnl-pay-eligible', fmtUsd(payElig));
    const goBtn = document.getElementById('btn-pnl-go-payout');
    if (goBtn) {
      goBtn.dataset.payoutEligible = payElig.toFixed(2);
      goBtn.dataset.monthLabel = hero.month_label || '';
      const minWd = Number(((d.prop_hypothesis || {}).min_withdraw_usd) || 0);
      if (minWd > 0 && payElig < minWd) {
        goBtn.textContent = `Min Withdraw ${fmtUsd(minWd)} (${fmtUsd(minWd - payElig)} left)`;
      } else {
        goBtn.textContent = 'Record Monthly Payout \u2192';
      }
    }

    // 2) 4 Time-Based Summary Cards
    const setCard = (key, pObj, extraSub) => {
      const val = Number((pObj && pObj.realized_pnl) || 0);
      setText(`pnl-card-${key}-lbl`, (pObj && pObj.label) || '—');
      const vEl = document.getElementById(`pnl-card-${key}-val`);
      if (vEl) {
        vEl.textContent = fmtSignedUsd(val);
        vEl.className = `mt-1.5 text-xl font-extrabold font-mono tabular-nums ${pnlTextCls(val)}`;
      }
      setText(`pnl-card-${key}-sub`, extraSub || `${(pObj && pObj.trades) || 0} Trades · ${Number((pObj && pObj.win_rate_pct) || 0).toFixed(0)}% WR`);
    };
    setCard('day', periods.today || {});
    setCard('wk', periods.this_week || {});
    setCard('mo', periods.this_month || {});
    const yrObj = periods.this_year || {};
    setCard('yr', yrObj, `${yrObj.trades || 0} Trades · Payouts ${fmtUsd(yrObj.payouts_taken || 0)}`);

    // 3) Daily PnL Calendar (Current Month)
    const bestD = hero.best_day;
    const worstD = hero.worst_day;
    setText(
      'pnl-cal-extremes',
      `Best: ${bestD ? `Day ${bestD.day} (${fmtSignedUsd(bestD.pnl)})` : '—'} · Worst: ${worstD ? `Day ${worstD.day} (${fmtSignedUsd(worstD.pnl)})` : '—'}`
    );
    const calEl = document.getElementById('pnl-daily-calendar');
    if (calEl) {
      const days = Array.isArray(pt.calendar_days) ? pt.calendar_days : [];
      const pad = Math.max(0, Math.min(6, Number(hero.first_day_dow || 1) - 1));
      const blanks = Array.from({ length: pad }, () => '<div class="rounded-lg bg-slate-50/40 min-h-[48px]"></div>').join('');
      const cells = days.map((cd) => {
        const pnl = Number(cd.pnl || 0);
        const tr = Number(cd.trades || 0);
        let cls = 'bg-slate-50 border-slate-200/80 text-slate-400';
        if (tr > 0) {
          cls = pnl > 0
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
            : (pnl < 0 ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-slate-100 border-slate-300 text-slate-700');
        } else if (cd.is_future) {
          cls = 'bg-slate-50/40 border-slate-100 text-slate-300';
        }
        const todayRing = cd.is_today ? 'ring-2 ring-indigo-500 ring-offset-1' : '';
        const valTxt = tr > 0 ? `${pnl >= 0 ? '+' : '-'}$${Math.abs(pnl).toFixed(0)}` : '—';
        const cdPct = Number(cd.prop_pnl_pct || 0);
        const pctTxt = tr > 0 ? `${cdPct >= 0 ? '+' : ''}${cdPct.toFixed(2)}%` : '';
        return `
          <div class="rounded-lg border p-1.5 min-h-[48px] flex flex-col justify-between ${cls} ${todayRing}" title="${esc(cd.date)}: ${fmtSignedUsd(pnl)} (${pctTxt}) · ${tr} trades">
            <div class="flex items-center justify-between text-[9px]">
              <span class="font-bold">${cd.day}</span>
              ${tr > 0 ? `<span class="opacity-70">${tr}T</span>` : ''}
            </div>
            <div class="text-[10px] font-extrabold text-center truncate">${esc(valTxt)}</div>
            ${pctTxt ? `<div class="text-[8px] font-mono text-center opacity-80 truncate">${esc(pctTxt)}</div>` : ''}
          </div>`;
      }).join('');
      calEl.innerHTML = blanks + cells;
    }

    // 4) Period Bar Chart & Breakdown Table
    renderPnlPeriodSection(pt);
  }

  function renderPnlPeriodSection(pt) {
    if (!pt) return;
    const pKey = ui.pnlPeriod || 'monthly';
    const metaMap = {
      monthly: { rows: pt.monthly_rows || [], chartTitle: 'Monthly PnL Chart', tblTitle: 'Monthly PnL & Payout Breakdown' },
      weekly: { rows: pt.weekly_rows || [], chartTitle: 'Weekly PnL Chart', tblTitle: 'Weekly PnL & Payout Breakdown' },
      daily: { rows: pt.daily_rows || [], chartTitle: 'Daily PnL Chart', tblTitle: 'Daily PnL & Payout Breakdown' },
      yearly: { rows: pt.yearly_rows || [], chartTitle: 'Yearly PnL Chart', tblTitle: 'Yearly PnL & Payout Breakdown' },
    };
    const cfg = metaMap[pKey] || metaMap.monthly;
    const rows = Array.isArray(cfg.rows) ? cfg.rows : [];
    setText('pnl-chart-title', cfg.chartTitle);
    setText('pnl-table-title', cfg.tblTitle);
    setText('pnl-table-count-pill', `${rows.length} Period${rows.length === 1 ? '' : 's'}`);

    // Render Histogram Chart when tab is visible
    const chartEl = document.getElementById('pnl-period-chart');
    if (chartEl) {
      if (ui.pnlChart) {
        try { ui.pnlChart.remove(); } catch (_) {}
        ui.pnlChart = null;
      }
      const chronological = [...rows].reverse();
      if (!chronological.length) {
        chartEl.innerHTML = '<div class="h-full min-h-[210px] flex items-center justify-center text-xs font-mono text-slate-400">No closed trades recorded in this timeframe yet.</div>';
      } else if (ui.activeTab === 'capital-pnl' && chartEl.offsetParent !== null && typeof window.LightweightCharts !== 'undefined') {
        chartEl.innerHTML = '';
        ui.pnlChart = window.LightweightCharts.createChart(chartEl, {
          width: chartEl.clientWidth || 480,
          height: 230,
          layout: { background: { color: '#ffffff' }, textColor: '#334155', fontFamily: 'JetBrains Mono, monospace', fontSize: 11 },
          grid: { vertLines: { color: '#f1f5f9' }, horzLines: { color: '#f1f5f9' } },
          rightPriceScale: { borderColor: '#e2e8f0' },
          timeScale: { borderColor: '#e2e8f0' },
        });
        const hist = ui.pnlChart.addHistogramSeries({
          priceFormat: { type: 'price', precision: 2, minMove: 0.01 },
        });
        const pts = [];
        let lastTs = 0;
        chronological.forEach((r, idx) => {
          let ts = 0;
          const k = String(r.key || '');
          if (/^\d{4}-\d{2}-\d{2}$/.test(k)) ts = Math.floor(Date.parse(`${k}T12:00:00Z`) / 1000);
          else if (/^\d{4}-\d{2}$/.test(k)) ts = Math.floor(Date.parse(`${k}-15T12:00:00Z`) / 1000);
          else if (/^\d{4}$/.test(k)) ts = Math.floor(Date.parse(`${k}-06-15T12:00:00Z`) / 1000);
          else ts = Math.floor(Date.now() / 1000) - ((chronological.length - idx) * 7 * 86400);
          if (!Number.isFinite(ts) || ts <= lastTs) ts = lastTs + 86400;
          lastTs = ts;
          const v = Number(r.realized_pnl || 0);
          pts.push({ time: ts, value: v, color: v >= 0 ? '#059669' : '#e11d48' });
        });
        hist.setData(pts);
        ui.pnlChart.timeScale().fitContent();
      }
    }

    // Render Breakdown Table
    const tblEl = document.getElementById('pnl-period-table');
    if (tblEl) {
      if (!rows.length) {
        tblEl.innerHTML = '<div class="py-6 text-center text-xs font-mono text-slate-400">No closed trades recorded yet.</div>';
      } else {
        const isMonthly = pKey === 'monthly';
        tblEl.innerHTML = `
          <table class="w-full text-left border-collapse font-mono text-[11px]">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500 text-[10px] uppercase">
                <th class="py-2 pr-3">Period</th>
                <th class="py-2 pr-3">Realized PnL</th>
                <th class="py-2 pr-3">Payouts</th>
                <th class="py-2 pr-3">Avail. Payout</th>
                <th class="py-2 pr-3">Algo</th>
                <th class="py-2 pr-3">Manual</th>
                <th class="py-2 pr-3">Invest</th>
                <th class="py-2 pr-3">Hedge</th>
                <th class="py-2 pr-3">Trades / WR</th>
                ${isMonthly ? '<th class="py-2 text-right">Statement</th>' : ''}
              </tr>
            </thead>
            <tbody>
              ${rows.map((r, i) => {
                const pnl = Number(r.realized_pnl || 0);
                const pay = Number(r.payouts_taken || 0);
                const elig = Number(r.payout_eligible_usd ?? Math.max(0, pnl - pay));
                const bd = r.by_desk || {};
                const rowBg = i === 0 ? 'bg-indigo-50/40' : 'hover:bg-slate-50/70';
                const statusTag = isMonthly
                  ? (r.archived
                    ? ' <span class="ml-1 px-1 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[9px]">SAVED</span>'
                    : ' <span class="ml-1 px-1 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[9px]">LIVE</span>')
                  : (i === 0 ? ' <span class="ml-1 px-1 py-0.5 rounded bg-indigo-100 text-indigo-700 text-[9px]">NOW</span>' : '');
                return `
                  <tr class="border-b border-slate-100 ${rowBg}">
                    <td class="py-2 pr-3 font-bold text-slate-900">${esc(r.label || r.key)}${statusTag}</td>
                    <td class="py-2 pr-3 font-extrabold ${pnlTextCls(pnl)}">${fmtSignedUsd(pnl)} <span class="text-[10px] opacity-75">(${Number(r.prop_pnl_pct || 0) >= 0 ? '+' : ''}${Number(r.prop_pnl_pct || 0).toFixed(2)}%)</span></td>
                    <td class="py-2 pr-3 text-amber-700">${fmtUsd(pay)}</td>
                    <td class="py-2 pr-3 font-bold text-emerald-700">${fmtUsd(elig)}</td>
                    <td class="py-2 pr-3 ${pnlTextCls(bd.algo)}">${fmtSignedUsd(bd.algo || 0)}</td>
                    <td class="py-2 pr-3 ${pnlTextCls(bd.manual)}">${fmtSignedUsd(bd.manual || 0)}</td>
                    <td class="py-2 pr-3 ${pnlTextCls(bd.investment)}">${fmtSignedUsd(bd.investment || 0)}</td>
                    <td class="py-2 pr-3 ${pnlTextCls(bd.hedge)}">${fmtSignedUsd(bd.hedge || 0)}</td>
                    <td class="py-2 pr-3 text-slate-600">${r.trades || 0}T (${Number(r.win_rate_pct || 0).toFixed(0)}%)</td>
                    ${isMonthly ? `
                      <td class="py-2 text-right whitespace-nowrap space-x-1">
                        <button type="button" data-pnl-dl-month="${esc(r.key)}" class="px-2 py-0.5 rounded bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold">CSV</button>
                        <button type="button" data-pnl-print-month="${esc(r.key)}" class="px-2 py-0.5 rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[10px] font-bold">PDF</button>
                      </td>` : ''}
                  </tr>`;
              }).join('')}
            </tbody>
          </table>`;
      }
    }
  }

  function findMonthlyStatement(monthKey) {
    const pt = ui.data && ui.data.pnl_timeline ? ui.data.pnl_timeline : null;
    if (!pt || !Array.isArray(pt.monthly_rows)) return null;
    const mk = monthKey || (pt.current_month_hero && pt.current_month_hero.month_key) || '';
    return pt.monthly_rows.find((r) => String(r.key) === String(mk)) || pt.monthly_rows[0] || null;
  }

  function csvCell(v) {
    const s = String(v ?? '');
    return /[",\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
  }

  function downloadMonthlyStatementCsv(monthKey) {
    const st = findMonthlyStatement(monthKey);
    if (!st) {
      if (S().showToast) S().showToast('No monthly statement data loaded yet', true);
      return;
    }
    const bd = st.by_desk || {};
    const status = st.archived ? 'ARCHIVED (LOCKED)' : 'IN PROGRESS (LIVE)';
    const lines = [
      ['QUANT ALGO — MONTHLY PNL & PAYOUT STATEMENT'],
      ['Month', st.label || st.key, 'Period Key', st.key],
      ['Status', status, 'Generated (BDT)', fmtDateBdt(new Date().toISOString())],
      [],
      ['SUMMARY METRIC', 'VALUE (USD / %)'],
      ['Monthly Realized PnL', Number(st.realized_pnl || 0).toFixed(2)],
      ['Payouts Withdrawn', Number(st.payouts_taken || 0).toFixed(2)],
      ['Available for Payout', Number(st.payout_eligible_usd || 0).toFixed(2)],
      ['Net Retained', Number(st.net_retained_usd || 0).toFixed(2)],
      ['Total Closed Trades', st.trades || 0],
      ['Wins / Losses', `${st.wins || 0} / ${st.losses || 0}`],
      ['Win Rate (%)', `${Number(st.win_rate_pct || 0).toFixed(1)}%`],
      [],
      ['DEPARTMENT BREAKDOWN', 'REALIZED PNL (USD)'],
      ['Algo Desk', Number(bd.algo || 0).toFixed(2)],
      ['Manual Desk', Number(bd.manual || 0).toFixed(2)],
      ['Investment Desk', Number(bd.investment || 0).toFixed(2)],
      ['Hedge Desk', Number(bd.hedge || 0).toFixed(2)],
      [],
      ['DAILY BREAKDOWN (BDT)'],
      ['Date', 'Realized PnL (USD)', 'Trades', 'Wins', 'Win Rate %', 'Algo', 'Manual', 'Invest', 'Hedge'],
    ];
    const daily = Array.isArray(st.daily_breakdown) ? [...st.daily_breakdown].reverse() : [];
    if (daily.length) {
      daily.forEach((d) => {
        const dbd = d.by_desk || {};
        lines.push([
          d.key || d.label,
          Number(d.realized_pnl || 0).toFixed(2),
          d.trades || 0,
          d.wins || 0,
          `${Number(d.win_rate_pct || 0).toFixed(1)}%`,
          Number(dbd.algo || 0).toFixed(2),
          Number(dbd.manual || 0).toFixed(2),
          Number(dbd.investment || 0).toFixed(2),
          Number(dbd.hedge || 0).toFixed(2),
        ]);
      });
    } else {
      lines.push(['No closed trades recorded in this month']);
    }

    const csv = lines.map((row) => row.map(csvCell).join(',')).join('\r\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Quant_Monthly_Statement_${st.key || 'month'}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 1000);
    if (S().showToast) S().showToast(`Downloaded Monthly Statement (${st.label || st.key})`);
  }

  function printMonthlyStatement(monthKey) {
    const st = findMonthlyStatement(monthKey);
    if (!st) return;
    const bd = st.by_desk || {};
    const daily = Array.isArray(st.daily_breakdown) ? [...st.daily_breakdown].reverse() : [];
    const win = window.open('', '_blank', 'width=900,height=760');
    if (!win) {
      if (S().showToast) S().showToast('Allow popups to print/save PDF statement', true);
      return;
    }
    const dailyHtml = daily.length
      ? daily.map((d) => `
          <tr>
            <td>${esc(d.label || d.key)}</td>
            <td style="font-weight:700;color:${Number(d.realized_pnl || 0) >= 0 ? '#047857' : '#be123c'}">${fmtSignedUsd(d.realized_pnl || 0)}</td>
            <td>${d.trades || 0} (${Number(d.win_rate_pct || 0).toFixed(0)}%)</td>
            <td>${fmtSignedUsd((d.by_desk && d.by_desk.algo) || 0)}</td>
            <td>${fmtSignedUsd((d.by_desk && d.by_desk.manual) || 0)}</td>
            <td>${fmtSignedUsd((d.by_desk && d.by_desk.investment) || 0)}</td>
            <td>${fmtSignedUsd((d.by_desk && d.by_desk.hedge) || 0)}</td>
          </tr>`).join('')
      : '<tr><td colspan="7" style="text-align:center;color:#64748b">No closed trades recorded in this month.</td></tr>';

    win.document.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>Monthly Statement — ${esc(st.label || st.key)}</title>
      <style>
        body{font-family:Inter,Arial,sans-serif;color:#0f172a;margin:28px;font-size:13px}
        h1{margin:0 0 4px;font-size:20px} .sub{color:#64748b;font-size:12px;margin-bottom:18px}
        .grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:18px}
        .card{border:1px solid #cbd5e1;border-radius:10px;padding:12px;background:#f8fafc}
        .lbl{font-size:10px;text-transform:uppercase;color:#64748b;font-weight:700}
        .val{font-family:monospace;font-size:18px;font-weight:800;margin-top:4px}
        table{width:100%;border-collapse:collapse;font-family:monospace;font-size:12px;margin-top:8px}
        th,td{border-bottom:1px solid #e2e8f0;padding:7px 8px;text-align:left}
        th{background:#f1f5f9;font-size:10px;text-transform:uppercase;color:#475569}
        @media print{button{display:none}}
      </style></head><body>
      <div style="display:flex;justify-content:space-between;align-items:center">
        <div>
          <h1>QUANT ALGO — Monthly PnL &amp; Payout Statement</h1>
          <div class="sub">${esc(st.label || st.key)} · Status: ${st.archived ? 'ARCHIVED (LOCKED)' : 'IN PROGRESS'} · Timezone: BDT (UTC+6)</div>
        </div>
        <button onclick="window.print()" style="padding:8px 14px;background:#4f46e5;color:#fff;border:none;border-radius:8px;font-weight:700;cursor:pointer">Print / Save PDF</button>
      </div>
      <div class="grid">
        <div class="card"><div class="lbl">Monthly Realized PnL</div><div class="val" style="color:${Number(st.realized_pnl || 0) >= 0 ? '#047857' : '#be123c'}">${fmtSignedUsd(st.realized_pnl || 0)}</div></div>
        <div class="card"><div class="lbl">Payouts Taken</div><div class="val" style="color:#b45309">${fmtUsd(st.payouts_taken || 0)}</div></div>
        <div class="card"><div class="lbl">Available for Payout</div><div class="val" style="color:#047857">${fmtUsd(st.payout_eligible_usd || 0)}</div></div>
        <div class="card"><div class="lbl">Win Rate / Trades</div><div class="val">${Number(st.win_rate_pct || 0).toFixed(1)}% (${st.trades || 0}T)</div></div>
      </div>
      <h3 style="margin:14px 0 4px;font-size:13px">Department Realized PnL</h3>
      <table><thead><tr><th>Algo</th><th>Manual</th><th>Investment</th><th>Hedge</th><th>Net Retained</th></tr></thead>
        <tbody><tr>
          <td>${fmtSignedUsd(bd.algo || 0)}</td><td>${fmtSignedUsd(bd.manual || 0)}</td>
          <td>${fmtSignedUsd(bd.investment || 0)}</td><td>${fmtSignedUsd(bd.hedge || 0)}</td>
          <td><strong>${fmtSignedUsd(st.net_retained_usd || 0)}</strong></td>
        </tr></tbody>
      </table>
      <h3 style="margin:18px 0 4px;font-size:13px">Daily Breakdown (BDT)</h3>
      <table><thead><tr><th>Date</th><th>Realized PnL</th><th>Trades (WR)</th><th>Algo</th><th>Manual</th><th>Invest</th><th>Hedge</th></tr></thead>
        <tbody>${dailyHtml}</tbody>
      </table>
    </body></html>`);
    win.document.close();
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
      const budCoverPct = mt5Bal > 0 ? Math.min(100, (totalBudgeted / mt5Bal) * 100) : 0;
      const overBud = Number(health.over_budget_usd || 0) > 0.01;
      const expPct = Math.min(100, Number(health.total_exposure_pct || 0));
      const rows = [
        ['Free Margin Cushion', `${freeMarginPct.toFixed(1)}%`, freeMarginPct, freeMarginPct >= 70 ? 'bg-emerald-600' : freeMarginPct >= 40 ? 'bg-amber-500' : 'bg-rose-600'],
        ['Budgets / MT5 Balance', overBud ? `OVER (+${fmtUsd(health.over_budget_usd)})` : `${budCoverPct.toFixed(1)}%`, overBud ? 100 : budCoverPct, overBud ? 'bg-rose-600' : 'bg-indigo-600'],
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
    const prop = (ui.data && ui.data.prop_hypothesis) || {};
    const pRet = Number(prop.net_pnl_pct || 0);
    const pDd = Number(prop.max_dd_used_pct || 0);
    const pLim = Number(prop.dd_pct || 10);
    setText('an-prop-ret-pill', `Scaled: ${pRet >= 0 ? '+' : ''}${pRet.toFixed(2)}%`);
    setText('an-prop-dd-pill', `Max DD: ${pDd.toFixed(2)}% / ${pLim}%`);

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

  function renderLedgerList(entries, targetId = 'cap-ledger-list') {
    const wrap = document.getElementById(targetId);
    if (!wrap) return;
    if (!entries.length) {
      wrap.innerHTML = `<div class="rounded-lg border border-slate-200/80 bg-slate-50 py-5 px-3 text-center text-xs text-slate-400 font-mono">No payouts, deposits, or profit distributions recorded yet.</div>`;
      return;
    }

    const typeBadge = (et) => {
      const up = String(et || '').toUpperCase();
      if (up === 'DEPOSIT') return 'bg-emerald-50 border-emerald-200 text-emerald-700';
      if (up === 'BUCKET_TO_RESERVE') return 'bg-indigo-50 border-indigo-200 text-indigo-700';
      return 'bg-amber-50 border-amber-200 text-amber-800';
    };

    const statusBadge = (e) => {
      if (String(e.entry_type || '').toUpperCase() !== 'PAYOUT') return '';
      const st = String(e.status || 'CONFIRMED').toUpperCase();
      if (st === 'PENDING') {
        return `<span class="px-1.5 py-0.5 rounded border border-amber-300 bg-amber-50 text-amber-800 font-mono text-[9px] font-bold">PENDING</span>`;
      }
      return `<span class="px-1.5 py-0.5 rounded border border-emerald-200 bg-emerald-50 text-emerald-700 font-mono text-[9px] font-bold">CONFIRMED</span>`;
    };

    const acceptBtnHtml = (e) => {
      if (String(e.entry_type || '').toUpperCase() !== 'PAYOUT') return '';
      if (String(e.status || 'CONFIRMED').toUpperCase() !== 'PENDING') return '';
      return `<button type="button" data-cap-accept-ledger="${esc(e.id)}" class="px-2 py-0.5 rounded border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[10px] font-bold">Accept</button>`;
    };

    const mobileCards = entries.map((e) => {
      const et = String(e.entry_type || '').toUpperCase();
      const isDep = et === 'DEPOSIT';
      const isRes = et === 'BUCKET_TO_RESERVE';
      return `
        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3 space-y-1.5 text-left">
          <div class="flex items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
              <span class="px-1.5 py-0.5 rounded border font-mono text-[9px] font-extrabold uppercase ${typeBadge(et)}">${esc(isRes ? 'BUCKET -> RESERVE' : et)}</span>
              ${statusBadge(e)}
              <strong class="font-mono text-sm ${isDep ? 'text-emerald-700' : (isRes ? 'text-indigo-700' : 'text-amber-800')}">${isDep ? '+' : (isRes ? '→ ' : '-')}${esc(fmtUsd(e.amount_usd))}</strong>
            </div>
            <div class="flex items-center gap-1">
              ${acceptBtnHtml(e)}
              <button type="button" data-cap-del-ledger="${esc(e.id)}" class="px-2 py-1 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-bold">Delete</button>
            </div>
          </div>
          <div class="flex items-center justify-between text-[11px] font-mono text-slate-500">
            <span>${esc(e.method || '—')}</span>
            <span>${esc(fmtDateBdt(e.recorded_at))}</span>
          </div>
          ${e.note ? `<div class="text-[11px] text-slate-600 leading-snug">${esc(e.note)}</div>` : ''}
        </div>`;
    }).join('');

    const desktopRows = entries.map((e) => {
      const et = String(e.entry_type || '').toUpperCase();
      const isDep = et === 'DEPOSIT';
      const isRes = et === 'BUCKET_TO_RESERVE';
      return `
        <tr>
          <td class="text-slate-500 font-mono">#${esc(e.id)}</td>
          <td class="font-mono text-slate-600">${esc(fmtDateBdt(e.recorded_at))}</td>
          <td><div class="flex flex-wrap items-center gap-1"><span class="px-1.5 py-0.5 rounded border font-mono text-[9px] font-extrabold uppercase ${typeBadge(et)}">${esc(isRes ? 'BUCKET -> RESERVE' : et)}</span>${statusBadge(e)}</div></td>
          <td class="font-mono font-extrabold ${isDep ? 'text-emerald-700' : (isRes ? 'text-indigo-700' : 'text-amber-800')}">${isDep ? '+' : (isRes ? '→ ' : '-')}${esc(fmtUsd(e.amount_usd))}</td>
          <td class="text-slate-700">${esc(e.method || '—')}</td>
          <td class="text-slate-600 max-w-[260px] truncate" title="${esc(e.note || '')}">${esc(e.note || '—')}</td>
          <td class="text-right">
            <div class="inline-flex items-center gap-1">
              ${acceptBtnHtml(e)}
              <button type="button" data-cap-del-ledger="${esc(e.id)}" class="px-2 py-0.5 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-bold">Delete</button>
            </div>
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

    const pnlTabs = document.getElementById('pnl-period-tabs');
    if (pnlTabs) {
      pnlTabs.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-pnl-period]');
        if (!btn) return;
        ui.pnlPeriod = btn.dataset.pnlPeriod || 'monthly';
        pnlTabs.querySelectorAll('.pnl-tab-btn').forEach((b) => {
          const active = b === btn;
          b.className = active
            ? 'pnl-tab-btn px-2 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs'
            : 'pnl-tab-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-slate-900';
        });
        if (ui.data && ui.data.pnl_timeline) renderPnlPeriodSection(ui.data.pnl_timeline);
      });
    }

    const goPayoutBtn = document.getElementById('btn-pnl-go-payout');
    if (goPayoutBtn) {
      goPayoutBtn.addEventListener('click', () => {
        const elig = parseFloat(goPayoutBtn.dataset.payoutEligible || '0') || 0;
        const mLbl = goPayoutBtn.dataset.monthLabel || '';
        if (S().switchToTab) S().switchToTab('capital-profit-payout');
        const typeEl = document.getElementById('cap-ledger-type');
        const amtEl = document.getElementById('cap-ledger-amount');
        const noteEl = document.getElementById('cap-ledger-note');
        if (typeEl) typeEl.value = 'PAYOUT';
        if (amtEl && elig > 0) amtEl.value = elig.toFixed(2);
        if (noteEl && mLbl) noteEl.value = `${mLbl} monthly profit payout`;
      });
    }

    const dlCurBtn = document.getElementById('btn-pnl-download-cur');
    if (dlCurBtn) {
      dlCurBtn.addEventListener('click', () => downloadMonthlyStatementCsv(dlCurBtn.dataset.monthKey || ''));
    }
    const prCurBtn = document.getElementById('btn-pnl-print-cur');
    if (prCurBtn) {
      prCurBtn.addEventListener('click', () => printMonthlyStatement(prCurBtn.dataset.monthKey || ''));
    }

    // Starting Balance Anchor & Fresh Start Reset Handlers (v10.1.3)
    const setBaselineBtn = document.getElementById('btn-ca-set-baseline');
    if (setBaselineBtn) {
      setBaselineBtn.addEventListener('click', async () => {
        const inp = document.getElementById('ca-baseline-input');
        const val = parseFloat((inp && inp.value) || '');
        if (!Number.isFinite(val) || val < 0) {
          S().showToast('Enter a valid starting balance ($0 or higher)', true);
          return;
        }
        setBaselineBtn.disabled = true;
        try {
          const res = await S().api('/capital/baseline', {
            method: 'POST',
            body: { baseline_balance_usd: Number(val.toFixed(2)), fresh_reset: false },
          });
          S().showToast((res && res.message) || 'Starting baseline updated');
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed to set starting baseline', true);
        } finally {
          setBaselineBtn.disabled = false;
        }
      });
    }

    const btnToggleReset = document.getElementById('btn-toggle-core-reset');
    const coreResetPanel = document.getElementById('core-reset-panel');
    if (btnToggleReset && coreResetPanel) {
      btnToggleReset.addEventListener('click', () => {
        const isHidden = coreResetPanel.classList.contains('hidden');
        coreResetPanel.classList.toggle('hidden', !isHidden);
        btnToggleReset.textContent = isHidden ? 'Hide Reset Option' : 'Show Reset Option';
      });
    }

    const freshModal = document.getElementById('modal-start-fresh');
    const freshCapInp = document.getElementById('fresh-modal-capital');
    const freshPwdInp = document.getElementById('fresh-modal-password');
    const freshHintEl = document.getElementById('fresh-modal-hint');
    const freshConfirmBtn = document.getElementById('btn-confirm-fresh-modal');
    const validateFreshModalCap = () => {
      if (!freshCapInp) return true;
      const mt5Bal = Number((ui.data && ui.data.mt5_balance_usd) || 0);
      const val = parseFloat(freshCapInp.value);
      const capOk = Number.isFinite(val) && val > 0 && (mt5Bal <= 0 || val <= mt5Bal + 0.01);
      const pwdOk = !freshPwdInp || freshPwdInp.value.length > 0;
      if (freshHintEl) {
        if (!Number.isFinite(val) || val <= 0) {
          freshHintEl.textContent = `Enter a valid Running Capital > $0 (Max: ${fmtUsd(mt5Bal)}).`;
          freshHintEl.className = 'text-[11px] font-mono text-slate-500';
        } else if (mt5Bal > 0 && val > mt5Bal + 0.01) {
          freshHintEl.textContent = `Invalid: ${fmtUsd(val)} exceeds Live MT5 Balance (${fmtUsd(mt5Bal)}).`;
          freshHintEl.className = 'text-[11px] font-mono font-bold text-rose-700';
        } else {
          freshHintEl.textContent = `Running Capital: ${fmtUsd(val)} · MT5 Reserve: ${fmtUsd(Math.max(0, mt5Bal - val))}`;
          freshHintEl.className = 'text-[11px] font-mono font-semibold text-emerald-700';
        }
      }
      if (freshConfirmBtn) freshConfirmBtn.disabled = !(capOk && pwdOk);
      return capOk && pwdOk;
    };

    const openFreshModalBtn = document.getElementById('btn-open-fresh-modal');
    if (openFreshModalBtn && freshModal) {
      openFreshModalBtn.addEventListener('click', () => {
        const curCap = ui.data && ui.data.app_setup && ui.data.app_setup.fixed_app_capital_usd;
        if (freshCapInp) {
          freshCapInp.value = (curCap && Number(curCap) > 0) ? String(curCap) : '';
        }
        if (freshPwdInp) freshPwdInp.value = '';
        validateFreshModalCap();
        freshModal.classList.remove('hidden');
        freshModal.classList.add('flex');
        if (freshCapInp) setTimeout(() => freshCapInp.focus(), 50);
      });
    }
    const closeFreshModal = () => {
      if (freshModal) {
        freshModal.classList.add('hidden');
        freshModal.classList.remove('flex');
      }
      if (freshPwdInp) freshPwdInp.value = '';
    };
    const closeFreshBtn = document.getElementById('btn-close-fresh-modal');
    const cancelFreshBtn = document.getElementById('btn-cancel-fresh-modal');
    if (closeFreshBtn) closeFreshBtn.addEventListener('click', closeFreshModal);
    if (cancelFreshBtn) cancelFreshBtn.addEventListener('click', closeFreshModal);
    if (freshModal) {
      freshModal.addEventListener('click', (e) => {
        if (e.target === freshModal) closeFreshModal();
      });
    }
    if (freshCapInp) freshCapInp.addEventListener('input', validateFreshModalCap);
    if (freshPwdInp) freshPwdInp.addEventListener('input', validateFreshModalCap);
    const btnFresh50 = document.getElementById('btn-fresh-cap-50');
    const btnFresh100 = document.getElementById('btn-fresh-cap-100');
    if (btnFresh50 && freshCapInp) {
      btnFresh50.addEventListener('click', () => {
        const mt5Bal = Number((ui.data && ui.data.mt5_balance_usd) || 0);
        freshCapInp.value = (Math.round(mt5Bal * 0.5 * 100) / 100).toFixed(2);
        validateFreshModalCap();
      });
    }
    if (btnFresh100 && freshCapInp) {
      btnFresh100.addEventListener('click', () => {
        const mt5Bal = Number((ui.data && ui.data.mt5_balance_usd) || 0);
        freshCapInp.value = (Math.round(mt5Bal * 100) / 100).toFixed(2);
        validateFreshModalCap();
      });
    }

    const formFreshModal = document.getElementById('form-start-fresh-modal');
    if (formFreshModal) {
      formFreshModal.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!validateFreshModalCap()) return;
        const fixedCap = parseFloat(freshCapInp ? freshCapInp.value : '0');
        const password = freshPwdInp ? freshPwdInp.value : '';
        if (freshConfirmBtn) freshConfirmBtn.disabled = true;
        try {
          const res = await S().api('/capital/baseline', {
            method: 'POST',
            body: { fresh_reset: true, fixed_app_capital_usd: fixedCap, password },
          });
          closeFreshModal();
          S().showToast((res && res.message) || 'Fresh start complete');
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed fresh reset', true);
        } finally {
          if (freshConfirmBtn) freshConfirmBtn.disabled = false;
        }
      });
    }

    const pnlFreshBtn = document.getElementById('btn-pnl-fresh-reset');
    if (pnlFreshBtn && openFreshModalBtn) {
      pnlFreshBtn.addEventListener('click', () => openFreshModalBtn.click());
    }
    const pnlTblWrap = document.getElementById('pnl-period-table');
    if (pnlTblWrap) {
      pnlTblWrap.addEventListener('click', (e) => {
        const dlBtn = e.target.closest('[data-pnl-dl-month]');
        if (dlBtn) {
          downloadMonthlyStatementCsv(dlBtn.dataset.pnlDlMonth || '');
          return;
        }
        const prBtn = e.target.closest('[data-pnl-print-month]');
        if (prBtn) {
          printMonthlyStatement(prBtn.dataset.pnlPrintMonth || '');
        }
      });
    }

    const btnToggleBl = document.getElementById('btn-ca-toggle-baseline');
    const blPanel = document.getElementById('ca-baseline-panel');
    const blChev = document.getElementById('ca-baseline-chevron');
    if (btnToggleBl && blPanel) {
      btnToggleBl.addEventListener('click', () => {
        const isHidden = blPanel.classList.contains('hidden');
        if (isHidden) {
          blPanel.classList.remove('hidden');
          blPanel.classList.add('flex');
          if (blChev) blChev.innerHTML = '&#9652;';
        } else {
          blPanel.classList.add('hidden');
          blPanel.classList.remove('flex');
          if (blChev) blChev.innerHTML = '&#9662;';
        }
      });
    }

    const btnToggleProp = document.getElementById('btn-prop-hyp-toggle');
    const propPanel = document.getElementById('prop-hyp-settings-panel');
    const propChev = document.getElementById('prop-hyp-chevron');
    if (btnToggleProp && propPanel) {
      btnToggleProp.addEventListener('click', () => {
        const isHidden = propPanel.classList.contains('hidden');
        if (isHidden) {
          propPanel.classList.remove('hidden');
          propPanel.classList.add('flex');
          if (propChev) propChev.innerHTML = '&#9652;';
        } else {
          propPanel.classList.add('hidden');
          propPanel.classList.remove('flex');
          if (propChev) propChev.innerHTML = '&#9662;';
        }
      });
    }

    const btnGotoSetup = document.getElementById('btn-ca-goto-app-setup');
    if (btnGotoSetup) {
      btnGotoSetup.addEventListener('click', () => {
        const navBtn = document.querySelector('[data-tab="capital-app-setup"]');
        if (navBtn) navBtn.click();
      });
    }

    const btnDefaultRatio = document.getElementById('btn-cap-default-ratio');
    if (btnDefaultRatio) {
      btnDefaultRatio.addEventListener('click', () => {
        if (!ui.data) return;
        const appSetup = ui.data.app_setup || {};
        const defRatio = appSetup.default_ratio || { algo: 30, manual: 20, investment: 30, hedge: 10, margin: 5 };
        const mt5Bal = Number(ui.data.mt5_balance_usd || 0);
        const pb = ui.data.profit_bucket || {};
        const bucketHeld = Math.max(0, Number(pb.available_usd || 0) + Number(pb.pending_payouts || 0));
        const cap = appSetup.effective_trading_capital_usd !== undefined
          ? Math.max(0, Number(appSetup.effective_trading_capital_usd || 0))
          : Math.max(0, mt5Bal - bucketHeld);
        const setRatioVal = (id, pct) => {
          const el = document.getElementById(id);
          if (el) {
            el.value = (Math.round(cap * (Number(pct) / 100) * 100) / 100).toFixed(2);
            el.dataset.dirty = '1';
          }
        };
        setRatioVal('cap-budget-algo', defRatio.algo ?? 30);
        setRatioVal('cap-budget-manual', defRatio.manual ?? 20);
        setRatioVal('cap-budget-investment', defRatio.investment ?? 30);
        setRatioVal('cap-budget-hedge', defRatio.hedge ?? 10);
        setRatioVal('cap-budget-margin', defRatio.margin ?? 5);
        updateBudgetLivePreview();
      });
    }

    const ratioIds = ['ratio-algo', 'ratio-manual', 'ratio-investment', 'ratio-hedge', 'ratio-margin'];
    const updateRatioLiveCheck = () => {
      const vals = ratioIds.map((id) => {
        const el = document.getElementById(id);
        const v = el ? parseFloat(el.value) : 0;
        return Number.isFinite(v) ? v : -1;
      });
      const valid = vals.every((v) => v >= 0 && v <= 100);
      const sum = valid ? Math.round(vals.reduce((a, b) => a + b, 0) * 100) / 100 : 0;
      const free = Math.round((100 - sum) * 100) / 100;
      const freeEl = document.getElementById('ratio-free-preview');
      const chkEl = document.getElementById('ratio-live-check');
      const saveBtn = document.getElementById('btn-save-default-ratio');
      if (!valid || sum > 100) {
        if (freeEl) freeEl.textContent = 'Invalid';
        if (chkEl) {
          chkEl.textContent = !valid ? 'All percentages must be between 0% and 100%' : `Exceeds 100% (Total: ${sum.toFixed(1)}%)`;
          chkEl.className = 'text-[11px] font-mono font-bold text-rose-700';
        }
        if (saveBtn) saveBtn.disabled = true;
      } else {
        if (freeEl) freeEl.textContent = `${free.toFixed(1)}%`;
        if (chkEl) {
          chkEl.textContent = `Total: ${sum.toFixed(1)}% allocated · ${free.toFixed(1)}% Free`;
          chkEl.className = 'text-[11px] font-mono text-slate-600';
        }
        if (saveBtn) saveBtn.disabled = false;
      }
    };
    ratioIds.forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener('input', () => {
          el.dataset.dirty = '1';
          updateRatioLiveCheck();
        });
      }
    });
    const btnRatioResetDef = document.getElementById('btn-ratio-reset-default');
    if (btnRatioResetDef) {
      btnRatioResetDef.addEventListener('click', () => {
        const defs = { 'ratio-algo': 30, 'ratio-manual': 20, 'ratio-investment': 30, 'ratio-hedge': 10, 'ratio-margin': 5 };
        Object.entries(defs).forEach(([id, v]) => {
          const el = document.getElementById(id);
          if (el) { el.value = String(v); el.dataset.dirty = '1'; }
        });
        updateRatioLiveCheck();
      });
    }
    const formDefRatio = document.getElementById('form-default-ratio');
    if (formDefRatio) {
      formDefRatio.addEventListener('submit', async (e) => {
        e.preventDefault();
        const saveBtn = document.getElementById('btn-save-default-ratio');
        const payload = {
          algo: parseFloat(document.getElementById('ratio-algo')?.value || '0') || 0,
          manual: parseFloat(document.getElementById('ratio-manual')?.value || '0') || 0,
          investment: parseFloat(document.getElementById('ratio-investment')?.value || '0') || 0,
          hedge: parseFloat(document.getElementById('ratio-hedge')?.value || '0') || 0,
          margin: parseFloat(document.getElementById('ratio-margin')?.value || '0') || 0,
        };
        if (saveBtn) saveBtn.disabled = true;
        try {
          const res = await S().api('/capital/default-ratio', { method: 'POST', body: payload });
          ratioIds.forEach((id) => { const el = document.getElementById(id); if (el) el.dataset.dirty = ''; });
          S().showToast((res && res.message) || 'Default ratio saved');
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed to save default ratio', true);
        } finally {
          if (saveBtn) saveBtn.disabled = false;
        }
      });
    }

    const updateAppSetupLivePreview = () => {
      const capEl = document.getElementById('app-setup-capital-input');
      const hintEl = document.getElementById('app-setup-cap-hint');
      const ratioEl = document.getElementById('app-setup-ratio-preview');
      const saveBtn = document.getElementById('btn-app-setup-save');
      if (!capEl) return;

      const mt5Bal = Number((ui.data && ui.data.mt5_balance_usd) || 0);
      const rawCap = capEl.value.trim();
      const capVal = rawCap === '' ? 0 : parseFloat(rawCap);
      const validCap = Number.isFinite(capVal) && capVal >= 0 && (capVal === 0 || mt5Bal <= 0 || capVal <= mt5Bal + 0.01);

      if (!validCap) {
        if (hintEl) {
          hintEl.textContent = `Invalid: App Capital (${fmtUsd(capVal)}) exceeds Live MT5 Balance (${fmtUsd(mt5Bal)})`;
          hintEl.className = 'text-[11px] font-mono font-bold text-rose-700';
        }
        if (saveBtn) saveBtn.disabled = true;
      } else {
        if (hintEl) {
          hintEl.textContent = capVal > 0
            ? `Will run all allocations on ${fmtUsd(capVal)} (MT5 Reserve: ${fmtUsd(Math.max(0, mt5Bal - capVal))})`
            : 'Must be ≤ Live MT5 Balance. Leave blank or 0 to use full MT5 Balance.';
          hintEl.className = 'text-[11px] font-mono text-slate-500';
        }
        if (saveBtn) saveBtn.disabled = false;
      }

      if (ratioEl) {
        const base = capVal > 0 ? capVal : mt5Bal;
        ratioEl.textContent = `Default Reset Ratio on ${fmtUsd(base)}: Algo ${fmtUsd(base * 0.30)} (30%) · Manual ${fmtUsd(base * 0.20)} (20%) · Invest ${fmtUsd(base * 0.30)} (30%) · Hedge ${fmtUsd(base * 0.10)} (10%) · Margin ${fmtUsd(base * 0.05)} (5%) · Free ${fmtUsd(base * 0.05)} (5%)`;
      }
    };

    const appCapInputEl = document.getElementById('app-setup-capital-input');
    if (appCapInputEl) {
      appCapInputEl.addEventListener('input', () => {
        appCapInputEl.dataset.dirty = '1';
        updateAppSetupLivePreview();
      });
    }
    const setQuickCap = (ratio) => {
      const capEl = document.getElementById('app-setup-capital-input');
      if (!capEl) return;
      const mt5Bal = Number((ui.data && ui.data.mt5_balance_usd) || 0);
      capEl.dataset.dirty = '1';
      capEl.value = ratio === null ? '' : (Math.round(mt5Bal * ratio * 100) / 100).toFixed(2);
      updateAppSetupLivePreview();
    };
    const btn50 = document.getElementById('btn-app-cap-50');
    const btn100 = document.getElementById('btn-app-cap-100');
    const btnClear = document.getElementById('btn-app-cap-clear');
    if (btn50) btn50.addEventListener('click', () => setQuickCap(0.5));
    if (btn100) btn100.addEventListener('click', () => setQuickCap(1.0));
    if (btnClear) btnClear.addEventListener('click', () => setQuickCap(null));

    const formAppSetup = document.getElementById('form-app-setup');
    if (formAppSetup) {
      formAppSetup.addEventListener('submit', async (e) => {
        e.preventDefault();
        const capEl = document.getElementById('app-setup-capital-input');
        const btn = document.getElementById('btn-app-setup-save');

        const rawCap = capEl ? capEl.value.trim() : '';
        const fixedCap = rawCap === '' ? null : parseFloat(rawCap);

        if (fixedCap !== null && (!Number.isFinite(fixedCap) || fixedCap < 0)) {
          S().showToast('App Capital must be a valid non-negative number', true);
          return;
        }

        if (btn) btn.disabled = true;
        try {
          const res = await S().api('/capital/app-setup', {
            method: 'POST',
            body: { fixed_app_capital_usd: fixedCap },
          });
          if (capEl) capEl.dataset.dirty = '';
          S().showToast((res && res.message) || 'App Capital saved');
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed to save App Capital', true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    }

    const propDdEl = document.getElementById('prop-hyp-dd-pct');
    const propMinWdEl = document.getElementById('prop-hyp-min-withdraw');
    [propDdEl, propMinWdEl].forEach((el) => {
      if (el) {
        const markDirty = () => {
          el.dataset.dirty = '1';
          if (el.id === 'prop-hyp-dd-pct') updateAppSetupLivePreview();
        };
        el.addEventListener('input', markDirty);
        el.addEventListener('change', markDirty);
      }
    });
    const savePropHyp = async () => {
      const enEl = document.getElementById('prop-hyp-enabled');
      const ddEl = document.getElementById('prop-hyp-dd-pct');
      const minWdEl = document.getElementById('prop-hyp-min-withdraw');
      const btn = document.getElementById('btn-prop-hyp-save');
      const enabled = enEl ? !!enEl.checked : true;
      const ddPct = parseFloat(ddEl ? ddEl.value : '10') || 10;
      const minWd = parseFloat(minWdEl ? minWdEl.value : '0') || 0;
      if (ddPct < 1 || ddPct > 100) {
        S().showToast('Max DD Limit % must be between 1% and 100%', true);
        return;
      }
      if (minWd < 0) {
        S().showToast('Min Withdraw Amount must be >= $0', true);
        return;
      }
      if (btn) btn.disabled = true;
      try {
        const res = await S().api('/capital/prop-hypothesis', {
          method: 'POST',
          body: { enabled, dd_pct: ddPct, min_withdraw_usd: minWd },
        });
        if (ddEl) ddEl.dataset.dirty = '';
        if (minWdEl) minWdEl.dataset.dirty = '';
        S().showToast((res && res.message) || 'Capital scaling settings saved');
        await loadOverview(true);
      } catch (err) {
        S().showToast(err.message || 'Failed to save capital scaling settings', true);
      } finally {
        if (btn) btn.disabled = false;
      }
    };
    const btnPropSave = document.getElementById('btn-prop-hyp-save');
    if (btnPropSave) btnPropSave.addEventListener('click', savePropHyp);
    const propEnChk = document.getElementById('prop-hyp-enabled');
    if (propEnChk) propEnChk.addEventListener('change', savePropHyp);

    ['dc-univ-enabled', 'dc-daily-enabled', 'dc-daily-pct', 'dc-daily-hedge-90'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        const markDirty = () => {
          el.dataset.dirty = '1';
          if (id === 'dc-daily-pct') {
            const pct = Math.max(0, Math.min(100, parseFloat(el.value) || 0));
            const notional = Number((ui.data && ui.data.prop_hypothesis && ui.data.prop_hypothesis.virtual_account_size) || 0);
            const v = Math.round(notional * (pct / 100) * 100) / 100;
            setText('dc-daily-usd-preview', `= ${fmtUsd(v)} on ${fmtUsd(notional)} Notional`);
            setText('dc-preview-80', fmtUsd(v * 0.8));
            setText('dc-preview-90', fmtUsd(v * 0.9));
          }
        };
        el.addEventListener('input', markDirty);
        el.addEventListener('change', markDirty);
      }
    });
    const dcToggleBtn = document.getElementById('btn-dc-toggle-cfg');
    const dcCfgPanel = document.getElementById('dc-cfg-panel');
    if (dcToggleBtn && dcCfgPanel) {
      dcToggleBtn.addEventListener('click', () => {
        const isHidden = dcCfgPanel.classList.toggle('hidden');
        dcToggleBtn.textContent = isHidden ? 'Configure ▾' : 'Configure ▴';
      });
    }
    const dcForm = document.getElementById('form-dd-control');
    if (dcForm) {
      dcForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btn-dc-save');
        const body = {
          universal_enabled: !!(document.getElementById('dc-univ-enabled') || {}).checked,
          daily_enabled: !!(document.getElementById('dc-daily-enabled') || {}).checked,
          daily_limit_pct: parseFloat((document.getElementById('dc-daily-pct') || {}).value) || 5,
          daily_hedge_90_enabled: !!(document.getElementById('dc-daily-hedge-90') || {}).checked,
        };
        if (btn) btn.disabled = true;
        try {
          const res = await S().api('/capital/drawdown-control', { method: 'POST', body });
          ['dc-univ-enabled', 'dc-daily-enabled', 'dc-daily-pct', 'dc-daily-hedge-90'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.dataset.dirty = '';
          });
          if (dcCfgPanel && !dcCfgPanel.classList.contains('hidden')) {
            dcCfgPanel.classList.add('hidden');
            if (dcToggleBtn) dcToggleBtn.textContent = 'Configure ▾';
          }
          S().showToast((res && res.message) || 'Drawdown Control settings saved');
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed to save Drawdown Control settings', true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
      ['dc-univ-enabled', 'dc-daily-enabled'].forEach((id) => {
        const chk = document.getElementById(id);
        if (chk) chk.addEventListener('change', () => dcForm.requestSubmit());
      });
    }

    const updateDcResetCountdown = () => {
      const el = document.getElementById('dc-reset-countdown');
      if (!el) return;
      const nowMs = Date.now();
      const bdtMs = nowMs + 6 * 3600 * 1000;
      const bdtDate = new Date(bdtMs);
      let nextResetBdtMs = Date.UTC(bdtDate.getUTCFullYear(), bdtDate.getUTCMonth(), bdtDate.getUTCDate(), 3, 0, 0, 0);
      if (bdtMs >= nextResetBdtMs) nextResetBdtMs += 86400 * 1000;
      const diffSec = Math.max(0, Math.floor((nextResetBdtMs - bdtMs) / 1000));
      const hh = String(Math.floor(diffSec / 3600)).padStart(2, '0');
      const mm = String(Math.floor((diffSec % 3600) / 60)).padStart(2, '0');
      const ss = String(diffSec % 60).padStart(2, '0');
      el.textContent = `Resets in ${hh}h ${mm}m ${ss}s (03:00 AM BDT)`;
    };
    updateDcResetCountdown();
    setInterval(updateDcResetCountdown, 1000);

    ['cap-budget-algo', 'cap-budget-manual', 'cap-budget-investment', 'cap-budget-hedge', 'cap-budget-margin'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        const markDirty = () => {
          el.dataset.dirty = '1';
          updateBudgetLivePreview();
        };
        el.addEventListener('input', markDirty);
        el.addEventListener('change', markDirty);
      }
    });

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
        const mt5Bal = Number((ui.data && ui.data.mt5_balance_usd) || 0);
        const tot = Math.round((algo + manual + investment + hedge + margin) * 100) / 100;

        if (!Number.isFinite(algo) || algo < 0 || !Number.isFinite(manual) || manual < 0 || investment < 0 || hedge < 0 || margin < 0) {
          S().showToast('Enter valid non-negative department budgets', true);
          return;
        }
        if (tot > mt5Bal + 0.01) {
          S().showToast(`Total Department Budgets (${fmtUsd(tot)}) cannot exceed Live MT5 Balance (${fmtUsd(mt5Bal)})`, true);
          updateBudgetLivePreview();
          return;
        }
        if (btn) btn.disabled = true;
        try {
          const res = await S().api('/capital/budgets', {
            method: 'POST',
            body: { algo, manual, investment, hedge, margin },
          });
          ['cap-budget-algo', 'cap-budget-manual', 'cap-budget-investment', 'cap-budget-hedge', 'cap-budget-margin'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.dataset.dirty = '';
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

    document.querySelectorAll('[data-pb-pay-pct]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const avail = Number(ui.profitBucketAvail || 0);
        const pct = Number(btn.dataset.pbPayPct || 0);
        const amtEl = document.getElementById('pb-pay-amount');
        if (amtEl) amtEl.value = avail > 0 ? ((avail * pct) / 100).toFixed(2) : '';
      });
    });
    document.querySelectorAll('[data-pb-res-pct]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const avail = Number(ui.profitBucketAvail || 0);
        const pct = Number(btn.dataset.pbResPct || 0);
        const amtEl = document.getElementById('pb-res-amount');
        if (amtEl) amtEl.value = avail > 0 ? ((avail * pct) / 100).toFixed(2) : '';
      });
    });

    const pbPayInpEl = document.getElementById('pb-pay-amount');
    const pbResInpEl = document.getElementById('pb-res-amount');
    const liveCheckPb = (inp, btnId) => {
      const btn = document.getElementById(btnId);
      if (!inp || !btn) return;
      const avail = Number(ui.profitBucketAvail || 0);
      const v = parseFloat(inp.value);
      const bad = avail <= 0 || (inp.value !== '' && (!Number.isFinite(v) || v <= 0 || v > avail + 0.01));
      btn.disabled = bad;
      btn.classList.toggle('opacity-50', bad);
      btn.classList.toggle('cursor-not-allowed', bad);
    };
    if (pbPayInpEl) pbPayInpEl.addEventListener('input', () => liveCheckPb(pbPayInpEl, 'btn-pb-pay-submit'));
    if (pbResInpEl) pbResInpEl.addEventListener('input', () => liveCheckPb(pbResInpEl, 'btn-pb-move-reserve'));

    const formPbPay = document.getElementById('form-pb-payout');
    if (formPbPay) {
      formPbPay.addEventListener('submit', async (e) => {
        e.preventDefault();
        const avail = Number(ui.profitBucketAvail || 0);
        const amt = parseFloat(document.getElementById('pb-pay-amount')?.value || '0');
        if (avail <= 0) {
          S().showToast('Profit Bucket is empty ($0.00)', true);
          return;
        }
        if (!Number.isFinite(amt) || amt <= 0 || amt > avail + 0.01) {
          S().showToast(`Enter an amount between $0.01 and $${avail.toFixed(2)}`, true);
          return;
        }
        const btn = document.getElementById('btn-pb-pay-submit');
        if (btn) btn.disabled = true;
        try {
          const res = await S().api('/capital/ledger', {
            method: 'POST',
            body: {
              entry_type: 'PAYOUT',
              source: 'bucket',
              amount_usd: amt,
              method: (document.getElementById('pb-pay-method')?.value || '').trim(),
              note: (document.getElementById('pb-pay-note')?.value || 'Profit Bucket Payout').trim(),
            },
          });
          S().showToast((res && res.message) || 'Pending payout recorded');
          if (document.getElementById('pb-pay-amount')) document.getElementById('pb-pay-amount').value = '';
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed submitting payout', true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    }

    const formPbRes = document.getElementById('form-pb-reserve');
    if (formPbRes) {
      formPbRes.addEventListener('submit', async (e) => {
        e.preventDefault();
        const avail = Number(ui.profitBucketAvail || 0);
        const amt = parseFloat(document.getElementById('pb-res-amount')?.value || '0');
        if (avail <= 0) {
          S().showToast('Profit Bucket is empty ($0.00)', true);
          return;
        }
        if (!Number.isFinite(amt) || amt <= 0 || amt > avail + 0.01) {
          S().showToast(`Enter an amount between $0.01 and $${avail.toFixed(2)}`, true);
          return;
        }
        const btn = document.getElementById('btn-pb-move-reserve');
        if (btn) btn.disabled = true;
        try {
          const res = await S().api('/capital/bucket-to-reserve', {
            method: 'POST',
            body: {
              amount_usd: amt,
              note: (document.getElementById('pb-res-note')?.value || 'Moved from Profit Bucket to Free Reserve Pool').trim(),
            },
          });
          S().showToast((res && res.message) || 'Moved to Free Reserve Pool');
          if (document.getElementById('pb-res-amount')) document.getElementById('pb-res-amount').value = '';
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed moving to Free Reserve', true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    }

    const bindLedgerDel = (listId) => {
      const el = document.getElementById(listId);
      if (!el) return;
      el.addEventListener('click', async (e) => {
        const accBtn = e.target.closest('[data-cap-accept-ledger]');
        if (accBtn) {
          const id = parseInt(accBtn.dataset.capAcceptLedger || '0', 10);
          if (!id) return;
          accBtn.disabled = true;
          try {
            const res = await S().api(`/capital/ledger/${id}/confirm`, { method: 'POST', body: {} });
            S().showToast((res && res.message) || `Payout #${id} confirmed`);
            await loadOverview(true);
          } catch (err) {
            S().showToast(err.message || 'Failed confirming payout', true);
            accBtn.disabled = false;
          }
          return;
        }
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
    };
    bindLedgerDel('cap-ledger-list');
    bindLedgerDel('pb-ledger-list');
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
