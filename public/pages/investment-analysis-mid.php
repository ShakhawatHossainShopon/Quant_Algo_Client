<?php declare(strict_types=1); ?>
<div id="tab-investment-analysis-mid" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-analysis-mid' ? '' : ' hidden') ?>">

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Mid-Term Strategy: Macro Cycle &amp; Sector Rotation (W1/D1)</h2>
          <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">3M – 1Y Horizon</span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Ranks Clusters (#1 Leader to Laggard) by 45d/90d Rotation Strength + 90d Fair-Value Z-Score + ML Rotation Prob % (No GOLD)</p>
      </div>
      <button type="button" data-tier-scan="MID_TERM" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition">Run Mid-Term Scan</button>
    </div>
  </section>

  <!-- Per-Asset Mid-Term Intelligence Grid -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Per-Asset Sector Rotation &amp; Value Grid (W1/D1)</h3>
      <span id="an-mt-count-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Assets</span>
    </div>
    <div id="an-mt-asset-grid" class="p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-xs text-slate-400 font-mono">
      Click "Run Mid-Term Scan" to rank clusters and analyze W1/D1 assets.
    </div>
  </section>

  <!-- Interactive Mid-Term Top-5 Basket Builder + Donut -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Mid-Term Top-5 Sector Rotation Builder</h3>
        <p id="an-mt-sug-summary" class="text-[11px] text-slate-500 mt-0.5">Load W1/D1 Top-5 Sector Rotation Basket or customize weights (20% Dry Powder)</p>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" id="btn-mt-load-top5" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-semibold text-indigo-700">Load Top-5 Suggestion</button>
        <button type="button" id="btn-mt-save-basket" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">Save to Mid-Term Basket</button>
      </div>
    </div>
    <div class="p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
      <div class="lg:col-span-4 flex flex-col items-center justify-center">
        <div id="mt-basket-donut" class="w-44 h-44"></div>
      </div>
      <div id="mt-builder-rows" class="lg:col-span-8 space-y-2 text-xs font-mono text-slate-500">
        Loading Mid-Term Top-5 suggestion…
      </div>
    </div>
  </section>

  <!-- Multi-Horizon Mid-Term Simulator -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Mid-Term Multi-Horizon Simulator (1M · 3M · 6M · 1Y · 2Y)</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">5 Scenario Cases: Base · Bull · Crash Blip (-15%/-25%) · Choppy · What-If</p>
      </div>
      <div class="flex flex-wrap items-center gap-1.5">
        <div class="inline-flex p-0.5 rounded-lg bg-slate-200/70" id="mt-sim-horizons">
          <button type="button" data-mt-sim-h="1M" class="mt-sim-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">1M</button>
          <button type="button" data-mt-sim-h="3M" class="mt-sim-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">3M</button>
          <button type="button" data-mt-sim-h="6M" class="mt-sim-btn px-2 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs">6M</button>
          <button type="button" data-mt-sim-h="1Y" class="mt-sim-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">1Y</button>
          <button type="button" data-mt-sim-h="2Y" class="mt-sim-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">2Y</button>
        </div>
        <input id="mt-sim-capital" type="number" min="10" step="10" value="500" class="w-24 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
        <button type="button" id="btn-mt-run-sim" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Simulate</button>
      </div>
    </div>
    <div class="p-4 space-y-4">
      <div id="mt-sim-chart" class="w-full h-[270px] sm:h-[310px]"></div>
      <div id="mt-sim-cards" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 text-xs font-mono">
        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-slate-400">Click Simulate to run Mid-Term scenarios.</div>
      </div>
    </div>
  </section>

</div>
