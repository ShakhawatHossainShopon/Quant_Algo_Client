<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>VPS NOC Dashboard — trade.ponnostack.shop</title>
  <link rel="stylesheet" href="assets/style.css?v=15" />
</head>
<body class="is-loading">
  <!-- Clean Sticky Light Topbar -->
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-cluster">
        <div class="brand-mark"><span class="brand-dot"></span></div>
        <div>
          <div class="brand-title">Personal VPS NOC</div>
          <div class="brand-sub">Lenovo E40-70 · trade.ponnostack.shop</div>
        </div>
      </div>

      <nav class="topbar-nav">
        <button class="btn btn-nav active" data-tab="noc">VPS Overview</button>
        <button class="btn btn-nav" data-tab="strategies">Strategies</button>
        <button class="btn btn-nav" data-tab="risk-models">Risk Models</button>
        <button class="btn btn-nav" data-tab="daily-drawdown">Daily Drawdown</button>
        <button class="btn btn-nav" data-tab="admins">Admins</button>
        <button id="btn-logout" class="btn btn-outline">Sign Out</button>
      </nav>
    </div>
  </header>

  <main class="container">
    <div id="toast" class="toast hidden"></div>

    <!-- Critical Action Required Banner -->
    <section id="action-required-banner" class="critical-banner hidden">
      <div class="critical-title">🚨 Manual Power-On Required</div>
      <div id="action-required-detail" class="critical-detail">
        The laptop VPS has shut down on low battery or been unexpectedly offline for over 6 hours.
      </div>
    </section>

    <!-- VPS NOC OVERVIEW TAB -->
    <div id="tab-noc" class="stack-lg">
      <!-- 1. Hero Status & Operating Mode Control Bar -->
      <section class="card hero-card">
        <div class="hero-left">
          <div class="eyebrow">LIVE LAPTOP STATUS</div>
          <div class="skel-wrap">
            <div class="skeleton skel-headline"></div>
            <div id="vps-status-badge" class="status-headline real-content">Waiting for heartbeat...</div>
          </div>
          <div id="vps-status-reason" class="status-reason real-content"></div>
          <div class="skel-wrap">
            <div class="skeleton skel-sub"></div>
            <div id="vps-sync-meta" class="meta-line real-content">Last sync: —</div>
          </div>
        </div>

        <div class="hero-right">
          <div class="eyebrow">OPERATING MODE (1-CLICK)</div>
          <div class="mode-segmented">
            <button id="btn-mode-day" class="btn-seg" data-mode="SCHEDULED_12_21">☀️ Fixed (12 PM – 9 PM BDT)</button>
            <button id="btn-mode-247" class="btn-seg" data-mode="FULL_24_7">🔥 24/7 Full VPS</button>
          </div>
          <div id="sleep-countdown-card" class="countdown-pill hidden">
            <span id="sleep-countdown-text">⏳ Sleep in —</span>
          </div>
        </div>
      </section>

      <!-- 2. Uptime & Gap KPI Cards (PURE TIME ONLY — ZERO PERCENTAGES) -->
      <section class="kpi-grid">
        <article class="card kpi-card">
          <div class="kpi-label">Running Continuously</div>
          <div class="skel-wrap">
            <div class="skeleton skel-kpi"></div>
            <div id="kpi-continuous" class="kpi-value real-content">0m</div>
          </div>
          <div class="skel-wrap">
            <div class="skeleton skel-meta"></div>
            <div id="kpi-continuous-sub" class="kpi-sub real-content">Uninterrupted session</div>
          </div>
        </article>

        <article class="card kpi-card">
          <div class="kpi-label">Today's Gap</div>
          <div class="skel-wrap">
            <div class="skeleton skel-kpi"></div>
            <div id="kpi-today-gap" class="kpi-value real-content">0m</div>
          </div>
          <div class="skel-wrap">
            <div class="skeleton skel-meta"></div>
            <div id="kpi-today-active" class="kpi-sub real-content">Active: 0m</div>
          </div>
        </article>

        <article class="card kpi-card">
          <div class="kpi-label">This Week's Gap (7d)</div>
          <div class="skel-wrap">
            <div class="skeleton skel-kpi"></div>
            <div id="kpi-week-gap" class="kpi-value real-content">0m</div>
          </div>
          <div class="skel-wrap">
            <div class="skeleton skel-meta"></div>
            <div id="kpi-week-active" class="kpi-sub real-content">Active: 0m</div>
          </div>
        </article>

        <article class="card kpi-card">
          <div class="kpi-label">This Month's Gap</div>
          <div class="skel-wrap">
            <div class="skeleton skel-kpi"></div>
            <div id="kpi-month-gap" class="kpi-value real-content">0m</div>
          </div>
          <div class="skel-wrap">
            <div class="skeleton skel-meta"></div>
            <div id="kpi-month-active" class="kpi-sub real-content">Active: 0m · Power cuts: 0</div>
          </div>
        </article>
      </section>

      <!-- 2.5 Collapsible Electricity & Estimated Bill (BDT) Card -->
      <section id="energy-card" class="card energy-card is-collapsed">
        <div id="energy-toggle-header" class="section-head compact-head collapsible-head" role="button" tabindex="0" aria-expanded="false">
          <div>
            <h2 class="section-title">⚡ Electricity &amp; Estimated Bill (BDT)</h2>
            <p class="section-sub">Real-time load-calibrated wall draw &amp; BDT bill (click to expand)</p>
          </div>
          <div class="energy-head-right">
            <div class="skel-wrap">
              <div class="skeleton skel-pill"></div>
              <span id="energy-live-watts-pill" class="pill pill-indigo real-content">0.0 W · Load-Calibrated</span>
            </div>
            <span id="energy-header-summary" class="pill pill-emerald real-content">Month: ৳0.00</span>
            <button type="button" id="btn-toggle-energy" class="btn btn-outline btn-xs collapse-btn" aria-label="Toggle Estimated Bill">
              <span id="energy-chevron">▾</span> Details
            </button>
          </div>
        </div>

        <div id="energy-collapsible-body" class="collapsible-body">
          <div class="tariff-bar">
            <form id="form-tariff" class="tariff-inline">
              <label for="tariff-input" class="tariff-label">Electricity Rate (৳ / Unit)</label>
              <input type="number" id="tariff-input" step="0.1" min="0.1" max="500" value="11.0" required />
              <button type="submit" id="btn-save-tariff" class="btn btn-outline btn-xs">Save</button>
            </form>
          </div>

          <div class="energy-grid">
            <div class="energy-tile">
              <div class="kpi-label">Today</div>
              <div class="skel-wrap">
                <div class="skeleton skel-kpi"></div>
                <div id="energy-today-cost" class="energy-cost real-content">৳0.00</div>
              </div>
              <div class="skel-wrap">
                <div class="skeleton skel-meta"></div>
                <div id="energy-today-kwh" class="kpi-sub real-content">0.000 kWh</div>
              </div>
            </div>

            <div class="energy-tile">
              <div class="kpi-label">This Week (7d)</div>
              <div class="skel-wrap">
                <div class="skeleton skel-kpi"></div>
                <div id="energy-week-cost" class="energy-cost real-content">৳0.00</div>
              </div>
              <div class="skel-wrap">
                <div class="skeleton skel-meta"></div>
                <div id="energy-week-kwh" class="kpi-sub real-content">0.000 kWh</div>
              </div>
            </div>

            <div class="energy-tile">
              <div class="kpi-label">This Month</div>
              <div class="skel-wrap">
                <div class="skeleton skel-kpi"></div>
                <div id="energy-month-cost" class="energy-cost real-content">৳0.00</div>
              </div>
              <div class="skel-wrap">
                <div class="skeleton skel-meta"></div>
                <div id="energy-month-kwh" class="kpi-sub real-content">0.000 kWh</div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- 3. Laptop Physical & Hardware Health Grid -->
      <section class="card">
        <div class="section-head">
          <div>
            <h2 class="section-title">Laptop Physical & Hardware Health</h2>
            <p class="section-sub">Real-time chassis, power, resource, and process telemetry from Lenovo E40-70</p>
          </div>
          <div class="skel-wrap">
            <div class="skeleton skel-pill"></div>
            <span id="lid-state-pill" class="pill pill-neutral real-content">Lid: Unknown</span>
          </div>
        </div>

        <div class="health-grid">
          <!-- Power & Battery -->
          <div class="health-box">
            <div class="box-title">Power & Battery</div>
            <div class="skel-wrap">
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="kv-list real-content">
                <div class="kv-row"><span>AC Power</span><strong id="hw-ac">—</strong></div>
                <div class="kv-row"><span>Battery Charge</span><strong id="hw-battery-charge">—</strong></div>
                <div class="kv-row"><span>Conservation Lock</span><strong id="hw-conservation">—</strong></div>
                <div class="kv-row"><span>Battery Health</span><strong id="hw-battery-health">—</strong></div>
              </div>
            </div>
          </div>

          <!-- System Resources -->
          <div class="health-box">
            <div class="box-title">System Resources</div>
            <div class="skel-wrap">
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="kv-list real-content">
                <div class="kv-row"><span>CPU Load</span><strong id="hw-cpu-text">—</strong></div>
                <div class="meter-track"><div id="hw-cpu-bar" class="meter-fill meter-indigo" style="width:0%"></div></div>
                <div class="kv-row"><span>Memory (RAM)</span><strong id="hw-ram-text">—</strong></div>
                <div class="meter-track"><div id="hw-ram-bar" class="meter-fill meter-emerald" style="width:0%"></div></div>
                <div class="kv-row"><span>Disk C: Free / Total</span><strong id="hw-disk-text">—</strong></div>
                <div class="kv-row"><span>CPU Thermal</span><strong id="hw-temp-text">—</strong></div>
                <div class="thermal-legend">Cool &lt;45°C · Normal 45–65°C · Warm 65–80°C · Hot 80–90°C · Critical &gt;90°C</div>
              </div>
            </div>
          </div>

          <!-- Connectivity & Uptime -->
          <div class="health-box">
            <div class="box-title">Connectivity & Runtime</div>
            <div class="skel-wrap">
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="kv-list real-content">
                <div class="kv-row"><span>Wi-Fi Network</span><strong id="hw-wifi">—</strong></div>
                <div class="kv-row"><span>Network Latency</span><strong id="hw-latency">—</strong></div>
                <div class="thermal-legend">BD→SG CDN RTT: &lt;80ms Good · 80–180ms Fair · &gt;180ms High</div>
                <div class="kv-row"><span>Windows Uptime</span><strong id="hw-win-uptime">—</strong></div>
                <div class="kv-row"><span>Sentinel Uptime</span><strong id="hw-sentinel-uptime">—</strong></div>
                <div class="kv-row"><span>MT5 Process</span><strong id="hw-mt5-proc">—</strong></div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- 4. State Time Breakdown (Pure Time Only) + Minimal MT5 Connection Card -->
      <section class="two-col-grid">
        <!-- State Time Breakdown -->
        <div class="card">
          <div class="section-head compact-head">
            <div>
              <h2 class="section-title">Laptop State Time Breakdown</h2>
              <p class="section-sub">Exact cumulative time spent in each operating state (BDT UTC+6)</p>
            </div>
            <span id="breakdown-month-pill" class="pill pill-indigo">—</span>
          </div>

          <div class="skel-wrap">
            <div class="skeleton skel-row"></div>
            <div class="skeleton skel-row"></div>
            <div class="skeleton skel-row"></div>
            <div class="skeleton skel-row"></div>
            <div class="table-wrap real-content">
              <table class="noc-table">
                <thead>
                  <tr>
                    <th>State</th>
                    <th>Today</th>
                    <th>Current Month</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><span class="dot dot-emerald"></span>Active Running</td>
                    <td id="bd-today-active">0m</td>
                    <td id="bd-month-active">0m</td>
                  </tr>
                  <tr>
                    <td><span class="dot dot-amber"></span>Trying to Activate</td>
                    <td id="bd-today-trying">0m</td>
                    <td id="bd-month-trying">0m</td>
                  </tr>
                  <tr>
                    <td><span class="dot dot-indigo"></span>Night Sleep</td>
                    <td id="bd-today-night">0m</td>
                    <td id="bd-month-night">0m</td>
                  </tr>
                  <tr>
                    <td><span class="dot dot-amber"></span>Power-Cut Sleep</td>
                    <td id="bd-today-powercut">0m</td>
                    <td id="bd-month-powercut">0m</td>
                  </tr>
                  <tr>
                    <td><span class="dot dot-rose"></span>Offline Gap</td>
                    <td id="bd-today-gap">0m</td>
                    <td id="bd-month-gap">0m</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Minimal MT5 Connection Card (NO trading controls, NO balance/equity) -->
        <div class="card mt5-conn-card">
          <div class="section-head compact-head">
            <div>
              <h2 class="section-title">MT5 Terminal Link</h2>
              <p class="section-sub">Broker bridge connectivity status</p>
            </div>
            <div class="skel-wrap">
              <div class="skeleton skel-pill"></div>
              <span id="mt5-conn-pill" class="pill pill-neutral real-content">Checking...</span>
            </div>
          </div>

          <div class="skel-wrap">
            <div class="skeleton skel-row"></div>
            <div class="skeleton skel-row"></div>
            <div class="skeleton skel-row"></div>
            <div class="kv-list real-content">
              <div class="kv-row"><span>Account Number</span><strong id="mt5-login">—</strong></div>
              <div class="kv-row"><span>Broker Server</span><strong id="mt5-server">—</strong></div>
              <div class="kv-row"><span>Account Type</span><span id="mt5-type-pill" class="pill pill-neutral">—</span></div>
              <div class="kv-row"><span>Balance</span><strong id="mt5-balance">—</strong></div>
            </div>
          </div>
        </div>
      </section>

      <!-- 5. Current Month State Log + Static Monthly Archives -->
      <section class="two-col-grid">
        <!-- Current Month State Log -->
        <div class="card">
          <div class="section-head compact-head">
            <div>
              <h2 class="section-title">Current Month State Log</h2>
              <p class="section-sub">Recent state intervals (bounded to current BDT month)</p>
            </div>
          </div>

          <div class="skel-wrap">
            <div class="skeleton skel-row"></div>
            <div class="skeleton skel-row"></div>
            <div class="skeleton skel-row"></div>
            <div class="table-wrap scrollable-table-wrap real-content">
              <table class="noc-table">
                <thead>
                  <tr>
                    <th>State</th>
                    <th>Cause / Reason</th>
                    <th>Start (BDT)</th>
                    <th>End (BDT)</th>
                    <th>Duration</th>
                  </tr>
                </thead>
                <tbody id="state-events-tbody">
                  <tr><td colspan="5" class="empty-cell">No intervals recorded yet</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Static Monthly Archives -->
        <div class="card">
          <div class="section-head compact-head">
            <div>
              <h2 class="section-title">Static Monthly Archives</h2>
              <p class="section-sub">Permanent low-footprint summaries of completed months</p>
            </div>
          </div>

          <div class="skel-wrap">
            <div class="skeleton skel-row"></div>
            <div class="skeleton skel-row"></div>
            <div id="monthly-archives-container" class="real-content">
              <div class="empty-banner">Current month active — first static archive locks at month end.</div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- RISK MODELS TAB -->
    <div id="tab-risk-models" class="stack-lg hidden">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Risk Management Models</h2>
            <p class="section-sub">Production risk models synced automatically from Laptop VPS (<code>quant/risk_management_model/</code>)</p>
          </div>
          <div class="rm-head-actions">
            <span id="rm-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-risk-models" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <!-- Shimmer Loading State for Risk Models -->
      <section id="risk-models-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:18px;"></div>
        <div class="rm-core-grid" style="margin-bottom:18px;">
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
        </div>
        <div class="skeleton skel-row"></div>
        <div class="skeleton skel-row"></div>
        <div class="skeleton skel-row"></div>
      </section>

      <!-- Discovered Risk Model Cards -->
      <div id="risk-models-list" class="stack-lg"></div>

      <!-- Standalone Universal Position Sizer Section -->
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Universal Position Sizer</h2>
            <p class="section-sub">Standalone MT5 lot-sizing engine synced from <code>quant/position_sizing/</code> (applies across all Risk Models &amp; MT5 assets)</p>
          </div>
          <div class="rm-head-actions">
            <span id="ps-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-position-sizers" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <section id="position-sizers-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:14px;"></div>
        <div class="skeleton skel-row"></div>
      </section>

      <div id="position-sizers-list" class="stack-lg"></div>
    </div>

    <!-- STRATEGIES TAB -->
    <div id="tab-strategies" class="stack-lg hidden">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Quant Strategies</h2>
            <p class="section-sub">Production strategies synced automatically from Laptop VPS (<code>quant/strategies/</code>)</p>
          </div>
          <div class="rm-head-actions">
            <span id="strat-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-strategies" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <section id="strategies-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:18px;"></div>
        <div class="rm-core-grid-3" style="margin-bottom:18px;">
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
        </div>
      </section>

      <div id="strategies-list" class="stack-lg"></div>
    </div>

    <!-- DAILY DRAWDOWN TAB -->
    <div id="tab-daily-drawdown" class="stack-lg hidden">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Daily Drawdown Guards</h2>
            <p class="section-sub">Production daily circuit breakers synced automatically from Laptop VPS (<code>quant/daily_drawdown/</code>)</p>
          </div>
          <div class="rm-head-actions">
            <span id="dd-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-daily-drawdown" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <section id="daily-drawdown-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:18px;"></div>
        <div class="rm-core-grid" style="margin-bottom:18px;">
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
        </div>
      </section>

      <div id="daily-drawdown-list" class="stack-lg"></div>
    </div>

    <!-- ADMINS TAB -->
    <div id="tab-admins" class="hidden">
      <section class="card">
        <div class="section-head">
          <div>
            <h2 class="section-title">Admin Users</h2>
            <p class="section-sub">Manage accounts authorized to access this VPS NOC</p>
          </div>
          <button id="btn-add-admin" class="btn btn-primary">+ Add Admin</button>
        </div>

        <div class="table-wrap">
          <table class="noc-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="admins-tbody">
              <tr><td colspan="6" class="empty-cell">Loading admins...</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>

  <!-- ADD ADMIN MODAL -->
  <div id="modal-add-admin" class="modal-backdrop hidden">
    <div class="modal-card">
      <div class="modal-head">
        <h3>Add Admin User</h3>
        <button class="btn-icon" data-close-modal="modal-add-admin">✕</button>
      </div>
      <form id="form-add-admin" class="form-stack">
        <label class="field">
          <span>Username</span>
          <input type="text" id="new-admin-user" required />
        </label>
        <label class="field">
          <span>Email</span>
          <input type="email" id="new-admin-email" />
        </label>
        <label class="field">
          <span>Password (min 6 chars)</span>
          <input type="password" id="new-admin-pass" minlength="6" required />
        </label>
        <label class="field">
          <span>Role</span>
          <select id="new-admin-role">
            <option value="admin">admin</option>
            <option value="superadmin">superadmin</option>
          </select>
        </label>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal="modal-add-admin">Cancel</button>
          <button type="submit" class="btn btn-primary">Create Admin</button>
        </div>
      </form>
    </div>
  </div>

  <script src="assets/app.js?v=15"></script>
</body>
</html>
