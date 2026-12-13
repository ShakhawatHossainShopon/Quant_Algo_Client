<?php declare(strict_types=1); ?>
<div id="tab-manual-trade" class="space-y-2 max-w-full overflow-x-hidden<?= ($activeTab === 'manual-trade' ? '' : ' hidden') ?>">

  <!-- 1. COMPACT RAW TERMINAL HEADER & HAIRLINE KPI TICKER -->
  <section class="bg-white rounded-lg border border-slate-200 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-1.5 px-2.5 py-1.5 border-b border-slate-200 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-1.5 min-w-0">
        <h2 class="text-xs sm:text-[13px] font-extrabold tracking-tight text-slate-900">MANUAL DESK</h2>
        <span class="px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">#820001</span>
        <span id="mt-account-mode-pill" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">MT5: …</span>
        <span id="mt-vps-state-pill" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">Sync…</span>
      </div>
      <div class="flex items-center gap-1 shrink-0">
        <button type="button" id="btn-mt-toggle-replay" class="mt-touch-btn mt-raw-btn border border-violet-300 bg-violet-50 hover:bg-violet-100 text-violet-800" title="Toggle Historical Replay Backtest Mirror">⏪ Replay</button>
        <button type="button" id="btn-mt-open-config" class="mt-touch-btn mt-raw-btn bg-slate-900 hover:bg-slate-800 text-white">Risk Config</button>
        <button type="button" id="btn-mt-refresh" class="mt-touch-btn mt-raw-btn border border-slate-300 bg-white hover:bg-slate-100 text-slate-700">Refresh</button>
      </div>
    </div>

    <!-- Tight 6-Cell Hairline Ticker Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 divide-x divide-slate-200 bg-white text-[11px]">
      <div class="px-2.5 py-1.5 min-w-0">
        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400 truncate">Alloc / Equity</div>
        <div id="mt-kpi-alloc" class="font-extrabold font-mono text-slate-900 truncate leading-tight mt-0.5">—</div>
        <div id="mt-kpi-netpnl" class="text-[10px] font-mono text-slate-500 truncate leading-tight">Net: —</div>
      </div>
      <div class="px-2.5 py-1.5 min-w-0">
        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400 truncate">Risk Stage</div>
        <div id="mt-kpi-tier" class="font-extrabold text-indigo-700 truncate leading-tight mt-0.5">—</div>
        <div id="mt-kpi-cycle" class="text-[10px] font-mono text-slate-500 truncate leading-tight">Cycle #1</div>
      </div>
      <div class="px-2.5 py-1.5 min-w-0">
        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400 truncate">Next Risk</div>
        <div id="mt-kpi-risk" class="font-extrabold font-mono text-slate-900 truncate leading-tight mt-0.5">—</div>
        <div id="mt-kpi-band" class="text-[10px] font-mono text-slate-500 truncate leading-tight">Band: —</div>
      </div>
      <div class="px-2.5 py-1.5 min-w-0">
        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400 truncate">Daily Guard</div>
        <div id="mt-kpi-safeguard" class="font-extrabold font-mono text-emerald-700 truncate leading-tight mt-0.5">—</div>
        <div id="mt-kpi-safeguard-sub" class="text-[10px] font-mono text-slate-500 truncate leading-tight">—</div>
      </div>
      <div class="px-2.5 py-1.5 min-w-0">
        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400 truncate">Open / Pend</div>
        <div id="mt-kpi-open" class="font-extrabold font-mono text-slate-900 leading-tight mt-0.5">0 / 0</div>
        <div id="mt-kpi-float" class="text-[10px] font-mono text-slate-500 truncate leading-tight">Float: $0.00</div>
      </div>
      <div class="px-2.5 py-1.5 min-w-0">
        <div class="text-[9px] font-bold uppercase tracking-wider text-slate-400 truncate">Free Pool</div>
        <div id="mt-kpi-pool" class="font-extrabold font-mono text-slate-900 truncate leading-tight mt-0.5">—</div>
        <div id="mt-kpi-pool-sub" class="text-[10px] font-mono text-slate-500 truncate leading-tight">Live: —</div>
      </div>
    </div>
  </section>

  <!-- 2. COMPACT WATCHLIST + 3-MODE + BIAS + QUOTE TOOLBAR -->
  <section class="bg-white rounded-lg border border-slate-200 px-2.5 py-1.5 space-y-1.5">
    <div class="flex items-center justify-between gap-1.5">
      <div class="flex items-center gap-1 overflow-x-auto no-scrollbar min-w-0 flex-1" id="mt-watchlist-bar">
        <span class="text-[11px] text-slate-400 font-mono">Loading…</span>
      </div>
      <button type="button" id="btn-mt-add-symbol" class="mt-touch-btn mt-raw-btn border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 shrink-0">+ Asset</button>
    </div>

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-1.5 pt-1.5 border-t border-slate-100">
      <div class="flex items-center gap-1.5 min-w-0">
        <div class="grid grid-cols-3 gap-0.5 sm:inline-flex bg-slate-100 p-0.5 rounded-md border border-slate-200 flex-1 sm:flex-initial" id="mt-mode-switcher">
          <button type="button" data-mt-mode="swing" class="mt-mode-btn mt-touch-btn px-2 py-1 rounded text-center transition">
            <span class="text-[11px] font-extrabold block leading-none">Swing</span>
            <span class="text-[9px] font-mono opacity-75 block leading-tight mt-0.5">MN1·1D·1H·15M</span>
          </button>
          <button type="button" data-mt-mode="intraday" class="mt-mode-btn mt-touch-btn px-2 py-1 rounded text-center transition">
            <span class="text-[11px] font-extrabold block leading-none">Intraday</span>
            <span class="text-[9px] font-mono opacity-75 block leading-tight mt-0.5">1W·4H·15M·3M</span>
          </button>
          <button type="button" data-mt-mode="scalp" class="mt-mode-btn mt-touch-btn px-2 py-1 rounded text-center transition">
            <span class="text-[11px] font-extrabold block leading-none">Scalp</span>
            <span class="text-[9px] font-mono opacity-75 block leading-tight mt-0.5">1D·1H·5M·1M</span>
          </button>
        </div>
        <span id="mt-switch-spinner" class="hidden inline-flex items-center gap-1 px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-[10px] font-mono font-bold text-indigo-700 shrink-0">
          <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-ping"></span>Sync
        </span>
      </div>

      <div class="flex flex-wrap items-center gap-1 text-[10px] font-mono">
        <span id="mt-bias-badge" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-bold text-slate-700">Bias: —</span>
        <span id="mt-bias-levels" class="px-1.5 py-0.5 rounded bg-slate-50 border border-slate-200 text-slate-700">PDH — · PDL —</span>
        <span id="mt-quote-strip" class="px-2 py-0.5 rounded bg-slate-900 text-white font-semibold">Bid — · Ask —</span>
      </div>
    </div>
  </section>

  <!-- 2B. HISTORICAL REPLAY BACKTEST CONTROL BAR (Hidden unless Replay Mode ON) -->
  <section id="mt-replay-bar" class="hidden bg-violet-950 text-white rounded-lg border border-violet-700 px-2.5 py-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono">
    <div class="flex flex-wrap items-center gap-1.5">
      <span class="px-1.5 py-0.5 rounded bg-violet-600 text-[9px] font-extrabold uppercase tracking-wider">REPLAY BACKTEST · SIMULATED</span>
      <label class="text-[10px] text-violet-200">NY Start:</label>
      <input type="datetime-local" id="mt-replay-start" class="h-6 px-1.5 rounded bg-violet-900 border border-violet-700 text-white text-[10px]" />
      <label class="text-[10px] text-violet-200">End:</label>
      <input type="datetime-local" id="mt-replay-end" title="Optional NY End Time (leave blank for latest)" class="h-6 px-1.5 rounded bg-violet-900 border border-violet-700 text-white text-[10px]" />
      <label class="text-[10px] text-violet-200">Cap $:</label>
      <input type="number" id="mt-replay-cap" value="200" min="10" step="10" class="w-16 h-6 px-1.5 rounded bg-violet-900 border border-violet-700 text-white text-[10px]" />
      <button type="button" id="btn-mt-replay-load" class="mt-touch-btn h-6 px-2 rounded bg-indigo-600 hover:bg-indigo-500 text-[10px] font-extrabold text-white">Load</button>
    </div>
    <div class="flex flex-wrap items-center gap-1.5">
      <button type="button" id="btn-mt-replay-play" class="mt-touch-btn h-6 px-2.5 rounded bg-emerald-600 hover:bg-emerald-500 text-[10px] font-extrabold text-white">▶ Play</button>
      <button type="button" id="btn-mt-replay-step1" class="mt-touch-btn h-6 px-2 rounded bg-slate-800 hover:bg-slate-700 border border-violet-700 text-[10px] font-bold text-white">⏭ +1 Bar</button>
      <button type="button" id="btn-mt-replay-step5" class="mt-touch-btn h-6 px-2 rounded bg-slate-800 hover:bg-slate-700 border border-violet-700 text-[10px] font-bold text-white">⏩ +5 Bars</button>
      <select id="mt-replay-speed" class="h-6 px-1 rounded bg-violet-900 border border-violet-700 text-white text-[10px]">
        <option value="1200">1x</option>
        <option value="600">2x</option>
        <option value="250">5x</option>
      </select>
      <span id="mt-replay-cursor-lbl" class="px-1.5 py-0.5 rounded bg-violet-900 border border-violet-700 text-[10px] text-amber-300 font-bold">—</span>
      <button type="button" id="btn-mt-replay-csv" class="mt-touch-btn h-6 px-2 rounded bg-sky-600 hover:bg-sky-500 text-[10px] font-bold text-white" title="Download Backtest Trade History as CSV">⬇ CSV</button>
      <button type="button" id="btn-mt-replay-sessions" class="mt-touch-btn h-6 px-2 rounded bg-violet-700 hover:bg-violet-600 text-[10px] font-bold text-white" title="View Saved Backtest Sessions">📚 Sessions</button>
      <button type="button" id="btn-mt-replay-exit" class="mt-touch-btn h-6 px-2 rounded bg-rose-600 hover:bg-rose-500 text-[10px] font-bold text-white">✕ Exit</button>
    </div>
  </section>

  <!-- 3. FULL-WIDTH RAW EA v4.10 CHART WORKSTATION (FOCUSED FULLSCREEN EXECUTION MODE) -->
  <section id="mt-workspace-card" class="bg-white rounded-lg border border-slate-200 overflow-hidden">

    <!-- Fullscreen-Only Ultra-Slim Top Status Bar (28px) + Collapsible Asset/Mode Switcher -->
    <div id="mt-fs-header" class="mt-fs-only items-center justify-between gap-1.5 px-2 py-1 bg-slate-900 text-white border-b border-slate-800 shrink-0">
      <div class="flex items-center gap-1.5 min-w-0 text-[10px] font-mono">
        <button type="button" id="btn-mt-fs-assets" aria-expanded="false" class="mt-touch-btn h-6 px-2 rounded bg-slate-800 hover:bg-slate-700 border border-slate-700 inline-flex items-center gap-1 text-[10px] font-extrabold text-white shrink-0" title="Switch Asset / Mode">
          <span id="mt-fs-sym">—</span>
          <span id="mt-fs-assets-caret" class="text-[9px] text-slate-300">▾</span>
        </button>
        <span id="mt-fs-mode" class="px-1 py-0.5 rounded bg-indigo-600 text-[9px] font-bold uppercase shrink-0">INTRADAY</span>
        <span id="mt-fs-quote" class="text-[10px] text-slate-300 truncate">Bid — · Ask —</span>
      </div>
      <button type="button" id="btn-mt-exit-fullscreen" class="mt-touch-btn h-6 px-2 rounded bg-white/15 hover:bg-white/25 text-[10px] font-bold text-white shrink-0">✕ Exit</button>
    </div>

    <!-- Fullscreen Collapsible Asset & Mode Drawer (0px on Mobile unless toggled open; compact 28px bar) -->
    <div id="mt-fs-asset-drawer" class="hidden items-center justify-between gap-1.5 px-2 py-1 bg-slate-800/95 border-b border-slate-700 text-[10px] shrink-0 overflow-x-auto no-scrollbar">
      <div id="mt-fs-watchlist" class="flex items-center gap-1 min-w-0 flex-1 overflow-x-auto no-scrollbar"></div>
      <div id="mt-fs-modes" class="inline-flex items-center gap-0.5 bg-slate-900/80 p-0.5 rounded border border-slate-700 shrink-0">
        <button type="button" data-mt-fs-mode="swing" class="mt-fs-mode-btn mt-touch-btn h-5 px-1.5 rounded text-[9px] font-bold">Swg</button>
        <button type="button" data-mt-fs-mode="intraday" class="mt-fs-mode-btn mt-touch-btn h-5 px-1.5 rounded text-[9px] font-bold">Intra</button>
        <button type="button" data-mt-fs-mode="scalp" class="mt-fs-mode-btn mt-touch-btn h-5 px-1.5 rounded text-[9px] font-bold">Sclp</button>
      </div>
      <button type="button" id="btn-mt-fs-add-sym" class="mt-touch-btn h-5 px-1.5 rounded bg-indigo-600 hover:bg-indigo-500 text-[9px] font-bold text-white shrink-0">+ Asset</button>
    </div>

    <!-- A. SINGLE COMPACT TOP BAR: TF SWITCHER TABS + SPLIT (PC) + SETTINGS + FULLSCREEN (NO BLOATED LAYER ROW!) -->
    <div class="px-1.5 py-1 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-1 shrink-0">
      <div class="grid grid-cols-4 gap-0.5 flex-1 sm:flex-initial sm:inline-flex bg-white p-0.5 rounded border border-slate-200" id="mt-tf-tabs">
        <button type="button" data-mt-pane="main" class="mt-tf-tab mt-touch-btn h-6 px-1.5 sm:px-2 rounded text-[10px] font-bold transition text-center truncate">Main</button>
        <button type="button" data-mt-pane="mss"  class="mt-tf-tab mt-touch-btn h-6 px-1.5 sm:px-2 rounded text-[10px] font-bold transition text-center truncate">MSS</button>
        <button type="button" data-mt-pane="htf"  class="mt-tf-tab mt-touch-btn h-6 px-1.5 sm:px-2 rounded text-[10px] font-bold transition text-center truncate">HTF</button>
        <button type="button" data-mt-pane="bias" class="mt-tf-tab mt-touch-btn h-6 px-1.5 sm:px-2 rounded text-[10px] font-bold transition text-center truncate">Bias</button>
      </div>

      <div class="flex items-center gap-1 shrink-0">
        <button type="button" id="btn-mt-toggle-split" class="mt-desktop-only-btn mt-touch-btn h-6 px-2 items-center gap-1 rounded border border-slate-200 bg-white hover:bg-slate-100 text-[10px] font-bold text-slate-700" title="Toggle Optional Desktop Multi-Timeframe Side Rail">⊞ Split</button>
        <button type="button" id="btn-mt-fullscreen" class="mt-hide-in-fs mt-touch-btn h-6 px-2 rounded bg-slate-900 hover:bg-slate-800 text-[10px] font-bold text-white" title="Open Focused Fullscreen Trade Execution Mode">⛶ Full</button>
      </div>
    </div>

    <!-- Tap-Chart Hint Banner (Only visible while picking SL/Entry from chart) -->
    <div id="mt-tap-hint" class="hidden flex items-center justify-between gap-2 px-2 py-0.5 bg-indigo-600 text-[10px] font-bold text-white shrink-0">
      <span id="mt-tap-hint-text">Tap chart to set Stop-Loss price</span>
      <button type="button" id="btn-mt-cancel-tap" class="mt-touch-btn px-1.5 py-0.5 rounded bg-white/20 text-[9px] font-bold text-white">Done</button>
    </div>

    <!-- B. MAXIMUM-HEIGHT CHART CANVAS (Floating compact HUD overlay — zero wasted bar height!) -->
    <div class="mt-chart-grid-wrap grid grid-cols-1 lg:grid-cols-12">
      <div id="mt-primary-col" class="lg:col-span-9 lg:border-r border-slate-200 flex flex-col min-w-0">
        <div id="mt-primary-chart-wrap" class="relative w-full">
          <!-- Subtle Floating Chart Info Pill (Top-Left, pointer-events-none so it never blocks dragging!) -->
          <div class="pointer-events-none absolute top-1.5 left-1.5 z-10 flex flex-wrap items-center gap-1 text-[9px] font-mono">
            <span id="mt-primary-pane-label" class="px-1.5 py-0.5 rounded bg-slate-900/85 text-white font-bold">MAIN</span>
            <span id="mt-primary-overlay-count" class="px-1.5 py-0.5 rounded bg-white/85 border border-slate-200/80 text-slate-600">0 ov</span>
            <span id="mt-primary-last-px" class="px-1.5 py-0.5 rounded bg-white/85 border border-slate-200/80 font-bold text-slate-800">—</span>
            <span id="mt-drag-pill" class="hidden px-1.5 py-0.5 rounded bg-amber-100 border border-amber-300 text-amber-900 font-bold">Dragging…</span>
          </div>

          <div id="mt-primary-chart" class="w-full h-[410px] sm:h-[460px] lg:h-[530px] relative cursor-crosshair select-none"></div>

          <!-- Crisp Translucent Loading Overlay for Asset / Swing-Intraday-Scalp Switching -->
          <div id="mt-chart-loader" class="hidden absolute inset-0 z-20 bg-white/80 backdrop-blur-[1.5px] flex items-center justify-center p-4">
            <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg bg-white border border-slate-200 shadow-md">
              <span class="mt-spinner-ring shrink-0"></span>
              <div class="min-w-0">
                <div id="mt-chart-loader-title" class="text-xs font-extrabold text-slate-900 font-mono truncate">Loading chart…</div>
                <div id="mt-chart-loader-sub" class="text-[10px] text-slate-500 font-mono truncate">Syncing live MT5 bars &amp; structure</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Optional Desktop MTF Side Rail (hidden by default; shown when ⊞ Split is enabled on >= lg) -->
      <div class="mt-desktop-side-rail lg:col-span-3 flex-col divide-y divide-slate-200 bg-slate-50/40 min-w-0" id="mt-desktop-side-rail"></div>
    </div>

    <!-- C. ULTRA-COMPACT BOTTOM TRADE EXECUTION DOCK (Zero scroll in Fullscreen! Always shows Swing ◀ ▶ + 1C..10C + BUY/SELL/OPEN) -->
    <div id="mt-ea-sl-panel" class="px-1.5 py-1 bg-slate-50 border-t border-slate-200 space-y-1 shrink-0">

      <!-- Row 1: Ultra-Slim 1-Line Live Risk/Lot/TP Preview Ticker -->
      <div class="flex items-center justify-between gap-1 px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[9.5px] sm:text-[10px] font-mono">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar whitespace-nowrap min-w-0">
          <span class="text-slate-500">En <strong id="mt-prev-entry" class="text-slate-900">—</strong></span>
          <span class="text-slate-300">|</span>
          <span class="text-slate-500">SL <strong id="mt-prev-sl" class="text-rose-600">—</strong></span>
          <span class="text-slate-300">|</span>
          <span id="mt-prev-rr" class="font-bold text-indigo-700">1:2</span>
          <span class="text-slate-300">|</span>
          <span class="text-slate-500"><strong id="mt-calc-lot" class="text-slate-900">—</strong>L</span>
          <span class="text-slate-300">|</span>
          <strong id="mt-calc-risk" class="text-rose-600">—</strong>
          <span class="text-slate-300">/</span>
          <strong id="mt-calc-reward" class="text-emerald-600">—</strong>
        </div>
        <span id="mt-ticket-gate-pill" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[8.5px] font-extrabold text-slate-600 shrink-0">SET SL</span>
      </div>

      <!-- Row 2: SL Snaps — [1C..10C] + [◀ Swing #1..#5 ▶] + [Tap] (26px compact buttons!) -->
      <div class="flex flex-col lg:flex-row lg:items-center gap-1">
        <!-- N-Candle SL [1C..10C] -->
        <div class="grid grid-cols-6 gap-1 lg:flex lg:items-center lg:gap-1">
          <button type="button" data-mt-ncandle="1"  class="mt-ncandle-btn mt-touch-btn h-[26px] lg:min-w-[34px] px-1 rounded border border-slate-300 bg-white hover:bg-indigo-50 font-mono text-[10px] font-bold text-slate-800">1C</button>
          <button type="button" data-mt-ncandle="2"  class="mt-ncandle-btn mt-touch-btn h-[26px] lg:min-w-[34px] px-1 rounded border border-slate-300 bg-white hover:bg-indigo-50 font-mono text-[10px] font-bold text-slate-800">2C</button>
          <button type="button" data-mt-ncandle="3"  class="mt-ncandle-btn mt-touch-btn h-[26px] lg:min-w-[34px] px-1 rounded border border-slate-300 bg-white hover:bg-indigo-50 font-mono text-[10px] font-bold text-slate-800">3C</button>
          <button type="button" data-mt-ncandle="5"  class="mt-ncandle-btn mt-touch-btn h-[26px] lg:min-w-[34px] px-1 rounded border border-slate-300 bg-white hover:bg-indigo-50 font-mono text-[10px] font-bold text-slate-800">5C</button>
          <button type="button" data-mt-ncandle="7"  class="mt-ncandle-btn mt-touch-btn h-[26px] lg:min-w-[34px] px-1 rounded border border-slate-300 bg-white hover:bg-indigo-50 font-mono text-[10px] font-bold text-slate-800">7C</button>
          <button type="button" data-mt-ncandle="10" class="mt-ncandle-btn mt-touch-btn h-[26px] lg:min-w-[36px] px-1 rounded border border-slate-300 bg-white hover:bg-indigo-50 font-mono text-[10px] font-bold text-slate-800">10C</button>
        </div>

        <!-- Structural Swing Left/Right Stepper (◀ Swing #1..#5 ▶) + Tap SL -->
        <div class="flex items-center gap-1 flex-1">
          <div class="flex items-center flex-1 bg-white rounded border border-slate-300 overflow-hidden h-[26px]">
            <button type="button" id="btn-mt-swing-prev" class="mt-touch-btn h-full w-8 flex items-center justify-center bg-slate-100 hover:bg-slate-200 border-r border-slate-200 text-[10px] font-bold text-slate-800 shrink-0" title="Previous Structural Swing">◀</button>
            <button type="button" id="btn-mt-swing-apply" class="mt-touch-btn h-full flex-1 px-1.5 text-[10px] font-mono font-bold text-slate-800 hover:bg-indigo-50/70 truncate text-center" title="Snap SL to Structural Swing">
              <span id="mt-swing-snap-label">Swing #1</span>
            </button>
            <button type="button" id="btn-mt-swing-next" class="mt-touch-btn h-full w-8 flex items-center justify-center bg-slate-100 hover:bg-slate-200 border-l border-slate-200 text-[10px] font-bold text-slate-800 shrink-0" title="Next Structural Swing (1..5)">▶</button>
          </div>
          <button type="button" id="btn-mt-tap-sl" class="mt-touch-btn h-[26px] px-2 rounded border border-rose-300 bg-rose-50 hover:bg-rose-100 text-[10px] font-bold text-rose-700 shrink-0">Tap SL</button>
          <button type="button" id="btn-mt-poi-mss" class="mt-touch-btn h-[26px] px-1.5 rounded border border-amber-300 bg-amber-50 hover:bg-amber-100 text-[10px] font-bold text-amber-800 shrink-0" title="Draggable POI -> Wait Touch -> Auto MSS -> Origin OB SL + Auto R:R">⚡ POI</button>
          <button type="button" id="btn-mt-direct-mss" class="mt-touch-btn h-[26px] px-1.5 rounded border border-violet-300 bg-violet-50 hover:bg-violet-100 text-[10px] font-bold text-violet-800 shrink-0" title="Set exact Draggable MSS Level on ANY timeframe (M1/M3/M5/M15/H1/H4) -> Auto Trade on close break">MSS Trigger</button>
        </div>
      </div>

      <!-- Row 3: PRIMARY EXECUTION BAR + ALWAYS-VISIBLE QUICK LAYER TOGGLES (Inline on Desktop, 22px 4-pill bar on Mobile!) -->
      <div id="mt-ea-primary-strip" class="flex flex-wrap lg:flex-nowrap items-center gap-1">
        <button type="button" id="btn-mt-side-buy" class="mt-touch-btn mt-raw-btn border border-blue-600 bg-blue-600 text-white shrink-0">
          <span>BUY</span>
          <span id="mt-btn-ask-px" class="hidden sm:inline text-[10px] font-mono opacity-95">—</span>
        </button>
        <button type="button" id="btn-mt-side-sell" class="mt-touch-btn mt-raw-btn border border-slate-300 bg-white text-slate-900 hover:bg-slate-50 shrink-0">
          <span>SELL</span>
          <span id="mt-btn-bid-px" class="hidden sm:inline text-[10px] font-mono opacity-80">—</span>
        </button>

        <button type="button" id="btn-mt-execute" disabled class="flex-1 min-w-[78px] mt-touch-btn mt-raw-btn text-white bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed truncate">
          OPEN BUY
        </button>

        <!-- Quick Chart Layer Pills: Always inline on Desktop; collapsed behind Layers toggle on Mobile -->
        <div id="mt-quick-layers" class="w-full lg:w-auto grid-cols-4 sm:grid-cols-8 items-center gap-1 shrink-0 text-[9px] lg:text-[9.5px]">
          <label class="mt-touch-btn cursor-pointer select-none" title="Show/Hide Long &amp; Short Trade Forecast Boxes (Open &amp; Hit History)">
            <input type="checkbox" id="mt-filter-trades" checked class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-blue-600 peer-checked:border-blue-600 peer-checked:text-white">Trades</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="External BOS &amp; CHoCH">
            <input type="checkbox" id="mt-filter-ms" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-indigo-600 peer-checked:border-indigo-600 peer-checked:text-white">BOS</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="External Higher High &amp; Lower Low (HH / LL)">
            <input type="checkbox" id="mt-filter-hhll" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-violet-600 peer-checked:border-violet-600 peer-checked:text-white">HH/LL</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="Internal BOS &amp; CHoCH (iBOS / iCHoCH)">
            <input type="checkbox" id="mt-filter-int-ms" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-sky-600 peer-checked:border-sky-600 peer-checked:text-white">iBOS</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="Internal Higher High &amp; Lower Low (iHH / iLL)">
            <input type="checkbox" id="mt-filter-int-hhll" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-fuchsia-600 peer-checked:border-fuchsia-600 peer-checked:text-white">iHH/iLL</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="Market Structure Shift (MSS) + Displacement FVG &amp; OB Zones (M1/M3/M15)">
            <input type="checkbox" id="mt-filter-mss" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-teal-600 peer-checked:border-teal-600 peer-checked:text-white">MSS/FVG</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="Liquidity Levels (marked as X on chart)">
            <input type="checkbox" id="mt-filter-lq" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-emerald-600 peer-checked:border-emerald-600 peer-checked:text-white">LQ (X)</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="Previous Period High / Low (PDH/PDL/PWH/PMH)">
            <input type="checkbox" id="mt-filter-bias" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-amber-600 peer-checked:border-amber-600 peer-checked:text-white">Prev H/L</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="NY Time Kill Zones High/Low (Asian 19-00, London 2-5, NY 7-10, Ldn Close 10-12)">
            <input type="checkbox" id="mt-filter-kz" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-slate-800 peer-checked:border-slate-800 peer-checked:text-white">Kill Zones</span>
          </label>
        </div>

        <div class="inline-flex bg-slate-200/80 p-0.5 rounded border border-slate-300 shrink-0">
          <button type="button" id="btn-mt-ordmode-instant" class="mt-touch-btn h-[22px] px-1.5 rounded text-[9.5px] font-bold bg-white text-slate-900">Mkt</button>
          <button type="button" id="btn-mt-ordmode-pending" class="mt-touch-btn h-[22px] px-1.5 rounded text-[9.5px] font-bold text-slate-600">Pnd</button>
        </div>

        <button type="button" id="btn-mt-toggle-lines" class="mt-touch-btn mt-raw-btn border border-indigo-300 bg-indigo-50 text-indigo-800 shrink-0" title="Toggle SL/TP Chart Lines">
          Lines
        </button>

        <button type="button" id="btn-mt-toggle-layers" aria-expanded="false" class="mt-mobile-only-btn mt-touch-btn mt-raw-btn border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 shrink-0 gap-0.5" title="Chart Layers (BOS, HH/LL, Int BOS, LQ, Prev H/L)">
          <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
          <span id="mt-layers-cnt" class="hidden font-mono text-[9px] font-extrabold leading-none">0</span>
        </button>

        <button type="button" id="btn-mt-toggle-drawer" aria-expanded="false" class="mt-touch-btn mt-raw-btn border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 shrink-0" title="Style, Reset Zoom, Pending Order, R:R &amp; Lot Override">
          ⚙
        </button>
      </div>

      <!-- Compact Auto POI -> MSS Bar (Only visible while drafting POI or when Armed/Touched on active symbol — 0px when idle!) -->
      <div id="mt-poi-bar" class="hidden flex flex-wrap items-center justify-between gap-1.5 px-2 py-1 rounded border border-amber-300 bg-amber-50/90 text-[10px] font-mono"></div>

      <!-- Compact Gate Hint (Only shown when blocked/warning — 0px when idle!) -->
      <div id="mt-calc-status-msg" class="hidden text-[9.5px] leading-tight text-rose-600 font-medium px-0.5 truncate"></div>

      <!-- Collapsible Drawer (⚙): Style/Reset + Pending Entry + Manual SL/RR + Lot Override -->
      <div id="mt-advanced-drawer" class="hidden rounded bg-white border border-slate-200 p-2 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-1.5 border-b border-slate-100 text-[10px]">
          <div class="flex items-center gap-2 min-w-0">
            <span class="font-bold text-slate-700 shrink-0">Order Controls</span>
            <span id="mt-ticket-sym-sub" class="font-mono text-slate-500 truncate">—</span>
          </div>
          <div class="flex items-center gap-1 shrink-0">
            <button type="button" id="btn-mt-reset-zoom" class="mt-touch-btn h-6 px-2 rounded border border-slate-200 bg-white hover:bg-slate-100 font-bold text-slate-700">Reset Zoom</button>
            <button type="button" id="btn-mt-open-style" class="mt-touch-btn h-6 px-2 rounded border border-slate-200 bg-white hover:bg-slate-100 font-bold text-slate-700">🎨 Style</button>
          </div>
        </div>

        <div id="mt-pending-type-wrap" class="hidden space-y-1.5">
          <div class="grid grid-cols-2 gap-1.5">
            <button type="button" data-mt-pend="LIMIT" class="mt-pend-btn mt-touch-btn mt-raw-btn border border-indigo-300 bg-indigo-50 text-indigo-800">Limit Order</button>
            <button type="button" data-mt-pend="STOP"  class="mt-pend-btn mt-touch-btn mt-raw-btn border border-slate-200 bg-white text-slate-600">Stop Order</button>
          </div>
          <div id="mt-entry-input-wrap" class="space-y-1">
            <div class="flex items-center justify-between gap-2">
              <label for="mt-input-entry" class="text-[10px] font-bold text-slate-700">Pending Entry Price</label>
              <button type="button" id="btn-mt-tap-entry" class="mt-touch-btn px-2 py-0.5 rounded border border-indigo-200 bg-indigo-50 text-[10px] font-bold text-indigo-700">Tap Chart &rarr; Entry</button>
            </div>
            <div class="flex items-center gap-1">
              <button type="button" data-nudge="entry" data-dir="-1" class="mt-touch-btn w-7 h-7 rounded border border-slate-300 bg-slate-50 font-bold text-slate-700 shrink-0">&minus;</button>
              <input type="number" step="any" id="mt-input-entry" placeholder="Limit / Stop price" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold text-slate-900 focus:outline-none focus:border-indigo-500" />
              <button type="button" data-nudge="entry" data-dir="1" class="mt-touch-btn w-7 h-7 rounded border border-slate-300 bg-slate-50 font-bold text-slate-700 shrink-0">+</button>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
          <div class="space-y-1">
            <div class="flex items-center justify-between">
              <label for="mt-input-sl" class="text-[10px] font-bold text-slate-700">Stop-Loss Price *</label>
              <span id="mt-calc-dist" class="text-[10px] font-mono text-slate-500">Dist: —</span>
            </div>
            <div class="flex items-center gap-1">
              <button type="button" data-nudge="sl" data-dir="-1" class="mt-touch-btn w-7 h-7 rounded border border-slate-300 bg-slate-50 font-bold text-slate-700 shrink-0">&minus;</button>
              <input type="number" step="any" id="mt-input-sl" placeholder="SL price" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold text-slate-900 focus:outline-none focus:border-rose-500" />
              <button type="button" data-nudge="sl" data-dir="1" class="mt-touch-btn w-7 h-7 rounded border border-slate-300 bg-slate-50 font-bold text-slate-700 shrink-0">+</button>
            </div>
          </div>

          <div class="space-y-1">
            <div class="flex items-center justify-between">
              <span class="text-[10px] font-bold text-slate-700">Auto TP (R:R)</span>
              <span id="mt-auto-tp-label" class="text-[10px] font-mono font-bold text-emerald-700">TP: —</span>
            </div>
            <div class="grid grid-cols-5 gap-1">
              <button type="button" data-mt-rr="1.5" class="mt-rr-btn mt-touch-btn h-7 rounded border border-slate-300 bg-white text-[10px] font-mono font-bold text-slate-700">1:1.5</button>
              <button type="button" data-mt-rr="2"   class="mt-rr-btn mt-touch-btn h-7 rounded border border-indigo-500 bg-indigo-50 text-[10px] font-mono font-bold text-indigo-800">1:2</button>
              <button type="button" data-mt-rr="3"   class="mt-rr-btn mt-touch-btn h-7 rounded border border-slate-300 bg-white text-[10px] font-mono font-bold text-slate-700">1:3</button>
              <button type="button" data-mt-rr="4"   class="mt-rr-btn mt-touch-btn h-7 rounded border border-slate-300 bg-white text-[10px] font-mono font-bold text-slate-700">1:4</button>
              <input type="number" step="0.1" min="0.2" id="mt-input-rr" value="2" title="Custom R:R" class="h-7 px-1 rounded border border-slate-300 font-mono text-[10px] font-bold text-center text-slate-900 focus:outline-none focus:border-indigo-500" />
            </div>
          </div>

          <div class="space-y-1">
            <label for="mt-input-lot-override" class="text-[10px] font-bold text-slate-700 block">Lot Override <span class="text-slate-400 font-normal">(optional, capped)</span></label>
            <input type="number" step="any" min="0" id="mt-input-lot-override" placeholder="Auto MT5 Lot" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold text-slate-900 focus:outline-none focus:border-indigo-500" />
          </div>
        </div>
      </div>
    </div>

    <!-- D. ULTRA-SLIM 1-LINE ACTIVE TRADE BAR (26px) + SLIDE-OPEN TRAIL DRAWER (Collapsed by default!) -->
    <div id="mt-ea-trail-panel" class="hidden px-1.5 py-1 bg-slate-900 text-white border-t border-slate-800 shrink-0">
      <!-- Slim 1-Line Bar: Active Trade + Simple Close + Trail Toggle -->
      <div class="flex items-center justify-between gap-1.5 text-[10px] font-mono">
        <div class="flex items-center gap-1.5 min-w-0 flex-1">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0"></span>
          <span id="mt-trail-pos-summary" class="font-bold text-white truncate">—</span>
        </div>
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" id="btn-mt-toggle-trail" aria-expanded="false" class="mt-touch-btn h-6 px-2 rounded bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[10px] font-bold text-slate-200">Trail ▴</button>
          <button type="button" id="btn-mt-close-active" class="mt-touch-btn h-6 px-2 rounded bg-rose-600 hover:bg-rose-500 text-[10px] font-extrabold text-white" title="Close Active Position / Cancel Order">✕ Close</button>
        </div>
      </div>

      <!-- Slide-Open Trail Controls (Hidden by default so chart stays huge!) -->
      <div id="mt-trail-drawer" class="hidden pt-1.5 mt-1 border-t border-slate-800 space-y-1">
        <div class="flex items-center justify-between gap-1 text-[9px] font-mono">
          <span id="mt-be-status-badge" class="text-amber-300 truncate">BE…</span>
          <span id="mt-undo-hint" class="hidden text-amber-200 truncate"></span>
        </div>
        <div class="grid grid-cols-5 gap-1">
          <button type="button" id="btn-mt-trail-be" disabled class="mt-touch-btn h-6 px-1 rounded text-[10px] font-extrabold bg-emerald-600 hover:bg-emerald-500 text-white disabled:bg-slate-800 disabled:text-slate-500 disabled:border disabled:border-slate-700 disabled:cursor-not-allowed">BE</button>
          <button type="button" id="btn-mt-trail-1c" class="mt-touch-btn h-6 px-1 rounded text-[10px] font-extrabold bg-blue-600 hover:bg-blue-500 text-white disabled:bg-slate-800 disabled:text-slate-500">1C</button>
          <button type="button" id="btn-mt-trail-2c" class="mt-touch-btn h-6 px-1 rounded text-[10px] font-extrabold bg-blue-600 hover:bg-blue-500 text-white disabled:bg-slate-800 disabled:text-slate-500">2C</button>
          <button type="button" id="btn-mt-trail-tp" class="mt-touch-btn h-6 px-1 rounded text-[10px] font-extrabold bg-indigo-600 hover:bg-indigo-500 text-white disabled:bg-slate-800 disabled:text-slate-500">TP</button>
          <button type="button" id="btn-mt-undo-trail" disabled class="mt-touch-btn h-6 px-1 rounded text-[10px] font-extrabold bg-amber-500 hover:bg-amber-400 text-slate-950 disabled:bg-slate-800 disabled:text-slate-500 disabled:border disabled:border-slate-700 disabled:cursor-not-allowed">Undo</button>
        </div>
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
        <button type="button" data-mt-blotter="profile"   class="mt-blotter-tab mt-touch-btn h-7 px-2.5 rounded text-[11px] font-bold text-indigo-700 shrink-0">AI Profile <span id="mt-profile-tab-badge" class="ml-0.5 px-1 py-0.2 rounded bg-indigo-100 text-indigo-800 text-[9px] font-extrabold">—</span></button>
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
      <div id="mt-poi-triggers-wrap" class="hidden pt-2 border-t border-slate-100">
        <div class="text-[10px] font-bold uppercase tracking-wider text-amber-600 mb-1.5">⚡ Armed Auto-MSS POI Triggers</div>
        <div id="mt-poi-triggers-list"></div>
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

<!-- MODAL: CHART COLOR STYLE CUSTOMIZER (quant_chart_style_v1) -->
<div id="modal-mt-style" class="modal-backdrop hidden">
  <div class="w-full max-w-sm bg-white rounded-xl border border-slate-200 shadow-xl p-4 space-y-3">
    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
      <div>
        <h3 class="text-sm font-extrabold text-slate-900">Chart Style Customizer</h3>
        <p class="text-[10px] text-slate-500">Applies to Manual Trade &amp; Live Tracking</p>
      </div>
      <button type="button" class="w-7 h-7 rounded border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center text-xs" data-close-modal="modal-mt-style">✕</button>
    </div>

    <div class="grid grid-cols-2 gap-2 text-[11px]">
      <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Bull Body</span>
        <input type="color" id="mt-style-up" value="#2563EB" class="w-7 h-6 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Bear Body</span>
        <input type="color" id="mt-style-down" value="#000000" class="w-7 h-6 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Borders</span>
        <input type="color" id="mt-style-border" value="#000000" class="w-7 h-6 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Wicks</span>
        <input type="color" id="mt-style-wick" value="#000000" class="w-7 h-6 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded border border-slate-200 bg-slate-50/70">
        <span class="font-semibold text-slate-700">Background</span>
        <input type="color" id="mt-style-bg" value="#ffffff" class="w-7 h-6 rounded cursor-pointer border-0 bg-transparent" />
      </label>
      <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded border border-slate-200 bg-slate-50/70 cursor-pointer">
        <span class="font-semibold text-slate-700">Borders On</span>
        <input type="checkbox" id="mt-style-border-vis" checked class="accent-indigo-600 w-3.5 h-3.5" />
      </label>
    </div>

    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
      <button type="button" id="btn-mt-style-reset" class="mt-touch-btn mt-raw-btn border border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-700">Reset Default</button>
      <button type="button" data-close-modal="modal-mt-style" class="mt-touch-btn mt-raw-btn bg-slate-900 hover:bg-slate-800 text-white px-3">Done</button>
    </div>
  </div>
</div>

<!-- MODAL: FULL INDEPENDENT RISK MANAGEMENT, 4-STEP LADDERS & RESET CONFIG (CONFIGURE_DESK) -->
<div id="modal-mt-config" class="modal-backdrop hidden">
  <div class="w-full max-w-3xl bg-white rounded-xl border border-slate-200 shadow-xl p-3.5 sm:p-4 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200">
      <div>
        <h3 class="text-sm font-extrabold text-slate-900">Manual Desk Risk Management &amp; 4-Step Ladder Editor</h3>
        <p class="text-[10px] text-slate-500 mt-0.5">Edit capital, every Profit/DD Step (Min, Max, Cushion, Risk), Daily Drawdown rules, or Reset fresh</p>
      </div>
      <button type="button" class="w-7 h-7 rounded border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center text-xs shrink-0" data-close-modal="modal-mt-config">✕</button>
    </div>

    <form id="form-mt-config" class="space-y-3 mt-3" novalidate>
      <!-- Core Capital, Target, Floor, R:R & Daily Safeguard Inputs -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Allocated Capital ($)</span>
          <input type="number" step="any" min="1" id="mt-cfg-capital" required class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Profit Target ($)</span>
          <input type="number" step="any" min="1" id="mt-cfg-target" required class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Terminal Floor ($)</span>
          <input type="number" step="any" min="0" id="mt-cfg-floor" required class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Default R:R (1:X)</span>
          <input type="number" step="0.1" min="0.5" id="mt-cfg-rr" required class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>

        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Max Trades Daily</span>
          <input type="number" step="1" min="1" id="mt-cfg-max-trades" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Max Daily Losses</span>
          <input type="number" step="1" min="1" id="mt-cfg-max-losses" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Min Trades (WR Gate)</span>
          <input type="number" step="1" min="1" id="mt-cfg-min-wr-trades" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Min Win Rate (%)</span>
          <input type="number" step="1" min="0" max="100" id="mt-cfg-min-wr-pct" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>

        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Reset Hour (BDT 0-23)</span>
          <input type="number" step="1" min="0" max="23" id="mt-cfg-reset-hr" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Risk Tolerance ($)</span>
          <input type="number" step="0.5" min="0" id="mt-cfg-tol" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
        </label>
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Risk Model</span>
          <select id="mt-cfg-rm-id" class="w-full h-7 px-1.5 rounded border border-slate-300 text-[10px] font-semibold bg-white"></select>
        </label>
        <label class="space-y-0.5">
          <span class="text-[10px] font-bold text-slate-600 block">Position Sizer</span>
          <select id="mt-cfg-sz-id" class="w-full h-7 px-1.5 rounded border border-slate-300 text-[10px] font-semibold bg-white"></select>
        </label>
        <input type="hidden" id="mt-cfg-max-open" value="6" />
        <select id="mt-cfg-dd-id" class="hidden"></select>
      </div>

      <!-- Editable 4-Step Profit Scaling & Drawdown Defense Ladders -->
      <div class="pt-2 border-t border-slate-200 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="text-xs font-extrabold text-slate-900">Independent 4-Step Ladder Values (Edit Any Step Freely)</span>
          <button type="button" id="btn-mt-cfg-autoscale" class="mt-touch-btn h-6 px-2.5 rounded border border-indigo-300 bg-indigo-50 hover:bg-indigo-100 text-[10px] font-bold text-indigo-700">⚡ Auto-Scale from Capital / Target / Floor</button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
          <!-- Profit Scaling Ladder Editor -->
          <div class="rounded border border-slate-200 overflow-hidden">
            <div class="px-2 py-1 bg-emerald-50 border-b border-slate-200 text-[10px] font-bold text-emerald-900 flex items-center justify-between">
              <span>Profit Scaling Ladder (Steps 1–4)</span>
              <span class="font-mono text-[9px]">min &le; bal &lt; max</span>
            </div>
            <div class="overflow-x-auto">
              <table class="mt-table font-mono">
                <thead><tr><th>Step</th><th>Min ($)</th><th>Max ($)</th><th>Cushion</th><th>Risk ($)</th></tr></thead>
                <tbody id="mt-cfg-profit-tbody"></tbody>
              </table>
            </div>
          </div>

          <!-- Drawdown Defense Ladder Editor -->
          <div class="rounded border border-slate-200 overflow-hidden">
            <div class="px-2 py-1 bg-amber-50 border-b border-slate-200 text-[10px] font-bold text-amber-900 flex items-center justify-between">
              <span>Drawdown Defense Ladder (Steps 1–4)</span>
              <span class="font-mono text-[9px]">min &lt; bal &le; max</span>
            </div>
            <div class="overflow-x-auto">
              <table class="mt-table font-mono">
                <thead><tr><th>Step</th><th>Max ($)</th><th>Min ($)</th><th>Cushion</th><th>Risk ($)</th></tr></thead>
                <tbody id="mt-cfg-dd-tbody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Fresh Start / Reset Controls -->
      <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-2 rounded bg-slate-50 border border-slate-200 text-[10px]">
        <div class="flex flex-wrap items-center gap-3">
          <label class="inline-flex items-center gap-1.5 cursor-pointer font-bold text-slate-700">
            <input type="checkbox" id="mt-cfg-reset-cycle" class="accent-amber-600 w-3.5 h-3.5" />
            <span>Reset Risk Cycle (fresh from Allocated Capital)</span>
          </label>
          <label class="inline-flex items-center gap-1.5 cursor-pointer font-bold text-slate-700">
            <input type="checkbox" id="mt-cfg-reset-dd" class="accent-rose-600 w-3.5 h-3.5" />
            <span>Reset Daily Drawdown (clear today's trades &amp; losses)</span>
          </label>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200">
        <div class="flex items-center gap-1.5">
          <button type="button" id="btn-mt-modal-reset-cycle" class="mt-touch-btn mt-raw-btn border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800">↻ Reset Risk Cycle</button>
          <button type="button" id="btn-mt-modal-reset-dd" class="mt-touch-btn mt-raw-btn border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700">↻ Reset Daily</button>
        </div>
        <div class="flex items-center gap-1.5">
          <button type="button" class="mt-raw-btn border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 px-3" data-close-modal="modal-mt-config">Cancel</button>
          <button type="submit" id="btn-mt-save-config" class="mt-raw-btn bg-indigo-600 hover:bg-indigo-700 text-white px-3.5">Save Risk Config</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: ADD ASSET TO WATCHLIST -->
<div id="modal-mt-add-symbol" class="modal-backdrop hidden" style="z-index:70;">
  <div class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-xl p-4">
    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
      <h3 class="text-sm font-extrabold text-slate-900">Add Asset to Watchlist</h3>
      <button type="button" class="w-7 h-7 rounded border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center text-xs" data-close-modal="modal-mt-add-symbol">✕</button>
    </div>
    <div class="mt-2.5 space-y-2.5">
      <input type="text" id="mt-symbol-search" placeholder="Search MT5 symbol (e.g. XAUUSDm, EURUSDm, BTCUSDTm)..." class="w-full h-8 px-2.5 rounded border border-slate-300 text-xs font-mono focus:outline-none focus:border-indigo-500" />
      <div id="mt-symbol-list" class="max-h-60 overflow-y-auto divide-y divide-slate-100 border border-slate-200 rounded-md"></div>
      <div class="flex items-center gap-1.5 pt-1">
        <input type="text" id="mt-custom-symbol" placeholder="Exact symbol (e.g. EURUSDm)" class="flex-1 h-8 px-2.5 rounded border border-slate-300 text-xs font-mono" />
        <button type="button" id="btn-mt-add-custom-sym" class="mt-raw-btn bg-indigo-600 hover:bg-indigo-700 text-white px-3">Add</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: MODIFY SL/TP (OPEN POSITION OR PENDING ORDER) -->
<div id="modal-mt-modify" class="modal-backdrop hidden">
  <div class="w-full max-w-sm bg-white rounded-xl border border-slate-200 shadow-xl p-4">
    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
      <h3 id="mt-mod-title" class="text-sm font-extrabold text-slate-900">Modify SL / TP</h3>
      <button type="button" class="w-7 h-7 rounded border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center text-xs" data-close-modal="modal-mt-modify">✕</button>
    </div>
    <form id="form-mt-modify" class="space-y-2.5 mt-3" novalidate>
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
      <div class="flex items-center justify-end gap-2 pt-2.5 border-t border-slate-100">
        <button type="button" class="mt-raw-btn border border-slate-300 bg-white text-slate-700 px-3" data-close-modal="modal-mt-modify">Cancel</button>
        <button type="submit" class="mt-raw-btn bg-indigo-600 hover:bg-indigo-700 text-white px-3">Update</button>
      </div>
    </form>
  </div>
</div>
