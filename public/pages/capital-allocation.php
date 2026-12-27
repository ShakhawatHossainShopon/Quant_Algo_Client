<?php declare(strict_types=1); ?>
<div id="tab-capital-allocation" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-allocation' ? '' : ' hidden') ?>">

  <!-- Header & Summary KPIs -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Capital Allocation</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/80 bg-white">
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Live MT5 Balance</div>
        <div id="ca-kpi-balance" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="ca-kpi-equity" class="mt-1 text-xs font-mono text-slate-500 tabular-nums">Equity: $0.00</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Department Budgets</div>
        <div id="ca-kpi-budgeted" class="mt-1 text-xl font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
        <div id="ca-kpi-util" class="mt-1 text-xs font-mono text-slate-500 tabular-nums">0.0% of MT5 Balance</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Unbudgeted Free Reserve Pool</div>
        <div class="mt-1 flex flex-wrap items-baseline gap-2.5">
          <div id="ca-kpi-free" class="text-xl font-extrabold font-mono text-emerald-700 tabular-nums">$0.00</div>
          <span id="ca-bucket-pill" class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 font-mono text-[11px] font-extrabold text-indigo-700">Profit Bucket: $0.00</span>
        </div>
        <div id="ca-kpi-free-prop" class="mt-1 text-xs font-mono text-slate-500">Available to allocate</div>
      </div>
    </div>

    <!-- Collapsible Account Baseline & Fresh Start Bar -->
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 border-t border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="btn-ca-toggle-baseline" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-600 hover:text-slate-900 transition">
          <span>Account Baseline &amp; Reset</span>
          <span id="ca-baseline-chevron" class="text-[10px]">&#9662;</span>
        </button>
        <span id="ca-aligned-pnl-badge" class="px-2 py-0.5 rounded-md bg-white border border-slate-200 font-mono text-[10px] font-bold text-slate-600">Aligned PnL: —</span>
      </div>
      <span class="text-[10px] font-mono text-slate-400">Click to adjust starting equity</span>
    </div>
    <div id="ca-baseline-panel" class="hidden flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-slate-100 bg-slate-50/90">
      <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="font-bold text-slate-700">Starting Balance:</span>
        <div class="relative w-32">
          <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
          <input id="ca-baseline-input" type="number" step="0.01" min="0" placeholder="2500.00" class="w-full pl-6 pr-2 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
        </div>
        <button type="button" id="btn-ca-set-baseline" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-bold text-slate-700 transition">Set Baseline</button>
      </div>
      <button type="button" id="btn-ca-fresh-reset" class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-300 hover:bg-amber-100 text-[11px] font-extrabold text-amber-900 transition" title="Lock current Live MT5 Balance as new Starting Baseline and reset PnL & ledger to $0.00">
        &#8635; Start Fresh (Use Live Balance)
      </button>
    </div>
  </section>

  <!-- Drawdown-Backed Capital Scaling -->
  <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-indigo-100 bg-indigo-50/50">
      <div class="flex flex-wrap items-center gap-2">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Drawdown-Backed Capital Scaling</h3>
        <span id="prop-hyp-status-pill" class="px-2 py-0.5 rounded-full bg-indigo-100 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">10% Max DD Cap</span>
        <span id="prop-hyp-target-badge" class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">5% Target: +$0.00</span>
        <span id="prop-hyp-min-wd-pill" class="hidden px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 font-mono text-[10px] font-bold text-amber-800">Min Withdraw: $0</span>
      </div>
      <button type="button" id="btn-prop-hyp-toggle" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-indigo-200 bg-white hover:bg-indigo-50 text-[11px] font-bold text-indigo-700 transition">
        <span>Configure</span>
        <span id="prop-hyp-chevron" class="text-[10px]">&#9662;</span>
      </button>
    </div>
    <div id="prop-hyp-settings-panel" class="hidden flex-wrap items-center justify-between gap-3 px-4 py-2.5 border-b border-indigo-100 bg-indigo-50/30 text-xs">
      <div class="flex flex-wrap items-center gap-3">
        <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700 cursor-pointer">
          <input id="prop-hyp-enabled" type="checkbox" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
          <span>Active</span>
        </label>
        <div class="flex items-center gap-1.5">
          <span class="text-[11px] font-mono text-slate-600">Max DD Limit %:</span>
          <input id="prop-hyp-dd-pct" type="number" step="0.5" min="1" max="100" value="10" class="w-16 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
        </div>
        <div class="flex items-center gap-1.5">
          <span class="text-[11px] font-mono text-slate-600">Min Withdraw ($):</span>
          <input id="prop-hyp-min-withdraw" type="number" step="1" min="0" value="0" placeholder="0" class="w-24 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
        </div>
      </div>
      <button type="button" id="btn-prop-hyp-save" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition">Apply</button>
    </div>
    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
      <div>
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Risk Capital (Max DD Pool)</div>
        <div id="prop-hyp-real" class="mt-0.5 text-lg font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      </div>
      <div>
        <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Notional Account Size</div>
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
  </section>

  <!-- Master Department Budget Allocator -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Master Department Budget Allocator</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Set top-level capital ceilings for Algo, Manual, Investment, Hedge &amp; Margin departments (Total &le; Live MT5 Balance)</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <span id="cap-margin-guard-pill" class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">Margin Guard: OFF ($0)</span>
        <span id="cap-master-util-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0% Budgeted</span>
      </div>
    </div>

    <form id="form-cap-budgets" class="p-4 space-y-4">
      <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono">
          <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-1.5 text-slate-700 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-indigo-600"></span>Algo: <strong id="cap-bar-algo-lbl">$0.00</strong></span>
            <span class="inline-flex items-center gap-1.5 text-slate-700 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-600"></span>Manual: <strong id="cap-bar-manual-lbl">$0.00</strong></span>
            <span class="inline-flex items-center gap-1.5 text-sky-700 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-sky-500"></span>Invest: <strong id="cap-bar-inv-lbl">$0.00</strong></span>
            <span class="inline-flex items-center gap-1.5 text-amber-700 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span>Hedge: <strong id="cap-bar-hedge-lbl">$0.00</strong></span>
            <span class="inline-flex items-center gap-1.5 text-violet-700 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-violet-600"></span>Margin: <strong id="cap-bar-margin-lbl">$0.00</strong></span>
            <span class="inline-flex items-center gap-1.5 text-slate-500 font-semibold"><span class="w-2.5 h-2.5 rounded-sm bg-slate-200 border border-slate-300"></span>Free: <strong id="cap-bar-avail-lbl">$0.00</strong></span>
          </div>
          <span id="cap-bar-total-lbl" class="text-slate-700 font-bold">$0.00 / $0.00</span>
        </div>
        <div class="w-full h-3 rounded-full bg-slate-100 border border-slate-200/80 overflow-hidden flex">
          <div id="cap-bar-algo" class="h-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
          <div id="cap-bar-manual" class="h-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
          <div id="cap-bar-inv" class="h-full bg-sky-500 transition-all duration-300" style="width:0%"></div>
          <div id="cap-bar-hedge" class="h-full bg-amber-500 transition-all duration-300" style="width:0%"></div>
          <div id="cap-bar-margin" class="h-full bg-violet-600 transition-all duration-300" style="width:0%"></div>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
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
          <div id="cap-prop-pct-algo" class="text-[10px] font-mono font-semibold text-indigo-600">Prop: 0.00%</div>
        </div>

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
          <div id="cap-prop-pct-manual" class="text-[10px] font-mono font-semibold text-emerald-700">Prop: 0.00%</div>
        </div>

        <div class="rounded-xl border border-sky-200/80 bg-sky-50/30 p-3 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-slate-900">Investment Budget</span>
            <span class="px-1.5 py-0.5 rounded bg-white border border-sky-200 text-[9px] font-bold uppercase text-sky-600">Ready</span>
          </div>
          <div class="relative">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="cap-budget-investment" type="number" step="0.01" min="0" class="w-full pl-6 pr-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500" />
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="cap-dept-inv-bar" class="h-full bg-sky-500 transition-all duration-300" style="width:0%"></div>
          </div>
          <div id="cap-dept-inv-sub" class="text-[10px] font-mono text-slate-500">Used: $0.00 · Rem: $0.00</div>
          <div id="cap-prop-pct-investment" class="text-[10px] font-mono font-semibold text-sky-700">Prop: 0.00%</div>
        </div>

        <div class="rounded-xl border border-amber-200/80 bg-amber-50/30 p-3 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-slate-900">Hedge Budget</span>
            <span class="px-1.5 py-0.5 rounded bg-white border border-amber-200 text-[9px] font-bold uppercase text-amber-600">Ready</span>
          </div>
          <div class="relative">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="cap-budget-hedge" type="number" step="0.01" min="0" class="w-full pl-6 pr-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500" />
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="cap-dept-hedge-bar" class="h-full bg-amber-500 transition-all duration-300" style="width:0%"></div>
          </div>
          <div id="cap-dept-hedge-sub" class="text-[10px] font-mono text-slate-500">Used: $0.00 · Rem: $0.00</div>
          <div id="cap-prop-pct-hedge" class="text-[10px] font-mono font-semibold text-amber-700">Prop: 0.00%</div>
        </div>

        <div class="rounded-xl border border-violet-200/80 bg-violet-50/30 p-3 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-slate-900">Margin Department</span>
            <span id="cap-dept-margin-pct" class="font-mono text-[10px] font-bold text-violet-700">0.0% used</span>
          </div>
          <div class="relative">
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
            <input id="cap-budget-margin" type="number" step="0.01" min="0" class="w-full pl-6 pr-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-violet-500" />
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="cap-dept-margin-bar" class="h-full bg-violet-600 transition-all duration-300" style="width:0%"></div>
          </div>
          <div id="cap-dept-margin-sub" class="text-[10px] font-mono text-slate-500">Cur Margin: $0.00 · Rem: $0.00</div>
          <div id="cap-prop-pct-margin" class="text-[10px] font-mono font-semibold text-violet-700">Prop: 0.00%</div>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
        <span id="cap-budget-live-check" class="text-[11px] font-mono text-slate-500">Total must be &le; Live MT5 Balance</span>
        <button type="submit" id="btn-cap-save-budgets" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs transition">Save Department Budgets</button>
      </div>
    </form>
  </section>

  <!-- Per-Desk Allocation Breakdown -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Per-Desk Allocation Breakdown</h3>
      <p class="text-[11px] text-slate-500 mt-0.5">Active Algo Clients inside Algo Department Budget</p>
    </div>
    <div id="cap-algo-control-list" class="p-4 text-xs text-slate-400 font-mono text-center">
      Loading algo clients…
    </div>
  </section>

</div>
