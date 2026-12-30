(function () {
  'use strict';

  const state = {
    rawData: null,
    selectedWeek: '',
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

  function fmtSignedPct(v, decimals = 2) {
    const n = Number(v || 0);
    return `${n >= 0 ? '+' : ''}${n.toFixed(decimals)}%`;
  }

  function calcPct(usd, base) {
    const b = Number(base || 0);
    return b > 0 ? (Number(usd || 0) / b) * 100 : 0;
  }

  function pctToWeeklyGauge(pct) {
    const clamped = Math.max(-5, Math.min(5, Number(pct || 0)));
    return ((clamped + 5) / 10) * 100;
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
    const weeklyRows = Array.isArray(pt.weekly_rows)
      ? pt.weekly_rows
      : (Array.isArray(pt.weekly) ? pt.weekly : []);
    const curWeekKey = String(pt.current_week_key || (weeklyRows[0] && weeklyRows[0].key) || '');
    const fallbackWeekDays = Array.isArray(pt.current_week_days) ? pt.current_week_days : [];

    // Ensure current week always exists in selector
    const rows = weeklyRows.length
      ? weeklyRows
      : (pt.periods && pt.periods.this_week
          ? [{
              key: curWeekKey || 'current',
              label: pt.periods.this_week.label || 'Current Week',
              week_range: pt.periods.this_week.label || 'Current Week',
              is_current_week: true,
              trades: pt.periods.this_week.trades || 0,
              realized_pnl: pt.periods.this_week.realized_pnl || 0,
              win_rate_pct: pt.periods.this_week.win_rate_pct || 0,
              prop_pnl_pct: pt.periods.this_week.prop_pnl_pct,
              week_days: fallbackWeekDays,
            }]
          : []);

    if (!state.selectedWeek || !rows.some((r) => String(r.key) === state.selectedWeek)) {
      state.selectedWeek = (rows[0] && String(rows[0].key)) || curWeekKey;
    }

    const selRow = rows.find((r) => String(r.key) === state.selectedWeek) || rows[0] || null;
    const weekDays = (selRow && Array.isArray(selRow.week_days) && selRow.week_days.length)
      ? selRow.week_days
      : fallbackWeekDays;

    const wkSel = el('cw-week-select');
    if (wkSel) {
      wkSel.innerHTML = rows.map((r) => {
        const k = String(r.key || '');
        const tag = r.is_current_week ? ' (Current)' : '';
        const text = `${r.week_range || r.label || k}${tag}`;
        return `<option value="${esc(k)}" ${k === state.selectedWeek ? 'selected' : ''}>${esc(text)}</option>`;
      }).join('');
    }

    const weekTitleLbl = selRow
      ? `${selRow.week_range || selRow.label || selRow.key}${selRow.is_current_week ? ' · Current Week' : ''}`
      : 'Current Week';

    if (el('cw-notional-pill')) el('cw-notional-pill').textContent = `Notional: ${fmtMoney(notionalSize)}`;
    if (el('cw-hero-title')) el('cw-hero-title').textContent = `Weekly PnL % — ${weekTitleLbl}`;
    if (el('cw-grid-title')) el('cw-grid-title').textContent = `${selRow ? (selRow.week_range || selRow.key) : 'Current Week'} · Daily Breakdown (Mon – Sun)`;

    const selRealizedUsd = selRow ? Number(selRow.realized_pnl || 0) : 0;
    const selWeekPct = selRow ? Number(selRow.prop_pnl_pct ?? calcPct(selRealizedUsd, notionalSize)) : 0;
    const selTrades = selRow ? Number(selRow.trades || 0) : 0;

    let activeDays = 0;
    let greenSum = 0, greenCnt = 0;
    let redSum = 0, redCnt = 0;
    let bestDay = null, worstDay = null;

    const cardsHtml = weekDays.map((wd) => {
      const tr = Number(wd.trades || 0);
      const pnl = Number(wd.pnl || 0);
      const wr = Number(wd.win_rate_pct || 0);
      const dayPct = Number(wd.prop_pnl_pct ?? calcPct(pnl, notionalSize));
      const hasData = tr > 0 || Math.abs(pnl) > 0;

      if (hasData) {
        activeDays++;
        if (dayPct > 0) { greenSum += dayPct; greenCnt++; }
        else if (dayPct < 0) { redSum += dayPct; redCnt++; }
        if (!bestDay || dayPct > bestDay.pct) bestDay = { label: `${wd.day_name} ${wd.day}`, pct: dayPct };
        if (!worstDay || dayPct < worstDay.pct) worstDay = { label: `${wd.day_name} ${wd.day}`, pct: dayPct };
      }

      let cls = 'bg-slate-50/70 border-slate-200/80 text-slate-400';
      let pctCls = 'text-slate-400';
      if (hasData) {
        if (dayPct > 0) { cls = 'bg-emerald-50/80 border-emerald-200 text-emerald-900'; pctCls = 'text-emerald-700'; }
        else if (dayPct < 0) { cls = 'bg-rose-50/80 border-rose-200 text-rose-900'; pctCls = 'text-rose-700'; }
        else { cls = 'bg-slate-100 border-slate-300 text-slate-800'; pctCls = 'text-slate-700'; }
      } else if (wd.is_future) {
        cls = 'bg-slate-50/40 border-slate-100 text-slate-300';
      }
      const ring = wd.is_today ? 'ring-2 ring-indigo-500 ring-offset-1' : '';
      const subText = hasData
        ? fmtSignedMoney(pnl)
        : (wd.is_future ? 'Upcoming' : 'No trades');

      return `
        <div class="rounded-xl border p-3 flex flex-col justify-between min-h-[104px] ${cls} ${ring}" title="${esc(wd.date)}: ${fmtSignedPct(dayPct)} (${fmtSignedMoney(pnl)}) · ${tr} trades">
          <div class="flex items-center justify-between text-[11px] font-mono">
            <span class="font-extrabold text-slate-800">${esc(wd.day_name)} <span class="font-semibold text-slate-500">${wd.day} ${esc(wd.month_short || '')}</span></span>
            ${hasData ? `<span class="opacity-75">${tr}T · ${wr.toFixed(0)}%</span>` : '<span class="opacity-50">—</span>'}
          </div>
          <div class="my-1.5 text-xl font-extrabold font-mono text-center tabular-nums ${pctCls}">
            ${hasData ? fmtSignedPct(dayPct) : '0.00%'}
          </div>
          <div class="text-[11px] font-mono text-center font-semibold opacity-85 truncate">
            ${subText}
          </div>
        </div>`;
    }).join('');

    if (el('cw-days-grid')) {
      el('cw-days-grid').innerHTML = cardsHtml || '<div class="col-span-full py-8 text-center text-xs text-slate-400 font-mono">No weekly data available yet.</div>';
    }

    const dailyAvgPct = activeDays > 0 ? (selWeekPct / activeDays) : 0;
    const dailyAvgUsd = activeDays > 0 ? (selRealizedUsd / activeDays) : 0;
    const avgGreenPct = greenCnt > 0 ? (greenSum / greenCnt) : 0;
    const avgRedPct = redCnt > 0 ? (redSum / redCnt) : 0;

    // Historical Weekly Average across all active weeks
    let histPctSum = 0, histUsdSum = 0, histCnt = 0;
    let bestWk = null, worstWk = null;
    rows.forEach((wr) => {
      const tr = Number(wr.trades || 0);
      const rUsd = Number(wr.realized_pnl || 0);
      if (tr > 0 || Math.abs(rUsd) > 0) {
        const wPct = Number(wr.prop_pnl_pct ?? calcPct(rUsd, notionalSize));
        histPctSum += wPct;
        histUsdSum += rUsd;
        histCnt++;
        if (!bestWk || wPct > bestWk.pct) bestWk = { label: wr.week_range || wr.key, pct: wPct };
        if (!worstWk || wPct < worstWk.pct) worstWk = { label: wr.week_range || wr.key, pct: wPct };
      }
    });
    const histAvgPct = histCnt > 0 ? (histPctSum / histCnt) : selWeekPct;
    const histAvgUsd = histCnt > 0 ? (histUsdSum / histCnt) : selRealizedUsd;

    // Gauge (-5% to +5%)
    if (el('cw-gauge-val')) {
      el('cw-gauge-val').textContent = fmtSignedPct(selWeekPct);
      el('cw-gauge-val').className = `text-2xl font-extrabold font-mono tabular-nums ${selWeekPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cw-gauge-sub')) {
      el('cw-gauge-sub').textContent = `${selRow ? (selRow.week_range || selRow.key) : 'This Week'}: ${activeDays} active day(s) · Weekly Avg: ${fmtSignedPct(histAvgPct)} (${histCnt || 1} wk)`;
    }
    if (el('cw-gauge-pin')) el('cw-gauge-pin').style.left = `${pctToWeeklyGauge(selWeekPct)}%`;

    // KPI Cards
    if (el('cw-kpi-week-pct')) {
      el('cw-kpi-week-pct').textContent = fmtSignedPct(selWeekPct);
      el('cw-kpi-week-pct').className = `mt-1 text-2xl font-extrabold font-mono tabular-nums ${selWeekPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cw-kpi-week-sub')) {
      el('cw-kpi-week-sub').textContent = `${fmtSignedMoney(selRealizedUsd)} realized · ${activeDays} active day(s) · ${selTrades}T`;
    }

    if (el('cw-kpi-daily-avg')) {
      el('cw-kpi-daily-avg').textContent = fmtSignedPct(dailyAvgPct);
      el('cw-kpi-daily-avg').className = `mt-1 text-2xl font-extrabold font-mono tabular-nums ${dailyAvgPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cw-kpi-daily-usd-sub')) el('cw-kpi-daily-usd-sub').textContent = `${fmtSignedMoney(dailyAvgUsd)} / active day`;

    if (el('cw-kpi-wl-pct')) {
      el('cw-kpi-wl-pct').innerHTML = `<span class="text-emerald-700">${fmtSignedPct(avgGreenPct)}</span> / <span class="text-rose-700">${fmtSignedPct(avgRedPct)}</span>`;
    }
    if (el('cw-kpi-wl-sub')) el('cw-kpi-wl-sub').textContent = `${greenCnt} Green · ${redCnt} Red Days`;

    if (el('cw-kpi-hist-avg')) {
      el('cw-kpi-hist-avg').textContent = fmtSignedPct(histAvgPct);
      el('cw-kpi-hist-avg').className = `mt-1 text-2xl font-extrabold font-mono tabular-nums ${histAvgPct >= 0 ? 'text-emerald-700' : 'text-rose-700'}`;
    }
    if (el('cw-kpi-hist-sub')) {
      el('cw-kpi-hist-sub').textContent = `${fmtSignedMoney(histAvgUsd)} / week avg (${histCnt || 1} active wk)`;
    }

    if (el('cw-week-extremes')) {
      el('cw-week-extremes').textContent = `Best: ${bestDay ? `${bestDay.label} (${fmtSignedPct(bestDay.pct)})` : '—'} · Worst: ${worstDay ? `${worstDay.label} (${fmtSignedPct(worstDay.pct)})` : '—'}`;
    }

    // Weekly History Table
    const tbody = el('cw-hist-tbody');
    if (tbody) {
      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-8 text-center text-slate-400">No weekly history recorded yet.</td></tr>';
      } else {
        tbody.innerHTML = rows.map((wr) => {
          const k = String(wr.key || '');
          const rUsd = Number(wr.realized_pnl || 0);
          const wPct = Number(wr.prop_pnl_pct ?? calcPct(rUsd, notionalSize));
          const wDays = Array.isArray(wr.week_days) ? wr.week_days : [];
          const wActive = wDays.filter((x) => Number(x.trades || 0) > 0 || Math.abs(Number(x.pnl || 0)) > 0).length
            || (Number(wr.trades || 0) > 0 ? 1 : 0);
          const wDailyAvg = wActive > 0 ? (wPct / wActive) : 0;
          const pctCls = wPct >= 0 ? 'text-emerald-700' : 'text-rose-700';
          const isSel = k === state.selectedWeek;
          return `
            <tr data-cw-week="${esc(k)}" class="cursor-pointer transition ${isSel ? 'bg-indigo-50/75' : 'hover:bg-slate-50'}">
              <td class="px-3 py-2 font-semibold text-slate-800">
                <div>${esc(wr.week_range || wr.label || k)}</div>
                <div class="text-[10px] text-slate-400">${esc(k)}${wr.is_current_week ? ' · Now' : ''}</div>
              </td>
              <td class="px-3 py-2 text-right text-slate-600">${Number(wr.trades || 0)}</td>
              <td class="px-3 py-2 text-right ${pctCls}">${fmtSignedMoney(rUsd)}</td>
              <td class="px-3 py-2 text-right font-bold ${pctCls}">${fmtSignedPct(wPct)}</td>
              <td class="px-3 py-2 text-right ${wDailyAvg >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtSignedPct(wDailyAvg)}</td>
            </tr>`;
        }).join('');
      }
    }
    if (el('cw-hist-summary')) {
      const bTxt = bestWk ? `Best: ${fmtSignedPct(bestWk.pct)}` : 'Best: —';
      const wTxt = worstWk ? `Worst: ${fmtSignedPct(worstWk.pct)}` : 'Worst: —';
      el('cw-hist-summary').textContent = `Weekly Avg: ${fmtSignedPct(histAvgPct)} · ${bTxt} · ${wTxt}`;
    }
  }

  function bindEvents() {
    const wkSel = document.getElementById('cw-week-select');
    if (wkSel) {
      wkSel.addEventListener('change', (e) => {
        state.selectedWeek = e.target.value;
        render();
      });
    }
    const tbody = document.getElementById('cw-hist-tbody');
    if (tbody) {
      tbody.addEventListener('click', (e) => {
        const row = e.target.closest('tr[data-cw-week]');
        if (!row) return;
        const wk = row.getAttribute('data-cw-week');
        if (wk) {
          state.selectedWeek = wk;
          render();
        }
      });
    }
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

  window.CapitalWeeklyUI = { onCapitalData, render };
})();
