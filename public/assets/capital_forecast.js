(function () {
  'use strict';

  const STORAGE_KEY = 'quant_capital_forecast_basis_v1';
  const state = {
    basis: 'scaled', // 'scaled' (Notional Account Size) | 'roi' (Live MT5 Balance)
    rawData: null,
  };

  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved === 'roi' || saved === 'scaled') state.basis = saved;
  } catch (_) {}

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

  // Maps a percentage in [-10, +10] to [0%, 100%] on the threshold bar
  function pctToGaugePos(pct) {
    const clamped = Math.max(-10, Math.min(10, Number(pct || 0)));
    return ((clamped + 10) / 20) * 100;
  }

  function render() {
    const el = (id) => document.getElementById(id);
    const bScaled = el('cf-basis-scaled');
    const bRoi = el('cf-basis-roi');
    if (bScaled) bScaled.className = state.basis === 'scaled' ? 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white' : 'px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-indigo-700';
    if (bRoi) bRoi.className = state.basis === 'roi' ? 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white' : 'px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-indigo-700';

    const d = state.rawData;
    if (!d) return;

    const acc = d.account || d.mt5_account || {};
    const mt5Bal = Number(d.mt5_balance_usd ?? acc.balance_usd ?? acc.balance ?? d.live_balance_usd ?? 0);
    const hyp = d.prop_hypothesis || {};
    const notionalSize = Number(hyp.virtual_account_size || hyp.notional_account_size || mt5Bal || 0);
    const baseCap = state.basis === 'scaled' && notionalSize > 0 ? notionalSize : mt5Bal;

    const pt = d.pnl_timeline || {};
    const hero = pt.current_month_hero || {};
    const calDays = Array.isArray(pt.calendar_days) ? pt.calendar_days : [];
    const monthlyRows = Array.isArray(pt.monthly) ? pt.monthly : [];

    if (el('cf-hero-title')) el('cf-hero-title').textContent = `PnL % & Threshold Meter — ${hero.month_label || 'Current Month'}`;
    if (el('cf-cal-title')) el('cf-cal-title').textContent = `${hero.month_label || 'Current Month'} Daily % Calendar`;
    if (el('cf-base-sub')) {
      el('cf-base-sub').textContent = state.basis === 'scaled'
        ? `Notional Base: ${fmtMoney(notionalSize)} (MT5: ${fmtMoney(mt5Bal)})`
        : `MT5 Balance Base: ${fmtMoney(mt5Bal)} (Notional: ${fmtMoney(notionalSize)})`;
    }

    const curRealizedUsd = Number(hero.realized_pnl || 0);
    const curMonthPct = state.basis === 'scaled'
      ? Number(hero.prop_pnl_pct ?? calcPct(curRealizedUsd, baseCap))
      : calcPct(curRealizedUsd, baseCap);

    let activeDays = 0;
    let greenSum = 0, greenCnt = 0;
    let redSum = 0, redCnt = 0;
    let bestDay = null, worstDay = null;

    calDays.forEach((cd) => {
      if (Number(cd.trades || 0) > 0) {
        activeDays++;
        const dayPct = state.basis === 'scaled'
          ? Number(cd.prop_pnl_pct ?? calcPct(cd.pnl, baseCap))
          : calcPct(cd.pnl, baseCap);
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

    // Historical monthly averages across real months
    let histPctSum = 0, histUsdSum = 0, histCnt = 0;
    monthlyRows.forEach((mr) => {
      if (Number(mr.trades || 0) > 0 || Math.abs(Number(mr.realized_pnl || 0)) > 0) {
        const rUsd = Number(mr.realized_pnl || 0);
        const mPct = state.basis === 'scaled'
          ? Number(mr.prop_pnl_pct ?? calcPct(rUsd, baseCap))
          : calcPct(rUsd, baseCap);
        histPctSum += mPct;
        histUsdSum += rUsd;
        histCnt++;
      }
    });
    const histAvgPct = histCnt > 0 ? (histPctSum / histCnt) : curMonthPct;
    const histAvgUsd = histCnt > 0 ? (histUsdSum / histCnt) : curRealizedUsd;

    // Update -10% to +10% Threshold Meters
    if (el('cf-gauge-cur-val')) {
      el('cf-gauge-cur-val').textContent = fmtSignedPct(curMonthPct);
      el('cf-gauge-cur-val').className = `text-xl font-extrabold font-mono tabular-nums ${curMonthPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cf-gauge-cur-pin')) el('cf-gauge-cur-pin').style.left = `${pctToGaugePos(curMonthPct)}%`;

    if (el('cf-gauge-avg-val')) {
      el('cf-gauge-avg-val').textContent = fmtSignedPct(histAvgPct);
      el('cf-gauge-avg-val').className = `text-xl font-extrabold font-mono tabular-nums ${histAvgPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cf-gauge-avg-sub')) el('cf-gauge-avg-sub').textContent = `Across ${histCnt || 1} real month(s)`;
    if (el('cf-gauge-avg-pin')) el('cf-gauge-avg-pin').style.left = `${pctToGaugePos(histAvgPct)}%`;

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

    // Calendar Extremes & Real Grid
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
        const dayPct = state.basis === 'scaled'
          ? Number(cd.prop_pnl_pct ?? calcPct(pnl, baseCap))
          : calcPct(pnl, baseCap);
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

    // Monthly History & Averages Table
    const tbody = el('cf-hist-tbody');
    if (tbody) {
      if (!monthlyRows.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-8 text-center text-slate-400">No monthly history recorded yet.</td></tr>';
      } else {
        tbody.innerHTML = monthlyRows.map((mr) => {
          const rUsd = Number(mr.realized_pnl || 0);
          const mPct = state.basis === 'scaled'
            ? Number(mr.prop_pnl_pct ?? calcPct(rUsd, baseCap))
            : calcPct(rUsd, baseCap);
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

  function bindEvents() {
    const bScaled = document.getElementById('cf-basis-scaled');
    const bRoi = document.getElementById('cf-basis-roi');
    if (bScaled) bScaled.addEventListener('click', () => { state.basis = 'scaled'; try { localStorage.setItem(STORAGE_KEY, 'scaled'); } catch (_) {} render(); });
    if (bRoi) bRoi.addEventListener('click', () => { state.basis = 'roi'; try { localStorage.setItem(STORAGE_KEY, 'roi'); } catch (_) {} render(); });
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

  window.CapitalForecastUI = { onCapitalData, render };
})();
