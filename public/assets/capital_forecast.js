(function () {
  'use strict';

  const state = { rawData: null };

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

  function fmtSignedPct(v, decimals = 2) {
    const n = Number(v || 0);
    return `${n >= 0 ? '+' : ''}${n.toFixed(decimals)}%`;
  }

  function calcPct(usd, base) {
    const b = Number(base || 0);
    return b > 0 ? (Number(usd || 0) / b) * 100 : 0;
  }

  function pctToGaugePos(pct) {
    const clamped = Math.max(-10, Math.min(10, Number(pct || 0)));
    return ((clamped + 10) / 20) * 100;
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
    const calDays = Array.isArray(pt.calendar_days) ? pt.calendar_days : [];
    const monthlyRows = Array.isArray(pt.monthly_rows)
      ? pt.monthly_rows
      : (Array.isArray(pt.monthly) ? pt.monthly : []);

    if (el('cf-hero-title')) el('cf-hero-title').textContent = `PnL % & Threshold Meter — ${hero.month_label || 'Current Month'}`;
    if (el('cf-cal-title')) el('cf-cal-title').textContent = `${hero.month_label || 'Current Month'} Daily % Calendar`;
    if (el('cf-notional-pill')) el('cf-notional-pill').textContent = `Notional: ${fmtMoney(notionalSize)}`;

    const curRealizedUsd = Number(hero.realized_pnl || 0);
    const curMonthPct = Number(hero.prop_pnl_pct ?? calcPct(curRealizedUsd, notionalSize));

    let activeDays = 0;
    let greenSum = 0, greenCnt = 0;
    let redSum = 0, redCnt = 0;
    let bestDay = null, worstDay = null;

    calDays.forEach((cd) => {
      if (Number(cd.trades || 0) > 0) {
        activeDays++;
        const dayPct = Number(cd.prop_pnl_pct ?? calcPct(cd.pnl, notionalSize));
        if (dayPct > 0) { greenSum += dayPct; greenCnt++; }
        else if (dayPct < 0) { redSum += dayPct; redCnt++; }
        if (!bestDay || dayPct > bestDay.pct) bestDay = { day: cd.day, pct: dayPct };
        if (!worstDay || dayPct < worstDay.pct) worstDay = { day: cd.day, pct: dayPct };
      }
    });

    const dailyAvgPct = activeDays > 0 ? (curMonthPct / activeDays) : 0;
    const dailyAvgUsd = activeDays > 0 ? (curRealizedUsd / activeDays) : 0;
    const avgGreenPct = greenCnt > 0 ? (greenSum / greenCnt) : 0;
    const avgRedPct = redCnt > 0 ? (redSum / redCnt) : 0;

    let histPctSum = 0, histUsdSum = 0, histCnt = 0;
    monthlyRows.forEach((mr) => {
      if (Number(mr.trades || 0) > 0 || Math.abs(Number(mr.realized_pnl || 0)) > 0) {
        const rUsd = Number(mr.realized_pnl || 0);
        const mPct = Number(mr.prop_pnl_pct ?? calcPct(rUsd, notionalSize));
        histPctSum += mPct;
        histUsdSum += rUsd;
        histCnt++;
      }
    });
    const histAvgUsd = histCnt > 0 ? (histUsdSum / histCnt) : curRealizedUsd;
    const histAvgPct = histCnt > 0
      ? (notionalSize > 0 ? calcPct(histAvgUsd, notionalSize) : (histPctSum / histCnt))
      : curMonthPct;

    // Single -10% to +10% Threshold Meter (Current Month Return %)
    if (el('cf-gauge-avg-val')) {
      el('cf-gauge-avg-val').textContent = fmtSignedPct(curMonthPct);
      el('cf-gauge-avg-val').className = `text-2xl font-extrabold font-mono tabular-nums ${curMonthPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cf-gauge-avg-sub')) {
      el('cf-gauge-avg-sub').textContent = `${hero.month_label || 'Current Month'} · ${fmtSignedMoney(curRealizedUsd)} realized · ${activeDays} active day(s) · Notional ${fmtMoney(notionalSize)}`;
    }
    if (el('cf-gauge-avg-pin')) el('cf-gauge-avg-pin').style.left = `${pctToGaugePos(curMonthPct)}%`;

    // 4 Real KPI Cards
    if (el('cf-kpi-actual-pct')) {
      el('cf-kpi-actual-pct').textContent = fmtSignedPct(curMonthPct);
      el('cf-kpi-actual-pct').className = `mt-1 text-2xl font-extrabold font-mono tabular-nums ${curMonthPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cf-kpi-actual-sub')) el('cf-kpi-actual-sub').textContent = `${fmtSignedMoney(curRealizedUsd)} realized · ${activeDays} active days`;

    if (el('cf-kpi-daily-avg')) {
      el('cf-kpi-daily-avg').textContent = fmtSignedPct(dailyAvgPct);
      el('cf-kpi-daily-avg').className = `mt-1 text-2xl font-extrabold font-mono tabular-nums ${dailyAvgPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cf-kpi-daily-usd-sub')) el('cf-kpi-daily-usd-sub').textContent = `${fmtSignedMoney(dailyAvgUsd)} / active day`;

    if (el('cf-kpi-winloss-pct')) {
      el('cf-kpi-winloss-pct').innerHTML = `<span class="text-emerald-700">${fmtSignedPct(avgGreenPct)}</span> / <span class="text-rose-700">${fmtSignedPct(avgRedPct)}</span>`;
    }
    if (el('cf-kpi-winloss-sub')) el('cf-kpi-winloss-sub').textContent = `${greenCnt} Green · ${redCnt} Red Days`;

    if (el('cf-kpi-hist-avg')) {
      el('cf-kpi-hist-avg').textContent = fmtSignedPct(histAvgPct);
      el('cf-kpi-hist-avg').className = `mt-1 text-2xl font-extrabold font-mono tabular-nums ${histAvgPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cf-kpi-hist-sub')) el('cf-kpi-hist-sub').textContent = `${fmtSignedMoney(histAvgUsd)} / month avg`;

    if (el('cf-cal-extremes')) {
      el('cf-cal-extremes').textContent = `Best: ${bestDay ? `D${bestDay.day} (${fmtSignedPct(bestDay.pct)})` : '—'} · Worst: ${worstDay ? `D${worstDay.day} (${fmtSignedPct(worstDay.pct)})` : '—'}`;
    }

    const calEl = el('cf-calendar-grid');
    if (calEl) {
      const pad = Math.max(0, Math.min(6, Number(hero.first_day_dow || 1) - 1));
      const blanks = Array.from({ length: pad }, () => '<div class="rounded-lg bg-slate-50/40 min-h-[54px]"></div>').join('');
      const cells = calDays.map((cd) => {
        const tr = Number(cd.trades || 0);
        const pnl = Number(cd.pnl || 0);
        const dayPct = Number(cd.prop_pnl_pct ?? calcPct(pnl, notionalSize));
        let cls = 'bg-slate-50 border-slate-200/80 text-slate-400';
        if (tr > 0) {
          cls = dayPct > 0
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
            : (dayPct < 0 ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-slate-100 border-slate-300 text-slate-700');
        } else if (cd.is_future) {
          cls = 'bg-slate-50/40 border-slate-100 text-slate-300';
        }
        const ring = cd.is_today ? 'ring-2 ring-indigo-500 ring-offset-1' : '';
        return `
          <div class="rounded-lg border p-1.5 min-h-[54px] flex flex-col justify-between ${cls} ${ring}" title="${esc(cd.date)}: ${fmtSignedPct(dayPct)} (${fmtSignedMoney(pnl)}) · ${tr} trades">
            <div class="flex items-center justify-between text-[9px] font-mono">
              <span class="font-bold">${cd.day}</span>
              ${tr > 0 ? `<span class="opacity-70">${tr}T</span>` : ''}
            </div>
            <div class="text-[11px] font-extrabold font-mono text-center">${tr > 0 ? fmtSignedPct(dayPct) : '—'}</div>
            <div class="text-[8.5px] font-mono text-center opacity-80 truncate">${tr > 0 ? fmtSignedMoney(pnl) : ''}</div>
          </div>`;
      }).join('');
      calEl.innerHTML = blanks + cells;
    }

    const tbody = el('cf-hist-tbody');
    if (tbody) {
      if (!monthlyRows.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-8 text-center text-slate-400">No monthly history recorded yet.</td></tr>';
      } else {
        tbody.innerHTML = monthlyRows.map((mr) => {
          const rUsd = Number(mr.realized_pnl || 0);
          const mPct = Number(mr.prop_pnl_pct ?? calcPct(rUsd, notionalSize));
          const db = Array.isArray(mr.daily_breakdown) ? mr.daily_breakdown : [];
          const mActive = db.filter((x) => Number(x.trades || 0) > 0).length || (Number(mr.trades || 0) > 0 ? 1 : 0);
          const mDailyAvg = mActive > 0 ? (mPct / mActive) : 0;
          const pctCls = mPct >= 0 ? 'text-emerald-700' : 'text-rose-700';
          return `
            <tr>
              <td class="px-3 py-2 font-semibold text-slate-800">${esc(mr.label || mr.key)}</td>
              <td class="px-3 py-2 text-right text-slate-600">${Number(mr.trades || 0)}</td>
              <td class="px-3 py-2 text-right ${pctCls}">${fmtSignedMoney(rUsd)}</td>
              <td class="px-3 py-2 text-right font-bold ${pctCls}">${fmtSignedPct(mPct)}</td>
              <td class="px-3 py-2 text-right ${mDailyAvg >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtSignedPct(mDailyAvg)}</td>
            </tr>`;
        }).join('');
      }
    }
    if (el('cf-hist-summary')) {
      el('cf-hist-summary').textContent = `Monthly Avg: ${fmtSignedPct(histAvgPct)} · Daily Avg: ${fmtSignedPct(dailyAvgPct)}`;
    }
  }

  function onCapitalData(data) {
    state.rawData = data;
    render();
  }

  window.CapitalForecastUI = { onCapitalData, render };
})();
