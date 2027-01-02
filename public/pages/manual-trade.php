<?php declare(strict_types=1); ?>
<div id="tab-manual-trade" class="space-y-1 max-w-full overflow-x-hidden no-scrollbar<?= ($activeTab === 'manual-trade' ? '' : ' hidden') ?>">

  <!-- Manual Desk Target / Max DD Halt Decision Banner -->
  <section id="mt-halt-decision-banner" class="hidden rounded-lg border-2 p-3 space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div id="mt-decision-title" class="text-xs font-extrabold">—</div>
        <div id="mt-decision-sub" class="text-[11px] font-mono mt-0.5">—</div>
      </div>
      <span id="mt-decision-free-pill" class="px-2 py-0.5 rounded bg-white border border-slate-200 font-mono text-[10px] font-extrabold text-emerald-700">Free Pool: $0.00</span>
    </div>
    <div id="mt-decision-open-warn" class="hidden rounded bg-rose-100 border border-rose-300 px-2 py-1 text-[10px] font-mono font-bold text-rose-800"></div>
    <div class="flex flex-wrap items-end justify-between gap-2">
      <label class="block">
        <span class="block text-[9.5px] font-bold uppercase tracking-wider text-slate-600 mb-0.5">Next Cycle Capital (USD)</span>
        <input id="mt-decision-cap" type="number" step="10" min="1" class="w-32 px-2 py-1 rounded border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
      </label>
      <button type="button" id="btn-mt-decision-restart" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">Start New Cycle</button>
    </div>
  </section>

  <!-- 2. SINGLE-LINE COMPACT WATCHLIST + 3-MODE + BIAS + QUOTE TOOLBAR -->
  <section class="bg-white rounded-lg border border-slate-200 px-2 py-1">
    <div class="flex flex-wrap items-center justify-between gap-1.5">
      <div class="flex items-center gap-1 min-w-0 flex-1 overflow-x-auto no-scrollbar">
        <div class="flex items-center gap-1 overflow-x-auto no-scrollbar min-w-0" id="mt-watchlist-bar">
          <span class="text-[11px] text-slate-400 font-mono">Loading…</span>
        </div>
        <button type="button" id="btn-mt-add-symbol" class="mt-touch-btn mt-raw-btn border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 shrink-0">+ Asset</button>
      </div>

      <div class="flex flex-wrap items-center gap-1.5 min-w-0">
        <div class="inline-flex bg-slate-100 p-0.5 rounded-md border border-slate-200" id="mt-mode-switcher">
          <button type="button" data-mt-mode="swing" class="mt-mode-btn mt-touch-btn px-2 py-0.5 rounded text-center transition" title="MN1·1D·1H·15M">
            <span class="text-[10px] font-extrabold block leading-none">Swing</span>
          </button>
          <button type="button" data-mt-mode="intraday" class="mt-mode-btn mt-touch-btn px-2 py-0.5 rounded text-center transition" title="1W·4H·15M·3M">
            <span class="text-[10px] font-extrabold block leading-none">Intraday</span>
          </button>
          <button type="button" data-mt-mode="scalp" class="mt-mode-btn mt-touch-btn px-2 py-0.5 rounded text-center transition" title="1D·1H·5M·1M">
            <span class="text-[10px] font-extrabold block leading-none">Scalp</span>
          </button>
          <button type="button" data-mt-mode="custom" class="mt-mode-btn mt-touch-btn px-2 py-0.5 rounded text-center transition" title="1H·30M·15M·5M">
            <span class="text-[10px] font-extrabold block leading-none">Custom</span>
          </button>
        </div>
        <span id="mt-switch-spinner" class="hidden inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-[10px] font-mono font-bold text-indigo-700 shrink-0">
          <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-ping"></span>Sync
        </span>
        <span id="mt-bias-badge" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">Bias: —</span>
        <span id="mt-bias-levels" class="hidden xl:inline-block px-1.5 py-0.5 rounded bg-slate-50 border border-slate-200 font-mono text-[10px] text-slate-700">PDH — · PDL —</span>
        <span id="mt-quote-strip" class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-semibold">Bid — · Ask —</span>
      </div>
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
      <div class="flex items-center gap-1 shrink-0">
        <button type="button" id="btn-mt-fs-dock-toggle" aria-expanded="true" class="mt-mobile-only-btn mt-touch-btn h-6 px-2 rounded bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[10px] font-bold text-slate-200 shrink-0" title="Show/Hide Bottom Trade &amp; Layer Controls">▾ Tools</button>
        <button type="button" id="btn-mt-exit-fullscreen" class="mt-touch-btn h-6 px-2 rounded bg-white/15 hover:bg-white/25 text-[10px] font-bold text-white shrink-0">✕ Exit</button>
      </div>
    </div>

    <!-- Fullscreen Collapsible Asset & Mode Drawer (0px on Mobile unless toggled open; compact 28px bar) -->
    <div id="mt-fs-asset-drawer" class="hidden items-center justify-between gap-1.5 px-2 py-1 bg-slate-800/95 border-b border-slate-700 text-[10px] shrink-0 overflow-x-auto no-scrollbar">
      <div id="mt-fs-watchlist" class="flex items-center gap-1 min-w-0 flex-1 overflow-x-auto no-scrollbar"></div>
      <div id="mt-fs-modes" class="inline-flex items-center gap-0.5 bg-slate-900/80 p-0.5 rounded border border-slate-700 shrink-0">
        <button type="button" data-mt-fs-mode="swing" class="mt-fs-mode-btn mt-touch-btn h-5 px-1.5 rounded text-[9px] font-bold">Swg</button>
        <button type="button" data-mt-fs-mode="intraday" class="mt-fs-mode-btn mt-touch-btn h-5 px-1.5 rounded text-[9px] font-bold">Intra</button>
        <button type="button" data-mt-fs-mode="scalp" class="mt-fs-mode-btn mt-touch-btn h-5 px-1.5 rounded text-[9px] font-bold">Sclp</button>
        <button type="button" data-mt-fs-mode="custom" class="mt-fs-mode-btn mt-touch-btn h-5 px-1.5 rounded text-[9px] font-bold">Cust</button>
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
        <button type="button" id="btn-mt-mobile-dock-toggle" aria-expanded="true" class="mt-mobile-only-btn mt-touch-btn h-6 px-2 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[10px] font-bold text-slate-700" title="Show/Hide Trade &amp; Layer Controls">▾ Tools</button>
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
            <span id="mt-primary-countdown" class="px-1 py-0.5 rounded bg-slate-900/85 text-amber-300 font-bold tabular-nums">--:--</span>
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

        <!-- Compact Indicator Sub-Panes (Hidden when OFF — zero impact on main chart!) -->
        <div id="mt-ind-rsi-wrap" class="hidden relative w-full border-t border-slate-200/90 bg-white shrink-0">
          <div class="pointer-events-none absolute top-0.5 left-1.5 z-10 flex items-center gap-1 text-[9px] font-mono">
            <span id="mt-ind-rsi-lbl" class="px-1 py-0.2 rounded bg-purple-600/90 text-white font-bold">RSI(14) · 40/60</span>
            <span id="mt-ind-rsi-val" class="px-1 py-0.2 rounded bg-white/90 border border-slate-200/80 font-bold text-slate-700">—</span>
          </div>
          <div class="absolute top-0.5 right-16 z-10 flex items-center gap-1">
            <button type="button" id="btn-mt-rsi-expand" class="px-1.5 py-0.5 rounded bg-white/90 hover:bg-slate-100 border border-slate-200 text-[9px] font-mono font-bold text-slate-700 shadow-xs" title="Expand / Compact RSI Pane">⤢ Big</button>
          </div>
          <div id="mt-ind-rsi-chart" class="w-full h-[76px] select-none"></div>
        </div>
        <div id="mt-ind-macd-wrap" class="hidden relative w-full border-t border-slate-200/90 bg-white shrink-0">
          <div class="pointer-events-none absolute top-0.5 left-1.5 z-10 flex items-center gap-1 text-[9px] font-mono">
            <span id="mt-ind-macd-lbl" class="px-1 py-0.2 rounded bg-cyan-600/90 text-white font-bold">MACD(12,26,9)</span>
            <span id="mt-ind-macd-val" class="px-1 py-0.2 rounded bg-white/90 border border-slate-200/80 font-bold text-slate-700">—</span>
          </div>
          <div class="absolute top-0.5 right-16 z-10 flex items-center gap-1">
            <button type="button" id="btn-mt-macd-reset" class="px-1.5 py-0.5 rounded bg-white/90 hover:bg-slate-100 border border-slate-200 text-[9px] font-mono font-bold text-slate-600 shadow-xs" title="Reset MACD Zoom">↺</button>
            <button type="button" id="btn-mt-macd-expand" class="px-1.5 py-0.5 rounded bg-white/90 hover:bg-slate-100 border border-slate-200 text-[9px] font-mono font-bold text-slate-700 shadow-xs" title="Expand / Compact MACD Pane">⤢ Big</button>
          </div>
          <div id="mt-ind-macd-chart" class="w-full h-[76px] select-none"></div>
        </div>
        <div id="mt-ind-adx-wrap" class="hidden relative w-full border-t border-slate-200/90 bg-white shrink-0">
          <div class="pointer-events-none absolute top-0.5 left-1.5 z-10 flex items-center gap-1 text-[9px] font-mono">
            <span id="mt-ind-adx-lbl" class="px-1 py-0.2 rounded bg-amber-600/90 text-white font-bold">ADX(14)</span>
            <span id="mt-ind-adx-val" class="px-1 py-0.2 rounded bg-white/90 border border-slate-200/80 font-bold text-slate-700">—</span>
          </div>
          <div class="absolute top-0.5 right-16 z-10 flex items-center gap-1">
            <button type="button" id="btn-mt-adx-expand" class="px-1.5 py-0.5 rounded bg-white/90 hover:bg-slate-100 border border-slate-200 text-[9px] font-mono font-bold text-slate-700 shadow-xs" title="Expand / Compact ADX Pane">⤢ Big</button>
          </div>
          <div id="mt-ind-adx-chart" class="w-full h-[76px] select-none"></div>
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
          <button type="button" id="btn-mt-clear-sl" class="hidden mt-touch-btn h-[26px] px-1.5 rounded border border-slate-300 bg-white hover:bg-rose-50 hover:border-rose-300 hover:text-rose-700 text-[10px] font-bold text-slate-600 shrink-0" title="Clear SL / TP preview lines">✕ Clear</button>
          <button type="button" id="btn-mt-sltp-lock" class="mt-touch-btn h-[26px] px-1.5 rounded border border-slate-300 bg-slate-100 hover:bg-slate-200 text-[10px] font-bold text-slate-700 shrink-0" title="SL &amp; TP lines are locked by default to prevent accidental drags during analysis. Click to unlock/lock.">🔒 SL/TP</button>
          <button type="button" id="btn-mt-poi-mss" class="mt-touch-btn h-[26px] px-1.5 rounded border border-amber-300 bg-amber-50 hover:bg-amber-100 text-[10px] font-bold text-amber-800 shrink-0" title="Draggable POI -> Wait Touch -> Auto MSS -> Origin OB SL + Auto R:R">⚡ POI</button>
          <button type="button" id="btn-mt-direct-mss" class="mt-touch-btn h-[26px] px-1.5 rounded border border-violet-300 bg-violet-50 hover:bg-violet-100 text-[10px] font-bold text-violet-800 shrink-0" title="Set exact Draggable MSS Level on ANY timeframe (M1/M3/M5/M15/H1/H4) -> Auto Trade on close break">MSS Trigger</button>
          <button type="button" id="btn-mt-poi-lock" class="hidden mt-touch-btn h-[26px] px-1.5 rounded border border-slate-300 bg-slate-100 hover:bg-slate-200 text-[10px] font-bold text-slate-700 shrink-0" title="Lock/Unlock armed POI & Dead Zone line dragging (prevents accidental mobile touch drags)">🔒 Locked</button>
          <button type="button" id="btn-mt-poi-vis" class="hidden mt-touch-btn h-[26px] px-1.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-[10px] font-bold text-slate-700 shrink-0" title="Temporarily hide/show armed POI & Dead Zone lines on chart without disarming">👁️ Lines</button>
        </div>
      </div>

      <!-- Row 3: PRIMARY EXECUTION BAR + ALWAYS-VISIBLE QUICK LAYER TOGGLES (Inline on Desktop, 22px 4-pill bar on Mobile!) -->
      <div id="mt-ea-primary-strip" class="flex flex-wrap lg:flex-nowrap items-center gap-1">
        <button type="button" id="btn-mt-side-buy" class="mt-touch-btn mt-raw-btn px-1.5 sm:px-2 border border-blue-600 bg-blue-600 text-white shrink-0">
          <span>BUY</span>
          <span id="mt-btn-ask-px" class="hidden sm:inline text-[10px] font-mono opacity-95">—</span>
        </button>
        <button type="button" id="btn-mt-side-sell" class="mt-touch-btn mt-raw-btn px-1.5 sm:px-2 border border-slate-300 bg-white text-slate-900 hover:bg-slate-50 shrink-0">
          <span>SELL</span>
          <span id="mt-btn-bid-px" class="hidden sm:inline text-[10px] font-mono opacity-80">—</span>
        </button>

        <button type="button" id="btn-mt-execute" disabled class="flex-1 min-w-[60px] mt-touch-btn mt-raw-btn text-white bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed truncate">
          OPEN BUY
        </button>

        <!-- Quick Chart Layer Pills: Always inline on Desktop; collapsed behind Layers toggle on Mobile -->
        <div id="mt-quick-layers" class="w-full lg:w-auto grid-cols-5 sm:grid-cols-10 items-center gap-1 shrink-0 text-[9px] lg:text-[9.5px]">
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
          <label class="mt-touch-btn cursor-pointer select-none" title="Buyside Liquidity (Swing Highs / Bearish FVG X)">
            <input type="checkbox" id="mt-filter-bx" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-emerald-600 peer-checked:border-emerald-600 peer-checked:text-white">B.X</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="Sellside Liquidity (Swing Lows / Bullish FVG X)">
            <input type="checkbox" id="mt-filter-sx" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-rose-600 peer-checked:border-rose-600 peer-checked:text-white">S.X</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="Previous Period High / Low (PDH/PDL/PWH/PMH)">
            <input type="checkbox" id="mt-filter-bias" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-amber-600 peer-checked:border-amber-600 peer-checked:text-white">Prev H/L</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="NY Time Kill Zones High/Low (Asian 19-00, London 2-5, NY 7-10, Ldn Close 10-12)">
            <input type="checkbox" id="mt-filter-kz" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-slate-800 peer-checked:border-slate-800 peer-checked:text-white">Kill Zones</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="Exness / TradingView Supertrend (10, 3) with Blast Flip Markers">
            <input type="checkbox" id="mt-filter-st" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-emerald-600 peer-checked:border-emerald-600 peer-checked:text-white">ST</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="RSI (14) with 40 / 60 Bands Compact Sub-Pane">
            <input type="checkbox" id="mt-filter-rsi" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-purple-600 peer-checked:border-purple-600 peer-checked:text-white">RSI</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="MACD (12, 26, 9) Lines, Signal Cross &amp; Histogram Sub-Pane">
            <input type="checkbox" id="mt-filter-macd" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-cyan-600 peer-checked:border-cyan-600 peer-checked:text-white">MACD</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="ADX (14) +DI / -DI Trend Strength Compact Sub-Pane">
            <input type="checkbox" id="mt-filter-adx" class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-amber-600 peer-checked:border-amber-600 peer-checked:text-white">ADX</span>
          </label>
          <label class="mt-touch-btn cursor-pointer select-none" title="Show/Hide Live Preview EST SL Line (where SL would land if MSS breaks now)">
            <input type="checkbox" id="mt-filter-est-sl" checked class="peer sr-only" />
            <span class="h-[22px] lg:h-[26px] w-full px-0.5 lg:px-1.5 rounded border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 font-bold inline-flex items-center justify-center transition whitespace-nowrap peer-checked:bg-rose-600 peer-checked:border-rose-600 peer-checked:text-white">Est SL</span>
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

  <section id="mt-poi-triggers-wrap" class="hidden bg-white rounded-lg border border-slate-200 px-2.5 py-2">
    <div class="flex items-center justify-between gap-2 mb-1.5">
      <div id="mt-poi-triggers-title" class="text-[10px] font-bold uppercase tracking-wider text-amber-600">⚡ Armed Auto-MSS POI Triggers</div>
      <button type="button" id="btn-mt-open-radar" class="text-[10px] font-bold text-violet-700 hover:text-violet-900 hover:underline shrink-0">All Assets Radar →</button>
    </div>
    <div id="mt-poi-triggers-list"></div>
  </section>

  <!-- 1. COMPACT RAW TERMINAL HEADER & HAIRLINE KPI TICKER -->
  <section class="bg-white rounded-lg border border-slate-200 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-1 px-2 py-1 border-b border-slate-200 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-1.5 min-w-0">
        <h2 class="text-xs font-extrabold tracking-tight text-slate-900">MANUAL DESK</h2>
        <span class="px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">#820001</span>
        <span id="mt-account-mode-pill" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">MT5: …</span>
        <span id="mt-vps-state-pill" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-700">Sync…</span>
      </div>
      <div class="flex items-center gap-1 shrink-0">
        <button type="button" onclick="window.QuantApp && window.QuantApp.switchTab('manual-analytics')" class="mt-touch-btn mt-raw-btn border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700">Analytics &amp; Logs &nearr;</button>
        <button type="button" id="btn-mt-open-config" class="mt-touch-btn mt-raw-btn bg-slate-900 hover:bg-slate-800 text-white">Risk Config</button>
        <button type="button" id="btn-mt-refresh" class="mt-touch-btn mt-raw-btn border border-slate-300 bg-white hover:bg-slate-100 text-slate-700">Refresh</button>
      </div>
    </div>

    <!-- Tight 6-Cell Hairline Ticker Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 divide-x divide-slate-200 bg-white text-[10px]">
      <div class="px-2 py-1 min-w-0">
        <div class="text-[8px] font-bold uppercase tracking-wider text-slate-400 truncate">Alloc / Equity</div>
        <div id="mt-kpi-alloc" class="font-extrabold font-mono text-slate-900 truncate leading-tight">—</div>
        <div id="mt-kpi-netpnl" class="text-[9px] font-mono text-slate-500 truncate leading-tight">Net: —</div>
      </div>
      <div class="px-2 py-1 min-w-0">
        <div class="text-[8px] font-bold uppercase tracking-wider text-slate-400 truncate">Risk Stage</div>
        <div id="mt-kpi-tier" class="font-extrabold text-indigo-700 truncate leading-tight">—</div>
        <div id="mt-kpi-cycle" class="text-[9px] font-mono text-slate-500 truncate leading-tight">Cycle #1</div>
      </div>
      <div class="px-2 py-1 min-w-0">
        <div class="text-[8px] font-bold uppercase tracking-wider text-slate-400 truncate">Next Risk</div>
        <div id="mt-kpi-risk" class="font-extrabold font-mono text-slate-900 truncate leading-tight">—</div>
        <div id="mt-kpi-band" class="text-[9px] font-mono text-slate-500 truncate leading-tight">Band: —</div>
      </div>
      <div class="px-2 py-1 min-w-0">
        <div class="text-[8px] font-bold uppercase tracking-wider text-slate-400 truncate">Daily Guard</div>
        <div id="mt-kpi-safeguard" class="font-extrabold font-mono text-emerald-700 truncate leading-tight">—</div>
        <div id="mt-kpi-safeguard-sub" class="text-[9px] font-mono text-slate-500 truncate leading-tight">—</div>
      </div>
      <div class="px-2 py-1 min-w-0">
        <div class="text-[8px] font-bold uppercase tracking-wider text-slate-400 truncate">Open / Pend</div>
        <div id="mt-kpi-open" class="font-extrabold font-mono text-slate-900 leading-tight">0 / 0</div>
        <div id="mt-kpi-float" class="text-[9px] font-mono text-slate-500 truncate leading-tight">Float: $0.00</div>
      </div>
      <div class="px-2 py-1 min-w-0">
        <div class="text-[8px] font-bold uppercase tracking-wider text-slate-400 truncate">Free Pool</div>
        <div id="mt-kpi-pool" class="font-extrabold font-mono text-slate-900 truncate leading-tight">—</div>
        <div id="mt-kpi-pool-sub" class="text-[9px] font-mono text-slate-500 truncate leading-tight">Live: —</div>
      </div>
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

      <!-- Chart Indicator Parameters (Supertrend, RSI, MACD, ADX — zero hardcoding!) -->
      <div class="pt-2 border-t border-slate-200 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="text-xs font-extrabold text-slate-900">Chart Indicator Settings (Supertrend · RSI · MACD · ADX)</span>
          <button type="button" id="btn-mt-cfg-ind-defaults" class="mt-touch-btn h-6 px-2 rounded border border-slate-300 bg-white hover:bg-slate-50 text-[10px] font-bold text-slate-600">↺ Indicator Defaults</button>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-[11px]">
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-emerald-700 block">ST Period</span>
            <input type="number" step="1" min="2" max="100" id="mt-cfg-st-period" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-emerald-700 block">ST Multiplier</span>
            <input type="number" step="0.1" min="0.5" max="20" id="mt-cfg-st-mult" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-purple-700 block">RSI Period</span>
            <input type="number" step="1" min="2" max="100" id="mt-cfg-rsi-period" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-purple-700 block">RSI Low Band</span>
            <input type="number" step="1" min="5" max="49" id="mt-cfg-rsi-low" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-purple-700 block">RSI High Band</span>
            <input type="number" step="1" min="51" max="95" id="mt-cfg-rsi-high" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-cyan-700 block">MACD Fast</span>
            <input type="number" step="1" min="2" max="100" id="mt-cfg-macd-fast" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-cyan-700 block">MACD Slow</span>
            <input type="number" step="1" min="3" max="200" id="mt-cfg-macd-slow" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-cyan-700 block">MACD Signal</span>
            <input type="number" step="1" min="2" max="100" id="mt-cfg-macd-sig" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-amber-700 block">ADX Period</span>
            <input type="number" step="1" min="2" max="100" id="mt-cfg-adx-period" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
          <label class="space-y-0.5">
            <span class="text-[10px] font-bold text-amber-700 block">ADX Level</span>
            <input type="number" step="1" min="5" max="80" id="mt-cfg-adx-lvl" class="w-full h-7 px-2 rounded border border-slate-300 font-mono text-[11px] font-bold" />
          </label>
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
