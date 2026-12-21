<?php declare(strict_types=1); ?>
<div id="tab-capital-analytics" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-analytics' ? '' : ' hidden') ?>">

  <!-- Header & Analytics KPIs -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Account Growth &amp; Performance Analytics</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/80 bg-white">
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Combined Net PnL</div>
        <div id="an-kpi-pnl" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="an-kpi-ret" class="mt-1 text-xs font-mono text-slate-500">Return: 0.00%</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">True Payout-Adjusted Growth</div>
        <div id="an-kpi-growth" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="an-kpi-growth-pct" class="mt-1 text-xs font-mono text-slate-500">Growth: 0.00%</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Combined Trades</div>
        <div id="an-kpi-trades" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">0</div>
        <div id="an-kpi-wr" class="mt-1 text-xs font-mono text-slate-500">Win Rate: 0.0%</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">MT5 Balance / Equity</div>
        <div id="an-kpi-bal" class="mt-1 text-xl font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
        <div id="an-kpi-eq" class="mt-1 text-xs font-mono text-slate-500">Equity: $0.00</div>
      </div>
    </div>
  </section>

  <!-- LightweightCharts Growth Curve -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Cumulative Account PnL &amp; Growth Curve</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Time-ordered performance across Algo Clients &amp; Manual Trade Desk</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <span id="an-prop-ret-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">Scaled: 0.00%</span>
        <span id="an-prop-dd-pill" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">Max DD: 0.00% / 10%</span>
        <span id="an-chart-points-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 pts</span>
      </div>
    </div>
    <div class="p-3">
      <div id="cap-growth-chart" class="w-full h-[260px] sm:h-[300px]"></div>
    </div>
  </section>

  <!-- Algo vs Manual Comparison Cards -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 space-y-3">
      <div class="flex items-center justify-between">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Algo Department Performance</h3>
        <span id="an-algo-ret-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0.00%</span>
      </div>
      <div class="grid grid-cols-2 gap-2.5 font-mono text-xs">
        <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
          <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Net Profit</div>
          <div id="an-algo-net" class="font-extrabold text-slate-900 mt-0.5">$0.00</div>
          <div id="an-algo-split" class="text-[10px] text-slate-500">Real: $0 · Flt: $0</div>
        </div>
        <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
          <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Trades &amp; Win Rate</div>
          <div id="an-algo-wr" class="font-extrabold text-slate-900 mt-0.5">0.0%</div>
          <div id="an-algo-trades" class="text-[10px] text-slate-500">0 Trades (0 Wins)</div>
        </div>
      </div>
    </section>

    <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 space-y-3">
      <div class="flex items-center justify-between">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Manual Department Performance</h3>
        <span id="an-manual-ret-pill" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">0.00%</span>
      </div>
      <div class="grid grid-cols-2 gap-2.5 font-mono text-xs">
        <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
          <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Net Profit</div>
          <div id="an-manual-net" class="font-extrabold text-slate-900 mt-0.5">$0.00</div>
          <div id="an-manual-split" class="text-[10px] text-slate-500">Real: $0 · Flt: $0</div>
        </div>
        <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
          <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Trades &amp; Win Rate</div>
          <div id="an-manual-wr" class="font-extrabold text-slate-900 mt-0.5">0.0%</div>
          <div id="an-manual-trades" class="text-[10px] text-slate-500">0 Trades (0 Wins)</div>
        </div>
      </div>
    </section>
  </div>

</div>
