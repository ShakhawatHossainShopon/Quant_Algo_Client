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
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Department Budgets vs Free Pool</div>
        <div id="cap-kpi-budgeted" class="mt-1 text-xl font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
        <div id="cap-kpi-free-pool" class="mt-1 text-xs font-mono text-emerald-700 font-semibold tabular-nums">Unbudgeted Free: $0.00</div>
      </div>

      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Payouts · Deposits · Principal</div>
        <div id="cap-kpi-payouts" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="cap-kpi-principal" class="mt-1 text-xs font-mono text-slate-500 tabular-nums">Dep: $0.00 · Net: $0.00</div>
      </div>

      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Combined PnL &amp; True Growth</div>
        <div id="cap-kpi-pnl" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="cap-kpi-growth" class="mt-1 text-xs font-mono text-slate-500 tabular-nums">True Growth: $0.00</div>
      </div>
    </div>
  </section>

  <!-- Master Department Budget Allocator (ONLY place allowed to set Department Budgets) -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Master Department Budget Allocator</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Set top-level capital ceilings for each trading department (enforced inside Algo &amp; Manual workspaces)</p>
      </div>
      <span id="cap-master-util-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0% Budgeted</span>
    </div>

    <form id="form-cap-budgets" class="p-4 space-y-4">
      <!-- Total Budgeted / MT5 Balance Bar -->
      <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono">
          <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-1.5 text-slate-700 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-indigo-600"></span>Algo: <strong id="cap-bar-algo-lbl">$0.00</strong></span>
            <span class="inline-flex items-center gap-1.5 text-slate-700 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-600"></span>Manual: <strong id="cap-bar-manual-lbl">$0.00</strong></span>
            <span class="inline-flex items-center gap-1.5 text-slate-500 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span>Inv/Hedge: <strong id="cap-bar-future-lbl">$0.00</strong></span>
            <span class="inline-flex items-center gap-1.5 text-slate-500 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-slate-200 border border-slate-300"></span>Unbudgeted: <strong id="cap-bar-avail-lbl">$0.00</strong></span>
          </div>
          <span id="cap-bar-total-lbl" class="text-slate-700 font-bold">$0.00 / $0.00</span>
        </div>
        <div class="w-full h-3 rounded-full bg-slate-100 border border-slate-200/80 overflow-hidden flex">
          <div id="cap-bar-algo" class="h-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
          <div id="cap-bar-manual" class="h-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
          <div id="cap-bar-future" class="h-full bg-amber-500 transition-all duration-300" style="width:0%"></div>
        </div>
      </div>

      <!-- 4 Department Budget Inputs + Progress Bars -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <!-- Algo Budget -->
        <div class="rounded-xl border border-indigo-200/80 bg-indigo-50/30 p-3 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-slate-900">Algo Budget</span>
            <span id="cap-dept-algo-pct" class="font-mono text-[10px] font-bold text-indigo-700">0% used</span>
          </div>
          <div class="relative">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="cap-budget-algo" type="number" step="0.01" min="0" required class="w-full pl-6 pr-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="cap-dept-algo-bar" class="h-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
          </div>
          <div id="cap-dept-algo-sub" class="text-[10px] font-mono text-slate-500">Used: $0.00 · Rem: $0.00</div>
        </div>

        <!-- Manual Budget -->
        <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/30 p-3 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-slate-900">Manual Budget</span>
            <span id="cap-dept-manual-pct" class="font-mono text-[10px] font-bold text-emerald-700">0%</span>
          </div>
          <div class="relative">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="cap-budget-manual" type="number" step="0.01" min="0" required class="w-full pl-6 pr-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="cap-dept-manual-bar" class="h-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
          </div>
          <div id="cap-dept-manual-sub" class="text-[10px] font-mono text-slate-500">Desk Eq: $0.00 · Tier: —</div>
        </div>

        <!-- Investment Budget (Coming Next) -->
        <div class="rounded-xl border border-slate-200/90 bg-slate-50/60 p-3 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-slate-700">Investment</span>
            <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[9px] font-bold uppercase text-slate-400">Coming Next</span>
          </div>
          <div class="relative">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="cap-budget-investment" type="number" step="0.01" min="0" class="w-full pl-6 pr-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="cap-dept-inv-bar" class="h-full bg-amber-500 transition-all duration-300" style="width:0%"></div>
          </div>
          <div class="text-[10px] font-mono text-slate-400">Reserve pre-allocation</div>
        </div>

        <!-- Hedge Budget (Coming Next) -->
        <div class="rounded-xl border border-slate-200/90 bg-slate-50/60 p-3 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-slate-700">Hedge Trading</span>
            <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[9px] font-bold uppercase text-slate-400">Coming Next</span>
          </div>
          <div class="relative">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="cap-budget-hedge" type="number" step="0.01" min="0" class="w-full pl-6 pr-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="cap-dept-hedge-bar" class="h-full bg-amber-500 transition-all duration-300" style="width:0%"></div>
          </div>
          <div class="text-[10px] font-mono text-slate-400">Reserve pre-allocation</div>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
        <span id="cap-budget-live-check" class="text-[11px] font-mono text-slate-500">Total must be &le; Live MT5 Balance</span>
        <button type="submit" id="btn-cap-save-budgets" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs transition">Save Department Budgets</button>
      </div>
    </form>
  </section>

  <!-- Per-Department Allocation & Performance Breakdown -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Department Performance &amp; Algo Client Breakdown</h3>
      <p class="text-[11px] text-slate-500 mt-0.5">Read-only utilization and PnL tracking across Algo &amp; Manual desks</p>
    </div>

    <div class="p-4 space-y-4">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
        <!-- Algo Desk Summary + Usage Bar -->
        <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
              <h4 class="text-xs sm:text-sm font-extrabold text-slate-900">Algo Clients Department</h4>
            </div>
            <span id="cap-algo-count-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0 Clients</span>
          </div>
          <div class="space-y-1.5">
            <div class="flex items-center justify-between text-[11px] font-mono">
              <span id="cap-algo-usage-lbl" class="text-slate-600">Used: $0.00 / Budget: $0.00</span>
              <strong id="cap-algo-rem-lbl" class="text-indigo-700">$0.00 Remaining</strong>
            </div>
            <div class="h-2 w-full rounded-full bg-slate-200/80 overflow-hidden">
              <div id="cap-algo-usage-bar" class="h-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-2.5 font-mono text-xs">
            <div class="rounded-lg bg-white border border-slate-200/80 p-2.5">
              <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Used Valuation</div>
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

        <!-- Manual Desk Summary -->
        <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
              <h4 class="text-xs sm:text-sm font-extrabold text-slate-900">Manual Trade Department</h4>
            </div>
            <span id="cap-manual-tier-pill" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">Tier: —</span>
          </div>
          <div class="space-y-1.5">
            <div class="flex items-center justify-between text-[11px] font-mono">
              <span id="cap-manual-usage-lbl" class="text-slate-600">Desk Eq: $0.00 / Budget: $0.00</span>
              <strong id="cap-manual-alloc-lbl" class="text-emerald-700">Allocated: $0.00</strong>
            </div>
            <div class="h-2 w-full rounded-full bg-slate-200/80 overflow-hidden">
              <div id="cap-manual-usage-bar" class="h-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-2.5 font-mono text-xs">
            <div class="rounded-lg bg-white border border-slate-200/80 p-2.5">
              <div class="text-[10px] text-slate-400 font-sans font-semibold uppercase">Desk Valuation Equity</div>
              <div id="cap-manual-val" class="font-extrabold text-slate-900 mt-0.5">$0.00</div>
              <div id="cap-manual-alloc" class="text-[10px] text-slate-500">Budget: $0.00</div>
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

      <!-- Read-Only Algo Clients Breakdown Table -->
      <div>
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Algo Clients Allocation Breakdown (Manage per-client budgets inside Algo workspace)</div>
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

      <div id="cap-ledger-list" class="text-xs text-slate-400 font-mono py-4 text-center">
        No payouts or deposits recorded yet.
      </div>
    </div>
  </section>

</div>
