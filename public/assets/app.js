(function () {
  'use strict';

  const token = localStorage.getItem('quant_token');
  if (!token) {
    document.cookie = 'quant_logged_in=; path=/; max-age=0; SameSite=Lax';
    window.location.replace('/home');
    return;
  }
  document.cookie = 'quant_logged_in=1; path=/; max-age=2592000; SameSite=Lax';

  const state = {
    loaded: false,
    activeTab: 'capital-allocation',
    activeWorkspace: 'capital',
    vps: null,
    riskModels: [],
    riskModelsLoaded: false,
    positionSizers: [],
    positionSizersLoaded: false,
    strategies: [],
    strategiesLoaded: false,
    marketAnalysis: [],
    marketAnalysisLoaded: false,
    maAssets: [],
    maAssetType: 'ALL',
    maAssetSearch: '',
    maSelectedSymbol: '',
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
      document.cookie = 'quant_logged_in=; path=/; max-age=0; SameSite=Lax';
      window.location.replace('/home');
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
    const y = Math.floor(s / (365 * 86400));
    const remY = s % (365 * 86400);
    const mo = Math.floor(remY / (30 * 86400));
    const remMo = remY % (30 * 86400);
    const d = Math.floor(remMo / 86400);
    const h = Math.floor((remMo % 86400) / 3600);
    const m = Math.floor((remMo % 3600) / 60);
    const sec = remMo % 60;
    if (y > 0) return `${y}y ${mo}mo ${d}d`;
    if (mo > 0) return `${mo}mo ${d}d ${h}h`;
    if (d > 0) return `${d}d ${h}h ${m}m`;
    if (h > 0) return `${h}h ${m}m`;
    if (m > 0) return `${m}m ${sec}s`;
    return `${sec}s`;
  }

  function fmtLiveTimer(totalSec) {
    const s = Math.max(0, Math.floor(Number(totalSec) || 0));
    const y = Math.floor(s / (365 * 86400));
    const remY = s % (365 * 86400);
    const mo = Math.floor(remY / (30 * 86400));
    const remMo = remY % (30 * 86400);
    const d = Math.floor(remMo / 86400);
    const h = Math.floor((remMo % 86400) / 3600);
    const m = Math.floor((remMo % 3600) / 60);
    const sec = remMo % 60;
    if (y > 0) return `${y}y ${mo}mo ${d}d ${h}h`;
    if (mo > 0) return `${mo}mo ${d}d ${h}h ${m}m`;
    if (d > 0) return `${d}d ${h}h ${m}m`;
    if (h > 0) return `${h}h ${m}m ${sec}s`;
    if (m > 0) return `${m}m ${sec}s`;
    return `${sec}s`;
  }

  function fmtBdtTime(unixSec) {
    if (!unixSec) return '—';
    const d = new Date((Number(unixSec) + 21600) * 1000);
    const mon = d.toUTCString().slice(8, 11);
    const day = String(d.getUTCDate()).padStart(2, '0');
    const hh24 = d.getUTCHours();
    const ampm = hh24 >= 12 ? 'PM' : 'AM';
    const hh = String(hh24 % 12 === 0 ? 12 : hh24 % 12).padStart(2, '0');
    const mm = String(d.getUTCMinutes()).padStart(2, '0');
    const ss = String(d.getUTCSeconds()).padStart(2, '0');
    return `${day} ${mon} ${hh}:${mm}:${ss} ${ampm}`;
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
        headline = '🌙 Night Sleep — Next Wake 10:00 AM BDT';
        reasonText = 'Cause: Scheduled Night Sleep (10:00 PM – 10:00 AM BDT)';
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

    // Compact live VPS status pills in Desktop & Mobile navbars
    const isOnline = lastHb > 0 && elapsed <= 25 && computed !== 'TRYING_ACTIVE' && sc !== 'TRYING_ACTIVE' && raw !== 'LOW_BATTERY_SHUTDOWN';
    const isTrying = lastHb > 0 && (computed === 'TRYING_ACTIVE' || sc === 'TRYING_ACTIVE' || ((raw === 'NIGHT_SLEEP' || sc === 'NIGHT_SLEEP' || raw === 'POWER_CUT_SLEEP' || sc === 'POWER_CUT_SLEEP') && elapsed > 25 && elapsed <= 21600));
    const deskPill = document.getElementById('desktop-vps-pill');
    const mobPill = document.getElementById('mobile-vps-pill');
    const dotCls = isOnline ? 'bg-emerald-500' : (isTrying ? 'bg-amber-500' : 'bg-rose-500');
    const deskTone = isOnline
      ? 'bg-emerald-50 border-emerald-200/80 text-emerald-700'
      : (isTrying ? 'bg-amber-50 border-amber-200/80 text-amber-800' : 'bg-rose-50 border-rose-200/80 text-rose-700');
    const deskTxt = isOnline ? 'VPS: Online' : (isTrying ? 'VPS: Syncing' : 'VPS: Offline');
    const mobTxt = isOnline ? 'Online' : (isTrying ? 'Syncing' : 'Offline');
    if (deskPill) {
      deskPill.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border font-semibold ${deskTone}`;
      deskPill.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dotCls}"></span><span>${deskTxt}</span>`;
    }
    if (mobPill) {
      mobPill.className = `inline-flex items-center gap-1 px-2 py-1 rounded-md border text-[10px] font-mono font-bold shrink-0 ${deskTone}`;
      mobPill.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dotCls}"></span><span>${mobTxt}</span>`;
    }

    const lastText = lastHb > 0 ? `${fmtBdtTime(lastHb)} BDT` : 'Never';
    const dbKb = s.sqlite_size_bytes ? `${(s.sqlite_size_bytes / 1024).toFixed(1)} KB` : '—';
    metaEl.textContent = `Last sync: ${lastText} · Engine: ${s.storage_engine || '—'} (${dbKb}) · Mode: ${s.vps_mode || '—'}`;

    // Conditional Remaining Time Until Sleep / Wake Card (HIDDEN completely in FULL_24_7 mode!)
    const cdCard = document.getElementById('sleep-countdown-card');
    const cdText = document.getElementById('sleep-countdown-text');
    const mode = (s.vps_mode || '').toUpperCase();
    const vs = s.vps_schedule || (s.core_vps && s.core_vps.schedule) || {
      start_min: 600,
      end_min: 1320,
      start_label: '10:00 AM',
      end_label: '10:00 PM',
      window_label: '10:00 AM–10:00 PM',
    };
    const dayBtn = document.getElementById('btn-mode-day');
    if (dayBtn && vs.window_label) {
      dayBtn.textContent = `☀️ Scheduled (${vs.window_label})`;
    }
    if (mode === 'SCHEDULED_10_22' || mode === 'SCHEDULED_12_21' || mode === 'SCHEDULED_12_20' || mode === 'SCHEDULED_11_20') {
      const sMin = ((Number(vs.start_min ?? 600) % 1440) + 1440) % 1440;
      const eMin = ((Number(vs.end_min ?? 1320) % 1440) + 1440) % 1440;
      const bdtNow = new Date((serverNow + 21600) * 1000);
      const y = bdtNow.getUTCFullYear();
      const m = bdtNow.getUTCMonth();
      const d = bdtNow.getUTCDate();
      const curMin = bdtNow.getUTCHours() * 60 + bdtNow.getUTCMinutes();
      const nextTsForMin = (tMin) => {
        const hh = Math.floor(tMin / 60);
        const mm = tMin % 60;
        let ts = Math.floor(Date.UTC(y, m, d, hh, mm, 0) / 1000) - 21600;
        if (ts <= serverNow) ts += 86400;
        return ts;
      };
      const inActive = sMin < eMin
        ? (curMin >= sMin && curMin < eMin)
        : (curMin >= sMin || curMin < eMin);

      if (inActive) {
        const rem = Math.max(0, nextTsForMin(eMin) - serverNow);
        cdText.textContent = `⏳ Sleep at ${vs.end_label || '10:00 PM'} · ${fmtLiveTimer(rem)} left`;
      } else {
        const rem = Math.max(0, nextTsForMin(sMin) - serverNow);
        cdText.textContent = `⏳ Wake at ${vs.start_label || '10:00 AM'} · ${fmtLiveTimer(rem)} left`;
      }
      cdCard.classList.remove('hidden');
    } else {
      cdCard.classList.add('hidden');
    }

    // Live Monthly Auto-Reset & Archive Timeline (1st of every month 00:00 BDT UTC+6)
    const mCycleEl = document.getElementById('vps-month-cycle-label');
    if (mCycleEl) {
      const bdtNowM = new Date((serverNow + 21600) * 1000);
      const my = bdtNowM.getUTCFullYear();
      const mm = bdtNowM.getUTCMonth();
      const md = bdtNowM.getUTCDate();
      const daysInMo = new Date(Date.UTC(my, mm + 1, 0)).getUTCDate();
      const moStart = Math.floor(Date.UTC(my, mm, 1, 0, 0, 0) / 1000) - 21600;
      const nextReset = Math.floor(Date.UTC(my, mm + 1, 1, 0, 0, 0) / 1000) - 21600;
      const moNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
      const moShort = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
      const nextMoIdx = (mm + 1) % 12;
      const nextYr = mm === 11 ? my + 1 : my;
      const totalMoSec = Math.max(1, nextReset - moStart);
      const elapsedMoSec = Math.max(0, Math.min(totalMoSec, serverNow - moStart));
      const remMoSec = Math.max(0, nextReset - serverNow);
      const pctMo = (elapsedMoSec / totalMoSec) * 100;

      mCycleEl.textContent = `${moNames[mm]} ${my}`;
      const dayMetaEl = document.getElementById('vps-month-day-meta');
      if (dayMetaEl) dayMetaEl.textContent = `Day ${md} / ${daysInMo} (${pctMo.toFixed(1)}%)`;
      const nextDtEl = document.getElementById('vps-month-next-date');
      if (nextDtEl) nextDtEl.textContent = `01 ${moShort[nextMoIdx]} ${nextYr} · 12:00 AM BDT`;
      const cdMoEl = document.getElementById('vps-month-reset-countdown');
      if (cdMoEl) {
        const rd = Math.floor(remMoSec / 86400);
        const rh = Math.floor((remMoSec % 86400) / 3600);
        const rm = Math.floor((remMoSec % 3600) / 60);
        const rs = remMoSec % 60;
        cdMoEl.textContent = rd > 0 ? `${rd}d ${rh}h ${rm}m left` : `${rh}h ${rm}m ${rs}s left`;
      }
      const pBarEl = document.getElementById('vps-month-progress-bar');
      if (pBarEl) pBarEl.style.width = `${pctMo.toFixed(1)}%`;
      const sLbl = document.getElementById('vps-month-start-lbl');
      if (sLbl) sLbl.textContent = `01 ${moShort[mm]} (00:00 BDT)`;
      const eLbl = document.getElementById('vps-month-end-lbl');
      if (eLbl) eLbl.textContent = `01 ${moShort[nextMoIdx]} (00:00 BDT)`;
    }

    if (window.AlgoClientsUI && typeof window.AlgoClientsUI.onVpsStatusUpdate === 'function') {
      window.AlgoClientsUI.onVpsStatusUpdate();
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

    // Update Console navbar error badge pill (red pill whenever error_count_15m > 0)
    const err15 = Number((s.console_summary && s.console_summary.error_count_15m) || 0);
    const navBadge = document.getElementById('nav-console-err-badge');
    if (navBadge) {
      navBadge.textContent = String(err15);
      navBadge.classList.toggle('hidden', err15 <= 0);
    }

    // 1. Mode buttons
    const isScheduled = s.vps_mode === 'SCHEDULED_10_22' || s.vps_mode === 'SCHEDULED_12_21' || s.vps_mode === 'SCHEDULED_12_20' || s.vps_mode === 'SCHEDULED_11_20';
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
    const enPred30 = en.prediction_30d || {};
    document.getElementById('energy-header-summary').textContent = `Month: ৳${Number(enMonth.cost_bdt || 0).toFixed(2)}`;
    const pred30Pill = document.getElementById('energy-pred30-pill');
    if (pred30Pill) {
      pred30Pill.textContent = `30d Est: ~৳${Number(enPred30.cost_bdt || 0).toFixed(2)}`;
      pred30Pill.title = `30-day projection (${Number(enPred30.kwh || 0).toFixed(2)} kWh · ${Number(enPred30.avg_watts || 0).toFixed(1)}W avg · ${enPred30.mode_label || '24/7'})`;
    }
    document.getElementById('energy-today-cost').textContent = `৳${Number(enToday.cost_bdt || 0).toFixed(2)}`;
    document.getElementById('energy-today-kwh').textContent = `${Number(enToday.kwh || 0).toFixed(3)} kWh`;
    document.getElementById('energy-week-cost').textContent = `৳${Number(enWeek.cost_bdt || 0).toFixed(2)}`;
    document.getElementById('energy-week-kwh').textContent = `${Number(enWeek.kwh || 0).toFixed(3)} kWh`;
    document.getElementById('energy-month-cost').textContent = `৳${Number(enMonth.cost_bdt || 0).toFixed(2)}`;
    document.getElementById('energy-month-kwh').textContent = `${Number(enMonth.kwh || 0).toFixed(3)} kWh`;
    const pred30CostEl = document.getElementById('energy-pred30-cost');
    if (pred30CostEl) pred30CostEl.textContent = `~৳${Number(enPred30.cost_bdt || 0).toFixed(2)}`;
    const pred30KwhEl = document.getElementById('energy-pred30-kwh');
    if (pred30KwhEl) {
      pred30KwhEl.textContent = `${Number(enPred30.kwh || 0).toFixed(2)} kWh · ${Number(enPred30.avg_watts || 0).toFixed(1)}W avg (${enPred30.mode_label || '24/7'})`;
    }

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

    // 8. Core-VPS Services & Agents + Trading Engine Details (v10.2.0 Dual-Tab)
    const core = s.core_vps || null;
    const hdrPill = document.getElementById('core-vps-header-pill');
    const svcSummary = document.getElementById('core-services-summary');
    const svcTbody = document.getElementById('core-services-tbody');
    if (hdrPill) {
      if (core && core.core_version) {
        hdrPill.textContent = `Core-VPS v${core.core_version} · ${core.core_status || 'ONLINE'} · ${core.services_running || 0}/${core.services_total || 0} Running`;
      } else {
        hdrPill.textContent = 'Core-VPS: Bridge Standby';
      }
    }
    if (svcSummary) {
      const rCnt = core ? Number(core.services_running || 0) : 0;
      const tCnt = core ? Number(core.services_total || 0) : 0;
      svcSummary.textContent = `${rCnt} / ${tCnt} Running`;
    }
    if (svcTbody) {
      const svcs = (core && Array.isArray(core.services)) ? core.services : [];
      if (svcs.length === 0) {
        svcTbody.innerHTML = '<tr><td colspan="7" class="py-5 text-center text-slate-400">Waiting for Core-VPS telemetry...</td></tr>';
      } else {
        svcTbody.innerHTML = svcs.map((sv) => {
          const st = String(sv.status || 'STOPPED').toUpperCase();
          const stCls = st === 'RUNNING' ? 'pill-emerald' : (st === 'DISABLED' ? 'pill-neutral' : 'pill-amber');
          const hBadge = sv.health_ok === true
            ? '<span class="pill pill-emerald">OK</span>'
            : (sv.health_ok === false ? '<span class="pill pill-rose">Down</span>' : '<span class="pill pill-neutral">—</span>');
          return `
            <tr class="hover:bg-slate-50/70">
              <td class="py-2.5 pr-3 font-semibold text-slate-900">${esc(sv.display_name || sv.service_id)} <span class="font-mono text-[11px] text-slate-400">(${esc(sv.service_id)})</span></td>
              <td class="py-2.5 px-3">${esc(sv.owner_app || '—')}</td>
              <td class="py-2.5 px-3"><span class="pill ${stCls}">${esc(st)}</span></td>
              <td class="py-2.5 px-3 font-mono-num">${sv.local_port ? esc(sv.local_port) : '—'}</td>
              <td class="py-2.5 px-3 font-mono-num">${sv.pid ? esc(sv.pid) : '—'}</td>
              <td class="py-2.5 px-3">${hBadge}</td>
              <td class="py-2.5 pl-3 font-mono-num">${sv.uptime_seconds ? esc(fmtDuration(sv.uptime_seconds)) : '—'}</td>
            </tr>`;
        }).join('');
      }
    }

    const te = s.trading_engine_details || null;
    const teMt5El = document.getElementById('te-mt5-proc');
    if (teMt5El) {
      const mt5Ok = te ? Boolean(te.mt5_process_running) : Boolean(h.mt5_process_running);
      teMt5El.textContent = mt5Ok ? 'Running' : 'Not Running';
      teMt5El.className = mt5Ok ? 'font-semibold text-emerald-700' : 'font-semibold text-rose-700';
    }
    const teModeEl = document.getElementById('te-account-mode');
    if (teModeEl) teModeEl.textContent = (te && te.mt5_account_mode) ? String(te.mt5_account_mode).toUpperCase() : (mc.is_cent ? 'CENT' : (mc.is_cent === false ? 'STANDARD' : '—'));
    const teAlgoEl = document.getElementById('te-algo-summary');
    if (teAlgoEl) teAlgoEl.textContent = te ? `${Number(te.algo_running_count || 0)} Running / ${Number(te.algo_clients_count || 0)} Total` : '—';
    const teManualEl = document.getElementById('te-manual-status');
    if (teManualEl) teManualEl.textContent = te ? (te.manual_desk_active ? 'Active' : 'Idle') : '—';
    const teInvEl = document.getElementById('te-invest-status');
    if (teInvEl) teInvEl.textContent = te ? (te.investment_active ? 'Active' : 'Idle') : '—';
    const teHdgEl = document.getElementById('te-hedge-status');
    if (teHdgEl) teHdgEl.textContent = te ? (te.hedge_active ? 'Active' : 'Idle') : '—';
    const teSyncEl = document.getElementById('te-sync-status');
    if (teSyncEl && te) teSyncEl.textContent = `:${te.api_port || 5000} · v${te.engine_version || '10.2.0'}`;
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
      if ((state.activeTab === 'manual-trade' || state.activeTab === 'manual-analytics' || state.activeTab === 'trigger-radar') && window.ManualTradeUI && typeof window.ManualTradeUI.onTick === 'function') {
        window.ManualTradeUI.onTick();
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

  // ---------- Read-Only Blueprints Catalog (Risk Models, Position Sizers, Strategies, Daily Drawdown) ----------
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

  function fmtBdtHour(hourVal) {
    const h = ((parseInt(hourVal, 10) || 0) % 24 + 24) % 24;
    const ampm = h >= 12 ? 'PM' : 'AM';
    const h12 = h % 12 === 0 ? 12 : h % 12;
    return `${String(h12).padStart(2, '0')}:00 ${ampm} BDT`;
  }

  function buildGenericBlueprintCardHtml(m, kind) {
    const cfg = m.default_config || {};
    const entries = Object.entries(cfg)
      .map(
        ([k, v]) => `
        <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">${esc(k)}</div>
          <div class="text-xs sm:text-sm font-extrabold font-mono text-slate-900 mt-1 break-all">${esc(typeof v === 'object' ? JSON.stringify(v) : v)}</div>
        </div>`
      )
      .join('');
    return `
      <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-sm sm:text-base font-extrabold text-slate-900">${esc(m.display_name)}</h3>
              <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-mono font-semibold text-slate-600">${esc(m.model_id)}</span>
              <span class="pill pill-emerald">Code Blueprint</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">${esc(m.description || '')}</p>
          </div>
          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors" data-use-blueprint="${esc(kind)}" data-model-id="${esc(m.model_id)}">Use in Backtest &rarr;</button>
            <button type="button" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm transition-colors" data-use-algo-blueprint="${esc(kind)}" data-model-id="${esc(m.model_id)}">Use in New Algo Client &rarr;</button>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">${entries}</div>
        <div class="pt-3 border-t border-slate-100 text-[11px] font-mono text-slate-400">
          Synced from Laptop VPS: ${esc(fmtIsoToBdt(m.updated_at))} · Inputs are configured per Backtest / Algo run
        </div>
      </section>`;
  }

  function buildFourStepBlueprintHtml(m) {
    const rawCfg = m.default_config || {};
    const isOld2000 = Number(rawCfg.allocated_capital) === 2000 && Number(rawCfg.profit_target) === 2200 && Number(rawCfg.terminal_floor) === 1800;
    const isOld600 = Number(rawCfg.allocated_capital) === 600 && Number(rawCfg.profit_target) === 1200 && Number(rawCfg.terminal_floor) === 0;
    const cfg =
      isOld2000 || isOld600
        ? {
            ...rawCfg,
            allocated_capital: 200,
            profit_target: 400,
            terminal_floor: 0,
            profit_tiers: [
              { step: 1, min: 200, max: 280, cushion: 80, risk: 20 },
              { step: 2, min: 280, max: 340, cushion: 60, risk: 15 },
              { step: 3, min: 340, max: 380, cushion: 40, risk: 10 },
              { step: 4, min: 380, max: 400, cushion: 20, risk: 5 },
            ],
            dd_tiers: [
              { step: 1, max: 200, min: 120, cushion: -80, risk: 20 },
              { step: 2, max: 120, min: 60, cushion: -60, risk: 15 },
              { step: 3, max: 60, min: 20, cushion: -40, risk: 10 },
              { step: 4, max: 20, min: 0, cushion: -20, risk: 5 },
            ],
          }
        : rawCfg;
    const rr = Number(cfg.rr_ratio ?? 1.5);
    const capital = Number(cfg.allocated_capital ?? 200);
    const target = Number(cfg.profit_target ?? 400);
    const floor = Number(cfg.terminal_floor ?? 0);
    const maxOpen = parseInt(cfg.max_open_trades ?? 1, 10);
    const profitTiers = Array.isArray(cfg.profit_tiers) ? cfg.profit_tiers : [];
    const ddTiers = Array.isArray(cfg.dd_tiers) ? cfg.dd_tiers : [];

    const profitRows = profitTiers
      .map((t, idx) => {
        const step = Number(t.step ?? idx + 1);
        const risk = Number(t.risk ?? 0);
        return `
          <tr>
            <td><span class="rm-step-badge">${esc(step)}</span></td>
            <td>${esc(fmtMoney(t.min))}</td>
            <td>${esc(fmtMoney(t.max))}</td>
            <td>+${esc(fmtMoney(t.cushion))}</td>
            <td><strong>${esc(fmtMoney(risk))}</strong></td>
            <td class="rm-reward-cell">${esc(fmtMoney(risk * rr))}</td>
          </tr>`;
      })
      .join('');

    const ddRows = ddTiers
      .map((t, idx) => {
        const step = Number(t.step ?? idx + 1);
        const risk = Number(t.risk ?? 0);
        return `
          <tr>
            <td><span class="rm-step-badge">${esc(step)}</span></td>
            <td>${esc(fmtMoney(t.max))}</td>
            <td>${esc(fmtMoney(t.min))}</td>
            <td>${esc(fmtMoney(t.cushion))}</td>
            <td><strong>${esc(fmtMoney(risk))}</strong></td>
            <td class="rm-reward-cell">${esc(fmtMoney(risk * rr))}</td>
          </tr>`;
      })
      .join('');

    return `
      <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-sm sm:text-base font-extrabold text-slate-900">${esc(m.display_name)}</h3>
              <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-mono font-semibold text-slate-600">${esc(m.model_id)}</span>
              <span class="pill pill-emerald">Code Blueprint</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">${esc(m.description || '')}</p>
          </div>
          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors" data-use-blueprint="risk" data-model-id="${esc(m.model_id)}">Use in Backtest &rarr;</button>
            <button type="button" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm transition-colors" data-use-algo-blueprint="risk" data-model-id="${esc(m.model_id)}">Use in New Algo Client &rarr;</button>
          </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Default Capital</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">${esc(fmtMoney(capital))}</div><div class="text-[11px] text-slate-500 mt-0.5">Isolated per run</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Profit Target</div><div class="text-sm sm:text-base font-extrabold font-mono text-emerald-600 mt-1">${esc(fmtMoney(target))}</div><div class="text-[11px] text-slate-500 mt-0.5">+${esc(fmtMoney(target - capital))} buffer</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Terminal Floor</div><div class="text-sm sm:text-base font-extrabold font-mono text-amber-600 mt-1">${esc(fmtMoney(floor))}</div><div class="text-[11px] text-slate-500 mt-0.5">-${esc(fmtMoney(capital - floor))} (16 losses)</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Default R:R</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">1 : ${esc(rr)}</div><div class="text-[11px] text-slate-500 mt-0.5">Editable per run</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Max Open Trades</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">${esc(maxOpen)}</div><div class="text-[11px] text-slate-500 mt-0.5">Simultaneous cap</div></div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
          <div class="rounded-xl border border-slate-200/90 bg-white overflow-hidden">
            <div class="flex items-center justify-between gap-2 px-3.5 py-2.5 bg-emerald-50/60 border-b border-slate-200/80">
              <div class="flex items-center gap-2 text-xs font-bold text-slate-800"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>4-Step Profit Scaling Blueprint</div>
              <span class="pill pill-emerald">min &le; bal &lt; max</span>
            </div>
            <div class="overflow-x-auto">
              <table class="noc-table w-full">
                <thead><tr><th>Step</th><th>Min</th><th>Max</th><th>Cushion</th><th>Risk</th><th>Reward (1:${esc(rr)})</th></tr></thead>
                <tbody>${profitRows}</tbody>
              </table>
            </div>
          </div>

          <div class="rounded-xl border border-slate-200/90 bg-white overflow-hidden">
            <div class="flex items-center justify-between gap-2 px-3.5 py-2.5 bg-amber-50/60 border-b border-slate-200/80">
              <div class="flex items-center gap-2 text-xs font-bold text-slate-800"><span class="w-2 h-2 rounded-full bg-amber-500"></span>4-Step Drawdown Defense Blueprint</div>
              <span class="pill pill-amber">min &lt; bal &le; max</span>
            </div>
            <div class="overflow-x-auto">
              <table class="noc-table w-full">
                <thead><tr><th>Step</th><th>Max</th><th>Min</th><th>Cushion</th><th>Risk</th><th>Reward (1:${esc(rr)})</th></tr></thead>
                <tbody>${ddRows}</tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="pt-3 border-t border-slate-100 text-[11px] font-mono text-slate-400">
          Read-only code default synced: ${esc(fmtIsoToBdt(m.updated_at))} · Customize freely inside Backtest / New Algo Wizard
        </div>
      </section>`;
  }

  function renderRiskModels() {
    const listEl = document.getElementById('risk-models-list');
    const countPill = document.getElementById('rm-count-pill');
    const models = state.riskModels || [];

    countPill.textContent = `${models.length} Blueprint${models.length === 1 ? '' : 's'}`;
    countPill.className = models.length > 0 ? 'pill pill-emerald' : 'pill pill-amber';

    if (models.length === 0) {
      listEl.innerHTML = `<section class="card"><div class="empty-banner">No risk model blueprints synced yet from <code>quant/risk_management_model/</code>.</div></section>`;
      return;
    }
    listEl.innerHTML = models
      .map((m) => (m.model_id === 'four_step_dynamic_risk_model' ? buildFourStepBlueprintHtml(m) : buildGenericBlueprintCardHtml(m, 'risk')))
      .join('');
  }

  async function loadRiskModels() {
    const loader = document.getElementById('risk-models-loading');
    const listEl = document.getElementById('risk-models-list');
    loader.classList.remove('hidden');
    if (!state.riskModelsLoaded) listEl.classList.add('hidden');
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

  function buildPositionSizerBlueprintHtml(m) {
    const cfg = m.default_config || {};
    if (m.model_id !== 'universal_position_sizer') {
      return buildGenericBlueprintCardHtml(m, 'risk');
    }
    const tol = Number(cfg.risk_tolerance ?? 2.0);
    return `
      <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-sm sm:text-base font-extrabold text-slate-900">${esc(m.display_name)}</h3>
              <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-mono font-semibold text-slate-600">${esc(m.model_id)}</span>
              <span class="pill pill-emerald">Code Blueprint</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">${esc(m.description || '')}</p>
          </div>
          <span class="pill pill-indigo shrink-0 self-start">Highest Valid Lot &le; Target</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Default Tolerance</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">&plusmn;${esc(fmtMoney(tol))}</div><div class="text-[11px] text-slate-500 mt-0.5">[Target - ${esc(fmtMoney(tol))}, Target]</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Example Bands</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">$13–$15 / $98–$100</div><div class="text-[11px] text-slate-500 mt-0.5">Always picks upper-bound lot</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Unmatched Behavior</div><div class="text-sm sm:text-base font-extrabold text-rose-600 mt-1">Block + Alert</div><div class="text-[11px] font-mono text-slate-500 mt-0.5">RISK_RANGE_NOT_MATCHED</div></div>
        </div>
        <div class="pt-3 border-t border-slate-100 text-[11px] font-mono text-slate-400">
          Read-only code default synced: ${esc(fmtIsoToBdt(m.updated_at))} · Tolerance is editable per Backtest / Algo run
        </div>
      </section>`;
  }

  function renderPositionSizers() {
    const listEl = document.getElementById('position-sizers-list');
    const countPill = document.getElementById('ps-count-pill');
    const models = state.positionSizers || [];
    countPill.textContent = `${models.length} Sizer Blueprint${models.length === 1 ? '' : 's'}`;
    countPill.className = models.length > 0 ? 'pill pill-emerald' : 'pill pill-amber';
    if (models.length === 0) {
      listEl.innerHTML = `<section class="card"><div class="empty-banner">No position sizers synced yet from <code>quant/position_sizing/</code>.</div></section>`;
      return;
    }
    listEl.innerHTML = models.map((m) => buildPositionSizerBlueprintHtml(m)).join('');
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

  function buildStrategyBlueprintHtml(m) {
    const cfg = m.default_config || {};
    if (m.model_id !== 'ema_trend_pullback_atr') {
      return buildGenericBlueprintCardHtml(m, 'strategy');
    }
    const fast = parseInt(cfg.fast_ema ?? 20, 10);
    const slow = parseInt(cfg.slow_ema ?? 50, 10);
    const atrP = parseInt(cfg.atr_period ?? 14, 10);
    const atrM = Number(cfg.atr_sl_multiplier ?? 1.5);
    const rr = Number(cfg.rr_ratio ?? 1.5);
    const spread = Number(cfg.max_spread_to_sl_pct ?? 0.15);

    return `
      <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-sm sm:text-base font-extrabold text-slate-900">${esc(m.display_name)}</h3>
              <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-mono font-semibold text-slate-600">${esc(m.model_id)}</span>
              <span class="pill pill-emerald">Code Blueprint · Zero Repaint</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">${esc(m.description || '')}</p>
          </div>
          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors" data-use-blueprint="strategy" data-model-id="${esc(m.model_id)}">Use in Backtest &rarr;</button>
            <button type="button" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm transition-colors" data-use-algo-blueprint="strategy" data-model-id="${esc(m.model_id)}">Use in New Algo Client &rarr;</button>
          </div>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Trend EMAs</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">EMA ${esc(fast)} / ${esc(slow)}</div><div class="text-[11px] text-slate-500 mt-0.5">Fast pullback + slow trend</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">ATR Stop-Loss</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">${esc(atrM)}x ATR(${esc(atrP)})</div><div class="text-[11px] text-slate-500 mt-0.5">Dynamic Wilder ATR SL</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Default R:R</div><div class="text-sm sm:text-base font-extrabold font-mono text-emerald-600 mt-1">1 : ${esc(rr)}</div><div class="text-[11px] text-slate-500 mt-0.5">Take-Profit multiplier</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Max Spread Guard</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">${esc((spread * 100).toFixed(0))}% of SL</div><div class="text-[11px] text-slate-500 mt-0.5">Skips high-spread spikes</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Evaluation Mode</div><div class="text-sm sm:text-base font-extrabold text-slate-900 mt-1">Closed Candle</div><div class="text-[11px] font-mono text-slate-500 mt-0.5">Strictly iloc[-2] (no lookahead)</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Configuration</div><div class="text-sm sm:text-base font-extrabold text-indigo-600 mt-1">Per-Run Custom</div><div class="text-[11px] text-slate-500 mt-0.5">Set inputs in Backtest / Algo Wizard</div></div>
        </div>
        <div class="pt-3 border-t border-slate-100 text-[11px] font-mono text-slate-400">
          Read-only code default synced: ${esc(fmtIsoToBdt(m.updated_at))}
        </div>
      </section>`;
  }

  let stratViewMode = 'grid';

  function buildCompactStrategyCard(m) {
    const cfg = m.default_config || {};
    const fields = (m.config_schema && Array.isArray(m.config_schema.fields)) ? m.config_schema.fields : [];
    const paramPills = fields.slice(0, 4).map((f) => {
      const val = cfg[f.key] !== undefined ? cfg[f.key] : f.default;
      return `<span class="px-2 py-0.5 rounded-md bg-slate-50 border border-slate-200/80 text-[10px] font-mono text-slate-600"><span class="text-slate-400">${esc(f.key)}:</span> <strong class="text-slate-800">${esc(val)}</strong></span>`;
    }).join('');

    return `
      <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:border-indigo-300 hover:shadow-md transition-all p-4 flex flex-col justify-between gap-3">
        <div class="space-y-2">
          <div class="flex items-start justify-between gap-2">
            <h3 class="text-sm font-extrabold text-slate-900 leading-snug">${esc(m.display_name || m.model_id)}</h3>
            <span class="px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-[10px] font-bold text-emerald-700 shrink-0">Active</span>
          </div>
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-mono font-semibold text-slate-600">${esc(m.model_id)}</span>
            <span class="text-[10px] font-mono text-slate-400">${fields.length} params</span>
          </div>
          <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">${esc(m.description || 'Production quant strategy blueprint.')}</p>
          ${paramPills ? `<div class="flex flex-wrap gap-1 pt-1">${paramPills}</div>` : ''}
        </div>
        <div class="pt-3 border-t border-slate-100 grid grid-cols-2 gap-2">
          <button type="button" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition-colors text-center" data-use-blueprint="strategy" data-model-id="${esc(m.model_id)}">Backtest &rarr;</button>
          <button type="button" class="px-2.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-[11px] font-semibold text-white shadow-sm transition-colors text-center" data-use-algo-blueprint="strategy" data-model-id="${esc(m.model_id)}">New Algo &rarr;</button>
        </div>
      </article>`;
  }

  function renderStrategies() {
    const listEl = document.getElementById('strategies-list');
    const countPill = document.getElementById('strat-count-pill');
    const models = state.strategies || [];
    countPill.textContent = `${models.length} Blueprint${models.length === 1 ? '' : 's'}`;
    countPill.className = models.length > 0 ? 'pill pill-emerald' : 'pill pill-amber';
    if (models.length === 0) {
      listEl.innerHTML = `<section class="card"><div class="empty-banner">No strategy blueprints synced yet from <code>quant/strategies/</code>.</div></section>`;
      return;
    }

    const filtered = models;

    if (stratViewMode === 'table') {
      listEl.innerHTML = `
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                  <th class="py-2.5 px-3.5">Strategy</th>
                  <th class="py-2.5 px-3.5">Model ID</th>
                  <th class="py-2.5 px-3.5">Default Params</th>
                  <th class="py-2.5 px-3.5 text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                ${filtered.map((m) => {
                  const cfg = m.default_config || {};
                  const fields = (m.config_schema && Array.isArray(m.config_schema.fields)) ? m.config_schema.fields : [];
                  return `
                    <tr class="hover:bg-slate-50/80">
                      <td class="py-3 px-3.5 min-w-[200px]">
                        <div class="font-extrabold text-slate-900">${esc(m.display_name || m.model_id)}</div>
                        <div class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">${esc(m.description || '')}</div>
                      </td>
                      <td class="py-3 px-3.5 font-mono text-[11px] text-slate-600 whitespace-nowrap">${esc(m.model_id)}</td>
                      <td class="py-3 px-3.5">
                        <div class="flex flex-wrap gap-1">${fields.slice(0, 4).map((f) => `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">${esc(f.key)}: ${esc(cfg[f.key] ?? f.default)}</span>`).join('')}</div>
                      </td>
                      <td class="py-3 px-3.5 text-right whitespace-nowrap space-x-1.5">
                        <button type="button" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700" data-use-blueprint="strategy" data-model-id="${esc(m.model_id)}">Backtest &rarr;</button>
                        <button type="button" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-[11px] font-semibold text-white" data-use-algo-blueprint="strategy" data-model-id="${esc(m.model_id)}">New Algo &rarr;</button>
                      </td>
                    </tr>`;
                }).join('')}
              </tbody>
            </table>
          </div>
        </div>`;
      return;
    }

    listEl.innerHTML = `<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">${filtered.map((m) => buildCompactStrategyCard(m)).join('')}</div>`;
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

  function renderMarketAnalysis() {
    const listEl = document.getElementById('market-analysis-list');
    const countPill = document.getElementById('ma-count-pill');
    if (!listEl || !countPill) return;
    const models = state.marketAnalysis || [];
    countPill.textContent = `${models.length} Template${models.length === 1 ? '' : 's'}`;
    countPill.className = models.length > 0 ? 'pill pill-emerald' : 'pill pill-amber';
    if (!models.length) {
      listEl.innerHTML = `<section class="card"><div class="empty-banner">No Market Analysis / Indicator templates synced yet from <code>quant/indicators/</code>.</div></section>`;
      return;
    }
    listEl.innerHTML = `<div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">${models.map((m) => {
      const cfg = m.default_config || {};
      const fields = (m.config_schema && Array.isArray(m.config_schema.fields)) ? m.config_schema.fields : [];
      const chips = fields.slice(0, 6).map((f) => `<span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">${esc(f.label || f.key)}: <strong>${esc(cfg[f.key] ?? f.default)}</strong></span>`).join('');
      return `
        <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 flex flex-col justify-between gap-3">
          <div>
            <div class="flex items-start justify-between gap-2">
              <div>
                <h3 class="text-sm font-extrabold text-slate-900">${esc(m.display_name || m.model_id)}</h3>
                <div class="text-[11px] font-mono text-indigo-600 mt-0.5">${esc(m.model_id)}</div>
              </div>
              <span class="pill pill-indigo shrink-0">Analysis Overlay</span>
            </div>
            <p class="text-xs text-slate-600 mt-2 leading-relaxed">${esc(m.description || '')}</p>
            <div class="flex flex-wrap gap-1.5 mt-3">${chips}</div>
          </div>
          <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 text-[11px] text-slate-500">
            <span>Draws live inside Running Algo &rarr; <strong>Live Tracking</strong></span>
            <button type="button" class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 font-semibold text-indigo-700" data-open-live-tracking-tab="1">View in Algo Clients &rarr;</button>
          </div>
        </article>`;
    }).join('')}</div>`;
  }

  function classifyMaAssetType(item) {
    const sym = String((item && (item.symbol || item.name)) || '').toUpperCase();
    const path = String((item && (item.path || item.category || item.description)) || '').toUpperCase();
    if (path.includes('CRYPTO') || /^(BTC|ETH|SOL|XRP|BNB|ADA|DOGE|LTC|DOT|AVAX)/.test(sym)) return 'CRYPTO';
    if (path.includes('METAL') || /^(XAU|XAG|XPT|XPD)/.test(sym)) return 'METALS';
    if (path.includes('IND') || /^(US30|US100|US500|USTEC|NAS100|SPX|UK100|GER40|DE40|JP225|HK50|AUS200)/.test(sym)) return 'INDICES';
    if (path.includes('FOREX') || /^(EUR|GBP|USD|JPY|AUD|NZD|CAD|CHF){2}/.test(sym.replace(/[MC]$/i, ''))) return 'FOREX';
    return 'OTHER';
  }

  function renderMaAssetDetail(symObj) {
    const box = document.getElementById('ma-asset-detail');
    if (!box) return;
    if (!symObj) {
      box.classList.add('hidden');
      box.innerHTML = '';
      return;
    }
    const sym = String(symObj.symbol || symObj.name || '');
    const typ = classifyMaAssetType(symObj);
    const desc = String(symObj.description || symObj.path || symObj.category || 'MT5 Symbol');
    const bid = symObj.bid != null ? Number(symObj.bid) : null;
    const ask = symObj.ask != null ? Number(symObj.ask) : null;
    const spread = symObj.spread != null ? Number(symObj.spread) : null;
    const digits = symObj.digits != null ? Number(symObj.digits) : '—';
    const runningClients = (state.clients || []).filter((c) => {
      const syms = Array.isArray(c.symbols) && c.symbols.length ? c.symbols : [c.symbol];
      return String(c.status || '').toUpperCase() === 'RUNNING' && syms.some((s) => String(s || '').toUpperCase() === sym.toUpperCase());
    });
    const statusBadge = runningClients.length > 0
      ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-800">Algo Running (${runningClients.length})</span>`
      : `<span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">Idle / Ready</span>`;

    box.classList.remove('hidden');
    box.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-indigo-200/70">
        <div class="flex flex-wrap items-center gap-2">
          <span class="text-sm font-extrabold font-mono text-slate-900">${esc(sym)}</span>
          <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-mono text-[10px] font-bold">${esc(typ)}</span>
          ${statusBadge}
        </div>
        <span class="text-[11px] font-mono text-slate-500">${esc(desc)}</span>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2.5 text-xs font-mono">
        <div><span class="text-[10px] text-slate-400 font-sans block">Bid</span><strong class="text-slate-900">${bid != null ? bid : '—'}</strong></div>
        <div><span class="text-[10px] text-slate-400 font-sans block">Ask</span><strong class="text-slate-900">${ask != null ? ask : '—'}</strong></div>
        <div><span class="text-[10px] text-slate-400 font-sans block">Spread</span><strong class="text-slate-900">${spread != null ? spread : '—'}</strong></div>
        <div><span class="text-[10px] text-slate-400 font-sans block">Digits</span><strong class="text-slate-900">${esc(digits)}</strong></div>
      </div>
      <div class="flex flex-wrap items-center gap-2 pt-3 mt-2.5 border-t border-indigo-100">
        <button type="button" onclick="window.QuantApp && window.QuantApp.switchTab('manual-trade')" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold transition">Open in Manual Trade &rarr;</button>
        <button type="button" onclick="window.QuantApp && window.QuantApp.switchTab('algo-clients')" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-white hover:bg-indigo-50 text-indigo-700 text-[11px] font-bold transition">View Algo Clients &rarr;</button>
      </div>
    `;
  }

  function renderMaAssets() {
    const listEl = document.getElementById('ma-asset-list');
    const countPill = document.getElementById('ma-asset-count-pill');
    const tabsEl = document.getElementById('ma-asset-type-tabs');
    if (!listEl) return;

    const all = Array.isArray(state.maAssets) ? state.maAssets : [];
    const q = String(state.maAssetSearch || '').trim().toUpperCase();
    const activeType = state.maAssetType || 'ALL';

    if (tabsEl) {
      tabsEl.querySelectorAll('[data-ma-asset-type]').forEach((btn) => {
        const t = btn.getAttribute('data-ma-asset-type');
        const isAct = t === activeType;
        btn.className = isAct
          ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-900 text-white transition'
          : 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition';
      });
    }

    const filtered = all.filter((item) => {
      const sym = String(item.symbol || item.name || '').toUpperCase();
      if (!sym) return false;
      if (activeType !== 'ALL' && classifyMaAssetType(item) !== activeType) return false;
      if (q && !sym.includes(q) && !String(item.description || '').toUpperCase().includes(q)) return false;
      return true;
    });

    if (countPill) countPill.textContent = `${filtered.length} Asset${filtered.length === 1 ? '' : 's'}`;

    if (!filtered.length) {
      listEl.innerHTML = '<div class="text-xs font-mono text-slate-400 py-2">No matching assets found for this filter.</div>';
      renderMaAssetDetail(null);
      return;
    }

    if (!state.maSelectedSymbol || !filtered.some((x) => String(x.symbol || x.name) === state.maSelectedSymbol)) {
      state.maSelectedSymbol = String(filtered[0].symbol || filtered[0].name);
    }

    listEl.innerHTML = filtered.map((item) => {
      const sym = String(item.symbol || item.name);
      const isSel = sym === state.maSelectedSymbol;
      return `<button type="button" data-ma-select-sym="${esc(sym)}" class="px-2.5 py-1.5 rounded-lg border font-mono text-xs font-bold transition ${isSel ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'}">${esc(sym)}</button>`;
    }).join('');

    listEl.querySelectorAll('[data-ma-select-sym]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.maSelectedSymbol = btn.getAttribute('data-ma-select-sym') || '';
        renderMaAssets();
      });
    });

    const selObj = filtered.find((x) => String(x.symbol || x.name) === state.maSelectedSymbol) || filtered[0];
    renderMaAssetDetail(selObj);
  }

  async function loadMarketAnalysis() {
    const loader = document.getElementById('market-analysis-loading');
    const listEl = document.getElementById('market-analysis-list');
    if (!loader || !listEl) return;
    loader.classList.remove('hidden');
    if (!state.marketAnalysisLoaded) listEl.classList.add('hidden');
    try {
      const [res, symRes] = await Promise.all([
        api('/market-analysis'),
        api('/mt5/symbols').catch(() => ({ data: [] })),
      ]);
      state.marketAnalysis = Array.isArray(res.data) ? res.data : [];
      state.maAssets = Array.isArray(symRes.data) ? symRes.data : [];
      state.marketAnalysisLoaded = true;
      renderMaAssets();
      renderMarketAnalysis();
    } catch (err) {
      showToast(err.message || 'Failed to load Market Analysis templates', true);
      listEl.innerHTML = `<section class="card"><div class="empty-banner">${esc(err.message)}</div></section>`;
    } finally {
      loader.classList.add('hidden');
      listEl.classList.remove('hidden');
    }
  }

  function buildDailyDrawdownBlueprintHtml(m) {
    const cfg = m.default_config || {};
    if (m.model_id !== 'daily_trade_safeguard') {
      return buildGenericBlueprintCardHtml(m, 'dd');
    }
    const hr = parseInt(cfg.reset_hour_bdt ?? 3, 10);
    const maxT = parseInt(cfg.max_trades_daily ?? 6, 10);
    const maxL = parseInt(cfg.max_daily_losses ?? 4, 10);
    const minT = parseInt(cfg.min_trades_for_win_rate ?? 5, 10);
    const minWr = Number(cfg.min_win_rate_pct ?? 40.0);

    return `
      <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-sm sm:text-base font-extrabold text-slate-900">${esc(m.display_name)}</h3>
              <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[11px] font-mono font-semibold text-slate-600">${esc(m.model_id)}</span>
              <span class="pill pill-emerald">Code Blueprint</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">${esc(m.description || '')}</p>
          </div>
          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors" data-use-blueprint="dd" data-model-id="${esc(m.model_id)}">Use in Backtest &rarr;</button>
            <button type="button" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm transition-colors" data-use-algo-blueprint="dd" data-model-id="${esc(m.model_id)}">Use in New Algo Client &rarr;</button>
          </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Auto Daily Reset</div><div class="text-sm sm:text-base font-extrabold font-mono text-indigo-600 mt-1">${esc(fmtBdtHour(hr))}</div><div class="text-[11px] text-slate-500 mt-0.5">Asia/Dhaka (UTC+6)</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Max Trades Daily</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">${esc(maxT)} / day</div><div class="text-[11px] text-slate-500 mt-0.5">Pauses until next reset</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Max Daily Losses</div><div class="text-sm sm:text-base font-extrabold font-mono text-rose-600 mt-1">${esc(maxL)} losses</div><div class="text-[11px] text-slate-500 mt-0.5">Daily loss-count lockout</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">WR Check After</div><div class="text-sm sm:text-base font-extrabold font-mono text-slate-900 mt-1">${esc(minT)} trades</div><div class="text-[11px] text-slate-500 mt-0.5">Minimum sample size</div></div>
          <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 p-3"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Min Win Rate</div><div class="text-sm sm:text-base font-extrabold font-mono text-emerald-600 mt-1">${esc(minWr)}%</div><div class="text-[11px] text-slate-500 mt-0.5">Pauses if WR drops below</div></div>
        </div>
        <div class="pt-3 border-t border-slate-100 text-[11px] font-mono text-slate-400">
          Read-only code default synced: ${esc(fmtIsoToBdt(m.updated_at))} · Customize per Backtest / Algo run
        </div>
      </section>`;
  }

  function renderDailyDrawdown() {
    const listEl = document.getElementById('daily-drawdown-list');
    const countPill = document.getElementById('dd-count-pill');
    const models = state.dailyDrawdown || [];
    countPill.textContent = `${models.length} Blueprint${models.length === 1 ? '' : 's'}`;
    countPill.className = models.length > 0 ? 'pill pill-emerald' : 'pill pill-amber';
    if (models.length === 0) {
      listEl.innerHTML = `<section class="card"><div class="empty-banner">No daily drawdown blueprints synced yet from <code>quant/daily_drawdown/</code>.</div></section>`;
      return;
    }
    listEl.innerHTML = models.map((m) => buildDailyDrawdownBlueprintHtml(m)).join('');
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

  const WORKSPACE_STORAGE_KEY = 'quant_workspace_v1';
  const WORKSPACES = {
    capital: {
      label: 'Capital',
      primaryTab: 'capital-allocation',
      tabs: ['capital-allocation', 'capital-weekly', 'capital-pnl', 'capital-forecast', 'capital-yearly', 'capital-profit-bucket', 'capital-profit-payout', 'capital-account', 'capital-analytics', 'drawdown-control', 'bar-watch', 'notifications', 'capital-app-setup'],
      sheetTabs: ['capital-forecast', 'capital-yearly', 'capital-profit-payout', 'capital-account', 'capital-analytics', 'drawdown-control', 'bar-watch', 'notifications', 'capital-app-setup'],
    },
    algo: {
      label: 'Algo',
      primaryTab: 'algo-clients',
      tabs: ['algo-clients', 'algo-analytics', 'backtest', 'strategies', 'market-analysis', 'risk-models', 'daily-drawdown'],
      sheetTabs: ['market-analysis', 'risk-models', 'daily-drawdown'],
    },
    manual: {
      label: 'Manual',
      primaryTab: 'trigger-radar',
      tabs: ['trigger-radar', 'manual-trade', 'manual-workspace', 'manual-analytics', 'market-analysis', 'risk-models', 'daily-drawdown'],
      sheetTabs: ['trigger-radar', 'risk-models', 'daily-drawdown'],
    },
    invest: {
      label: 'Invest',
      primaryTab: 'investment-home',
      tabs: ['investment-home', 'investment-analytics', 'investment-history', 'investment-long-term', 'investment-analysis-long', 'investment-mid-term', 'investment-analysis-mid', 'investment-short-term', 'investment-analysis-short'],
      sheetTabs: ['investment-mid-term', 'investment-short-term', 'investment-analysis-long', 'investment-analysis-mid', 'investment-analysis-short', 'investment-history'],
    },
    hedge: {
      label: 'Hedge',
      primaryTab: 'hedge-home',
      tabs: ['hedge-home', 'hedge-strategies', 'hedge-analytics'],
      sheetTabs: [],
    },
    vps: {
      label: 'VPS',
      primaryTab: 'noc',
      tabs: ['noc', 'console', 'admins'],
      sheetTabs: [],
    },
  };

  const TAB_URL_MAP = {
    'capital-app-setup': '/capital-app-setup',
    'capital-allocation': '/capital-allocation',
    'capital-pnl': '/capital-pnl',
    'capital-forecast': '/capital-forecast',
    'capital-weekly': '/capital-weekly',
    'capital-yearly': '/capital-yearly',
    'capital-profit-bucket': '/capital-profit-bucket',
    'capital-profit-payout': '/capital-profit-payout',
    'capital-account': '/capital-account',
    'capital-analytics': '/capital-analytics',
    'drawdown-control': '/drawdown-control',
    'bar-watch': '/bar-watch',
    'notifications': '/notifications',
    'investment-home': '/investment-home',
    'investment-long-term': '/investment-long-term',
    'investment-analysis-long': '/investment-analysis-long',
    'investment-mid-term': '/investment-mid-term',
    'investment-analysis-mid': '/investment-analysis-mid',
    'investment-short-term': '/investment-short-term',
    'investment-analysis-short': '/investment-analysis-short',
    'investment-analytics': '/investment-analytics',
    'investment-history': '/investment-history',
    'hedge-home': '/hedge-home',
    'hedge-strategies': '/hedge-strategies',
    'hedge-analytics': '/hedge-analytics',
    'noc': '/',
    'manual-trade': '/manual-trade',
    'manual-analytics': '/manual-analytics',
    'trigger-radar': '/trigger-radar',
    'manual-workspace': '/manual-workspace',
    'algo-clients': '/algo-clients',
    'algo-analytics': '/algo-analytics',
    'backtest': '/backtest',
    'strategies': '/strategies',
    'market-analysis': '/market-analysis',
    'risk-models': '/risk-models',
    'daily-drawdown': '/daily-drawdown',
    'console': '/console',
    'admins': '/admins',
  };
  const TAB_TITLE_MAP = {
    'capital-app-setup': 'Core Settings',
    'capital-allocation': 'Capital Allocation',
    'capital-pnl': 'Time-Based PnL',
    'capital-forecast': 'PnL % & Forecast',
    'capital-weekly': 'Weekly PnL %',
    'capital-yearly': 'Yearly PnL %',
    'capital-profit-bucket': 'Profit Bucket',
    'capital-profit-payout': 'Payouts',
    'capital-account': 'Account & Balance Health',
    'capital-analytics': 'Account Analytics',
    'drawdown-control': 'Drawdown Control',
    'bar-watch': 'Bar Watch',
    'notifications': 'Notifications',
    'investment-home': 'Investment Home',
    'investment-long-term': 'Long-Term Portfolio',
    'investment-analysis-long': 'Long-Term Analysis & Simulator',
    'investment-mid-term': 'Mid-Term Portfolio',
    'investment-analysis-mid': 'Mid-Term Analysis & Simulator',
    'investment-short-term': 'Short-Term Portfolio',
    'investment-analysis-short': 'Short-Term Analysis & Simulator',
    'investment-analytics': 'Investment Analytics',
    'investment-history': 'Investment History',
    'hedge-home': 'Hedge Trading Desk',
    'hedge-strategies': 'Hedge Strategies & Simulator',
    'hedge-analytics': 'Hedge Analytics',
    'noc': 'VPS Overview',
    'manual-trade': 'Manual Trade',
    'manual-analytics': 'Manual Analytics',
    'trigger-radar': 'Trigger Radar',
    'manual-workspace': 'Daily Workspace',
    'algo-clients': 'Algo Clients',
    'algo-analytics': 'Algo Analytics',
    'backtest': 'Backtest Engine',
    'strategies': 'Strategies (Blueprints)',
    'market-analysis': 'Market Analysis (Indicators)',
    'risk-models': 'Risk Models (Blueprints)',
    'daily-drawdown': 'Daily Drawdown (Blueprints)',
    'console': 'Live Backend Console',
    'admins': 'Admin Access Control',
  };
  const CAPITAL_LIKE_TABS = new Set([
    'capital-app-setup',
    'capital-allocation',
    'capital-pnl',
    'capital-forecast',
    'capital-weekly',
    'capital-yearly',
    'capital-profit-bucket',
    'capital-profit-payout',
    'capital-account',
    'capital-analytics',
    'drawdown-control',
    'bar-watch',
    'notifications',
  ]);
  const INVEST_TABS = new Set([
    'investment-home',
    'investment-long-term',
    'investment-analysis-long',
    'investment-mid-term',
    'investment-analysis-mid',
    'investment-short-term',
    'investment-analysis-short',
    'investment-analytics',
    'investment-history',
  ]);
  const HEDGE_TABS = new Set([
    'hedge-home',
    'hedge-strategies',
    'hedge-analytics',
  ]);

  function resolveWorkspaceForTab(tabName, preferredWs) {
    if (preferredWs && WORKSPACES[preferredWs] && WORKSPACES[preferredWs].tabs.includes(tabName)) {
      return preferredWs;
    }
    const stored = (() => {
      try { return localStorage.getItem(WORKSPACE_STORAGE_KEY) || ''; } catch (_) { return ''; }
    })();
    if (stored && WORKSPACES[stored] && WORKSPACES[stored].tabs.includes(tabName)) {
      return stored;
    }
    for (const [wsKey, cfg] of Object.entries(WORKSPACES)) {
      if (cfg.tabs.includes(tabName)) return wsKey;
    }
    return 'vps';
  }

  function applyWorkspaceUI(wsKey) {
    const ws = WORKSPACES[wsKey] || WORKSPACES.vps;
    // 1) Highlight Workspace switcher pills (Desktop sidebar + Mobile header)
    document.querySelectorAll('[data-workspace]').forEach((btn) => {
      const active = btn.dataset.workspace === wsKey;
      btn.setAttribute('aria-selected', String(active));
      btn.classList.toggle('bg-white', active);
      btn.classList.toggle('text-indigo-700', active);
      btn.classList.toggle('shadow-xs', active);
      btn.classList.toggle('font-bold', active);
      btn.classList.toggle('border-slate-200/80', active);
      btn.classList.toggle('text-slate-500', !active);
      btn.classList.toggle('hover:text-slate-900', !active);
      btn.classList.toggle('font-semibold', !active);
      btn.classList.toggle('border-transparent', !active);
    });

    // 2) Filter Desktop Sidebar items & hide empty nav groups
    document.querySelectorAll('.tw-nav-item[data-workspaces]').forEach((btn) => {
      const allowed = String(btn.dataset.workspaces || '').split(/\s+/).filter(Boolean);
      btn.classList.toggle('hidden', !allowed.includes(wsKey));
    });
    document.querySelectorAll('[data-nav-group]').forEach((grp) => {
      const visibleItems = grp.querySelectorAll('.tw-nav-item[data-workspaces]:not(.hidden)');
      grp.classList.toggle('hidden', visibleItems.length === 0);
    });

    // 3) Filter Mobile Bottom Nav items & Mobile More Sheet items
    document.querySelectorAll('.tw-bnav-item[data-bnav-workspaces]').forEach((btn) => {
      const allowed = String(btn.dataset.bnavWorkspaces || '').split(/\s+/).filter(Boolean);
      btn.classList.toggle('hidden', !allowed.includes(wsKey));
    });
    document.querySelectorAll('.tw-sheet-item[data-sheet-workspaces]').forEach((btn) => {
      const allowed = String(btn.dataset.sheetWorkspaces || '').split(/\s+/).filter(Boolean);
      btn.classList.toggle('hidden', !allowed.includes(wsKey));
    });

    // 4) Reveal sidebar & mobile bottom nav once workspace filtering is complete (prevents FOUC flash)
    const dNav = document.getElementById('desktop-nav');
    if (dNav) dNav.setAttribute('data-nav-ready', '1');
    const mNav = document.getElementById('mobile-bottom-nav');
    if (mNav) mNav.setAttribute('data-bnav-ready', '1');

    // 5) Update desktop breadcrumb workspace badge
    const worldEl = document.getElementById('workspace-world-label');
    if (worldEl) worldEl.textContent = ws.label;
  }

  function setWorkspace(wsKey, opts = {}) {
    const validWs = WORKSPACES[wsKey] ? wsKey : 'capital';
    state.activeWorkspace = validWs;
    try { localStorage.setItem(WORKSPACE_STORAGE_KEY, validWs); } catch (_) {}
    applyWorkspaceUI(validWs);

    // Close mobile More sheet on workspace switch
    const moreSheet = document.getElementById('mobile-more-sheet');
    const moreBtn = document.getElementById('btn-mobile-more');
    if (moreSheet) moreSheet.classList.add('hidden');
    if (moreBtn) moreBtn.setAttribute('aria-expanded', 'false');

    if (opts.autoNavigate !== false) {
      const targetTab = WORKSPACES[validWs].primaryTab;
      if (state.activeTab !== targetTab) {
        switchToTab(targetTab);
        loadTabData(targetTab);
      }
    }
  }

  function loadTabData(tab) {
    if (CAPITAL_LIKE_TABS.has(tab) && window.CapitalAnalyticsUI && typeof window.CapitalAnalyticsUI.onOpen === 'function') {
      window.CapitalAnalyticsUI.onOpen(tab);
    }
    if (INVEST_TABS.has(tab) && window.InvestmentUI && typeof window.InvestmentUI.onOpen === 'function') {
      window.InvestmentUI.onOpen(tab);
    }
    if (HEDGE_TABS.has(tab) && window.HedgeUI && typeof window.HedgeUI.onOpen === 'function') {
      window.HedgeUI.onOpen(tab);
    }
    if (tab === 'manual-trade' || tab === 'manual-analytics') {
      if (window.ManualTradeUI) window.ManualTradeUI.onOpen();
      if (window.CapitalAnalyticsUI && typeof window.CapitalAnalyticsUI.onManualOpen === 'function') window.CapitalAnalyticsUI.onManualOpen();
    }
    if (tab === 'trigger-radar' && window.ManualTradeUI && typeof window.ManualTradeUI.onRadarOpen === 'function') window.ManualTradeUI.onRadarOpen();
    if (tab === 'manual-workspace' && window.ManualWorkspaceUI && typeof window.ManualWorkspaceUI.onOpen === 'function') window.ManualWorkspaceUI.onOpen();
    if (tab === 'algo-clients' && window.AlgoClientsUI) window.AlgoClientsUI.onOpen();
    if (tab === 'algo-analytics' && window.AlgoAnalyticsUI) window.AlgoAnalyticsUI.onOpen();
    if (tab === 'backtest' && window.BacktestUI) window.BacktestUI.onOpen();
    if (tab === 'strategies') loadStrategies();
    if (tab === 'market-analysis') loadMarketAnalysis();
    if (tab === 'risk-models') {
      loadRiskModels();
      loadPositionSizers();
    }
    if (tab === 'daily-drawdown') loadDailyDrawdown();
    if (tab === 'console' && window.ConsoleUI) window.ConsoleUI.onOpen();
    if (tab === 'admins') loadAdmins();
  }

  function switchToTab(tabName, opts = {}) {
    const validTab = TAB_URL_MAP[tabName] ? tabName : 'noc';
    state.activeTab = validTab;

    const matchedWs = resolveWorkspaceForTab(validTab, state.activeWorkspace);
    setWorkspace(matchedWs, { autoNavigate: false });

    document.querySelectorAll('[data-tab]').forEach((b) => b.classList.toggle('active', b.dataset.tab === validTab));
    const moreBtn = document.getElementById('btn-mobile-more');
    const wsCfg = WORKSPACES[matchedWs] || WORKSPACES.vps;
    if (moreBtn) moreBtn.classList.toggle('active', wsCfg.sheetTabs.includes(validTab));

    const title = TAB_TITLE_MAP[validTab] || 'VPS Overview';
    const pageTitleEl = document.getElementById('workspace-page-title');
    if (pageTitleEl) pageTitleEl.textContent = title;
    const mobSubEl = document.getElementById('mobile-page-subtitle');
    if (mobSubEl) mobSubEl.textContent = `${title} · E40-70`;
    document.title = `${title} — LyQuant`;

    ['capital-app-setup', 'capital-allocation', 'capital-pnl', 'capital-forecast', 'capital-weekly', 'capital-yearly', 'capital-profit-bucket', 'capital-profit-payout', 'capital-account', 'capital-analytics', 'drawdown-control', 'bar-watch', 'notifications', 'investment-home', 'investment-long-term', 'investment-analysis-long', 'investment-mid-term', 'investment-analysis-mid', 'investment-short-term', 'investment-analysis-short', 'investment-analytics', 'investment-history', 'hedge-home', 'hedge-strategies', 'hedge-analytics'].forEach((id) => {
      const el = document.getElementById(`tab-${id}`);
      if (el) el.classList.toggle('hidden', validTab !== id);
    });
    const manStripEl = document.getElementById('manual-budget-strip');
    if (manStripEl) manStripEl.classList.toggle('hidden', validTab !== 'manual-trade');
    document.getElementById('tab-noc').classList.toggle('hidden', validTab !== 'noc');
    const mtTabEl = document.getElementById('tab-manual-trade');
    if (mtTabEl) mtTabEl.classList.toggle('hidden', validTab !== 'manual-trade');
    const mtaTabEl = document.getElementById('tab-manual-analytics');
    if (mtaTabEl) mtaTabEl.classList.toggle('hidden', validTab !== 'manual-analytics');
    const trTabEl = document.getElementById('tab-trigger-radar');
    if (trTabEl) trTabEl.classList.toggle('hidden', validTab !== 'trigger-radar');
    const mwTabEl = document.getElementById('tab-manual-workspace');
    if (mwTabEl) mwTabEl.classList.toggle('hidden', validTab !== 'manual-workspace');
    document.getElementById('tab-algo-clients').classList.toggle('hidden', validTab !== 'algo-clients');
    const aaTabEl = document.getElementById('tab-algo-analytics');
    if (aaTabEl) aaTabEl.classList.toggle('hidden', validTab !== 'algo-analytics');
    document.getElementById('tab-backtest').classList.toggle('hidden', validTab !== 'backtest');
    document.getElementById('tab-strategies').classList.toggle('hidden', validTab !== 'strategies');
    const maTabEl = document.getElementById('tab-market-analysis');
    if (maTabEl) maTabEl.classList.toggle('hidden', validTab !== 'market-analysis');
    document.getElementById('tab-risk-models').classList.toggle('hidden', validTab !== 'risk-models');
    document.getElementById('tab-daily-drawdown').classList.toggle('hidden', validTab !== 'daily-drawdown');
    document.getElementById('tab-console').classList.toggle('hidden', validTab !== 'console');
    document.getElementById('tab-admins').classList.toggle('hidden', validTab !== 'admins');
    if (!CAPITAL_LIKE_TABS.has(validTab) && window.CapitalAnalyticsUI && typeof window.CapitalAnalyticsUI.onLeave === 'function') window.CapitalAnalyticsUI.onLeave();
    if (!INVEST_TABS.has(validTab) && window.InvestmentUI && typeof window.InvestmentUI.onLeave === 'function') window.InvestmentUI.onLeave();
    if (!HEDGE_TABS.has(validTab) && window.HedgeUI && typeof window.HedgeUI.onLeave === 'function') window.HedgeUI.onLeave();
    if (validTab !== 'manual-trade' && validTab !== 'manual-analytics') {
      if (window.ManualTradeUI) window.ManualTradeUI.onLeave();
      if (window.CapitalAnalyticsUI && typeof window.CapitalAnalyticsUI.onManualLeave === 'function') window.CapitalAnalyticsUI.onManualLeave();
    }
    if (validTab !== 'trigger-radar' && window.ManualTradeUI && typeof window.ManualTradeUI.onRadarLeave === 'function') window.ManualTradeUI.onRadarLeave();
    if (validTab !== 'manual-workspace' && window.ManualWorkspaceUI && typeof window.ManualWorkspaceUI.onLeave === 'function') window.ManualWorkspaceUI.onLeave();
    if (validTab !== 'algo-clients' && window.AlgoClientsUI) window.AlgoClientsUI.onLeave();
    if (validTab !== 'algo-analytics' && window.AlgoAnalyticsUI) window.AlgoAnalyticsUI.onLeave();
    if (validTab !== 'console' && window.ConsoleUI) window.ConsoleUI.onLeave();

    if (opts.pushUrl !== false && window.history && window.history.pushState) {
      const targetUrl = TAB_URL_MAP[validTab];
      if (window.location.pathname !== targetUrl) {
        window.history.pushState({ tab: validTab }, '', targetUrl);
      }
    }
  }

  function resolveTabFromUrl() {
    const cleanPath = (window.location.pathname || '/').replace(/^\/+|\/+$/g, '').toLowerCase();
    if (cleanPath && cleanPath !== 'index.php' && cleanPath !== 'vps-overview' && TAB_URL_MAP[cleanPath]) {
      return cleanPath;
    }
    const qsPage = (new URLSearchParams(window.location.search).get('page') || '').toLowerCase();
    if (qsPage && TAB_URL_MAP[qsPage]) return qsPage;
    const bodyInit = (document.body.dataset.initialTab || '').toLowerCase();
    return TAB_URL_MAP[bodyInit] ? bodyInit : 'capital-allocation';
  }

  window.addEventListener('popstate', () => {
    const tab = resolveTabFromUrl();
    switchToTab(tab, { pushUrl: false });
    loadTabData(tab);
  });

  // ---------- Event Wiring ----------
  document.querySelectorAll('[data-workspace]').forEach((btn) => {
    btn.addEventListener('click', () => {
      setWorkspace(btn.dataset.workspace, { autoNavigate: true });
    });
  });

  document.querySelectorAll('[data-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const tab = btn.dataset.tab;
      switchToTab(tab);
      loadTabData(tab);
    });
  });

  // Clicking "Use in Backtest ->" or "Use in New Algo Client ->" on any Read-Only Blueprint
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-go-capital]')) {
      setWorkspace('capital', { autoNavigate: true });
      return;
    }
    const bpBtn = e.target.closest('[data-use-blueprint]');
    if (bpBtn) {
      switchToTab('backtest');
      if (window.BacktestUI) window.BacktestUI.startWizardWithBlueprint(bpBtn.dataset.useBlueprint, bpBtn.dataset.modelId);
      return;
    }
    const acBtn = e.target.closest('[data-use-algo-blueprint]');
    if (acBtn) {
      switchToTab('algo-clients');
      if (window.AlgoClientsUI) window.AlgoClientsUI.startWizardWithBlueprint(acBtn.dataset.useAlgoBlueprint, acBtn.dataset.modelId);
    }
  });

  // Expose minimal shared helpers for modular Backtest & Algo Clients UI
  window.QuantShared = {
    api,
    esc,
    showToast,
    fmtMoney,
    fmtDuration,
    fmtLiveTimer,
    fmtBdtTime,
    fmtIsoToBdt,
    fmtBdtHour,
    setWorkspace,
    switchToTab: (tab) => { switchToTab(tab); loadTabData(tab); },
    getLiveBalanceUsd: () => {
      const mc = state.vps && state.vps.mt5_connection;
      if (!mc) return null;
      const val = Number(mc.balance_usd ?? mc.balance);
      return Number.isFinite(val) && val > 0 ? val : null;
    },
    getVpsHealth: () => {
      const s = state.vps;
      if (!s) return { loaded: false, online: true, state: 'CHECKING', offlineSeconds: 0 };
      const lastHb = Number(s.last_heartbeat_unix || 0);
      const serverNow = Math.floor(Date.now() / 1000) + state.serverOffsetSec;
      const elapsed = lastHb > 0 ? Math.max(0, serverNow - lastHb) : Number(s.offline_seconds || 0);
      const offSec = Math.max(Number(s.offline_seconds || 0), elapsed);
      const computed = String(s.computed_state || '').toUpperCase();
      const raw = String(s.raw_vps_status || '').toUpperCase();
      const sc = String(s.state_code || '').toUpperCase();
      const sleepStates = ['OFFLINE', 'NIGHT_SLEEP', 'POWER_CUT_SLEEP', 'LOW_BATTERY_SHUTDOWN'];
      const isOnline = computed === 'ONLINE' && offSec <= 25 && !sleepStates.includes(raw);
      let label = computed || raw || 'OFFLINE';
      if (!isOnline) {
        if (raw === 'LOW_BATTERY_SHUTDOWN') label = 'LOW_BATTERY_SHUTDOWN';
        else if (raw === 'NIGHT_SLEEP' || sc === 'NIGHT_SLEEP') label = 'NIGHT_SLEEP';
        else if (raw === 'POWER_CUT_SLEEP' || sc === 'POWER_CUT_SLEEP') label = 'POWER_CUT_SLEEP';
        else if (offSec > 25) label = 'OFFLINE';
      }
      return { loaded: true, online: isOnline, state: label, offlineSeconds: offSec, raw: s };
    },
  };

  document.getElementById('btn-refresh-risk-models').addEventListener('click', () => loadRiskModels());
  document.getElementById('btn-refresh-position-sizers').addEventListener('click', () => loadPositionSizers());
  document.getElementById('btn-refresh-strategies').addEventListener('click', () => loadStrategies());
  const stratViewToggleEl = document.getElementById('strat-view-toggle');
  if (stratViewToggleEl) {
    stratViewToggleEl.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-strat-view]');
      if (!btn) return;
      stratViewMode = btn.dataset.stratView;
      stratViewToggleEl.querySelectorAll('[data-strat-view]').forEach((b) => {
        const active = b === btn;
        b.className = active
          ? 'px-2.5 py-1 rounded-lg bg-white shadow-xs text-[11px] font-bold text-slate-900'
          : 'px-2.5 py-1 rounded-lg text-[11px] font-semibold text-slate-500 hover:text-slate-800';
      });
      renderStrategies();
    });
  }
  document.getElementById('btn-refresh-daily-drawdown').addEventListener('click', () => loadDailyDrawdown());
  const btnRefreshMa = document.getElementById('btn-refresh-market-analysis');
  if (btnRefreshMa) btnRefreshMa.addEventListener('click', () => loadMarketAnalysis());
  const maTypeTabs = document.getElementById('ma-asset-type-tabs');
  if (maTypeTabs) {
    maTypeTabs.querySelectorAll('[data-ma-asset-type]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.maAssetType = btn.getAttribute('data-ma-asset-type') || 'ALL';
        renderMaAssets();
      });
    });
  }
  const maAssetSearch = document.getElementById('ma-asset-search');
  if (maAssetSearch) {
    maAssetSearch.addEventListener('input', () => {
      state.maAssetSearch = maAssetSearch.value || '';
      renderMaAssets();
    });
  }
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-open-live-tracking-tab]')) {
      switchToTab('algo-clients');
      loadTabData('algo-clients');
    }
  });

  document.getElementById('btn-logout').addEventListener('click', async () => {
    try { await api('/auth/logout', { method: 'POST', body: {} }); } catch (_) {}
    localStorage.removeItem('quant_token');
    localStorage.removeItem('quant_admin');
    document.cookie = 'quant_logged_in=; path=/; max-age=0; SameSite=Lax';
    window.location.replace('/home');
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

  // Custom VPS Schedule Editor (AM/PM · synced with Core-VPS v2.1.0)
  const vpsEditSchedBtn = document.getElementById('btn-vps-edit-sched');
  const vpsSchedEditor = document.getElementById('vps-sched-editor');
  const setVpsPickerFromMin = (prefix, mins) => {
    const m = ((Number(mins) || 0) % 1440 + 1440) % 1440;
    const h24 = Math.floor(m / 60);
    const mm = m % 60;
    const ap = h24 < 12 ? 'AM' : 'PM';
    const h12 = (h24 % 12) || 12;
    const hrEl = document.getElementById(`vps-sched-${prefix}-hr`);
    const minEl = document.getElementById(`vps-sched-${prefix}-min`);
    const apEl = document.getElementById(`vps-sched-${prefix}-ap`);
    if (hrEl) hrEl.value = String(h12);
    if (minEl) {
      const mmStr = String(mm).padStart(2, '0');
      if (!Array.from(minEl.options).some((o) => o.value === mmStr)) {
        const opt = document.createElement('option');
        opt.value = mmStr;
        opt.textContent = mmStr;
        minEl.appendChild(opt);
      }
      minEl.value = mmStr;
    }
    if (apEl) apEl.value = ap;
  };
  if (vpsEditSchedBtn && vpsSchedEditor) {
    vpsEditSchedBtn.addEventListener('click', () => {
      const hidden = vpsSchedEditor.classList.toggle('hidden');
      vpsEditSchedBtn.textContent = hidden ? 'Edit Schedule ▾' : 'Edit Schedule ▴';
      if (!hidden && state.vps) {
        const vs = state.vps.vps_schedule || (state.vps.core_vps && state.vps.core_vps.schedule) || { start_min: 600, end_min: 1320 };
        setVpsPickerFromMin('start', vs.start_min);
        setVpsPickerFromMin('end', vs.end_min);
      }
    });
  }
  document.querySelectorAll('[data-vps-sched-preset]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const parts = String(btn.dataset.vpsSchedPreset || '').split('|');
      const applyP = (prefix, str) => {
        const m = String(str || '').trim().match(/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i);
        if (!m) return;
        const hrEl = document.getElementById(`vps-sched-${prefix}-hr`);
        const minEl = document.getElementById(`vps-sched-${prefix}-min`);
        const apEl = document.getElementById(`vps-sched-${prefix}-ap`);
        if (hrEl) hrEl.value = String(Number(m[1]));
        if (minEl) minEl.value = m[2];
        if (apEl) apEl.value = m[3].toUpperCase();
      };
      applyP('start', parts[0]);
      applyP('end', parts[1]);
    });
  });
  const vpsSaveSchedBtn = document.getElementById('btn-vps-save-sched');
  if (vpsSaveSchedBtn) {
    vpsSaveSchedBtn.addEventListener('click', async () => {
      const readP = (prefix) => `${document.getElementById(`vps-sched-${prefix}-hr`).value}:${document.getElementById(`vps-sched-${prefix}-min`).value} ${document.getElementById(`vps-sched-${prefix}-ap`).value}`;
      const start_time = readP('start');
      const end_time = readP('end');
      vpsSaveSchedBtn.disabled = true;
      const origTxt = vpsSaveSchedBtn.textContent;
      vpsSaveSchedBtn.textContent = 'Saving...';
      try {
        const res = await api('/vps/schedule', {
          method: 'POST',
          body: { start_time, end_time, switch_to_scheduled: true },
        });
        showToast((res && res.message) || `Schedule saved (${start_time}–${end_time})`);
        if (vpsSchedEditor && !vpsSchedEditor.classList.contains('hidden')) {
          vpsSchedEditor.classList.add('hidden');
          if (vpsEditSchedBtn) vpsEditSchedBtn.textContent = 'Edit Schedule ▾';
        }
        pollStatus();
        if (res && res.data && res.data.command && res.data.command.id) {
          trackCommand(res.data.command.id);
        }
      } catch (err) {
        showToast(err.message || 'Failed to save schedule', true);
      } finally {
        vpsSaveSchedBtn.disabled = false;
        vpsSaveSchedBtn.textContent = origTxt;
      }
    });
  }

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

  // ---------- VPS Dual-Tab Switcher (Core VPS vs Trading Engine) ----------
  function switchVpsSubtab(subtab) {
    const corePane = document.getElementById('vps-subtab-core');
    const tradingPane = document.getElementById('vps-subtab-trading');
    const coreBtn = document.getElementById('vps-subtab-btn-core');
    const tradingBtn = document.getElementById('vps-subtab-btn-trading');
    if (!corePane || !tradingPane || !coreBtn || !tradingBtn) return;
    const isCore = subtab !== 'trading';
    corePane.classList.toggle('hidden', !isCore);
    tradingPane.classList.toggle('hidden', isCore);
    coreBtn.className = isCore
      ? 'px-3.5 py-2 rounded-lg text-xs font-semibold bg-white text-indigo-700 shadow-sm border border-slate-200/80 transition'
      : 'px-3.5 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 border border-transparent transition';
    tradingBtn.className = !isCore
      ? 'px-3.5 py-2 rounded-lg text-xs font-semibold bg-white text-indigo-700 shadow-sm border border-slate-200/80 transition'
      : 'px-3.5 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 border border-transparent transition';
  }
  const vpsCoreTabBtn = document.getElementById('vps-subtab-btn-core');
  const vpsTradingTabBtn = document.getElementById('vps-subtab-btn-trading');
  if (vpsCoreTabBtn) vpsCoreTabBtn.addEventListener('click', () => switchVpsSubtab('core'));
  if (vpsTradingTabBtn) vpsTradingTabBtn.addEventListener('click', () => switchVpsSubtab('trading'));

  // ---------- Boot ----------
  (async function init() {
    try {
      await api('/auth/me', { method: 'POST', body: {} });
    } catch (_) {
      return;
    }
    const initialTab = resolveTabFromUrl();
    switchToTab(initialTab, { pushUrl: false });
    await pollStatus();
    if (initialTab !== 'noc') {
      loadTabData(initialTab);
    }
    state.pollTimer = setInterval(pollStatus, 3000);
    state.tickTimer = setInterval(renderLiveHeaderClock, 1000);
  })();
})();
