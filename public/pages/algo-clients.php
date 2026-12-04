<?php declare(strict_types=1); ?>
<div id="tab-algo-clients" class="stack-lg<?= ($activeTab === 'algo-clients' ? '' : ' hidden') ?>">
      <!-- Step 15: VPS Offline / Sleeping Safety Warning Banner (List + Supervision Views) -->
      <div id="ac-vps-offline-banner" class="ac-offline-banner hidden" role="alert">
        <span class="ac-offline-icon">&#9888;</span>
        <div class="ac-offline-body">
          <strong id="ac-vps-offline-title">VPS Offline / Sleeping — Live Algo Execution Suspended</strong>
          <div id="ac-vps-offline-sub">Broker SL/TP remains active on any open MT5 trades. Queued commands will execute automatically once VPS reconnects.</div>
        </div>
        <span id="ac-vps-offline-pill" class="pill pill-amber">VPS OFFLINE</span>
      </div>

      <section class="card">
        <div class="section-head compact-head">
          <div>
            <div class="rm-title-row">
              <h2 class="section-title">Live Algo Clients</h2>
              <span id="ac-account-mode-pill" class="pill pill-neutral">MT5: Checking...</span>
            </div>
            <p class="section-sub">Strict 1 Asset = 1 Active Algo Client · Unique MT5 Magic Number Isolation · Option A Pause/Stop</p>
          </div>
          <div class="rm-head-actions">
            <button type="button" id="btn-ac-back-list" class="btn btn-outline hidden">&larr; All Algo Clients</button>
            <button type="button" id="btn-ac-new-wizard" class="btn btn-primary">+ Create Algo Client</button>
            <button type="button" id="btn-ac-refresh" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
        <div class="ac-alloc-bar-wrap">
          <div class="ac-alloc-meta">
            <span id="ac-alloc-summary">Allocated Capital: — / Live MT5 Balance: —</span>
            <strong id="ac-unalloc-summary">Remaining Unallocated: —</strong>
          </div>
          <div class="meter-track" style="margin:6px 0 0;">
            <div id="ac-alloc-meter" class="meter-fill meter-indigo" style="width:0%"></div>
          </div>
        </div>
      </section>

      <!-- VIEW 1: ALGO CLIENTS LIST (DEFAULT) -->
      <section id="ac-list-view" class="card">
        <div class="section-head compact-head">
          <div>
            <h3 class="section-title">Active &amp; Saved Algo Clients</h3>
            <p class="section-sub">Click Supervise to monitor live positions, market brain, risk tier, daily safeguard &amp; real-time controls</p>
          </div>
          <span id="ac-count-pill" class="pill pill-indigo">0 Clients</span>
        </div>
        <div id="ac-clients-container">
          <div class="empty-banner">Loading live Algo Clients...</div>
        </div>
      </section>

      <!-- VIEW 2: 4-STEP ALGO CLIENT CREATION WIZARD (NO DATE RANGE) -->
      <section id="ac-wizard-card" class="card hidden">
        <div class="section-head compact-head">
          <div>
            <h3 class="section-title">Create New Live Algo Client</h3>
            <p class="section-sub">Independent per-client configuration · Enforces 1 Asset = 1 Active Algo &amp; Total Allocation &le; Live MT5 Balance</p>
          </div>
          <button type="button" id="btn-ac-cancel-wizard" class="btn btn-outline btn-xs">Cancel</button>
        </div>

        <div class="bt-stepper">
          <button type="button" class="bt-step-pill active" data-ac-step="1"><span>1</span> Asset &amp; TF</button>
          <button type="button" class="bt-step-pill" data-ac-step="2"><span>2</span> Risk &amp; Sizing</button>
          <button type="button" class="bt-step-pill" data-ac-step="3"><span>3</span> Daily Drawdown</button>
          <button type="button" class="bt-step-pill" data-ac-step="4"><span>4</span> Strategy &amp; Start</button>
        </div>

        <form id="ac-wizard-form" novalidate>
          <!-- STEP 1 -->
          <div class="ac-step-pane" data-ac-pane="1">
            <div class="rm-core-grid-3">
              <div class="rm-field">
                <label>Algo Client Name</label>
                <input type="text" id="ac-name" placeholder="e.g. BTC M5 Core Alpha" maxlength="120" />
                <small>Optional (auto-named if blank)</small>
              </div>
              <div class="rm-field ac-symbol-field">
                <label>MT5 Asset (1 Asset = 1 Active Algo)</label>
                <input type="text" id="ac-symbol-search" autocomplete="off" placeholder="Search available MT5 symbol..." />
                <div id="ac-symbol-dropdown" class="bt-symbol-dropdown hidden"></div>
                <small id="ac-symbol-meta">Active symbols are marked In Use</small>
              </div>
              <div class="rm-field">
                <label>Timeframe</label>
                <select id="ac-timeframe" class="bt-select">
                  <option value="M1">M1 (1 Minute)</option>
                  <option value="M5" selected>M5 (5 Minutes)</option>
                  <option value="M15">M15 (15 Minutes)</option>
                  <option value="M30">M30 (30 Minutes)</option>
                  <option value="H1">H1 (1 Hour)</option>
                  <option value="H4">H4 (4 Hours)</option>
                  <option value="D1">D1 (Daily)</option>
                </select>
                <small>Evaluated on closed candle only</small>
              </div>
            </div>
          </div>

          <!-- STEP 2 -->
          <div class="ac-step-pane hidden" data-ac-pane="2">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Risk Model Blueprint</label>
                <select id="ac-risk-model-select" class="bt-select"></select>
              </div>
              <div class="bt-pane-badges">
                <span id="ac-alloc-pct-badge" class="pill pill-indigo">Allocation: —</span>
                <button type="button" id="btn-ac-autoscale" class="btn btn-outline btn-xs">Auto-Scale to Capital</button>
              </div>
            </div>

            <div class="rm-core-grid">
              <div class="rm-field">
                <label>Allocated Capital ($)</label>
                <input type="number" id="ac-rm-capital" step="any" min="1" value="500" />
              </div>
              <div class="rm-field">
                <label>Profit Target ($)</label>
                <input type="number" id="ac-rm-target" step="any" min="1" value="550" />
              </div>
              <div class="rm-field">
                <label>Terminal Floor ($)</label>
                <input type="number" id="ac-rm-floor" step="any" min="0" value="450" />
              </div>
              <div class="rm-field">
                <label>Max Open Trades</label>
                <input type="number" id="ac-rm-max-open" step="1" min="1" value="1" />
              </div>
              <div class="rm-field">
                <label>Sizer Tolerance ($)</label>
                <input type="number" id="ac-ps-tolerance" step="any" min="0" value="2" />
              </div>
            </div>

            <div class="rm-ladder-grid">
              <div class="rm-ladder-box">
                <div class="rm-ladder-head"><div class="rm-ladder-title"><span class="dot dot-emerald"></span>4-Step Profit Scaling</div></div>
                <div class="table-wrap">
                  <table class="rm-ladder-table">
                    <thead><tr><th>Step</th><th>Min ($)</th><th>Max ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                    <tbody id="ac-profit-tiers-tbody"></tbody>
                  </table>
                </div>
              </div>
              <div class="rm-ladder-box">
                <div class="rm-ladder-head"><div class="rm-ladder-title"><span class="dot dot-amber"></span>4-Step Drawdown Defense</div></div>
                <div class="table-wrap">
                  <table class="rm-ladder-table">
                    <thead><tr><th>Step</th><th>Max ($)</th><th>Min ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                    <tbody id="ac-dd-tiers-tbody"></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- STEP 3 -->
          <div class="ac-step-pane hidden" data-ac-pane="3">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Daily Drawdown Blueprint</label>
                <select id="ac-dd-model-select" class="bt-select"></select>
              </div>
              <span id="ac-dd-reset-badge" class="pill pill-amber">Auto Reset: 03:00 AM BDT</span>
            </div>
            <div class="rm-core-grid">
              <div class="rm-field"><label>Reset Hour (BDT 0-23)</label><input type="number" id="ac-dd-reset-hour" step="1" min="0" max="23" value="3" /></div>
              <div class="rm-field"><label>Max Trades Daily</label><input type="number" id="ac-dd-max-trades" step="1" min="1" value="6" /></div>
              <div class="rm-field"><label>Max Daily Losses</label><input type="number" id="ac-dd-max-losses" step="1" min="1" value="4" /></div>
              <div class="rm-field"><label>Min Trades for WR</label><input type="number" id="ac-dd-min-trades-wr" step="1" min="1" value="5" /></div>
              <div class="rm-field"><label>Min Win Rate (%)</label><input type="number" id="ac-dd-min-wr" step="any" min="0" max="100" value="40" /></div>
            </div>
          </div>

          <!-- STEP 4 -->
          <div class="ac-step-pane hidden" data-ac-pane="4">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Strategy Blueprint</label>
                <select id="ac-strategy-select" class="bt-select"></select>
              </div>
              <span class="pill pill-emerald">Closed Candle · Live Execution</span>
            </div>
            <div class="rm-core-grid-3">
              <div class="rm-field"><label>Fast EMA Period</label><input type="number" id="ac-st-fast-ema" step="1" min="2" value="20" /></div>
              <div class="rm-field"><label>Slow EMA Period</label><input type="number" id="ac-st-slow-ema" step="1" min="5" value="50" /></div>
              <div class="rm-field"><label>ATR Period</label><input type="number" id="ac-st-atr-period" step="1" min="2" value="14" /></div>
              <div class="rm-field"><label>ATR SL Multiplier</label><input type="number" id="ac-st-atr-mult" step="any" min="0.1" value="1.5" /></div>
              <div class="rm-field"><label>Risk-to-Reward (1:X)</label><input type="number" id="ac-st-rr" step="any" min="0.1" value="1.5" /></div>
              <div class="rm-field"><label>Max Spread / SL Ratio</label><input type="number" id="ac-st-spread" step="any" min="0.01" max="1" value="0.15" /></div>
            </div>
            <div id="ac-review-strip" class="rm-summary-strip"></div>
          </div>

          <div id="ac-submit-loader" class="bt-running-banner hidden" style="margin-bottom:12px;">
            <span class="bt-spinner"></span>
            <span>Starting Live Algo Client on Laptop VPS MetaTrader 5...</span>
          </div>

          <div class="rm-actions-bar">
            <button type="button" id="btn-ac-prev" class="btn btn-outline hidden">&larr; Back</button>
            <div class="rm-actions-btns" style="margin-left:auto;">
              <button type="button" id="btn-ac-next" class="btn btn-primary">Next Step &rarr;</button>
              <button type="submit" id="btn-ac-submit" class="btn btn-primary hidden">Create &amp; Start Algo Client</button>
            </div>
          </div>
        </form>
      </section>

      <!-- VIEW 3: LIVE SUPERVISION DASHBOARD (AUTO-REFRESHES EVERY 3s) -->
      <section id="ac-detail-view" class="card hidden">
        <div class="stack-lg">
          <div class="rm-card-header" style="margin-bottom:0;">
            <div>
              <div class="rm-title-row">
                <h3 id="ac-sup-title" class="rm-model-title">—</h3>
                <span id="ac-sup-status-pill" class="pill pill-emerald">—</span>
                <span id="ac-sup-mode-pill" class="pill pill-neutral">—</span>
                <span id="ac-sup-magic-pill" class="rm-code-tag">Magic #—</span>
              </div>
              <p id="ac-sup-meta" class="rm-model-desc">—</p>
            </div>
            <div class="rm-actions-btns" id="ac-sup-controls">
              <button type="button" id="btn-ac-pause" class="btn btn-outline btn-xs">Pause</button>
              <button type="button" id="btn-ac-resume" class="btn btn-primary btn-xs hidden">Resume</button>
              <button type="button" id="btn-ac-stop" class="btn btn-outline btn-xs">Stop</button>
              <button type="button" id="btn-ac-force-close" class="btn btn-danger-soft hidden">Force Close Open Trades</button>
              <button type="button" id="btn-ac-rollover" class="btn btn-primary btn-xs hidden">Manual Rollover</button>
              <button type="button" id="btn-ac-edit-cfg" class="btn btn-outline btn-xs">Edit Config</button>
              <button type="button" id="btn-ac-excel" class="btn btn-outline btn-xs">Export Excel</button>
              <button type="button" id="btn-ac-delete" class="btn btn-danger-soft hidden">Delete</button>
            </div>
          </div>

          <div class="ac-option-note">
            <strong>Option A Safety:</strong> Pause &amp; Stop immediately block new entries while existing open trades stay managed by broker SL/TP. Use <strong>Force Close Open Trades</strong> to close only this client's isolated Magic Number at market.
          </div>

          <!-- Position Sizing Live Alert Banner -->
          <div id="ac-sizer-alert-banner" class="critical-banner hidden">
            <div class="critical-title">⚠️ Universal Position Sizer Alert — RISK_RANGE_NOT_MATCHED</div>
            <div id="ac-sizer-alert-detail" class="critical-detail">—</div>
          </div>

          <!-- SECTION 1: LIVE STRATEGY STATUS & REAL-TIME GATE CHECKLIST -->
          <div id="ac-live-strategy-card" class="ac-sup-panel">
            <div class="ac-strat-banner">
              <div>
                <div class="eyebrow">LIVE STRATEGY STATUS &amp; REAL-TIME GATE CHECKLIST</div>
                <div id="ac-strat-headline" class="ac-strat-headline">Connecting to live strategy telemetry...</div>
                <div id="ac-strat-waiting" class="ac-strat-waiting">Waiting for next 3s sync heartbeat</div>
              </div>
              <div class="ac-strat-right">
                <span id="ac-can-trade-pill" class="pill pill-neutral">Can Trade: —</span>
                <span id="ac-next-candle-pill" class="pill pill-indigo">Next Candle: —</span>
              </div>
            </div>

            <div id="ac-sizing-band-bar" class="ac-sizing-band-bar">
              <span id="ac-sizing-band-pill" class="pill pill-neutral">Lot Sizing in Band: —</span>
              <span id="ac-sizing-band-detail" class="ac-sizing-band-detail">Evaluating live ATR stop-loss against Universal Position Sizer...</span>
            </div>

            <div class="ac-gates-grid" id="ac-gates-grid"></div>
            <div class="ac-strat-checks-strip" id="ac-strat-checks-strip"></div>
          </div>

          <!-- SECTION 2: CUSTOM PURE LIGHT-MODE SVG LIVE MT5 PRICE & INDICATOR CHART -->
          <div id="ac-price-chart-card" class="bt-chart-box">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live MT5 Price &amp; Strategy Indicators</h4>
                <p id="ac-price-chart-sub" class="section-sub">Real MetaTrader 5 closed bars + live tick + strategy overlays (hover for crosshair)</p>
              </div>
              <div class="ac-price-head-right">
                <span id="ac-live-price-pill" class="pill pill-indigo">Bid — / Ask —</span>
                <div id="ac-price-legend" class="bt-chart-legend"></div>
              </div>
            </div>
            <div id="ac-price-chart-wrap" class="ac-price-chart-wrap">
              <svg id="ac-price-svg" class="ac-price-svg" viewBox="0 0 860 300" preserveAspectRatio="none"></svg>
              <div id="ac-price-tooltip" class="bt-chart-tooltip hidden"></div>
            </div>
          </div>

          <!-- SECTION 3: BROAD LIVE RISK MANAGEMENT 4-STEP PANEL -->
          <div id="ac-risk-panel-card" class="ac-sup-panel">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live Risk Management — 4-Step Dynamic Overview</h4>
                <p class="section-sub">Real-time balance isolation, effective risk after open trades, Floor-to-Target progress &amp; active ladder step</p>
              </div>
              <div class="rm-head-actions">
                <span id="ac-risk-active-badge" class="pill pill-indigo">Stage: —</span>
                <span id="ac-risk-cycle-pill" class="pill pill-neutral">Cycle #1</span>
              </div>
            </div>

            <div class="bt-kpi-grid" id="ac-risk-metrics-grid"></div>

            <!-- Visual Floor-to-Target Progress Bar -->
            <div class="ac-ft-wrap">
              <div class="ac-ft-labels">
                <span id="ac-ft-floor-lbl">Floor: —</span>
                <span id="ac-ft-base-lbl">Base: —</span>
                <span id="ac-ft-target-lbl">Target: —</span>
              </div>
              <div class="ac-ft-track">
                <div class="ac-ft-mid-mark"></div>
                <div id="ac-ft-fill" class="ac-ft-fill" style="left:50%;width:0%;"></div>
                <div id="ac-ft-dot" class="ac-ft-dot" style="left:50%;"></div>
              </div>
              <div class="ac-ft-sub">
                <span id="ac-ft-cushion-floor">Above Floor: —</span>
                <span id="ac-ft-rem-target">To Target: —</span>
              </div>
            </div>

            <!-- Side-by-Side 4-Step Profit Scaling & Drawdown Defense Ladders (Active Row Highlighted) -->
            <div class="rm-ladder-grid" style="margin-top:14px;margin-bottom:0;">
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-emerald"></span>Profit Scaling Ladder (Steps 1–4)</div>
                  <span class="pill pill-emerald">min &le; bal &lt; max</span>
                </div>
                <div class="table-wrap">
                  <table class="noc-table">
                    <thead><tr><th>Step</th><th>Balance Range</th><th>Cushion</th><th>Risk</th><th>Reward</th><th>Status</th></tr></thead>
                    <tbody id="ac-live-profit-ladder"></tbody>
                  </table>
                </div>
              </div>
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-amber"></span>Drawdown Defense Ladder (Steps 1–4)</div>
                  <span class="pill pill-amber">min &lt; bal &le; max</span>
                </div>
                <div class="table-wrap">
                  <table class="noc-table">
                    <thead><tr><th>Step</th><th>Balance Range</th><th>Cushion</th><th>Risk</th><th>Reward</th><th>Status</th></tr></thead>
                    <tbody id="ac-live-dd-ladder"></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- 6 Live Supervision KPIs -->
          <div class="bt-kpi-grid" id="ac-sup-kpis"></div>

          <!-- Live Open Positions Table -->
          <div>
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live Open MT5 Positions (Isolated by Magic Number)</h4>
                <p id="ac-open-sub" class="section-sub">Real-time floating PnL &amp; committed open risk</p>
              </div>
            </div>
            <div class="table-wrap">
              <table class="noc-table">
                <thead>
                  <tr>
                    <th>Ticket</th>
                    <th>Direction</th>
                    <th>Lot</th>
                    <th>Entry</th>
                    <th>Live Price</th>
                    <th>SL</th>
                    <th>TP</th>
                    <th>Committed Risk</th>
                    <th>Floating PnL</th>
                  </tr>
                </thead>
                <tbody id="ac-open-tbody">
                  <tr><td colspan="9" class="empty-cell">No open positions</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Live Strategy & Market Brain Card -->
          <div class="bt-config-snapshot">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live Strategy &amp; Market Brain</h4>
                <p class="section-sub">Latest closed candle indicators, live spread guard &amp; last engine decision</p>
              </div>
              <span id="ac-brain-trend-pill" class="pill pill-neutral">—</span>
            </div>
            <div id="ac-brain-grid" class="bt-deep-strip"></div>
          </div>

          <!-- Interactive SVG Equity Curve -->
          <div class="bt-chart-box">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live Equity Curve</h4>
                <p class="section-sub">Reconciled trade-by-trade MT5 deals (hover dots for details)</p>
              </div>
              <div class="bt-chart-legend">
                <span><i class="dot dot-emerald"></i>Win</span>
                <span><i class="dot dot-rose"></i>Loss</span>
                <span><i class="dot dot-indigo"></i>Equity</span>
              </div>
            </div>
            <div id="ac-equity-chart-wrap" class="bt-equity-chart-wrap">
              <svg id="ac-equity-svg" class="bt-equity-svg" viewBox="0 0 820 280" preserveAspectRatio="none"></svg>
              <div id="ac-chart-tooltip" class="bt-chart-tooltip hidden"></div>
            </div>
          </div>

          <!-- Step 15: Missed Trades & Causes Scrollable Audit Table -->
          <div id="ac-missed-trades-card" class="ac-sup-panel">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Missed Trades &amp; Causes Audit</h4>
                <p id="ac-missed-sub" class="section-sub">Read-only audit of BUY/SELL setups skipped due to VPS offline/sleep, risk band, safeguard, spread, or open cap</p>
              </div>
              <span id="ac-missed-count-pill" class="pill pill-neutral">0 Missed</span>
            </div>
            <div id="ac-missed-breakdown" class="ac-missed-badges"></div>
            <div class="table-wrap ac-missed-scroll">
              <table class="noc-table">
                <thead>
                  <tr>
                    <th>Candle Time (BDT)</th>
                    <th>Direction</th>
                    <th>Signal / SL / TP</th>
                    <th>Cause</th>
                    <th>Reason Detail</th>
                  </tr>
                </thead>
                <tbody id="ac-missed-tbody">
                  <tr><td colspan="5" class="empty-cell">No missed trades recorded</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Trade History + Live Decision & Alert Log -->
          <div class="rm-ladder-grid">
            <div>
              <div class="section-head compact-head">
                <div><h4 class="section-title">Reconciled Live Trade History</h4><p class="section-sub">Idempotent closed MT5 deals</p></div>
              </div>
              <div class="table-wrap bt-trades-scroll">
                <table class="noc-table">
                  <thead>
                    <tr>
                      <th>Deal #</th>
                      <th>Closed (BDT)</th>
                      <th>Side</th>
                      <th>Lot</th>
                      <th>Entry / Exit</th>
                      <th>Stage</th>
                      <th>PnL</th>
                      <th>Bal After</th>
                    </tr>
                  </thead>
                  <tbody id="ac-trades-tbody">
                    <tr><td colspan="8" class="empty-cell">No closed trades yet</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div>
              <div class="section-head compact-head">
                <div><h4 class="section-title">Live Decision &amp; Alert Log</h4><p class="section-sub">Latest real-time engine events</p></div>
              </div>
              <div id="ac-events-list" class="bt-blocked-list" style="max-height:360px;"></div>
            </div>
          </div>
        </div>
      </section>
    </div>
