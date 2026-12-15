(function () {
  'use strict';

  const ui = {
    open: false,
    data: null,
    pollTimer: null,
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

  function renderOverview(d) {
    if (!d) return;

    const mt5Bal = Number(d.mt5_balance_usd || 0);
    const mt5Eq = Number(d.mt5_equity_usd || 0);
    const mode = String(d.account_mode || 'UNKNOWN').toUpperCase();
    const totalAllocVal = Number(d.total_allocated_valuation || 0);
    const avail = Number(d.available_to_allocate || 0);
    const algoAlloc = Number(d.algo_allocated || 0);
    const algoVal = Number(d.algo_valuation || 0);
    const algoNet = Number(d.algo_net_pnl || 0);
    const algoReal = Number(d.algo_realized_pnl || 0);
    const algoFlt = Number(d.algo_floating_pnl || 0);
    const manualAlloc = Number(d.manual_allocated || 0);
    const manualVal = Number(d.manual_valuation || 0);
    const manualNet = Number(d.manual_net_pnl || 0);
    const manualReal = Number(d.manual_realized_pnl || 0);
    const manualFlt = Number(d.manual_floating_pnl || 0);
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
    const eqDelta = mt5Eq - mt5Bal;
    setText('cap-kpi-equity', `Equity: ${fmtUsd(mt5Eq)} (${fmtSignedUsd(eqDelta)})`);

    setText('cap-kpi-allocated', fmtUsd(totalAllocVal));
    const utilPct = mt5Bal > 0 ? Math.min(100, (totalAllocVal / mt5Bal) * 100) : 0;
    setText('cap-kpi-available', `Available: ${fmtUsd(avail)} · ${utilPct.toFixed(1)}% used`);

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

    // Allocation Bar
    const denom = Math.max(mt5Bal, totalAllocVal, 1);
    const algoPct = Math.max(0, Math.min(100, (algoVal / denom) * 100));
    const manualPct = Math.max(0, Math.min(100 - algoPct, (manualVal / denom) * 100));
    const availPct = Math.max(0, 100 - algoPct - manualPct);

    setText('cap-bar-algo-lbl', `${fmtUsd(algoVal)} (${algoPct.toFixed(1)}%)`);
    setText('cap-bar-manual-lbl', `${fmtUsd(manualVal)} (${manualPct.toFixed(1)}%)`);
    setText('cap-bar-avail-lbl', `${fmtUsd(avail)} (${availPct.toFixed(1)}%)`);
    setText('cap-bar-util-pct', `${utilPct.toFixed(1)}% Utilized`);
    const barAlgo = document.getElementById('cap-bar-algo');
    const barManual = document.getElementById('cap-bar-manual');
    if (barAlgo) barAlgo.style.width = `${algoPct.toFixed(2)}%`;
    if (barManual) barManual.style.width = `${manualPct.toFixed(2)}%`;

    // Algo Desk Card
    const clients = Array.isArray(d.algo_clients_breakdown) ? d.algo_clients_breakdown : [];
    const activeClients = clients.filter((c) => String(c.status || '').toUpperCase() !== 'STOPPED');
    setText('cap-algo-count-pill', `${activeClients.length} Active / ${clients.length} Total`);
    setText('cap-algo-val', fmtUsd(algoVal));
    setText('cap-algo-alloc', `Start: ${fmtUsd(algoAlloc)}`);
    const algoNetEl = document.getElementById('cap-algo-net');
    if (algoNetEl) {
      algoNetEl.textContent = fmtSignedUsd(algoNet);
      algoNetEl.className = `font-extrabold mt-0.5 ${pnlTextCls(algoNet)}`;
    }
    setText('cap-algo-pnl-split', `Real: ${fmtSignedUsd(algoReal)} · Flt: ${fmtSignedUsd(algoFlt)}`);
    const algoStatsEl = document.getElementById('cap-algo-stats');
    if (algoStatsEl) {
      algoStatsEl.innerHTML = `<span>Trades: ${esc(d.algo_total_trades || 0)} (${esc(d.algo_wins || 0)} Wins)</span><span>Win Rate: ${esc(Number(d.algo_win_rate_pct || 0).toFixed(1))}%</span>`;
    }

    // Manual Desk Card
    setText('cap-manual-tier-pill', `Tier: ${d.manual_current_tier || '—'}`);
    setText('cap-manual-val', fmtUsd(manualVal));
    setText('cap-manual-alloc', `Start: ${fmtUsd(manualAlloc)}`);
    const manNetEl = document.getElementById('cap-manual-net');
    if (manNetEl) {
      manNetEl.textContent = fmtSignedUsd(manualNet);
      manNetEl.className = `font-extrabold mt-0.5 ${pnlTextCls(manualNet)}`;
    }
    setText('cap-manual-pnl-split', `Real: ${fmtSignedUsd(manualReal)} · Flt: ${fmtSignedUsd(manualFlt)}`);
    const manStatsEl = document.getElementById('cap-manual-stats');
    if (manStatsEl) {
      manStatsEl.innerHTML = `<span>Trades: ${esc(d.manual_total_trades || 0)} (${esc(d.manual_wins || 0)} Wins)</span><span>Win Rate: ${esc(Number(d.manual_win_rate_pct || 0).toFixed(1))}%</span>`;
    }

    // Central Capital Control Panel — Manual Desk
    const maxForManual = Math.max(0, mt5Bal - algoVal);
    setText('cap-manual-ctrl-sub', `Current Allocated: ${fmtUsd(manualAlloc)} · Live Valuation: ${fmtUsd(manualVal)} · Max Pool: ${fmtUsd(maxForManual)}`);
    const manInput = document.getElementById('cap-manual-alloc-input');
    if (manInput && document.activeElement !== manInput) {
      manInput.value = manualAlloc > 0 ? String(manualAlloc) : '';
    }

    // Central Capital Control Panel — Algo Clients
    renderAlgoControlList(clients);

    // Ledger Entries
    const entries = Array.isArray(d.entries) ? d.entries : [];
    setText('cap-ledger-count-pill', `${ls.entry_count || entries.length} Entr${(ls.entry_count || entries.length) === 1 ? 'y' : 'ies'}`);
    renderLedgerList(entries);
  }

  function renderAlgoControlList(clients) {
    const wrap = document.getElementById('cap-algo-control-list');
    if (!wrap) return;
    if (!clients.length) {
      wrap.innerHTML = `<div class="rounded-lg border border-slate-200/80 bg-slate-50 py-5 px-3 text-center text-xs text-slate-500 font-mono">No Algo Clients created yet. Create one in the Algo workspace to manage its capital here.</div>`;
      return;
    }

    const activeInputId = document.activeElement && document.activeElement.dataset && document.activeElement.dataset.capAlgoInput;
    if (activeInputId) return; // Don't clobber user typing during background poll

    const statusCls = (st) => {
      const u = String(st || '').toUpperCase();
      if (u === 'RUNNING') return 'bg-emerald-50 border-emerald-200 text-emerald-700';
      if (u === 'PAUSED') return 'bg-amber-50 border-amber-200 text-amber-700';
      return 'bg-slate-100 border-slate-200 text-slate-600';
    };

    const mobileCards = clients.map((c) => `
      <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3 space-y-2.5 text-left">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-xs font-extrabold text-slate-900 truncate">#${esc(c.id)} · ${esc(c.name)}</div>
            <div class="text-[10px] font-mono text-slate-500">${esc(c.symbol)} · ${esc(c.timeframe)}</div>
          </div>
          <span class="px-1.5 py-0.5 rounded border font-mono text-[9px] font-bold uppercase shrink-0 ${statusCls(c.status)}">${esc(c.status)}</span>
        </div>
        <div class="grid grid-cols-3 gap-1.5 rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5 font-mono text-[10px]">
          <div><span class="block text-[9px] text-slate-400">VALUATION</span><strong class="text-slate-900">${esc(fmtUsd(c.valuation))}</strong></div>
          <div><span class="block text-[9px] text-slate-400">NET PNL</span><strong class="${pnlTextCls(c.net_pnl)}">${esc(fmtSignedUsd(c.net_pnl))}</strong></div>
          <div><span class="block text-[9px] text-slate-400">WIN RATE</span><strong class="text-slate-800">${esc(c.total_trades)}T · ${esc(Number(c.win_rate_pct || 0).toFixed(0))}%</strong></div>
        </div>
        <div class="flex items-center gap-2">
          <input type="number" step="any" min="1" data-cap-algo-input="${esc(c.id)}" value="${esc(c.allocated_capital)}" class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          <button type="button" data-cap-algo-save="${esc(c.id)}" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shrink-0">Update</button>
        </div>
      </div>`).join('');

    const desktopRows = clients.map((c) => `
      <tr>
        <td class="text-slate-500">#${esc(c.id)}</td>
        <td class="font-bold text-slate-900">${esc(c.name)}</td>
        <td class="font-mono font-semibold text-indigo-700">${esc(c.symbol)} · ${esc(c.timeframe)}</td>
        <td><span class="px-1.5 py-0.5 rounded border font-mono text-[9px] font-bold uppercase ${statusCls(c.status)}">${esc(c.status)}</span></td>
        <td class="font-mono font-bold text-slate-900">${esc(fmtUsd(c.valuation))}</td>
        <td class="font-mono font-bold ${pnlTextCls(c.net_pnl)}">${esc(fmtSignedUsd(c.net_pnl))}</td>
        <td class="font-mono text-slate-600">${esc(c.total_trades)}T (${esc(Number(c.win_rate_pct || 0).toFixed(0))}%)</td>
        <td class="text-right">
          <div class="inline-flex items-center gap-1.5">
            <input type="number" step="any" min="1" data-cap-algo-input="${esc(c.id)}" value="${esc(c.allocated_capital)}" class="w-24 px-2 py-1 rounded-md border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
            <button type="button" data-cap-algo-save="${esc(c.id)}" class="px-2.5 py-1 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-semibold">Update</button>
          </div>
        </td>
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
              <th>Valuation</th>
              <th>Net PnL</th>
              <th>Stats</th>
              <th class="text-right">Allocated ($)</th>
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

    // Update Manual Desk allocated_capital via existing POST /manual-trade/command (CONFIGURE_DESK)
    const manualForm = document.getElementById('form-cap-manual-alloc');
    if (manualForm) {
      manualForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const inp = document.getElementById('cap-manual-alloc-input');
        const btn = document.getElementById('btn-cap-manual-save');
        const val = parseFloat((inp && inp.value) || '');
        if (!Number.isFinite(val) || val <= 0) {
          S().showToast('Enter a valid positive Manual Desk capital amount', true);
          return;
        }
        if (btn) btn.disabled = true;
        try {
          const curRisk = (ui.data && ui.data.manual_risk_config && typeof ui.data.manual_risk_config === 'object')
            ? { ...ui.data.manual_risk_config }
            : {};
          curRisk.allocated_capital = Number(val.toFixed(2));
          if (!Number.isFinite(Number(curRisk.profit_target)) || Number(curRisk.profit_target) <= val) {
            curRisk.profit_target = Number((val * 2).toFixed(2));
          }
          if (!Number.isFinite(Number(curRisk.terminal_floor)) || Number(curRisk.terminal_floor) >= val) {
            curRisk.terminal_floor = 0;
          }
          const res = await S().api('/manual-trade/command', {
            method: 'POST',
            body: {
              action: 'CONFIGURE_DESK',
              payload: {
                allocated_capital: Number(val.toFixed(2)),
                risk_config: curRisk,
              },
            },
          });
          S().showToast((res && res.message) || `Manual Desk allocation queued ($${val.toFixed(2)})`);
          setTimeout(() => loadOverview(true), 1200);
        } catch (err) {
          S().showToast(err.message || 'Failed to update Manual Desk allocation', true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    }

    // Update Individual Algo Client allocated_capital via existing POST /algo-clients/{id}/config
    const algoWrap = document.getElementById('cap-algo-control-list');
    if (algoWrap) {
      algoWrap.addEventListener('click', async (e) => {
        const saveBtn = e.target.closest('[data-cap-algo-save]');
        if (!saveBtn) return;
        const cid = parseInt(saveBtn.dataset.capAlgoSave || '0', 10);
        if (!cid) return;
        const card = saveBtn.closest('tr, .rounded-xl');
        const inp = card ? card.querySelector(`[data-cap-algo-input="${cid}"]`) : null;
        const val = parseFloat((inp && inp.value) || '');
        if (!Number.isFinite(val) || val <= 0) {
          S().showToast('Enter a valid positive Algo allocation', true);
          return;
        }

        const clients = (ui.data && Array.isArray(ui.data.algo_clients_breakdown)) ? ui.data.algo_clients_breakdown : [];
        const client = clients.find((x) => Number(x.id) === cid);
        const riskCfg = (client && client.risk_config && typeof client.risk_config === 'object')
          ? { ...client.risk_config }
          : {};
        const oldAlloc = Number(riskCfg.allocated_capital || (client && client.allocated_capital) || val);
        const targetRatio = (oldAlloc > 0 && Number(riskCfg.profit_target) > oldAlloc) ? (Number(riskCfg.profit_target) / oldAlloc) : 1.1;
        const floorRatio = (oldAlloc > 0 && Number(riskCfg.terminal_floor) >= 0 && Number(riskCfg.terminal_floor) < oldAlloc) ? (Number(riskCfg.terminal_floor) / oldAlloc) : 0.9;

        riskCfg.allocated_capital = Number(val.toFixed(2));
        riskCfg.profit_target = Number((val * targetRatio).toFixed(2));
        riskCfg.terminal_floor = Number((val * floorRatio).toFixed(2));

        saveBtn.disabled = true;
        try {
          const res = await S().api(`/algo-clients/${cid}/config`, {
            method: 'POST',
            body: { risk_config: riskCfg },
          });
          S().showToast((res && res.message) || `Algo #${cid} allocation updated ($${val.toFixed(2)})`);
          await loadOverview(true);
        } catch (err) {
          S().showToast(err.message || `Failed to update Algo #${cid}`, true);
        } finally {
          saveBtn.disabled = false;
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
  };
})();
