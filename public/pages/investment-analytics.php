<?php declare(strict_types=1); ?>
<div id="tab-investment-analytics" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-analytics' ? '' : ' hidden') ?>">

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Unified Investment Analytics</h2>
        <p class="text-xs text-slate-500 mt-0.5">Comparing Long-Term (50%), Mid-Term (30%), Short-Term (20%) &amp; Combined Portfolio Performance</p>
      </div>
      <button type="button" data-inv-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Refresh Analytics</button>
    </div>
  </section>

  <!-- KPI Cards -->
  <div id="inv-analytics-kpis" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 font-mono text-slate-400">Loading analytics…</div>
  </div>

  <!-- Tier Comparison Chart + Utilization -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Tier Budget Utilization &amp; ROI Comparison</h3>
      </div>
      <div id="inv-analytics-tier-bars" class="p-4 space-y-3 text-xs font-mono">Loading…</div>
    </section>

    <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Hedged Loss vs Profit-Offset Recovery</h3>
      </div>
      <div id="inv-analytics-recovery" class="p-4 space-y-3 text-xs font-mono">Loading…</div>
    </section>
  </div>

  <!-- Basket Leaderboard Table -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">All-Tier Basket Performance Leaderboard</h3>
    </div>
    <div id="inv-analytics-leaderboard" class="p-4 overflow-x-auto text-xs font-mono text-slate-500">
      No baskets created across Long-Term, Mid-Term, or Short-Term yet.
    </div>
  </section>

</div>
