(function () {
  'use strict';

  const token = localStorage.getItem('quant_token');
  if (!token) {
    window.location.replace('login.php');
    return;
  }

  const state = {
    loaded: false,
    activeTab: 'noc',
    vps: null,
    riskModels: [],
    riskModelsLoaded: false,
    positionSizers: [],
    positionSizersLoaded: false,
    strategies: [],
    strategiesLoaded: false,
    dailyDrawdown: [],
    dailyDrawdownLoaded: false,
    serverOffsetSec: 0,
    pollTimer: null,
    tickTimer: null,
  };

  // ---------- API Client ----------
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
      throw new Error((data && data.message) || `HTTP ${res.status}`);
    }
    return data;
  }

  // ---------- Pure Time Formatters (ZERO Time Percentages) ----------
  function fmtDuration(totalSec) {
    const s = Math.max(0, Math.floor(Number(totalSec) || 0));
    if (s === 0) return '0m';
    const d = Math.floor(s / 86400);
    const h = Math.floor((s % 86400) / 3600);
    const m = Math.floor((s % 3600) / 60);
    const sec = s % 60;
    if (d > 0) return `${d}d ${h}h ${m}m`;
    if (h > 0) return `${h}h ${m}m`;
    if (m > 0) return `${m}m ${sec}s`;
    return `${sec}s`;
  }

  function fmtLiveTimer(totalSec) {
    const s = Math.max(0, Math.floor(Number(totalSec) || 0));
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const sec = s % 60;
    if (h > 0) return `${h}h ${m}m ${sec}s`;
    if (m > 0) return `${m}m ${sec}s`;
    return `${sec}s`;
  }

  function fmtBdtTime(unixSec) {
    if (!unixSec) return '—';
    const d = new Date((Number(unixSec) + 21600) * 1000);
    const mon = d.toUTCString().slice(8, 11);
    const day = String(d.getUTCDate()).padStart(2, '0');
    const hh = String(d.getUTCHours()).padStart(2, '0');
    const mm = String(d.getUTCMinutes()).padStart(2, '0');
    const ss = String(d.getUTCSeconds()).padStart(2, '0');
    return `${day} ${mon} ${hh}:${mm}:${ss}`;
  }

  function esc(val) {
    return String(val ?? '').replace(/[&<>"']/g, (ch) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[ch]));
  }

  let toastHandle = null;
  function showToast(msg, isErr = false) {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.className = `toast ${isErr ? 'toast-err' : 'toast-ok'}`;
    clearTimeout(toastHandle);
    toastHandle = setTimeout(() => el.classList.add('hidden'), 4200);
  }

  function stateLabel(code) {
    switch ((code || '').toUpperCase()) {
      case 'ACTIVE': return { text: 'Active Running', cls: 'pill-emerald' };
      case 'TRYING_ACTIVE': return { text: 'Trying to Activate', cls: 'pill-amber' };
      case 'NIGHT_SLEEP': return { text: 'Night Sleep', cls: 'pill-indigo' };
      case 'POWER_CUT_SLEEP': return { text: 'Power-Cut Sleep', cls: 'pill-amber' };
      default: return { text: 'Offline Gap', cls: 'pill-rose' };
    }
  }

  // ---------- 1-Second Live Heartbeat & Inactivity Clock ----------
  function renderLiveHeaderClock() {
    const s = state.vps;
    if (!s) return;

    const badgeEl = document.getElementById('vps-status-badge');
    const reasonEl = document.getElementById('vps-status-reason');
    const metaEl = document.getElementById('vps-sync-meta');
    const bannerEl = document.getElementById('action-required-banner');
    const bannerDetail = document.getElementById('action-required-detail');

    const lastHb = Number(s.last_heartbeat_unix || 0);
    const serverNow = Math.floor(Date.now() / 1000) + state.serverOffsetSec;
    const elapsed = lastHb > 0 ? Math.max(0, serverNow - lastHb) : null;
    const raw = (s.raw_vps_status || '').toUpperCase();
    const sc = (s.state_code || '').toUpperCase();
    const computed = (s.computed_state || '').toUpperCase();

    let actionRequired = false;
    let headline = '⚪ Waiting for first VPS heartbeat';
    let reasonText = s.status_reason || '';

    if (lastHb > 0) {
      if (raw === 'LOW_BATTERY_SHUTDOWN') {
        actionRequired = true;
        headline = `🚨 Manual Power-On Required (Low Battery · ${fmtLiveTimer(elapsed)} ago)`;
        reasonText = 'Cause: Critical Low Battery Shutdown (<=15% on DC)';
        bannerDetail.textContent = `Laptop shut down safely on critical low battery ${fmtLiveTimer(elapsed)} ago. Plug in AC power and turn on manually.`;
      } else if ((raw === 'NIGHT_SLEEP' || sc === 'NIGHT_SLEEP') && elapsed > 25) {
        headline = '🌙 Night Sleep — Next Wake 12:00 PM BDT';
        reasonText = 'Cause: Scheduled Night Sleep (9:00 PM – 12:00 PM BDT)';
      } else if ((raw === 'POWER_CUT_SLEEP' || sc === 'POWER_CUT_SLEEP') && elapsed > 25 && elapsed <= 21600) {
        headline = `🔋 Power-Cut Sleep (${fmtLiveTimer(elapsed)} · 5m RTC Auto-Wake)`;
        reasonText = 'Cause: AC Electricity Outage — Laptop in S3 Sleep on Battery';
      } else if (elapsed > 21600) {
        actionRequired = true;
        headline = `🚨 Manual Power-On Required (Offline ${fmtLiveTimer(elapsed)})`;
        reasonText = 'Cause: Unexpectedly Offline > 6 Hours (Power Loss or Wi-Fi Down)';
        bannerDetail.textContent = `Laptop VPS has been unexpectedly offline for ${fmtLiveTimer(elapsed)} (> 6 hours). Manual power-on needed.`;
      } else if (elapsed > 25) {
        headline = `🔴 Inactive for ${fmtLiveTimer(elapsed)}`;
        reasonText = 'Cause: No Heartbeat — Wi-Fi / Internet Drop, Restart, or Power Loss';
      } else if (computed === 'TRYING_ACTIVE' || sc === 'TRYING_ACTIVE') {
        headline = '🟡 Trying to Activate';
        reasonText = `Cause: ${s.status_reason || 'Waiting for MT5 Terminal & Broker Connection'}`;
      } else {
        headline = '🟢 Active · Online';
        reasonText = 'All Systems Connected: Wi-Fi + MT5 Terminal + Broker Ready';
      }
    }

    badgeEl.textContent = headline;
    reasonEl.textContent = reasonText;
    bannerEl.classList.toggle('hidden', !actionRequired);

    const lastText = lastHb > 0 ? `${fmtBdtTime(lastHb)} BDT` : 'Never';
    const dbKb = s.sqlite_size_bytes ? `${(s.sqlite_size_bytes / 1024).toFixed(1)} KB` : '—';
    metaEl.textContent = `Last sync: ${lastText} · Engine: ${s.storage_engine || '—'} (${dbKb}) · Mode: ${s.vps_mode || '—'}`;

    // Conditional Remaining Time Until Sleep Card (HIDDEN completely in FULL_24_7 mode!)
    const cdCard = document.getElementById('sleep-countdown-card');
    const cdText = document.getElementById('sleep-countdown-text');
    const mode = (s.vps_mode || '').toUpperCase();
    if (mode === 'SCHEDULED_12_21' || mode === 'SCHEDULED_12_20' || mode === 'SCHEDULED_11_20') {
      const bdtNow = new Date((serverNow + 21600) * 1000);
      const y = bdtNow.getUTCFullYear();
      const m = bdtNow.getUTCMonth();
      const d = bdtNow.getUTCDate();
      const h = bdtNow.getUTCHours();

      const today12 = Math.floor(Date.UTC(y, m, d, 12, 0, 0) / 1000) - 21600;
      const today21 = Math.floor(Date.UTC(y, m, d, 21, 0, 0) / 1000) - 21600;
      const tomorrow12 = today12 + 86400;

      if (h >= 12 && h < 21) {
        const rem = Math.max(0, today21 - serverNow);
        cdText.textContent = `⏳ Sleep at 9 PM · ${fmtLiveTimer(rem)} left`;
      } else {
        const targetWake = h >= 21 ? tomorrow12 : today12;
        const rem = Math.max(0, targetWake - serverNow);
        cdText.textContent = `⏳ Wake at 12 PM · ${fmtLiveTimer(rem)} left`;
      }
      cdCard.classList.remove('hidden');
    } else {
      cdCard.classList.add('hidden');
    }
  }

  // ---------- Full NOC Renderer ----------
  function renderDashboard() {
    const s = state.vps;
    if (!s) return;

    if (!state.loaded) {
      state.loaded = true;
      document.body.classList.remove('is-loading');
    }

    renderLiveHeaderClock();

    // 1. Mode buttons
    const isScheduled = s.vps_mode === 'SCHEDULED_12_21' || s.vps_mode === 'SCHEDULED_12_20' || s.vps_mode === 'SCHEDULED_11_20';
    document.getElementById('btn-mode-day').classList.toggle('active-day', isScheduled);
    document.getElementById('btn-mode-247').classList.toggle('active-247', s.vps_mode === 'FULL_24_7');

    // 2.5 Electricity & Estimated Bill (BDT)
    const en = s.energy || {};
    const liveW = Number(en.live_watts || 0);
    document.getElementById('energy-live-watts-pill').textContent =
      `${liveW.toFixed(1)} W · ${en.power_source || 'Load-Calibrated'}`;
    const tariffEl = document.getElementById('tariff-input');
    if (document.activeElement !== tariffEl && en.kwh_rate_bdt !== undefined) {
      tariffEl.value = Number(en.kwh_rate_bdt).toFixed(1);
    }
    const enToday = en.today || {};
    const enWeek = en.this_week || {};
    const enMonth = en.this_month || {};
    document.getElementById('energy-header-summary').textContent = `Month: ৳${Number(enMonth.cost_bdt || 0).toFixed(2)}`;
    document.getElementById('energy-today-cost').textContent = `৳${Number(enToday.cost_bdt || 0).toFixed(2)}`;
    document.getElementById('energy-today-kwh').textContent = `${Number(enToday.kwh || 0).toFixed(3)} kWh`;
    document.getElementById('energy-week-cost').textContent = `৳${Number(enWeek.cost_bdt || 0).toFixed(2)}`;
    document.getElementById('energy-week-kwh').textContent = `${Number(enWeek.kwh || 0).toFixed(3)} kWh`;
    document.getElementById('energy-month-cost').textContent = `৳${Number(enMonth.cost_bdt || 0).toFixed(2)}`;
    document.getElementById('energy-month-kwh').textContent = `${Number(enMonth.kwh || 0).toFixed(3)} kWh`;

    // 2. Pure-Time KPI Cards (ZERO Percentages!)
    const g = s.gaps_and_uptime || {};
    const today = g.today || {};
    const week = g.this_week || {};
    const month = g.this_month || {};

    document.getElementById('kpi-continuous').textContent = fmtDuration(s.continuous_uptime_sec || 0);
    document.getElementById('kpi-continuous-sub').textContent =
      s.computed_state === 'ONLINE' ? 'Current uninterrupted run' : `State: ${s.computed_state}`;

    document.getElementById('kpi-today-gap').textContent = fmtDuration(today.gap_sec || 0);
    document.getElementById('kpi-today-active').textContent = `Active: ${fmtDuration(today.active_sec || 0)}`;

    document.getElementById('kpi-week-gap').textContent = fmtDuration(week.gap_sec || 0);
    document.getElementById('kpi-week-active').textContent = `Active: ${fmtDuration(week.active_sec || 0)}`;

    document.getElementById('kpi-month-gap').textContent = fmtDuration(month.gap_sec || 0);
    document.getElementById('kpi-month-active').textContent =
      `Active: ${fmtDuration(month.active_sec || 0)} · Power cuts: ${month.power_cut_count || 0}`;

    // 3. Lid State & Hardware Health
    const lid = (s.lid_state || 'UNKNOWN').toUpperCase();
    const lidPill = document.getElementById('lid-state-pill');
    if (lid === 'OPEN') {
      lidPill.className = 'pill pill-emerald real-content';
      lidPill.textContent = 'Lid: Open';
    } else if (lid === 'CLOSED') {
      lidPill.className = 'pill pill-indigo real-content';
      lidPill.textContent = 'Lid: Closed';
    } else {
      lidPill.className = 'pill pill-neutral real-content';
      lidPill.textContent = 'Lid: Unknown';
    }

    const p = s.power || {};
    const sh = s.system_health || {};

    document.getElementById('hw-ac').textContent =
      p.ac_online === true ? 'AC Plugged In' : p.ac_online === false ? 'On Battery (DC)' : 'Unknown';
    document.getElementById('hw-battery-charge').textContent =
      p.battery_percent !== null && p.battery_percent !== undefined
        ? `${p.battery_percent}%${p.charging ? ' (Charging)' : ' (Holding)'}`
        : 'N/A';
    document.getElementById('hw-conservation').textContent = p.conservation_mode ? 'ON (Lenovo EC)' : 'Inactive';
    document.getElementById('hw-battery-health').textContent =
      p.battery_health_pct !== null && p.battery_health_pct !== undefined
        ? `${p.battery_health_pct}% (${p.full_charged_capacity_mwh || '—'}/${p.designed_capacity_mwh || '—'} mWh)`
        : 'N/A';

    const cpu = Number(sh.cpu_percent ?? p.cpu_percent ?? 0);
    document.getElementById('hw-cpu-text').textContent = `${cpu.toFixed(1)}%`;
    const cpuBar = document.getElementById('hw-cpu-bar');
    cpuBar.style.width = `${Math.min(100, Math.max(0, cpu))}%`;
    cpuBar.className = `meter-fill ${cpu >= 85 ? 'meter-rose' : cpu >= 60 ? 'meter-amber' : 'meter-indigo'}`;

    const ramPct = Number(sh.ram_percent ?? p.ram_percent ?? 0);
    document.getElementById('hw-ram-text').textContent =
      sh.ram_total_gb ? `${sh.ram_used_gb} / ${sh.ram_total_gb} GB (${ramPct.toFixed(0)}%)` : `${ramPct.toFixed(0)}%`;
    const ramBar = document.getElementById('hw-ram-bar');
    ramBar.style.width = `${Math.min(100, Math.max(0, ramPct))}%`;
    ramBar.className = `meter-fill ${ramPct >= 85 ? 'meter-rose' : ramPct >= 70 ? 'meter-amber' : 'meter-emerald'}`;

    document.getElementById('hw-disk-text').textContent =
      sh.disk_c_total_gb ? `${sh.disk_c_free_gb} GB free / ${sh.disk_c_total_gb} GB` : '—';
    const tempEl = document.getElementById('hw-temp-text');
    if (sh.cpu_temp_c !== null && sh.cpu_temp_c !== undefined) {
      const tc = Number(sh.cpu_temp_c);
      let label = 'Cool · Safe';
      let cls = 'temp-cool';
      if (tc >= 90) {
        label = 'Critical · Overheating';
        cls = 'temp-hot';
      } else if (tc >= 80) {
        label = 'Hot · Warning';
        cls = 'temp-hot';
      } else if (tc >= 65) {
        label = 'Warm · Watch';
        cls = 'temp-warm';
      } else if (tc >= 45) {
        label = 'Normal';
        cls = 'temp-cool';
      }
      tempEl.textContent = `${tc.toFixed(1)} °C (${label})`;
      tempEl.className = cls;
    } else {
      tempEl.textContent = 'N/A';
      tempEl.className = '';
    }

    document.getElementById('hw-wifi').textContent =
      sh.wifi_ssid ? `${sh.wifi_ssid}${sh.wifi_signal_pct !== null ? ` (${sh.wifi_signal_pct}%)` : ''}` : 'N/A';
    const latEl = document.getElementById('hw-latency');
    if (sh.net_latency_ms !== null && sh.net_latency_ms !== undefined) {
      const ms = Number(sh.net_latency_ms);
      let latLabel = 'Good';
      let latCls = 'temp-cool';
      if (ms > 180) {
        latLabel = 'High · ISP/Wi-Fi congestion';
        latCls = 'temp-hot';
      } else if (ms >= 80) {
        latLabel = 'Fair · Slight jitter';
        latCls = 'temp-warm';
      }
      latEl.textContent = `${ms} ms (${latLabel})`;
      latEl.className = latCls;
    } else {
      latEl.textContent = '—';
      latEl.className = '';
    }
    document.getElementById('hw-win-uptime').textContent =
      sh.windows_uptime_sec ? fmtDuration(sh.windows_uptime_sec) : '—';
    document.getElementById('hw-sentinel-uptime').textContent =
      sh.sentinel_uptime_sec ? fmtDuration(sh.sentinel_uptime_sec) : '—';
    document.getElementById('hw-mt5-proc').textContent =
      sh.mt5_process_running
        ? `Running (PID ${sh.mt5_pid} · ${sh.mt5_ram_mb ?? '—'} MB)`
        : 'Stopped';

    // 4. Laptop State Time Breakdown (Pure Time Only)
    document.getElementById('breakdown-month-pill').textContent = month.month_key || 'Current Month';
    document.getElementById('bd-today-active').textContent = fmtDuration(today.active_sec || 0);
    document.getElementById('bd-today-trying').textContent = fmtDuration(today.trying_active_sec || 0);
    document.getElementById('bd-today-night').textContent = fmtDuration(today.night_sleep_sec || 0);
    document.getElementById('bd-today-powercut').textContent = fmtDuration(today.power_cut_sleep_sec || 0);
    document.getElementById('bd-today-gap').textContent = fmtDuration(today.offline_gap_sec || 0);

    document.getElementById('bd-month-active').textContent = fmtDuration(month.active_sec || 0);
    document.getElementById('bd-month-trying').textContent = fmtDuration(month.trying_active_sec || 0);
    document.getElementById('bd-month-night').textContent = fmtDuration(month.night_sleep_sec || 0);
    document.getElementById('bd-month-powercut').textContent = fmtDuration(month.power_cut_sleep_sec || 0);
    document.getElementById('bd-month-gap').textContent = fmtDuration(month.offline_gap_sec || 0);

    // 5. Minimal MT5 Connection Card ONLY (zero balance/equity/trading controls)
    const mc = s.mt5_connection || {};
    const mt5Pill = document.getElementById('mt5-conn-pill');
    if (mc.connected) {
      mt5Pill.className = 'pill pill-emerald real-content';
      mt5Pill.textContent = 'Connected';
    } else {
      mt5Pill.className = 'pill pill-rose real-content';
      mt5Pill.textContent = 'Disconnected';
    }
    document.getElementById('mt5-login').textContent = mc.login_masked || '—';
    document.getElementById('mt5-server').textContent = mc.server || '—';

    const typePill = document.getElementById('mt5-type-pill');
    if (mc.is_cent === true) {
      typePill.className = 'pill pill-amber';
      typePill.textContent = `Cent · USC (${mc.symbol_suffix || 'c'})`;
    } else if (mc.is_cent === false) {
      typePill.className = 'pill pill-emerald';
      typePill.textContent = `Standard · USD (${mc.symbol_suffix || 'm'})`;
    } else {
      typePill.className = 'pill pill-neutral';
      typePill.textContent = '—';
    }

    const balEl = document.getElementById('mt5-balance');
    if (mc.connected && mc.balance !== null && mc.balance !== undefined) {
      const balRaw = Number(mc.balance);
      const balUsd = Number(mc.balance_usd ?? (mc.is_cent ? balRaw / 100 : balRaw));
      const usdStr = `$${balUsd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
      if (mc.is_cent === true) {
        const uscStr = Math.round(balRaw).toLocaleString('en-US');
        balEl.textContent = `${uscStr} ${mc.currency || 'USC'} (${usdStr})`;
      } else {
        balEl.textContent = usdStr;
      }
    } else {
      balEl.textContent = '—';
    }

    // 6. Current Month State Log (with Cause / Reason)
    const eventsTbody = document.getElementById('state-events-tbody');
    const events = s.recent_state_events || [];
    if (events.length === 0) {
      eventsTbody.innerHTML = '<tr><td colspan="5" class="empty-cell">No state transitions recorded yet</td></tr>';
    } else {
      eventsTbody.innerHTML = events
        .map((ev) => {
          const meta = stateLabel(ev.state_type);
          const cause = ev.reason || meta.text;
          return `
            <tr>
              <td><span class="pill ${meta.cls}">${esc(meta.text)}</span></td>
              <td>${esc(cause)}</td>
              <td>${esc(fmtBdtTime(ev.start_unix))}</td>
              <td>${esc(fmtBdtTime(ev.end_unix))}</td>
              <td><strong>${esc(fmtDuration(ev.duration_sec))}</strong></td>
            </tr>`;
        })
        .join('');
    }

    // 7. Static Monthly Archives (Pure Time Only)
    const archBox = document.getElementById('monthly-archives-container');
    const archives = s.monthly_archives || [];
    if (archives.length === 0) {
      archBox.innerHTML =
        '<div class="empty-banner">Current month active — first static archive locks at month end.</div>';
    } else {
      archBox.innerHTML = `
        <div class="table-wrap">
          <table class="noc-table">
            <thead>
              <tr>
                <th>Month</th>
                <th>Active</th>
                <th>Night Sleep</th>
                <th>Power-Cut</th>
                <th>Offline Gap</th>
                <th>Cuts</th>
                <th>Energy (kWh)</th>
                <th>Bill (৳)</th>
              </tr>
            </thead>
            <tbody>
              ${archives
                .map(
                  (a) => `
                  <tr>
                    <td><strong>${esc(a.month_key)}</strong></td>
                    <td>${esc(fmtDuration(a.active_sec))}</td>
                    <td>${esc(fmtDuration(a.night_sleep_sec))}</td>
                    <td>${esc(fmtDuration(a.power_cut_sleep_sec))}</td>
                    <td>${esc(fmtDuration(a.offline_gap_sec))}</td>
                    <td>${esc(a.power_cut_count)}</td>
                    <td>${Number(a.total_kwh || 0).toFixed(3)} kWh</td>
                    <td><strong>৳${Number(a.total_cost_bdt || 0).toFixed(2)}</strong></td>
                  </tr>`
                )
                .join('')}
            </tbody>
          </table>
        </div>`;
    }
  }

  // ---------- Polling ----------
  async function pollStatus() {
    try {
      const res = await api('/vps/status');
      if (res && res.success && res.data) {
        state.vps = res.data;
        if (res.data.server_time_unix) {
          state.serverOffsetSec = Number(res.data.server_time_unix) - Math.floor(Date.now() / 1000);
        }
        renderDashboard();
      }
    } catch (err) {
      console.error('NOC poll error:', err);
    }
  }

  async function trackCommand(cmdId) {
    for (let i = 0; i < 6; i++) {
      await new Promise((r) => setTimeout(r, 2000));
      try {
        const res = await api(`/vps/command?id=${cmdId}`);
        if (res.success && res.data && res.data.status !== 'PENDING') {
          showToast(res.data.message || `Command #${cmdId} ${res.data.status}`, res.data.status !== 'COMPLETED');
          pollStatus();
          return;
        }
      } catch (_) {
        return;
      }
    }
  }

  // ---------- Risk Models Pillar ----------
  function fmtMoney(val) {
    const num = Number(val);
    if (!Number.isFinite(num)) return '$0.00';
    return `$${num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function fmtIsoToBdt(iso) {
    if (!iso) return '—';
    const ms = Date.parse(iso);
    if (!Number.isFinite(ms)) return iso;
    return `${fmtBdtTime(Math.floor(ms / 1000))} BDT`;
  }

  function updateFourStepPreviews(formEl) {
    const capital = parseFloat(formEl.querySelector('[name="allocated_capital"]')?.value) || 0;
    const target = parseFloat(formEl.querySelector('[name="profit_target"]')?.value) || 0;
    const floor = parseFloat(formEl.querySelector('[name="terminal_floor"]')?.value) || 0;
    const rr = parseFloat(formEl.querySelector('[name="rr_ratio"]')?.value) || 0;
    const maxOpen = parseInt(formEl.querySelector('[name="max_open_trades"]')?.value, 10) || 1;

    const profitBuf = formEl.querySelector('[data-rm-summary="profit-buffer"]');
    const ddBuf = formEl.querySelector('[data-rm-summary="dd-buffer"]');
    const rrSum = formEl.querySelector('[data-rm-summary="rr-ratio"]');
    const maxOpenSum = formEl.querySelector('[data-rm-summary="max-open"]');
    if (profitBuf) profitBuf.textContent = `+${fmtMoney(Math.max(0, target - capital))}`;
    if (ddBuf) ddBuf.textContent = `-${fmtMoney(Math.max(0, capital - floor))}`;
    if (rrSum) rrSum.textContent = `1 : ${rr.toFixed(2).replace(/\.00$/, '')}`;
    if (maxOpenSum) maxOpenSum.textContent = `${maxOpen} trade${maxOpen === 1 ? '' : 's'}`;

    formEl.querySelectorAll('tr[data-tier-row]').forEach((tr) => {
      const riskInput = tr.querySelector('[data-tier-field="risk"]');
      const rewardCell = tr.querySelector('[data-tier-reward]');
      if (!riskInput || !rewardCell) return;
      const riskVal = parseFloat(riskInput.value) || 0;
      rewardCell.textContent = fmtMoney(riskVal * rr);
    });
  }

  function buildFourStepCardHtml(m) {
    const cfg = m.saved_config || m.default_config || {};
    const rr = Number(cfg.rr_ratio ?? 1.5);
    const capital = Number(cfg.allocated_capital ?? 2000);
    const target = Number(cfg.profit_target ?? 2200);
    const floor = Number(cfg.terminal_floor ?? 1800);
    const maxOpen = parseInt(cfg.max_open_trades ?? 1, 10);
    const profitTiers = Array.isArray(cfg.profit_tiers) ? cfg.profit_tiers : [];
    const ddTiers = Array.isArray(cfg.dd_tiers) ? cfg.dd_tiers : [];

    const profitRows = profitTiers
      .map((t, idx) => {
        const step = Number(t.step ?? idx + 1);
        const risk = Number(t.risk ?? 0);
        return `
          <tr data-tier-row="profit" data-tier-idx="${idx}" data-tier-step="${step}">
            <td><span class="rm-step-badge">${esc(step)}</span></td>
            <td><input type="number" step="0.01" class="rm-table-input" data-tier-field="min" value="${esc(t.min)}" required /></td>
            <td><input type="number" step="0.01" class="rm-table-input" data-tier-field="max" value="${esc(t.max)}" required /></td>
            <td><input type="number" step="0.01" class="rm-table-input" data-tier-field="cushion" value="${esc(t.cushion)}" required /></td>
            <td><input type="number" step="0.01" min="0.01" class="rm-table-input" data-tier-field="risk" value="${esc(risk)}" required /></td>
            <td class="rm-reward-cell" data-tier-reward>${esc(fmtMoney(risk * rr))}</td>
          </tr>`;
      })
      .join('');

    const ddRows = ddTiers
      .map((t, idx) => {
        const step = Number(t.step ?? idx + 1);
        const risk = Number(t.risk ?? 0);
        return `
          <tr data-tier-row="dd" data-tier-idx="${idx}" data-tier-step="${step}">
            <td><span class="rm-step-badge">${esc(step)}</span></td>
            <td><input type="number" step="0.01" class="rm-table-input" data-tier-field="max" value="${esc(t.max)}" required /></td>
            <td><input type="number" step="0.01" class="rm-table-input" data-tier-field="min" value="${esc(t.min)}" required /></td>
            <td><input type="number" step="0.01" class="rm-table-input" data-tier-field="cushion" value="${esc(t.cushion)}" required /></td>
            <td><input type="number" step="0.01" min="0.01" class="rm-table-input" data-tier-field="risk" value="${esc(risk)}" required /></td>
            <td class="rm-reward-cell" data-tier-reward>${esc(fmtMoney(risk * rr))}</td>
          </tr>`;
      })
      .join('');

    const statusBadge = m.has_custom_config
      ? '<span class="pill pill-indigo">Custom Saved</span>'
      : '<span class="pill pill-emerald">Default Spec</span>';

    return `
      <section class="card" data-rm-card="${esc(m.model_id)}">
        <div class="rm-card-header">
          <div>
            <div class="rm-title-row">
              <h3 class="rm-model-title">${esc(m.display_name)}</h3>
              <span class="rm-code-tag">${esc(m.model_id)}</span>
              ${statusBadge}
            </div>
            <p class="rm-model-desc">${esc(m.description || '')}</p>
          </div>
          <span class="pill pill-neutral">Auto-Synced</span>
        </div>

        <form class="rm-form" data-rm-form="${esc(m.model_id)}">
          <div class="rm-summary-strip">
            <div class="rm-summary-chip"><span>Profit Target Buffer</span><strong data-rm-summary="profit-buffer">+${esc(fmtMoney(Math.max(0, target - capital)))}</strong></div>
            <div class="rm-summary-chip"><span>Terminal DD Buffer</span><strong data-rm-summary="dd-buffer">-${esc(fmtMoney(Math.max(0, capital - floor)))}</strong></div>
            <div class="rm-summary-chip"><span>Active R:R</span><strong data-rm-summary="rr-ratio">1 : ${esc(rr)}</strong></div>
            <div class="rm-summary-chip"><span>Max Open Trades</span><strong data-rm-summary="max-open">${esc(maxOpen)} trade${maxOpen === 1 ? '' : 's'}</strong></div>
          </div>

          <div class="rm-core-grid">
            <div class="rm-field">
              <label>Allocated Capital ($)</label>
              <input type="number" name="allocated_capital" step="10" min="1" value="${esc(capital)}" required />
              <small>Isolated base balance</small>
            </div>
            <div class="rm-field">
              <label>Profit Target ($)</label>
              <input type="number" name="profit_target" step="10" min="1" value="${esc(target)}" required />
              <small>Cycle halt &amp; rollover target</small>
            </div>
            <div class="rm-field">
              <label>Terminal Floor ($)</label>
              <input type="number" name="terminal_floor" step="10" min="0" value="${esc(floor)}" required />
              <small>Hard protection floor</small>
            </div>
            <div class="rm-field">
              <label>Risk-to-Reward (1:X)</label>
              <input type="number" name="rr_ratio" step="0.1" min="0.1" value="${esc(rr)}" required />
              <small>Reward multiplier per 1R</small>
            </div>
            <div class="rm-field">
              <label>Max Open Trades</label>
              <input type="number" name="max_open_trades" step="1" min="1" value="${esc(maxOpen)}" required />
              <small>Simultaneous limit</small>
            </div>
          </div>

          <div class="rm-ladder-grid">
            <div class="rm-ladder-box">
              <div class="rm-ladder-head">
                <div class="rm-ladder-title"><span class="dot dot-emerald"></span>4-Step Profit Scaling Ladder</div>
                <span class="pill pill-emerald">min &le; bal &lt; max</span>
              </div>
              <div class="table-wrap">
                <table class="rm-ladder-table">
                  <thead>
                    <tr>
                      <th>Step</th>
                      <th>Min ($)</th>
                      <th>Max ($)</th>
                      <th>Cushion ($)</th>
                      <th>Risk ($)</th>
                      <th>Target Reward</th>
                    </tr>
                  </thead>
                  <tbody>${profitRows}</tbody>
                </table>
              </div>
            </div>

            <div class="rm-ladder-box">
              <div class="rm-ladder-head">
                <div class="rm-ladder-title"><span class="dot dot-amber"></span>4-Step Drawdown Defense Ladder</div>
                <span class="pill pill-amber">min &lt; bal &le; max</span>
              </div>
              <div class="table-wrap">
                <table class="rm-ladder-table">
                  <thead>
                    <tr>
                      <th>Step</th>
                      <th>Max ($)</th>
                      <th>Min ($)</th>
                      <th>Cushion ($)</th>
                      <th>Risk ($)</th>
                      <th>Target Reward</th>
                    </tr>
                  </thead>
                  <tbody>${ddRows}</tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="rm-actions-bar">
            <span class="rm-updated-note">Last updated: ${esc(fmtIsoToBdt(m.updated_at))}</span>
            <div class="rm-actions-btns">
              <button type="button" class="btn btn-outline" data-rm-reset="${esc(m.model_id)}">Reset to Defaults</button>
              <button type="submit" class="btn btn-primary" data-rm-save="${esc(m.model_id)}">Save Settings</button>
            </div>
          </div>
        </form>
      </section>`;
  }

  function buildGenericModelCardHtml(m) {
    const cfg = m.saved_config || m.default_config || {};
    const statusBadge = m.has_custom_config
      ? '<span class="pill pill-indigo">Custom Saved</span>'
      : '<span class="pill pill-emerald">Default Spec</span>';
    return `
      <section class="card" data-rm-card="${esc(m.model_id)}">
        <div class="rm-card-header">
          <div>
            <div class="rm-title-row">
              <h3 class="rm-model-title">${esc(m.display_name)}</h3>
              <span class="rm-code-tag">${esc(m.model_id)}</span>
              ${statusBadge}
            </div>
            <p class="rm-model-desc">${esc(m.description || '')}</p>
          </div>
          <span class="pill pill-neutral">Auto-Synced</span>
        </div>
        <form class="rm-form" data-rm-generic-form="${esc(m.model_id)}">
          <label class="field" style="margin-bottom:14px;">
            <span>Model Configuration (JSON)</span>
            <textarea name="config_json" rows="8" style="font-family:monospace;padding:10px;border-radius:8px;border:1px solid var(--border-strong);">${esc(JSON.stringify(cfg, null, 2))}</textarea>
          </label>
          <div class="rm-actions-bar">
            <span class="rm-updated-note">Last updated: ${esc(fmtIsoToBdt(m.updated_at))}</span>
            <div class="rm-actions-btns">
              <button type="button" class="btn btn-outline" data-rm-reset="${esc(m.model_id)}">Reset to Defaults</button>
              <button type="submit" class="btn btn-primary">Save Settings</button>
            </div>
          </div>
        </form>
      </section>`;
  }

  function renderRiskModels() {
    const listEl = document.getElementById('risk-models-list');
    const countPill = document.getElementById('rm-count-pill');
    const models = state.riskModels || [];

    countPill.textContent = `${models.length} Model${models.length === 1 ? '' : 's'} Synced`;
    countPill.className = models.length > 0 ? 'pill pill-emerald' : 'pill pill-amber';

    if (models.length === 0) {
      listEl.innerHTML = `
        <section class="card">
          <div class="empty-banner">
            No risk models synced yet. Waiting for Laptop VPS heartbeat from <code>quant/risk_management_model/</code>.
          </div>
        </section>`;
      return;
    }

    listEl.innerHTML = models
      .map((m) => (m.model_id === 'four_step_dynamic_risk_model' ? buildFourStepCardHtml(m) : buildGenericModelCardHtml(m)))
      .join('');

    listEl.querySelectorAll('form[data-rm-form="four_step_dynamic_risk_model"]').forEach((formEl) => {
      updateFourStepPreviews(formEl);
      formEl.addEventListener('input', () => updateFourStepPreviews(formEl));
    });
  }

  function collectFourStepConfig(formEl) {
    const readTierRows = (type) =>
      Array.from(formEl.querySelectorAll(`tr[data-tier-row="${type}"]`)).map((tr) => ({
        step: parseInt(tr.dataset.tierStep, 10),
        min: parseFloat(tr.querySelector('[data-tier-field="min"]').value),
        max: parseFloat(tr.querySelector('[data-tier-field="max"]').value),
        cushion: parseFloat(tr.querySelector('[data-tier-field="cushion"]').value),
        risk: parseFloat(tr.querySelector('[data-tier-field="risk"]').value),
      }));

    return {
      allocated_capital: parseFloat(formEl.querySelector('[name="allocated_capital"]').value),
      profit_target: parseFloat(formEl.querySelector('[name="profit_target"]').value),
      terminal_floor: parseFloat(formEl.querySelector('[name="terminal_floor"]').value),
      rr_ratio: parseFloat(formEl.querySelector('[name="rr_ratio"]').value),
      max_open_trades: parseInt(formEl.querySelector('[name="max_open_trades"]').value, 10),
      profit_tiers: readTierRows('profit'),
      dd_tiers: readTierRows('dd'),
    };
  }

  async function loadRiskModels() {
    const loader = document.getElementById('risk-models-loading');
    const listEl = document.getElementById('risk-models-list');
    loader.classList.remove('hidden');
    if (!state.riskModelsLoaded) {
      listEl.classList.add('hidden');
    }
    try {
      const res = await api('/risk-models');
      state.riskModels = Array.isArray(res.data) ? res.data : [];
      state.riskModelsLoaded = true;
      renderRiskModels();
    } catch (err) {
      showToast(err.message || 'Failed to load risk models', true);
      listEl.innerHTML = `<section class="card"><div class="empty-banner">${esc(err.message)}</div></section>`;
    } finally {
      loader.classList.add('hidden');
      listEl.classList.remove('hidden');
    }
  }

  // ---------- Position Sizers, Strategies & Daily Drawdown Pillars ----------
  function fmtBdtHour(hourVal) {
    const h = ((parseInt(hourVal, 10) || 0) % 24 + 24) % 24;
    const ampm = h >= 12 ? 'PM' : 'AM';
    const h12 = h % 12 === 0 ? 12 : h % 12;
    return `${String(h12).padStart(2, '0')}:00 ${ampm} BDT`;
  }

  function updatePositionSizerPreview(formEl) {
    const tol = Math.max(0, parseFloat(formEl.querySelector('[name="risk_tolerance"]')?.value) || 0);
    const bandEl = formEl.querySelector('[data-ps-summary="band"]');
    const ex15El = formEl.querySelector('[data-ps-summary="ex15"]');
    const ex100El = formEl.querySelector('[data-ps-summary="ex100"]');
    if (bandEl) bandEl.textContent = `[Target - ${fmtMoney(tol)}, Target]`;
    if (ex15El) ex15El.textContent = `${fmtMoney(Math.max(0, 15 - tol))} – $15.00`;
    if (ex100El) ex100El.textContent = `${fmtMoney(Math.max(0, 100 - tol))} – $100.00`;
  }

  function buildPositionSizerCardHtml(m) {
    const cfg = m.saved_config || m.default_config || {};
    const statusBadge = m.has_custom_config
      ? '<span class="pill pill-indigo">Custom Saved</span>'
      : '<span class="pill pill-emerald">Default Spec</span>';

    if (m.model_id !== 'universal_position_sizer') {
      return `
        <section class="card" data-ps-card="${esc(m.model_id)}">
          <div class="rm-card-header">
            <div>
              <div class="rm-title-row">
                <h3 class="rm-model-title">${esc(m.display_name)}</h3>
                <span class="rm-code-tag">${esc(m.model_id)}</span>
                ${statusBadge}
              </div>
              <p class="rm-model-desc">${esc(m.description || '')}</p>
            </div>
            <span class="pill pill-neutral">Auto-Synced</span>
          </div>
          <form class="ps-form" data-ps-generic-form="${esc(m.model_id)}">
            <label class="field" style="margin-bottom:14px;">
              <span>Configuration (JSON)</span>
              <textarea name="config_json" rows="6" style="font-family:monospace;padding:10px;border-radius:8px;border:1px solid var(--border-strong);">${esc(JSON.stringify(cfg, null, 2))}</textarea>
            </label>
            <div class="rm-actions-bar">
              <span class="rm-updated-note">Last updated: ${esc(fmtIsoToBdt(m.updated_at))}</span>
              <div class="rm-actions-btns">
                <button type="button" class="btn btn-outline" data-ps-reset="${esc(m.model_id)}">Reset to Defaults</button>
                <button type="submit" class="btn btn-primary">Save Settings</button>
              </div>
            </div>
          </form>
        </section>`;
    }

    const tol = Number(cfg.risk_tolerance ?? 2.0);
    return `
      <section class="card" data-ps-card="${esc(m.model_id)}">
        <div class="rm-card-header">
          <div>
            <div class="rm-title-row">
              <h3 class="rm-model-title">${esc(m.display_name)}</h3>
              <span class="rm-code-tag">${esc(m.model_id)}</span>
              ${statusBadge}
            </div>
            <p class="rm-model-desc">${esc(m.description || '')}</p>
          </div>
          <span class="pill pill-emerald">Highest Lot &le; Target</span>
        </div>
        <form class="ps-form" data-ps-form="${esc(m.model_id)}">
          <div class="rm-summary-strip">
            <div class="rm-summary-chip"><span>Allowed Band</span><strong data-ps-summary="band">[Target - ${esc(fmtMoney(tol))}, Target]</strong></div>
            <div class="rm-summary-chip"><span>$15 Target Example</span><strong data-ps-summary="ex15">${esc(fmtMoney(Math.max(0, 15 - tol)))} – $15.00</strong></div>
            <div class="rm-summary-chip"><span>$100 Target Example</span><strong data-ps-summary="ex100">${esc(fmtMoney(Math.max(0, 100 - tol)))} – $100.00</strong></div>
            <div class="rm-summary-chip"><span>Unmatched Alert</span><strong>RISK_RANGE_NOT_MATCHED</strong></div>
          </div>
          <div class="rm-core-grid-2">
            <div class="rm-field">
              <label>Risk Tolerance ($)</label>
              <input type="number" name="risk_tolerance" step="0.5" min="0" value="${esc(tol)}" required />
              <small>Enforces [max(0, target_risk - tolerance), target_risk] and always picks highest valid MT5 lot &le; target</small>
            </div>
          </div>
          <div class="rm-actions-bar">
            <span class="rm-updated-note">Last updated: ${esc(fmtIsoToBdt(m.updated_at))}</span>
            <div class="rm-actions-btns">
              <button type="button" class="btn btn-outline" data-ps-reset="${esc(m.model_id)}">Reset to Defaults</button>
              <button type="submit" class="btn btn-primary">Save Settings</button>
            </div>
          </div>
        </form>
      </section>`;
  }

  function renderPositionSizers() {
    const listEl = document.getElementById('position-sizers-list');
    const countPill = document.getElementById('ps-count-pill');
    const models = state.positionSizers || [];
    countPill.textContent = `${models.length} Sizer${models.length === 1 ? '' : 's'} Synced`;
    countPill.className = models.length > 0 ? 'pill pill-emerald' : 'pill pill-amber';

    if (models.length === 0) {
      listEl.innerHTML = `<section class="card"><div class="empty-banner">No position sizers synced yet from <code>quant/position_sizing/</code>.</div></section>`;
      return;
    }
    listEl.innerHTML = models.map((m) => buildPositionSizerCardHtml(m)).join('');
    listEl.querySelectorAll('form[data-ps-form="universal_position_sizer"]').forEach((formEl) => {
      updatePositionSizerPreview(formEl);
      formEl.addEventListener('input', () => updatePositionSizerPreview(formEl));
    });
  }

  async function loadPositionSizers() {
    const loader = document.getElementById('position-sizers-loading');
    const listEl = document.getElementById('position-sizers-list');
    loader.classList.remove('hidden');
    if (!state.positionSizersLoaded) listEl.classList.add('hidden');
    try {
      const res = await api('/position-sizers');
      state.positionSizers = Array.isArray(res.data) ? res.data : [];
      state.positionSizersLoaded = true;
      renderPositionSizers();
    } catch (err) {
      showToast(err.message || 'Failed to load position sizers', true);
      listEl.innerHTML = `<section class="card"><div class="empty-banner">${esc(err.message)}</div></section>`;
    } finally {
      loader.classList.add('hidden');
      listEl.classList.remove('hidden');
    }
  }

  function updateStrategyPreview(formEl) {
    const fast = parseInt(formEl.querySelector('[name="fast_ema"]')?.value, 10) || 20;
    const slow = parseInt(formEl.querySelector('[name="slow_ema"]')?.value, 10) || 50;
    const atrP = parseInt(formEl.querySelector('[name="atr_period"]')?.value, 10) || 14;
    const atrM = parseFloat(formEl.querySelector('[name="atr_sl_multiplier"]')?.value) || 1.5;
    const rr = parseFloat(formEl.querySelector('[name="rr_ratio"]')?.value) || 1.5;
    const spread = parseFloat(formEl.querySelector('[name="max_spread_to_sl_pct"]')?.value) || 0.15;

    const emaEl = formEl.querySelector('[data-strat-summary="ema"]');
    const atrEl = formEl.querySelector('[data-strat-summary="atr"]');
    const rrEl = formEl.querySelector('[data-strat-summary="rr"]');
    const spEl = formEl.querySelector('[data-strat-summary="spread"]');
    if (emaEl) emaEl.textContent = `EMA ${fast} / ${slow}`;
    if (atrEl) atrEl.textContent = `${atrM.toFixed(2).replace(/\.00$/, '')}x ATR(${atrP})`;
    if (rrEl) rrEl.textContent = `1 : ${rr.toFixed(2).replace(/\.00$/, '')}`;
    if (spEl) spEl.textContent = `${(spread * 100).toFixed(1)}% of SL`;
  }

  function buildStrategyCardHtml(m) {
    const cfg = m.saved_config || m.default_config || {};
    const statusBadge = m.has_custom_config
      ? '<span class="pill pill-indigo">Custom Saved</span>'
      : '<span class="pill pill-emerald">Default Spec</span>';

    if (m.model_id !== 'ema_trend_pullback_atr') {
      return `
        <section class="card" data-strat-card="${esc(m.model_id)}">
          <div class="rm-card-header">
            <div>
              <div class="rm-title-row">
                <h3 class="rm-model-title">${esc(m.display_name)}</h3>
                <span class="rm-code-tag">${esc(m.model_id)}</span>
                ${statusBadge}
              </div>
              <p class="rm-model-desc">${esc(m.description || '')}</p>
            </div>
            <span class="pill pill-neutral">Auto-Synced</span>
          </div>
          <form class="strat-form" data-strat-generic-form="${esc(m.model_id)}">
            <label class="field" style="margin-bottom:14px;">
              <span>Strategy Configuration (JSON)</span>
              <textarea name="config_json" rows="7" style="font-family:monospace;padding:10px;border-radius:8px;border:1px solid var(--border-strong);">${esc(JSON.stringify(cfg, null, 2))}</textarea>
            </label>
            <div class="rm-actions-bar">
              <span class="rm-updated-note">Last updated: ${esc(fmtIsoToBdt(m.updated_at))}</span>
              <div class="rm-actions-btns">
                <button type="button" class="btn btn-outline" data-strat-reset="${esc(m.model_id)}">Reset to Defaults</button>
                <button type="submit" class="btn btn-primary">Save Settings</button>
              </div>
            </div>
          </form>
        </section>`;
    }

    const fast = parseInt(cfg.fast_ema ?? 20, 10);
    const slow = parseInt(cfg.slow_ema ?? 50, 10);
    const atrP = parseInt(cfg.atr_period ?? 14, 10);
    const atrM = Number(cfg.atr_sl_multiplier ?? 1.5);
    const rr = Number(cfg.rr_ratio ?? 1.5);
    const spread = Number(cfg.max_spread_to_sl_pct ?? 0.15);

    return `
      <section class="card" data-strat-card="${esc(m.model_id)}">
        <div class="rm-card-header">
          <div>
            <div class="rm-title-row">
              <h3 class="rm-model-title">${esc(m.display_name)}</h3>
              <span class="rm-code-tag">${esc(m.model_id)}</span>
              ${statusBadge}
            </div>
            <p class="rm-model-desc">${esc(m.description || '')}</p>
          </div>
          <span class="pill pill-emerald">Closed Candle · Zero Repaint</span>
        </div>

        <form class="strat-form" data-strat-form="${esc(m.model_id)}">
          <div class="rm-summary-strip">
            <div class="rm-summary-chip"><span>Trend Filter</span><strong data-strat-summary="ema">EMA ${esc(fast)} / ${esc(slow)}</strong></div>
            <div class="rm-summary-chip"><span>Stop-Loss</span><strong data-strat-summary="atr">${esc(atrM)}x ATR(${esc(atrP)})</strong></div>
            <div class="rm-summary-chip"><span>Risk-to-Reward</span><strong data-strat-summary="rr">1 : ${esc(rr)}</strong></div>
            <div class="rm-summary-chip"><span>Spread Guard</span><strong data-strat-summary="spread">${esc((spread * 100).toFixed(1))}% of SL</strong></div>
          </div>

          <div class="rm-core-grid-3">
            <div class="rm-field">
              <label>Fast EMA Period</label>
              <input type="number" name="fast_ema" step="1" min="2" value="${esc(fast)}" required />
              <small>Pullback &amp; fast trend EMA</small>
            </div>
            <div class="rm-field">
              <label>Slow EMA Period</label>
              <input type="number" name="slow_ema" step="1" min="5" value="${esc(slow)}" required />
              <small>Primary trend direction EMA</small>
            </div>
            <div class="rm-field">
              <label>ATR Period</label>
              <input type="number" name="atr_period" step="1" min="2" value="${esc(atrP)}" required />
              <small>Wilder ATR volatility window</small>
            </div>
            <div class="rm-field">
              <label>ATR SL Multiplier</label>
              <input type="number" name="atr_sl_multiplier" step="0.1" min="0.1" value="${esc(atrM)}" required />
              <small>SL distance = multiplier &times; ATR</small>
            </div>
            <div class="rm-field">
              <label>Risk-to-Reward (1:X)</label>
              <input type="number" name="rr_ratio" step="0.1" min="0.1" value="${esc(rr)}" required />
              <small>Take-Profit multiplier per 1R</small>
            </div>
            <div class="rm-field">
              <label>Max Spread / SL Ratio</label>
              <input type="number" name="max_spread_to_sl_pct" step="0.01" min="0.01" max="1" value="${esc(spread)}" required />
              <small>Skip entry if spread/SL exceeds limit (0.15 = 15%)</small>
            </div>
          </div>

          <div class="rm-actions-bar">
            <span class="rm-updated-note">Last updated: ${esc(fmtIsoToBdt(m.updated_at))}</span>
            <div class="rm-actions-btns">
              <button type="button" class="btn btn-outline" data-strat-reset="${esc(m.model_id)}">Reset to Defaults</button>
              <button type="submit" class="btn btn-primary">Save Settings</button>
            </div>
          </div>
        </form>
      </section>`;
  }

  function renderStrategies() {
    const listEl = document.getElementById('strategies-list');
    const countPill = document.getElementById('strat-count-pill');
    const models = state.strategies || [];
    countPill.textContent = `${models.length} Strateg${models.length === 1 ? 'y' : 'ies'} Synced`;
    countPill.className = models.length > 0 ? 'pill pill-emerald' : 'pill pill-amber';

    if (models.length === 0) {
      listEl.innerHTML = `<section class="card"><div class="empty-banner">No strategies synced yet. Waiting for Laptop VPS heartbeat from <code>quant/strategies/</code>.</div></section>`;
      return;
    }
    listEl.innerHTML = models.map((m) => buildStrategyCardHtml(m)).join('');
    listEl.querySelectorAll('form[data-strat-form="ema_trend_pullback_atr"]').forEach((formEl) => {
      updateStrategyPreview(formEl);
      formEl.addEventListener('input', () => updateStrategyPreview(formEl));
    });
  }

  async function loadStrategies() {
    const loader = document.getElementById('strategies-loading');
    const listEl = document.getElementById('strategies-list');
    loader.classList.remove('hidden');
    if (!state.strategiesLoaded) listEl.classList.add('hidden');
    try {
      const res = await api('/strategies');
      state.strategies = Array.isArray(res.data) ? res.data : [];
      state.strategiesLoaded = true;
      renderStrategies();
    } catch (err) {
      showToast(err.message || 'Failed to load strategies', true);
      listEl.innerHTML = `<section class="card"><div class="empty-banner">${esc(err.message)}</div></section>`;
    } finally {
      loader.classList.add('hidden');
      listEl.classList.remove('hidden');
    }
  }

  function updateDailyDrawdownPreview(formEl) {
    const hr = parseInt(formEl.querySelector('[name="reset_hour_bdt"]')?.value, 10) || 0;
    const maxT = parseInt(formEl.querySelector('[name="max_trades_daily"]')?.value, 10) || 6;
    const maxL = parseInt(formEl.querySelector('[name="max_daily_losses"]')?.value, 10) || 4;
    const minT = parseInt(formEl.querySelector('[name="min_trades_for_win_rate"]')?.value, 10) || 5;
    const minWr = parseFloat(formEl.querySelector('[name="min_win_rate_pct"]')?.value) || 40;

    const resetEl = formEl.querySelector('[data-dd-summary="reset"]');
    const tradesEl = formEl.querySelector('[data-dd-summary="trades"]');
    const lossesEl = formEl.querySelector('[data-dd-summary="losses"]');
    const wrEl = formEl.querySelector('[data-dd-summary="wr"]');
    if (resetEl) resetEl.textContent = fmtBdtHour(hr);
    if (tradesEl) tradesEl.textContent = `${maxT} trades / day`;
    if (lossesEl) lossesEl.textContent = `${maxL} losses -> Pause`;
    if (wrEl) wrEl.textContent = `< ${minWr.toFixed(1).replace(/\.0$/, '')}% after ${minT} trades`;
  }

  function buildDailyDrawdownCardHtml(m) {
    const cfg = m.saved_config || m.default_config || {};
    const statusBadge = m.has_custom_config
      ? '<span class="pill pill-indigo">Custom Saved</span>'
      : '<span class="pill pill-emerald">Default Spec</span>';

    if (m.model_id !== 'daily_trade_safeguard') {
      return `
        <section class="card" data-dd-card="${esc(m.model_id)}">
          <div class="rm-card-header">
            <div>
              <div class="rm-title-row">
                <h3 class="rm-model-title">${esc(m.display_name)}</h3>
                <span class="rm-code-tag">${esc(m.model_id)}</span>
                ${statusBadge}
              </div>
              <p class="rm-model-desc">${esc(m.description || '')}</p>
            </div>
            <span class="pill pill-neutral">Auto-Synced</span>
          </div>
          <form class="dd-form" data-dd-generic-form="${esc(m.model_id)}">
            <label class="field" style="margin-bottom:14px;">
              <span>Guard Configuration (JSON)</span>
              <textarea name="config_json" rows="7" style="font-family:monospace;padding:10px;border-radius:8px;border:1px solid var(--border-strong);">${esc(JSON.stringify(cfg, null, 2))}</textarea>
            </label>
            <div class="rm-actions-bar">
              <span class="rm-updated-note">Last updated: ${esc(fmtIsoToBdt(m.updated_at))}</span>
              <div class="rm-actions-btns">
                <button type="button" class="btn btn-outline" data-dd-reset="${esc(m.model_id)}">Reset to Defaults</button>
                <button type="submit" class="btn btn-primary">Save Settings</button>
              </div>
            </div>
          </form>
        </section>`;
    }

    const hr = parseInt(cfg.reset_hour_bdt ?? 3, 10);
    const maxT = parseInt(cfg.max_trades_daily ?? 6, 10);
    const maxL = parseInt(cfg.max_daily_losses ?? 4, 10);
    const minT = parseInt(cfg.min_trades_for_win_rate ?? 5, 10);
    const minWr = Number(cfg.min_win_rate_pct ?? 40.0);

    return `
      <section class="card" data-dd-card="${esc(m.model_id)}">
        <div class="rm-card-header">
          <div>
            <div class="rm-title-row">
              <h3 class="rm-model-title">${esc(m.display_name)}</h3>
              <span class="rm-code-tag">${esc(m.model_id)}</span>
              ${statusBadge}
            </div>
            <p class="rm-model-desc">${esc(m.description || '')}</p>
          </div>
          <span class="pill pill-amber">Daily Circuit Breaker</span>
        </div>

        <form class="dd-form" data-dd-form="${esc(m.model_id)}">
          <div class="rm-summary-strip">
            <div class="rm-summary-chip"><span>Auto Daily Reset</span><strong data-dd-summary="reset">${esc(fmtBdtHour(hr))}</strong></div>
            <div class="rm-summary-chip"><span>Daily Trade Cap</span><strong data-dd-summary="trades">${esc(maxT)} trades / day</strong></div>
            <div class="rm-summary-chip"><span>Loss Lockout</span><strong data-dd-summary="losses">${esc(maxL)} losses &rarr; Pause</strong></div>
            <div class="rm-summary-chip"><span>Win-Rate Guard</span><strong data-dd-summary="wr">&lt; ${esc(minWr)}% after ${esc(minT)} trades</strong></div>
          </div>

          <div class="rm-core-grid">
            <div class="rm-field">
              <label>Reset Hour (BDT 0-23)</label>
              <input type="number" name="reset_hour_bdt" step="1" min="0" max="23" value="${esc(hr)}" required />
              <small>Default 3 = 03:00 AM BDT</small>
            </div>
            <div class="rm-field">
              <label>Max Trades Daily</label>
              <input type="number" name="max_trades_daily" step="1" min="1" value="${esc(maxT)}" required />
              <small>Daily trade limit per asset</small>
            </div>
            <div class="rm-field">
              <label>Max Daily Losses</label>
              <input type="number" name="max_daily_losses" step="1" min="1" value="${esc(maxL)}" required />
              <small>Pause for day at N losses</small>
            </div>
            <div class="rm-field">
              <label>Min Trades for WR</label>
              <input type="number" name="min_trades_for_win_rate" step="1" min="1" value="${esc(minT)}" required />
              <small>Check WR once N trades close</small>
            </div>
            <div class="rm-field">
              <label>Min Win Rate (%)</label>
              <input type="number" name="min_win_rate_pct" step="1" min="0" max="100" value="${esc(minWr)}" required />
              <small>Pause if WR drops below %</small>
            </div>
          </div>

          <div class="rm-actions-bar">
            <span class="rm-updated-note">Last updated: ${esc(fmtIsoToBdt(m.updated_at))}</span>
            <div class="rm-actions-btns">
              <button type="button" class="btn btn-outline" data-dd-reset="${esc(m.model_id)}">Reset to Defaults</button>
              <button type="submit" class="btn btn-primary">Save Settings</button>
            </div>
          </div>
        </form>
      </section>`;
  }

  function renderDailyDrawdown() {
    const listEl = document.getElementById('daily-drawdown-list');
    const countPill = document.getElementById('dd-count-pill');
    const models = state.dailyDrawdown || [];
    countPill.textContent = `${models.length} Guard${models.length === 1 ? '' : 's'} Synced`;
    countPill.className = models.length > 0 ? 'pill pill-emerald' : 'pill pill-amber';

    if (models.length === 0) {
      listEl.innerHTML = `<section class="card"><div class="empty-banner">No daily drawdown guards synced yet. Waiting for Laptop VPS heartbeat from <code>quant/daily_drawdown/</code>.</div></section>`;
      return;
    }
    listEl.innerHTML = models.map((m) => buildDailyDrawdownCardHtml(m)).join('');
    listEl.querySelectorAll('form[data-dd-form="daily_trade_safeguard"]').forEach((formEl) => {
      updateDailyDrawdownPreview(formEl);
      formEl.addEventListener('input', () => updateDailyDrawdownPreview(formEl));
    });
  }

  async function loadDailyDrawdown() {
    const loader = document.getElementById('daily-drawdown-loading');
    const listEl = document.getElementById('daily-drawdown-list');
    loader.classList.remove('hidden');
    if (!state.dailyDrawdownLoaded) listEl.classList.add('hidden');
    try {
      const res = await api('/daily-drawdown-models');
      state.dailyDrawdown = Array.isArray(res.data) ? res.data : [];
      state.dailyDrawdownLoaded = true;
      renderDailyDrawdown();
    } catch (err) {
      showToast(err.message || 'Failed to load daily drawdown guards', true);
      listEl.innerHTML = `<section class="card"><div class="empty-banner">${esc(err.message)}</div></section>`;
    } finally {
      loader.classList.add('hidden');
      listEl.classList.remove('hidden');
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
            <td>${esc(a.id)}</td>
            <td><strong>${esc(a.username)}</strong></td>
            <td>${esc(a.email || '—')}</td>
            <td>${esc(a.role)}</td>
            <td>${Number(a.is_active) === 1 ? '<span class="pill pill-emerald">Active</span>' : '<span class="pill pill-rose">Disabled</span>'}</td>
            <td><button class="btn btn-danger-soft" data-del-admin="${esc(a.id)}">Delete</button></td>
          </tr>`
        )
        .join('');
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="6" class="empty-cell">${esc(err.message)}</td></tr>`;
    }
  }

  // ---------- Event Wiring ----------
  document.querySelectorAll('[data-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.activeTab = btn.dataset.tab;
      document.querySelectorAll('[data-tab]').forEach((b) => b.classList.toggle('active', b === btn));
      document.getElementById('tab-noc').classList.toggle('hidden', state.activeTab !== 'noc');
      document.getElementById('tab-backtest').classList.toggle('hidden', state.activeTab !== 'backtest');
      document.getElementById('tab-strategies').classList.toggle('hidden', state.activeTab !== 'strategies');
      document.getElementById('tab-risk-models').classList.toggle('hidden', state.activeTab !== 'risk-models');
      document.getElementById('tab-daily-drawdown').classList.toggle('hidden', state.activeTab !== 'daily-drawdown');
      document.getElementById('tab-admins').classList.toggle('hidden', state.activeTab !== 'admins');
      if (state.activeTab === 'backtest' && window.BacktestUI) window.BacktestUI.onOpen();
      if (state.activeTab === 'strategies') loadStrategies();
      if (state.activeTab === 'risk-models') {
        loadRiskModels();
        loadPositionSizers();
      }
      if (state.activeTab === 'daily-drawdown') loadDailyDrawdown();
      if (state.activeTab === 'admins') loadAdmins();
    });
  });

  // Expose minimal shared helpers for modular Backtest UI
  window.QuantShared = {
    api,
    esc,
    showToast,
    fmtMoney,
    fmtBdtTime,
    fmtIsoToBdt,
    fmtBdtHour,
    getLiveBalanceUsd: () => {
      const mc = state.vps && state.vps.mt5_connection;
      if (!mc) return null;
      const val = Number(mc.balance_usd ?? mc.balance);
      return Number.isFinite(val) && val > 0 ? val : null;
    },
  };

  document.getElementById('btn-refresh-risk-models').addEventListener('click', () => loadRiskModels());
  document.getElementById('btn-refresh-position-sizers').addEventListener('click', () => loadPositionSizers());
  document.getElementById('btn-refresh-strategies').addEventListener('click', () => loadStrategies());
  document.getElementById('btn-refresh-daily-drawdown').addEventListener('click', () => loadDailyDrawdown());

  // Position Sizers Save & Reset
  document.getElementById('position-sizers-list').addEventListener('submit', async (e) => {
    const form = e.target.closest('form.ps-form');
    if (!form) return;
    e.preventDefault();
    const modelId = form.dataset.psForm || form.dataset.psGenericForm;
    const submitBtn = form.querySelector('button[type="submit"]');
    let config;
    try {
      if (modelId === 'universal_position_sizer') {
        config = { risk_tolerance: parseFloat(form.querySelector('[name="risk_tolerance"]').value) };
      } else {
        config = JSON.parse(form.querySelector('[name="config_json"]').value);
      }
    } catch (parseErr) {
      showToast(`Invalid configuration: ${parseErr.message}`, true);
      return;
    }
    if (submitBtn) submitBtn.disabled = true;
    try {
      const res = await api('/position-sizers/save', { method: 'POST', body: { model_id: modelId, config } });
      if (res.data) {
        state.positionSizers = state.positionSizers.map((item) => (item.model_id === modelId ? res.data : item));
        renderPositionSizers();
      }
      showToast(res.message || 'Position sizer settings saved');
    } catch (err) {
      showToast(err.message || 'Failed to save position sizer settings', true);
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });

  document.getElementById('position-sizers-list').addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-ps-reset]');
    if (!btn) return;
    const modelId = btn.dataset.psReset;
    if (!confirm('Reset this position sizer back to its default production settings?')) return;
    btn.disabled = true;
    try {
      const res = await api('/position-sizers/save', { method: 'POST', body: { model_id: modelId, reset: true } });
      if (res.data) {
        state.positionSizers = state.positionSizers.map((item) => (item.model_id === modelId ? res.data : item));
        renderPositionSizers();
      }
      showToast(res.message || 'Position sizer reset to defaults');
    } catch (err) {
      showToast(err.message || 'Failed to reset position sizer', true);
    } finally {
      btn.disabled = false;
    }
  });

  // Strategies Save & Reset
  document.getElementById('strategies-list').addEventListener('submit', async (e) => {
    const form = e.target.closest('form.strat-form');
    if (!form) return;
    e.preventDefault();
    const modelId = form.dataset.stratForm || form.dataset.stratGenericForm;
    const submitBtn = form.querySelector('button[type="submit"]');
    let config;
    try {
      if (modelId === 'ema_trend_pullback_atr') {
        config = {
          fast_ema: parseInt(form.querySelector('[name="fast_ema"]').value, 10),
          slow_ema: parseInt(form.querySelector('[name="slow_ema"]').value, 10),
          atr_period: parseInt(form.querySelector('[name="atr_period"]').value, 10),
          atr_sl_multiplier: parseFloat(form.querySelector('[name="atr_sl_multiplier"]').value),
          rr_ratio: parseFloat(form.querySelector('[name="rr_ratio"]').value),
          max_spread_to_sl_pct: parseFloat(form.querySelector('[name="max_spread_to_sl_pct"]').value),
        };
      } else {
        config = JSON.parse(form.querySelector('[name="config_json"]').value);
      }
    } catch (parseErr) {
      showToast(`Invalid configuration: ${parseErr.message}`, true);
      return;
    }
    if (submitBtn) submitBtn.disabled = true;
    try {
      const res = await api('/strategies/save', { method: 'POST', body: { model_id: modelId, config } });
      if (res.data) {
        state.strategies = state.strategies.map((item) => (item.model_id === modelId ? res.data : item));
        renderStrategies();
      }
      showToast(res.message || 'Strategy settings saved');
    } catch (err) {
      showToast(err.message || 'Failed to save strategy settings', true);
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });

  document.getElementById('strategies-list').addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-strat-reset]');
    if (!btn) return;
    const modelId = btn.dataset.stratReset;
    if (!confirm('Reset this strategy back to its default production settings?')) return;
    btn.disabled = true;
    try {
      const res = await api('/strategies/save', { method: 'POST', body: { model_id: modelId, reset: true } });
      if (res.data) {
        state.strategies = state.strategies.map((item) => (item.model_id === modelId ? res.data : item));
        renderStrategies();
      }
      showToast(res.message || 'Strategy reset to defaults');
    } catch (err) {
      showToast(err.message || 'Failed to reset strategy', true);
    } finally {
      btn.disabled = false;
    }
  });

  // Daily Drawdown Save & Reset
  document.getElementById('daily-drawdown-list').addEventListener('submit', async (e) => {
    const form = e.target.closest('form.dd-form');
    if (!form) return;
    e.preventDefault();
    const modelId = form.dataset.ddForm || form.dataset.ddGenericForm;
    const submitBtn = form.querySelector('button[type="submit"]');
    let config;
    try {
      if (modelId === 'daily_trade_safeguard') {
        config = {
          reset_hour_bdt: parseInt(form.querySelector('[name="reset_hour_bdt"]').value, 10),
          max_trades_daily: parseInt(form.querySelector('[name="max_trades_daily"]').value, 10),
          max_daily_losses: parseInt(form.querySelector('[name="max_daily_losses"]').value, 10),
          min_trades_for_win_rate: parseInt(form.querySelector('[name="min_trades_for_win_rate"]').value, 10),
          min_win_rate_pct: parseFloat(form.querySelector('[name="min_win_rate_pct"]').value),
        };
      } else {
        config = JSON.parse(form.querySelector('[name="config_json"]').value);
      }
    } catch (parseErr) {
      showToast(`Invalid configuration: ${parseErr.message}`, true);
      return;
    }
    if (submitBtn) submitBtn.disabled = true;
    try {
      const res = await api('/daily-drawdown-models/save', { method: 'POST', body: { model_id: modelId, config } });
      if (res.data) {
        state.dailyDrawdown = state.dailyDrawdown.map((item) => (item.model_id === modelId ? res.data : item));
        renderDailyDrawdown();
      }
      showToast(res.message || 'Daily drawdown guard settings saved');
    } catch (err) {
      showToast(err.message || 'Failed to save daily drawdown guard settings', true);
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });

  document.getElementById('daily-drawdown-list').addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-dd-reset]');
    if (!btn) return;
    const modelId = btn.dataset.ddReset;
    if (!confirm('Reset this daily drawdown guard back to its default production settings?')) return;
    btn.disabled = true;
    try {
      const res = await api('/daily-drawdown-models/save', { method: 'POST', body: { model_id: modelId, reset: true } });
      if (res.data) {
        state.dailyDrawdown = state.dailyDrawdown.map((item) => (item.model_id === modelId ? res.data : item));
        renderDailyDrawdown();
      }
      showToast(res.message || 'Daily drawdown guard reset to defaults');
    } catch (err) {
      showToast(err.message || 'Failed to reset daily drawdown guard', true);
    } finally {
      btn.disabled = false;
    }
  });

  document.getElementById('risk-models-list').addEventListener('submit', async (e) => {
    const form = e.target.closest('form.rm-form');
    if (!form) return;
    e.preventDefault();
    const modelId = form.dataset.rmForm || form.dataset.rmGenericForm;
    const submitBtn = form.querySelector('button[type="submit"]');
    let config;
    try {
      if (modelId === 'four_step_dynamic_risk_model') {
        config = collectFourStepConfig(form);
      } else {
        config = JSON.parse(form.querySelector('[name="config_json"]').value);
      }
    } catch (parseErr) {
      showToast(`Invalid configuration: ${parseErr.message}`, true);
      return;
    }

    if (submitBtn) submitBtn.disabled = true;
    try {
      const res = await api('/risk-models/save', {
        method: 'POST',
        body: { model_id: modelId, config },
      });
      if (res.data) {
        state.riskModels = state.riskModels.map((item) => (item.model_id === modelId ? res.data : item));
        renderRiskModels();
      }
      showToast(res.message || 'Risk model settings saved');
    } catch (err) {
      showToast(err.message || 'Failed to save risk model settings', true);
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });

  document.getElementById('risk-models-list').addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-rm-reset]');
    if (!btn) return;
    const modelId = btn.dataset.rmReset;
    if (!confirm('Reset this risk model back to its default production settings?')) return;
    btn.disabled = true;
    try {
      const res = await api('/risk-models/save', {
        method: 'POST',
        body: { model_id: modelId, reset: true },
      });
      if (res.data) {
        state.riskModels = state.riskModels.map((item) => (item.model_id === modelId ? res.data : item));
        renderRiskModels();
      }
      showToast(res.message || 'Risk model reset to defaults');
    } catch (err) {
      showToast(err.message || 'Failed to reset risk model', true);
    } finally {
      btn.disabled = false;
    }
  });

  document.getElementById('btn-logout').addEventListener('click', async () => {
    try { await api('/auth/logout', { method: 'POST', body: {} }); } catch (_) {}
    localStorage.removeItem('quant_token');
    localStorage.removeItem('quant_admin');
    window.location.replace('login.php');
  });

  document.querySelectorAll('.btn-seg').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const mode = btn.dataset.mode;
      try {
        const res = await api('/vps/mode', { method: 'POST', body: { mode } });
        showToast(res.message || `Mode set to ${mode}`);
        pollStatus();
        if (res.data && res.data.command && res.data.command.id) {
          trackCommand(res.data.command.id);
        }
      } catch (err) {
        showToast(err.message, true);
      }
    });
  });

  // Collapsible Estimated Bill toggle
  const energyCard = document.getElementById('energy-card');
  const energyHeader = document.getElementById('energy-toggle-header');
  const energyChevron = document.getElementById('energy-chevron');
  function toggleEnergyCard() {
    const collapsed = energyCard.classList.toggle('is-collapsed');
    energyHeader.setAttribute('aria-expanded', String(!collapsed));
    energyChevron.textContent = collapsed ? '▾' : '▴';
  }
  energyHeader.addEventListener('click', toggleEnergyCard);
  energyHeader.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      toggleEnergyCard();
    }
  });

  document.getElementById('form-tariff').addEventListener('submit', async (e) => {
    e.preventDefault();
    const rate = parseFloat(document.getElementById('tariff-input').value);
    const btn = document.getElementById('btn-save-tariff');
    btn.disabled = true;
    try {
      const res = await api('/vps/tariff', { method: 'POST', body: { kwh_rate_bdt: rate } });
      showToast(res.message || `Tariff saved: ৳${rate}/Unit`);
      pollStatus();
    } catch (err) {
      showToast(err.message, true);
    } finally {
      btn.disabled = false;
    }
  });

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById(btn.dataset.closeModal).classList.add('hidden');
    });
  });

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
    await pollStatus();
    state.pollTimer = setInterval(pollStatus, 3000);
    state.tickTimer = setInterval(renderLiveHeaderClock, 1000);
  })();
})();
