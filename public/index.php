<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>MT5 Personal VPS — Trading Console</title>
  <link rel="stylesheet" href="assets/style.css" />
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-row compact">
        <div class="brand-icon">⚡</div>
        <div>
          <h1 class="brand-title">MT5 Personal VPS</h1>
          <span id="header-account-meta" class="muted small">Connecting...</span>
        </div>
      </div>

      <div class="topbar-actions">
        <span id="account-type-badge" class="pill pill-neutral">Detecting account...</span>
        <button id="btn-tab-trading" class="btn btn-tab active" data-tab="trading">Trading & VPS</button>
        <button id="btn-tab-admins" class="btn btn-tab" data-tab="admins">Admins</button>
        <button id="btn-logout" class="btn btn-ghost">Logout</button>
      </div>
    </div>
  </header>

  <main class="container">
    <!-- Toast -->
    <div id="toast" class="toast hidden"></div>

    <!-- Critical Action Required Banner -->
    <section id="action-required-banner" class="alert-banner hidden">
      <div class="alert-banner-title">🚨 ACTION REQUIRED: Manual Power-On Needed</div>
      <div id="action-required-detail" class="alert-banner-detail">
        Laptop VPS is unexpectedly offline or shut down due to low battery. Please power on the laptop manually.
      </div>
    </section>

    <!-- TRADING & VPS TAB -->
    <div id="tab-trading">
      <!-- Live VPS Status & Control Panel -->
      <section class="card vps-panel">
        <div class="panel-header">
          <div>
            <div class="panel-label">LIVE LAPTOP VPS TELEMETRY</div>
            <div id="vps-status-line" class="status-headline">⚪ Waiting for heartbeat...</div>
            <div id="vps-sub-line" class="muted small">Storage: — · Last heartbeat: —</div>
          </div>

          <div class="mode-switch-box">
            <span class="panel-label">OPERATING MODE (1-CLICK)</span>
            <div class="mode-buttons">
              <button id="btn-mode-day" class="btn btn-mode" data-mode="SCHEDULED_11_20">☀️ Daytime (11 AM–8 PM BDT)</button>
              <button id="btn-mode-247" class="btn btn-mode" data-mode="FULL_24_7">🔥 24/7 Full VPS</button>
            </div>
          </div>
        </div>

        <div class="telemetry-grid">
          <div class="mini-stat">
            <span class="mini-label">Battery & Power</span>
            <strong id="stat-battery">—</strong>
            <span id="stat-ac" class="muted small">—</span>
          </div>
          <div class="mini-stat">
            <span class="mini-label">Laptop Uptime</span>
            <strong id="stat-uptime">—</strong>
            <span id="stat-cpu-ram" class="muted small">CPU — · RAM —</span>
          </div>
          <div class="mini-stat">
            <span class="mini-label">Last Downtime</span>
            <strong id="stat-downtime">None recorded</strong>
            <span id="stat-downtime-sub" class="muted small">—</span>
          </div>
          <div class="mini-stat">
            <span class="mini-label">Broker Connection</span>
            <strong id="stat-broker">—</strong>
            <span id="stat-broker-sub" class="muted small">—</span>
          </div>
        </div>
      </section>

      <!-- Account Summary Grid -->
      <section class="stats-grid">
        <div class="card stat-card">
          <span class="stat-label">Balance (Real USD)</span>
          <div id="acc-balance-usd" class="stat-value">$0.00</div>
          <span id="acc-balance-raw" class="muted small">Raw: —</span>
        </div>
        <div class="card stat-card">
          <span class="stat-label">Equity (Real USD)</span>
          <div id="acc-equity-usd" class="stat-value">$0.00</div>
          <span id="acc-equity-raw" class="muted small">Raw: —</span>
        </div>
        <div class="card stat-card">
          <span class="stat-label">Floating P/L (USD)</span>
          <div id="acc-profit-usd" class="stat-value">$0.00</div>
          <span id="acc-positions-count" class="muted small">0 open positions</span>
        </div>
        <div class="card stat-card">
          <span class="stat-label">Free Margin / Leverage</span>
          <div id="acc-margin-free" class="stat-value">—</div>
          <span id="acc-leverage" class="muted small">Leverage: —</span>
        </div>
      </section>

      <!-- Open Positions Table -->
      <section class="card">
        <div class="section-header">
          <div>
            <h2>Open Positions</h2>
            <p class="muted small">Auto-refreshes every 3 seconds from local MT5 terminal</p>
          </div>
          <div class="section-actions">
            <button id="btn-refresh" class="btn btn-secondary">↻ Refresh</button>
            <button id="btn-new-trade" class="btn btn-primary">+ New Trade</button>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Ticket</th>
                <th>Symbol</th>
                <th>Side</th>
                <th>Vol</th>
                <th>Open</th>
                <th>Current</th>
                <th>SL / TP</th>
                <th>Profit (USD)</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="positions-tbody">
              <tr><td colspan="9" class="empty-cell">No open positions</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <!-- ADMINS TAB -->
    <div id="tab-admins" class="hidden">
      <section class="card">
        <div class="section-header">
          <div>
            <h2>Admin Users</h2>
            <p class="muted small">Manage accounts authorized to control this MT5 Personal VPS</p>
          </div>
          <button id="btn-add-admin" class="btn btn-primary">+ Add Admin</button>
        </div>

        <div class="table-wrap">
          <table class="data-table">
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

  <!-- NEW TRADE MODAL -->
  <div id="modal-new-trade" class="modal-backdrop hidden">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Open New MT5 Position</h3>
        <button class="btn-icon" data-close-modal="modal-new-trade">✕</button>
      </div>
      <form id="form-new-trade" class="form-stack">
        <label class="field">
          <span>Search & Select Symbol (<span id="modal-suffix-hint">auto</span>)</span>
          <input type="text" id="symbol-search" placeholder="Filter symbol (e.g. XAUUSD, EURUSD)..." />
          <select id="trade-symbol" required></select>
        </label>

        <div class="side-toggle">
          <button type="button" class="btn btn-buy active" data-side="BUY">BUY</button>
          <button type="button" class="btn btn-sell" data-side="SELL">SELL</button>
        </div>
        <input type="hidden" id="trade-side" value="BUY" />

        <div class="grid-3">
          <label class="field">
            <span>Volume (Lots)</span>
            <input type="number" id="trade-volume" step="0.01" min="0.01" value="0.01" required />
          </label>
          <label class="field">
            <span>Stop Loss (opt)</span>
            <input type="number" id="trade-sl" step="any" placeholder="0.0" />
          </label>
          <label class="field">
            <span>Take Profit (opt)</span>
            <input type="number" id="trade-tp" step="any" placeholder="0.0" />
          </label>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-close-modal="modal-new-trade">Cancel</button>
          <button type="submit" id="btn-submit-trade" class="btn btn-primary">Execute Trade</button>
        </div>
      </form>
    </div>
  </div>

  <!-- CLOSE POSITION MODAL -->
  <div id="modal-close-pos" class="modal-backdrop hidden">
    <div class="modal-card">
      <div class="modal-header">
        <h3>Close Position</h3>
        <button class="btn-icon" data-close-modal="modal-close-pos">✕</button>
      </div>
      <p id="close-pos-summary" class="muted"></p>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal="modal-close-pos">Cancel</button>
        <button type="button" id="btn-confirm-close" class="btn btn-danger">Confirm Close</button>
      </div>
    </div>
  </div>

  <!-- ADD ADMIN MODAL -->
  <div id="modal-add-admin" class="modal-backdrop hidden">
    <div class="modal-card">
      <div class="modal-header">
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
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-close-modal="modal-add-admin">Cancel</button>
          <button type="submit" class="btn btn-primary">Create Admin</button>
        </div>
      </form>
    </div>
  </div>

  <script src="assets/app.js"></script>
</body>
</html>
