<?php declare(strict_types=1); ?>
<div id="tab-hedge-strategies" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'hedge-strategies' ? '' : ' hidden') ?>">

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Hedge Strategies &amp; Pair Spread Simulator</h2>
        <p class="text-xs text-slate-500 mt-0.5">4 Quantitative Hedge-Fund Strategies · Live Spread Z-Score Chart · Multi-Horizon Profit Simulator (No GOLD)</p>
      </div>
      <button type="button" id="btn-hdg-scan" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition">Scan All 4 Strategies</button>
    </div>
  </section>

  <!-- Live Z-Score Chart + Simulator -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-6 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 id="hdg-z-chart-title" class="text-xs sm:text-sm font-extrabold text-slate-900">Live Pair Spread Z-Score (+2σ / 0 / -2σ)</h3>
      </div>
      <div id="hdg-z-chart" class="p-3 w-full h-[260px]"></div>
    </section>

    <section class="lg:col-span-6 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Hedge Profit Simulator (1W–1Y)</h3>
        <div class="flex items-center gap-1.5">
          <select id="hdg-sim-strategy" class="px-2 py-1 rounded-lg border border-slate-300 bg-white text-[11px] font-semibold">
            <option value="stat_arb_pair">Stat-Arb Pair</option>
            <option value="positive_carry_hedge">Positive Carry</option>
            <option value="volatility_range_hedge">Volatility Range</option>
            <option value="tail_risk_shield">Tail Shield</option>
          </select>
          <select id="hdg-sim-horizon" class="px-2 py-1 rounded-lg border border-slate-300 bg-white text-[11px] font-mono font-bold">
            <option value="1W">1W</option>
            <option value="1M">1M</option>
            <option value="3M" selected>3M</option>
            <option value="6M">6M</option>
            <option value="1Y">1Y</option>
          </select>
          <input id="hdg-sim-cap" type="number" value="500" min="10" class="w-20 px-2 py-1 rounded-lg border border-slate-300 font-mono text-[11px] font-bold" />
          <button type="button" id="btn-hdg-sim" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-[11px] font-semibold">Simulate</button>
        </div>
      </div>
      <div class="p-3 space-y-2">
        <div id="hdg-sim-chart" class="w-full h-[200px]"></div>
        <div id="hdg-sim-summary" class="text-xs font-mono text-slate-600">Click Simulate to project P10/P50/P90 &amp; Max Spread Drawdown.</div>
      </div>
    </section>
  </div>

  <!-- 4 Strategy Scan Results -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Strategy Scanner Results (Stat-Arb · Positive Carry · Volatility Range · Tail Shield)</h3>
    </div>
    <div id="hdg-scan-results" class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3 text-xs font-mono text-slate-400">
      Click "Scan All 4 Strategies" to inspect live correlated pairs, Z-scores, swap carry yields, and tail shields.
    </div>
  </section>

</div>
