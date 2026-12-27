<?php declare(strict_types=1); ?>
<div id="tab-capital-pnl" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-pnl' ? '' : ' hidden') ?>">

  <!-- Clean Monthly Spotlight Header -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <h2 id="pnl-hero-title" class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Time-Based PnL — Current Month</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button type="button" id="btn-pnl-download-cur" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">Download CSV</button>
        <button type="button" id="btn-pnl-print-cur" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Print / PDF</button>
        <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
      </div>
    </div>

    <div class="p-4 flex flex-wrap items-center justify-between gap-4">
      <div>
        <div id="pnl-hero-month-lbl" class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Current Month Realized PnL</div>
        <div class="mt-1 flex flex-wrap items-baseline gap-2.5">
          <div id="pnl-hero-realized" class="text-3xl font-extrabold font-mono tracking-tight text-slate-900 tabular-nums">$0.00</div>
          <span id="pnl-hero-prop-pct" class="px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 font-mono text-xs font-extrabold text-indigo-700">+0.00% Scaled</span>
        </div>
        <div id="pnl-hero-sub" class="mt-1 text-xs font-mono text-slate-500">Net (incl. Floating): $0.00 · ROI: 0.00%</div>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-right font-mono">
          <div id="pnl-hero-wr" class="text-xs font-bold text-slate-800">0.0% WR (0T)</div>
          <div id="pnl-hero-days" class="text-[11px] text-slate-500 mt-0.5">0 Green · 0 Red Days</div>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 px-3.5 py-2 flex items-center gap-3">
          <div class="font-mono">
            <div class="text-[10px] font-bold uppercase text-emerald-800">Available Payout</div>
            <strong id="pnl-pay-eligible" class="text-base font-extrabold text-emerald-700">$0.00</strong>
          </div>
          <button type="button" id="btn-pnl-go-payout" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition">Payout &rarr;</button>
        </div>
      </div>
    </div>
  </section>

  <!-- 4 Time-Based Summary Cards: Daily · Weekly · Monthly · Yearly -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4">
      <div class="flex items-center justify-between">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Daily (Today)</span>
        <span id="pnl-card-day-lbl" class="text-[10px] font-mono text-slate-400">—</span>
      </div>
      <div id="pnl-card-day-val" class="mt-1.5 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      <div id="pnl-card-day-sub" class="mt-1 text-[11px] font-mono text-slate-500">0 Trades · 0% WR</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4">
      <div class="flex items-center justify-between">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Weekly (This Week)</span>
        <span id="pnl-card-wk-lbl" class="text-[10px] font-mono text-slate-400">—</span>
      </div>
      <div id="pnl-card-wk-val" class="mt-1.5 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      <div id="pnl-card-wk-sub" class="mt-1 text-[11px] font-mono text-slate-500">0 Trades · 0% WR</div>
    </div>

    <div class="bg-indigo-50/30 rounded-xl border border-indigo-200 shadow-xs p-4">
      <div class="flex items-center justify-between">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Monthly</span>
        <span id="pnl-card-mo-lbl" class="text-[10px] font-mono font-bold text-indigo-600">—</span>
      </div>
      <div id="pnl-card-mo-val" class="mt-1.5 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      <div id="pnl-card-mo-sub" class="mt-1 text-[11px] font-mono text-slate-600">0 Trades · 0% WR</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4">
      <div class="flex items-center justify-between">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Yearly (YTD)</span>
        <span id="pnl-card-yr-lbl" class="text-[10px] font-mono text-slate-400">—</span>
      </div>
      <div id="pnl-card-yr-val" class="mt-1.5 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      <div id="pnl-card-yr-sub" class="mt-1 text-[11px] font-mono text-slate-500">0 Trades · Payouts $0.00</div>
    </div>
  </div>

  <!-- Daily PnL Calendar (Current Month) + Time-Based PnL Bar Chart -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-6 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <div>
          <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Daily PnL Calendar (Current Month)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Green = profit day · Red = loss day (BDT UTC+6)</p>
        </div>
        <span id="pnl-cal-extremes" class="font-mono text-[10px] text-slate-500">Best: — · Worst: —</span>
      </div>
      <div class="p-3.5">
        <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold uppercase text-slate-400 mb-1.5">
          <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
        </div>
        <div id="pnl-daily-calendar" class="grid grid-cols-7 gap-1.5 text-[10px] font-mono">
          <div class="col-span-7 py-6 text-center text-slate-400">Loading calendar…</div>
        </div>
      </div>
    </section>

    <section class="lg:col-span-6 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col">
      <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <div>
          <h3 id="pnl-chart-title" class="text-xs sm:text-sm font-extrabold text-slate-900">Monthly PnL Chart</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Switch timeframe to inspect Monthly, Weekly, Daily, or Yearly PnL</p>
        </div>
        <div id="pnl-period-tabs" class="inline-flex items-center gap-1 p-1 rounded-lg bg-slate-100 border border-slate-200/80">
          <button type="button" data-pnl-period="monthly" class="pnl-tab-btn px-2 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs">Monthly</button>
          <button type="button" data-pnl-period="weekly" class="pnl-tab-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-slate-900">Weekly</button>
          <button type="button" data-pnl-period="daily" class="pnl-tab-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-slate-900">Daily</button>
          <button type="button" data-pnl-period="yearly" class="pnl-tab-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-slate-900">Yearly</button>
        </div>
      </div>
      <div id="pnl-period-chart" class="p-3 w-full flex-1 min-h-[240px]"></div>
    </section>
  </div>

  <!-- Time-Based PnL & Payout Ledger Table -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 id="pnl-table-title" class="text-xs sm:text-sm font-extrabold text-slate-900">Monthly PnL &amp; Payout Breakdown</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Aggregated realized PnL + Payouts withdrawn</p>
      </div>
      <span id="pnl-table-count-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0 Periods</span>
    </div>
    <div id="pnl-period-table" class="p-4 overflow-x-auto text-xs font-mono text-slate-400">
      Loading time-based PnL breakdown…
    </div>
  </section>

</div>
