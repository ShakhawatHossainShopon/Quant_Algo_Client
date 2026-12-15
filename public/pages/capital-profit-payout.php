<?php declare(strict_types=1); ?>
<div id="tab-capital-profit-payout" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-profit-payout' ? '' : ' hidden') ?>">

  <!-- Summary Header -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Profit, Payout &amp; Reinvest</h2>
        <span data-cap-mode-pill class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">MT5 · —</span>
        <span data-cap-updated class="text-[11px] font-mono text-slate-500">Syncing…</span>
      </div>
      <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/80 bg-white">
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Payouts</div>
        <div id="pp-kpi-payouts" class="mt-1 text-xl font-extrabold font-mono text-amber-700 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Withdrawn to bank/wallet</div>
      </div>
      <div class="p-4">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Reinvested</div>
        <div id="pp-kpi-reinvested" class="mt-1 text-xl font-extrabold font-mono text-indigo-700 tabular-nums">$0.00</div>
        <div class="mt-1 text-[11px] font-mono text-slate-500">Compounded into desks</div>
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

  <!-- Profit Distribution Manager & Deposit Form -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">

    <!-- Monthly / Cycle Profit Distribution Manager -->
    <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Cycle / Monthly Profit Distribution</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Choose Full Payout, Full Reinvest, or Split % — reinvested profit automatically expands the target department budget</p>
      </div>

      <form id="form-cap-profit-split" class="p-4 space-y-3.5">
        <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-slate-100 border border-slate-200/70">
          <button type="button" data-split-preset="100" class="pp-preset-btn px-2 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Full Payout</button>
          <button type="button" data-split-preset="50" class="pp-preset-btn px-2 py-1.5 rounded-lg text-xs font-bold bg-white text-indigo-700 shadow-xs border border-slate-200/80 transition">Split %</button>
          <button type="button" data-split-preset="0" class="pp-preset-btn px-2 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Full Reinvest</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Total Profit (USD)</span>
            <input id="pp-total-profit" type="number" step="0.01" min="0.01" required placeholder="100.00" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Payout %</span>
            <input id="pp-payout-pct" type="number" step="1" min="0" max="100" value="50" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Reinvest Target</span>
            <select id="pp-reinvest-target" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-900">
              <option value="algo">Algo Department</option>
              <option value="manual">Manual Department</option>
              <option value="investment">Investment Department</option>
              <option value="hedge">Hedge Department</option>
            </select>
          </label>
        </div>

        <div class="rounded-lg bg-slate-50 border border-slate-200/80 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
          <span>Payout: <strong id="pp-preview-payout" class="text-amber-700">$0.00</strong></span>
          <span>Reinvest: <strong id="pp-preview-reinvest" class="text-indigo-700">$0.00</strong></span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Method</span>
            <input id="pp-method" type="text" maxlength="80" placeholder="USDT / Exness" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900" />
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Note</span>
            <input id="pp-note" type="text" maxlength="240" placeholder="Cycle profit split" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900" />
          </label>
          <button type="submit" id="btn-pp-split-submit" class="w-full px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition">Apply Distribution</button>
        </div>
      </form>
    </section>

    <!-- Quick Deposit / Standalone Payout Entry -->
    <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Record Deposit or Direct Payout</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Log broker deposits or standalone withdrawals</p>
      </div>

      <form id="form-cap-ledger" class="p-4 space-y-3">
        <div class="grid grid-cols-2 gap-2.5">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Type</span>
            <select id="cap-ledger-type" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-900">
              <option value="PAYOUT">PAYOUT (Withdraw)</option>
              <option value="DEPOSIT">DEPOSIT (Add Funds)</option>
            </select>
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Amount (USD)</span>
            <input id="cap-ledger-amount" type="number" step="0.01" min="0.01" required placeholder="100.00" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          </label>
        </div>
        <div class="grid grid-cols-2 gap-2.5">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Method</span>
            <input id="cap-ledger-method" type="text" maxlength="80" placeholder="USDT / Bank" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900" />
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Date</span>
            <input id="cap-ledger-date" type="date" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs text-slate-900" />
          </label>
        </div>
        <label class="block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Note</span>
          <input id="cap-ledger-note" type="text" maxlength="240" placeholder="Optional reference" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs text-slate-900" />
        </label>
        <button type="submit" id="btn-cap-ledger-submit" class="w-full px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">Record Ledger Entry</button>
      </form>
    </section>

  </div>

  <!-- Ledger History -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Ledger History</h3>
      <span id="cap-ledger-count-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Entries</span>
    </div>
    <div id="cap-ledger-list" class="p-4 text-xs text-slate-400 font-mono text-center">
      No payouts, deposits, or profit distributions recorded yet.
    </div>
  </section>

</div>
