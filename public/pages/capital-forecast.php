<?php declare(strict_types=1); ?>
<div id="tab-capital-forecast" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-forecast' ? '' : ' hidden') ?>">

  <!-- Hero & Threshold Control Card -->
  <section class="bg-white rounded-xl border-2 border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-indigo-100 bg-indigo-50/50">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono text-[10px] font-extrabold uppercase tracking-wider">Forecast Lab</span>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">PnL % &amp; Forecast — Compounded Simulator</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button type="button" id="cf-btn-use-live" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-white hover:bg-indigo-50 text-xs font-semibold text-indigo-700 transition">Use Live Balance</button>
        <button type="button" id="cf-btn-regen" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">Regenerate Mix</button>
      </div>
    </div>

    <!-- Controls Grid -->
    <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
      <!-- Threshold Slider (-10% to +10%) -->
      <div class="lg:col-span-6 rounded-xl border border-slate-200/90 bg-slate-50/60 p-4 space-y-3">
        <div class="flex items-center justify-between gap-2">
          <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Monthly Target Threshold (-10% to +10%)</div>
            <div class="text-[11px] text-slate-500">Total compounded return over the selected period (not flat daily %)</div>
          </div>
          <div class="flex items-center gap-1.5">
            <input type="number" id="cf-target-num" min="-10" max="10" step="0.25" value="2" class="w-20 px-2 py-1 rounded-lg border border-indigo-200 bg-white font-mono text-sm font-extrabold text-indigo-700 text-right" />
            <span class="font-mono text-sm font-bold text-slate-600">%</span>
          </div>
        </div>
        <input type="range" id="cf-target-range" min="-10" max="10" step="0.25" value="2" class="w-full accent-indigo-600 cursor-pointer" />
        <div class="flex flex-wrap items-center justify-between gap-1.5">
          <div class="flex flex-wrap items-center gap-1">
            <button type="button" data-cf-preset="-5" class="px-2 py-0.5 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 font-mono text-[11px] font-bold text-rose-700">-5%</button>
            <button type="button" data-cf-preset="-2" class="px-2 py-0.5 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-100 font-mono text-[11px] font-bold text-rose-700">-2%</button>
            <button type="button" data-cf-preset="2" class="px-2 py-0.5 rounded-md border border-indigo-200 bg-indigo-600 font-mono text-[11px] font-bold text-white">+2%</button>
            <button type="button" data-cf-preset="5" class="px-2 py-0.5 rounded-md border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 font-mono text-[11px] font-bold text-emerald-700">+5%</button>
            <button type="button" data-cf-preset="10" class="px-2 py-0.5 rounded-md border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 font-mono text-[11px] font-bold text-emerald-700">+10%</button>
          </div>
          <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
            <input type="checkbox" id="cf-compounding" checked class="accent-indigo-600" />
            <span>Compounding</span>
          </label>
        </div>
      </div>

      <!-- Capital & Duration Inputs -->
      <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div class="rounded-xl border border-slate-200/90 bg-white p-3.5">
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Starting Capital ($)</label>
          <input type="number" id="cf-start-cap" min="1" step="100" value="100000" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-mono text-sm font-extrabold text-slate-900" />
          <div id="cf-live-bal-note" class="mt-1 text-[10px] font-mono text-slate-400">Live Account: Syncing...</div>
        </div>
        <div class="rounded-xl border border-slate-200/90 bg-white p-3.5">
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Simulation Duration (Days)</label>
          <input type="number" id="cf-days" min="5" max="31" step="1" value="30" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 font-mono text-sm font-extrabold text-slate-900" />
          <div class="mt-1 text-[10px] font-mono text-slate-400">Winning &amp; Losing days included</div>
        </div>
      </div>
    </div>
  </section>

  <!-- 4 Summary KPI Cards -->
  <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Live Month Avg %</div>
      <div id="cf-kpi-actual-pct" class="mt-1 text-2xl font-extrabold font-mono text-slate-900">+0.00%</div>
      <div id="cf-kpi-actual-sub" class="mt-1 text-[11px] font-mono text-slate-500">0.00% daily avg · 0 active days</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Selected Threshold</div>
      <div id="cf-kpi-target-pct" class="mt-1 text-2xl font-extrabold font-mono text-indigo-700">+2.00%</div>
      <div id="cf-kpi-gap-sub" class="mt-1 text-[11px] font-mono text-slate-500">Gap from live: +2.00%</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Projected Final Balance</div>
      <div id="cf-kpi-final-bal" class="mt-1 text-2xl font-extrabold font-mono text-slate-900">$102,000.00</div>
      <div id="cf-kpi-start-sub" class="mt-1 text-[11px] font-mono text-slate-500">From $100,000.00 start</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Projected Net Profit</div>
      <div id="cf-kpi-net-profit" class="mt-1 text-2xl font-extrabold font-mono text-emerald-700">+$2,000.00</div>
      <div id="cf-kpi-wl-sub" class="mt-1 text-[11px] font-mono text-slate-500">0 Green · 0 Red Days</div>
    </div>
  </section>

  <!-- Calendar View + Day-by-Day Table -->
  <section class="grid grid-cols-1 xl:grid-cols-12 gap-4">
    <!-- Left: Percentage Calendar -->
    <div class="xl:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900">Daily Return % Calendar</h3>
          <p class="text-[11px] text-slate-500">Each day shows Daily PnL %, Dollar PnL, and Compounded Balance</p>
        </div>
        <div class="inline-flex rounded-lg bg-slate-100 p-0.5 border border-slate-200/80">
          <button type="button" id="cf-view-sim" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs">30D Forecast</button>
          <button type="button" id="cf-view-actual" class="px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-slate-900">Live Month %</button>
        </div>
      </div>
      <div class="p-3.5">
        <div class="grid grid-cols-7 gap-1.5 text-center text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">
          <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
        </div>
        <div id="cf-calendar-grid" class="grid grid-cols-7 gap-1.5"></div>
      </div>
    </div>

    <!-- Right: Compounding Simulation Table -->
    <div class="xl:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col">
      <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900">Day-by-Day Compounded Schedule</h3>
          <p id="cf-table-sub" class="text-[11px] text-slate-500">30-day realistic winning &amp; losing path</p>
        </div>
      </div>
      <div class="overflow-auto max-h-[460px]">
        <table class="w-full text-left border-collapse font-mono text-xs">
          <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-[10px] uppercase tracking-wider text-slate-500">
            <tr>
              <th class="px-3 py-2">Day</th>
              <th class="px-3 py-2 text-right">Daily PnL %</th>
              <th class="px-3 py-2 text-right">PnL ($)</th>
              <th class="px-3 py-2 text-right">Balance ($)</th>
            </tr>
          </thead>
          <tbody id="cf-table-tbody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </div>
  </section>
</div>
