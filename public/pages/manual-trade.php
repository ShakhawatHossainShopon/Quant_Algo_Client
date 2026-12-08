<?php declare(strict_types=1); ?>
<div id="tab-manual-trade" class="space-y-3.5 sm:space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'manual-trade' ? '' : ' hidden') ?>">

  <!-- 1. DESK ALLOCATION & RISK SAFEGUARD STRIP -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-3.5 sm:p-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
          <h2 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">Manual Trade Desk</h2>
          <span class="pill pill-indigo font-mono text-[10px]">Magic #820001</span>
          <span id="mt-account-mode-pill" class="pill pill-neutral text-[10px]">MT5: Checking…</span>
          <span id="mt-vps-state-pill" class="pill pill-neutral text-[10px]">Syncing…</span>
        </div>
        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
          EA v4.10 Execution · 4-Pillar Risk Protection · 3-Mode Structure &amp; Liquidity · Drag SL/TP on Chart
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button type="button" id="btn-mt-open-config" class="mt-touch-btn min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-xs font-semibold text-white shadow-sm transition">
          <span>Desk Risk Config</span>
        </button>
        <button type="button" id="btn-mt-refresh" class="mt-touch-btn min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">
          <span>Refresh</span>
        </button>
      </div>
    </div>

    <!-- Compact Responsive Risk & Safeguard KPI Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 mt-3 pt-3 border-t border-slate-100">
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-2.5 py-2 min-w-0">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Alloc / Valuation</div>
        <div id="mt-kpi-alloc" class="text-xs sm:text-[13px] font-extrabold font-mono text-slate-900 mt-0.5 truncate">—</div>
        <div id="mt-kpi-netpnl" class="text-[10px] font-mono text-slate-500 mt-0.5 truncate">Net: —</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-2.5 py-2 min-w-0">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Risk Stage</div>
        <div id="mt-kpi-tier" class="text-xs sm:text-[13px] font-extrabold text-indigo-700 mt-0.5 truncate">—</div>
        <div id="mt-kpi-cycle" class="text-[10px] font-mono text-slate-500 mt-0.5 truncate">Cycle #1</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-2.5 py-2 min-w-0">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Next Trade Risk</div>
        <div id="mt-kpi-risk" class="text-xs sm:text-[13px] font-extrabold font-mono text-slate-900 mt-0.5 truncate">—</div>
        <div id="mt-kpi-band" class="text-[10px] font-mono text-slate-500 mt-0.5 truncate">Band: —</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-2.5 py-2 min-w-0">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Daily Safeguard</div>
        <div id="mt-kpi-safeguard" class="text-xs sm:text-[13px] font-extrabold font-mono text-emerald-700 mt-0.5 truncate">—</div>
        <div id="mt-kpi-safeguard-sub" class="text-[10px] font-mono text-slate-500 mt-0.5 truncate">—</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-2.5 py-2 min-w-0">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Open / Pending</div>
        <div id="mt-kpi-open" class="text-xs sm:text-[13px] font-extrabold font-mono text-slate-900 mt-0.5">0 / 0</div>
        <div id="mt-kpi-float" class="text-[10px] font-mono text-slate-500 mt-0.5 truncate">Float: $0.00</div>
      </div>
      <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 px-2.5 py-2 min-w-0">
        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Free MT5 Pool</div>
        <div id="mt-kpi-pool" class="text-xs sm:text-[13px] font-extrabold font-mono text-slate-900 mt-0.5 truncate">—</div>
        <div id="mt-kpi-pool-sub" class="text-[10px] font-mono text-slate-500 mt-0.5 truncate">Live Bal: —</div>
      </div>
    </div>
  </section>

  <!-- 2. MULTI-ASSET WATCHLIST & 3-MODE BAR + LIVE QUOTE / BIAS -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-3 sm:p-4 space-y-2.5">
    <!-- Watchlist Row -->
    <div class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5 min-w-0 flex-1" id="mt-watchlist-bar">
        <span class="text-xs text-slate-400 font-mono">Loading watchlist…</span>
      </div>
      <button type="button" id="btn-mt-add-symbol" class="mt-touch-btn min-h-[38px] inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-indigo-200 bg-indigo-50/80 hover:bg-indigo-100 text-[11px] font-bold text-indigo-700 shrink-0 transition">
        <span>+ Add Asset</span>
      </button>
    </div>

    <!-- Mode Switcher + Switching Spinner + Live Bias + Live Bid/Ask/Spread -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2 pt-2.5 border-t border-slate-100">
      <div class="flex items-center gap-2 min-w-0">
        <div class="grid grid-cols-3 gap-1 sm:inline-flex sm:items-center bg-slate-100/90 p-1 rounded-xl border border-slate-200/70 flex-1 sm:flex-initial" id="mt-mode-switcher">
          <button type="button" data-mt-mode="swing" class="mt-mode-btn mt-touch-btn min-h-[38px] px-2.5 py-1.5 rounded-lg text-center transition">
            <div class="text-[11px] font-extrabold leading-tight">Swing</div>
            <div class="text-[9px] font-mono opacity-80 leading-tight mt-0.5">MN1·1D·1H·15M</div>
          </button>
          <button type="button" data-mt-mode="intraday" class="mt-mode-btn mt-touch-btn min-h-[38px] px-2.5 py-1.5 rounded-lg text-center transition">
            <div class="text-[11px] font-extrabold leading-tight">Intraday</div>
            <div class="text-[9px] font-mono opacity-80 leading-tight mt-0.5">1W·4H·15M·3M</div>
          </button>
          <button type="button" data-mt-mode="scalp" class="mt-mode-btn mt-touch-btn min-h-[38px] px-2.5 py-1.5 rounded-lg text-center transition">
            <div class="text-[11px] font-extrabold leading-tight">Scalp</div>
            <div class="text-[9px] font-mono opacity-80 leading-tight mt-0.5">1D·1H·5M·1M</div>
          </button>
        </div>
        <span id="mt-switch-spinner" class="hidden inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-[10px] font-mono font-bold text-indigo-700 shrink-0">
          <span class="w-2 h-2 rounded-full bg-indigo-600 animate-ping"></span>
          <span>Syncing…</span>
        </span>
      </div>

      <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-mono">
        <span id="mt-bias-badge" class="pill pill-neutral">Bias: —</span>
        <span id="mt-bias-levels" class="px-2 py-1 rounded-lg bg-slate-50 border border-slate-200/80 text-slate-700">PDH: — · PDL: —</span>
        <span id="mt-quote-strip" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-semibold">Bid — · Ask —</span>
      </div>
    </div>
  </section>

  <!-- 3. FULL-WIDTH EA v4.10 TRADING WORKSPACE (TRUE FULLSCREEN CONTAINER) -->
  <section id="mt-workspace-card" class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">

    <!-- Fullscreen-Only Compact Top Bar -->
    <div id="mt-fs-header" class="mt-fs-only items-center justify-between gap-2 px-3 py-2 bg-slate-900 text-white border-b border-slate-800 shrink-0">
      <div class="flex items-center gap-2 min-w-0 text-xs font-mono">
        <span id="mt-fs-sym" class="font-extrabold text-white truncate">—</span>
        <span id="mt-fs-mode" class="px-1.5 py-0.5 rounded bg-indigo-600 text-[10px] font-bold uppercase">SCALP</span>
        <span id="mt-fs-quote" class="text-[11px] text-slate-300 truncate">Bid — · Ask —</span>
      </div>
      <button type="button" id="btn-mt-exit-fullscreen" class="mt-touch-btn min-h-[38px] px-3 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-bold text-white shrink-0">
        ✕ Exit Fullscreen
      </button>
    </div>

    <!-- A. TOP CHART CONTROLS: TF TABS + LAYERS + STYLE + FULLSCREEN -->
    <div class="px-3 py-2 bg-slate-50/90 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2 shrink-0">
      <div class="grid grid-cols-4 gap-1 sm:inline-flex bg-white p-1 rounded-xl border border-slate-200/90 w-full sm:w-auto" id="mt-tf-tabs">
        <button type="button" data-mt-pane="main" class="mt-tf-tab mt-touch-btn min-h-[36px] px-2.5 py-1 rounded-lg text-[11px] font-bold transition text-center">Main</button>
        <button type="button" data-mt-pane="mss"  class="mt-tf-tab mt-touch-btn min-h-[36px] px-2.5 py-1 rounded-lg text-[11px] font-bold transition text-center">MSS</button>
        <button type="button" data-mt-pane="htf"  class="mt-tf-tab mt-touch-btn min-h-[36px] px-2.5 py-1 rounded-lg text-[11px] font-bold transition text-center">HTF</button>
        <button type="button" data-mt-pane="bias" class="mt-tf-tab mt-touch-btn min-h-[36px] px-2.5 py-1 rounded-lg text-[11px] font-bold transition text-center">Bias</button>
      </div>

      <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
        <label class="mt-touch-btn min-h-[34px] inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white border border-slate-200 cursor-pointer select-none font-medium text-slate-700">
          <input type="checkbox" id="mt-filter-ms" checked class="accent-indigo-600" />
          <span>BOS/HH/LL</span>
        </label>
        <label class="mt-touch-btn min-h-[34px] inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white border border-slate-200 cursor-pointer select-none font-medium text-slate-700">
          <input type="checkbox" id="mt-filter-lq" checked class="accent-indigo-600" />
          <span>LQ</span>
        </label>
        <label class="mt-touch-btn min-h-[34px] inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white border border-slate-200 cursor-pointer select-none font-medium text-slate-700">
          <input type="checkbox" id="mt-filter-bias" checked class="accent-indigo-600" />
          <span>Prev H/L</span>
        </label>
        <button type="button" id="btn-mt-reset-zoom" class="mt-touch-btn min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 font-semibold text-slate-700">
          Reset
        </button>
        <button type="button" id="btn-mt-open-style" class="mt-touch-btn min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 font-semibold text-slate-700" title="Customize Candle &amp; Grid Colors">
          🎨 Style
        </button>
        <button type="button" id="btn-mt-fullscreen" class="mt-touch-btn min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-800 bg-slate-900 hover:bg-slate-800 font-bold text-white" title="Toggle Fullscreen Chart Workspace">
          ⛶ Full
        </button>
      </div>
    </div>

    <!-- B. EA v4.10 PRIMARY TRADE RIBBON (Sleek on Desktop, Spacious Thumb Grid on Mobile) -->
    <div id="mt-ea-primary-strip" class="px-3 py-2 bg-white border-b border-slate-200/80 shrink-0">
      <div class="grid grid-cols-2 sm:grid-cols-6 lg:flex lg:flex-wrap lg:items-center gap-2">
        <!-- BUY / SELL -->
        <button type="button" id="btn-mt-side-buy" class="mt-touch-btn min-h-[42px] px-3 py-1.5 rounded-xl font-extrabold text-xs border-2 border-blue-600 bg-blue-600 text-white shadow-xs transition flex items-center justify-between gap-2 lg:min-w-[122px]">
          <span>BUY</span>
          <span id="mt-btn-ask-px" class="text-[11px] font-mono opacity-95">—</span>
        </button>
        <button type="button" id="btn-mt-side-sell" class="mt-touch-btn min-h-[42px] px-3 py-1.5 rounded-xl font-extrabold text-xs border-2 border-slate-200 bg-white text-slate-900 hover:bg-slate-50 transition flex items-center justify-between gap-2 lg:min-w-[122px]">
          <span>SELL</span>
          <span id="mt-btn-bid-px" class="text-[11px] font-mono opacity-80">—</span>
        </button>

        <!-- OPEN TRADE (1-Tap Execute) -->
        <button type="button" id="btn-mt-execute" disabled class="col-span-2 sm:col-span-2 lg:flex-1 lg:min-w-[180px] mt-touch-btn min-h-[42px] px-4 py-1.5 rounded-xl font-extrabold text-xs sm:text-[13px] text-white bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed shadow-xs transition">
          OPEN TRADE (BUY)
        </button>

        <!-- Instant | Pending -->
        <div class="grid grid-cols-2 gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200/80 lg:w-auto">
          <button type="button" id="btn-mt-ordmode-instant" class="mt-touch-btn min-h-[34px] px-2.5 rounded-lg text-[11px] font-bold bg-white text-slate-900 shadow-xs transition">Instant</button>
          <button type="button" id="btn-mt-ordmode-pending" class="mt-touch-btn min-h-[34px] px-2.5 rounded-lg text-[11px] font-bold text-slate-500 hover:text-slate-800 transition">Pending</button>
        </div>

        <!-- LINES ON/OFF -->
        <button type="button" id="btn-mt-toggle-lines" class="mt-touch-btn min-h-[42px] px-3 py-1.5 rounded-xl border border-indigo-300 bg-indigo-50 text-indigo-800 text-[11px] font-extrabold tracking-tight transition">
          LINES ON
        </button>
      </div>
    </div>

    <!-- Tap-Chart Hint & Live Drag Feedback Banners -->
    <div id="mt-tap-hint" class="hidden flex items-center justify-between gap-2 px-3 py-1.5 bg-indigo-50 border-b border-indigo-200 text-xs font-semibold text-indigo-800 shrink-0">
      <span id="mt-tap-hint-text">Tap anywhere on the chart to set Stop-Loss price</span>
      <button type="button" id="btn-mt-cancel-tap" class="mt-touch-btn px-2.5 py-1 rounded-md bg-white border border-indigo-200 text-[11px] font-bold text-indigo-700">Done</button>
    </div>

    <!-- C. CHART CANVAS + DESKTOP MTF SIDE RAIL -->
    <div class="mt-chart-grid-wrap grid grid-cols-1 lg:grid-cols-12">
      <!-- Primary Chart Pane -->
      <div class="lg:col-span-9 lg:border-r border-slate-200/80 flex flex-col min-w-0">
        <div class="flex items-center justify-between px-3 py-1.5 bg-white border-b border-slate-100 text-[11px] font-mono gap-2">
          <div class="flex items-center gap-2 min-w-0">
            <span id="mt-primary-pane-label" class="px-2 py-0.5 rounded bg-slate-900 text-white font-bold truncate">MAIN</span>
            <span id="mt-primary-overlay-count" class="text-slate-500 truncate">0 overlays</span>
            <span id="mt-drag-pill" class="hidden px-2 py-0.5 rounded bg-amber-100 border border-amber-300 text-amber-900 font-bold text-[10px]">Dragging…</span>
          </div>
          <span id="mt-primary-last-px" class="font-bold text-slate-800 shrink-0">—</span>
        </div>
        <div id="mt-primary-chart" class="w-full h-[365px] sm:h-[430px] lg:h-[520px] relative cursor-crosshair select-none"></div>
      </div>

      <!-- Desktop MTF Side Rail (hidden on mobile < lg via .mt-desktop-side-rail CSS) -->
      <div class="mt-desktop-side-rail lg:col-span-3 flex-col divide-y divide-slate-200/80 bg-slate-50/40 min-w-0" id="mt-desktop-side-rail">
        <!-- Populated dynamically with the 3 non-focused panes (MSS, HTF, Bias) -->
      </div>
    </div>

    <!-- D. EA v4.10 PRE-TRADE SL SELECTOR GRID + 1-LINE PREVIEW + COLLAPSIBLE DRAWER -->
    <div id="mt-ea-sl-panel" class="px-3 py-2.5 bg-slate-50/75 border-t border-slate-200/80 space-y-2.5 shrink-0">
      <!-- Row 1: N-Candle SL [1C..10C] + Structural Swing Stepper [◀ Swing #1..#5 ▶] + Tap SL -->
      <div class="flex flex-col lg:flex-row lg:items-center gap-2">
        <!-- EA N-Candle SL Buttons -->
        <div class="grid grid-cols-5 gap-1.5 lg:flex lg:items-center lg:gap-1.5">
          <button type="button" data-mt-ncandle="1"  class="mt-ncandle-btn mt-touch-btn min-h-[38px] lg:min-w-[44px] px-2 rounded-xl border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 font-mono text-xs font-extrabold text-slate-800 transition">1C</button>
          <button type="button" data-mt-ncandle="2"  class="mt-ncandle-btn mt-touch-btn min-h-[38px] lg:min-w-[44px] px-2 rounded-xl border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 font-mono text-xs font-extrabold text-slate-800 transition">2C</button>
          <button type="button" data-mt-ncandle="3"  class="mt-ncandle-btn mt-touch-btn min-h-[38px] lg:min-w-[44px] px-2 rounded-xl border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 font-mono text-xs font-extrabold text-slate-800 transition">3C</button>
          <button type="button" data-mt-ncandle="5"  class="mt-ncandle-btn mt-touch-btn min-h-[38px] lg:min-w-[44px] px-2 rounded-xl border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 font-mono text-xs font-extrabold text-slate-800 transition">5C</button>
          <button type="button" data-mt-ncandle="10" class="mt-ncandle-btn mt-touch-btn min-h-[38px] lg:min-w-[46px] px-2 rounded-xl border border-slate-200 bg-white hover:bg-indigo-50 hover:border-indigo-300 font-mono text-xs font-extrabold text-slate-800 transition">10C</button>
        </div>

        <!-- Structural Swing Snap Stepper (◀ Swing #1..#5 ▶) + Tap Chart SL -->
        <div class="flex items-center gap-1.5 flex-1">
          <div class="flex items-center flex-1 bg-white rounded-xl border border-slate-200 overflow-hidden min-h-[38px]">
            <button type="button" id="btn-mt-swing-prev" class="mt-touch-btn min-h-[38px] w-10 flex items-center justify-center bg-slate-50 hover:bg-slate-100 border-r border-slate-200 font-bold text-slate-700 shrink-0" title="Previous Structural Swing">◀</button>
            <button type="button" id="btn-mt-swing-apply" class="mt-touch-btn min-h-[38px] flex-1 px-2 text-[11px] font-mono font-extrabold text-slate-800 hover:bg-indigo-50/70 truncate text-center" title="Snap SL to selected Structural Swing">
              <span id="mt-swing-snap-label">Swing #1</span>
            </button>
            <button type="button" id="btn-mt-swing-next" class="mt-touch-btn min-h-[38px] w-10 flex items-center justify-center bg-slate-50 hover:bg-slate-100 border-l border-slate-200 font-bold text-slate-700 shrink-0" title="Next Structural Swing (1..5)">▶</button>
          </div>

          <button type="button" id="btn-mt-tap-sl" class="mt-touch-btn min-h-[38px] px-3 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[11px] font-extrabold text-rose-700 shrink-0 transition">
            Tap SL
          </button>
        </div>
      </div>

      <!-- Row 2: Compact 1-Line Live Preview Strip + Collapsible Settings Toggle -->
      <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white border border-slate-200/90 text-[11px] font-mono">
        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 min-w-0">
          <span class="text-slate-500">Entry <strong id="mt-prev-entry" class="text-slate-900">—</strong></span>
          <span class="text-slate-300">|</span>
          <span class="text-slate-500">SL <strong id="mt-prev-sl" class="text-rose-600">—</strong></span>
          <span class="text-slate-300">|</span>
          <span class="text-slate-500">RR <strong id="mt-prev-rr" class="text-indigo-700">1:2</strong></span>
          <span class="text-slate-300">|</span>
          <span class="text-slate-500">Lot <strong id="mt-calc-lot" class="text-slate-900">—</strong></span>
          <span class="text-slate-300">|</span>
          <span class="text-slate-500">Risk <strong id="mt-calc-risk" class="text-rose-600">—</strong></span>
          <span class="text-slate-300">|</span>
          <span class="text-slate-500">TP <strong id="mt-calc-reward" class="text-emerald-600">—</strong></span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <span id="mt-ticket-gate-pill" class="pill pill-neutral text-[10px]">SET SL</span>
          <button type="button" id="btn-mt-toggle-drawer" aria-expanded="false" class="mt-touch-btn min-h-[34px] px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[11px] font-sans font-bold text-slate-700 transition">
            ⚙ Pending / RR / Risk Desk ▾
          </button>
        </div>
      </div>

      <!-- Compact Gate Hint when blocked/setting SL -->
      <div id="mt-calc-status-msg" class="text-[11px] leading-snug text-slate-500 px-1">
        Tap [1C..10C], [Swing #1..#5], [Tap SL], or drag the SL line on chart to preview exact MT5 lot &amp; TP.
      </div>

      <!-- Collapsible Drawer: Pending Entry, Manual SL/Entry Nudge, RR Presets & Lot Override (Collapsed by Default) -->
      <div id="mt-advanced-drawer" class="hidden rounded-xl bg-white border border-slate-200/90 p-3 space-y-3">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
          <span class="text-xs font-extrabold text-slate-800">Pending Order, Custom R:R &amp; Precision Risk Controls</span>
          <span id="mt-ticket-sym-sub" class="text-[10px] font-mono text-slate-500 truncate">—</span>
        </div>

        <!-- Pending Type + Entry Price (shown when Pending mode active) -->
        <div id="mt-pending-type-wrap" class="hidden space-y-2">
          <div class="grid grid-cols-2 gap-2">
            <button type="button" data-mt-pend="LIMIT" class="mt-pend-btn mt-touch-btn min-h-[38px] rounded-xl border border-indigo-300 bg-indigo-50 text-indigo-800 text-xs font-bold">Limit Order</button>
            <button type="button" data-mt-pend="STOP"  class="mt-pend-btn mt-touch-btn min-h-[38px] rounded-xl border border-slate-200 bg-white text-slate-600 text-xs font-bold">Stop Order</button>
          </div>
          <div id="mt-entry-input-wrap" class="space-y-1">
            <div class="flex items-center justify-between gap-2">
              <label for="mt-input-entry" class="text-[11px] font-bold text-slate-700">Pending Entry Price</label>
              <button type="button" id="btn-mt-tap-entry" class="mt-touch-btn px-2.5 py-1 rounded-lg border border-indigo-200 bg-indigo-50 text-[10px] font-bold text-indigo-700">Tap Chart &rarr; Entry</button>
            </div>
            <div class="flex items-center gap-1.5">
              <button type="button" data-nudge="entry" data-dir="-1" class="mt-touch-btn w-10 h-10 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-700 shrink-0">&minus;</button>
              <input type="number" step="any" id="mt-input-entry" placeholder="Limit / Stop price" class="w-full h-10 px-3 rounded-xl border border-slate-200 font-mono text-xs font-bold text-slate-900 focus:outline-none focus:border-indigo-500" />
              <button type="button" data-nudge="entry" data-dir="1" class="mt-touch-btn w-10 h-10 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-700 shrink-0">+</button>
            </div>
          </div>
        </div>

        <!-- Precision SL Input + RR Presets + Lot Override -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
          <div class="space-y-1">
            <div class="flex items-center justify-between">
              <label for="mt-input-sl" class="text-[11px] font-bold text-slate-700">Stop-Loss Price <span class="text-rose-600">*</span></label>
              <span id="mt-calc-dist" class="text-[10px] font-mono text-slate-500">Dist: —</span>
            </div>
            <div class="flex items-center gap-1.5">
              <button type="button" data-nudge="sl" data-dir="-1" class="mt-touch-btn w-10 h-10 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-700 shrink-0">&minus;</button>
              <input type="number" step="any" id="mt-input-sl" placeholder="SL price" class="w-full h-10 px-3 rounded-xl border border-slate-200 font-mono text-xs font-bold text-slate-900 focus:outline-none focus:border-rose-500" />
              <button type="button" data-nudge="sl" data-dir="1" class="mt-touch-btn w-10 h-10 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-700 shrink-0">+</button>
            </div>
          </div>

          <div class="space-y-1">
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold text-slate-700">Auto Take-Profit (R:R)</span>
              <span id="mt-auto-tp-label" class="text-[11px] font-mono font-bold text-emerald-700">TP: —</span>
            </div>
            <div class="grid grid-cols-5 gap-1">
              <button type="button" data-mt-rr="1.5" class="mt-rr-btn mt-touch-btn min-h-[40px] rounded-lg border border-slate-200 bg-white text-[11px] font-mono font-bold text-slate-700">1:1.5</button>
              <button type="button" data-mt-rr="2"   class="mt-rr-btn mt-touch-btn min-h-[40px] rounded-lg border border-indigo-500 bg-indigo-50 text-[11px] font-mono font-bold text-indigo-800">1:2</button>
              <button type="button" data-mt-rr="3"   class="mt-rr-btn mt-touch-btn min-h-[40px] rounded-lg border border-slate-200 bg-white text-[11px] font-mono font-bold text-slate-700">1:3</button>
              <button type="button" data-mt-rr="4"   class="mt-rr-btn mt-touch-btn min-h-[40px] rounded-lg border border-slate-200 bg-white text-[11px] font-mono font-bold text-slate-700">1:4</button>
              <input type="number" step="0.1" min="0.2" id="mt-input-rr" value="2" title="Custom R:R" class="h-10 px-1.5 rounded-lg border border-slate-200 font-mono text-[11px] font-bold text-center text-slate-900 focus:outline-none focus:border-indigo-500" />
            </div>
          </div>

          <div class="space-y-1">
            <label for="mt-input-lot-override" class="text-[11px] font-bold text-slate-700 block">Lot Override <span class="text-slate-400 font-normal">(optional, risk-capped)</span></label>
            <input type="number" step="any" min="0" id="mt-input-lot-override" placeholder="Auto MT5 Lot" class="w-full h-10 px-3 rounded-xl border border-slate-200 font-mono text-xs font-bold text-slate-900 focus:outline-none focus:border-indigo-500" />
          </div>
        </div>
      </div>
    </div>

    <!-- E. EA v4.10 POSITION TRAIL GRID (Shown cleanly when an Open Position or Pending Order exists) -->
    <div id="mt-ea-trail-panel" class="hidden px-3 py-3 bg-slate-900 text-white border-t border-slate-800 space-y-2.5 shrink-0">
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
        <div class="flex flex-wrap items-center gap-2 min-w-0">
          <span class="px-2 py-0.5 rounded bg-indigo-600 text-[10px] font-extrabold uppercase">ACTIVE TRADE</span>
          <span id="mt-trail-pos-summary" class="font-bold text-white truncate">—</span>
        </div>
        <span id="mt-be-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-200 border border-amber-400/30">
          BE Checking…
        </span>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
        <button type="button" id="btn-mt-trail-be" disabled class="mt-touch-btn min-h-[42px] px-2.5 py-2 rounded-xl font-extrabold text-xs bg-emerald-600 hover:bg-emerald-500 text-white disabled:bg-slate-800 disabled:text-slate-500 disabled:border disabled:border-slate-700 disabled:cursor-not-allowed transition">
          TRAIL NOW (BE)
        </button>
        <button type="button" id="btn-mt-trail-1c" class="mt-touch-btn min-h-[42px] px-2.5 py-2 rounded-xl font-extrabold text-xs bg-blue-600 hover:bg-blue-500 text-white disabled:bg-slate-800 disabled:text-slate-500 disabled:cursor-not-allowed transition">
          TRAIL 1C
        </button>
        <button type="button" id="btn-mt-trail-2c" class="mt-touch-btn min-h-[42px] px-2.5 py-2 rounded-xl font-extrabold text-xs bg-blue-600 hover:bg-blue-500 text-white disabled:bg-slate-800 disabled:text-slate-500 disabled:cursor-not-allowed transition">
          TRAIL 2C
        </button>
        <button type="button" id="btn-mt-trail-tp" class="mt-touch-btn min-h-[42px] px-2.5 py-2 rounded-xl font-extrabold text-xs bg-indigo-600 hover:bg-indigo-500 text-white disabled:bg-slate-800 disabled:text-slate-500 disabled:cursor-not-allowed transition">
          TRAIL TP (0-PnL)
        </button>
        <button type="button" id="btn-mt-undo-trail" disabled class="mt-touch-btn min-h-[42px] px-2.5 py-2 rounded-xl font-extrabold text-xs bg-amber-500 hover:bg-amber-400 text-slate-950 disabled:bg-slate-800 disabled:text-slate-500 disabled:border disabled:border-slate-700 disabled:cursor-not-allowed transition">
          UNDO TRAIL
        </button>
        <button type="button" id="btn-mt-close-active" class="mt-touch-btn min-h-[42px] px-2.5 py-2 rounded-xl font-extrabold text-xs bg-rose-600 hover:bg-rose-500 text-white transition">
          CLOSE TRADE
        </button>
      </div>
      <div class="text-[10px] font-mono text-slate-400 flex flex-wrap items-center justify-between gap-2">
        <span>Tip: Drag the solid SL / TP line directly on the chart to modify MT5 order (undoable).</span>
        <span id="mt-undo-hint" class="text-amber-300"></span>
      </div>
    </div>
  </section>

  <!-- 4. OPEN POSITIONS, PENDING ORDERS & RECENT HISTORY -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-200/80">
      <div class="inline-flex items-center gap-1 bg-white p-1 rounded-xl border border-slate-200/90" id="mt-blotter-tabs">
        <button type="button" data-mt-blotter="open"    class="mt-blotter-tab mt-touch-btn min-h-[34px] px-3 py-1 rounded-lg text-xs font-bold bg-slate-900 text-white">Open (<span id="mt-cnt-open">0</span>)</button>
        <button type="button" data-mt-blotter="pending" class="mt-blotter-tab mt-touch-btn min-h-[34px] px-3 py-1 rounded-lg text-xs font-bold text-slate-600">Pending (<span id="mt-cnt-pending">0</span>)</button>
        <button type="button" data-mt-blotter="history" class="mt-blotter-tab mt-touch-btn min-h-[34px] px-3 py-1 rounded-lg text-xs font-bold text-slate-600">History (<span id="mt-cnt-history">0</span>)</button>
      </div>
      <div id="mt-last-cmd-status" class="text-[11px] font-mono text-slate-500 truncate max-w-full">Ready</div>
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

<!-- MODAL: CHART COLOR STYLE CUSTOMIZER (quant_chart_style_v1) -->
<div id="modal-mt-style" class="modal-backdrop hidden">
  <div class="w-full max-w-sm bg-white rounded-2xl border border-slate-200/90 shadow-xl p-5 space-y-4">
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
      <div>
        <h3 class="text-base font-extrabold text-slate-900">Chart Style Customizer</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Saved to browser · Applies to Manual Trade &amp; Live Tracking</p>
      </div>
      <button type="button" class="w-8 h-8 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center text-sm" data-close-modal="modal-mt-style">✕</button>
    </div>

    <div class="grid grid-cols-2 gap-3 text-xs">
      <label class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Bull Body</span>
        <input type="color" id="mt-style-up" value="#2563EB" class="w-8 h-7 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Bear Body</span>
        <input type="color" id="mt-style-down" value="#000000" class="w-8 h-7 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Borders</span>
        <input type="color" id="mt-style-border" value="#000000" class="w-8 h-7 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Wicks</span>
        <input type="color" id="mt-style-wick" value="#000000" class="w-8 h-7 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Background</span>
        <input type="color" id="mt-style-bg" value="#ffffff" class="w-8 h-7 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
        <span class="font-semibold text-slate-700">Show Borders</span>
        <input type="checkbox" id="mt-style-border-vis" checked class="accent-indigo-600 w-4 h-4" />
      </label>
    </div>

    <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100">
      <button type="button" id="btn-mt-style-reset" class="mt-touch-btn px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-700">
        Reset to Default
      </button>
      <button type="button" data-close-modal="modal-mt-style" class="mt-touch-btn px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-xs font-bold text-white">
        Done
      </button>
    </div>
  </div>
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
