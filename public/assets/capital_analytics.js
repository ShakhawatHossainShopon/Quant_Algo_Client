(function () {
  'use strict';

  const ui = {
    open: false,
    data: null,
    pollTimer: null,
    manualPollTimer: null,
    eventsBound: false,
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
        renderOverview(res.data);
      }
    } catch (err) {
      if (!silent && S().showToast) S().showToast(err.message || 'Failed to load capital overview', true);
    }
  }

  function updateBudgetLivePreview() {
    if (!ui.data) return;
    const mt5Bal = Number(ui.data.mt5_balance_usd || 0);
    const a = parseFloat((document.getElementById('cap-budget-algo') || {}).value) || 0;
    const m = parseFloat((document.getElementById('cap-budget-manual') || {}).value) || 0;
    const inv = parseFloat((document.getElementById('cap-budget-investment') || {}).value) || 0;
    const h = parseFloat((document.getElementById('cap-budget-hedge') || {}).value) || 0;
    const tot = a + m + inv + h;
    const el = document.getElementById('cap-budget-live-check');
    if (!el) return;
    if (mt5Bal > 0 && tot > mt5Bal + 0.01) {
      el.textContent = `Exceeds Live MT5 Balance by ${fmtUsd(tot - mt5Bal)} (Total ${fmtUsd(tot)} / ${fmtUsd(mt5Bal)})`;
      el.className = 'text-[11px] font-mono font-bold text-rose-700';
    } else {
      const free = Math.max(0, mt5Bal - tot);
      el.textContent = `Total Budgeted: ${fmtUsd(tot)} · Unbudgeted Free Pool: ${fmtUsd(free)}`;
      el.className = 'text-[11px] font-mono text-slate-600';
    }
  }

  function renderOverview(d) {
    if (!d) return;

    const mt5Bal = Number(d.mt5_balance_usd || 0);
    const mt5Eq = Number(d.mt5_equity_usd || 0);
    const mode = String(d.account_mode || 'UNKNOWN').toUpperCase();
    const b = d.budgets || {};
    const algoBudget = Number(b.algo || 0);
    const manualBudget = Number(b.manual || 0);
    const invBudget = Number(b.investment || 0);
    const hedgeBudget = Number(b.hedge || 0);
    const totalBudgeted = Number(b.total_budgeted || (algoBudget + manualBudget + invBudget + hedgeBudget));
    const freePool = Number(b.unbudgeted_free_pool ?? Math.max(0, mt5Bal - totalBudgeted));

    const algo = d.algo || {};
    const algoUsed = Number(algo.used_valuation || 0);
    const algoAlloc = Number(algo.allocated_capital || 0);
    const algoRem = Number(algo.remaining ?? Math.max(0, algoBudget - algoUsed));
    const algoNet = Number(algo.net_pnl || 0);
    const algoReal = Number(algo.realized_pnl || 0);
    const algoFlt = Number(algo.floating_pnl || 0);

    const manual = d.manual || {};
    const manualAlloc = Number(manual.allocated_capital || 0);
    const manualEq = Number(manual.valuation_equity || 0);
    const manualNet = Number(manual.net_pnl || 0);
    const manualReal = Number(manual.realized_pnl || 0);
    const manualFlt = Number(manual.floating_pnl || 0);

    const combinedPnl = Number(d.combined_trading_pnl ?? (algoNet + manualNet));
    const ls = d.ledger_summary || {};
    const totalDep = Number(ls.total_deposited || 0);
    const totalPay = Number(ls.total_payouts || 0);
    const netPrin = Number(ls.net_principal || 0);
    const trueGrowth = Number(ls.true_account_growth_usd || 0);

    // Header
    const modePill = document.getElementById('cap-account-mode-pill');
    if (modePill) {
      modePill.textContent = `MT5 · ${mode}`;
      modePill.className = mode === 'REAL'
        ? 'px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold uppercase text-emerald-700'
        : 'px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700';
    }
    setText('cap-last-updated', `Updated ${new Date().toLocaleTimeString()}`);

    // KPI Cards
    setText('cap-kpi-balance', fmtUsd(mt5Bal));
    setText('cap-kpi-equity', `Equity: ${fmtUsd(mt5Eq)} (${fmtSignedUsd(mt5Eq - mt5Bal)})`);

    const utilPct = mt5Bal > 0 ? Math.min(100, (totalBudgeted / mt5Bal) * 100) : 0;
    setText('cap-kpi-budgeted', fmtUsd(totalBudgeted));
    setText('cap-kpi-free-pool', `Unbudgeted Free: ${fmtUsd(freePool)} · ${utilPct.toFixed(1)}%`);

    setText('cap-kpi-payouts', fmtUsd(totalPay));
    setText('cap-kpi-principal', `Dep: ${fmtUsd(totalDep)} · Net: ${fmtUsd(netPrin)}`);

    const pnlEl = document.getElementById('cap-kpi-pnl');
    if (pnlEl) {
      pnlEl.textContent = fmtSignedUsd(combinedPnl);
      pnlEl.className = `mt-1 text-xl font-extrabold font-mono tabular-nums ${pnlTextCls(combinedPnl)}`;
    }
    const grEl = document.getElementById('cap-kpi-growth');
    if (grEl) {
      grEl.textContent = `True Growth: ${fmtSignedUsd(trueGrowth)}`;
      grEl.className = `mt-1 text-xs font-mono font-semibold tabular-nums ${pnlTextCls(trueGrowth)}`;
    }

    // Master Budget Bar
    const denom = Math.max(mt5Bal, totalBudgeted, 1);
    const algoBarPct = Math.max(0, Math.min(100, (algoBudget / denom) * 100));
    const manBarPct = Math.max(0, Math.min(100 - algoBarPct, (manualBudget / denom) * 100));
    const futBarPct = Math.max(0, Math.min(100 - algoBarPct - manBarPct, ((invBudget + hedgeBudget) / denom) * 100));

    setText('cap-master-util-pill', `${utilPct.toFixed(1)}% Budgeted`);
    setText('cap-bar-algo-lbl', fmtUsd(algoBudget));
    setText('cap-bar-manual-lbl', fmtUsd(manualBudget));
    setText('cap-bar-future-lbl', fmtUsd(invBudget + hedgeBudget));
    setText('cap-bar-avail-lbl', fmtUsd(freePool));
    setText('cap-bar-total-lbl', `${fmtUsd(totalBudgeted)} / ${fmtUsd(mt5Bal)}`);

    const bAlgo = document.getElementById('cap-bar-algo');
    const bMan = document.getElementById('cap-bar-manual');
    const bFut = document.getElementById('cap-bar-future');
    if (bAlgo) bAlgo.style.width = `${algoBarPct.toFixed(2)}%`;
    if (bMan) bMan.style.width = `${manBarPct.toFixed(2)}%`;
    if (bFut) bFut.style.width = `${futBarPct.toFixed(2)}%`;

    // Master Department Budget Inputs (skip overwriting while user is typing)
    const setInp = (id, val) => {
      const el = document.getElementById(id);
      if (el && document.activeElement !== el) el.value = String(val);
    };
    setInp('cap-budget-algo', algoBudget);
    setInp('cap-budget-manual', manualBudget);
    setInp('cap-budget-investment', invBudget);
    setInp('cap-budget-hedge', hedgeBudget);
    updateBudgetLivePreview();

    // Dept Mini Progress Bars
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

    const dInvBar = document.getElementById('cap-dept-inv-bar');
    if (dInvBar) dInvBar.style.width = mt5Bal > 0 ? `${Math.min(100, (invBudget / mt5Bal) * 100).toFixed(1)}%` : '0%';
    const dHedgeBar = document.getElementById('cap-dept-hedge-bar');
    if (dHedgeBar) dHedgeBar.style.width = mt5Bal > 0 ? `${Math.min(100, (hedgeBudget / mt5Bal) * 100).toFixed(1)}%` : '0%';

    // Department Performance Cards
    const clients = Array.isArray(algo.clients_breakdown) ? algo.clients_breakdown : [];
    const activeClients = clients.filter((c) => String(c.status || '').toUpperCase() !== 'STOPPED');
    setText('cap-algo-count-pill', `${activeClients.length} Active / ${clients.length} Total`);
    setText('cap-algo-usage-lbl', `Used: ${fmtUsd(algoUsed)} / Budget: ${fmtUsd(algoBudget)}`);
    setText('cap-algo-rem-lbl', `${fmtUsd(algoRem)} Remaining`);
    const uAlgoBar = document.getElementById('cap-algo-usage-bar');
    if (uAlgoBar) {
      uAlgoBar.style.width = `${algoUsedPct.toFixed(1)}%`;
      uAlgoBar.className = `h-full transition-all duration-300 ${barToneCls(algoUsedPct, 'bg-indigo-600')}`;
    }
    setText('cap-algo-val', fmtUsd(algoUsed));
    setText('cap-algo-alloc', `Start: ${fmtUsd(algoAlloc)}`);
    const algoNetEl = document.getElementById('cap-algo-net');
    if (algoNetEl) {
      algoNetEl.textContent = fmtSignedUsd(algoNet);
      algoNetEl.className = `font-extrabold mt-0.5 ${pnlTextCls(algoNet)}`;
    }
    setText('cap-algo-pnl-split', `Real: ${fmtSignedUsd(algoReal)} · Flt: ${fmtSignedUsd(algoFlt)}`);
    const algoStatsEl = document.getElementById('cap-algo-stats');
    if (algoStatsEl) {
      algoStatsEl.innerHTML = `<span>Trades: ${esc(algo.total_trades || 0)} (${esc(algo.wins || 0)} Wins)</span><span>Win Rate: ${esc(Number(algo.win_rate_pct || 0).toFixed(1))}%</span>`;
    }

    setText('cap-manual-tier-pill', `Tier: ${manual.current_tier || '—'}`);
    setText('cap-manual-usage-lbl', `Desk Eq: ${fmtUsd(manualEq)} / Budget: ${fmtUsd(manualBudget)}`);
    setText('cap-manual-alloc-lbl', `Allocated: ${fmtUsd(manualAlloc)}`);
    const uManBar = document.getElementById('cap-manual-usage-bar');
    if (uManBar) {
      uManBar.style.width = `${manUsedPct.toFixed(1)}%`;
      uManBar.className = `h-full transition-all duration-300 ${barToneCls(manUsedPct, 'bg-emerald-600')}`;
    }
    setText('cap-manual-val', fmtUsd(manualEq));
    setText('cap-manual-alloc', `Budget: ${fmtUsd(manualBudget)}`);
    const manNetEl = document.getElementById('cap-manual-net');
    if (manNetEl) {
      manNetEl.textContent = fmtSignedUsd(manualNet);
      manNetEl.className = `font-extrabold mt-0.5 ${pnlTextCls(manualNet)}`;
    }
    setText('cap-manual-pnl-split', `Real: ${fmtSignedUsd(manualReal)} · Flt: ${fmtSignedUsd(manualFlt)}`);
    const manStatsEl = document.getElementById('cap-manual-stats');
    if (manStatsEl) {
      manStatsEl.innerHTML = `<span>Trades: ${esc(manual.total_trades || 0)} (${esc(manual.wins || 0)} Wins)</span><span>Win Rate: ${esc(Number(manual.win_rate_pct || 0).toFixed(1))}%</span>`;
    }

    // Read-only Algo Clients Breakdown
    renderAlgoBreakdown(clients);

    // Ledger Entries
    const entries = Array.isArray(d.entries) ? d.entries : [];
    setText('cap-ledger-count-pill', `${ls.entry_count || entries.length} Entr${(ls.entry_count || entries.length) === 1 ? 'y' : 'ies'}`);
    renderLedgerList(entries);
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
      wrap.innerHTML = `<div class="rounded-lg border border-slate-200/80 bg-slate-50 py-5 px-3 text-center text-xs text-slate-400 font-mono">No payouts or deposits recorded yet. Use the form above to record your first entry.</div>`;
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
          <td class="text-slate-600 max-w-[280px] truncate" title="${esc(e.note || '')}">${esc(e.note || '—')}</td>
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

  // ---------- Read-Only Manual Budget Strip (rendered outside manual-trade.php / manual_trade.js) ----------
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

    const refreshBtn = document.getElementById('btn-cap-refresh');
    if (refreshBtn) {
      refreshBtn.addEventListener('click', () => loadOverview(false));
    }

    ['cap-budget-algo', 'cap-budget-manual', 'cap-budget-investment', 'cap-budget-hedge'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.addEventListener('input', updateBudgetLivePreview);
    });

    // Save Master Department Budgets (POST /capital/budgets)
    const budgetForm = document.getElementById('form-cap-budgets');
    if (budgetForm) {
      budgetForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btn-cap-save-budgets');
        const algo = parseFloat((document.getElementById('cap-budget-algo') || {}).value);
        const manual = parseFloat((document.getElementById('cap-budget-manual') || {}).value);
        const investment = parseFloat((document.getElementById('cap-budget-investment') || {}).value) || 0;
        const hedge = parseFloat((document.getElementById('cap-budget-hedge') || {}).value) || 0;

        if (!Number.isFinite(algo) || algo < 0 || !Number.isFinite(manual) || manual < 0 || investment < 0 || hedge < 0) {
          S().showToast('Enter valid non-negative department budgets', true);
          return;
        }
        if (btn) btn.disabled = true;
        try {
          const res = await S().api('/capital/budgets', {
            method: 'POST',
            body: { algo, manual, investment, hedge },
          });
          S().showToast((res && res.message) || 'Department budgets saved');
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || 'Failed to save department budgets', true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    }

    // Record Payout / Deposit entry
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

    // Delete Payout / Deposit entry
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
    onOpen() {
      ui.open = true;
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
