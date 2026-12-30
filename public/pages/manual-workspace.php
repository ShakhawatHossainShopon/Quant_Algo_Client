<?php declare(strict_types=1); ?>
<div id="tab-manual-workspace" class="space-y-3.5 max-w-full overflow-x-hidden<?= ($activeTab === 'manual-workspace' ? '' : ' hidden') ?>">

  <!-- Compact Top Header & Daily 3 AM BDT Reset Bar -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-3.5 sm:p-4 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Daily Workspace</h2>
          <span id="mw-trading-day" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">Day —</span>
          <span id="mw-reset-countdown" class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 font-mono text-[10px] font-bold text-amber-800">Resets 3:00 AM BDT</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-0.5">Manual pre-session scanner · Daily statuses reset at <strong>3:00 AM BDT</strong> · <strong>Bias (UP / DOWN)</strong> stays saved permanently</p>
      </div>
      <div class="flex items-center gap-1.5 shrink-0">
        <button type="button" id="btn-mw-reset-today" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-600 transition" title="Reset today's daily statuses without changing Bias">Reset Today</button>
        <button type="button" id="btn-mw-toggle-add" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-xs">+ Add Asset</button>
      </div>
    </div>

    <!-- Daily Prep Progress Strip -->
    <div class="space-y-1.5">
      <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono">
        <span id="mw-progress-label" class="font-semibold text-slate-700">Reviewed: 0 / 0</span>
        <div class="flex flex-wrap items-center gap-2 text-[10px]">
          <span class="text-emerald-700 font-bold">Interested: <strong id="mw-cnt-interested">0</strong></span>
          <span class="text-slate-300">·</span>
          <span class="text-indigo-700 font-bold">Traded: <strong id="mw-cnt-traded">0</strong></span>
          <span class="text-slate-300">·</span>
          <span class="text-slate-500 font-semibold">Not Interested: <strong id="mw-cnt-not">0</strong></span>
          <span class="text-slate-300">·</span>
          <span class="text-amber-700 font-semibold">Pending: <strong id="mw-cnt-pending">0</strong></span>
        </div>
      </div>
      <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
        <div id="mw-progress-bar" class="h-full rounded-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
      </div>
    </div>

    <!-- Collapsible Add / Edit Asset Drawer -->
    <form id="form-mw-asset" class="hidden pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
      <input type="hidden" id="mw-form-id" value="" />
      <label class="sm:col-span-3 block">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Asset Symbol</span>
        <input id="mw-form-symbol" type="text" maxlength="32" required placeholder="e.g. XAUUSD, BTCUSD, US30" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold uppercase text-slate-900 focus:border-slate-900 focus:outline-none" />
      </label>
      <label class="sm:col-span-5 block">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">TradingView Chart Link</span>
        <input id="mw-form-tv" type="text" maxlength="1000" placeholder="https://www.tradingview.com/chart/..." class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 focus:border-slate-900 focus:outline-none" />
      </label>
      <label class="sm:col-span-2 block">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Bias (Permanent)</span>
        <select id="mw-form-bias" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-900 focus:border-slate-900 focus:outline-none">
          <option value="neutral">— Neutral</option>
          <option value="up">&#9650; UP (Bullish)</option>
          <option value="down">&#9660; DOWN (Bearish)</option>
        </select>
      </label>
      <div class="sm:col-span-2 flex items-center gap-1.5">
        <button type="submit" id="btn-mw-save" class="flex-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Save</button>
        <button type="button" id="btn-mw-cancel" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition">Cancel</button>
      </div>
    </form>
  </section>

  <!-- Section 1: Today's Active Focus (Interested Assets Only) -->
  <section id="mw-focus-section" class="hidden bg-white rounded-xl border border-emerald-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 border-b border-emerald-100 bg-emerald-50/50">
      <div class="flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
        <h3 class="text-xs font-extrabold text-slate-900">Interested Today — Active Focus</h3>
      </div>
      <span id="mw-focus-pill" class="px-2 py-0.5 rounded bg-emerald-100 font-mono text-[10px] font-bold text-emerald-800">0 Selected</span>
    </div>
    <div id="mw-focus-grid" class="p-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
  </section>

  <!-- Section 2: All My Assets — Daily Scan Board -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-1" id="mw-filter-bar">
        <button type="button" data-mw-filter="all" class="mw-flt-btn px-2.5 py-1 rounded-md text-[11px] font-bold bg-slate-900 text-white transition">All</button>
        <button type="button" data-mw-filter="pending" class="mw-flt-btn px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:bg-slate-200/70 transition">Pending</button>
        <button type="button" data-mw-filter="interested" class="mw-flt-btn px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:bg-slate-200/70 transition">Interested</button>
        <button type="button" data-mw-filter="traded" class="mw-flt-btn px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:bg-slate-200/70 transition">Traded</button>
        <button type="button" data-mw-filter="not_interested" class="mw-flt-btn px-2.5 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:bg-slate-200/70 transition">Not Interested Today</button>
      </div>
      <span id="mw-total-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Assets</span>
    </div>

    <div id="mw-assets-list" class="divide-y divide-slate-100">
      <div class="p-8 text-center text-xs text-slate-400 font-mono">Loading Daily Workspace…</div>
    </div>
  </section>

</div>
