<?php declare(strict_types=1); ?>
<div id="tab-investment-long-term" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-long-term' ? '' : ' hidden') ?>">

  <!-- Header & Long-Term Tier Budget Bar -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Long-Term Portfolio (MN1/W1)</h2>
          <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">Magic #830001</span>
          <span id="lt-dry-powder-pill" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">20% Dry Powder Target</span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Multi-Basket Long-Term Manager · Max 5 Active Slots/Basket · Guided Human-in-the-Loop Execution</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" id="btn-lt-refresh-watcher" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-semibold text-indigo-700">Refresh Watcher</button>
        <button type="button" data-inv-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Refresh</button>
      </div>
    </div>

    <div class="mt-4 pt-3.5 border-t border-slate-100">
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
        <span id="lt-tier-budget-summary" class="font-semibold text-slate-700">Long-Term Allocated: $0.00 / $0.00</span>
        <strong id="lt-tier-budget-remaining" class="text-emerald-700">$0.00 Remaining</strong>
      </div>
      <div class="mt-2 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
        <div id="lt-tier-budget-bar" class="h-full rounded-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
      </div>
    </div>
  </section>

  <!-- Multiple Long-Term Baskets Selector + Create Form -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Long-Term Baskets</h3>
      <form id="form-lt-create-basket" class="flex flex-wrap items-center gap-2">
        <input id="lt-new-basket-name" type="text" maxlength="60" required placeholder="Basket Name (e.g. Core Macro)" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-900 w-44" />
        <input id="lt-new-basket-budget" type="number" step="0.01" min="0" required placeholder="Budget $" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 w-24" />
        <button type="submit" class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">+ Create Basket</button>
      </form>
    </div>
    <div id="lt-baskets-strip" class="p-3 flex flex-wrap gap-2 text-xs font-mono text-slate-500">
      No Long-Term baskets created yet.
    </div>
  </section>

  <!-- Active Basket Slots (Max 5) + Guided Position Open -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-8 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <div>
          <h3 id="lt-active-basket-title" class="text-xs sm:text-sm font-extrabold text-slate-900">Active Basket Slots (0 / 5)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Weight bars vs target weight · User decides Add, Trim, Hedge Lock, or Close</p>
        </div>
        <span id="lt-slots-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0 / 5 Slots</span>
      </div>
      <div id="lt-active-slots" class="p-4 space-y-3 text-xs text-slate-400 font-mono text-center">
        Select or create a basket to manage its 5 active slots.
      </div>
    </section>

    <!-- Guided Open Position Form (Human-in-the-Loop) -->
    <section class="lg:col-span-4 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Guided Slot Entry</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">User-approved execution only (no autopilot)</p>
      </div>
      <form id="form-lt-open-pos" class="p-4 space-y-2.5">
        <label class="block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Asset (from Active List)</span>
          <select id="lt-open-symbol" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900"></select>
        </label>
        <div class="grid grid-cols-2 gap-2">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Direction</span>
            <select id="lt-open-dir" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-900">
              <option value="BUY">BUY</option>
              <option value="SELL">SELL</option>
            </select>
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Volume (Lot)</span>
            <input id="lt-open-vol" type="number" step="0.01" min="0.01" value="0.01" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          </label>
        </div>
        <div class="grid grid-cols-2 gap-2">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Allocated ($)</span>
            <input id="lt-open-alloc" type="number" step="0.01" min="1" value="50" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Target Wt %</span>
            <input id="lt-open-weight" type="number" step="0.5" min="1" max="35" value="16" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          </label>
        </div>
        <button type="submit" class="w-full px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition">Open Guided Position</button>
      </form>
    </section>
  </div>

  <!-- Separate Hedged / Locked Positions Bucket (OUTSIDE the 5 Active Slots) -->
  <section class="bg-white rounded-xl border border-amber-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-amber-100 bg-amber-50/60">
      <div>
        <div class="flex items-center gap-2">
          <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Hedged / Locked Positions Bucket</h3>
          <span class="px-2 py-0.5 rounded bg-white border border-amber-200 font-mono text-[10px] font-bold text-amber-800">Outside 5 Active Slots · 0 Net Exposure</span>
        </div>
        <p class="text-[11px] text-slate-600 mt-0.5">Locked positions free up active slots. Offset &amp; Close once active profit covers locked loss.</p>
      </div>
      <span id="lt-hedge-count-pill" class="px-2 py-0.5 rounded bg-amber-100 font-mono text-[10px] font-bold text-amber-900">0 Locked</span>
    </div>

    <div class="p-4 space-y-3">
      <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-3">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
          <span id="lt-recovery-lbl" class="text-slate-700 font-semibold">Active Profit: $0.00 vs Locked Hedge Loss: $0.00</span>
          <strong id="lt-recovery-pct" class="text-emerald-700">0% Covered</strong>
        </div>
        <div class="mt-1.5 h-2 w-full rounded-full bg-slate-200 overflow-hidden">
          <div id="lt-recovery-bar" class="h-full rounded-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
        </div>
      </div>

      <div id="lt-hedges-list" class="text-xs text-slate-400 font-mono text-center py-3">
        No hedged / locked positions in this bucket.
      </div>
    </div>
  </section>

  <!-- Continuous AI/ML Portfolio Watcher Panel -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Continuous AI / ML Portfolio Watcher</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Advisory alerts only (Drift, Weakness, Correlation Spike, Hedge Recovery) — User Decides</p>
      </div>
      <span id="lt-alerts-count-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Alerts</span>
    </div>
    <div id="lt-alerts-list" class="p-4 space-y-2.5 text-xs text-slate-400 font-mono text-center">
      No active advisory alerts. Click "Refresh Watcher" to scan open baskets.
    </div>
  </section>

</div>
