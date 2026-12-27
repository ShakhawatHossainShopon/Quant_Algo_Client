<?php declare(strict_types=1); ?>
<div id="tab-capital-app-setup" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-app-setup' ? '' : ' hidden') ?>">
  <!-- Header -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">App Setup</h2>
        <span data-cap-account-badge class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-mono font-bold">MT5 · —</span>
      </div>
      <p class="text-xs text-slate-500 mt-0.5">Configure Fixed Risk Capital ceiling, Max DD % Notional Account Size, Starting Baseline &amp; Safe Fresh Reset</p>
    </div>
    <div class="flex items-center gap-2">
      <span data-cap-updated class="text-[11px] font-mono text-slate-400">Updated —</span>
      <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition">Refresh</button>
    </div>
  </div>

  <!-- Top 4 KPI Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Live MT5 Balance</div>
      <div id="app-setup-mt5-bal" class="mt-1 text-2xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      <div id="app-setup-mt5-eq" class="mt-1 text-[11px] font-mono text-slate-500">Equity: $0.00</div>
    </div>

    <div class="bg-white rounded-xl border border-indigo-200/90 p-4 shadow-xs">
      <div class="flex items-center justify-between gap-2">
        <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">App Trading Capital</span>
        <span id="app-setup-mode-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-[10px] font-mono font-bold text-indigo-700">AUTO (MT5)</span>
      </div>
      <div id="app-setup-fixed-cap" class="mt-1 text-2xl font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
      <div id="app-setup-fixed-sub" class="mt-1 text-[11px] font-mono text-slate-500">Base: $0.00 · Reserve Added: $0.00</div>
    </div>

    <div class="bg-white rounded-xl border border-emerald-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Notional Account Size</div>
      <div id="app-setup-notional" class="mt-1 text-2xl font-extrabold font-mono text-emerald-700 tabular-nums">$0.00</div>
      <div id="app-setup-notional-sub" class="mt-1 text-[11px] font-mono text-slate-500">Max DD: 10.0% · Risk Pool: $0.00</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">MT5 Unallocated Reserve</div>
      <div id="app-setup-reserve" class="mt-1 text-2xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      <div id="app-setup-reserve-sub" class="mt-1 text-[11px] font-mono text-slate-500">Held outside App Capital</div>
    </div>
  </div>

  <!-- 1. Risk Capital & Notional Scaling Configuration -->
  <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-indigo-100 bg-indigo-50/40">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">1. App Risk Capital &amp; Notional Account Setup</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Lock a fixed Risk Capital from your Live MT5 Balance (e.g. $2,000 of $4,000). Department Budgets &amp; Notional Account Size scale from this base.</p>
      </div>
      <span id="prop-hyp-min-wd-pill" class="hidden px-2 py-0.5 rounded bg-white border border-indigo-200 text-[10px] font-mono font-bold text-indigo-700">Min Withdraw: $0</span>
    </div>

    <form id="form-app-setup" class="p-4 space-y-4">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="md:col-span-2 space-y-1.5">
          <div class="flex items-center justify-between">
            <label for="app-setup-capital-input" class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Fixed App Capital (USD)</label>
            <div class="flex items-center gap-1.5">
              <button type="button" id="btn-app-cap-50" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-mono font-bold text-slate-700 transition">50% MT5</button>
              <button type="button" id="btn-app-cap-100" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-mono font-bold text-slate-700 transition">100% MT5</button>
              <button type="button" id="btn-app-cap-clear" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-rose-100 text-[10px] font-mono font-bold text-slate-600 hover:text-rose-700 transition">Auto</button>
            </div>
          </div>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="app-setup-capital-input" type="number" step="0.01" min="0" placeholder="Leave blank or 0 = Full MT5 Balance" class="w-full pl-7 pr-3 py-2 rounded-lg border border-slate-300 bg-white font-mono text-sm font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <p id="app-setup-cap-hint" class="text-[11px] font-mono text-slate-500">Must be &le; Live MT5 Balance. Profit Bucket profits moved to Free Reserve add on top.</p>
        </div>

        <div class="space-y-1.5">
          <label for="prop-hyp-dd-pct" class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Max DD Limit (%)</label>
          <div class="relative">
            <input id="prop-hyp-dd-pct" type="number" step="0.5" min="1" max="100" class="w-full pl-3 pr-7 py-2 rounded-lg border border-slate-300 bg-white font-mono text-sm font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">%</span>
          </div>
          <p class="text-[11px] font-mono text-slate-500">Notional = Capital / (DD% / 100)</p>
        </div>

        <div class="space-y-1.5">
          <label for="prop-hyp-min-withdraw" class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Min Withdraw ($)</label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="prop-hyp-min-withdraw" type="number" step="1" min="0" class="w-full pl-7 pr-3 py-2 rounded-lg border border-slate-300 bg-white font-mono text-sm font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 cursor-pointer pt-0.5">
            <input id="prop-hyp-enabled" type="checkbox" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" checked />
            <span>Enable Notional Scaling</span>
          </label>
        </div>
      </div>

      <!-- Live Notional & DD Status Bar -->
      <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
        <div>
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Effective Risk Capital</div>
          <div id="prop-hyp-real" class="mt-0.5 text-lg font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        </div>
        <div>
          <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Live Notional Account Size</div>
          <div id="prop-hyp-virtual" class="mt-0.5 text-lg font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
        </div>
        <div class="space-y-1.5">
          <div class="flex items-center justify-between text-[11px] font-mono">
            <span id="prop-hyp-dd-label" class="font-bold text-slate-700">DD Used: 0.00%</span>
            <span id="prop-hyp-dd-rem" class="font-bold text-emerald-700">10.00% Left</span>
          </div>
          <div class="h-2 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="prop-hyp-dd-bar" class="h-full bg-rose-600 transition-all duration-300" style="width:0%"></div>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
        <span id="app-setup-live-preview" class="text-[11px] font-mono text-slate-600">Preview: Notional Account Size updates live as you type</span>
        <button type="submit" id="btn-app-setup-save" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">Save App Setup</button>
      </div>
    </form>
  </section>

  <!-- 2. Account Starting Baseline & Safe Fresh Reset -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">2. Account Starting Baseline &amp; Safe Fresh Reset</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Track actual MT5 PnL from a starting balance, or wipe old PnL/ledger history cleanly from zero.</p>
      </div>
      <span id="app-setup-open-pos-badge" class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">Checking open positions…</span>
    </div>

    <div class="p-4 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-semibold text-slate-600">Starting Balance (USD):</span>
        <div class="flex flex-wrap items-center gap-2">
          <div class="relative w-36">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="ca-baseline-input" type="number" step="0.01" min="0" placeholder="e.g. 2000" class="w-full pl-6 pr-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <button type="button" id="btn-ca-set-baseline" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition">Set Baseline</button>
          <button type="button" id="btn-ca-fresh-reset" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-semibold transition">Fresh Start Reset</button>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
        <span id="ca-aligned-pnl-badge" class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">Actual MT5 PnL: —</span>
        <span class="text-[11px] text-slate-500">Fresh Start Reset requires <strong>0 open positions</strong> across MT5, Algo, and Manual desks.</span>
      </div>
    </div>
  </section>
</div>
