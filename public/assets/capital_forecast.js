(function () {
  'use strict';

  const state = {
    targetPct: 2.0,
    startCap: 100000,
    days: 30,
    compounding: true,
    viewMode: 'sim', // 'sim' | 'actual'
    seed: 1,
    liveBalance: null,
    actualCalendarDays: [],
    actualFirstDow: 1,
    actualMonthPct: 0,
    actualDailyAvgPct: 0,
    actualActiveDays: 0,
  };

  function fmtMoney(v) {
    const n = Number(v || 0);
    return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function fmtSignedMoney(v) {
    const n = Number(v || 0);
    const sign = n >= 0 ? '+' : '-';
    return `${sign}$${Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function fmtSignedPct(v, decimals = 2) {
    const n = Number(v || 0);
    return `${n >= 0 ? '+' : ''}${n.toFixed(decimals)}%`;
  }

  // Deterministic pseudo-random helper so each seed produces a clean realistic path
  function seededNoise(i, seed) {
    const x = Math.sin((i + 1) * 12.9898 + seed * 78.233) * 43758.5453;
    return x - Math.floor(x);
  }

  function buildSimulation() {
    const days = Math.max(5, Math.min(31, Math.round(Number(state.days || 30))));
    const startCap = Math.max(1, Number(state.startCap || 100000));
    const targetPct = Math.max(-10, Math.min(10, Number(state.targetPct || 0)));
    const targetBal = startCap * (1 + targetPct / 100);
    const compounding = Boolean(state.compounding);

    const rows = [];
    let bal = startCap;
    let winDays = 0;
    let lossDays = 0;

    // Generate realistic alternating winning (+) and losing (-) days for 1..days-1
    const baseAmp = Math.max(0.08, Math.min(0.45, Math.abs(targetPct) * 0.09 + 0.10));
    const bias = targetPct >= 0 ? 0.03 : -0.04;

    for (let d = 1; d < days; d++) {
      const n1 = seededNoise(d, state.seed);
      const isWin = targetPct >= 0 ? (d % 2 === 1 ? n1 > 0.18 : n1 > 0.78) : (d % 2 === 1 ? n1 > 0.75 : n1 > 0.22);
      const mag = baseAmp * (0.45 + n1 * 0.75);
      let dailyPct = isWin ? (mag + bias) : -(mag * 0.72);
      dailyPct = Math.max(-10, Math.min(10, Number(dailyPct.toFixed(2))));

      const baseForPnl = compounding ? bal : startCap;
      const pnl = Number((baseForPnl * (dailyPct / 100)).toFixed(2));
      bal = Number((bal + pnl).toFixed(2));
      if (dailyPct > 0) winDays++;
      else if (dailyPct < 0) lossDays++;

      rows.push({ day: d, dailyPct, pnl, balance: bal });
    }

    // Final day closes cleanly at exact target balance
    const finalPnl = Number((targetBal - bal).toFixed(2));
    const finalBase = compounding ? bal : startCap;
    const finalPct = finalBase > 0 ? (finalPnl / finalBase) * 100 : 0;
    if (finalPct > 0) winDays++;
    else if (finalPct < 0) lossDays++;

    rows.push({
      day: days,
      dailyPct: finalPct,
      pnl: finalPnl,
      balance: Number(targetBal.toFixed(2)),
      isClosingDay: true,
    });

    return { rows, startCap, finalBal: targetBal, netProfit: targetBal - startCap, targetPct, winDays, lossDays };
  }

  function render() {
    const sim = buildSimulation();
    const el = (id) => document.getElementById(id);

    // KPIs
    const actEl = el('cf-kpi-actual-pct');
    if (actEl) {
      actEl.textContent = fmtSignedPct(state.actualMonthPct, 2);
      actEl.className = `mt-1 text-2xl font-extrabold font-mono ${state.actualMonthPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cf-kpi-actual-sub')) {
      el('cf-kpi-actual-sub').textContent = `${fmtSignedPct(state.actualDailyAvgPct, 2)} daily avg · ${state.actualActiveDays} active days`;
    }

    const tgtEl = el('cf-kpi-target-pct');
    if (tgtEl) {
      tgtEl.textContent = fmtSignedPct(sim.targetPct, 2);
      tgtEl.className = `mt-1 text-2xl font-extrabold font-mono ${sim.targetPct >= 0 ? 'text-indigo-700' : 'text-rose-700'}`;
    }
    const gap = sim.targetPct - state.actualMonthPct;
    if (el('cf-kpi-gap-sub')) {
      el('cf-kpi-gap-sub').textContent = `Gap from live: ${fmtSignedPct(gap, 2)}`;
    }
    if (el('cf-kpi-final-bal')) el('cf-kpi-final-bal').textContent = fmtMoney(sim.finalBal);
    if (el('cf-kpi-start-sub')) el('cf-kpi-start-sub').textContent = `From ${fmtMoney(sim.startCap)} start`;

    const netEl = el('cf-kpi-net-profit');
    if (netEl) {
      netEl.textContent = fmtSignedMoney(sim.netProfit);
      netEl.className = `mt-1 text-2xl font-extrabold font-mono ${sim.netProfit >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cf-kpi-wl-sub')) el('cf-kpi-wl-sub').textContent = `${sim.winDays} Green · ${sim.lossDays} Red Days`;

    // Preset pill highlights
    document.querySelectorAll('[data-cf-preset]').forEach((btn) => {
      const p = Number(btn.dataset.cfPreset);
      const active = Math.abs(p - sim.targetPct) < 0.001;
      if (active) {
        btn.className = 'px-2 py-0.5 rounded-md border border-indigo-600 bg-indigo-600 font-mono text-[11px] font-bold text-white';
      } else if (p < 0) {
        btn.className = 'px-2 py-0.5 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 font-mono text-[11px] font-bold text-rose-700';
      } else {
        btn.className = 'px-2 py-0.5 rounded-md border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 font-mono text-[11px] font-bold text-emerald-700';
      }
    });

    // Calendar View
    const calEl = el('cf-calendar-grid');
    if (calEl) {
      if (state.viewMode === 'actual') {
        const days = state.actualCalendarDays || [];
        const pad = Math.max(0, Math.min(6, Number(state.actualFirstDow || 1) - 1));
        const blanks = Array.from({ length: pad }, () => '<div class="rounded-lg bg-slate-50/40 min-h-[58px]"></div>').join('');
        const cells = days.map((cd) => {
          const tr = Number(cd.trades || 0);
          const pct = Number(cd.prop_pnl_pct || 0);
          const pnl = Number(cd.pnl || 0);
          let cls = 'bg-slate-50 border-slate-200/80 text-slate-400';
          if (tr > 0) {
            cls = pct > 0
              ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
              : (pct < 0 ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-slate-100 border-slate-300 text-slate-700');
          }
          const ring = cd.is_today ? 'ring-2 ring-indigo-500 ring-offset-1' : '';
          return `
            <div class="rounded-lg border p-1.5 min-h-[58px] flex flex-col justify-between ${cls} ${ring}">
              <div class="flex items-center justify-between text-[9px] font-mono">
                <span class="font-bold">D${cd.day}</span>
                ${tr > 0 ? `<span class="opacity-70">${tr}T</span>` : ''}
              </div>
              <div class="text-[11px] font-extrabold font-mono text-center">${tr > 0 ? fmtSignedPct(pct, 2) : '—'}</div>
              <div class="text-[8.5px] font-mono text-center opacity-80 truncate">${tr > 0 ? fmtSignedMoney(pnl) : ''}</div>
            </div>`;
        }).join('');
        calEl.innerHTML = blanks + (cells || '<div class="col-span-7 py-8 text-center text-xs text-slate-400">Waiting for live month data...</div>');
      } else {
        calEl.innerHTML = sim.rows.map((r) => {
          const isWin = r.dailyPct >= 0;
          const cls = isWin
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
            : 'bg-rose-50 border-rose-200 text-rose-800';
          const ring = r.isClosingDay ? 'ring-2 ring-indigo-500 ring-offset-1' : '';
          return `
            <div class="rounded-lg border p-1.5 min-h-[58px] flex flex-col justify-between ${cls} ${ring}" title="Day ${r.day}: ${fmtSignedPct(r.dailyPct, 4)} (${fmtSignedMoney(r.pnl)}) · Bal ${fmtMoney(r.balance)}">
              <div class="flex items-center justify-between text-[9px] font-mono">
                <span class="font-bold">Day ${r.day}</span>
              </div>
              <div class="text-[11px] font-extrabold font-mono text-center">${fmtSignedPct(r.dailyPct, r.isClosingDay ? 4 : 2)}</div>
              <div class="text-[8.5px] font-mono text-center opacity-80 truncate">${fmtSignedMoney(r.pnl)}</div>
            </div>`;
        }).join('');
      }
    }

    // Table View
    const tbody = el('cf-table-tbody');
    if (tbody) {
      tbody.innerHTML = sim.rows.map((r) => {
        const cls = r.dailyPct >= 0 ? 'text-emerald-700' : 'text-rose-700';
        const rowBg = r.isClosingDay ? 'bg-indigo-50/70 font-bold' : '';
        return `
          <tr class="${rowBg}">
            <td class="px-3 py-2 text-slate-700 font-semibold">${r.day}</td>
            <td class="px-3 py-2 text-right font-bold ${cls}">${fmtSignedPct(r.dailyPct, r.isClosingDay ? 4 : 2)}</td>
            <td class="px-3 py-2 text-right ${cls}">${fmtSignedMoney(r.pnl)}</td>
            <td class="px-3 py-2 text-right text-slate-900 font-semibold">${fmtMoney(r.balance)}</td>
          </tr>`;
      }).join('');
    }
    if (el('cf-table-sub')) {
      el('cf-table-sub').textContent = `${sim.rows.length}-day ${state.compounding ? 'compounded' : 'simple'} path to ${fmtSignedPct(sim.targetPct, 2)}`;
    }
  }

  function bindEvents() {
    const numEl = document.getElementById('cf-target-num');
    const rngEl = document.getElementById('cf-target-range');
    const capEl = document.getElementById('cf-start-cap');
    const daysEl = document.getElementById('cf-days');
    const compEl = document.getElementById('cf-compounding');

    const syncTarget = (val) => {
      const clamped = Math.max(-10, Math.min(10, Number(val || 0)));
      state.targetPct = clamped;
      if (numEl) numEl.value = clamped;
      if (rngEl) rngEl.value = clamped;
      render();
    };

    if (numEl) numEl.addEventListener('input', (e) => syncTarget(e.target.value));
    if (rngEl) rngEl.addEventListener('input', (e) => syncTarget(e.target.value));
    if (capEl) capEl.addEventListener('input', (e) => { state.startCap = Math.max(1, Number(e.target.value || 100000)); render(); });
    if (daysEl) daysEl.addEventListener('input', (e) => { state.days = Math.max(5, Math.min(31, Number(e.target.value || 30))); render(); });
    if (compEl) compEl.addEventListener('change', (e) => { state.compounding = Boolean(e.target.checked); render(); });

    document.querySelectorAll('[data-cf-preset]').forEach((btn) => {
      btn.addEventListener('click', () => syncTarget(btn.dataset.cfPreset));
    });

    const regenBtn = document.getElementById('cf-btn-regen');
    if (regenBtn) regenBtn.addEventListener('click', () => { state.seed += 1; render(); });

    const useLiveBtn = document.getElementById('cf-btn-use-live');
    if (useLiveBtn) {
      useLiveBtn.addEventListener('click', () => {
        if (state.liveBalance && state.liveBalance > 0) {
          state.startCap = Math.round(state.liveBalance * 100) / 100;
          if (capEl) capEl.value = state.startCap;
          render();
        }
      });
    }

    const vSim = document.getElementById('cf-view-sim');
    const vAct = document.getElementById('cf-view-actual');
    const setMode = (m) => {
      state.viewMode = m;
      if (vSim) vSim.className = m === 'sim' ? 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs' : 'px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-slate-900';
      if (vAct) vAct.className = m === 'actual' ? 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs' : 'px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-slate-900';
      render();
    };
    if (vSim) vSim.addEventListener('click', () => setMode('sim'));
    if (vAct) vAct.addEventListener('click', () => setMode('actual'));
  }

  function onCapitalData(data) {
    if (!data) return;
    const acc = data.account || data.mt5_account || {};
    const bal = Number(acc.balance_usd || acc.balance || data.live_balance_usd || 0);
    if (bal > 0) {
      state.liveBalance = bal;
      const note = document.getElementById('cf-live-bal-note');
      if (note) note.textContent = `Live Account: ${fmtMoney(bal)}`;
    }
    const pt = data.pnl_timeline || data.pnl_tracker || {};
    const hero = pt.current_month_hero || pt.hero || {};
    const days = Array.isArray(pt.calendar_days) ? pt.calendar_days : [];
    state.actualCalendarDays = days;
    state.actualFirstDow = Number(hero.first_day_dow || 1);

    let pctSum = 0;
    let activeCnt = 0;
    days.forEach((d) => {
      if (Number(d.trades || 0) > 0) {
        pctSum += Number(d.prop_pnl_pct || 0);
        activeCnt++;
      }
    });
    const moPct = hero.prop_pnl_pct !== undefined ? Number(hero.prop_pnl_pct) : pctSum;
    state.actualMonthPct = Number.isFinite(moPct) ? moPct : pctSum;
    state.actualActiveDays = activeCnt;
    state.actualDailyAvgPct = activeCnt > 0 ? (state.actualMonthPct / activeCnt) : 0;
    render();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => { bindEvents(); render(); });
  } else {
    bindEvents();
    render();
  }

  window.CapitalForecastUI = { onCapitalData, render };
})();
