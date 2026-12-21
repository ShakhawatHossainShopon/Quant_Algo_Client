<?php declare(strict_types=1); ?>
<div id="tab-capital-pnl" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-pnl' ? '' : ' hidden') ?>">

  <!-- MONTHLY HERO SPOTLIGHT (Primary Focus: Monthly PnL & Payout Extraction) -->
  <section class="bg-white rounded-xl border-2 border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-indigo-100 bg-indigo-50/50">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono text-[10px] font-extrabold uppercase tracking-wider">Monthly Focus</span>
        <h2 id="pnl-hero-title" class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Time-Based PnL — Current Month</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button type="button" id="btn-pnl-download-cur" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">Download Statement (CSV)</button>
        <button type="button" id="btn-pnl-print-cur" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-white hover:bg-indigo-50 text-xs font-semibold text-indigo-700 transition">Print / PDF</button>
        <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
      </div>
    </div>

    <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
      <!-- Left: Monthly Realized & Net PnL Spotlight -->
      <div class="lg:col-span-7 rounded-xl border border-slate-200/90 bg-slate-50/60 p-4 flex flex-col justify-between gap-3">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <div id="pnl-hero-month-lbl" class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Current Month Realized PnL</div>
            <div class="mt-1 flex flex-wrap items-baseline gap-2.5">
              <div id="pnl-hero-realized" class="text-3xl sm:text-4xl font-extrabold font-mono tracking-tight text-slate-900 tabular-nums">$0.00</div>
              <span id="pnl-hero-prop-pct" class="px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 font-mono text-xs font-extrabold text-indigo-700">+0.00% Scaled</span>
            </div>
            <div id="pnl-hero-sub" class="mt-1 text-xs font-mono text-slate-500">Net (incl. Floating): $0.00 · ROI: 0.00%</div>
          </div>
          <div class="text-right font-mono text-xs space-y-1">
            <div id="pnl-hero-wr" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-bold text-slate-800">0.0% WR (0T)</div>
            <div id="pnl-hero-days" class="text-[11px] text-slate-500">0 Green · 0 Red Days</div>
          </div>
        </div>

        <!-- 4-Desk Monthly Contribution -->
        <div id="pnl-hero-desks" class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px] font-mono">
          <div class="rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5"><span class="text-slate-400 block text-[10px]">Algo</span><strong class="text-slate-800">$0.00</strong></div>
          <div class="rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5"><span class="text-slate-400 block text-[10px]">Manual</span><strong class="text-slate-800">$0.00</strong></div>
          <div class="rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5"><span class="text-slate-400 block text-[10px]">Invest</span><strong class="text-slate-800">$0.00</strong></div>
          <div class="rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5"><span class="text-slate-400 block text-[10px]">Hedge</span><strong class="text-slate-800">$0.00</strong></div>
        </div>

        <!-- Month Cycle Progress Bar -->
        <div class="space-y-1 pt-1">
          <div class="flex items-center justify-between text-[11px] font-mono text-slate-500">
            <span id="pnl-hero-day-progress">Day — / —</span>
            <span id="pnl-hero-days-left">— days left in month</span>
          </div>
          <div class="h-2 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="pnl-hero-month-bar" class="h-full rounded-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
          </div>
          <div id="pnl-hero-reset-note" class="text-[10px] font-mono text-indigo-600/90">Auto-saves completed month statement &amp; starts fresh at $0.00 on 1st of next month (00:00 BDT)</div>
        </div>
        <div id="pnl-baseline-strip" class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/80 text-[11px] font-mono">
          <span id="pnl-baseline-summary" class="text-slate-600">Baseline: Not set · Set Starting Balance in Capital Allocation to align with MT5</span>
          <button type="button" id="btn-pnl-fresh-reset" class="px-2.5 py-1 rounded-md bg-amber-50 border border-amber-300 hover:bg-amber-100 text-[10px] font-extrabold text-amber-900 transition">&#8635; Start Fresh at Live Balance</button>
        </div>
      </div>

      <!-- Right: Monthly Payout Extraction Box -->
      <div class="lg:col-span-5 rounded-xl border border-emerald-200/90 bg-emerald-50/40 p-4 flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800">Monthly Payout Calculator</span>
            <span class="px-2 py-0.5 rounded bg-white border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">BDT Month</span>
          </div>
          <p class="text-[11px] text-slate-600 mt-1">Realized profit earned this month minus payouts already withdrawn</p>
        </div>

        <div class="space-y-2 text-xs font-mono">
          <div class="flex items-center justify-between py-1 border-b border-emerald-200/60">
            <span class="text-slate-600">Monthly Realized PnL</span>
            <strong id="pnl-pay-realized" class="text-slate-900">$0.00</strong>
          </div>
          <div class="flex items-center justify-between py-1 border-b border-emerald-200/60">
            <span class="text-slate-600">Payouts Already Taken</span>
            <strong id="pnl-pay-taken" class="text-amber-700">$0.00</strong>
          </div>
          <div class="flex items-center justify-between pt-1">
            <span class="text-emerald-900 font-bold">Available for Payout</span>
            <strong id="pnl-pay-eligible" class="text-xl font-extrabold text-emerald-700">$0.00</strong>
          </div>
        </div>

        <button type="button" id="btn-pnl-go-payout" class="w-full px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
          Record Monthly Payout &rarr;
        </button>
      </div>
    </div>
  </section>

  <!-- 4 Time-Based Summary Cards: Daily · Weekly · Monthly (Primary) · Yearly -->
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

    <div class="bg-indigo-50/40 rounded-xl border-2 border-indigo-300 shadow-xs p-4">
      <div class="flex items-center justify-between">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Monthly (Primary)</span>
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
        <p class="text-[11px] text-slate-500 mt-0.5">Aggregated realized PnL across Algo, Manual, Investment &amp; Hedge desks + Payouts withdrawn</p>
      </div>
      <span id="pnl-table-count-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0 Periods</span>
    </div>
    <div id="pnl-period-table" class="p-4 overflow-x-auto text-xs font-mono text-slate-400">
      Loading time-based PnL breakdown…
    </div>
  </section>

</div>
