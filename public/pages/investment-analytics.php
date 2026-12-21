<?php declare(strict_types=1); ?>
<div id="tab-investment-analytics" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-analytics' ? '' : ' hidden') ?>">

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Unified Investment Analytics</h2>
        <p class="text-xs text-slate-500 mt-0.5">Long-Term (50%), Mid-Term (30%), Short-Term (20%) &amp; Combined Portfolio Performance, Margin &amp; Graphs</p>
      </div>
      <button type="button" data-inv-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Refresh Analytics</button>
    </div>
  </section>

  <!-- KPI Cards -->
  <div id="inv-analytics-kpis" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 font-mono text-slate-400">Loading analytics…</div>
  </div>

  <!-- Tier Health Cards (Balance, Equity, PnL, Status) -->
  <div id="inv-analytics-tier-cards" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs"></div>

  <!-- Charts Row: Capital Split Donut + Portfolio Equity/PnL Graph -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Tier Capital Allocation &amp; Utilization</h3>
      </div>
      <div class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
        <div class="sm:col-span-5 flex justify-center">
          <div id="inv-analytics-donut" class="w-36 h-36"></div>
        </div>
        <div id="inv-analytics-tier-bars" class="sm:col-span-7 space-y-2.5 text-xs font-mono">Loading…</div>
      </div>
    </section>

    <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Portfolio Equity vs Hard Cap Curve</h3>
        <span class="text-[10px] font-mono text-slate-500">Live MT5 Overlay</span>
      </div>
      <div id="inv-analytics-eq-chart" class="p-3 w-full h-[220px]"></div>
    </section>
  </div>

  <!-- Hedged Loss Recovery + Active Positions Breakdown -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-4 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Hedged Loss vs Profit-Offset Recovery</h3>
      </div>
      <div id="inv-analytics-recovery" class="p-4 space-y-3 text-xs font-mono">Loading…</div>
    </section>

    <section class="lg:col-span-8 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">All Active Positions by Tier &amp; Dividends / Swap</h3>
        <div id="inv-an-tier-pills" class="flex flex-wrap items-center gap-1">
          <button type="button" data-inv-an-tier="ALL" class="px-2 py-1 rounded-md text-[10px] font-bold bg-slate-900 text-white transition">All (0)</button>
          <button type="button" data-inv-an-tier="LONG_TERM" class="px-2 py-1 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Long-Term (0)</button>
          <button type="button" data-inv-an-tier="MID_TERM" class="px-2 py-1 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Mid-Term (0)</button>
          <button type="button" data-inv-an-tier="SHORT_TERM" class="px-2 py-1 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Short-Term (0)</button>
        </div>
      </div>
      <div id="inv-analytics-leaderboard" class="p-4 overflow-x-auto text-xs font-mono text-slate-500">
        No active positions across Long-Term, Mid-Term, or Short-Term yet.
      </div>
    </section>
  </div>

</div>
