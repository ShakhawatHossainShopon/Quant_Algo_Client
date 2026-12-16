<?php declare(strict_types=1); ?>
<div id="tab-investment-short-term" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-short-term' ? '' : ' hidden') ?>">

  <!-- Header & Short-Term Tier Capital Strip -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Short-Term Portfolio (D1/H4 · 1W–1M)</h2>
          <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">Magic #830001</span>
          <span id="st-portfolio-timer" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">Elapsed: Not Started</span>
          <span id="st-last-rebalance-badge" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">Last Rebalance: —</span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Simple Risk-Hold Sizing &amp; Live Profit Buffer · 1W–1M Tactical Horizon (GOLD/XAU excluded)</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" data-tier-scan="SHORT_TERM" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-semibold text-indigo-700">Refresh Info Briefing</button>
        <button type="button" data-inv-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Refresh</button>
      </div>
    </div>

    <div class="mt-4 pt-3.5 border-t border-slate-100 grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs font-mono">
      <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
        <div class="text-[10px] uppercase text-slate-500 font-bold">Tier Cap</div>
        <div id="st-stat-tier-cap" class="text-sm font-extrabold text-slate-900 mt-0.5">$0.00</div>
      </div>
      <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
        <div class="text-[10px] uppercase text-slate-500 font-bold">Held Risk</div>
        <div id="st-stat-held-risk" class="text-sm font-extrabold text-amber-700 mt-0.5">$0.00</div>
      </div>
      <div class="rounded-lg bg-emerald-50/70 border border-emerald-200/80 p-2.5">
        <div class="text-[10px] uppercase text-emerald-700 font-bold">Profit Buffer</div>
        <div id="st-stat-profit-buffer" class="text-sm font-extrabold text-emerald-700 mt-0.5">+$0.00</div>
      </div>
      <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5">
        <div class="text-[10px] uppercase text-slate-500 font-bold">Live Equity</div>
        <div id="st-stat-live-equity" class="text-sm font-extrabold text-slate-900 mt-0.5">$0.00</div>
      </div>
      <div class="rounded-lg bg-indigo-50/80 border border-indigo-200 p-2.5 col-span-2 sm:col-span-1">
        <div class="text-[10px] uppercase text-indigo-700 font-bold">Available Cap</div>
        <div id="st-stat-available-cap" class="text-sm font-extrabold text-indigo-700 mt-0.5">$0.00</div>
      </div>
    </div>
    <div class="mt-3">
      <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono text-slate-600">
        <span id="st-tier-budget-summary">Held Risk: $0.00 / Live Equity: $0.00</span>
        <strong id="st-tier-budget-remaining" class="text-indigo-700">$0.00 Available Cap</strong>
      </div>
      <div class="mt-1.5 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
        <div id="st-tier-budget-bar" class="h-full rounded-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
      </div>
    </div>
  </section>

  <!-- Automated Info Briefing Banner -->
  <section class="bg-indigo-50/60 rounded-xl border border-indigo-200/90 p-3.5 text-xs text-slate-700">
    <div class="font-extrabold text-indigo-900">Automated Short-Term Information Briefing (No Auto-Trading)</div>
    <div id="st-briefing-body" class="mt-1 text-slate-600 font-mono">Waiting for Short-Term Quant+ML briefing…</div>
  </section>

  <!-- Active Positions + Guided Entry -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-8 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <div>
          <h3 id="st-active-basket-title" class="text-xs sm:text-sm font-extrabold text-slate-900">Active Short-Term Positions (0)</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Unlimited positions within Hard Tier Capital Cap (GOLD/XAU excluded)</p>
        </div>
        <span id="st-slots-pill" class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0 Active</span>
      </div>
      <div id="st-active-slots" class="p-4 space-y-3 text-xs text-slate-400 font-mono text-center">
        No active Short-Term positions yet. Open one using Guided Entry.
      </div>
    </section>

    <section class="lg:col-span-4 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Guided Slot Entry (Short-Term)</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">User-approved execution only (no autopilot)</p>
      </div>
      <form id="form-st-open-pos" class="p-4 space-y-2.5">
        <label class="block">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Asset (No GOLD)</span>
          <select id="st-open-symbol" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900"></select>
        </label>
        <div class="grid grid-cols-2 gap-2">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Direction</span>
            <select id="st-open-dir" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-900">
              <option value="BUY">BUY</option>
              <option value="SELL">SELL</option>
            </select>
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Protection Mode</span>
            <select id="st-open-mode" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-900">
              <option value="hedge">Hedge Trigger</option>
              <option value="hard_sl">Hard SL</option>
            </select>
          </label>
        </div>
        <div class="grid grid-cols-2 gap-2">
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Drop / Move %</span>
            <input id="st-open-drop" type="number" step="0.1" min="0.1" max="90" value="2.0" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          </label>
          <label class="block">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Lot Size</span>
            <input id="st-open-vol" type="number" step="0.01" min="0.01" value="0.01" required class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
          </label>
        </div>
        <div id="st-drop-suggest-box" class="rounded-lg border border-indigo-200/80 bg-indigo-50/50 px-2.5 py-2 space-y-1 text-[11px] font-mono">
          <div class="flex flex-wrap items-center justify-between gap-1.5">
            <span id="st-suggest-text" class="text-indigo-900 font-semibold">Suggested for Short-Term (1W–1M): —</span>
            <button type="button" id="st-apply-suggest" data-apply-suggest="st" class="px-2 py-0.5 rounded bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold transition">Apply</button>
          </div>
          <div id="st-eta-readout" class="text-[10px] text-slate-600">Est. Time: —</div>
        </div>
        <div id="st-calc-preview" class="rounded-lg border border-slate-200 bg-slate-50 p-2.5 space-y-1 text-[11px] font-mono text-slate-700">
          <div class="flex justify-between"><span>Entry / Trigger:</span><strong id="st-prev-trigger">—</strong></div>
          <div class="flex justify-between"><span>Risk (Held $):</span><strong id="st-prev-risk" class="text-amber-700">$0.00</strong></div>
          <div class="flex justify-between"><span>Remaining Cap:</span><strong id="st-prev-rem" class="text-indigo-700">$0.00</strong></div>
        </div>
        <div id="st-margin-info" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] font-mono text-slate-600">
          Margin: Est. — · Free: —
        </div>
        <button type="submit" id="st-open-submit" class="w-full px-3 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition">Open Guided Position</button>
      </form>
    </section>
  </div>

  <!-- Separate Hedged / Locked Bucket (0 Net Exposure · Held Risk Released) -->
  <section class="bg-white rounded-xl border border-amber-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-amber-100 bg-amber-50/60">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Short-Term Hedged / Locked Positions Bucket</h3>
          <span class="px-2 py-0.5 rounded bg-white border border-amber-200 font-mono text-[10px] font-bold text-amber-800">0 Net Exposure · Held Risk Released</span>
        </div>
        <p class="text-[11px] text-slate-600 mt-0.5">Hedge-locking freezes exposure &amp; releases Held Risk back into Available Cap. Unlock to resume, or Offset Close once Profit Buffer covers locked loss.</p>
      </div>
      <span id="st-hedge-count-pill" class="px-2 py-0.5 rounded bg-amber-100 font-mono text-[10px] font-bold text-amber-900">0 Locked</span>
    </div>
    <div class="p-4 space-y-3">
      <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-3">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
          <span id="st-recovery-lbl" class="text-slate-700 font-semibold">Short-Term Profit Buffer: +$0.00 vs Locked Loss: $0.00</span>
          <strong id="st-recovery-pct" class="text-emerald-700">0% Covered</strong>
        </div>
        <div class="mt-1.5 h-2 w-full rounded-full bg-slate-200 overflow-hidden">
          <div id="st-recovery-bar" class="h-full rounded-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
        </div>
      </div>
      <div id="st-hedges-list" class="space-y-2 text-xs text-slate-400 font-mono text-center py-2">No hedged / locked positions in Short-Term bucket.</div>
    </div>
  </section>

  <!-- Portfolio Timing & Rebalance Event Tracker (Prominent on Short-Term 1W-1M) -->
  <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-indigo-100 bg-indigo-50/50">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Short-Term Timing &amp; Rebalance Tracker (1W–1M Horizon)</h3>
        <p class="text-[11px] text-slate-600 mt-0.5">Clock starts on first position opened · Every entry, trim, hedge, or close updates Last Rebalance</p>
      </div>
      <span id="st-started-at-pill" class="px-2 py-0.5 rounded bg-white border border-indigo-200 font-mono text-[10px] font-bold text-indigo-800">Started: —</span>
    </div>
    <div id="st-timeline-list" class="p-4 space-y-2 text-xs font-mono text-slate-400">
      No Short-Term portfolio events recorded yet.
    </div>
  </section>

</div>
