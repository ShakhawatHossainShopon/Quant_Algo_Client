<?php declare(strict_types=1); ?>
<div id="tab-capital-profit-bucket" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-profit-bucket' ? '' : ' hidden') ?>">

  <!-- Profit Bucket Hero Vault -->
  <section class="bg-white rounded-xl border-2 border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-indigo-100 bg-indigo-50/50">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono text-[10px] font-extrabold uppercase tracking-wider">Profit Vault</span>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Profit Bucket — Locked Profit Control</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <span id="pb-free-pool-pill" class="px-2.5 py-1 rounded-md bg-emerald-50 border border-emerald-200 font-mono text-[11px] font-extrabold text-emerald-700">Free Pool: $0.00</span>
        <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
      </div>
    </div>

    <!-- 4 Vault KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-slate-200/80 bg-white">
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Available in Bucket</div>
        <div id="pb-available" class="mt-1 text-2xl font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
        <div id="pb-sources-sub" class="mt-1 text-[11px] font-mono text-slate-500">Algo: $0.00 · Manual: $0.00</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Pending Payouts</div>
        <div id="pb-pending" class="mt-1 text-xl font-extrabold font-mono text-amber-700 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Waiting MT5 deduction</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Confirmed Payouts</div>
        <div id="pb-confirmed" class="mt-1 text-xl font-extrabold font-mono text-emerald-700 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Matched with MT5 drop</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Moved to Free Reserve</div>
        <div id="pb-moved" class="mt-1 text-xl font-extrabold font-mono text-slate-800 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Re-allocated for trading</div>
      </div>
    </div>

    <!-- Visual Bucket Composition Bar -->
    <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/70 space-y-1.5">
      <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono">
        <span class="font-bold text-slate-700">Bucket Source &amp; Allocation Mix</span>
        <span id="pb-gross-lbl" class="text-slate-500">Gross Realized Profit: $0.00</span>
      </div>
      <div class="h-2.5 w-full rounded-full bg-slate-200 overflow-hidden flex">
        <div id="pb-bar-avail" class="h-full bg-indigo-600 transition-all duration-300" style="width:0%" title="Available in Bucket"></div>
        <div id="pb-bar-pending" class="h-full bg-amber-500 transition-all duration-300" style="width:0%" title="Pending Payouts"></div>
        <div id="pb-bar-confirmed" class="h-full bg-emerald-500 transition-all duration-300" style="width:0%" title="Confirmed Payouts"></div>
        <div id="pb-bar-moved" class="h-full bg-slate-500 transition-all duration-300" style="width:0%" title="Moved to Free Reserve"></div>
      </div>
      <div class="flex flex-wrap items-center gap-4 text-[10px] font-mono text-slate-500">
        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-indigo-600"></span>Available</span>
        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Pending Payout</span>
        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Confirmed Payout</span>
        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-slate-500"></span>Moved to Reserve</span>
      </div>
    </div>
  </section>

  <!-- 2-Card Decision Center: Withdraw Payout OR Move to Free Reserve -->
  <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <!-- Card A: Request Payout (Pending -> Confirmed on MT5 Drop) -->
    <div class="bg-white rounded-xl border border-amber-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-amber-100 bg-amber-50/50">
        <h3 class="text-xs sm:text-sm font-extrabold text-amber-900">1. Request Payout from Bucket</h3>
        <p class="text-[11px] text-amber-800/80 mt-0.5">Stays <strong>PENDING</strong> until MT5 balance drops by the withdrawal amount</p>
      </div>
      <form id="form-pb-payout" class="p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Payout Amount (USD)</span>
            <input id="pb-pay-amount" type="number" step="0.01" min="0.01" required placeholder="100.00" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Method</span>
            <input id="pb-pay-method" type="text" maxlength="80" placeholder="USDT / Bank" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900" />
          </label>
        </div>
        <label class="block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Note</span>
          <input id="pb-pay-note" type="text" maxlength="240" placeholder="Profit Bucket Payout" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900" />
        </label>
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
          <div class="flex items-center gap-1">
            <button type="button" data-pb-pay-pct="25" class="px-2 py-1 rounded border border-amber-200 bg-amber-50 hover:bg-amber-100 font-mono text-[10px] font-bold text-amber-800">25%</button>
            <button type="button" data-pb-pay-pct="50" class="px-2 py-1 rounded border border-amber-200 bg-amber-50 hover:bg-amber-100 font-mono text-[10px] font-bold text-amber-800">50%</button>
            <button type="button" data-pb-pay-pct="100" class="px-2 py-1 rounded border border-amber-200 bg-amber-50 hover:bg-amber-100 font-mono text-[10px] font-bold text-amber-800">100%</button>
          </div>
          <button type="submit" id="btn-pb-pay-submit" class="px-4 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition">Submit Pending Payout</button>
        </div>
      </form>
    </div>

    <!-- Card B: Move to Free Reserve (Re-invest into Trading Capital) -->
    <div class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-indigo-100 bg-indigo-50/50">
        <h3 class="text-xs sm:text-sm font-extrabold text-indigo-900">2. Move to Free Reserve Pool</h3>
        <p class="text-[11px] text-indigo-800/80 mt-0.5">Skip payout and release locked profit into Free Reserve for trading</p>
      </div>
      <form id="form-pb-reserve" class="p-4 space-y-3">
        <label class="block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Amount to Release (USD)</span>
          <input id="pb-res-amount" type="number" step="0.01" min="0.01" required placeholder="100.00" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
        </label>
        <label class="block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Note</span>
          <input id="pb-res-note" type="text" maxlength="240" value="Moved from Profit Bucket to Free Reserve Pool" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900" />
        </label>
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
          <div class="flex items-center gap-1">
            <button type="button" data-pb-res-pct="25" class="px-2 py-1 rounded border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 font-mono text-[10px] font-bold text-indigo-800">25%</button>
            <button type="button" data-pb-res-pct="50" class="px-2 py-1 rounded border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 font-mono text-[10px] font-bold text-indigo-800">50%</button>
            <button type="button" data-pb-res-pct="100" class="px-2 py-1 rounded border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 font-mono text-[10px] font-bold text-indigo-800">100%</button>
          </div>
          <button type="submit" id="btn-pb-move-reserve" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">Move to Free Reserve</button>
        </div>
      </form>
    </div>
  </section>

  <!-- Profit Bucket Ledger (Payouts & Reserve Transfers) -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Profit Bucket Activity</h3>
      <span id="pb-ledger-count-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Entries</span>
    </div>
    <div id="pb-ledger-list" class="p-4 text-xs text-slate-400 font-mono">
      Loading Profit Bucket activity…
    </div>
  </section>
</div>
