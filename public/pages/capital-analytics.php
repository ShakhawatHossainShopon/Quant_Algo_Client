<?php declare(strict_types=1); ?>
<div id="tab-capital-analytics" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-analytics' ? '' : ' hidden') ?>">

  <!-- Header & Mode Strip -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Capital Allocation &amp; Analytics</h2>
        <span id="cap-account-mode-pill" class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span id="cap-last-updated" class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" id="btn-cap-refresh" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
      </div>
    </div>

    <!-- 4 Treasury KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/80 bg-white">
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Live MT5 Balance &amp; Equity</div>
        <div id="cap-kpi-balance" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="cap-kpi-equity" class="mt-1 text-xs font-mono text-slate-500 tabular-nums">Equity: $0.00</div>
      </div>

      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Allocated vs Available Pool</div>
        <div id="cap-kpi-allocated" class="mt-1 text-xl font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
        <div id="cap-kpi-available" class="mt-1 text-xs font-mono text-emerald-700 font-semibold tabular-nums">Available: $0.00</div>
      </div>

      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Payouts · Deposits · Principal</div>
        <div id="cap-kpi-payouts" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="cap-kpi-principal" class="mt-1 text-xs font-mono text-slate-500 tabular-nums">Dep: $0.00 · Net: $0.00</div>
      </div>

      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Trading PnL &amp; True Growth</div>
        <div id="cap-kpi-pnl" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="cap-kpi-growth" class="mt-1 text-xs font-mono text-slate-500 tabular-nums">True Growth: $0.00</div>
      </div>
    </div>
  </section>

  <!-- Desk Performance Breakdown & Allocation Bar -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Desk Allocation &amp; Performance Breakdown</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Live Conservation-of-Money capital split across active desks</p>
      </div>
      <div class="flex flex-wrap items-center gap-1.5">
        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-semibold text-slate-500">
          Investment <span class="px-1 py-0.2 rounded bg-white text-[9px] font-bold uppercase text-slate-400 border border-slate-200">Coming Next</span>
        </span>
        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-semibold text-slate-500">
          Hedge Trading <span class="px-1 py-0.2 rounded bg-white text-[9px] font-bold uppercase text-slate-400 border border-slate-200">Coming Next</span>
        </span>
      </div>
    </div>

    <div class="p-4 space-y-4">
      <!-- Allocation Bar -->
      <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono">
          <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-1.5 text-slate-700 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-indigo-600"></span>Algo: <strong id="cap-bar-algo-lbl">$0.00 (0%)</strong></span>
            <span class="inline-flex items-center gap-1.5 text-slate-700 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-600"></span>Manual: <strong id="cap-bar-manual-lbl">$0.00 (0%)</strong></span>
            <span class="inline-flex items-center gap-1.5 text-slate-500 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-slate-200 border border-slate-300"></span>Reserve: <strong id="cap-bar-avail-lbl">$0.00 (0%)</strong></span>
          </div>
          <span id="cap-bar-util-pct" class="text-slate-500 font-bold">0% Utilized</span>
        </div>
        <div class="w-full h-3 rounded-full bg-slate-100 border border-slate-200/80 overflow-hidden flex">
          <div id="cap-bar-algo" class="h-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
          <div id="cap-bar-manual" class="h-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
        </div>
      </div>

      <!-- Algo vs Manual Comparison Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
        <!-- Algo Desk Card -->
        <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
              <h4 class="text-xs sm:text-sm font-extrabold text-slate-900">Algo Clients Desk</h4>
            </div>
            <span id="cap-algo-count-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0 Clients</span>
          </div>
          <div class="grid grid-cols-2 gap-2.5 font-mono text-xs">
            <div class="rounded-lg bg-white border border-slate-200/80 p-2.5">
              <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Allocated / Valuation</div>
              <div id="cap-algo-val" class="font-extrabold text-slate-900 mt-0.5">$0.00</div>
              <div id="cap-algo-alloc" class="text-[10px] text-slate-500">Start: $0.00</div>
            </div>
            <div class="rounded-lg bg-white border border-slate-200/80 p-2.5">
              <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Net PnL</div>
              <div id="cap-algo-net" class="font-extrabold text-slate-900 mt-0.5">$0.00</div>
              <div id="cap-algo-pnl-split" class="text-[10px] text-slate-500">Real: $0 · Flt: $0</div>
            </div>
          </div>
          <div id="cap-algo-stats" class="text-[11px] font-mono text-slate-600 flex items-center justify-between">
            <span>Trades: 0 (0 Wins)</span>
            <span>Win Rate: 0.0%</span>
          </div>
        </div>

        <!-- Manual Desk Card -->
        <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
              <h4 class="text-xs sm:text-sm font-extrabold text-slate-900">Manual Trade Desk</h4>
            </div>
            <span id="cap-manual-tier-pill" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">Tier: —</span>
          </div>
          <div class="grid grid-cols-2 gap-2.5 font-mono text-xs">
            <div class="rounded-lg bg-white border border-slate-200/80 p-2.5">
              <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Allocated / Valuation</div>
              <div id="cap-manual-val" class="font-extrabold text-slate-900 mt-0.5">$0.00</div>
              <div id="cap-manual-alloc" class="text-[10px] text-slate-500">Start: $0.00</div>
            </div>
            <div class="rounded-lg bg-white border border-slate-200/80 p-2.5">
              <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Net PnL</div>
              <div id="cap-manual-net" class="font-extrabold text-slate-900 mt-0.5">$0.00</div>
              <div id="cap-manual-pnl-split" class="text-[10px] text-slate-500">Real: $0 · Flt: $0</div>
            </div>
          </div>
          <div id="cap-manual-stats" class="text-[11px] font-mono text-slate-600 flex items-center justify-between">
            <span>Trades: 0 (0 Wins)</span>
            <span>Win Rate: 0.0%</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Central Capital Control Panel -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Central Capital Control Panel</h3>
      <p class="text-[11px] text-slate-500 mt-0.5">Adjust Manual Desk and individual Algo Client capital budgets using live Conservation-of-Money guards</p>
    </div>

    <div class="p-4 space-y-4">
      <!-- Manual Desk Allocation Form -->
      <form id="form-cap-manual-alloc" class="rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-3.5 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div class="min-w-0">
          <div class="text-xs font-extrabold text-slate-900">Manual Trade Desk Budget</div>
          <div id="cap-manual-ctrl-sub" class="text-[11px] font-mono text-slate-600 mt-0.5">Current Allocated: $0.00 · Max Available: $0.00</div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <div class="relative">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="cap-manual-alloc-input" type="number" step="any" min="1" required class="w-32 pl-6 pr-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="200.00" />
          </div>
          <button type="submit" id="btn-cap-manual-save" class="px-3.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">Update Manual</button>
        </div>
      </form>

      <!-- Individual Algo Clients Allocation List -->
      <div>
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Individual Algo Client Budgets</div>
        <div id="cap-algo-control-list" class="text-xs text-slate-400 font-mono py-3 text-center">
          Loading algo clients…
        </div>
      </div>
    </div>
  </section>

  <!-- Payouts & Deposits Ledger -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Payouts &amp; Deposits Ledger</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Track broker withdrawals and capital injections to calculate true account growth</p>
      </div>
      <span id="cap-ledger-count-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Entries</span>
    </div>

    <div class="p-4 space-y-4">
      <!-- Record New Entry Form -->
      <form id="form-cap-ledger" class="rounded-xl border border-slate-200/90 bg-slate-50/60 p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
        <label class="lg:col-span-2 block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Type</span>
          <select id="cap-ledger-type" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-900">
            <option value="PAYOUT">PAYOUT (Withdraw)</option>
            <option value="DEPOSIT">DEPOSIT (Add Funds)</option>
          </select>
        </label>
        <label class="lg:col-span-2 block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Amount (USD)</span>
          <input id="cap-ledger-amount" type="number" step="0.01" min="0.01" required placeholder="100.00" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
        </label>
        <label class="lg:col-span-2 block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Method</span>
          <input id="cap-ledger-method" type="text" maxlength="80" placeholder="USDT / Bank" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900" />
        </label>
        <label class="lg:col-span-2 block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Date</span>
          <input id="cap-ledger-date" type="date" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs text-slate-900" />
        </label>
        <label class="lg:col-span-2 block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Note</span>
          <input id="cap-ledger-note" type="text" maxlength="240" placeholder="Weekly profit payout" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900" />
        </label>
        <div class="lg:col-span-2">
          <button type="submit" id="btn-cap-ledger-submit" class="w-full px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition">Record Entry</button>
        </div>
      </form>

      <!-- Responsive Entries Container -->
      <div id="cap-ledger-list" class="text-xs text-slate-400 font-mono py-4 text-center">
        No payouts or deposits recorded yet.
      </div>
    </div>
  </section>

</div>
