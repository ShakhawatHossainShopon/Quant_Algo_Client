<?php declare(strict_types=1); ?>
<div id="tab-capital-app-setup" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-app-setup' ? '' : ' hidden') ?>">
  <!-- Header -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">App Setup</h2>
        <span data-cap-account-badge class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-mono font-bold">MT5 · —</span>
      </div>
      <p class="text-xs text-slate-500 mt-0.5">Set the App Capital from your Live MT5 Balance — all allocations &amp; budgets will run on this amount.</p>
    </div>
    <div class="flex items-center gap-2">
      <span data-cap-updated class="text-[11px] font-mono text-slate-400">Updated —</span>
      <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition">Refresh</button>
    </div>
  </div>

  <!-- Top 3 KPI Cards -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Live MT5 Balance</div>
      <div id="app-setup-mt5-bal" class="mt-1 text-2xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      <div id="app-setup-mt5-eq" class="mt-1 text-[11px] font-mono text-slate-500">Equity: $0.00</div>
    </div>

    <div class="bg-white rounded-xl border border-indigo-200/90 p-4 shadow-xs">
      <div class="flex items-center justify-between gap-2">
        <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">App Capital</span>
        <span id="app-setup-mode-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-[10px] font-mono font-bold text-indigo-700">AUTO (MT5)</span>
      </div>
      <div id="app-setup-fixed-cap" class="mt-1 text-2xl font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
      <div id="app-setup-fixed-sub" class="mt-1 text-[11px] font-mono text-slate-500">Base: $0.00 · Reserve Added: $0.00</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">MT5 Unallocated Reserve</div>
      <div id="app-setup-reserve" class="mt-1 text-2xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      <div id="app-setup-reserve-sub" class="mt-1 text-[11px] font-mono text-slate-500">Held outside App Capital</div>
    </div>
  </div>

  <!-- 1. Simple App Capital Input -->
  <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-indigo-100 bg-indigo-50/40">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Set App Capital</h3>
      <p class="text-[11px] text-slate-500 mt-0.5">Enter how much of your MT5 Balance you want to allocate to this app (e.g. $1,000 out of $4,000).</p>
    </div>

    <form id="form-app-setup" class="p-4 space-y-4">
      <div class="max-w-lg space-y-2">
        <div class="flex items-center justify-between">
          <label for="app-setup-capital-input" class="text-[11px] font-bold uppercase tracking-wider text-slate-600">App Capital (USD)</label>
          <div class="flex items-center gap-1.5">
            <button type="button" id="btn-app-cap-50" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-mono font-bold text-slate-700 transition">50% MT5</button>
            <button type="button" id="btn-app-cap-100" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-mono font-bold text-slate-700 transition">100% MT5</button>
            <button type="button" id="btn-app-cap-clear" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-rose-100 text-[10px] font-mono font-bold text-slate-600 hover:text-rose-700 transition">Auto</button>
          </div>
        </div>
        <div class="flex items-center gap-2.5">
          <div class="relative flex-1">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm font-mono font-bold text-slate-400">$</span>
            <input id="app-setup-capital-input" type="number" step="0.01" min="0" placeholder="e.g. 1000 (blank = Full MT5)" class="w-full pl-7 pr-3 py-2.5 rounded-lg border border-slate-300 bg-white font-mono text-base font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <button type="submit" id="btn-app-setup-save" class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition whitespace-nowrap">Save App Capital</button>
        </div>
        <p id="app-setup-cap-hint" class="text-[11px] font-mono text-slate-500">Must be &le; Live MT5 Balance. Leave blank or 0 to use full MT5 Balance.</p>
      </div>
      <div id="app-setup-ratio-preview" class="rounded-lg border border-indigo-100 bg-indigo-50/40 px-3 py-2 text-[11px] font-mono text-indigo-900">
        Default Reset Ratio (30/20/30/10/5 + 5% Free): Enter App Capital (e.g. $1,000) to preview
      </div>
    </form>
  </section>

  <!-- 2. Safe Fresh Reset -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Full Fresh Reset</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Wipes all old profits, trade history, ledger &amp; budgets to $0.00 and starts fresh with your App Capital above. Requires 0 Algo Clients &amp; 0 Open Positions.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <span id="app-setup-algo-badge" class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">Algo Clients: —</span>
        <span id="app-setup-open-pos-badge" class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">Open Positions: —</span>
      </div>
    </div>

    <div class="p-4 flex flex-wrap items-center justify-between gap-3">
      <span id="ca-aligned-pnl-badge" class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">Actual MT5 PnL: —</span>
      <button type="button" id="btn-ca-fresh-reset" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-bold transition">Reset &amp; Start Fresh</button>
    </div>
  </section>
</div>
