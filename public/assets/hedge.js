/* Standalone Hedge Trading Desk JS (`hedge.js`) — Magic #840001 */
(function () {
  'use strict';

  const ui = {
    open: false,
    activeTab: 'hedge-home',
    pollTimer: null,
    snapshot: null,
    zChart: null,
    simChart: null,
    eqChart: null,
    bound: false,
  };

  const S = () => window.QuantShared || {};
  const esc = (v) => (S().esc ? S().esc(v) : String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'));
  const fmtUsd = (n) => {
    const x = Number(n) || 0;
    const sign = x < 0 ? '-' : '';
    return `${sign}$${Math.abs(x).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  };

  const SPINNER_SVG = '<svg class="inline-block w-3.5 h-3.5 mr-1 animate-spin align-text-bottom" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>';

  function toast(msg, isError = false) {
    if (S().showToast) S().showToast(msg, !!isError);
  }

  async function withBtnLoader(btnOrNull, fn, label = 'Working…') {
    const btn = (btnOrNull && btnOrNull.tagName) ? btnOrNull : (document.activeElement && document.activeElement.tagName === 'BUTTON' ? document.activeElement : null);
    if (!btn || btn.dataset.loading === '1') return fn();
    const origHtml = btn.innerHTML;
    const origDisabled = btn.disabled;
    btn.dataset.loading = '1';
    btn.disabled = true;
    btn.classList.add('opacity-70', 'cursor-wait');
    btn.innerHTML = `${SPINNER_SVG}<span>${esc(label)}</span>`;
    try {
      return await fn();
    } finally {
      btn.disabled = origDisabled;
      btn.classList.remove('opacity-70', 'cursor-wait');
      btn.innerHTML = origHtml;
      delete btn.dataset.loading;
    }
  }

  async function apiGet(path) {
    if (!S().api) throw new Error('App API client not ready');
    return S().api(path);
  }

  async function apiPost(path, bodyObj) {
    if (!S().api) throw new Error('App API client not ready');
    return S().api(path, { method: 'POST', body: bodyObj || {} });
  }

  async function sendCmd(action, payload = {}, btnEl = null) {
    return withBtnLoader(btnEl, async () => {
      try {
        const r = await apiPost('/hedge/command', { action, payload });
        const cmdId = r && r.data && r.data.command ? Number(r.data.command.id) : 0;
        let finalCmd = null;
        for (let i = 0; i < 10; i++) {
          await new Promise((res) => setTimeout(res, 700));
          const snapRes = await apiGet('/hedge/snapshot');
          if (snapRes && snapRes.success && snapRes.data) {
            ui.snapshot = snapRes.data.snapshot || {};
            renderHome();
            renderStrategies();
            renderAnalytics();
            const rec = snapRes.data.recent_commands || [];
            const hit = cmdId ? rec.find((c) => Number(c.id) === cmdId) : null;
            if (hit && hit.status && hit.status !== 'PENDING') {
              finalCmd = hit;
              break;
            }
          }
        }
        if (finalCmd && finalCmd.status === 'FAILED') {
          toast(finalCmd.message || `${action} failed on VPS`, true);
        } else if (finalCmd && finalCmd.status === 'DONE') {
          toast(finalCmd.message || `${action} completed`, false);
        } else if (r && r.success) {
          toast(r.message || `Queued ${action}`, false);
        } else {
          toast((r && r.message) || `Failed ${action}`, true);
        }
        return r;
      } catch (e) {
        toast(e.message || 'Hedge command error', true);
        return null;
      }
    }, action === 'scan_strategies' ? 'Scanning…' : 'Executing…');
  }

  function fmtElapsedIso(isoStr) {
    if (!isoStr) return '0s';
    const ms = Date.now() - Date.parse(isoStr);
    if (!Number.isFinite(ms) || ms < 0) return '0s';
    const sec = Math.floor(ms / 1000);
    if (S().fmtDuration) return S().fmtDuration(sec);
    const d = Math.floor(sec / 86400);
    const h = Math.floor((sec % 86400) / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    if (d > 0) return `${d}d ${h}h ${m}m`;
    if (h > 0) return `${h}h ${m}m ${s}s`;
    if (m > 0) return `${m}m ${s}s`;
    return `${s}s`;
  }

  function refreshHedgeTimers() {
    document.querySelectorAll('#tab-hedge-home [data-elapsed-since]').forEach((el) => {
      const iso = el.getAttribute('data-elapsed-since');
      const prefix = el.getAttribute('data-elapsed-prefix') || '';
      el.textContent = iso ? `${prefix}${fmtElapsedIso(iso)}` : `${prefix}0s`;
    });
  }

  function renderHome() {
    const snap = ui.snapshot || {};
    const hb = Number(snap.hedge_budget_usd || 0);
    const hBal = Number(snap.hedge_balance_usd ?? hb);
    const hEq = Number(snap.hedge_equity_usd ?? hBal);
    const alloc = Number(snap.allocated_usd || 0);
    const rem = Math.max(0, hb - alloc);
    const pct = hb > 0 ? Math.min(100, (alloc / hb) * 100) : 0;
    const halted = Boolean(snap.halted ?? (hb <= 0 || hEq <= 0 || rem <= 0.01));

    const sumEl = document.getElementById('hdg-budget-summary');
    const remEl = document.getElementById('hdg-budget-remaining');
    const barEl = document.getElementById('hdg-budget-bar');
    const updEl = document.getElementById('hdg-last-updated');
    if (sumEl) sumEl.textContent = `Hedge: Bal ${fmtUsd(hBal)} · Eq ${fmtUsd(hEq)} · Used ${fmtUsd(alloc)} / ${fmtUsd(hb)} Hard Cap`;
    if (remEl) remEl.textContent = `${fmtUsd(rem)} Remaining`;
    if (barEl) {
      barEl.style.width = `${pct.toFixed(1)}%`;
      barEl.className = `h-full rounded-full transition-all duration-300 ${halted ? 'bg-rose-600' : 'bg-indigo-600'}`;
    }
    const hPill = document.getElementById('hdg-halt-pill');
    if (hPill) hPill.classList.toggle('hidden', !halted);
    const hOpenBtn = document.querySelector('#form-hdg-open-pair [type="submit"]');
    if (hOpenBtn && !hOpenBtn.dataset.loading) {
      hOpenBtn.disabled = halted;
      hOpenBtn.classList.toggle('opacity-50', halted);
      hOpenBtn.classList.toggle('cursor-not-allowed', halted);
    }
    if (updEl) updEl.textContent = snap.updated_at ? `Synced ${String(snap.updated_at).slice(11, 19)} UTC` : 'Synced';

    const units = snap.units || [];
    const uList = document.getElementById('hdg-units-list');
    const uSel = document.getElementById('hdg-open-unit');
    if (uSel) {
      const prev = uSel.value;
      uSel.innerHTML = units.length
        ? units.map((u) => `<option value="${u.id}">${esc(u.name)} (${fmtUsd(u.allocated_budget_usd)})</option>`).join('')
        : '<option value="">Create a Hedge Unit first</option>';
      if (prev && units.some((u) => String(u.id) === prev)) uSel.value = prev;
    }
    if (uList) {
      uList.innerHTML = units.length
        ? units.map((u) => `
          <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <strong class="text-slate-900 truncate">${esc(u.name)}</strong>
              <span class="px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-[10px] font-bold text-indigo-700">${esc(u.strategy)}</span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-600">
              <span>Budget: <strong class="text-slate-900">${fmtUsd(u.allocated_budget_usd)}</strong></span>
              <label class="inline-flex items-center gap-1 cursor-pointer">
                <input type="checkbox" data-hdg-auto-tp="${u.id}" ${u.auto_tp_z0 ? 'checked' : ''} />
                <span>Auto TP Z=0</span>
              </label>
            </div>
            <div class="flex justify-end">
              <button type="button" data-hdg-del-unit="${u.id}" class="text-[11px] text-rose-600 hover:underline">Delete Unit</button>
            </div>
          </div>
        `).join('')
        : '<div class="col-span-full text-center py-4 text-slate-400">No Hedge Units created yet. Set Hedge Budget in Capital Allocation and create your first unit above.</div>';
    }

    const pos = snap.positions || [];
    const hTimerEl = document.getElementById('hdg-portfolio-timer');
    if (hTimerEl) {
      const earliest = pos.map((p) => p.opened_at).filter(Boolean).sort()[0] || '';
      if (earliest) {
        hTimerEl.setAttribute('data-elapsed-since', earliest);
        hTimerEl.setAttribute('data-elapsed-prefix', 'Elapsed: ');
        hTimerEl.textContent = `Elapsed: ${fmtElapsedIso(earliest)}`;
      } else {
        hTimerEl.removeAttribute('data-elapsed-since');
        hTimerEl.textContent = 'Elapsed: 0s';
      }
    }
    const cntEl = document.getElementById('hdg-active-count');
    const pList = document.getElementById('hdg-positions-list');
    if (cntEl) cntEl.textContent = `${pos.length} Active`;
    if (pList) {
      pList.innerHTML = pos.length
        ? pos.map((p) => {
          const pnl = Number(p.net_pnl_usd || 0);
          const pnlCls = pnl >= 0 ? 'text-emerald-700' : 'text-rose-700';
          return `
            <div class="rounded-xl border border-slate-200 bg-white p-3 text-left space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <strong class="text-slate-900">${esc(p.pair_name)}</strong>
                  <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-600">${esc(p.strategy)}</span>
                  <span class="text-[11px] text-slate-500">Beta ${Number(p.beta_ratio || 1).toFixed(2)}</span>
                  <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-700" data-elapsed-since="${esc(p.opened_at || '')}" data-elapsed-prefix="⏱ ">⏱ ${esc(fmtElapsedIso(p.opened_at))}</span>
                </div>
                <strong class="${pnlCls}">${pnl >= 0 ? '+' : ''}${fmtUsd(pnl)} (Swap ${fmtUsd(p.net_swap_usd)})</strong>
              </div>
              <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-600">
                <div>Leg A: <strong>${esc(p.leg_a_dir)} ${esc(p.leg_a_symbol)}</strong> (${p.leg_a_vol}L) · ${fmtUsd(p.leg_a_pnl_usd)}</div>
                <div>Leg B: <strong>${esc(p.leg_b_dir || '-')} ${esc(p.leg_b_symbol || '-')}</strong> (${p.leg_b_vol || 0}L) · ${fmtUsd(p.leg_b_pnl_usd)}</div>
              </div>
              <div class="flex flex-wrap gap-1.5 pt-1">
                <button type="button" data-hdg-tp-leg="${p.id}:A" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold">TP Leg A</button>
                ${p.leg_b_ticket ? `<button type="button" data-hdg-tp-leg="${p.id}:B" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold">TP Leg B</button>` : ''}
                <button type="button" data-hdg-close-pair="${p.id}" class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold">Close Pair</button>
              </div>
            </div>
          `;
        }).join('')
        : '<div class="py-4 text-slate-400">No active hedge pairs open.</div>';
    }

    const alerts = snap.alerts || [];
    const alCnt = document.getElementById('hdg-alerts-count');
    const alList = document.getElementById('hdg-alerts-list');
    if (alCnt) alCnt.textContent = `${alerts.length} Alerts`;
    if (alList) {
      alList.innerHTML = alerts.length
        ? alerts.map((a) => `
          <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-left">
            <div class="font-bold text-slate-900">${esc(a.title)}</div>
            <div class="text-[11px] text-slate-600 mt-0.5">${esc(a.detail)}</div>
          </div>
        `).join('')
        : '<div class="py-2 text-slate-400">No active hedge alerts.</div>';
    }
  }

  function renderZChart(pairItem) {
    if (!pairItem || !Array.isArray(pairItem.spread_curve) || !pairItem.spread_curve.length || !window.LightweightCharts) return;
    const zEl = document.getElementById('hdg-z-chart');
    const titleEl = document.getElementById('hdg-z-chart-title');
    if (titleEl) titleEl.textContent = `Live Spread Z-Score: ${pairItem.pair} (Z=${pairItem.z_score} · r=${pairItem.correlation} · β=${pairItem.beta_ratio})`;
    if (!zEl || zEl.offsetParent === null) return;
    if (ui.zChart) { ui.zChart.remove(); ui.zChart = null; }
    ui.zChart = window.LightweightCharts.createChart(zEl, {
      width: zEl.clientWidth || 500,
      height: 240,
      layout: { background: { color: '#ffffff' }, textColor: '#334155', fontFamily: 'JetBrains Mono, monospace' },
      grid: { vertLines: { color: '#f1f5f9' }, horzLines: { color: '#f1f5f9' } },
    });
    const baseT = Math.floor(Date.now() / 1000) - pairItem.spread_curve.length * 86400;
    const times = pairItem.spread_curve.map((_, i) => baseT + i * 86400);
    const zLine = ui.zChart.addLineSeries({ color: '#4f46e5', lineWidth: 2, title: 'Z-Score' });
    zLine.setData(pairItem.spread_curve.map((pt, i) => ({ time: times[i], value: Number(pt.z || 0) })));
    const p2 = ui.zChart.addLineSeries({ color: '#dc2626', lineWidth: 1, lineStyle: 2, title: '+2σ' });
    p2.setData(times.map((t) => ({ time: t, value: 2.0 })));
    const z0 = ui.zChart.addLineSeries({ color: '#059669', lineWidth: 1, lineStyle: 2, title: 'TP 0' });
    z0.setData(times.map((t) => ({ time: t, value: 0.0 })));
    const m2 = ui.zChart.addLineSeries({ color: '#dc2626', lineWidth: 1, lineStyle: 2, title: '-2σ' });
    m2.setData(times.map((t) => ({ time: t, value: -2.0 })));
    ui.zChart.timeScale().fitContent();
  }

  function renderStrategies() {
    const scan = (ui.snapshot && ui.snapshot.last_scan) || {};
    const wrap = document.getElementById('hdg-scan-results');
    const stat = scan.stat_arb_pair || [];
    const carry = scan.positive_carry_hedge || [];
    const volR = scan.volatility_range_hedge || [];
    const tail = scan.tail_risk_shield || [];

    if (stat.length) renderZChart(stat[0]);

    if (!wrap) return;
    const cards = [];
    stat.forEach((x, idx) => {
      const badgeCls = x.signal === 'ENTRY_READY' ? 'bg-emerald-600 text-white' : (x.signal === 'WATCH_ZONE' ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-700');
      cards.push(`
        <div class="rounded-xl border border-indigo-200 bg-indigo-50/30 p-3 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <strong class="text-slate-900">1. Stat-Arb · ${esc(x.pair)}</strong>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${badgeCls}">${esc(x.signal)} · Z=${x.z_score}</span>
          </div>
          <div class="text-[11px] text-slate-600">Corr r=${x.correlation} · OLS β=${x.beta_ratio} · Half-Life=${x.half_life_days}d · MR Score=${x.mean_reversion_score}</div>
          <div class="text-[11px] text-slate-800">${esc(x.plan)}</div>
          <div class="flex gap-1.5 pt-1">
            <button type="button" data-hdg-plot-z="${idx}" class="px-2 py-1 rounded border border-indigo-200 bg-white text-indigo-700 text-[11px] font-semibold">Plot Z-Curve</button>
            <button type="button" data-hdg-deploy='${esc(JSON.stringify({ leg_a: x.leg_a, leg_a_dir: x.leg_a_dir, leg_b: x.leg_b, leg_b_dir: x.leg_b_dir, beta: x.beta_ratio }))}' class="px-2 py-1 rounded bg-indigo-600 text-white text-[11px] font-semibold">Deploy to Unit &rarr;</button>
          </div>
        </div>
      `);
    });
    carry.forEach((x) => {
      cards.push(`
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/30 p-3 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <strong class="text-slate-900">2. Carry Arb · ${esc(x.pair)}</strong>
            <span class="px-1.5 py-0.5 rounded ${x.positive_carry ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700'} text-[10px] font-bold">$${x.net_swap_daily_usd}/day</span>
          </div>
          <div class="text-[11px] text-slate-600">Hedge Eff=${x.efficiency_pct}% · Est Carry APR=${x.est_carry_apr_pct}% · β=${x.beta_ratio}</div>
          <div class="text-[11px] text-slate-800">${esc(x.plan)}</div>
          <div class="pt-1">
            <button type="button" data-hdg-deploy='${esc(JSON.stringify({ leg_a: x.leg_a, leg_a_dir: x.leg_a_dir, leg_b: x.leg_b, leg_b_dir: x.leg_b_dir, beta: x.beta_ratio }))}' class="px-2 py-1 rounded bg-emerald-600 text-white text-[11px] font-semibold">Deploy Carry Pair &rarr;</button>
          </div>
        </div>
      `);
    });
    volR.slice(0, 4).forEach((x) => {
      cards.push(`
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-1">
          <div class="flex items-center justify-between"><strong class="text-slate-900">3. Range Hedge · ${esc(x.symbol)}</strong><span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-700">Pos ${x.range_pos_pct}%</span></div>
          <div class="text-[11px] text-slate-600">Range [${x.range_low} – ${x.range_high}] · Counter Trigger @ ${x.counter_hedge_trigger}</div>
          <div class="text-[11px] text-slate-800">${esc(x.plan)}</div>
        </div>
      `);
    });
    tail.forEach((x) => {
      cards.push(`
        <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-3 space-y-1">
          <div class="flex items-center justify-between"><strong class="text-slate-900">4. Tail Shield · ${esc(x.shield_symbol)}</strong><span class="px-1.5 py-0.5 rounded bg-amber-100 text-[10px] font-bold text-amber-900">${esc(x.stress_level)} (${x.vol_expansion_ratio}x)</span></div>
          <div class="text-[11px] text-slate-600">Suggested Protective Lot: ${x.suggested_hedge_lots_per_1k}L / $1,000 exposure</div>
          <div class="text-[11px] text-slate-800">${esc(x.plan)}</div>
        </div>
      `);
    });
    wrap.innerHTML = cards.length ? cards.join('') : '<div class="col-span-full text-center py-4 text-slate-400">Click "Scan All 4 Strategies" to load live opportunities.</div>';
  }

  function renderAnalytics() {
    const snap = ui.snapshot || {};
    const a = snap.analytics || {};
    const hb = Number(snap.hedge_budget_usd || a.hedge_budget_usd || 0);
    const hBal = Number(snap.hedge_balance_usd ?? hb);
    const hEq = Number(snap.hedge_equity_usd ?? hBal);
    const kpiEl = document.getElementById('hdg-analytics-kpis');
    if (kpiEl) {
      const kpis = [
        ['Hedge Balance / Equity', `${fmtUsd(hBal)} / ${fmtUsd(hEq)}`, `Hard Cap: ${fmtUsd(hb)} · ${snap.halted ? 'HALTED' : 'ACTIVE'}`],
        ['Net Hedge PnL', fmtUsd(a.net_pnl_usd || 0), `Realized ${fmtUsd(a.realized_pnl_usd || 0)} · Float ${fmtUsd(a.floating_pnl_usd || 0)}`],
        ['Win Rate / PF', `${a.win_rate_pct || 0}% / ${a.profit_factor || 0}`, `${a.total_closed || 0} Closed · ${a.active_pairs || 0} Active`],
        ['Net Swap Yield', fmtUsd(a.net_swap_usd || 0), `Avg Z Captured: ${a.avg_z_captured || 0}`],
      ];
      kpiEl.innerHTML = kpis.map(([t, v, sub]) => `
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 space-y-1">
          <div class="text-[11px] font-bold uppercase text-slate-500">${esc(t)}</div>
          <div class="text-base font-extrabold font-mono text-slate-900">${esc(v)}</div>
          <div class="text-[11px] font-mono text-slate-500">${esc(sub)}</div>
        </div>
      `).join('');
    }

    const sbEl = document.getElementById('hdg-strategy-bars');
    if (sbEl) {
      const sb = a.strategy_breakdown || { stat_arb_pair: 0, positive_carry_hedge: 0, volatility_range_hedge: 0, tail_risk_shield: 0 };
      const maxAbs = Math.max(1, ...Object.values(sb).map((v) => Math.abs(Number(v || 0))));
      sbEl.innerHTML = Object.entries(sb).map(([k, val]) => {
        const num = Number(val || 0);
        const w = Math.min(100, (Math.abs(num) / maxAbs) * 100);
        return `
          <div class="space-y-1">
            <div class="flex items-center justify-between">
              <span class="text-slate-700 font-semibold">${esc(k)}</span>
              <strong class="${num >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${num >= 0 ? '+' : ''}${fmtUsd(num)}</strong>
            </div>
            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full ${num >= 0 ? 'bg-emerald-500' : 'bg-rose-500'}" style="width:${w.toFixed(1)}%"></div></div>
          </div>
        `;
      }).join('');
    }

    const eqEl = document.getElementById('hdg-equity-chart');
    const curve = a.equity_curve || [];
    if (eqEl && eqEl.offsetParent !== null && window.LightweightCharts) {
      if (ui.eqChart) { ui.eqChart.remove(); ui.eqChart = null; }
      ui.eqChart = window.LightweightCharts.createChart(eqEl, {
        width: eqEl.clientWidth || 450,
        height: 220,
        layout: { background: { color: '#ffffff' }, textColor: '#334155', fontFamily: 'JetBrains Mono, monospace' },
        grid: { vertLines: { color: '#f1f5f9' }, horzLines: { color: '#f1f5f9' } },
      });
      const ser = ui.eqChart.addAreaSeries({ lineColor: '#4f46e5', topColor: 'rgba(79,70,229,0.2)', bottomColor: 'rgba(79,70,229,0.01)', title: 'Hedge Equity' });
      const baseT = Math.floor(Date.now() / 1000) - Math.max(2, curve.length + 1) * 86400;
      const pts = curve.length
        ? [{ time: baseT, value: hb }, ...curve.map((c, i) => ({ time: baseT + (i + 1) * 86400, value: hb + Number(c.equity_pnl || 0) }))]
        : [{ time: baseT, value: hb }, { time: baseT + 86400, value: hEq }];
      ser.setData(pts);
      ui.eqChart.timeScale().fitContent();
    }

    const ledEl = document.getElementById('hdg-closed-ledger');
    const closed = (ui.snapshot && ui.snapshot.closed_trades) || [];
    if (ledEl) {
      ledEl.innerHTML = closed.length
        ? `<table class="w-full text-left border-collapse"><thead><tr class="border-b border-slate-200 text-slate-500"><th class="py-1.5">Pair</th><th>Strategy</th><th>PnL</th><th>Swap</th><th>Closed</th></tr></thead><tbody>${
          closed.map((c) => `<tr class="border-b border-slate-100"><td class="py-1.5 font-bold">${esc(c.pair_name)}</td><td>${esc(c.strategy)}</td><td class="${Number(c.realized_pnl_usd) >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtUsd(c.realized_pnl_usd)}</td><td>${fmtUsd(c.swap_net_usd)}</td><td>${esc(String(c.closed_at || '').slice(0, 16))}</td></tr>`).join('')
        }</tbody></table>`
        : 'No closed hedge trades recorded yet.';
    }
  }

  async function runHedgeSim(btnEl = null) {
    return withBtnLoader(btnEl, async () => {
      try {
        const strategy = (document.getElementById('hdg-sim-strategy') || {}).value || 'stat_arb_pair';
        const horizon = (document.getElementById('hdg-sim-horizon') || {}).value || '3M';
        const capital_usd = parseFloat((document.getElementById('hdg-sim-cap') || {}).value) || 500;
        const r = await apiPost('/hedge/simulate', { strategy, horizon, capital_usd });
        const d = r && r.data;
        if (!d) return;
        const sumEl = document.getElementById('hdg-sim-summary');
        if (sumEl) {
          sumEl.innerHTML = `<strong>${esc(d.horizon)} (${esc(d.strategy)})</strong>: P10 <strong>${fmtUsd(d.end_p10)}</strong> · Median P50 <strong class="text-indigo-700">${fmtUsd(d.end_p50)} (${d.expected_return_pct >= 0 ? '+' : ''}${d.expected_return_pct}%)</strong> · P90 <strong class="text-emerald-700">${fmtUsd(d.end_p90)}</strong> · Max Spread DD <strong class="text-rose-700">${d.max_spread_drawdown_pct}%</strong>`;
        }
        const chEl = document.getElementById('hdg-sim-chart');
        if (chEl && chEl.offsetParent !== null && window.LightweightCharts && Array.isArray(d.curve)) {
          if (ui.simChart) { ui.simChart.remove(); ui.simChart = null; }
          ui.simChart = window.LightweightCharts.createChart(chEl, {
            width: chEl.clientWidth || 450,
            height: 200,
            layout: { background: { color: '#ffffff' }, textColor: '#334155', fontFamily: 'JetBrains Mono, monospace' },
            grid: { vertLines: { color: '#f1f5f9' }, horzLines: { color: '#f1f5f9' } },
          });
          const baseT = Math.floor(Date.now() / 1000);
          const s90 = ui.simChart.addLineSeries({ color: '#059669', lineWidth: 1, lineStyle: 2, title: 'P90' });
          const s50 = ui.simChart.addLineSeries({ color: '#4f46e5', lineWidth: 2, title: 'P50' });
          const s10 = ui.simChart.addLineSeries({ color: '#dc2626', lineWidth: 1, lineStyle: 2, title: 'P10' });
          s90.setData(d.curve.map((pt) => ({ time: baseT + Number(pt.day) * 86400, value: Number(pt.p90) })));
          s50.setData(d.curve.map((pt) => ({ time: baseT + Number(pt.day) * 86400, value: Number(pt.p50) })));
          s10.setData(d.curve.map((pt) => ({ time: baseT + Number(pt.day) * 86400, value: Number(pt.p10) })));
          ui.simChart.timeScale().fitContent();
        }
      } catch (e) {
        toast(e.message || 'Hedge simulation failed', true);
      }
    }, 'Simulating…');
  }

  async function loadSnapshot(silent = false, btnEl = null) {
    const run = async () => {
      try {
        const r = await apiGet('/hedge/snapshot');
        if (r && r.success && r.data) {
          ui.snapshot = r.data.snapshot || {};
          renderHome();
          renderStrategies();
          renderAnalytics();
        }
      } catch (e) {
        if (!silent) toast(e.message || 'Failed loading hedge snapshot', true);
      }
    };
    return silent ? run() : withBtnLoader(btnEl, run, 'Syncing…');
  }

  function bindEvents() {
    if (ui.bound) return;
    ui.bound = true;

    document.querySelectorAll('[data-hdg-refresh]').forEach((b) => b.addEventListener('click', () => loadSnapshot(false, b)));
    const wBtn = document.getElementById('btn-hdg-refresh-watcher');
    if (wBtn) wBtn.addEventListener('click', () => sendCmd('refresh_watcher', {}, wBtn));
    const sBtn = document.getElementById('btn-hdg-scan');
    if (sBtn) sBtn.addEventListener('click', () => sendCmd('scan_strategies', {}, sBtn));
    const simBtn = document.getElementById('btn-hdg-sim');
    if (simBtn) simBtn.addEventListener('click', () => runHedgeSim(simBtn));
    const simStrat = document.getElementById('hdg-sim-strategy');
    if (simStrat) simStrat.addEventListener('change', () => runHedgeSim());
    const simH = document.getElementById('hdg-sim-horizon');
    if (simH) simH.addEventListener('change', () => runHedgeSim());

    const uForm = document.getElementById('form-hdg-create-unit');
    if (uForm) {
      uForm.addEventListener('submit', (e) => {
        e.preventDefault();
        sendCmd('create_hedge_unit', {
          name: document.getElementById('hdg-unit-name').value.trim(),
          strategy: document.getElementById('hdg-unit-strategy').value,
          allocated_budget_usd: parseFloat(document.getElementById('hdg-unit-budget').value) || 0,
        }, uForm.querySelector('[type="submit"]'));
      });
    }

    const pForm = document.getElementById('form-hdg-open-pair');
    if (pForm) {
      pForm.addEventListener('submit', (e) => {
        e.preventDefault();
        sendCmd('open_hedge_pair', {
          unit_id: Number(document.getElementById('hdg-open-unit').value || 0),
          leg_a_symbol: document.getElementById('hdg-open-a-sym').value.trim().toUpperCase(),
          leg_a_dir: document.getElementById('hdg-open-a-dir').value,
          leg_a_vol: parseFloat(document.getElementById('hdg-open-a-vol').value) || 0.01,
          leg_b_symbol: document.getElementById('hdg-open-b-sym').value.trim().toUpperCase(),
          leg_b_dir: document.getElementById('hdg-open-b-dir').value,
          leg_b_vol: parseFloat(document.getElementById('hdg-open-b-vol').value) || 0.01,
          beta_ratio: parseFloat(document.getElementById('hdg-open-beta').value) || 1.0,
          allocated_usd: parseFloat(document.getElementById('hdg-open-alloc').value) || 50,
        }, pForm.querySelector('[type="submit"]'));
      });
    }

    const tabHome = document.getElementById('tab-hedge-home');
    if (tabHome) {
      tabHome.addEventListener('click', (e) => {
        const del = e.target.closest('[data-hdg-del-unit]');
        if (del) { sendCmd('delete_hedge_unit', { unit_id: Number(del.dataset.hdgDelUnit) }, del); return; }
        const tp = e.target.closest('[data-hdg-tp-leg]');
        if (tp) {
          const [pid, leg] = tp.dataset.hdgTpLeg.split(':');
          sendCmd('take_profit_leg', { position_id: Number(pid), leg }, tp);
          return;
        }
        const cl = e.target.closest('[data-hdg-close-pair]');
        if (cl) sendCmd('close_hedge_pair', { position_id: Number(cl.dataset.hdgClosePair) }, cl);
      });
      tabHome.addEventListener('change', (e) => {
        const chk = e.target.closest('[data-hdg-auto-tp]');
        if (chk) sendCmd('toggle_unit_auto_tp', { unit_id: Number(chk.dataset.hdgAutoTp), auto_tp_z0: chk.checked });
      });
    }

    const tabStrat = document.getElementById('tab-hedge-strategies');
    if (tabStrat) {
      tabStrat.addEventListener('click', (e) => {
        const plotBtn = e.target.closest('[data-hdg-plot-z]');
        if (plotBtn) {
          const idx = Number(plotBtn.dataset.hdgPlotZ);
          const stat = (ui.snapshot && ui.snapshot.last_scan && ui.snapshot.last_scan.stat_arb_pair) || [];
          if (stat[idx]) renderZChart(stat[idx]);
          return;
        }
        const depBtn = e.target.closest('[data-hdg-deploy]');
        if (depBtn) {
          try {
            const cfg = JSON.parse(depBtn.dataset.hdgDeploy);
            const aSym = document.getElementById('hdg-open-a-sym');
            const aDir = document.getElementById('hdg-open-a-dir');
            const bSym = document.getElementById('hdg-open-b-sym');
            const bDir = document.getElementById('hdg-open-b-dir');
            const beta = document.getElementById('hdg-open-beta');
            if (aSym) aSym.value = cfg.leg_a || '';
            if (aDir) aDir.value = cfg.leg_a_dir || 'SELL';
            if (bSym) bSym.value = cfg.leg_b || '';
            if (bDir) bDir.value = cfg.leg_b_dir || 'BUY';
            if (beta) beta.value = Number(cfg.beta || 1).toFixed(2);
            toast(`Loaded ${cfg.leg_a}/${cfg.leg_b} into Guided Hedge Entry`, false);
            if (S().switchToTab) S().switchToTab('hedge-home');
          } catch (_) {}
        }
      });
    }
  }

  window.HedgeUI = {
    onOpen(tabName) {
      ui.open = true;
      ui.activeTab = tabName || 'hedge-home';
      bindEvents();
      loadSnapshot(true).then(() => {
        if (ui.activeTab === 'hedge-strategies') {
          setTimeout(() => { renderStrategies(); runHedgeSim(); }, 80);
        } else if (ui.activeTab === 'hedge-analytics') {
          setTimeout(() => renderAnalytics(), 80);
        }
      });
      clearInterval(ui.pollTimer);
      ui.pollTimer = setInterval(() => {
        if (ui.open) loadSnapshot(true);
      }, 6000);
      clearInterval(ui.tickTimer);
      ui.tickTimer = setInterval(() => {
        if (ui.open) refreshHedgeTimers();
      }, 1000);
    },
    onLeave() {
      ui.open = false;
      clearInterval(ui.pollTimer);
      clearInterval(ui.tickTimer);
      ui.pollTimer = null;
      ui.tickTimer = null;
    },
  };
})();
