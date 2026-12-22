<?php declare(strict_types=1); ?>
<div id="tab-manual-analytics" class="space-y-3 max-w-full overflow-x-hidden<?= ($activeTab === 'manual-analytics' ? '' : ' hidden') ?>">
  <section class="bg-white rounded-lg border border-slate-200 px-3 py-2.5 space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex flex-wrap items-center gap-2">
        <h2 class="text-xs sm:text-sm font-extrabold tracking-tight text-slate-900">Manual Desk Analytics &amp; Supervision</h2>
        <span class="px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">#820001</span>
        <span class="text-[11px] font-mono text-slate-500">Positions, Equity Curve, 4-Step Risk, Daily Drawdown, History, Logs &amp; AI Profile</span>
      </div>
      <div class="flex items-center gap-1.5 shrink-0">
        <button type="button" onclick="window.QuantApp && window.QuantApp.switchTab('manual-trade')" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-[11px] font-bold text-slate-700 transition">&larr; Back to Manual Trade</button>
      </div>
    </div>
    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100">
      <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mr-1">Asset Filter:</span>
      <div id="ma-desk-asset-pills" class="flex flex-wrap items-center gap-1">
        <button type="button" data-ma-desk-asset="ALL" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-slate-900 text-white transition">All Assets</button>
      </div>
    </div>
  </section>

  <!-- 4. TERMINAL ANALYTICS, RISK LADDER, DAILY DRAWDOWN & BLOTTER DOCK -->
  <section class="bg-white rounded-lg border border-slate-200 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-1.5 px-2 py-1.5 bg-slate-50 border-b border-slate-200">
      <div class="flex items-center gap-0.5 overflow-x-auto no-scrollbar bg-white p-0.5 rounded-md border border-slate-200 max-w-full" id="mt-blotter-tabs">
        <button type="button" data-mt-blotter="open"      class="mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold bg-slate-900 text-white shrink-0">Positions (<span id="mt-cnt-open">0</span>/<span id="mt-cnt-pending">0</span>)</button>
        <button type="button" data-mt-blotter="equity"    class="mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold text-slate-600 shrink-0">Equity &amp; Stats</button>
        <button type="button" data-mt-blotter="risk"      class="mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold text-slate-600 shrink-0">Risk Stage</button>
        <button type="button" data-mt-blotter="drawdown"  class="mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold text-slate-600 shrink-0">Daily Drawdown</button>
        <button type="button" data-mt-blotter="history"   class="mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold text-slate-600 shrink-0">History (<span id="mt-cnt-history">0</span>)</button>
        <button type="button" data-mt-blotter="logs"      class="mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold text-slate-600 shrink-0">Logs (<span id="mt-cnt-logs">0</span>)</button>
        <button type="button" data-mt-blotter="profile"   class="mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold text-indigo-700 shrink-0">AI প্রোফাইল <span id="mt-profile-tab-badge" class="ml-0.5 px-1 py-0.2 rounded bg-indigo-100 text-indigo-800 text-[9px] font-extrabold">—</span></button>
      </div>
      <div id="mt-last-cmd-status" class="text-[10px] font-mono text-slate-500 truncate max-w-full">Ready</div>
    </div>

    <!-- TAB 1: OPEN POSITIONS & PENDING ORDERS -->
    <div id="mt-blotter-open" class="p-2.5 space-y-2.5">
      <div id="mt-open-pos-list" class="text-xs text-slate-400 text-center py-3">No open Manual Trade Desk positions (Magic #820001).</div>
      <div id="mt-pend-ord-wrap" class="hidden pt-2 border-t border-slate-100">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Pending Orders</div>
        <div id="mt-pend-ord-list"></div>
      </div>
    </div>

    <!-- TAB 2: EQUITY CURVE CHART & PERFORMANCE STATS -->
    <div id="mt-blotter-equity" class="hidden p-2.5 space-y-2.5">
      <!-- Compact 8-Cell Performance Summary Grid -->
      <div id="mt-perf-kpis" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-1.5 text-[11px]"></div>

      <!-- Live Interactive SVG Equity Curve Chart -->
      <div class="rounded-md border border-slate-200 bg-slate-50/50 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 bg-white border-b border-slate-200">
          <div class="flex items-center gap-2 text-[11px]">
            <strong class="text-slate-900">Manual Desk Equity Curve</strong>
            <span id="mt-eq-curve-sub" class="text-[10px] font-mono text-slate-500">Reconciled closed deals + live floating valuation</span>
          </div>
          <div class="flex items-center gap-2.5 text-[10px] font-mono text-slate-600">
            <span class="inline-flex items-center gap-1"><i class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></i>Win</span>
            <span class="inline-flex items-center gap-1"><i class="w-2 h-2 rounded-full bg-rose-500 inline-block"></i>Loss</span>
            <span class="inline-flex items-center gap-1"><i class="w-2 h-2 rounded-full bg-blue-600 inline-block"></i>Equity</span>
          </div>
        </div>
        <div id="mt-equity-chart-wrap" class="relative w-full p-2 overflow-x-auto">
          <svg id="mt-equity-svg" class="w-full min-w-[460px] h-[220px] sm:h-[250px] block" viewBox="0 0 820 240" preserveAspectRatio="none"></svg>
          <div id="mt-equity-tooltip" class="bt-chart-tooltip hidden"></div>
        </div>
      </div>
    </div>

    <!-- TAB 3: LIVE 4-STEP RISK MANAGEMENT STAGE & LADDERS -->
    <div id="mt-blotter-risk" class="hidden p-2.5 space-y-2.5">
      <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 rounded-md bg-slate-50 border border-slate-200">
        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
          <strong class="text-slate-900">4-Step Dynamic Risk Management</strong>
          <span id="mt-risk-stage-badge" class="px-2 py-0.5 rounded bg-indigo-600 text-white font-bold text-[10px]">Stage: —</span>
          <span id="mt-risk-cycle-badge" class="px-1.5 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px] font-bold text-slate-700">Cycle #1</span>
          <span id="mt-risk-halt-badge" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 font-mono text-[10px] font-bold">ACTIVE</span>
        </div>
        <div class="flex flex-wrap items-center gap-1 shrink-0">
          <button type="button" id="btn-mt-risk-edit" class="mt-touch-btn h-6 px-2 rounded bg-slate-900 hover:bg-slate-800 text-[10px] font-bold text-white">✎ Edit Risk &amp; Steps</button>
          <button type="button" id="btn-mt-reset-cycle" class="mt-touch-btn h-6 px-2 rounded border border-amber-300 bg-amber-50 hover:bg-amber-100 text-[10px] font-bold text-amber-800" title="Reset Risk Cycle back to Allocated Capital ($0 realized)">↻ Reset Cycle</button>
        </div>
      </div>

      <!-- Compact Risk Balance Isolation Strip -->
      <div id="mt-risk-metrics-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-1.5"></div>

      <!-- Visual Floor-to-Target Progress Bar -->
      <div class="rounded-md bg-slate-50 border border-slate-200 px-3 py-2">
        <div class="flex items-center justify-between text-[10px] font-mono font-bold text-slate-600">
          <span id="mt-ft-floor-lbl">Floor: $0.00</span>
          <span id="mt-ft-base-lbl">Base: $200.00</span>
          <span id="mt-ft-target-lbl">Target: $400.00</span>
        </div>
        <div class="ac-ft-track my-2">
          <div class="ac-ft-mid-mark"></div>
          <div id="mt-ft-fill" class="ac-ft-fill" style="left:50%;width:0%;"></div>
          <div id="mt-ft-dot" class="ac-ft-dot" style="left:50%;"></div>
        </div>
        <div class="flex items-center justify-between text-[10px] font-mono text-slate-600">
          <span id="mt-ft-cushion-floor">Above Floor: —</span>
          <span id="mt-ft-eff-bal" class="font-bold text-slate-900">Effective Bal: —</span>
          <span id="mt-ft-rem-target">To Target: —</span>
        </div>
      </div>

      <!-- Side-by-Side 4-Step Profit Scaling & Drawdown Defense Ladders -->
      <div class="grid grid-cols-1 xl:grid-cols-2 gap-2">
        <div class="rounded-md border border-slate-200 overflow-hidden">
          <div class="flex items-center justify-between px-2.5 py-1.5 bg-emerald-50/70 border-b border-slate-200 text-[11px]">
            <span class="font-bold text-slate-800 inline-flex items-center gap-1.5"><i class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></i>Profit Scaling Ladder (Steps 1–4)</span>
            <span class="font-mono text-[10px] text-emerald-800 font-semibold">min &le; bal &lt; max</span>
          </div>
          <div class="overflow-x-auto">
            <table class="mt-table font-mono">
              <thead><tr><th>Step</th><th>Balance Range</th><th>Cushion</th><th>Risk</th><th>Reward</th><th>Status</th></tr></thead>
              <tbody id="mt-live-profit-ladder"></tbody>
            </table>
          </div>
        </div>

        <div class="rounded-md border border-slate-200 overflow-hidden">
          <div class="flex items-center justify-between px-2.5 py-1.5 bg-amber-50/70 border-b border-slate-200 text-[11px]">
            <span class="font-bold text-slate-800 inline-flex items-center gap-1.5"><i class="w-2 h-2 rounded-full bg-amber-500 inline-block"></i>Drawdown Defense Ladder (Steps 1–4)</span>
            <span class="font-mono text-[10px] text-amber-800 font-semibold">min &lt; bal &le; max</span>
          </div>
          <div class="overflow-x-auto">
            <table class="mt-table font-mono">
              <thead><tr><th>Step</th><th>Balance Range</th><th>Cushion</th><th>Risk</th><th>Reward</th><th>Status</th></tr></thead>
              <tbody id="mt-live-dd-ladder"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 4: OVERALL DAILY DRAWDOWN SAFEGUARD DASHBOARD -->
    <div id="mt-blotter-drawdown" class="hidden p-2.5 space-y-2.5">
      <div id="mt-dd-banner" class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-md border bg-emerald-50 border-emerald-200 text-emerald-900">
        <div class="min-w-0">
          <div id="mt-dd-banner-title" class="text-xs font-extrabold">Daily Trade Safeguard: SAFE TO TRADE</div>
          <div id="mt-dd-banner-sub" class="text-[10px] font-mono opacity-80">Trading Day: — · Auto Reset 03:00 AM BDT</div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
          <span id="mt-dd-daily-pnl" class="px-2 py-0.5 rounded bg-white border border-slate-200 font-mono text-xs font-extrabold text-slate-900">Today: $0.00</span>
          <button type="button" id="btn-mt-reset-daily" class="mt-touch-btn h-6 px-2 rounded border border-rose-300 bg-white hover:bg-rose-50 text-[10px] font-bold text-rose-700" title="Reset today's trade count, losses & pause lockout">↻ Reset Daily</button>
        </div>
      </div>

      <!-- 3 Visual Daily Safeguard Limit Gauges -->
      <div id="mt-dd-gauges" class="grid grid-cols-1 md:grid-cols-3 gap-2"></div>

      <!-- Today's Closed Deals Breakdown -->
      <div class="rounded-md border border-slate-200 overflow-hidden">
        <div class="flex items-center justify-between px-2.5 py-1.5 bg-slate-50 border-b border-slate-200 text-[11px]">
          <strong class="text-slate-800">Today's Closed Manual Trades</strong>
          <span id="mt-dd-today-summary" class="font-mono text-[10px] text-slate-600">—</span>
        </div>
        <div id="mt-dd-today-trades" class="overflow-x-auto"></div>
      </div>
    </div>

    <!-- TAB 5: FULL RECONCILED TRADE HISTORY -->
    <div id="mt-blotter-history" class="hidden p-2.5">
      <div class="text-xs text-slate-400 text-center py-4">No closed Manual Desk trades recorded yet.</div>
    </div>

    <!-- TAB 6: LIVE DESK EVENT & DECISION LOGS -->
    <div id="mt-blotter-logs" class="hidden p-2.5">
      <div class="text-xs text-slate-400 text-center py-4">No desk events recorded yet.</div>
    </div>

    <!-- TAB 7: ASSET-WISE AI DAILY PROFILE PREDICTOR (9 CASES) -->
    <div id="mt-blotter-profile" class="hidden p-2.5 space-y-2.5">
      <div class="text-xs text-slate-400 text-center py-4">Waiting for live asset session profile…</div>
    </div>
  </section>
</div>
