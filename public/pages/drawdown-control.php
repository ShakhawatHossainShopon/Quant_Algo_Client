<?php declare(strict_types=1); ?>
<div id="tab-drawdown-control" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'drawdown-control' ? '' : ' hidden') ?>">

  <!-- Simple Header -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2.5">
      <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Drawdown Control</h2>
      <span id="dc-univ-pill" class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">Universal: OFF</span>
      <span id="dc-daily-pill" class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">Daily: OK</span>
      <span id="dc-mt5-live-pill" class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">MT5 Live: 0 Open</span>
      <span data-cap-updated class="text-[11px] font-mono text-slate-400">Syncing…</span>
    </div>
    <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
  </section>

  <!-- Control Form: Compact Universal Gate + Visual Explanatory Daily Drawdown -->
  <form id="form-dd-control" class="space-y-4">

    <!-- 1. Universal Drawdown (Compact Zero-Balance Safety Gate) -->
    <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-start gap-3">
        <div class="w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center font-mono text-xs font-extrabold shrink-0">0$</div>
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">1. Universal Drawdown (Zero-Balance Safety Gate)</h3>
            <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-mono font-bold text-slate-700">Live Equity: <strong id="dc-univ-equity">$0.00</strong></span>
          </div>
          <p class="text-[11px] text-slate-500 mt-0.5">Default broker-failover gate — if Account Equity or Balance reaches <span class="font-mono font-bold text-slate-700">$0.00</span>, VPS closes ALL open positions &amp; blocks entries.</p>
        </div>
      </div>
      <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800 cursor-pointer shrink-0">
        <input id="dc-univ-enabled" type="checkbox" checked class="rounded border-slate-300 text-slate-900 focus:ring-slate-500" />
        <span>ON</span>
      </label>
    </section>

    <!-- 2. Daily Drawdown (Explanatory Visual Dashboard · 3:00 AM BDT Reset) -->
    <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b border-indigo-100 bg-indigo-50/40">
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">2. Daily Drawdown Protection</h3>
            <span id="dc-reset-countdown" class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 font-mono text-[10px] font-bold">Resets in --h --m --s (03:00 AM BDT)</span>
          </div>
          <p class="text-[11px] text-slate-500 mt-0.5">Two-stage smart shield inside one Daily Limit: <strong class="text-slate-700">80%</strong> stops new Algo/Manual risk, <strong class="text-amber-700">90%</strong> auto-hedges Investment.</p>
        </div>
        <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-indigo-200 text-xs font-bold text-indigo-700 cursor-pointer">
          <input id="dc-daily-enabled" type="checkbox" checked class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500" />
          <span>ON</span>
        </label>
      </div>

      <div class="p-4 space-y-4">

        <!-- Visual 2-Track Live Gauges -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

          <!-- Track A: 80% Risk-Taken Gate (Algo + Manual) -->
          <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3.5 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-indigo-600 text-white font-mono text-[10px] font-extrabold">80% GATE</span>
                <span class="text-xs font-extrabold text-slate-900">Algo + Manual Risk <span id="dc-80-limit-lbl" class="font-mono text-indigo-700">($80.00)</span></span>
              </div>
              <span id="dc-80-status-badge" class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">ENTRIES OPEN</span>
            </div>

            <div class="flex items-baseline justify-between font-mono">
              <div>
                <span id="dc-daily-risk-taken" class="text-base font-extrabold text-slate-900">$0.00 / $80.00</span>
                <span id="dc-80-pct" class="text-[11px] font-bold text-indigo-600 ml-1.5">(0%)</span>
              </div>
              <span id="dc-80-rem" class="text-[11px] text-slate-500">$80.00 left</span>
            </div>

            <!-- Bar with 80% marker -->
            <div class="relative h-3 w-full rounded-full bg-slate-200/80 overflow-hidden">
              <div id="dc-80-bar" class="h-full bg-indigo-600 transition-all duration-300 rounded-full" style="width:0%"></div>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-0.5 text-[11px] font-mono">
              <div class="rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5">
                <span class="text-[10px] font-sans text-slate-500 block">Today Realized Loss</span>
                <strong id="dc-am-realized-loss" class="text-slate-800">$0.00</strong>
              </div>
              <div class="rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5">
                <span class="text-[10px] font-sans text-slate-500 block">Open SL Risk (BE = $0)</span>
                <strong id="dc-am-open-risk" class="text-slate-800">$0.00</strong>
              </div>
            </div>

            <p class="text-[11px] text-slate-600 leading-relaxed">
              <strong class="text-slate-800">What happens at 80%:</strong> Blocks <strong>NEW</strong> entries in Algo &amp; Manual. Your running SL-protected trades stay open so they can still win.
            </p>
          </div>

          <!-- Track B: 90% Live Equity DD Gate (Investment Auto-Hedge) -->
          <div class="rounded-xl border border-amber-200/90 bg-amber-50/25 p-3.5 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-amber-500 text-white font-mono text-[10px] font-extrabold">90% GATE</span>
                <span class="text-xs font-extrabold text-slate-900">Today Equity DD <span id="dc-90-limit-lbl" class="font-mono text-amber-800">(-$90.00)</span></span>
              </div>
              <span id="dc-90-status-badge" class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">MONITORING</span>
            </div>

            <div class="flex items-baseline justify-between font-mono">
              <div>
                <span id="dc-daily-loss" class="text-base font-extrabold text-rose-700">-$0.00 / -$90.00</span>
                <span id="dc-90-pct" class="text-[11px] font-bold text-amber-700 ml-1.5">(0%)</span>
              </div>
              <span id="dc-90-rem" class="text-[11px] text-slate-500">$90.00 buffer</span>
            </div>

            <div class="relative h-3 w-full rounded-full bg-amber-100/90 overflow-hidden">
              <div id="dc-90-bar" class="h-full bg-amber-500 transition-all duration-300 rounded-full" style="width:0%"></div>
            </div>

            <div class="grid grid-cols-3 gap-2 pt-0.5 text-[11px] font-mono">
              <div class="rounded-lg bg-white border border-amber-200/80 px-2.5 py-1.5">
                <span class="text-[10px] font-sans text-slate-500 block">Live Floating PnL</span>
                <strong id="dc-live-float" class="text-slate-800">$0.00</strong>
              </div>
              <div class="rounded-lg bg-white border border-amber-200/80 px-2.5 py-1.5">
                <span class="text-[10px] font-sans text-slate-500 block">Today Net (Real+Float)</span>
                <strong id="dc-daily-net" class="text-slate-800">$0.00</strong>
              </div>
              <div class="rounded-lg bg-white border border-amber-200/80 px-2.5 py-1.5">
                <span class="text-[10px] font-sans text-slate-500 block">100% Daily Cap</span>
                <strong id="dc-100-cap" class="text-slate-800">$100.00</strong>
              </div>
            </div>

            <p class="text-[11px] text-slate-600 leading-relaxed">
              <strong class="text-amber-900">What happens at 90%:</strong> Auto-hedges active <strong>Investment</strong> positions (<span class="font-mono">INV|HDG</span>) to freeze floating loss. <strong>Never</strong> closes Algo/Manual trades.
            </p>
          </div>

        </div>

        <!-- Summary Strip + Collapsible Configure Bar -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-mono text-slate-600">
              <span class="px-2.5 py-1 rounded bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold">80% Entry Stop: <strong id="dc-preview-80">$80.00</strong></span>
              <span class="px-2.5 py-1 rounded bg-amber-50 border border-amber-200 text-amber-800 font-bold">90% Auto-Hedge: <strong id="dc-preview-90">$90.00</strong></span>
            </div>
            <button type="button" id="btn-dc-toggle-cfg" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700 transition">Configure ▾</button>
          </div>

          <div id="dc-cfg-panel" class="hidden pt-2.5 border-t border-slate-200/80 flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-wrap items-end gap-3">
              <div class="w-48">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Daily Limit (% of Notional)</label>
                <div class="relative">
                  <input id="dc-daily-pct" type="number" step="0.1" min="0" max="100" value="5" placeholder="5" class="w-full pl-3 pr-7 py-2 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">%</span>
                </div>
                <div id="dc-daily-usd-preview" class="text-[10px] font-mono text-indigo-700 font-semibold mt-0.5">= $0.00</div>
              </div>
              <label class="rounded-lg border border-amber-200/90 bg-white px-3 py-2 flex items-center gap-2.5 cursor-pointer">
                <input id="dc-daily-hedge-90" type="checkbox" checked class="w-4 h-4 rounded border-amber-300 text-amber-600 focus:ring-amber-500 shrink-0" />
                <div>
                  <div class="text-xs font-extrabold text-amber-900">Enable 90% Auto-Hedge</div>
                  <div class="text-[10px] text-amber-700">Lock Investment via INV|HDG</div>
                </div>
              </label>
            </div>
            <button type="submit" id="btn-dc-save" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition">Save Settings</button>
          </div>
        </div>

      </div>
    </section>

  </form>
</div>
