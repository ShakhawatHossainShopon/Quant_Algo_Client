<?php declare(strict_types=1); ?>
<div id="tab-capital-app-setup" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'capital-app-setup' ? '' : ' hidden') ?>">
  <!-- Header -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2">
        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">Core Settings</h2>
        <span data-cap-account-badge class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-mono font-bold">MT5 · —</span>
      </div>
      <p class="text-xs text-slate-500 mt-0.5">Core capital configuration and account lifecycle status.</p>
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
        <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Running App Capital</span>
        <span id="app-setup-mode-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-mono font-bold text-slate-600">NOT SET</span>
      </div>
      <div id="app-setup-fixed-cap" class="mt-1 text-2xl font-extrabold font-mono text-indigo-700 tabular-nums">Not Set</div>
      <div id="app-setup-fixed-sub" class="mt-1 text-[11px] font-mono text-slate-500">10% Max DD Risk Pool</div>
    </div>

    <div class="bg-white rounded-xl border border-emerald-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Notional Account Size</div>
      <div id="app-setup-notional" class="mt-1 text-2xl font-extrabold font-mono text-emerald-700 tabular-nums">$0.00</div>
      <div id="app-setup-notional-sub" class="mt-1 text-[11px] font-mono text-slate-500">10x Risk Capital (10% Max DD)</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-xs">
      <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">MT5 Unallocated Reserve</div>
      <div id="app-setup-reserve" class="mt-1 text-2xl font-extrabold font-mono text-slate-900 tabular-nums">$0.00</div>
      <div id="app-setup-reserve-sub" class="mt-1 text-[11px] font-mono text-slate-500">Held outside Running Capital</div>
    </div>
  </div>

  <!-- Default Capital Allocation Ratio (%) -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Default Allocation Ratio (%)</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Configure the default department split used on Reset &amp; &ldquo;Apply Default Ratio&rdquo;. Remainder stays in Free Reserve Pool.</p>
      </div>
      <button type="button" id="btn-ratio-reset-default" class="text-[11px] font-mono font-semibold text-indigo-600 hover:text-indigo-800 underline underline-offset-2 transition">Reset 30/20/30/10/5</button>
    </div>

    <form id="form-default-ratio" class="p-4 space-y-3">
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <label class="space-y-1">
          <span class="text-[11px] font-bold text-indigo-700">Algo (%)</span>
          <input id="ratio-algo" type="number" step="0.1" min="0" max="100" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
        </label>
        <label class="space-y-1">
          <span class="text-[11px] font-bold text-emerald-700">Manual (%)</span>
          <input id="ratio-manual" type="number" step="0.1" min="0" max="100" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500" />
        </label>
        <label class="space-y-1">
          <span class="text-[11px] font-bold text-sky-700">Investment (%)</span>
          <input id="ratio-investment" type="number" step="0.1" min="0" max="100" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500" />
        </label>
        <label class="space-y-1">
          <span class="text-[11px] font-bold text-amber-700">Hedge (%)</span>
          <input id="ratio-hedge" type="number" step="0.1" min="0" max="100" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500" />
        </label>
        <label class="space-y-1">
          <span class="text-[11px] font-bold text-violet-700">Margin (%)</span>
          <input id="ratio-margin" type="number" step="0.1" min="0" max="100" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-violet-500" />
        </label>
        <div class="space-y-1">
          <span class="text-[11px] font-bold text-slate-500">Free Reserve (%)</span>
          <div id="ratio-free-preview" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 font-mono text-xs font-bold text-slate-700">5.0%</div>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
        <span id="ratio-live-check" class="text-[11px] font-mono text-slate-600">Total: 95.0% allocated · 5.0% Free</span>
        <button type="submit" id="btn-save-default-ratio" class="px-4 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 disabled:opacity-40 text-white text-xs font-semibold shadow-xs transition">Save Default Ratio</button>
      </div>
    </form>
  </section>

  <!-- Muted / Collapsible Rare Account Reset (Ignore-State by Default) -->
  <section class="bg-slate-50/70 rounded-xl border border-slate-200/80 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
      <div class="flex items-center gap-2 text-xs text-slate-500">
        <span class="font-semibold text-slate-600">Advanced · Account Lifecycle</span>
        <span class="text-slate-300">|</span>
        <span id="ca-aligned-pnl-badge" class="font-mono text-[11px] text-slate-500">Actual MT5 PnL: —</span>
      </div>
      <button type="button" id="btn-toggle-core-reset" class="text-[11px] font-semibold text-slate-500 hover:text-slate-800 underline underline-offset-2 transition">
        Show Reset Option
      </button>
    </div>

    <div id="core-reset-panel" class="hidden px-4 py-3.5 border-t border-slate-200/80 bg-white/80 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h3 class="text-xs font-bold text-slate-700">Start From Fresh (Full Wipe &amp; Re-Initialize)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Intended for rare cycle resets (e.g. yearly). Wipes all profits, history &amp; ledger, sets a new Running Capital, and applies your default allocation ratio. Requires login password.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <span id="app-setup-algo-badge" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">Algo Clients: —</span>
          <span id="app-setup-open-pos-badge" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">Open Positions: —</span>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        <span id="app-setup-lock-reason" class="text-[11px] font-mono text-rose-600 font-semibold hidden"></span>
        <button type="button" id="btn-open-fresh-modal" class="ml-auto px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700 disabled:opacity-40 disabled:cursor-not-allowed text-slate-600 text-xs font-semibold transition">Start From Fresh…</button>
      </div>
    </div>
  </section>

  <!-- Start From Fresh Capital + Password Modal -->
  <div id="modal-start-fresh" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
      <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50/70">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900">Start From Fresh</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Enter Running Capital &amp; confirm with your login password</p>
        </div>
        <button type="button" id="btn-close-fresh-modal" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">&times;</button>
      </div>

      <form id="form-start-fresh-modal" class="p-5 space-y-4">
        <div class="space-y-1.5">
          <div class="flex items-center justify-between">
            <label for="fresh-modal-capital" class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Running Capital (USD)</label>
            <div class="flex items-center gap-1.5">
              <button type="button" id="btn-fresh-cap-50" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-mono font-bold text-slate-700 transition">50% MT5</button>
              <button type="button" id="btn-fresh-cap-100" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-mono font-bold text-slate-700 transition">100% MT5</button>
            </div>
          </div>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm font-mono font-bold text-slate-400">$</span>
            <input id="fresh-modal-capital" type="number" step="0.01" min="0.01" required placeholder="e.g. 1000" class="w-full pl-7 pr-3 py-2.5 rounded-lg border border-slate-300 bg-white font-mono text-base font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <p id="fresh-modal-hint" class="text-[11px] font-mono text-slate-500">Must be &gt; $0 and &le; Live MT5 Balance.</p>
        </div>

        <div class="space-y-1.5">
          <label for="fresh-modal-password" class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Login Password</label>
          <input id="fresh-modal-password" type="password" required autocomplete="current-password" placeholder="Enter your login password" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-rose-500" />
        </div>

        <div class="rounded-lg border border-rose-200 bg-rose-50/60 px-3 py-2.5 text-[11px] text-rose-900 space-y-1">
          <div class="font-bold">This will permanently reset everything to $0.00:</div>
          <div>All previous profits, trade history, ledger &amp; Profit Bucket will be cleared, and Capital Allocation will be set automatically using your default ratio.</div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
          <button type="button" id="btn-cancel-fresh-modal" class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Cancel</button>
          <button type="submit" id="btn-confirm-fresh-modal" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:opacity-40 text-white text-xs font-bold shadow-xs transition">Confirm &amp; Start Fresh</button>
        </div>
      </form>
    </div>
  </div>
</div>
