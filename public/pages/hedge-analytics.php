<?php declare(strict_types=1); ?>
<div id="tab-hedge-analytics" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'hedge-analytics' ? '' : ' hidden') ?>">

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Hedge Fund Analytics</h2>
        <p class="text-xs text-slate-500 mt-0.5">Market-Neutral Equity Curve, Strategy Profit Comparison, Balance/Equity Cap Health, Net Swap Yield &amp; Ledger</p>
      </div>
      <button type="button" data-hdg-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Refresh Analytics</button>
    </div>
  </section>

  <div id="hdg-analytics-kpis" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 font-mono text-slate-400">Loading Hedge Analytics…</div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Market-Neutral Equity Curve</h3>
        <span class="text-[10px] font-mono text-slate-500">Closed + Live Floating</span>
      </div>
      <div id="hdg-equity-chart" class="p-3 w-full h-[240px]"></div>
    </section>

    <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Strategy Profit Breakdown</h3>
      </div>
      <div id="hdg-strategy-bars" class="p-4 space-y-3 text-xs font-mono">Loading…</div>
    </section>
  </div>

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Closed Hedge Trade Ledger</h3>
    </div>
    <div id="hdg-closed-ledger" class="p-4 overflow-x-auto text-xs font-mono text-slate-500">No closed hedge trades recorded yet.</div>
  </section>

</div>
