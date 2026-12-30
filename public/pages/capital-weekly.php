<?php declare(strict_types=1); ?>
<div id="tab-capital-weekly" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-weekly' ? '' : ' hidden') ?>">

  <!-- Hero & Weekly -5% to +5% Threshold Meter -->
  <section class="bg-white rounded-xl border-2 border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-indigo-100 bg-indigo-50/50">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono text-[10px] font-extrabold uppercase tracking-wider">7-Day View</span>
        <h2 id="cw-hero-title" class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Weekly PnL % — Current Week</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <select id="cw-week-select" class="px-2.5 py-1 rounded-lg border border-indigo-200 bg-white font-mono text-xs font-bold text-indigo-700 max-w-[230px]"></select>
        <span id="cw-notional-pill" class="px-2.5 py-1 rounded-md bg-white border border-indigo-200 font-mono text-[11px] font-bold text-indigo-700">Notional: $0.00</span>
        <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
      </div>
    </div>

    <!-- Single Weekly Threshold Meter (-5% to +5%) -->
    <div class="p-4 sm:p-5">
      <div class="rounded-xl border border-slate-200/90 bg-slate-50/60 p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Weekly Return Threshold (-5% to +5%)</div>
            <div id="cw-gauge-sub" class="text-[11px] font-mono text-slate-500">Selected week Notional return · Weekly Avg: +0.00%</div>
          </div>
          <div id="cw-gauge-val" class="text-2xl font-extrabold font-mono text-slate-900 tabular-nums">+0.00%</div>
        </div>
        <div class="relative pt-2 pb-1">
          <div class="h-3.5 w-full rounded-full bg-gradient-to-r from-rose-500 via-slate-200 to-emerald-500 relative overflow-hidden border border-slate-300/80">
            <div class="absolute left-1/2 top-0 bottom-0 w-0.5 bg-slate-600/70"></div>
          </div>
          <div id="cw-gauge-pin" class="absolute top-0.5 -translate-x-1/2 w-3.5 h-6 rounded-full bg-indigo-700 border-2 border-white shadow-md transition-all duration-300" style="left:50%;"></div>
        </div>
        <div class="flex items-center justify-between font-mono text-[10px] font-bold text-slate-500">
          <span class="text-rose-600">-5%</span>
          <span>-2.5%</span>
          <span class="text-slate-800">0%</span>
          <span>+2.5%</span>
          <span class="text-emerald-600">+5%</span>
        </div>
      </div>
    </div>
  </section>

  <!-- 4 Weekly KPI Cards -->
  <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Selected Week Return %</div>
      <div id="cw-kpi-week-pct" class="mt-1 text-2xl font-extrabold font-mono text-slate-900 tabular-nums">+0.00%</div>
      <div id="cw-kpi-week-sub" class="mt-1 text-[11px] font-mono text-slate-500">$0.00 realized · 0 active days</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Daily Average % (Week)</div>
      <div id="cw-kpi-daily-avg" class="mt-1 text-2xl font-extrabold font-mono text-slate-900 tabular-nums">+0.00%</div>
      <div id="cw-kpi-daily-usd-sub" class="mt-1 text-[11px] font-mono text-slate-500">$0.00 / active day</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Avg Green vs Avg Red Day %</div>
      <div id="cw-kpi-wl-pct" class="mt-1 text-lg font-extrabold font-mono text-slate-900 tabular-nums">+0.00% / 0.00%</div>
      <div id="cw-kpi-wl-sub" class="mt-1 text-[11px] font-mono text-slate-500">0 Green · 0 Red Days</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Weekly Average % (All Weeks)</div>
      <div id="cw-kpi-hist-avg" class="mt-1 text-2xl font-extrabold font-mono text-indigo-700 tabular-nums">+0.00%</div>
      <div id="cw-kpi-hist-sub" class="mt-1 text-[11px] font-mono text-slate-500">$0.00 / week avg</div>
    </div>
  </section>

  <!-- 7-Day Week Breakdown + Weekly History Table -->
  <section class="grid grid-cols-1 xl:grid-cols-12 gap-4">
    <div class="xl:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100">
        <div>
          <h3 id="cw-grid-title" class="text-sm font-extrabold text-slate-900">7-Day Breakdown (Mon – Sun)</h3>
          <p class="text-[11px] text-slate-500">Real Notional return %, realized PnL ($), and trade count per day</p>
        </div>
        <span id="cw-week-extremes" class="text-[11px] font-mono text-slate-500">Best: — · Worst: —</span>
      </div>
      <div id="cw-days-grid" class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
    </div>

    <div class="xl:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col">
      <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900">Weekly History &amp; Threshold Position</h3>
          <p id="cw-hist-summary" class="text-[11px] text-slate-500">Real weekly % &amp; daily avg % (click a row to inspect)</p>
        </div>
      </div>
      <div class="overflow-auto max-h-[460px]">
        <table class="w-full text-left border-collapse font-mono text-xs">
          <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-[10px] uppercase tracking-wider text-slate-500">
            <tr>
              <th class="px-3 py-2">Week</th>
              <th class="px-3 py-2 text-right">Trades</th>
              <th class="px-3 py-2 text-right">Realized ($)</th>
              <th class="px-3 py-2 text-right">Week %</th>
              <th class="px-3 py-2 text-right">Daily Avg %</th>
            </tr>
          </thead>
          <tbody id="cw-hist-tbody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </div>
  </section>
</div>
