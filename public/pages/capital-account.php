<?php declare(strict_types=1); ?>
<div id="tab-capital-account" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-account' ? '' : ' hidden') ?>">

  <!-- Header -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Account &amp; Balance Health</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
    </div>

    <!-- MT5 Margin & Balance Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/80 bg-white">
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">MT5 Balance</div>
        <div id="acc-mt5-balance" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Settled account balance</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">MT5 Equity</div>
        <div id="acc-mt5-equity" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div id="acc-mt5-floating" class="mt-1 text-[11px] font-mono text-slate-500">Floating: $0.00</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Margin Used</div>
        <div id="acc-mt5-margin" class="mt-1 text-xl font-extrabold font-mono text-amber-700 tabular-nums">$0.00</div>
        <div id="acc-margin-pct" class="mt-1 text-[11px] font-mono text-slate-500">0.0% of Equity</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Free Margin</div>
        <div id="acc-mt5-margin-free" class="mt-1 text-xl font-extrabold font-mono text-emerald-700 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Available for positions</div>
      </div>
    </div>
  </section>

  <!-- Reconciliation & Desk Exposure -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 space-y-3">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Principal vs Equity Reconciliation</h3>
      <div class="space-y-2 text-xs font-mono">
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Total Deposited</span>
          <strong id="acc-rec-dep" class="text-slate-900">$0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Total Payouts Withdrawn</span>
          <strong id="acc-rec-pay" class="text-amber-700">$0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Net Principal at Risk</span>
          <strong id="acc-rec-prin" class="text-slate-900">$0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5">
          <span class="text-slate-700 font-bold">True Payout-Adjusted Growth</span>
          <strong id="acc-rec-growth" class="text-emerald-700">$0.00</strong>
        </div>
      </div>
    </section>

    <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 space-y-3">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Unallocated Safe Reserve &amp; Desk Exposure</h3>
      <div class="space-y-2 text-xs font-mono">
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Unbudgeted Safe Reserve</span>
          <strong id="acc-exp-reserve" class="text-emerald-700">$0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Algo Desk Exposure (Valuation / Budget)</span>
          <strong id="acc-exp-algo" class="text-indigo-700">$0.00 / $0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
          <span class="text-slate-500">Manual Desk Exposure (Equity / Budget)</span>
          <strong id="acc-exp-manual" class="text-emerald-700">$0.00 / $0.00</strong>
        </div>
        <div class="flex items-center justify-between py-1.5">
          <span class="text-slate-500">Investment + Hedge Reserved</span>
          <strong id="acc-exp-future" class="text-slate-700">$0.00</strong>
        </div>
      </div>
    </section>
  </div>

</div>
