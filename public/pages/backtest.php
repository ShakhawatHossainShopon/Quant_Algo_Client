<?php declare(strict_types=1); ?>
<div id="tab-backtest" class="stack-lg<?= ($activeTab === 'backtest' ? '' : ' hidden') ?>">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Unified 4-Pillar Backtest Engine</h2>
            <p class="section-sub">Real Laptop MT5 historical OHLCV + per-bar spread · Independent per-run blueprints · Excel export &amp; deep trade inspection</p>
          </div>
          <div class="rm-head-actions">
            <button type="button" id="btn-bt-back-history" class="btn btn-outline hidden">&larr; Back to History</button>
            <button type="button" id="btn-bt-new-wizard" class="btn btn-primary">+ New Backtest</button>
            <button type="button" id="btn-bt-refresh" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <!-- VIEW 1: BACKTEST HISTORY (DEFAULT VIEW) -->
      <section id="bt-history-view" class="card">
        <div class="section-head compact-head">
          <div>
            <h3 class="section-title">Saved Backtest History</h3>
            <p id="bt-history-sub" class="section-sub">Click any run to inspect deep analytics, equity curve &amp; trades, export to Excel, or delete</p>
          </div>
          <span id="bt-history-count" class="pill pill-indigo">0 Runs</span>
        </div>
        <div id="bt-history-container">
          <div class="empty-banner">Loading saved backtests...</div>
        </div>
      </section>

      <!-- VIEW 2: 4-STEP BACKTEST CREATION WIZARD (OPENED ONLY WHEN "+ New Backtest" CLICKED) -->
      <section id="bt-wizard-card" class="card hidden">
        <div class="section-head compact-head">
          <div>
            <h3 class="section-title">Create New Backtest</h3>
            <p class="section-sub">Configure this run's Asset, Date Range, Risk Model, Daily Drawdown, and Strategy inputs (code defaults pre-filled)</p>
          </div>
          <button type="button" id="btn-bt-cancel-wizard" class="btn btn-outline btn-xs">Cancel</button>
        </div>

        <div class="bt-stepper">
          <button type="button" class="bt-step-pill active" data-bt-step="1"><span>1</span> Basic &amp; Date</button>
          <button type="button" class="bt-step-pill" data-bt-step="2"><span>2</span> Risk &amp; Sizing</button>
          <button type="button" class="bt-step-pill" data-bt-step="3"><span>3</span> Daily Drawdown</button>
          <button type="button" class="bt-step-pill" data-bt-step="4"><span>4</span> Strategy &amp; Run</button>
        </div>

        <form id="bt-wizard-form" novalidate>
          <!-- STEP 1: Basic & Date Range -->
          <div class="bt-step-pane" data-bt-pane="1">
            <div class="rm-core-grid-2">
              <div class="rm-field">
                <label>Run Name</label>
                <input type="text" id="bt-run-name" placeholder="e.g. BTCUSDm M5 · 7D Backtest" maxlength="120" />
                <small>Optional label (auto-generated if left blank)</small>
              </div>
              <div class="rm-field bt-symbol-field">
                <label>MT5 Asset (Searchable)</label>
                <input type="text" id="bt-symbol-search" autocomplete="off" placeholder="Search MT5 symbol (e.g. BTCUSDm, EURUSDm)..." required />
                <div id="bt-symbol-dropdown" class="bt-symbol-dropdown hidden"></div>
                <small id="bt-symbol-meta">Loading live MT5 symbol catalog...</small>
              </div>
            </div>

            <div class="rm-core-grid-3">
              <div class="rm-field">
                <label>Timeframe</label>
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
                <div class="bt-quick-dates">
                  <button type="button" class="btn btn-outline btn-xs" data-bt-days="7">7D</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-days="14">14D</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-days="30">30D</button>
                </div>
              </div>
              <div class="rm-field">
                <label>Date To (UTC)</label>
                <input type="date" id="bt-date-to" required />
                <small>Clamped to latest closed MT5 candle</small>
              </div>
            </div>

            <label class="bt-toggle-row">
              <input type="checkbox" id="bt-auto-rollover" />
              <span><strong>Auto-Rollover on Profit Target</strong> — automatically lock profit and start next cycle instead of halting at Profit Target (default: Off = Halt)</span>
            </label>
          </div>

          <!-- STEP 2: Risk Management & Position Sizing (Per-Run Independent) -->
          <div class="bt-step-pane hidden" data-bt-pane="2">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Risk Model Blueprint</label>
                <select id="bt-risk-model-select" class="bt-select"></select>
              </div>
              <div class="bt-pane-badges">
                <span id="bt-alloc-pct-badge" class="pill pill-indigo">Allocated: —% of Live MT5 Balance</span>
                <button type="button" id="btn-bt-autoscale" class="btn btn-outline btn-xs">Auto-Scale to Capital</button>
              </div>
            </div>

            <div class="rm-core-grid">
              <div class="rm-field">
                <label>Allocated Capital ($)</label>
                <input type="number" id="bt-rm-capital" step="any" min="1" value="2000" required />
              </div>
              <div class="rm-field">
                <label>Profit Target ($)</label>
                <input type="number" id="bt-rm-target" step="any" min="1" value="2200" required />
              </div>
              <div class="rm-field">
                <label>Terminal Floor ($)</label>
                <input type="number" id="bt-rm-floor" step="any" min="0" value="1800" required />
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

            <div class="rm-ladder-grid">
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-emerald"></span>Per-Run 4-Step Profit Scaling</div>
                </div>
                <div class="table-wrap">
                  <table class="rm-ladder-table">
                    <thead><tr><th>Step</th><th>Min ($)</th><th>Max ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                    <tbody id="bt-profit-tiers-tbody"></tbody>
                  </table>
                </div>
              </div>
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-amber"></span>Per-Run 4-Step Drawdown Defense</div>
                </div>
                <div class="table-wrap">
                  <table class="rm-ladder-table">
                    <thead><tr><th>Step</th><th>Max ($)</th><th>Min ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                    <tbody id="bt-dd-tiers-tbody"></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- STEP 3: Daily Drawdown Form (Per-Run Independent) -->
          <div class="bt-step-pane hidden" data-bt-pane="3">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Daily Drawdown Blueprint</label>
                <select id="bt-dd-model-select" class="bt-select"></select>
              </div>
              <span id="bt-dd-reset-badge" class="pill pill-amber">Auto Reset: 03:00 AM BDT</span>
            </div>

            <div class="rm-core-grid">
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
          </div>

          <!-- STEP 4: Strategy Form & Run -->
          <div class="bt-step-pane hidden" data-bt-pane="4">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Strategy Blueprint</label>
                <select id="bt-strategy-select" class="bt-select"></select>
              </div>
              <span class="pill pill-emerald">Closed Candle · Zero Lookahead</span>
            </div>

            <div class="rm-core-grid-3">
              <div class="rm-field">
                <label>Fast EMA Period</label>
                <input type="number" id="bt-st-fast-ema" step="1" min="2" value="20" required />
              </div>
              <div class="rm-field">
                <label>Slow EMA Period</label>
                <input type="number" id="bt-st-slow-ema" step="1" min="5" value="50" required />
              </div>
              <div class="rm-field">
                <label>ATR Period</label>
                <input type="number" id="bt-st-atr-period" step="1" min="2" value="14" required />
              </div>
              <div class="rm-field">
                <label>ATR SL Multiplier</label>
                <input type="number" id="bt-st-atr-mult" step="any" min="0.1" value="1.5" required />
              </div>
              <div class="rm-field">
                <label>Risk-to-Reward (1:X)</label>
                <input type="number" id="bt-st-rr" step="any" min="0.1" value="1.5" required />
              </div>
              <div class="rm-field">
                <label>Max Spread / SL Ratio</label>
                <input type="number" id="bt-st-spread" step="any" min="0.01" max="1" value="0.15" required />
              </div>
            </div>

            <div id="bt-review-strip" class="rm-summary-strip"></div>
          </div>

          <div id="bt-submit-loader" class="bt-running-banner hidden" style="margin-bottom:12px;">
            <span class="bt-spinner"></span>
            <span id="bt-submit-loader-text">Submitting backtest to Laptop VPS MetaTrader 5...</span>
          </div>

          <div class="rm-actions-bar">
            <button type="button" id="btn-bt-prev" class="btn btn-outline hidden">&larr; Back</button>
            <div class="rm-actions-btns" style="margin-left:auto;">
              <button type="button" id="btn-bt-next" class="btn btn-primary">Next Step &rarr;</button>
              <button type="submit" id="btn-bt-submit" class="btn btn-primary hidden">Run Backtest</button>
            </div>
          </div>
        </form>
      </section>

      <!-- VIEW 3: DEEP BACKTEST RESULT VIEW (OPENED WHEN A RUN IS SELECTED OR LAUNCHED) -->
      <section id="bt-detail-view" class="card hidden">
        <div class="stack-lg">
          <div class="rm-card-header" style="margin-bottom:0;">
            <div>
              <div class="rm-title-row">
                <h3 id="bt-res-title" class="rm-model-title">—</h3>
                <span id="bt-res-status-pill" class="pill pill-indigo">—</span>
              </div>
              <p id="bt-res-meta" class="rm-model-desc">—</p>
            </div>
            <div class="rm-actions-btns">
              <button type="button" id="btn-bt-export-excel" class="btn btn-outline hidden">Export Excel (.xls)</button>
              <button type="button" id="btn-bt-delete-active" class="btn btn-danger-soft">Delete Run</button>
            </div>
          </div>

          <div id="bt-running-banner" class="bt-running-banner hidden">
            <span class="bt-spinner"></span>
            <span id="bt-running-text">Queued — waiting for Laptop VPS MT5 engine to pick up and execute historical bars...</span>
          </div>

          <div id="bt-error-banner" class="inline-alert inline-alert-danger hidden"></div>

          <div id="bt-completed-view" class="stack-lg hidden">
            <!-- Summary KPI Grid -->
            <div class="bt-kpi-grid" id="bt-res-kpis"></div>

            <!-- Deep Analytics Strip (Long/Short, Streaks, Best/Worst, Expectancy) -->
            <div class="bt-deep-strip" id="bt-deep-analytics"></div>

            <!-- Interactive Pure Light-Mode Equity Line Chart -->
            <div class="bt-chart-box">
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Equity Curve (Trade-by-Trade)</h4>
                  <p class="section-sub">Hover any marker for Trade #, Direction, Risk Stage, Lot, PnL, and Equity</p>
                </div>
                <div class="bt-chart-legend">
                  <span><i class="dot dot-emerald"></i>Win</span>
                  <span><i class="dot dot-rose"></i>Loss</span>
                  <span><i class="dot dot-indigo"></i>Equity</span>
                </div>
              </div>
              <div id="bt-equity-chart-wrap" class="bt-equity-chart-wrap">
                <svg id="bt-equity-svg" class="bt-equity-svg" viewBox="0 0 820 280" preserveAspectRatio="none"></svg>
                <div id="bt-chart-tooltip" class="bt-chart-tooltip hidden"></div>
              </div>
            </div>

            <!-- REPORT 1: Day-by-Day Trading & Daily Drawdown Performance -->
            <div>
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Day-by-Day &amp; Daily Drawdown Report (BDT Trading Days)</h4>
                  <p id="bt-daily-sub" class="section-sub">Trades per day, daily Win Rate, PnL, and exact Daily Drawdown guard behavior (grouped by reset hour BDT)</p>
                </div>
              </div>
              <div class="table-wrap bt-trades-scroll" style="max-height:280px;">
                <table class="noc-table">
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

            <!-- REPORT 2 & 3: Risk Management Stage Breakdown + Strategy Direction Performance -->
            <div class="rm-ladder-grid">
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-indigo"></span>Risk Management Performance (By Risk Stage)</div>
                </div>
                <div class="table-wrap">
                  <table class="noc-table">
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

              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-emerald"></span>Strategy Performance (BUY vs SELL)</div>
                </div>
                <div class="table-wrap">
                  <table class="noc-table">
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

            <!-- Run Configuration Snapshot (Exact Inputs Used for This Backtest) -->
            <div class="bt-config-snapshot">
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Run Configuration Snapshot</h4>
                  <p class="section-sub">Exact independent Strategy, Risk Model, Position Sizer &amp; Daily Drawdown inputs used for this run</p>
                </div>
              </div>
              <div id="bt-config-grid" class="bt-config-grid"></div>
            </div>

            <!-- Scrollable & Filterable Trade History Table -->
            <div>
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Trade History</h4>
                  <p id="bt-trades-sub" class="section-sub">All simulated MT5 trades with exact Bid/Ask fills &amp; real per-bar spread</p>
                </div>
                <div class="bt-filter-group" id="bt-trade-filters">
                  <button type="button" class="btn btn-outline btn-xs active" data-bt-filter="ALL">All</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-filter="WIN">Wins</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-filter="LOSS">Losses</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-filter="BUY">BUY</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-filter="SELL">SELL</button>
                </div>
              </div>
              <div class="table-wrap bt-trades-scroll">
                <table class="noc-table">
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

            <!-- Compact Blocked Alerts List -->
            <div>
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Blocked &amp; Safeguard Alerts</h4>
                  <p class="section-sub">Latest 30 skipped entries (<code>RISK_RANGE_NOT_MATCHED</code>, Daily Safeguard pauses, Spread Guard)</p>
                </div>
              </div>
              <div id="bt-blocked-list" class="bt-blocked-list"></div>
            </div>
          </div>
        </div>
      </section>
    </div>
