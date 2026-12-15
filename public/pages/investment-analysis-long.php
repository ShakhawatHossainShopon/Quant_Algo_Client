<?php declare(strict_types=1); ?>
<div id="tab-investment-analysis-long" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-analysis-long' ? '' : ' hidden') ?>">

  <!-- Header -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Long-Term Quant + ML Analysis &amp; Simulator</h2>
        <p class="text-xs text-slate-500 mt-0.5">Causal MN1/W1/D1 scoring, ML Regime Probability, Top-5 Basket Builder &amp; 5-Case Horizon Simulator</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" data-inv-run-analysis class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition">Run Quant + ML Scan</button>
      </div>
    </div>
  </section>

  <!-- Visual Per-Asset Intelligence Grid -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Per-Asset Quant + ML Intelligence Grid</h3>
      <span id="an-inv-count-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Assets</span>
    </div>
    <div id="an-inv-asset-grid" class="p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-xs text-slate-400 font-mono">
      Click "Run Quant + ML Scan" to analyze your active Asset List.
    </div>
  </section>

  <!-- Interactive Basket Builder + Donut -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Interactive Top-5 Basket Builder</h3>
        <p id="an-inv-sug-summary" class="text-[11px] text-slate-500 mt-0.5">Load Quant+ML Top-5 Suggestion or customize weights (max 5 assets, 20% Dry Powder)</p>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" id="btn-inv-load-top5" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-semibold text-indigo-700">Load Top-5 Suggestion</button>
        <button type="button" id="btn-inv-save-as-basket" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">Save to Long-Term Basket</button>
      </div>
    </div>

    <div class="p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
      <div class="lg:col-span-4 flex flex-col items-center justify-center">
        <div id="inv-basket-donut" class="w-44 h-44"></div>
      </div>
      <div id="inv-builder-rows" class="lg:col-span-8 space-y-2 text-xs font-mono text-slate-500">
        Run scan or click "Load Top-5 Suggestion" to populate basket weights.
      </div>
    </div>
  </section>

  <!-- Visual Multi-Horizon Simulator (1M, 3M, 1Y, 2Y, 5Y) -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Multi-Horizon Portfolio Simulator</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">5 Scenario Cases: Base · Bull · Crash Blip (-15% / -25%) · Choppy Sideways · What-If Compare</p>
      </div>
      <div class="flex flex-wrap items-center gap-1.5">
        <div class="inline-flex p-0.5 rounded-lg bg-slate-200/70" id="inv-sim-horizons">
          <button type="button" data-sim-horizon="1M" class="sim-h-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">1M</button>
          <button type="button" data-sim-horizon="3M" class="sim-h-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">3M</button>
          <button type="button" data-sim-horizon="1Y" class="sim-h-btn px-2 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs">1Y</button>
          <button type="button" data-sim-horizon="2Y" class="sim-h-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">2Y</button>
          <button type="button" data-sim-horizon="5Y" class="sim-h-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">5Y</button>
        </div>
        <input id="inv-sim-capital" type="number" min="10" step="10" value="1000" class="w-24 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" title="Simulation Initial Capital ($)" />
        <button type="button" id="btn-inv-run-sim" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Simulate</button>
      </div>
    </div>

    <div class="p-4 space-y-4">
      <div id="inv-sim-chart" class="w-full h-[270px] sm:h-[310px]"></div>
      <div id="inv-sim-cards" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 text-xs font-mono">
        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-slate-400">Click Simulate to run all 5 scenario cases.</div>
      </div>
    </div>
  </section>

</div>
