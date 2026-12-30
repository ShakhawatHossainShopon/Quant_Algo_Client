(function () {
  'use strict';

  const MONTH_NAMES = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const state = {
    rawData: null,
    selectedYear: '',
  };

  function esc(s) {
    return String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function fmtMoney(v) {
    const n = Number(v || 0);
    return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function fmtSignedMoney(v) {
    const n = Number(v || 0);
    return `${n >= 0 ? '+' : '-'}$${Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function fmtSignedPct(v) {
    const n = Number(v || 0);
    return `${n >= 0 ? '+' : ''}${n.toFixed(2)}%`;
  }

  function calcPct(usd, base) {
    const b = Number(base || 0);
    return b > 0 ? (Number(usd || 0) / b) * 100 : 0;
  }

  function pctToYearlyGauge(pct) {
    const clamped = Math.max(-100, Math.min(100, Number(pct || 0)));
    return ((clamped + 100) / 200) * 100;
  }

  function render() {
    const d = state.rawData;
    if (!d) return;
    const el = (id) => document.getElementById(id);

    const acc = d.account || d.mt5_account || {};
    const mt5Bal = Number(d.mt5_balance_usd ?? acc.balance_usd ?? acc.balance ?? d.live_balance_usd ?? 0);
    const hyp = d.prop_hypothesis || {};
    const notionalSize = Number(hyp.virtual_account_size || hyp.notional_account_size || mt5Bal || 0);

    const pt = d.pnl_timeline || {};
    const hero = pt.current_month_hero || {};
    const monthlyRows = Array.isArray(pt.monthly_rows)
      ? pt.monthly_rows
      : (Array.isArray(pt.monthly) ? pt.monthly : []);
    const yearlyRows = Array.isArray(pt.yearly_rows)
      ? pt.yearly_rows
      : (Array.isArray(pt.yearly) ? pt.yearly : []);

    // Map YYYY-MM -> monthlyRow (and ensure current_month_hero is always included)
    const byMonthKey = {};
    monthlyRows.forEach((mr) => {
      if (mr.key) byMonthKey[String(mr.key)] = mr;
    });
    if (hero.month_key && !byMonthKey[String(hero.month_key)]) {
      byMonthKey[String(hero.month_key)] = {
        key: hero.month_key,
        trades: hero.trades || 0,
        realized_pnl: hero.realized_pnl || 0,
        win_rate_pct: hero.win_rate_pct || 0,
        prop_pnl_pct: hero.prop_pnl_pct,
      };
    }

    // Build available years from actual server data first
    const yearsSet = new Set();
    if (hero.month_key && /^\d{4}/.test(String(hero.month_key))) {
      yearsSet.add(String(hero.month_key).slice(0, 4));
    }
    Object.keys(byMonthKey).forEach((mk) => {
      const y = mk.slice(0, 4);
      if (/^\d{4}$/.test(y)) yearsSet.add(y);
    });
    yearlyRows.forEach((yr) => {
      const y = String(yr.key || '').slice(0, 4);
      if (/^\d{4}$/.test(y)) yearsSet.add(y);
    });
    if (yearsSet.size === 0) yearsSet.add(String(new Date().getFullYear()));
    const yearsList = Array.from(yearsSet).sort((a, b) => b.localeCompare(a));
    if (!state.selectedYear || !yearsList.includes(state.selectedYear)) {
      state.selectedYear = yearsList[0];
    }

    const yrSel = el('cy-year-select');
    if (yrSel) {
      yrSel.innerHTML = yearsList.map((y) => `<option value="${esc(y)}" ${y === state.selectedYear ? 'selected' : ''}>${esc(y)}</option>`).join('');
    }

    if (el('cy-notional-pill')) el('cy-notional-pill').textContent = `Notional: ${fmtMoney(notionalSize)}`;
    if (el('cy-hero-title')) el('cy-hero-title').textContent = `Yearly PnL % — ${state.selectedYear} Big Picture`;
    if (el('cy-grid-title')) el('cy-grid-title').textContent = `${state.selectedYear} · 12-Month Breakdown (Jan – Dec)`;

    let yearUsd = 0;
    let yearTrades = 0;
    let activeMonths = 0;
    let greenSum = 0, greenCnt = 0;
    let redSum = 0, redCnt = 0;
    let bestMo = null, worstMo = null;

    const cardsHtml = MONTH_NAMES.map((mName, idx) => {
      const mNum = String(idx + 1).padStart(2, '0');
      const key = `${state.selectedYear}-${mNum}`;
      const mr = byMonthKey[key] || null;
      const tr = mr ? Number(mr.trades || 0) : 0;
      const rUsd = mr ? Number(mr.realized_pnl || 0) : 0;
      const wr = mr ? Number(mr.win_rate_pct || 0) : 0;
      const mPct = mr ? Number(mr.prop_pnl_pct ?? calcPct(rUsd, notionalSize)) : 0;
      const hasData = mr !== null && (tr > 0 || Math.abs(rUsd) > 0);

      if (hasData) {
        yearUsd += rUsd;
        yearTrades += tr;
        activeMonths++;
        if (mPct > 0) { greenSum += mPct; greenCnt++; }
        else if (mPct < 0) { redSum += mPct; redCnt++; }
        if (!bestMo || mPct > bestMo.pct) bestMo = { label: mName, pct: mPct, usd: rUsd };
        if (!worstMo || mPct < worstMo.pct) worstMo = { label: mName, pct: mPct, usd: rUsd };
      }

      let cls = 'bg-slate-50/70 border-slate-200/80 text-slate-400';
      let pctCls = 'text-slate-400';
      if (hasData) {
        if (mPct > 0) { cls = 'bg-emerald-50/80 border-emerald-200 text-emerald-900'; pctCls = 'text-emerald-700'; }
        else if (mPct < 0) { cls = 'bg-rose-50/80 border-rose-200 text-rose-900'; pctCls = 'text-rose-700'; }
        else { cls = 'bg-slate-100 border-slate-300 text-slate-800'; pctCls = 'text-slate-700'; }
      }

      return `
        <div class="rounded-xl border p-3 flex flex-col justify-between min-h-[104px] ${cls}">
          <div class="flex items-center justify-between text-[11px] font-mono">
            <span class="font-extrabold text-slate-800">${mName} ${state.selectedYear}</span>
            ${hasData ? `<span class="opacity-75">${tr}T · ${wr.toFixed(0)}%</span>` : '<span class="opacity-50">—</span>'}
          </div>
          <div class="my-1.5 text-xl font-extrabold font-mono text-center tabular-nums ${pctCls}">
            ${hasData ? fmtSignedPct(mPct) : '0.00%'}
          </div>
          <div class="text-[11px] font-mono text-center font-semibold opacity-85 truncate">
            ${hasData ? fmtSignedMoney(rUsd) : 'No trades'}
          </div>
        </div>`;
    }).join('');

    if (el('cy-months-grid')) el('cy-months-grid').innerHTML = cardsHtml;

    const yearPct = calcPct(yearUsd, notionalSize);
    const moAvgPct = activeMonths > 0 ? (yearPct / activeMonths) : 0;
    const moAvgUsd = activeMonths > 0 ? (yearUsd / activeMonths) : 0;
    const avgGreen = greenCnt > 0 ? (greenSum / greenCnt) : 0;
    const avgRed = redCnt > 0 ? (redSum / redCnt) : 0;

    // Gauge
    if (el('cy-gauge-val')) {
      el('cy-gauge-val').textContent = fmtSignedPct(yearPct);
      el('cy-gauge-val').className = `text-2xl font-extrabold font-mono tabular-nums ${yearPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cy-gauge-sub')) el('cy-gauge-sub').textContent = `${state.selectedYear}: ${activeMonths} active month(s) · Notional ${fmtMoney(notionalSize)}`;
    if (el('cy-gauge-pin')) el('cy-gauge-pin').style.left = `${pctToYearlyGauge(yearPct)}%`;

    // KPIs
    if (el('cy-kpi-year-pct')) {
      el('cy-kpi-year-pct').textContent = fmtSignedPct(yearPct);
      el('cy-kpi-year-pct').className = `mt-1 text-2xl font-extrabold font-mono tabular-nums ${yearPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cy-kpi-year-sub')) el('cy-kpi-year-sub').textContent = `${fmtSignedMoney(yearUsd)} realized · ${yearTrades} trades`;

    if (el('cy-kpi-mo-avg')) {
      el('cy-kpi-mo-avg').textContent = fmtSignedPct(moAvgPct);
      el('cy-kpi-mo-avg').className = `mt-1 text-2xl font-extrabold font-mono tabular-nums ${moAvgPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cy-kpi-mo-usd-sub')) el('cy-kpi-mo-usd-sub').textContent = `${fmtSignedMoney(moAvgUsd)} / active month`;

    if (el('cy-kpi-wl-pct')) {
      el('cy-kpi-wl-pct').innerHTML = `<span class="text-emerald-700">${fmtSignedPct(avgGreen)}</span> / <span class="text-rose-700">${fmtSignedPct(avgRed)}</span>`;
    }
    if (el('cy-kpi-wl-sub')) el('cy-kpi-wl-sub').textContent = `${greenCnt} Green · ${redCnt} Red Months`;

    if (el('cy-kpi-best')) el('cy-kpi-best').textContent = bestMo ? `Best: ${bestMo.label} (${fmtSignedPct(bestMo.pct)})` : 'Best: —';
    if (el('cy-kpi-worst')) el('cy-kpi-worst').textContent = worstMo ? `Worst: ${worstMo.label} (${fmtSignedPct(worstMo.pct)})` : 'Worst: —';

    // Yearly Summary Table
    const tbody = el('cy-years-tbody');
    if (tbody) {
      if (!yearlyRows.length) {
        tbody.innerHTML = '<tr><td colspan="4" class="px-3 py-8 text-center text-slate-400">No yearly data yet.</td></tr>';
      } else {
        tbody.innerHTML = yearlyRows.map((yr) => {
          const rUsd = Number(yr.realized_pnl || 0);
          const yPct = Number(yr.prop_pnl_pct ?? calcPct(rUsd, notionalSize));
          const cls = yPct >= 0 ? 'text-emerald-700' : 'text-rose-700';
          return `
            <tr>
              <td class="px-3 py-2 font-bold text-slate-800">${esc(yr.label || yr.key)}</td>
              <td class="px-3 py-2 text-right text-slate-600">${Number(yr.trades || 0)}</td>
              <td class="px-3 py-2 text-right ${cls}">${fmtSignedMoney(rUsd)}</td>
              <td class="px-3 py-2 text-right font-bold ${cls}">${fmtSignedPct(yPct)}</td>
            </tr>`;
        }).join('');
      }
    }
  }

  function bindEvents() {
    const yrSel = document.getElementById('cy-year-select');
    if (yrSel) yrSel.addEventListener('change', (e) => { state.selectedYear = e.target.value; render(); });
  }

  function onCapitalData(data) {
    state.rawData = data;
    render();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => { bindEvents(); render(); });
  } else {
    bindEvents();
    render();
  }

  window.CapitalYearlyUI = { onCapitalData, render };
})();
