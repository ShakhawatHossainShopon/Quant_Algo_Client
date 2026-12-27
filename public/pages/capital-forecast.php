<?php declare(strict_types=1); ?>
<div id="tab-capital-forecast" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-forecast' ? '' : ' hidden') ?>">

  <!-- Hero: -10% to +10% Live Threshold Scale + Real Basis Toggle -->
  <section class="bg-white rounded-xl border-2 border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-indigo-100 bg-indigo-50/50">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono text-[10px] font-extrabold uppercase tracking-wider">Real Averages</span>
        <h2 id="cf-hero-title" class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">PnL % &amp; Threshold Meter — Current Month</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <div class="inline-flex rounded-lg bg-white p-0.5 border border-indigo-200">
          <button type="button" id="cf-basis-scaled" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white">Scaled % (Notional)</button>
          <button type="button" id="cf-basis-roi" class="px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-indigo-700">Raw ROI % (MT5)</button>
        </div>
        <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
      </div>
    </div>

    <!-- -10% to +10% Visual Threshold Meters (Real Position) -->
    <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-2 gap-4">
      <!-- Meter 1: Current Month Real % on -10% .. +10% -->
      <div class="rounded-xl border border-slate-200/90 bg-slate-50/60 p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Current Month Position (-10% to +10%)</div>
            <div id="cf-base-sub" class="text-[11px] font-mono text-slate-500">Live Account Base: $0.00</div>
          </div>
          <div id="cf-gauge-cur-val" class="text-xl font-extrabold font-mono text-slate-900 tabular-nums">+0.00%</div>
        </div>
        <div class="relative pt-2 pb-1">
          <div class="h-3.5 w-full rounded-full bg-gradient-to-r from-rose-500 via-slate-200 to-emerald-500 relative overflow-hidden border border-slate-300/80">
            <div class="absolute left-1/2 top-0 bottom-0 w-0.5 bg-slate-600/70"></div>
          </div>
          <div id="cf-gauge-cur-pin" class="absolute top-0.5 -translate-x-1/2 w-3.5 h-6 rounded-full bg-slate-900 border-2 border-white shadow-md transition-all duration-300" style="left:50%;"></div>
        </div>
        <div class="flex items-center justify-between font-mono text-[10px] font-bold text-slate-500">
          <span class="text-rose-600">-10%</span>
          <span>-5%</span>
          <span class="text-slate-800">0%</span>
          <span>+5%</span>
          <span class="text-emerald-600">+10%</span>
        </div>
      </div>

      <!-- Meter 2: Monthly Average % on -10% .. +10% -->
      <div class="rounded-xl border border-slate-200/90 bg-slate-50/60 p-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Monthly Average Position (-10% to +10%)</div>
            <div id="cf-gauge-avg-sub" class="text-[11px] font-mono text-slate-500">Across 0 real month(s)</div>
          </div>
          <div id="cf-gauge-avg-val" class="text-xl font-extrabold font-mono text-slate-900 tabular-nums">+0.00%</div>
        </div>
        <div class="relative pt-2 pb-1">
          <div class="h-3.5 w-full rounded-full bg-gradient-to-r from-rose-500 via-slate-200 to-emerald-500 relative overflow-hidden border border-slate-300/80">
            <div class="absolute left-1/2 top-0 bottom-0 w-0.5 bg-slate-600/70"></div>
          </div>
          <div id="cf-gauge-avg-pin" class="absolute top-0.5 -translate-x-1/2 w-3.5 h-6 rounded-full bg-indigo-700 border-2 border-white shadow-md transition-all duration-300" style="left:50%;"></div>
        </div>
        <div class="flex items-center justify-between font-mono text-[10px] font-bold text-slate-500">
          <span class="text-rose-600">-10%</span>
          <span>-5%</span>
          <span class="text-slate-800">0%</span>
          <span>+5%</span>
          <span class="text-emerald-600">+10%</span>
        </div>
      </div>
    </div>
  </section>

  <!-- 4 Real Averages KPI Cards (Monthly & Daily) -->
  <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Current Month Return %</div>
      <div id="cf-kpi-actual-pct" class="mt-1 text-2xl font-extrabold font-mono text-slate-900 tabular-nums">+0.00%</div>
      <div id="cf-kpi-actual-sub" class="mt-1 text-[11px] font-mono text-slate-500">$0.00 realized · 0 active days</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Daily Average %</div>
      <div id="cf-kpi-daily-avg" class="mt-1 text-2xl font-extrabold font-mono text-slate-900 tabular-nums">+0.00%</div>
      <div id="cf-kpi-daily-usd-sub" class="mt-1 text-[11px] font-mono text-slate-500">$0.00 / active day</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Avg Green vs Avg Red Day %</div>
      <div id="cf-kpi-winloss-pct" class="mt-1 text-lg font-extrabold font-mono text-slate-900 tabular-nums">+0.00% / 0.00%</div>
      <div id="cf-kpi-winloss-sub" class="mt-1 text-[11px] font-mono text-slate-500">0 Green · 0 Red Days</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Monthly Average % (All Months)</div>
      <div id="cf-kpi-hist-avg" class="mt-1 text-2xl font-extrabold font-mono text-indigo-700 tabular-nums">+0.00%</div>
      <div id="cf-kpi-hist-sub" class="mt-1 text-[11px] font-mono text-slate-500">$0.00 / month avg</div>
    </div>
  </section>

  <!-- Real Daily % Calendar + Real Monthly Averages Table -->
  <section class="grid grid-cols-1 xl:grid-cols-12 gap-4">
    <div class="xl:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100">
        <div>
          <h3 id="cf-cal-title" class="text-sm font-extrabold text-slate-900">Current Month Daily % Calendar</h3>
          <p class="text-[11px] text-slate-500">100% live daily return % and realized PnL ($) from your account</p>
        </div>
        <span id="cf-cal-extremes" class="text-[11px] font-mono text-slate-500">Best: — · Worst: —</span>
      </div>
      <div class="p-3.5">
        <div class="grid grid-cols-7 gap-1.5 text-center text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
          <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
        </div>
        <div id="cf-calendar-grid" class="grid grid-cols-7 gap-1.5"></div>
      </div>
    </div>

    <div class="xl:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col">
      <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900">Monthly History &amp; Threshold Position</h3>
          <p id="cf-hist-summary" class="text-[11px] text-slate-500">Real monthly % &amp; daily avg % per month</p>
        </div>
      </div>
      <div class="overflow-auto max-h-[460px]">
        <table class="w-full text-left border-collapse font-mono text-xs">
          <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-[10px] uppercase tracking-wider text-slate-500">
            <tr>
              <th class="px-3 py-2">Month</th>
              <th class="px-3 py-2 text-right">Trades</th>
              <th class="px-3 py-2 text-right">Realized ($)</th>
              <th class="px-3 py-2 text-right">Month %</th>
              <th class="px-3 py-2 text-right">Daily Avg %</th>
            </tr>
          </thead>
          <tbody id="cf-hist-tbody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </div>
  </section>
</div>
