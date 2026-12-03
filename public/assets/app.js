(function () {
  'use strict';

  const token = localStorage.getItem('quant_token');
  if (!token) {
    window.location.replace('login.php');
    return;
  }

  const state = {
    activeTab: 'trading',
    vpsStatus: null,
    account: null,
    positions: [],
    symbols: [],
    serverOffsetSec: 0,
    closeTicket: null,
    pollHandle: null,
    tickHandle: null,
  };

  // ---------- API Helper ----------
  async function api(path, options = {}) {
    const headers = {
      'Content-Type': 'application/json',
      Authorization: `Bearer ${localStorage.getItem('quant_token') || ''}`,
      ...(options.headers || {}),
    };
    const res = await fetch(`/api${path}`, {
      method: options.method || 'GET',
      headers,
      body: options.body ? JSON.stringify(options.body) : undefined,
    });
    const data = await res.json().catch(() => null);
    if (res.status === 401) {
      localStorage.removeItem('quant_token');
      localStorage.removeItem('quant_admin');
      window.location.replace('login.php');
      throw new Error('Session expired');
    }
    if (!res.ok || !data) {
      throw new Error(data?.message || `HTTP ${res.status}`);
    }
    return data;
  }

  // ---------- Utilities ----------
  let toastTimer = null;
  function showToast(msg, isError = false) {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.className = `toast ${isError ? 'toast-err' : 'toast-ok'}`;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.add('hidden'), 4500);
  }

  function fmtDuration(totalSec) {
    const s = Math.max(0, Math.floor(totalSec || 0));
    const d = Math.floor(s / 86400);
    const h = Math.floor((s % 86400) / 3600);
    const m = Math.floor((s % 3600) / 60);
    const sec = s % 60;
    if (d > 0) return `${d}d ${h}h ${m}m`;
    if (h > 0) return `${h}h ${m}m ${sec}s`;
    if (m > 0) return `${m}m ${sec}s`;
    return `${sec}s`;
  }

  function fmtMoney(val) {
    const num = Number(val || 0);
    return `${num < 0 ? '-' : ''}$${Math.abs(num).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function escHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  }

  // ---------- Live Ticking Status Renderer (1s interval) ----------
  function renderLiveHeartbeatClock() {
    const s = state.vpsStatus;
    if (!s) return;

    const statusLine = document.getElementById('vps-status-line');
    const subLine = document.getElementById('vps-sub-line');
    const banner = document.getElementById('action-required-banner');
    const bannerDetail = document.getElementById('action-required-detail');

    const lastHb = Number(s.last_heartbeat_unix || 0);
    const approxServerNow = Math.floor(Date.now() / 1000) + state.serverOffsetSec;
    const elapsedSec = lastHb > 0 ? Math.max(0, approxServerNow - lastHb) : null;
    const raw = (s.raw_vps_status || '').toUpperCase();

    let isActionRequired = false;
    let headline = '⚪ Waiting for first VPS heartbeat';

    if (lastHb > 0) {
      if (raw === 'LOW_BATTERY_SHUTDOWN') {
        isActionRequired = true;
        headline = `🚨 ACTION REQUIRED: Low Battery Shutdown (${fmtDuration(elapsedSec)} ago)`;
        bannerDetail.textContent = `Laptop shut down on low battery ${fmtDuration(elapsedSec)} ago. Plug in AC power and turn on the laptop manually.`;
      } else if (raw === 'NIGHT_SLEEP' && elapsedSec > 25) {
        headline = '🌙 Night Sleep Mode (Next Auto-Wake: 11:00 AM BDT)';
      } else if (elapsedSec > 21600) {
        isActionRequired = true;
        headline = `🚨 ACTION REQUIRED: Offline for ${fmtDuration(elapsedSec)}`;
        bannerDetail.textContent = `Laptop VPS has been unexpectedly offline for ${fmtDuration(elapsedSec)} (> 6 hours). Manual power-on needed.`;
      } else if (elapsedSec > 25) {
        headline = `🔴 Inactive / Offline for ${fmtDuration(elapsedSec)}`;
      } else {
        headline = '🟢 Online';
      }
    }

    statusLine.textContent = headline;
    banner.classList.toggle('hidden', !isActionRequired);

    const lastIso = lastHb > 0 ? new Date(lastHb * 1000).toLocaleString() : 'Never';
    subLine.textContent = `Storage: ${s.storage_engine || '—'} · Mode: ${s.vps_mode || '—'} · Last heartbeat: ${lastIso}`;
  }

  // ---------- Render VPS + Account + Positions ----------
  function renderVpsPanel() {
    const s = state.vpsStatus;
    if (!s) return;

    renderLiveHeartbeatClock();

    // Mode buttons
    const btnDay = document.getElementById('btn-mode-day');
    const btn247 = document.getElementById('btn-mode-247');
    btnDay.classList.toggle('active-day', s.vps_mode === 'SCHEDULED_11_20');
    btn247.classList.toggle('active-247', s.vps_mode === 'FULL_24_7');

    // Power telemetry
    const p = s.power || {};
    document.getElementById('stat-battery').textContent =
      p.battery_percent !== null && p.battery_percent !== undefined ? `${p.battery_percent}%` : 'N/A';
    const acText = p.ac_online === true ? 'AC Plugged In' : p.ac_online === false ? 'On Battery' : 'Power unknown';
    const consText = p.conservation_mode ? ' · Conservation ON' : '';
    document.getElementById('stat-ac').textContent = `${acText}${consText}`;

    document.getElementById('stat-uptime').textContent = p.uptime_seconds ? fmtDuration(p.uptime_seconds) : '—';
    document.getElementById('stat-cpu-ram').textContent =
      p.cpu_percent !== undefined ? `CPU ${p.cpu_percent}% · RAM ${p.ram_percent}%` : 'CPU — · RAM —';

    // Last downtime
    const dt = s.last_downtime;
    if (dt) {
      document.getElementById('stat-downtime').textContent = `${fmtDuration(dt.duration_seconds)} (${dt.reason})`;
      document.getElementById('stat-downtime-sub').textContent = dt.started_at ? new Date(dt.started_at).toLocaleString() : '—';
    } else {
      document.getElementById('stat-downtime').textContent = 'None recorded';
      document.getElementById('stat-downtime-sub').textContent = 'Zero gaps logged';
    }
  }

  function renderAccount() {
    const acc = state.account || (state.vpsStatus && state.vpsStatus.account);
    const badge = document.getElementById('account-type-badge');
    const meta = document.getElementById('header-account-meta');

    if (!acc) {
      badge.className = 'pill pill-neutral';
      badge.textContent = 'MT5 Not Synced';
      meta.textContent = 'Waiting for laptop MT5 snapshot...';
      document.getElementById('stat-broker').textContent = 'Disconnected';
      document.getElementById('stat-broker-sub').textContent = (state.vpsStatus && state.vpsStatus.mt5_error) || '—';
      return;
    }

    const suffix = acc.symbol_suffix ? ` · ${acc.symbol_suffix}` : '';
    if (acc.is_cent) {
      badge.className = 'pill pill-cent';
      badge.textContent = `🪙 Standard Cent (USC${suffix})`;
    } else {
      badge.className = 'pill pill-standard';
      badge.textContent = `💵 Standard Dollar (USD${suffix})`;
    }

    meta.textContent = `${acc.server || ''} (${acc.login_masked || ''}) · ${acc.is_demo ? 'Demo' : 'Live'}`;
    document.getElementById('modal-suffix-hint').textContent = acc.symbol_suffix ? `suffix: ${acc.symbol_suffix}` : 'standard';

    document.getElementById('stat-broker').textContent = acc.connected ? 'MT5 Connected' : 'MT5 Offline';
    document.getElementById('stat-broker-sub').textContent = `${acc.server || '—'} · Algo: ${acc.trade_allowed ? 'Allowed' : 'Blocked'}`;

    document.getElementById('acc-balance-usd').textContent = fmtMoney(acc.balance_usd);
    document.getElementById('acc-balance-raw').textContent = `Raw: ${Number(acc.balance || 0).toLocaleString()} ${acc.currency || ''}`;

    document.getElementById('acc-equity-usd').textContent = fmtMoney(acc.equity_usd);
    document.getElementById('acc-equity-raw').textContent = `Raw: ${Number(acc.equity || 0).toLocaleString()} ${acc.currency || ''}`;

    const plEl = document.getElementById('acc-profit-usd');
    const pl = Number(acc.profit_usd || 0);
    plEl.textContent = `${pl > 0 ? '+' : ''}${fmtMoney(pl)}`;
    plEl.className = `stat-value ${pl > 0 ? 'text-green' : pl < 0 ? 'text-red' : ''}`;
    document.getElementById('acc-positions-count').textContent = `${state.positions.length} open positions`;

    document.getElementById('acc-margin-free').textContent = `${Number(acc.margin_free || 0).toLocaleString()} ${acc.currency || ''}`;
    document.getElementById('acc-leverage').textContent = `Leverage: 1:${acc.leverage || '—'}`;
  }

  function renderPositions() {
    const tbody = document.getElementById('positions-tbody');
    if (!state.positions || state.positions.length === 0) {
      tbody.innerHTML = '<tr><td colspan="9" class="empty-cell">No open positions</td></tr>';
      return;
    }
    tbody.innerHTML = state.positions
      .map((p) => {
        const isBuy = (p.type || '').toUpperCase() === 'BUY';
        const pl = Number(p.profit_usd ?? p.profit ?? 0);
        const plCls = pl >= 0 ? 'text-green' : 'text-red';
        return `
          <tr>
            <td>#${escHtml(p.ticket)}</td>
            <td><strong>${escHtml(p.symbol)}</strong></td>
            <td><span class="tag ${isBuy ? 'tag-buy' : 'tag-sell'}">${escHtml(p.type)}</span></td>
            <td>${escHtml(p.volume)}</td>
            <td>${escHtml(p.price_open)}</td>
            <td>${escHtml(p.price_current)}</td>
            <td class="muted">${escHtml(p.sl || '—')} / ${escHtml(p.tp || '—')}</td>
            <td class="${plCls}"><strong>${pl > 0 ? '+' : ''}${fmtMoney(pl)}</strong></td>
            <td><button class="btn btn-danger btn-sm" data-close-ticket="${escHtml(p.ticket)}" data-close-sym="${escHtml(p.symbol)}" data-close-vol="${escHtml(p.volume)}">Close</button></td>
          </tr>`;
      })
      .join('');
  }

  function renderSymbolOptions(filterText = '') {
    const select = document.getElementById('trade-symbol');
    const q = filterText.trim().toLowerCase();
    const list = state.symbols.filter(
      (s) => !q || (s.name || '').toLowerCase().includes(q) || (s.description || '').toLowerCase().includes(q)
    );
    if (list.length === 0) {
      select.innerHTML = '<option value="">No matching symbols synced</option>';
      return;
    }
    select.innerHTML = list
      .map((s) => `<option value="${escHtml(s.name)}">${escHtml(s.name)} — ${escHtml(s.description || '')}</option>`)
      .join('');
  }

  // ---------- Polling ----------
  async function pollAll() {
    try {
      const [statusRes, accRes, posRes] = await Promise.all([
        api('/vps/status'),
        api('/mt5/account').catch(() => null),
        api('/mt5/positions').catch(() => null),
      ]);

      if (statusRes && statusRes.success && statusRes.data) {
        state.vpsStatus = statusRes.data;
        if (statusRes.data.server_time_unix) {
          state.serverOffsetSec = Number(statusRes.data.server_time_unix) - Math.floor(Date.now() / 1000);
        }
      }
      if (accRes && accRes.success && accRes.data) {
        state.account = accRes.data;
      }
      if (posRes && posRes.success && Array.isArray(posRes.data)) {
        state.positions = posRes.data;
      }

      renderVpsPanel();
      renderAccount();
      renderPositions();
    } catch (err) {
      console.error('Poll error:', err);
    }
  }

  async function loadSymbols() {
    try {
      const res = await api('/mt5/symbols');
      if (res.success && Array.isArray(res.data)) {
        state.symbols = res.data;
        renderSymbolOptions(document.getElementById('symbol-search').value);
      }
    } catch (err) {
      showToast(err.message, true);
    }
  }

  async function trackCommand(cmdId) {
    for (let i = 0; i < 6; i++) {
      await new Promise((r) => setTimeout(r, 2000));
      try {
        const res = await api(`/vps/command?id=${cmdId}`);
        if (res.success && res.data && res.data.status !== 'PENDING') {
          const ok = res.data.status === 'COMPLETED';
          showToast(res.data.message || `Command #${cmdId} ${res.data.status}`, !ok);
          pollAll();
          return;
        }
      } catch (_) {
        return;
      }
    }
  }

  // ---------- Admins Tab ----------
  async function loadAdmins() {
    const tbody = document.getElementById('admins-tbody');
    try {
      const res = await api('/admin/list');
      const rows = res.data || [];
      tbody.innerHTML = rows
        .map(
          (a) => `
          <tr>
            <td>${escHtml(a.id)}</td>
            <td><strong>${escHtml(a.username)}</strong></td>
            <td class="muted">${escHtml(a.email || '—')}</td>
            <td>${escHtml(a.role)}</td>
            <td>${Number(a.is_active) === 1 ? '<span class="tag tag-buy">Active</span>' : '<span class="tag tag-sell">Disabled</span>'}</td>
            <td><button class="btn btn-danger btn-sm" data-del-admin="${escHtml(a.id)}">Delete</button></td>
          </tr>`
        )
        .join('');
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="6" class="empty-cell">${escHtml(err.message)}</td></tr>`;
    }
  }

  // ---------- Event Wiring ----------
  document.querySelectorAll('[data-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.activeTab = btn.dataset.tab;
      document.querySelectorAll('[data-tab]').forEach((b) => b.classList.toggle('active', b === btn));
      document.getElementById('tab-trading').classList.toggle('hidden', state.activeTab !== 'trading');
      document.getElementById('tab-admins').classList.toggle('hidden', state.activeTab !== 'admins');
      if (state.activeTab === 'admins') loadAdmins();
    });
  });

  document.getElementById('btn-logout').addEventListener('click', async () => {
    try {
      await api('/auth/logout', { method: 'POST', body: {} });
    } catch (_) {}
    localStorage.removeItem('quant_token');
    localStorage.removeItem('quant_admin');
    window.location.replace('login.php');
  });

  document.querySelectorAll('.btn-mode').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const targetMode = btn.dataset.mode;
      try {
        const res = await api('/vps/mode', { method: 'POST', body: { mode: targetMode } });
        showToast(res.message || `Switched to ${targetMode}`);
        pollAll();
        if (res.data?.command?.id) trackCommand(res.data.command.id);
      } catch (err) {
        showToast(err.message, true);
      }
    });
  });

  document.getElementById('btn-refresh').addEventListener('click', () => {
    pollAll();
    showToast('Refreshed telemetry & positions');
  });

  // Modals
  document.querySelectorAll('[data-close-modal]').forEach((el) => {
    el.addEventListener('click', () => {
      document.getElementById(el.dataset.closeModal).classList.add('hidden');
    });
  });

  document.getElementById('btn-new-trade').addEventListener('click', async () => {
    document.getElementById('modal-new-trade').classList.remove('hidden');
    if (state.symbols.length === 0) await loadSymbols();
  });

  document.getElementById('symbol-search').addEventListener('input', (e) => {
    renderSymbolOptions(e.target.value);
  });

  document.querySelectorAll('.side-toggle button').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.side-toggle button').forEach((b) => b.classList.toggle('active', b === btn));
      document.getElementById('trade-side').value = btn.dataset.side;
    });
  });

  document.getElementById('form-new-trade').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn-submit-trade');
    btn.disabled = true;
    try {
      const payload = {
        symbol: document.getElementById('trade-symbol').value,
        side: document.getElementById('trade-side').value,
        volume: parseFloat(document.getElementById('trade-volume').value),
        sl: document.getElementById('trade-sl').value ? parseFloat(document.getElementById('trade-sl').value) : null,
        tp: document.getElementById('trade-tp').value ? parseFloat(document.getElementById('trade-tp').value) : null,
      };
      const res = await api('/mt5/position/create', { method: 'POST', body: payload });
      document.getElementById('modal-new-trade').classList.add('hidden');
      showToast(res.message || 'Trade queued');
      if (res.data?.command?.id) trackCommand(res.data.command.id);
    } catch (err) {
      showToast(err.message, true);
    } finally {
      btn.disabled = false;
    }
  });

  document.getElementById('positions-tbody').addEventListener('click', (e) => {
    const btn = e.target.closest('[data-close-ticket]');
    if (!btn) return;
    state.closeTicket = parseInt(btn.dataset.closeTicket, 10);
    document.getElementById('close-pos-summary').textContent =
      `Close position #${state.closeTicket} (${btn.dataset.closeSym}, ${btn.dataset.closeVol} lots)?`;
    document.getElementById('modal-close-pos').classList.remove('hidden');
  });

  document.getElementById('btn-confirm-close').addEventListener('click', async () => {
    if (!state.closeTicket) return;
    try {
      const res = await api('/mt5/position/close', { method: 'POST', body: { ticket: state.closeTicket } });
      document.getElementById('modal-close-pos').classList.add('hidden');
      showToast(res.message || 'Close queued');
      if (res.data?.command?.id) trackCommand(res.data.command.id);
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // Admin modal & actions
  document.getElementById('btn-add-admin').addEventListener('click', () => {
    document.getElementById('modal-add-admin').classList.remove('hidden');
  });

  document.getElementById('form-add-admin').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
      await api('/admin/create', {
        method: 'POST',
        body: {
          username: document.getElementById('new-admin-user').value.trim(),
          email: document.getElementById('new-admin-email').value.trim(),
          password: document.getElementById('new-admin-pass').value,
          role: document.getElementById('new-admin-role').value,
        },
      });
      document.getElementById('modal-add-admin').classList.add('hidden');
      e.target.reset();
      showToast('Admin created');
      loadAdmins();
    } catch (err) {
      showToast(err.message, true);
    }
  });

  document.getElementById('admins-tbody').addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-del-admin]');
    if (!btn) return;
    const id = parseInt(btn.dataset.delAdmin, 10);
    if (!confirm(`Delete admin #${id}?`)) return;
    try {
      await api('/admin/delete', { method: 'POST', body: { id } });
      showToast('Admin deleted');
      loadAdmins();
    } catch (err) {
      showToast(err.message, true);
    }
  });

  // ---------- Boot ----------
  (async function init() {
    try {
      await api('/auth/me', { method: 'POST', body: {} });
    } catch (_) {
      return;
    }
    await pollAll();
    state.pollHandle = setInterval(pollAll, 3000);
    state.tickHandle = setInterval(renderLiveHeartbeatClock, 1000);
  })();
})();
