<?php declare(strict_types=1); ?>
<div id="tab-trigger-radar" class="space-y-3 max-w-full overflow-x-hidden<?= ($activeTab === 'trigger-radar' ? '' : ' hidden') ?>">

  <!-- Header & Summary Strip -->
  <section class="bg-white rounded-lg border border-slate-200 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 border-b border-slate-200 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2 min-w-0">
        <h2 class="text-xs sm:text-sm font-extrabold tracking-tight text-slate-900">⚡ TRIGGER RADAR · ALL ASSETS</h2>
        <span class="px-1.5 py-0.5 rounded bg-violet-50 border border-violet-200 font-mono text-[10px] font-bold text-violet-700">Live Observation</span>
        <span id="tr-radar-updated" class="text-[10px] font-mono text-slate-500">—</span>
      </div>
      <div class="flex items-center gap-1.5 shrink-0">
        <button type="button" id="btn-tr-radar-refresh" class="mt-touch-btn mt-raw-btn border border-slate-300 bg-white hover:bg-slate-100 text-slate-700">Refresh</button>
        <button type="button" id="btn-tr-radar-go-desk" class="mt-touch-btn mt-raw-btn bg-slate-900 hover:bg-slate-800 text-white">Manual Trade →</button>
      </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 divide-y sm:divide-y-0 divide-x divide-slate-200 bg-white text-[11px]">
      <div class="px-3 py-2">
        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Active Assets</div>
        <div id="tr-kpi-assets" class="font-extrabold font-mono text-slate-900 text-sm mt-0.5">0</div>
      </div>
      <div class="px-3 py-2">
        <div class="text-[9px] font-bold uppercase tracking-wider text-amber-600">Armed POI / MSS</div>
        <div id="tr-kpi-armed" class="font-extrabold font-mono text-amber-700 text-sm mt-0.5">0</div>
      </div>
      <div class="px-3 py-2">
        <div class="text-[9px] font-bold uppercase tracking-wider text-indigo-600">Touched · Wait MSS</div>
        <div id="tr-kpi-touched" class="font-extrabold font-mono text-indigo-700 text-sm mt-0.5">0</div>
      </div>
      <div class="px-3 py-2">
        <div class="text-[9px] font-bold uppercase tracking-wider text-violet-600">Wait 50% Fibo</div>
        <div id="tr-kpi-fibo" class="font-extrabold font-mono text-violet-700 text-sm mt-0.5">0</div>
      </div>
      <div class="px-3 py-2 col-span-2 sm:col-span-1">
        <div class="text-[9px] font-bold uppercase tracking-wider text-emerald-600">Open Positions</div>
        <div id="tr-kpi-open" class="font-extrabold font-mono text-emerald-700 text-sm mt-0.5">0</div>
      </div>
    </div>
  </section>

  <!-- Asset-wise Grouped Cards -->
  <div id="tr-radar-grid" class="space-y-2.5">
    <div class="bg-white rounded-lg border border-slate-200 p-6 text-center text-xs text-slate-400 font-mono">
      Loading asset-wise POI &amp; MSS triggers…
    </div>
  </div>

  <!-- 24-Hour Trigger History Memory (Hidden by default for clean & fast UI) -->
  <section class="bg-white rounded-lg border border-slate-200 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-slate-50/70">
      <div class="flex items-center gap-2 min-w-0">
        <h3 class="text-xs font-extrabold tracking-tight text-slate-800">🕘 TRIGGER HISTORY (24H)</h3>
        <span id="tr-history-count" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0</span>
        <span class="hidden sm:inline text-[10px] font-mono text-slate-400">Auto-expires 24h</span>
      </div>
      <button type="button" id="btn-tr-toggle-history" class="mt-touch-btn px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-[10px] font-bold text-slate-700 transition">Show History ▾</button>
    </div>
    <div id="tr-radar-history" class="hidden border-t border-slate-200 p-3 text-center text-xs text-slate-400 font-mono">
      No trigger history in the last 24 hours.
    </div>
  </section>
</div>
