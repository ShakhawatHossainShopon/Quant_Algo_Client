<?php declare(strict_types=1); ?>
<div id="tab-bar-watch" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'bar-watch' ? '' : ' hidden') ?>">

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono text-[10px] font-extrabold uppercase tracking-wider">Bar Watch</span>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Real-Time Time &amp; Candle Matrix</h2>
        <span id="bw-status-badge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold uppercase text-slate-500">STOPPED · NO CHECK-IN</span>
        <span id="bw-save-feedback" class="hidden text-[11px] font-semibold text-emerald-700"></span>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <span id="bw-clock-bdt" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 font-mono text-[11px] font-semibold text-slate-700">BDT —</span>
        <span id="bw-clock-ny" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 font-mono text-[11px] font-semibold text-indigo-700">NY —</span>
        <button type="button" id="bw-btn-bell-toggle" class="px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-[11px] font-bold transition">🔔 15x Bell: ON</button>
        <button type="button" id="bw-btn-test-bell" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-600 transition">Test Bell</button>
      </div>
    </div>

    <!-- 4 Live Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-slate-200/80 bg-white">
      <div class="p-4 flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Candle Progress</span>
          <span id="bw-progress-meta" class="text-[11px] font-mono font-bold text-slate-600">0.0% (0s / 300s)</span>
        </div>
        <div class="mt-2.5 w-full bg-slate-100 border border-slate-200 rounded-full h-2.5 overflow-hidden">
          <div id="bw-progress-bar" class="bg-emerald-500 h-full transition-all duration-300" style="width: 0%"></div>
        </div>
      </div>

      <div class="p-4 flex flex-col justify-between">
        <span id="bw-candle-header" class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">M5 Candles</span>
        <div id="bw-live-candles" class="mt-1 text-2xl font-extrabold font-mono text-emerald-700 tabular-nums">—</div>
      </div>

      <div class="p-4 flex flex-col justify-between">
        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Elapsed Time (Live)</span>
        <div id="bw-live-elapsed" class="mt-1 text-base sm:text-lg font-extrabold font-mono text-indigo-700 tabular-nums">—</div>
      </div>

      <div class="p-4 flex flex-col justify-between">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Check-In Time (BDT)</span>
        <div id="bw-live-checkin" class="mt-1 text-base sm:text-lg font-extrabold font-mono text-slate-900 tabular-nums">—</div>
      </div>
    </div>

    <!-- Timeframe Switcher + 6-TF Matrix -->
    <div id="bw-active-panel" class="hidden border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5" id="bw-tf-buttons">
          <button type="button" data-bw-tf="m1" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">1 Min</button>
          <button type="button" data-bw-tf="m3" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">3 Min</button>
          <button type="button" data-bw-tf="m5" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">5 Min</button>
          <button type="button" data-bw-tf="m15" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">15 Min</button>
          <button type="button" data-bw-tf="m30" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">30 Min</button>
          <button type="button" data-bw-tf="h1" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">1 Hour</button>
          <button type="button" data-bw-tf="h4" class="px-3 py-1.5 rounded-lg border text-xs font-bold transition">4 Hour</button>
        </div>
        <span class="text-xs font-mono text-slate-500">
          Viewing: <strong id="bw-view-label" class="text-indigo-700 uppercase">M5</strong> Candles (🔔 15x Bell)
        </span>
      </div>

      <div class="grid grid-cols-3 sm:grid-cols-7 gap-2" id="bw-matrix-grid"></div>
    </div>

    <!-- Check-In Settings Controls -->
    <div class="border-t border-slate-100 px-4 py-4 bg-white flex flex-wrap items-center justify-between gap-3">
      <form id="bw-custom-form" class="flex flex-wrap items-center gap-2.5">
        <label for="bw-custom-time" class="text-xs font-bold text-slate-700">Custom Time (BDT):</label>
        <input type="time" id="bw-custom-time" required class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-mono font-semibold text-slate-800 focus:border-indigo-500 outline-none" />
        <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Checking</button>
      </form>

      <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="bw-btn-now" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">Check-In Now</button>
        <button type="button" id="bw-btn-clear" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition">Clear</button>
      </div>
    </div>
  </section>

</div>
