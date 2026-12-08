<?php declare(strict_types=1); ?>
<div id="tab-manual-trade" class="space-y-4 sm:space-y-5<?= ($activeTab === 'manual-trade' ? '' : ' hidden') ?>">

  <!-- 1. DESK ALLOCATION & RISK SAFEGUARD STRIP -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-3.5 sm:p-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">Manual Trade Desk</h2>
          <span class="pill pill-indigo font-mono text-[10px]">Magic #820001</span>
          <span id="mt-account-mode-pill" class="pill pill-neutral text-[10px]">MT5: Checking…</span>
          <span id="mt-vps-state-pill" class="pill pill-neutral text-[10px]">Syncing…</span>
        </div>
        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
          Isolated Risk-Protected Execution · Multi-Timeframe Structure &amp; Liquidity · Exness-Exact Auto-Lot &amp; Auto-TP
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button type="button" id="btn-mt-open-config" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-xs font-semibold text-white shadow-sm transition">
          <span>Desk Risk Config</span>
        </button>
        <button type="button" id="btn-mt-refresh" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
          <span>Refresh</span>
        </button>
      </div>
    </div>

    <!-- Compact Responsive Risk & Safeguard KPI Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 mt-3.5 pt-3.5 border-t border-slate-100">
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-3 py-2">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Allocated / Valuation</div>
        <div id="mt-kpi-alloc" class="text-xs sm:text-[13px] font-extrabold font-mono text-slate-900 mt-0.5">—</div>
        <div id="mt-kpi-netpnl" class="text-[10px] font-mono text-slate-500 mt-0.5">Net: —</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-3 py-2">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Risk Stage</div>
        <div id="mt-kpi-tier" class="text-xs sm:text-[13px] font-extrabold text-indigo-700 mt-0.5 truncate">—</div>
        <div id="mt-kpi-cycle" class="text-[10px] font-mono text-slate-500 mt-0.5">Cycle #1</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-3 py-2">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Next Trade Risk</div>
        <div id="mt-kpi-risk" class="text-xs sm:text-[13px] font-extrabold font-mono text-slate-900 mt-0.5">—</div>
        <div id="mt-kpi-band" class="text-[10px] font-mono text-slate-500 mt-0.5">Band: —</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-3 py-2">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Daily Safeguard</div>
        <div id="mt-kpi-safeguard" class="text-xs sm:text-[13px] font-extrabold font-mono text-emerald-700 mt-0.5">—</div>
        <div id="mt-kpi-safeguard-sub" class="text-[10px] font-mono text-slate-500 mt-0.5 truncate">—</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-3 py-2">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Open / Pending</div>
        <div id="mt-kpi-open" class="text-xs sm:text-[13px] font-extrabold font-mono text-slate-900 mt-0.5">0 / 0</div>
        <div id="mt-kpi-float" class="text-[10px] font-mono text-slate-500 mt-0.5">Float: $0.00</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-3 py-2">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Free MT5 Pool</div>
        <div id="mt-kpi-pool" class="text-xs sm:text-[13px] font-extrabold font-mono text-slate-900 mt-0.5">—</div>
        <div id="mt-kpi-pool-sub" class="text-[10px] font-mono text-slate-500 mt-0.5 truncate">Live Bal: —</div>
      </div>
    </div>
  </section>

  <!-- 2. MULTI-ASSET WATCHLIST & 3-MODE BAR + LIVE QUOTE / BIAS -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-3.5 sm:p-4 space-y-3">
    <!-- Watchlist Row -->
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 min-w-0 flex-1" id="mt-watchlist-bar">
        <span class="text-xs text-slate-400 font-mono">Loading watchlist…</span>
      </div>
      <button type="button" id="btn-mt-add-symbol" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-indigo-200 bg-indigo-50/70 hover:bg-indigo-100 text-[11px] font-bold text-indigo-700 shrink-0 transition">
        <span>+ Add Asset</span>
      </button>
    </div>

    <!-- Mode Switcher + Live Bias + Live Bid/Ask/Spread -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2.5 pt-2.5 border-t border-slate-100">
      <div class="grid grid-cols-3 gap-1.5 sm:inline-flex sm:items-center bg-slate-100/90 p-1 rounded-xl border border-slate-200/70" id="mt-mode-switcher">
        <button type="button" data-mt-mode="swing" class="mt-mode-btn px-2.5 py-1.5 rounded-lg text-left sm:text-center transition">
          <div class="text-[11px] font-extrabold leading-tight">Swing</div>
          <div class="text-[9px] font-mono opacity-80 leading-tight mt-0.5">MN1·1D·1H·15M</div>
        </button>
        <button type="button" data-mt-mode="intraday" class="mt-mode-btn px-2.5 py-1.5 rounded-lg text-left sm:text-center transition">
          <div class="text-[11px] font-extrabold leading-tight">Intraday</div>
          <div class="text-[9px] font-mono opacity-80 leading-tight mt-0.5">1W·4H·15M·3M</div>
        </button>
        <button type="button" data-mt-mode="scalp" class="mt-mode-btn px-2.5 py-1.5 rounded-lg text-left sm:text-center transition">
          <div class="text-[11px] font-extrabold leading-tight">Scalp</div>
          <div class="text-[9px] font-mono opacity-80 leading-tight mt-0.5">1D·1H·5M·1M</div>
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2 text-[11px] font-mono">
        <span id="mt-bias-badge" class="pill pill-neutral">Bias: —</span>
        <span id="mt-bias-levels" class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 text-slate-700">PDH: — · PDL: —</span>
        <span id="mt-quote-strip" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-semibold">Bid — · Ask — · Sp —</span>
      </div>
    </div>
  </section>

  <!-- 3. MAIN WORKSPACE: CHART(S) + EXNESS-STYLE ORDER TICKET -->
  <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">

    <!-- CHART AREA (8 cols on XL) -->
    <section class="xl:col-span-8 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
      <!-- Chart Controls + Mobile/Unified TF Tabs -->
      <div class="px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-200/80 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <!-- Prominent TF Tabs (Primary switcher on mobile; also lets desktop focus any TF in big canvas) -->
          <div class="grid grid-cols-4 gap-1 sm:inline-flex bg-white p-1 rounded-xl border border-slate-200/90 w-full sm:w-auto" id="mt-tf-tabs">
            <button type="button" data-mt-pane="main" class="mt-tf-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition text-center">Main</button>
            <button type="button" data-mt-pane="mss"  class="mt-tf-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition text-center">MSS</button>
            <button type="button" data-mt-pane="htf"  class="mt-tf-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition text-center">HTF</button>
            <button type="button" data-mt-pane="bias" class="mt-tf-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition text-center">Bias</button>
          </div>

          <!-- Layer Toggles + Reset Zoom -->
          <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
            <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white border border-slate-200 cursor-pointer select-none font-medium text-slate-700">
              <input type="checkbox" id="mt-filter-ms" checked class="accent-indigo-600" />
              <span>BOS/HH/LL</span>
            </label>
            <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white border border-slate-200 cursor-pointer select-none font-medium text-slate-700">
              <input type="checkbox" id="mt-filter-lq" checked class="accent-indigo-600" />
              <span>LQ Zones</span>
            </label>
            <label class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white border border-slate-200 cursor-pointer select-none font-medium text-slate-700">
              <input type="checkbox" id="mt-filter-bias" checked class="accent-indigo-600" />
              <span>Prev H/L</span>
            </label>
            <button type="button" id="btn-mt-reset-zoom" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 font-semibold text-slate-700">
              Reset Zoom
            </button>
          </div>
        </div>

        <!-- Tap-to-Set Hint Banner (visible when Tap-Chart mode active) -->
        <div id="mt-tap-hint" class="hidden flex items-center justify-between gap-2 px-3 py-1.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs font-semibold text-indigo-800">
          <span id="mt-tap-hint-text">Tap anywhere on the chart to set Stop-Loss price</span>
          <button type="button" id="btn-mt-cancel-tap" class="px-2 py-0.5 rounded-md bg-white border border-indigo-200 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100">Done</button>
        </div>
      </div>

      <!-- Desktop Multi-Pane Layout (>= lg: Big Primary + 3 Side Panes; < lg: Single Full-Width Tabbed Chart) -->
      <div class="grid grid-cols-1 lg:grid-cols-12">
        <!-- Big Active Chart Canvas -->
        <div class="lg:col-span-8 lg:border-r border-slate-200/80">
          <div class="flex items-center justify-between px-3 py-1.5 bg-white border-b border-slate-100 text-[11px] font-mono">
            <div class="flex items-center gap-2 min-w-0">
              <span id="mt-primary-pane-label" class="px-2 py-0.5 rounded bg-slate-900 text-white font-bold">MAIN</span>
              <span id="mt-primary-overlay-count" class="text-slate-500 truncate">0 overlays</span>
            </div>
            <span id="mt-primary-last-px" class="font-bold text-slate-800">—</span>
          </div>
          <div id="mt-primary-chart" class="w-full h-[395px] sm:h-[430px] lg:h-[505px] relative cursor-crosshair"></div>
        </div>

        <!-- Desktop MTF Side Rail (hidden on mobile < lg via .mt-desktop-side-rail CSS) -->
        <div class="mt-desktop-side-rail lg:col-span-4 flex-col divide-y divide-slate-200/80 bg-slate-50/40" id="mt-desktop-side-rail">
          <!-- Populated dynamically with the 3 non-focused panes (e.g. MSS, HTF, Bias) -->
        </div>
      </div>
    </section>

    <!-- 4. EXNESS-STYLE INTERACTIVE ORDER EXECUTION PANEL (4 cols on XL) -->
    <section class="xl:col-span-4 bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 space-y-3.5">
      <div class="flex items-center justify-between gap-2">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900">Order Ticket &amp; Risk Calc</h3>
          <div id="mt-ticket-sym-sub" class="text-[11px] font-mono text-slate-500">—</div>
        </div>
        <span id="mt-ticket-gate-pill" class="pill pill-neutral text-[10px]">CHECKING</span>
      </div>

      <!-- Instant vs Pending Tabs -->
      <div class="grid grid-cols-2 gap-1.5 bg-slate-100 p-1 rounded-xl border border-slate-200/70">
        <button type="button" id="btn-mt-ordmode-instant" class="py-1.5 rounded-lg text-xs font-bold bg-white text-slate-900 shadow-xs transition">Instant (Market)</button>
        <button type="button" id="btn-mt-ordmode-pending" class="py-1.5 rounded-lg text-xs font-bold text-slate-500 hover:text-slate-800 transition">Pending (Limit/Stop)</button>
      </div>

      <!-- Pending Type Selector (shown only when Pending mode active) -->
      <div id="mt-pending-type-wrap" class="hidden grid grid-cols-2 gap-1.5">
        <button type="button" data-mt-pend="LIMIT" class="mt-pend-btn py-1.5 rounded-xl border border-indigo-300 bg-indigo-50 text-indigo-800 text-[11px] font-bold">Limit Order</button>
        <button type="button" data-mt-pend="STOP"  class="mt-pend-btn py-1.5 rounded-xl border border-slate-200 bg-white text-slate-600 text-[11px] font-bold">Stop Order</button>
      </div>

      <!-- BUY / SELL Toggle -->
      <div class="grid grid-cols-2 gap-2">
        <button type="button" id="btn-mt-side-buy" class="py-2.5 rounded-xl font-extrabold text-xs border-2 border-emerald-600 bg-emerald-600 text-white shadow-sm transition">
          <div>BUY</div>
          <div id="mt-btn-ask-px" class="text-[10px] font-mono opacity-90 mt-0.5">—</div>
        </button>
        <button type="button" id="btn-mt-side-sell" class="py-2.5 rounded-xl font-extrabold text-xs border-2 border-slate-200 bg-white text-rose-700 hover:bg-rose-50 transition">
          <div>SELL</div>
          <div id="mt-btn-bid-px" class="text-[10px] font-mono opacity-80 mt-0.5">—</div>
        </button>
      </div>

      <!-- Pending Entry Price (shown only in Pending mode) -->
      <div id="mt-entry-input-wrap" class="hidden space-y-1.5">
        <div class="flex items-center justify-between gap-2">
          <label for="mt-input-entry" class="text-[11px] font-bold text-slate-700">Pending Entry Price</label>
          <button type="button" id="btn-mt-tap-entry" class="px-2 py-0.5 rounded-lg border border-indigo-200 bg-indigo-50 text-[10px] font-bold text-indigo-700 hover:bg-indigo-100 transition">
            Tap Chart &rarr; Entry
          </button>
        </div>
        <div class="flex items-center gap-1.5">
          <button type="button" data-nudge="entry" data-dir="-1" class="w-9 h-9 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 font-bold text-slate-700 shrink-0">&minus;</button>
          <input type="number" step="any" id="mt-input-entry" placeholder="Enter limit/stop price" class="w-full h-9 px-3 rounded-xl border border-slate-200 font-mono text-xs font-bold text-slate-900 focus:outline-none focus:border-indigo-500" />
          <button type="button" data-nudge="entry" data-dir="1" class="w-9 h-9 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 font-bold text-slate-700 shrink-0">+</button>
        </div>
      </div>

      <!-- Stop-Loss Price + Interactive Tap Chart + Swing Snap -->
      <div class="space-y-1.5">
        <div class="flex items-center justify-between gap-2">
          <label for="mt-input-sl" class="text-[11px] font-bold text-slate-700">Stop-Loss Price <span class="text-rose-600">*</span></label>
          <button type="button" id="btn-mt-tap-sl" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 text-[10px] font-bold text-rose-700 hover:bg-rose-100 transition">
            Tap Chart &rarr; Set SL
          </button>
        </div>
        <div class="flex items-center gap-1.5">
          <button type="button" data-nudge="sl" data-dir="-1" class="w-9 h-9 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 font-bold text-slate-700 shrink-0">&minus;</button>
          <input type="number" step="any" id="mt-input-sl" placeholder="Tap chart or enter SL" class="w-full h-9 px-3 rounded-xl border border-slate-200 font-mono text-xs font-bold text-slate-900 focus:outline-none focus:border-rose-500" />
          <button type="button" data-nudge="sl" data-dir="1" class="w-9 h-9 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 font-bold text-slate-700 shrink-0">+</button>
        </div>
        <div class="grid grid-cols-2 gap-1.5">
          <button type="button" id="btn-mt-snap-swing-lo" class="py-1 px-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 text-[10px] font-semibold text-slate-700 font-mono transition">
            Snap Swing Low
          </button>
          <button type="button" id="btn-mt-snap-swing-hi" class="py-1 px-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-rose-50 hover:border-rose-200 text-[10px] font-semibold text-slate-700 font-mono transition">
            Snap Swing High
          </button>
        </div>
      </div>

      <!-- Risk-to-Reward Preset Buttons + Custom RR / TP -->
      <div class="space-y-1.5">
        <div class="flex items-center justify-between">
          <span class="text-[11px] font-bold text-slate-700">Auto Take-Profit (R:R)</span>
          <span id="mt-auto-tp-label" class="text-[11px] font-mono font-bold text-emerald-700">TP: —</span>
        </div>
        <div class="grid grid-cols-5 gap-1">
          <button type="button" data-mt-rr="1.5" class="mt-rr-btn py-1.5 rounded-lg border border-slate-200 bg-white text-[11px] font-mono font-bold text-slate-700">1:1.5</button>
          <button type="button" data-mt-rr="2"   class="mt-rr-btn py-1.5 rounded-lg border border-indigo-500 bg-indigo-50 text-[11px] font-mono font-bold text-indigo-800">1:2</button>
          <button type="button" data-mt-rr="3"   class="mt-rr-btn py-1.5 rounded-lg border border-slate-200 bg-white text-[11px] font-mono font-bold text-slate-700">1:3</button>
          <button type="button" data-mt-rr="4"   class="mt-rr-btn py-1.5 rounded-lg border border-slate-200 bg-white text-[11px] font-mono font-bold text-slate-700">1:4</button>
          <input type="number" step="0.1" min="0.5" id="mt-input-rr" value="2" title="Custom R:R" class="h-8 px-1.5 rounded-lg border border-slate-200 font-mono text-[11px] font-bold text-center text-slate-900 focus:outline-none focus:border-indigo-500" />
        </div>
      </div>

      <!-- Optional Lot Override (Capped by Risk Stage) -->
      <div class="flex items-center justify-between gap-2 pt-1">
        <label for="mt-input-lot-override" class="text-[11px] font-semibold text-slate-600">Lot Override <span class="text-slate-400 font-normal">(optional, risk-capped)</span></label>
        <input type="number" step="any" min="0" id="mt-input-lot-override" placeholder="Auto" class="w-24 h-8 px-2.5 rounded-lg border border-slate-200 font-mono text-xs font-bold text-right text-slate-900 focus:outline-none focus:border-indigo-500" />
      </div>

      <!-- Exness-Style Live Pre-Trade Risk / Reward Breakdown Box -->
      <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 space-y-2 text-xs">
        <div class="grid grid-cols-2 gap-2 font-mono">
          <div>
            <div class="text-[10px] font-sans font-semibold text-slate-400 uppercase">Auto Lot</div>
            <div id="mt-calc-lot" class="text-sm font-extrabold text-slate-900">—</div>
          </div>
          <div class="text-right">
            <div class="text-[10px] font-sans font-semibold text-slate-400 uppercase">Entry &rarr; SL Dist</div>
            <div id="mt-calc-dist" class="text-xs font-bold text-slate-700">—</div>
          </div>
          <div>
            <div class="text-[10px] font-sans font-semibold text-slate-400 uppercase">Est. Risk</div>
            <div id="mt-calc-risk" class="text-xs font-extrabold text-rose-600">—</div>
          </div>
          <div class="text-right">
            <div class="text-[10px] font-sans font-semibold text-slate-400 uppercase">Est. Reward</div>
            <div id="mt-calc-reward" class="text-xs font-extrabold text-emerald-600">—</div>
          </div>
        </div>
        <div id="mt-calc-status-msg" class="text-[11px] leading-snug text-slate-500 pt-1.5 border-t border-slate-200/70">
          Tap the chart or enter Stop-Loss to preview exact MT5 lot &amp; TP.
        </div>
      </div>

      <!-- 1-Click Execute Button -->
      <button type="button" id="btn-mt-execute" disabled class="w-full py-3 rounded-xl font-extrabold text-xs sm:text-sm text-white bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed shadow-sm transition">
        Place Market BUY
      </button>
    </section>
  </div>

  <!-- 5. OPEN POSITIONS, PENDING ORDERS & RECENT HISTORY -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 bg-slate-50/80 border-b border-slate-200/80">
      <div class="inline-flex items-center gap-1 bg-white p-1 rounded-xl border border-slate-200/90" id="mt-blotter-tabs">
        <button type="button" data-mt-blotter="open"    class="mt-blotter-tab px-3 py-1 rounded-lg text-xs font-bold bg-slate-900 text-white">Open (<span id="mt-cnt-open">0</span>)</button>
        <button type="button" data-mt-blotter="pending" class="mt-blotter-tab px-3 py-1 rounded-lg text-xs font-bold text-slate-600">Pending (<span id="mt-cnt-pending">0</span>)</button>
        <button type="button" data-mt-blotter="history" class="mt-blotter-tab px-3 py-1 rounded-lg text-xs font-bold text-slate-600">History (<span id="mt-cnt-history">0</span>)</button>
      </div>
      <div id="mt-last-cmd-status" class="text-[11px] font-mono text-slate-500 truncate">Ready</div>
    </div>

    <div id="mt-blotter-open" class="p-3.5 sm:p-4">
      <div class="text-xs text-slate-400 text-center py-4">No open Manual Trade Desk positions (Magic #820001).</div>
    </div>
    <div id="mt-blotter-pending" class="hidden p-3.5 sm:p-4">
      <div class="text-xs text-slate-400 text-center py-4">No active pending orders (Magic #820001).</div>
    </div>
    <div id="mt-blotter-history" class="hidden p-3.5 sm:p-4">
      <div class="text-xs text-slate-400 text-center py-4">No closed Manual Desk trades recorded yet.</div>
    </div>
  </section>

</div>

<!-- MODAL: DESK RISK CONFIG (CONFIGURE_DESK) -->
<div id="modal-mt-config" class="modal-backdrop hidden">
  <div class="w-full max-w-xl bg-white rounded-2xl border border-slate-200/90 shadow-xl p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-slate-100">
      <div>
        <h3 class="text-base font-extrabold text-slate-900">Manual Desk Risk &amp; Safeguard Config</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Shares Conservation-of-Money balance pool with active Algo Clients (Magic #820001)</p>
      </div>
      <button type="button" class="w-8 h-8 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center text-sm" data-close-modal="modal-mt-config">✕</button>
    </div>
    <form id="form-mt-config" class="space-y-4 mt-4" novalidate>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="field">
          <span>Allocated Capital ($)</span>
          <input type="number" step="any" min="1" id="mt-cfg-capital" required />
        </label>
        <label class="field">
          <span>Default R:R (1:X)</span>
          <input type="number" step="0.1" min="0.5" id="mt-cfg-rr" required />
        </label>
        <label class="field">
          <span>Risk Model</span>
          <select id="mt-cfg-rm-id"></select>
        </label>
        <label class="field">
          <span>Max Open Trades</span>
          <input type="number" step="1" min="1" max="10" id="mt-cfg-max-open" />
        </label>
        <label class="field">
          <span>Profit Target ($)</span>
          <input type="number" step="any" min="1" id="mt-cfg-target" />
        </label>
        <label class="field">
          <span>Terminal Floor ($)</span>
          <input type="number" step="any" min="0" id="mt-cfg-floor" />
        </label>
        <label class="field">
          <span>Daily Safeguard Model</span>
          <select id="mt-cfg-dd-id"></select>
        </label>
        <label class="field">
          <span>Position Sizer</span>
          <select id="mt-cfg-sz-id"></select>
        </label>
        <label class="field">
          <span>Max Trades Daily</span>
          <input type="number" step="1" min="1" id="mt-cfg-max-trades" />
        </label>
        <label class="field">
          <span>Max Daily Losses</span>
          <input type="number" step="1" min="1" id="mt-cfg-max-losses" />
        </label>
        <label class="field">
          <span>Min Trades for WR Check</span>
          <input type="number" step="1" min="1" id="mt-cfg-min-wr-trades" />
        </label>
        <label class="field">
          <span>Risk Tolerance ($)</span>
          <input type="number" step="0.5" min="0" id="mt-cfg-tol" />
        </label>
      </div>
      <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
        <button type="button" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700" data-close-modal="modal-mt-config">Cancel</button>
        <button type="submit" id="btn-mt-save-config" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm">Save Desk Config</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: ADD ASSET TO WATCHLIST -->
<div id="modal-mt-add-symbol" class="modal-backdrop hidden">
  <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200/90 shadow-xl p-5">
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
      <h3 class="text-base font-extrabold text-slate-900">Add Asset to Watchlist</h3>
      <button type="button" class="w-8 h-8 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center text-sm" data-close-modal="modal-mt-add-symbol">✕</button>
    </div>
    <div class="mt-3 space-y-3">
      <input type="text" id="mt-symbol-search" placeholder="Search MT5 symbol (e.g. XAUUSDm, EURUSDm, BTCUSDTm)..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono focus:outline-none focus:border-indigo-500" />
      <div id="mt-symbol-list" class="max-h-64 overflow-y-auto divide-y divide-slate-100 border border-slate-200/80 rounded-xl"></div>
      <div class="flex items-center gap-2 pt-1">
        <input type="text" id="mt-custom-symbol" placeholder="Or type exact symbol (e.g. EURUSDm)" class="flex-1 px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono" />
        <button type="button" id="btn-mt-add-custom-sym" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-bold text-white">Add</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: MODIFY SL/TP (OPEN POSITION OR PENDING ORDER) -->
<div id="modal-mt-modify" class="modal-backdrop hidden">
  <div class="w-full max-w-sm bg-white rounded-2xl border border-slate-200/90 shadow-xl p-5">
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
      <h3 id="mt-mod-title" class="text-base font-extrabold text-slate-900">Modify SL / TP</h3>
      <button type="button" class="w-8 h-8 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center text-sm" data-close-modal="modal-mt-modify">✕</button>
    </div>
    <form id="form-mt-modify" class="space-y-3 mt-3.5" novalidate>
      <input type="hidden" id="mt-mod-ticket" />
      <input type="hidden" id="mt-mod-is-pending" />
      <label id="mt-mod-entry-wrap" class="field hidden">
        <span>Pending Entry Price</span>
        <input type="number" step="any" id="mt-mod-entry" />
      </label>
      <label class="field">
        <span>Stop-Loss Price</span>
        <input type="number" step="any" id="mt-mod-sl" required />
      </label>
      <label class="field">
        <span>Take-Profit Price</span>
        <input type="number" step="any" id="mt-mod-tp" />
      </label>
      <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
        <button type="button" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700" data-close-modal="modal-mt-modify">Cancel</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white">Update Order</button>
      </div>
    </form>
  </div>
</div>
