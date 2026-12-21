<?php declare(strict_types=1); ?>
<div id="tab-capital-account" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-account' ? '' : ' hidden') ?>">

  <!-- Header & Live Health Score -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Account &amp; Balance Health</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span id="acc-health-pill" class="px-2.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-extrabold uppercase text-emerald-700">Health: —/100</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
    </div>

    <!-- 5 Live MT5 Balance, Equity, Margin & Risk Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/80 bg-white">
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">MT5 Balance</div>
        <div id="acc-mt5-balance" class="mt-1 text-lg sm:text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="acc-bal-reserve-sub" class="mt-1 text-[11px] font-mono text-slate-500">Free Reserve: $0.00</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">MT5 Equity</div>
        <div id="acc-mt5-equity" class="mt-1 text-lg sm:text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="acc-mt5-floating" class="mt-1 text-[11px] font-mono text-slate-500">Floating: $0.00 (0.0% DD)</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Margin Used</div>
        <div id="acc-mt5-margin" class="mt-1 text-lg sm:text-xl font-extrabold font-mono text-amber-700 tabular-nums">$0.00</div>
        <div id="acc-margin-pct" class="mt-1 text-[11px] font-mono text-slate-500">0.0% · Level: Safe</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Free Margin</div>
        <div id="acc-mt5-margin-free" class="mt-1 text-lg sm:text-xl font-extrabold font-mono text-emerald-700 tabular-nums">$0.00</div>
        <div id="acc-free-margin-pct" class="mt-1 text-[11px] font-mono text-emerald-700">100.0% Cushion</div>
      </div>
      <div class="p-4 col-span-2 lg:col-span-1">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">All-Desk Exposure</div>
        <div id="acc-total-exposure" class="mt-1 text-lg sm:text-xl font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
        <div id="acc-total-exposure-sub" class="mt-1 text-[11px] font-mono text-slate-500">0.0% of Live Equity</div>
      </div>
    </div>

    <!-- Prop-Firm Hypothesis Virtual Account Readout -->
    <div id="acc-prop-strip" class="grid grid-cols-1 sm:grid-cols-3 gap-3 px-4 py-3 border-t border-indigo-100 bg-indigo-50/40 text-xs font-mono">
      <div class="flex items-center justify-between sm:block">
        <span class="text-[10px] font-sans font-bold uppercase tracking-wider text-indigo-600">Virtual Prop Equity</span>
        <div id="acc-prop-virtual-eq" class="text-sm font-extrabold text-slate-900 mt-0.5">$0.00</div>
      </div>
      <div class="flex items-center justify-between sm:block">
        <span class="text-[10px] font-sans font-bold uppercase tracking-wider text-indigo-600">Hypothesis Return %</span>
        <div id="acc-prop-ret-pct" class="text-sm font-extrabold text-slate-900 mt-0.5">0.00%</div>
      </div>
      <div class="flex items-center justify-between sm:block">
        <span class="text-[10px] font-sans font-bold uppercase tracking-wider text-indigo-600">Remaining Prop Drawdown</span>
        <div id="acc-prop-rem-dd" class="text-sm font-extrabold text-emerald-700 mt-0.5">10.00% ($0.00)</div>
      </div>
    </div>
  </section>

  <!-- Visual Charts Row: Department Capital Donut + Safety Gauges | Balance & Equity Trajectory Chart -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Capital Split &amp; Risk Safety Gauges</h3>
      </div>
      <div class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
        <div class="sm:col-span-5 flex justify-center">
          <div id="acc-dept-donut" class="w-36 h-36"></div>
        </div>
        <div id="acc-safety-gauges" class="sm:col-span-7 space-y-3 text-xs font-mono">
          <div class="text-slate-400">Loading gauges…</div>
        </div>
      </div>
    </section>

    <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <div>
          <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Account Balance &amp; Equity Trajectory</h3>
          <p class="text-[11px] text-slate-500">Live Equity curve overlaid against settled MT5 Balance</p>
        </div>
        <span id="acc-eq-pts-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">Live MT5</span>
      </div>
      <div id="acc-equity-chart" class="p-3 w-full h-[225px]"></div>
    </section>
  </div>

  <!-- All-5-Desk Live Health Matrix (Algo · Manual · Investment · Hedge · Margin) -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Live 5-Department Health &amp; Exposure Matrix</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Real-time Budget, Live Equity, Held Risk &amp; Margin Usage across Algo, Manual, Investment, Hedge &amp; Margin</p>
      </div>
    </div>
    <div id="acc-desk-matrix" class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs font-mono">
      <div class="text-slate-400">Loading department health…</div>
    </div>
  </section>

  <!-- Principal Reconciliation & Actionable Health Diagnostics -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 space-y-3">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Principal vs Equity Reconciliation</h3>
      <div class="space-y-2 text-xs font-mono">
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Total Deposited</span>
          <strong id="acc-rec-dep" class="text-slate-900">$0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Total Payouts Withdrawn</span>
          <strong id="acc-rec-pay" class="text-amber-700">$0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Net Principal at Risk</span>
          <strong id="acc-rec-prin" class="text-slate-900">$0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Unbudgeted Safe Reserve</span>
          <strong id="acc-exp-reserve" class="text-emerald-700">$0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5">
          <span class="text-slate-700 font-bold">True Payout-Adjusted Growth</span>
          <strong id="acc-rec-growth" class="text-emerald-700">$0.00</strong>
        </div>
      </div>
    </section>

    <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 space-y-3">
      <div class="flex items-center justify-between gap-2">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Live Account Health Audit &amp; Diagnostics</h3>
        <span id="acc-diag-count" class="px-2 py-0.5 rounded bg-slate-100 font-mono text-[10px] font-bold text-slate-600">0 Checks</span>
      </div>
      <div id="acc-diagnostics-list" class="space-y-2 text-xs">
        <div class="text-slate-400 font-mono">Evaluating account health…</div>
      </div>
    </section>
  </div>

</div>
