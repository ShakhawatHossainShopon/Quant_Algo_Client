<?php declare(strict_types=1); ?>
<div id="tab-capital-profit-payout" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-profit-payout' ? '' : ' hidden') ?>">

  <!-- Summary Header -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Profit &amp; Payouts</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/80 bg-white">
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Payouts</div>
        <div id="pp-kpi-payouts" class="mt-1 text-xl font-extrabold font-mono text-amber-700 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Withdrawn to bank / wallet</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Deposited</div>
        <div id="pp-kpi-deposited" class="mt-1 text-xl font-extrabold font-mono text-emerald-700 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Capital injected</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Net Principal</div>
        <div id="pp-kpi-principal" class="mt-1 text-xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Deposits - Payouts</div>
      </div>
    </div>
  </section>

  <!-- Profit Bucket (Separate Locked Profit Vault) -->
  <section class="bg-white rounded-xl border-2 border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-indigo-100 bg-indigo-50/50">
      <div class="flex flex-wrap items-center gap-2">
        <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono text-[10px] font-extrabold uppercase tracking-wider">Profit Bucket</span>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Locked Profit Vault (Separate from Trading Capital)</h3>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="btn-pb-prefill-payout" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-xs transition">Withdraw Payout</button>
        <button type="button" id="btn-pb-move-reserve" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-white hover:bg-indigo-50 text-xs font-bold text-indigo-700 transition">Move to Free Reserve</button>
      </div>
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-slate-200/80">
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
  </section>

  <!-- Record Profit Payout or Deposit -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Record Profit Payout or Deposit</h3>
      <p class="text-[11px] text-slate-500 mt-0.5">Track broker profit withdrawals and capital deposits</p>
    </div>

    <form id="form-cap-ledger" class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
      <label class="lg:col-span-2 block">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Type</span>
        <select id="cap-ledger-type" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-900">
          <option value="PAYOUT">PAYOUT (Profit Withdraw)</option>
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
  </section>

  <!-- Payouts & Deposits History -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Payouts &amp; Deposits History</h3>
      <span id="cap-ledger-count-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Entries</span>
    </div>
    <div id="cap-ledger-list" class="p-4 text-xs text-slate-400 font-mono text-center">
      No payouts or deposits recorded yet.
    </div>
  </section>

</div>
