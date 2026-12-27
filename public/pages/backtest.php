<?php declare(strict_types=1); ?>
<div id="tab-backtest" class="space-y-5<?= ($activeTab === 'backtest' ? '' : ' hidden') ?>">

  <!-- Top Unified 4-Pillar Backtest Engine Header Card -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">Unified 4-Pillar Backtest Engine</h2>
          <span class="pill pill-indigo">MT5 Real Spread</span>
        </div>
        <p class="text-xs sm:text-[13px] text-slate-500 mt-1">
          Real Laptop MT5 historical OHLCV + per-bar spread · Independent per-run blueprints · Excel export &amp; deep trade inspection
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button type="button" id="btn-bt-back-history" class="hidden inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">
          &larr; Back to History
        </button>
        <button type="button" id="btn-bt-new-wizard" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm transition-colors">
          + New Backtest
        </button>
        <button type="button" id="btn-bt-refresh" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">
          Refresh
        </button>
      </div>
    </div>
  </section>

  <!-- VIEW 1: BACKTEST HISTORY (CARD-BASED GRID) -->
  <section id="bt-history-view" class="space-y-4">
    <div class="flex items-center justify-between gap-3 px-0.5">
      <div>
        <h3 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Saved Backtest History</h3>
        <p id="bt-history-sub" class="text-xs text-slate-500 mt-0.5">Select any run card to open tabbed analytics, equity curve &amp; trades, export Excel, or delete</p>
      </div>
      <span id="bt-history-count" class="pill pill-indigo shrink-0">0 Runs</span>
    </div>
    <div id="bt-history-container">
      <div class="bg-white rounded-2xl border border-slate-200/90 p-8 text-center text-sm text-slate-500">Loading saved backtests...</div>
    </div>
  </section>

  <!-- VIEW 2: 4-STEP BACKTEST CREATION WIZARD -->
  <section id="bt-wizard-card" class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-6 hidden">
    <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-100">
      <div>
        <h3 class="text-base font-bold text-slate-900 tracking-tight">Create New Backtest</h3>
        <p class="text-xs text-slate-500 mt-0.5">Configure this run's Asset, Date Range, Risk Model, Daily Drawdown, and Strategy inputs (code defaults pre-filled)</p>
      </div>
      <button type="button" id="btn-bt-cancel-wizard" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 shrink-0">Cancel</button>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 my-4 pb-4 border-b border-slate-100">
      <button type="button" class="bt-step-pill active" data-bt-step="1"><span>1</span> Basic &amp; Date</button>
      <button type="button" class="bt-step-pill" data-bt-step="2"><span>2</span> Risk &amp; Sizing</button>
      <button type="button" class="bt-step-pill" data-bt-step="3"><span>3</span> Daily Drawdown</button>
      <button type="button" class="bt-step-pill" data-bt-step="4"><span>4</span> Strategy &amp; Run</button>
    </div>

    <form id="bt-wizard-form" novalidate class="space-y-4">
      <!-- STEP 1: Basic & Date Range -->
      <div class="bt-step-pane space-y-4" data-bt-pane="1">
        <!-- Asset Mode Toggle (v10.1) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 rounded-xl bg-slate-50 border border-slate-200/80 p-3">
          <div>
            <div class="text-xs font-bold text-slate-800">Backtest Asset Mode</div>
            <div id="bt-mode-hint" class="text-[11px] text-slate-500 mt-0.5">Single-Asset: Historical simulation on 1 MT5 symbol (classic mode).</div>
          </div>
          <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 shrink-0" role="group" aria-label="Backtest Asset Mode">
            <button type="button" id="btn-bt-mode-single" data-bt-asset-mode="single" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow-sm transition-colors">Single-Asset</button>
            <button type="button" id="btn-bt-mode-multi" data-bt-asset-mode="multi" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition-colors">Multi-Asset (2–5)</button>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="rm-field">
            <label>Run Name</label>
            <input type="text" id="bt-run-name" placeholder="e.g. BTCUSDm M5 · 7D Backtest" maxlength="120" />
            <small>Optional label (auto-generated if left blank)</small>
          </div>
          <!-- Single-Asset Picker (default) -->
          <div id="bt-single-symbol-wrap" class="rm-field bt-symbol-field relative">
            <label>MT5 Asset (Searchable)</label>
            <input type="text" id="bt-symbol-search" autocomplete="off" placeholder="Search MT5 symbol (e.g. BTCUSDm, EURUSDm)..." required />
            <div id="bt-symbol-dropdown" class="bt-symbol-dropdown hidden"></div>
            <small id="bt-symbol-meta">Loading live MT5 symbol catalog...</small>
          </div>
          <!-- Multi-Asset Picker (2..5 unique symbols) -->
          <div id="bt-multi-symbol-wrap" class="rm-field bt-multi-symbol-field relative hidden">
            <label class="flex items-center justify-between">
              <span>Selected Assets (2–5 Unique)</span>
              <span id="bt-multi-count-badge" class="text-[10px] font-mono font-bold text-indigo-600">0 / 5</span>
            </label>
            <div id="bt-multi-chips" class="flex flex-wrap gap-1.5 mb-1.5 min-h-[28px] p-1.5 rounded-lg border border-slate-200 bg-slate-50/70"></div>
            <input type="text" id="bt-multi-symbol-search" autocomplete="off" placeholder="Type to add symbol (up to 5)..." />
            <div id="bt-multi-symbol-dropdown" class="bt-symbol-dropdown hidden"></div>
            <small>Unified chronological bar loop · Shared risk pool · Max 1 open/asset</small>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div class="rm-field">
            <label>Trading Mode &amp; Timeframe</label>
            <div class="inline-flex items-center gap-1 bg-slate-50 border border-slate-200 rounded-lg p-1 mb-1.5" role="group" aria-label="Trading Mode">
              <button type="button" data-bt-trade-mode="scalp" class="px-2 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white">Scalp</button>
              <button type="button" data-bt-trade-mode="intraday" class="px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-indigo-700">Intraday</button>
              <button type="button" data-bt-trade-mode="swing" class="px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600 hover:text-indigo-700">Swing</button>
            </div>
            <select id="bt-timeframe" class="bt-select">
              <option value="M1">M1 (1 Minute)</option>
              <option value="M5" selected>M5 (5 Minutes)</option>
              <option value="M15">M15 (15 Minutes)</option>
              <option value="M30">M30 (30 Minutes)</option>
              <option value="H1">H1 (1 Hour)</option>
              <option value="H4">H4 (4 Hours)</option>
              <option value="D1">D1 (Daily)</option>
            </select>
            <small>Real MT5 historical bars</small>
          </div>
          <div class="rm-field">
            <label>Date From (UTC)</label>
            <input type="date" id="bt-date-from" required />
            <div class="bt-quick-dates mt-1.5 flex items-center gap-1.5">
              <button type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700" data-bt-days="7">7D</button>
              <button type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700" data-bt-days="14">14D</button>
              <button type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700" data-bt-days="30">30D</button>
            </div>
          </div>
          <div class="rm-field">
            <label>Date To (UTC)</label>
            <input type="date" id="bt-date-to" required />
            <small>Clamped to latest closed MT5 candle</small>
          </div>
        </div>

        <label class="bt-toggle-row flex items-start gap-2.5 rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-3 text-xs text-slate-600 cursor-pointer">
          <input type="checkbox" id="bt-auto-rollover" class="mt-0.5" />
          <span><strong class="text-slate-900">Auto-Rollover on Profit Target</strong> — automatically lock profit and start next cycle instead of halting at Profit Target (default: Off = Halt)</span>
        </label>
      </div>

      <!-- STEP 2: Risk Management & Position Sizing -->
      <div class="bt-step-pane hidden space-y-4" data-bt-pane="2">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
          <div class="rm-field w-full sm:max-w-xs">
            <label>Risk Model Blueprint</label>
            <select id="bt-risk-model-select" class="bt-select"></select>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <span id="bt-alloc-pct-badge" class="pill pill-indigo">Allocated: —% of Live MT5 Balance</span>
            <button type="button" id="btn-bt-autoscale" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Auto-Scale to Capital</button>
          </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
          <div class="rm-field">
            <label>Allocated Capital ($)</label>
            <input type="number" id="bt-rm-capital" step="any" min="1" value="200" required />
          </div>
          <div class="rm-field">
            <label>Profit Target ($)</label>
            <input type="number" id="bt-rm-target" step="any" min="1" value="400" required />
          </div>
          <div class="rm-field">
            <label>Terminal Floor ($)</label>
            <input type="number" id="bt-rm-floor" step="any" min="0" value="0" required />
          </div>
          <div class="rm-field">
            <label>Max Open Trades</label>
            <input type="number" id="bt-rm-max-open" step="1" min="1" value="1" required />
          </div>
          <div class="rm-field">
            <label>Sizer Tolerance ($)</label>
            <input type="number" id="bt-ps-tolerance" step="any" min="0" value="2" required />
            <small>Band: [Target - tol, Target]</small>
          </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
          <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-800 mb-2.5">
              <span class="w-2 h-2 rounded-full bg-emerald-500"></span>Per-Run 4-Step Profit Scaling
            </div>
            <div class="overflow-x-auto">
              <table class="rm-ladder-table w-full">
                <thead><tr><th>Step</th><th>Min ($)</th><th>Max ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                <tbody id="bt-profit-tiers-tbody"></tbody>
              </table>
            </div>
          </div>
          <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-800 mb-2.5">
              <span class="w-2 h-2 rounded-full bg-amber-500"></span>Per-Run 4-Step Drawdown Defense
            </div>
            <div class="overflow-x-auto">
              <table class="rm-ladder-table w-full">
                <thead><tr><th>Step</th><th>Max ($)</th><th>Min ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                <tbody id="bt-dd-tiers-tbody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- STEP 3: Daily Drawdown Form -->
      <div class="bt-step-pane hidden space-y-4" data-bt-pane="3">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
          <div class="rm-field w-full sm:max-w-xs">
            <label>Daily Drawdown Blueprint</label>
            <select id="bt-dd-model-select" class="bt-select"></select>
          </div>
          <span id="bt-dd-reset-badge" class="pill pill-amber self-start sm:self-end">Auto Reset: 03:00 AM BDT</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
          <div class="rm-field">
            <label>Reset Hour (BDT 0-23)</label>
            <input type="number" id="bt-dd-reset-hour" step="1" min="0" max="23" value="3" required />
          </div>
          <div class="rm-field">
            <label>Max Trades Daily</label>
            <input type="number" id="bt-dd-max-trades" step="1" min="1" value="6" required />
          </div>
          <div class="rm-field">
            <label>Max Daily Losses</label>
            <input type="number" id="bt-dd-max-losses" step="1" min="1" value="4" required />
          </div>
          <div class="rm-field">
            <label>Min Trades for WR</label>
            <input type="number" id="bt-dd-min-trades-wr" step="1" min="1" value="5" required />
          </div>
          <div class="rm-field">
            <label>Min Win Rate (%)</label>
            <input type="number" id="bt-dd-min-wr" step="any" min="0" max="100" value="40" required />
          </div>
        </div>

        <div class="pt-3 border-t border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
          <div class="rm-field w-full sm:max-w-xs">
            <label>Universal D1 Daily Bias (All Instruments)</label>
            <select id="bt-bias-mode" class="bt-select">
              <option value="enforce" selected>ICT D1 Daily Bias (Filter Counter-Bias)</option>
              <option value="monitor">ICT D1 Daily Bias (Monitor Only)</option>
              <option value="none">Off</option>
            </select>
          </div>
          <span class="pill pill-indigo self-start sm:self-end">PDH/PDL · D1 BSL/SSL · Zero Lookahead</span>
        </div>
      </div>

      <!-- STEP 4: Strategy Form & Run -->
      <div class="bt-step-pane hidden space-y-4" data-bt-pane="4">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
          <div class="rm-field w-full sm:max-w-xs">
            <label>Strategy Blueprint</label>
            <select id="bt-strategy-select" class="bt-select"></select>
          </div>
          <span class="pill pill-emerald self-start sm:self-end">Closed Candle · Zero Lookahead</span>
        </div>

        <div id="bt-strategy-fields" class="grid grid-cols-2 md:grid-cols-3 gap-3"></div>

        <div id="bt-review-strip" class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700 font-medium"></div>
      </div>

      <div id="bt-submit-loader" class="bt-running-banner hidden">
        <span class="bt-spinner"></span>
        <span id="bt-submit-loader-text">Submitting backtest to Laptop VPS MetaTrader 5...</span>
      </div>

      <div class="flex items-center justify-between gap-3 pt-4 border-t border-slate-100">
        <button type="button" id="btn-bt-prev" class="hidden px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">&larr; Back</button>
        <div class="flex items-center gap-2 ml-auto">
          <button type="button" id="btn-bt-next" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm">Next Step &rarr;</button>
          <button type="submit" id="btn-bt-submit" class="hidden px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-xs font-semibold text-white shadow-sm">Run Backtest</button>
        </div>
      </div>
    </form>
  </section>

  <!-- VIEW 3: DEEP BACKTEST RESULT VIEW (TABBED INSTITUTIONAL ANALYTICS) -->
  <section id="bt-detail-view" class="space-y-4 hidden">

    <!-- Pinned Backtest Run Header Card -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-3">
      <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3.5">
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <h3 id="bt-res-title" class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">—</h3>
            <span id="bt-res-status-pill" class="pill pill-indigo">—</span>
          </div>
          <p id="bt-res-meta" class="text-xs text-slate-500 font-mono mt-1.5 leading-relaxed">—</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <button type="button" id="btn-bt-export-excel" class="hidden px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">Export Excel (.xls)</button>
          <button type="button" id="btn-bt-delete-active" class="px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-200 hover:bg-rose-100 text-xs font-semibold text-rose-700 transition-colors">Delete Run</button>
        </div>
      </div>

      <div id="bt-running-banner" class="bt-running-banner hidden">
        <span class="bt-spinner"></span>
        <span id="bt-running-text">Queued — waiting for Laptop VPS MT5 engine to pick up and execute historical bars...</span>
      </div>

      <div id="bt-error-banner" class="inline-alert inline-alert-danger hidden"></div>
    </div>

    <!-- Completed Backtest Tabbed Workspace -->
    <div id="bt-completed-view" class="space-y-4 hidden">

      <!-- Central Asset Switcher Bar (Multi-Asset Backtests Only — v10.1) -->
      <div id="bt-asset-switcher-bar" class="hidden bg-white rounded-2xl border border-indigo-200/90 shadow-sm px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex items-center gap-2 shrink-0">
          <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-indigo-600 text-white text-[10px] font-bold uppercase tracking-wider">Multi-Asset</span>
          <span class="text-xs font-bold text-slate-700">Results View:</span>
        </div>
        <div id="bt-asset-switcher-pills" class="flex flex-wrap items-center gap-1.5 flex-1"></div>
      </div>

      <!-- 7-Tab Sub-Navigation (Desktop Clean Strip + Mobile Smooth Horizontal Scroll) -->
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-1.5">
        <div id="bt-res-tabs" class="no-scrollbar flex items-center gap-1 overflow-x-auto" role="tablist" aria-label="Backtest Result Sections">
          <button type="button" class="ac-sup-tab active" data-bt-res-tab="overview" role="tab">
            <span>Overview</span>
          </button>
          <button type="button" class="ac-sup-tab" data-bt-res-tab="performance" role="tab">
            <span>Equity Curve</span>
          </button>
          <button type="button" class="ac-sup-tab" data-bt-res-tab="daily" role="tab">
            <span>Daily Report</span>
            <span id="bt-tab-badge-daily" class="ac-tab-badge hidden">0</span>
          </button>
          <button type="button" class="ac-sup-tab" data-bt-res-tab="analytics" role="tab">
            <span>Risk &amp; Strategy</span>
          </button>
          <button type="button" class="ac-sup-tab" data-bt-res-tab="trades" role="tab">
            <span>Trade History</span>
            <span id="bt-tab-badge-trades" class="ac-tab-badge hidden">0</span>
          </button>
          <button type="button" class="ac-sup-tab" data-bt-res-tab="alerts" role="tab">
            <span>Blocked Alerts</span>
            <span id="bt-tab-badge-alerts" class="ac-tab-badge ac-tab-badge-amber hidden">0</span>
          </button>
          <button type="button" class="ac-sup-tab" data-bt-res-tab="config" role="tab">
            <span>Config Snapshot</span>
          </button>
        </div>
      </div>

      <!-- TAB 1: OVERVIEW (6 KPI Cards + Deep Analytics Strip) -->
      <div data-bt-res-pane="overview" class="space-y-4">
        <div id="bt-res-kpis" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5"></div>
        <div id="bt-deep-analytics" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5"></div>
        <!-- Multi-Asset Per-Asset Breakdown Table (Shown in ALL Central Mode) -->
        <div id="bt-multi-per-asset-card" class="hidden bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3.5">
            <div>
              <h4 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Per-Asset Performance Breakdown</h4>
              <p class="text-xs text-slate-500 mt-0.5">Click any asset to isolate its Equity Contribution Curve, Daily Report, Trades &amp; Blocked Alerts</p>
            </div>
            <span id="bt-multi-pool-badge" class="pill pill-indigo font-mono">Unified Pool</span>
          </div>
          <div class="overflow-x-auto rounded-xl border border-slate-200/80">
            <table class="noc-table w-full">
              <thead>
                <tr>
                  <th>Symbol</th>
                  <th>Trades</th>
                  <th>W / L</th>
                  <th>Win Rate</th>
                  <th>Net PnL</th>
                  <th>Return</th>
                  <th>Profit Factor</th>
                  <th>Max DD</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody id="bt-multi-per-asset-tbody"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB 2: EQUITY CURVE (Interactive Pure Light-Mode SVG) -->
      <div data-bt-res-pane="performance" class="hidden">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 mb-4">
            <div>
              <h4 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Equity Curve (Trade-by-Trade)</h4>
              <p class="text-xs text-slate-500 mt-0.5">Hover any marker for Trade #, Direction, Risk Stage, Lot, PnL, and Equity</p>
            </div>
            <div class="bt-chart-legend">
              <span><i class="dot dot-emerald"></i>Win</span>
              <span><i class="dot dot-rose"></i>Loss</span>
              <span><i class="dot dot-indigo"></i>Equity</span>
            </div>
          </div>
          <div id="bt-equity-chart-wrap" class="relative w-full rounded-xl bg-slate-50/70 border border-slate-200/80 p-2 sm:p-3 overflow-x-auto">
            <svg id="bt-equity-svg" class="w-full min-w-[520px] h-[280px] sm:h-[340px] block" viewBox="0 0 820 280" preserveAspectRatio="none"></svg>
            <div id="bt-chart-tooltip" class="bt-chart-tooltip hidden"></div>
          </div>
        </div>
      </div>

      <!-- TAB 3: DAILY REPORT (Day-by-Day & Daily Drawdown Performance) -->
      <div data-bt-res-pane="daily" class="hidden">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5">
          <div class="mb-3.5">
            <h4 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Day-by-Day &amp; Daily Drawdown Report (BDT Trading Days)</h4>
            <p id="bt-daily-sub" class="text-xs text-slate-500 mt-0.5">Trades per day, daily Win Rate, PnL, and exact Daily Drawdown guard behavior (grouped by reset hour BDT)</p>
          </div>
          <div class="overflow-x-auto rounded-xl border border-slate-200/80 max-h-[520px] overflow-y-auto">
            <table class="noc-table w-full">
              <thead>
                <tr>
                  <th>Trading Day (BDT)</th>
                  <th>Trades</th>
                  <th>Wins / Losses</th>
                  <th>Daily WR</th>
                  <th>Spread Paid</th>
                  <th>Daily PnL</th>
                  <th>End Equity</th>
                  <th>Daily Drawdown Guard Status</th>
                </tr>
              </thead>
              <tbody id="bt-daily-tbody"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB 4: RISK & STRATEGY BREAKDOWN -->
      <div data-bt-res-pane="analytics" class="hidden">
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="flex items-center gap-2 px-4 py-3 bg-indigo-50/60 border-b border-slate-200/80">
              <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
              <h4 class="text-xs sm:text-sm font-bold text-slate-900">Risk Management Performance (By Risk Stage)</h4>
            </div>
            <div class="overflow-x-auto">
              <table class="noc-table w-full">
                <thead>
                  <tr>
                    <th>Risk Stage</th>
                    <th>Trades</th>
                    <th>W / L</th>
                    <th>WR</th>
                    <th>Avg Risk</th>
                    <th>Net PnL</th>
                  </tr>
                </thead>
                <tbody id="bt-risk-stage-tbody"></tbody>
              </table>
            </div>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="flex items-center gap-2 px-4 py-3 bg-emerald-50/60 border-b border-slate-200/80">
              <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
              <h4 class="text-xs sm:text-sm font-bold text-slate-900">Strategy Performance (BUY vs SELL)</h4>
            </div>
            <div class="overflow-x-auto">
              <table class="noc-table w-full">
                <thead>
                  <tr>
                    <th>Direction</th>
                    <th>Trades</th>
                    <th>W / L</th>
                    <th>WR</th>
                    <th>Avg Win / Loss</th>
                    <th>PF</th>
                    <th>Net PnL</th>
                  </tr>
                </thead>
                <tbody id="bt-strat-dir-tbody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 5: TRADE HISTORY (Scrollable & Filterable) -->
      <div data-bt-res-pane="trades" class="hidden">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-3.5">
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
              <h4 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Trade History</h4>
              <p id="bt-trades-sub" class="text-xs text-slate-500 mt-0.5">All simulated MT5 trades with exact Bid/Ask fills &amp; real per-bar spread</p>
            </div>
            <div class="bt-filter-group flex flex-wrap items-center gap-1.5" id="bt-trade-filters">
              <button type="button" class="btn btn-outline btn-xs active" data-bt-filter="ALL">All</button>
              <button type="button" class="btn btn-outline btn-xs" data-bt-filter="WIN">Wins</button>
              <button type="button" class="btn btn-outline btn-xs" data-bt-filter="LOSS">Losses</button>
              <button type="button" class="btn btn-outline btn-xs" data-bt-filter="BUY">BUY</button>
              <button type="button" class="btn btn-outline btn-xs" data-bt-filter="SELL">SELL</button>
            </div>
          </div>
          <div class="overflow-x-auto rounded-xl border border-slate-200/80 max-h-[540px] overflow-y-auto">
            <table class="noc-table w-full">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Entry (BDT)</th>
                  <th>Exit (BDT)</th>
                  <th>Side</th>
                  <th>Lot</th>
                  <th>Entry</th>
                  <th>Exit</th>
                  <th>SL / TP</th>
                  <th>Spread</th>
                  <th>Risk Stage</th>
                  <th>Risk</th>
                  <th>PnL</th>
                  <th>Equity</th>
                  <th>Outcome</th>
                </tr>
              </thead>
              <tbody id="bt-trades-tbody"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB 6: BLOCKED & SAFEGUARD ALERTS -->
      <div data-bt-res-pane="alerts" class="hidden">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-3.5">
          <div>
            <h4 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Blocked &amp; Safeguard Alerts</h4>
            <p class="text-xs text-slate-500 mt-0.5">Latest 30 skipped entries (<code>RISK_RANGE_NOT_MATCHED</code>, Daily Safeguard pauses, Spread Guard)</p>
          </div>
          <div id="bt-blocked-list" class="space-y-2 max-h-[520px] overflow-y-auto pr-1"></div>
        </div>
      </div>

      <!-- TAB 7: RUN CONFIGURATION SNAPSHOT -->
      <div data-bt-res-pane="config" class="hidden">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-3.5">
          <div>
            <h4 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Run Configuration Snapshot</h4>
            <p class="text-xs text-slate-500 mt-0.5">Exact independent Strategy, Risk Model, Position Sizer &amp; Daily Drawdown inputs used for this run</p>
          </div>
          <div id="bt-config-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5"></div>
        </div>
      </div>

    </div>
  </section>
</div>
