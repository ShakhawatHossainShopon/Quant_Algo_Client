<?php declare(strict_types=1); ?>
<div id="tab-investment-analysis-short" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-analysis-short' ? '' : ' hidden') ?>">

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Short-Term Strategy: Tactical Swing &amp; Pullback Timing (D1/H4)</h2>
          <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">2W – 3M Horizon</span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">D1 Trend + H4 RSI(14) Pullback Timing + ATR Swing SL/TP R:R + Spread/ATR Cost Filter + ML Swing Cont % (No M15 Scalping, No GOLD)</p>
      </div>
      <button type="button" data-tier-scan="SHORT_TERM" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition">Run Short-Term Scan</button>
    </div>
  </section>

  <!-- Per-Asset Short-Term Intelligence Grid -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Per-Asset Tactical Swing &amp; H4 RSI Grid (D1/H4)</h3>
      <span id="an-st-count-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Assets</span>
    </div>
    <div id="an-st-asset-grid" class="p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-xs text-slate-400 font-mono">
      Click "Run Short-Term Scan" to analyze D1/H4 swing pullbacks.
    </div>
  </section>

  <!-- Interactive Short-Term Top-5 Basket Builder + Donut -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Short-Term Top-5 Swing Basket Builder</h3>
        <p id="an-st-sug-summary" class="text-[11px] text-slate-500 mt-0.5">Load D1/H4 Top-5 Tactical Swing Basket or customize weights (20% Dry Powder)</p>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" id="btn-st-load-top5" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-semibold text-indigo-700">Load Top-5 Suggestion</button>
        <button type="button" id="btn-st-save-basket" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">Save to Short-Term Basket</button>
      </div>
    </div>
    <div class="p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
      <div class="lg:col-span-4 flex flex-col items-center justify-center">
        <div id="st-basket-donut" class="w-44 h-44"></div>
      </div>
      <div id="st-builder-rows" class="lg:col-span-8 space-y-2 text-xs font-mono text-slate-500">
        Loading Short-Term Top-5 suggestion…
      </div>
    </div>
  </section>

  <!-- Multi-Horizon Short-Term Simulator -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Short-Term Multi-Horizon Simulator (1W · 2W · 1M · 2M · 3M)</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">5 Scenario Cases: Base · Bull · Crash Blip (-15%/-25%) · Choppy · What-If</p>
      </div>
      <div class="flex flex-wrap items-center gap-1.5">
        <div class="inline-flex p-0.5 rounded-lg bg-slate-200/70" id="st-sim-horizons">
          <button type="button" data-st-sim-h="1W" class="st-sim-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">1W</button>
          <button type="button" data-st-sim-h="2W" class="st-sim-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">2W</button>
          <button type="button" data-st-sim-h="1M" class="st-sim-btn px-2 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs">1M</button>
          <button type="button" data-st-sim-h="2M" class="st-sim-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">2M</button>
          <button type="button" data-st-sim-h="3M" class="st-sim-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600">3M</button>
        </div>
        <input id="st-sim-capital" type="number" min="10" step="10" value="300" class="w-24 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
        <button type="button" id="btn-st-run-sim" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Simulate</button>
      </div>
    </div>
    <div class="p-4 space-y-4">
      <div id="st-sim-chart" class="w-full h-[270px] sm:h-[310px]"></div>
      <div id="st-sim-cards" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 text-xs font-mono">
        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-slate-400">Click Simulate to run Short-Term scenarios.</div>
      </div>
    </div>
  </section>

</div>
