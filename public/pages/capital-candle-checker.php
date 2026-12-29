<?php declare(strict_types=1); ?>
<div id="tab-capital-candle-checker" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-candle-checker' ? '' : ' hidden') ?>">

  <!-- Hero Terminal Card -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono text-[10px] font-extrabold uppercase tracking-wider">Time Matrix</span>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Real-Time Time &amp; Candle Checker</h2>
        <span id="cc-status-badge" class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold uppercase text-slate-500">NO ACTIVE CHECK-IN</span>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <span id="cc-clock-bdt" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 font-mono text-[11px] font-semibold text-slate-700">BDT —</span>
        <span id="cc-clock-ny" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 font-mono text-[11px] font-semibold text-indigo-700">NY —</span>
        <button type="button" id="cc-btn-bell-toggle" class="px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-[11px] font-bold transition">🔔 15x Bell: ON</button>
        <button type="button" id="cc-btn-test-bell" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-600 transition">Test Bell</button>
      </div>
    </div>

    <!-- 4 Live Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-slate-200/80 bg-white">
      <div class="p-4 flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Candle Progress</span>
          <span id="cc-progress-meta" class="text-[11px] font-mono font-bold text-slate-600">0.0% (0s / 300s)</span>
        </div>
        <div class="mt-2.5 w-full bg-slate-100 border border-slate-200 rounded-full h-2.5 overflow-hidden">
          <div id="cc-progress-bar" class="bg-emerald-500 h-full transition-all duration-300" style="width: 0%"></div>
        </div>
      </div>

      <div class="p-4 flex flex-col justify-between">
        <span id="cc-candle-header" class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">M5 Candles</span>
        <div id="cc-live-candles" class="mt-1 text-2xl font-extrabold font-mono text-emerald-700 tabular-nums">—</div>
      </div>

      <div class="p-4 flex flex-col justify-between">
        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Elapsed Time (Live)</span>
        <div id="cc-live-elapsed" class="mt-1 text-base sm:text-lg font-extrabold font-mono text-indigo-700 tabular-nums">—</div>
      </div>

      <div class="p-4 flex flex-col justify-between">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Check-In Time (BDT)</span>
        <div id="cc-live-checkin" class="mt-1 text-base sm:text-lg font-extrabold font-mono text-slate-900 tabular-nums">—</div>
      </div>
    </div>

    <!-- Timeframe Switcher + All-TF Strip -->
    <div id="cc-active-panel" class="hidden border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5" id="cc-tf-buttons">
          <button type="button" data-cc-tf="m1" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">1 Min</button>
          <button type="button" data-cc-tf="m2" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">2 Min</button>
          <button type="button" data-cc-tf="m3" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">3 Min</button>
          <button type="button" data-cc-tf="m5" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">5 Min</button>
          <button type="button" data-cc-tf="m15" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">15 Min</button>
          <button type="button" data-cc-tf="h1" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">1 Hour</button>
          <button type="button" data-cc-tf="h4" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">4 Hour</button>
        </div>
        <span class="text-xs font-mono text-slate-500">
          Viewing: <strong id="cc-view-label" class="text-indigo-700 uppercase">M5</strong> Candles
        </span>
      </div>

      <!-- Compact Multi-TF Formed Candle Matrix -->
      <div class="grid grid-cols-4 sm:grid-cols-7 gap-2" id="cc-matrix-grid"></div>
    </div>

    <!-- Check-In Controls -->
    <div class="border-t border-slate-100 px-4 py-4 bg-white flex flex-wrap items-center justify-between gap-3">
      <form id="cc-custom-form" class="flex flex-wrap items-center gap-2.5">
        <label for="cc-custom-time" class="text-xs font-bold text-slate-700">Custom Time (BDT):</label>
        <input type="time" id="cc-custom-time" required class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-mono font-semibold text-slate-800 focus:border-indigo-500 outline-none" />
        <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Checking</button>
      </form>

      <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="cc-btn-now" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">Check-In Now (Hour Start)</button>
        <button type="button" id="cc-btn-clear" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition">Clear</button>
      </div>
    </div>
  </section>

</div>
