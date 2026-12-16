<?php declare(strict_types=1); ?>
<div id="tab-investment-history" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-history' ? '' : ' hidden') ?>">

  <!-- Header & Filters -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Investment Trade History &amp; Win Rate</h2>
          <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">Magic #830001</span>
          <span id="inv-hist-total-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">0 Closed</span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Closed Positions &amp; Offset-Closed Hedges across Long-Term, Mid-Term &amp; Short-Term with Win Rate, Profit Factor &amp; Hold Duration</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <select id="inv-hist-tier-filter" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700">
          <option value="ALL">All Tiers</option>
          <option value="LONG_TERM">Long-Term (3M+)</option>
          <option value="MID_TERM">Mid-Term (1M–3M)</option>
          <option value="SHORT_TERM">Short-Term (1W–1M)</option>
        </select>
        <select id="inv-hist-outcome-filter" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700">
          <option value="ALL">All Outcomes</option>
          <option value="WIN">Wins Only</option>
          <option value="LOSS">Losses Only</option>
        </select>
        <button type="button" data-inv-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Refresh</button>
      </div>
    </div>
  </section>

  <!-- 4 Summary Performance KPI Cards -->
  <div id="inv-hist-kpis" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 font-mono text-slate-400">Loading history metrics…</div>
  </div>

  <!-- Tier Win Rate Comparison + Cumulative Realized PnL Curve -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Win Rate &amp; Realized PnL by Tier</h3>
      </div>
      <div id="inv-hist-tier-cards" class="p-4 space-y-2.5 text-xs font-mono text-slate-400">Loading…</div>
    </section>

    <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Cumulative Realized PnL Curve</h3>
        <span id="inv-hist-curve-pill" class="text-[10px] font-mono text-slate-500">Closed Trades</span>
      </div>
      <div id="inv-hist-eq-chart" class="p-3 w-full h-[220px]"></div>
    </section>
  </div>

  <!-- Closed Trades History Table -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Closed Investment Trades Ledger</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Includes Direct Close &amp; Hedge Offset-Close trades with Hold Duration &amp; Return on Risk</p>
      </div>
      <span id="inv-hist-showing-pill" class="px-2 py-0.5 rounded bg-slate-100 font-mono text-[10px] font-bold text-slate-700">0 Shown</span>
    </div>
    <div id="inv-hist-table" class="p-4 overflow-x-auto text-xs font-mono text-slate-400">
      No closed investment trades recorded yet.
    </div>
  </section>

</div>
