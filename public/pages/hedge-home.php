<?php declare(strict_types=1); ?>
<div id="tab-hedge-home" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'hedge-home' ? '' : ' hidden') ?>">

  <!-- Header & Hedge Capital Strip -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Hedge Trading Desk</h2>
          <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">Magic #840001</span>
          <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">Market-Neutral · No GOLD</span>
          <span id="hdg-portfolio-timer" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">Elapsed: Not Started</span>
          <span id="hdg-last-rebalance-badge" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">Last Rebalance: —</span>
          <span id="hdg-last-updated" class="text-[11px] font-mono text-slate-500">Syncing…</span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Simple Risk-Hold Sizing &amp; Live Profit Buffer · Stat-Arb, Carry Arbitrage, Range Hedge &amp; Tail Shield</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" id="btn-hdg-refresh-watcher" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-semibold text-indigo-700">Refresh Watcher</button>
        <button type="button" data-hdg-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Refresh</button>
      </div>
    </div>

    <div class="mt-4 pt-3.5 border-t border-slate-100 grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs font-mono">
      <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
        <div class="text-[10px] uppercase text-slate-500 font-bold">Hedge Cap</div>
        <div id="hdg-stat-cap" class="text-sm font-extrabold text-slate-900 mt-0.5">$0.00</div>
      </div>
      <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
        <div class="text-[10px] uppercase text-slate-500 font-bold">Held Risk</div>
        <div id="hdg-stat-held-risk" class="text-sm font-extrabold text-amber-700 mt-0.5">$0.00</div>
      </div>
      <div class="rounded-lg bg-emerald-50/70 border border-emerald-200/80 p-2.5">
        <div class="text-[10px] uppercase text-emerald-700 font-bold">Profit Buffer</div>
        <div id="hdg-stat-profit-buffer" class="text-sm font-extrabold text-emerald-700 mt-0.5">+$0.00</div>
      </div>
      <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
        <div class="text-[10px] uppercase text-slate-500 font-bold">Live Equity</div>
        <div id="hdg-stat-live-equity" class="text-sm font-extrabold text-slate-900 mt-0.5">$0.00</div>
      </div>
      <div class="rounded-lg bg-indigo-50/80 border border-indigo-200 p-2.5 col-span-2 sm:col-span-1">
        <div class="text-[10px] uppercase text-indigo-700 font-bold">Available Cap</div>
        <div id="hdg-stat-available-cap" class="text-sm font-extrabold text-indigo-700 mt-0.5">$0.00</div>
      </div>
    </div>

    <div class="mt-3">
      <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono text-slate-600">
        <span id="hdg-budget-summary" class="font-semibold text-slate-700">Available Balance: $0.00 / $0.00</span>
        <strong id="hdg-budget-remaining" class="text-emerald-700">$0.00 Remaining</strong>
      </div>
      <div class="mt-1.5 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
        <div id="hdg-budget-bar" class="h-full rounded-full bg-emerald-600 transition-all duration-300" style="width:100%"></div>
      </div>
    </div>
  </section>

  <!-- Multiple Independent Hedge Units -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Hedge Units / Allocations</h3>
      <form id="form-hdg-create-unit" class="flex flex-wrap items-center gap-2">
        <input id="hdg-unit-name" type="text" maxlength="60" required placeholder="Unit Name (e.g. US500/USTEC Arb)" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-900 w-48" />
        <select id="hdg-unit-strategy" class="px-2 py-1 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-900">
          <option value="stat_arb_pair">Stat-Arb Pair</option>
          <option value="positive_carry_hedge">Positive-Carry</option>
          <option value="volatility_range_hedge">Volatility Range</option>
          <option value="tail_risk_shield">Tail-Risk Shield</option>
        </select>
        <input id="hdg-unit-budget" type="number" step="0.01" min="0" required placeholder="Budget $" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 w-24" />
        <button type="submit" class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">+ Create Unit</button>
      </form>
    </div>
    <div id="hdg-units-list" class="p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-xs font-mono text-slate-400">
      No Hedge Units created yet.
    </div>
  </section>

  <!-- Active Hedge Pairs + Quick Open Form -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-8 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <div>
          <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Active Hedge Pairs (Live Leg PnL &amp; Net Spread)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Net Delta ≈ 0 · Book Profit Leg, Rebalance Beta, or Close Entire Pair</p>
        </div>
        <span id="hdg-active-count" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0 Active</span>
      </div>
      <div id="hdg-positions-list" class="p-4 space-y-3 text-xs text-slate-400 font-mono text-center">
        No active hedge pairs open.
      </div>
    </section>

    <section class="lg:col-span-4 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Guided Hedge Pair Entry</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Atomic Leg A + Leg B execution (GOLD/XAU blocked)</p>
      </div>
      <form id="form-hdg-open-pair" class="p-4 space-y-2.5 text-xs">
        <label class="block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Target Hedge Unit</span>
          <select id="hdg-open-unit" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900"></select>
        </label>
        <div class="grid grid-cols-3 gap-1.5">
          <input id="hdg-open-a-sym" type="text" value="US500" placeholder="Leg A" required class="px-2 py-1.5 rounded-lg border border-slate-300 font-mono font-bold uppercase" />
          <select id="hdg-open-a-dir" class="px-2 py-1.5 rounded-lg border border-slate-300 font-bold"><option value="SELL">SELL</option><option value="BUY">BUY</option></select>
          <input id="hdg-open-a-vol" type="number" step="0.01" min="0.01" value="0.01" class="px-2 py-1.5 rounded-lg border border-slate-300 font-mono font-bold" />
        </div>
        <div class="grid grid-cols-3 gap-1.5">
          <input id="hdg-open-b-sym" type="text" value="USTEC" placeholder="Leg B" class="px-2 py-1.5 rounded-lg border border-slate-300 font-mono font-bold uppercase" />
          <select id="hdg-open-b-dir" class="px-2 py-1.5 rounded-lg border border-slate-300 font-bold"><option value="BUY">BUY</option><option value="SELL">SELL</option></select>
          <input id="hdg-open-b-vol" type="number" step="0.01" min="0.01" value="0.01" class="px-2 py-1.5 rounded-lg border border-slate-300 font-mono font-bold" />
        </div>
        <div class="grid grid-cols-2 gap-2">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">Beta Ratio</span>
            <input id="hdg-open-beta" type="number" step="0.01" value="1.00" class="w-full px-2 py-1 rounded-lg border border-slate-300 font-mono font-bold" />
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase text-slate-500 mb-0.5">Risk (Held $)</span>
            <input id="hdg-open-alloc" type="number" step="1" min="1" value="50" class="w-full px-2 py-1 rounded-lg border border-slate-300 font-mono font-bold" />
          </label>
        </div>
        <div id="hdg-calc-preview" class="rounded-lg border border-slate-200 bg-slate-50 p-2 space-y-1 text-[11px] font-mono text-slate-700">
          <div class="flex justify-between"><span>Risk (Held $):</span><strong id="hdg-prev-risk" class="text-amber-700">$50.00</strong></div>
          <div class="flex justify-between"><span>Remaining Cap:</span><strong id="hdg-prev-rem" class="text-indigo-700">$0.00</strong></div>
        </div>
        <div id="hdg-margin-info" class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-[11px] font-mono text-slate-600">
          Free Margin: — · Used: —
        </div>
        <button type="submit" id="hdg-open-submit" class="w-full px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition">Open Hedged Pair</button>
      </form>
    </section>
  </div>

  <!-- Automated Hedge Watcher -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Automated Hedge Watcher</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Z-Score TP Ready (Z→0), Beta Drift &gt;10%, Correlation Breakdown, Carry Shifts</p>
      </div>
      <span id="hdg-alerts-count" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">0 Alerts</span>
    </div>
    <div id="hdg-alerts-list" class="p-4 space-y-2 text-xs text-slate-400 font-mono text-center">
      No active hedge alerts. Click "Refresh Watcher" to scan open pairs.
    </div>
  </section>

  <!-- Hedge Timing & Rebalance Timeline -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Hedge Timing &amp; Rebalance Timeline</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Clock starts on first hedge pair opened · Every open, TP leg, rebalance, or close updates Last Rebalance</p>
      </div>
      <span id="hdg-started-at-pill" class="px-2 py-0.5 rounded bg-slate-100 font-mono text-[10px] font-bold text-slate-700">Started: Not Started</span>
    </div>
    <div id="hdg-timeline-list" class="p-4 space-y-2 text-xs font-mono text-slate-400">
      No hedge events recorded yet.
    </div>
  </section>

</div>
