(function () {
  'use strict';

  const ui = {
    open: false,
    activeTab: '',
    snapshot: null,
    selectedBasketId: null,
    builderAllocations: [],
    simHorizon: '1Y',
    simChart: null,
    simSeries: {},
    pollTimer: null,
    eventsBound: false,
    reviewCheckins: null,
    reviewClockOffsetSec: 0,
  };

  function S() {
    return window.QuantShared || {};
  }

  function esc(v) {
    return S().esc ? S().esc(v) : String(v ?? '');
  }

  function fmtUsd(v) {
    const n = Number(v || 0);
    if (!Number.isFinite(n)) return '$0.00';
    const sign = n < 0 ? '-' : '';
    return `${sign}$${Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function fmtSignedUsd(v) {
    const n = Number(v || 0);
    if (!Number.isFinite(n)) return '$0.00';
    const sign = n > 0 ? '+' : (n < 0 ? '-' : '');
    return `${sign}$${Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function setText(id, txt) {
    const el = document.getElementById(id);
    if (el) el.textContent = String(txt);
  }

  function parseIsoMs(isoStr) {
    if (!isoStr) return NaN;
    let s = String(isoStr).trim();
    if (!s) return NaN;
    // Normalize space separator & truncate microseconds (>3 fractional digits) for Safari/WebView compatibility
    s = s.replace(' ', 'T').replace(/(\.\d{3})\d+/, '$1');
    if (!/[zZ]|[+-]\d{2}:?\d{2}$/.test(s)) s += 'Z';
    return Date.parse(s);
  }

  function fmtElapsedIso(isoStr) {
    const t = parseIsoMs(isoStr);
    if (!Number.isFinite(t)) return '0s';
    const sec = Math.max(0, Math.floor((Date.now() - t) / 1000));
    const d = Math.floor(sec / 86400);
    const h = Math.floor((sec % 86400) / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    if (d > 0) return `${d}d ${h}h ${m}m`;
    if (h > 0) return `${h}h ${m}m ${s}s`;
    if (m > 0) return `${m}m ${s}s`;
    return `${s}s`;
  }

  function refreshAllElapsedTimers() {
    document.querySelectorAll('[data-elapsed-since]').forEach((el) => {
      const iso = el.getAttribute('data-elapsed-since');
      const prefix = el.getAttribute('data-elapsed-prefix') || '';
      const suffix = el.getAttribute('data-elapsed-suffix') || '';
      el.textContent = iso ? `${prefix}${fmtElapsedIso(iso)}${suffix}` : `${prefix}0s${suffix}`;
    });
    renderReviewCheckins();
  }

  function syncReviewCheckinsData(rc) {
    if (!rc || typeof rc !== 'object') return;
    ui.reviewCheckins = rc;
    const srvNow = Number(rc.server_now_unix || 0);
    if (srvNow > 0) {
      ui.reviewClockOffsetSec = srvNow - (Date.now() / 1000);
    }
  }

  function fmtReviewDur(totalSec) {
    const sec = Math.max(0, Math.floor(Number(totalSec || 0)));
    const d = Math.floor(sec / 86400);
    const h = Math.floor((sec % 86400) / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    if (d > 0) return `${d}d ${h}h ${m}m`;
    if (h > 0) return `${h}h ${m}m ${s}s`;
    if (m > 0) return `${m}m ${s}s`;
    return `${s}s`;
  }

  function fmtBdtShort(unixSec) {
    try {
      return new Date(Number(unixSec) * 1000).toLocaleString('en-US', {
        timeZone: 'Asia/Dhaka',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
      });
    } catch (_) {
      return new Date(Number(unixSec) * 1000).toLocaleString();
    }
  }

  function renderReviewCheckins() {
    const overallEl = document.getElementById('inv-review-overall-pill');
    if (!overallEl) return;
    const tiers = (ui.reviewCheckins && ui.reviewCheckins.tiers) || {};
    const nowUnix = Math.floor((Date.now() / 1000) + (ui.reviewClockOffsetSec || 0));
    const defs = [
      { key: 'long_term', days: 30, barCls: 'bg-indigo-600', textCls: 'text-indigo-700' },
      { key: 'mid_term', days: 15, barCls: 'bg-emerald-600', textCls: 'text-emerald-700' },
      { key: 'short_term', days: 7, barCls: 'bg-amber-500', textCls: 'text-amber-700' },
    ];
    let dueCount = 0;
    let startedCount = 0;

    defs.forEach((def) => {
      const row = tiers[def.key] || {};
      const intervalDays = Number(row.interval_days || def.days);
      const lastUnix = Number(row.last_checkin_unix || 0);
      const count = Number(row.checkin_count || 0);
      const badgeEl = document.getElementById(`inv-rev-badge-${def.key}`);
      const elapsedEl = document.getElementById(`inv-rev-elapsed-${def.key}`);
      const nextEl = document.getElementById(`inv-rev-next-${def.key}`);
      const dateEl = document.getElementById(`inv-rev-date-${def.key}`);
      const countEl = document.getElementById(`inv-rev-count-${def.key}`);
      const barEl = document.getElementById(`inv-rev-bar-${def.key}`);

      if (countEl) countEl.textContent = `#${count} check-in${count === 1 ? '' : 's'}`;

      if (!lastUnix) {
        if (badgeEl) {
          badgeEl.textContent = 'Not Started';
          badgeEl.className = 'px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[9px] font-bold uppercase text-slate-600';
        }
        if (elapsedEl) elapsedEl.textContent = 'Not checked yet';
        if (nextEl) {
          nextEl.textContent = `Every ${intervalDays}d cycle`;
          nextEl.className = 'text-slate-500';
        }
        if (dateEl) dateEl.textContent = 'Last: Never';
        if (barEl) {
          barEl.style.width = '0%';
          barEl.className = `h-full rounded-full ${def.barCls} transition-all duration-300`;
        }
        return;
      }

      startedCount += 1;
      const elapsedSec = Math.max(0, nowUnix - lastUnix);
      const intervalSec = Math.max(86400, intervalDays * 86400);
      const remSec = intervalSec - elapsedSec;
      const pct = Math.min(100, Math.max(0, (elapsedSec / intervalSec) * 100));

      if (elapsedEl) elapsedEl.textContent = `${fmtReviewDur(elapsedSec)} ago`;
      if (dateEl) dateEl.textContent = `Last: ${fmtBdtShort(lastUnix)} BDT`;

      if (remSec <= 0) {
        dueCount += 1;
        if (badgeEl) {
          badgeEl.textContent = 'Review Due';
          badgeEl.className = 'px-2 py-0.5 rounded bg-rose-100 border border-rose-300 font-mono text-[9px] font-bold uppercase text-rose-700';
        }
        if (nextEl) {
          nextEl.textContent = `Overdue ${fmtReviewDur(Math.abs(remSec))}`;
          nextEl.className = 'text-rose-600';
        }
        if (barEl) {
          barEl.style.width = '100%';
          barEl.className = 'h-full rounded-full bg-rose-600 transition-all duration-300';
        }
      } else if (pct >= 80) {
        if (badgeEl) {
          badgeEl.textContent = 'Due Soon';
          badgeEl.className = 'px-2 py-0.5 rounded bg-amber-100 border border-amber-300 font-mono text-[9px] font-bold uppercase text-amber-800';
        }
        if (nextEl) {
          nextEl.textContent = `In ${fmtReviewDur(remSec)}`;
          nextEl.className = 'text-amber-700';
        }
        if (barEl) {
          barEl.style.width = `${pct.toFixed(1)}%`;
          barEl.className = 'h-full rounded-full bg-amber-500 transition-all duration-300';
        }
      } else {
        if (badgeEl) {
          badgeEl.textContent = 'On Track';
          badgeEl.className = 'px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[9px] font-bold uppercase text-emerald-700';
        }
        if (nextEl) {
          nextEl.textContent = `In ${fmtReviewDur(remSec)}`;
          nextEl.className = def.textCls;
        }
        if (barEl) {
          barEl.style.width = `${pct.toFixed(1)}%`;
          barEl.className = `h-full rounded-full ${def.barCls} transition-all duration-300`;
        }
      }
    });

    if (dueCount > 0) {
      overallEl.textContent = `${dueCount} Review Due`;
      overallEl.className = 'px-2 py-0.5 rounded bg-rose-100 border border-rose-300 font-mono text-[10px] font-bold text-rose-700';
    } else if (startedCount === 0) {
      overallEl.textContent = 'Click Check In to Start';
      overallEl.className = 'px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600';
    } else {
      overallEl.textContent = `All On Track (${startedCount}/3)`;
      overallEl.className = 'px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700';
    }
  }

  async function submitReviewCheckin(tier, triggerBtn) {
    if (!S().api) return;
    const labels = { long_term: 'Long-Term (30d)', mid_term: 'Mid-Term (15d)', short_term: 'Short-Term (7d)' };
    return withBtnLoader(triggerBtn, async () => {
      try {
        const res = await S().api('/investment/review-checkin', {
          method: 'POST',
          body: { tier },
        });
        if (res && res.data && res.data.review_checkins) {
          syncReviewCheckinsData(res.data.review_checkins);
          renderReviewCheckins();
        }
        if (S().showToast) {
          S().showToast(`${labels[tier] || tier} review checked in!`);
        }
      } catch (err) {
        if (S().showToast) S().showToast(err.message || 'Check-in failed', true);
      }
    }, 'Saving…');
  }

  function fmtEtaDays(days) {
    const d = Number(days || 0);
    if (!Number.isFinite(d) || d <= 0) return '~1d';
    if (d < 1.0) return `~${d.toFixed(1)}d`;
    if (d < 21.0) return `~${Math.round(d)}d`;
    if (d < 60.0) return `~${(d / 7).toFixed(1)}w`;
    return `~${(d / 30).toFixed(1)}m`;
  }

  function interpolateEta(rangeEta, targetPct) {
    if (!rangeEta || !Array.isArray(rangeEta.eta_curve) || !rangeEta.eta_curve.length) return null;
    const pct = Math.max(0.1, Number(targetPct || 1.0));
    const curve = rangeEta.eta_curve;
    const tr = Math.max(0.1, Number(rangeEta.avg_daily_tr_pct || 1.0));
    const calPerBar = Math.max(1.0, Number(rangeEta.cal_per_bar || 1.3));
    if (pct <= Number(curve[0].pct)) {
      const p0 = curve[0];
      const r = pct / Math.max(0.1, Number(p0.pct));
      const f = Math.max(0.5, Number(p0.fast_days) * r);
      const t = Math.max(f, Number(p0.typical_days) * r);
      const s = Math.max(t, Number(p0.slow_days) * r);
      return { fast_days: f, typical_days: t, slow_days: s, hit_count: Number(p0.hit_count || 0), estimated: Boolean(p0.estimated) };
    }
    const last = curve[curve.length - 1];
    if (pct >= Number(last.pct)) {
      const typ = Math.max(Number(last.typical_days), Math.pow(pct / tr, 1.4) * calPerBar);
      return { fast_days: Math.max(0.5, typ * 0.55), typical_days: typ, slow_days: typ * 1.65, hit_count: Number(last.hit_count || 0), estimated: true };
    }
    for (let i = 0; i < curve.length - 1; i++) {
      const a = curve[i];
      const b = curve[i + 1];
      const pa = Number(a.pct);
      const pb = Number(b.pct);
      if (pct >= pa && pct <= pb) {
        const w = (pct - pa) / Math.max(1e-9, pb - pa);
        const f = Number(a.fast_days) + w * (Number(b.fast_days) - Number(a.fast_days));
        const t = Math.max(f, Number(a.typical_days) + w * (Number(b.typical_days) - Number(a.typical_days)));
        const s = Math.max(t, Number(a.slow_days) + w * (Number(b.slow_days) - Number(a.slow_days)));
        const hc = Math.round(Number(a.hit_count || 0) * (1 - w) + Number(b.hit_count || 0) * w);
        return { fast_days: f, typical_days: t, slow_days: s, hit_count: hc, estimated: Boolean(a.estimated || b.estimated) };
      }
    }
    return last;
  }

  function getAssetRangeEta(symbol) {
    const sym = String(symbol || '').toUpperCase();
    const list = (ui.snapshot && Array.isArray(ui.snapshot.assets)) ? ui.snapshot.assets : [];
    const found = list.find((x) => String(x.base_symbol || '').toUpperCase() === sym);
    return (found && found.range_eta) || null;
  }

  function renderSvgDonut(containerId, slices, centerLabel) {
    const el = document.getElementById(containerId);
    if (!el) return;
    const total = slices.reduce((acc, s) => acc + Math.max(0, Number(s.value || 0)), 0) || 1;
    const r = 56;
    const cx = 75;
    const cy = 75;
    const circ = 2 * Math.PI * r;
    let offset = 0;

    const arcs = slices.map((s) => {
      const val = Math.max(0, Number(s.value || 0));
      const frac = val / total;
      const dash = frac * circ;
      const svgArc = `<circle cx="${cx}" cy="${cy}" r="${r}" fill="transparent" stroke="${s.color}" stroke-width="20" stroke-dasharray="${dash.toFixed(2)} ${(circ - dash).toFixed(2)}" stroke-dashoffset="${(-offset).toFixed(2)}" transform="rotate(-90 ${cx} ${cy})" />`;
      offset += dash;
      return svgArc;
    }).join('');

    el.innerHTML = `
      <svg viewBox="0 0 150 150" class="w-full h-full">
        <circle cx="${cx}" cy="${cy}" r="${r}" fill="transparent" stroke="#f1f5f9" stroke-width="20" />
        ${arcs}
        <text x="${cx}" y="${cy - 2}" text-anchor="middle" class="fill-slate-900 font-mono text-[13px] font-extrabold">${esc(centerLabel)}</text>
        <text x="${cx}" y="${cy + 14}" text-anchor="middle" class="fill-slate-400 font-sans text-[9px] font-semibold">Allocation</text>
      </svg>`;
  }

  const SPINNER_SVG = '<svg class="inline-block w-3.5 h-3.5 mr-1 animate-spin align-text-bottom" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>';

  function resolveTriggerBtn(explicitBtn) {
    if (explicitBtn && explicitBtn.tagName) return explicitBtn;
    const ae = document.activeElement;
    if (ae && (ae.tagName === 'BUTTON' || (ae.tagName === 'INPUT' && ae.type === 'submit'))) return ae;
    return null;
  }

  async function withBtnLoader(btnOrNull, fn, label = 'Working…') {
    const btn = resolveTriggerBtn(btnOrNull);
    if (!btn || btn.dataset.loading === '1') return fn();
    const origHtml = btn.innerHTML;
    const origDisabled = btn.disabled;
    btn.dataset.loading = '1';
    btn.disabled = true;
    btn.classList.add('opacity-70', 'cursor-wait');
    btn.innerHTML = `${SPINNER_SVG}<span>${esc(label)}</span>`;
    try {
      return await fn();
    } finally {
      btn.disabled = origDisabled;
      btn.classList.remove('opacity-70', 'cursor-wait');
      btn.innerHTML = origHtml;
      delete btn.dataset.loading;
    }
  }

  async function loadSnapshot(silent = false, triggerBtn = null) {
    if (!S().api) return;
    const run = async () => {
      try {
        const res = await S().api('/investment/snapshot');
        if (res && res.data) {
          ui.snapshot = res.data.snapshot || {};
          if (res.data.review_checkins) syncReviewCheckinsData(res.data.review_checkins);
          renderAll();
        }
      } catch (err) {
        if (!silent && S().showToast) S().showToast(err.message || 'Failed loading investment snapshot', true);
      }
    };
    return silent ? run() : withBtnLoader(triggerBtn, run, 'Syncing…');
  }

  async function sendCmd(action, payload = {}, toastMsg = null, triggerBtn = null) {
    return withBtnLoader(triggerBtn, async () => {
      try {
        const res = await S().api('/investment/command', {
          method: 'POST',
          body: { action, payload },
        });
        const cmdId = res && res.data && res.data.command ? Number(res.data.command.id) : 0;
        let finalCmd = null;
        for (let i = 0; i < 10; i++) {
          await new Promise((r) => setTimeout(r, 700));
          const snapRes = await S().api('/investment/snapshot');
          if (snapRes && snapRes.data) {
            ui.snapshot = snapRes.data.snapshot || {};
            renderAll();
            const rec = snapRes.data.recent_commands || [];
            const hit = cmdId ? rec.find((c) => Number(c.id) === cmdId) : null;
            if (hit && hit.status && hit.status !== 'PENDING') {
              finalCmd = hit;
              break;
            }
          }
        }
        if (S().showToast) {
          if (finalCmd && finalCmd.status === 'FAILED') {
            S().showToast(finalCmd.message || `${action} failed on VPS`, true);
          } else if (finalCmd && finalCmd.status === 'DONE') {
            S().showToast(finalCmd.message || toastMsg || `${action} completed`);
          } else {
            S().showToast(toastMsg || (res && res.message) || `Queued ${action}`);
          }
        }
        return res;
      } catch (err) {
        if (S().showToast) S().showToast(err.message || `Command ${action} failed`, true);
        return null;
      }
    }, action.includes('analyze') ? 'Scanning…' : 'Executing…');
  }

  function renderAll() {
    const snap = ui.snapshot || {};
    const invBudget = Number(snap.investment_budget_usd || 0);
    const tier = snap.tier_config || { long_term_pct: 50, medium_range_pct: 30, short_term_pct: 20 };
    const tStatsAll = snap.tier_stats || {};
    const ltStats = tStatsAll.LONG_TERM || {};
    const ltBase = Number(ltStats.budget_usd ?? tier.long_term_budget_usd ?? (invBudget * (Number(tier.long_term_pct || 50) / 100)));
    const ltTierCap = Number(ltStats.tier_cap_usd ?? ltBase);
    const ltHeld = Number(ltStats.held_risk_usd ?? ltStats.allocated_usd ?? snap.long_term_allocated_usd ?? 0);
    const ltBuf = Number(ltStats.profit_buffer_usd ?? Math.max(0, Number(ltStats.floating_pnl_usd || 0)));
    const ltEq = Number(ltStats.live_equity_usd ?? ltStats.equity_usd ?? ltTierCap);
    const ltAvail = Number(ltStats.available_cap_usd ?? ltStats.remaining_usd ?? Math.max(0, ltEq - ltHeld));

    const totalInvAllocated = Number(ltHeld)
      + Number((tStatsAll.MID_TERM && (tStatsAll.MID_TERM.held_risk_usd ?? tStatsAll.MID_TERM.allocated_usd)) || snap.mid_term_allocated_usd || 0)
      + Number((tStatsAll.SHORT_TERM && (tStatsAll.SHORT_TERM.held_risk_usd ?? tStatsAll.SHORT_TERM.allocated_usd)) || snap.short_term_allocated_usd || 0);

    setText('inv-last-updated', `Updated ${new Date().toLocaleTimeString()}`);

    // Investment Home Budget Bar (starts 100% FULL; deducts Held Risk across all 3 tiers)
    const invRem = Math.max(0, invBudget - totalInvAllocated);
    const invAvailPct = invBudget > 0 ? Math.max(0, Math.min(100, (invRem / invBudget) * 100)) : 0;
    setText('inv-budget-summary', `Available Balance: ${fmtUsd(invRem)} / ${fmtUsd(invBudget)} (${invAvailPct.toFixed(1)}% Full · -${fmtUsd(totalInvAllocated)} Held Risk)`);
    setText('inv-budget-remaining', `${fmtUsd(invRem)} Available`);
    const invBar = document.getElementById('inv-budget-bar');
    if (invBar) {
      invBar.style.width = `${invAvailPct.toFixed(1)}%`;
      invBar.className = `h-full rounded-full transition-all duration-300 ${invAvailPct < 15 ? 'bg-rose-600' : invAvailPct < 35 ? 'bg-amber-500' : 'bg-emerald-600'}`;
    }

    // Tier Split Donut & Inputs
    const ltInp = document.getElementById('inv-tier-lt');
    const mrInp = document.getElementById('inv-tier-mr');
    const stInp = document.getElementById('inv-tier-st');
    if (ltInp && document.activeElement !== ltInp) ltInp.value = String(tier.long_term_pct ?? 50);
    if (mrInp && document.activeElement !== mrInp) mrInp.value = String(tier.medium_range_pct ?? 30);
    if (stInp && document.activeElement !== stInp) stInp.value = String(tier.short_term_pct ?? 20);
    updateTierPreview();

    // Asset List + Guided Slot Select
    const assets = Array.isArray(snap.assets) ? snap.assets : [];
    renderAssetList(assets);
    renderCorrelationHeatmap(snap.last_correlation || { symbols: [], matrix: [] });

    // Long-Term Tier Capital & Profit Buffer Strip (Progress Bar starts 100% FULL & deducts Held Risk)
    const ltAvailPct = ltEq > 0 ? Math.max(0, Math.min(100, (ltAvail / ltEq) * 100)) : 0;
    setText('lt-stat-tier-cap', fmtUsd(ltTierCap));
    setText('lt-stat-held-risk', fmtUsd(ltHeld));
    setText('lt-stat-profit-buffer', `+${fmtUsd(ltBuf)}`);
    setText('lt-stat-live-equity', fmtUsd(ltEq));
    setText('lt-stat-available-cap', fmtUsd(ltAvail));
    setText('lt-tier-budget-summary', `Available Balance: ${fmtUsd(ltAvail)} / ${fmtUsd(ltEq)} (${ltAvailPct.toFixed(1)}% Full · -${fmtUsd(ltHeld)} Held Risk)`);
    setText('lt-tier-budget-remaining', `${fmtUsd(ltAvail)} Remaining`);
    const ltBar = document.getElementById('lt-tier-budget-bar');
    if (ltBar) {
      ltBar.style.width = `${ltAvailPct.toFixed(1)}%`;
      ltBar.className = `h-full rounded-full transition-all duration-300 ${ltAvailPct < 15 ? 'bg-rose-600' : ltAvailPct < 35 ? 'bg-amber-500' : 'bg-emerald-600'}`;
    }

    renderLongTermBaskets(snap);
    renderTierTimingAndEvents(snap, 'LONG_TERM', 'lt');
    renderAnalysisAndBuilder(snap);
    renderPhase23AndAnalytics(snap);
    renderReviewCheckins();
  }

  function updateTierPreview() {
    const snap = ui.snapshot || {};
    const invBudget = Number(snap.investment_budget_usd || 0);
    const lt = parseFloat((document.getElementById('inv-tier-lt') || {}).value) || 0;
    const mr = parseFloat((document.getElementById('inv-tier-mr') || {}).value) || 0;
    const st = parseFloat((document.getElementById('inv-tier-st') || {}).value) || 0;
    const sum = lt + mr + st;

    setText('inv-tier-lt-usd', fmtUsd(invBudget * (lt / 100)));
    setText('inv-tier-mr-usd', fmtUsd(invBudget * (mr / 100)));
    setText('inv-tier-st-usd', fmtUsd(invBudget * (st / 100)));

    const pill = document.getElementById('inv-tier-total-pill');
    if (pill) {
      const ok = Math.abs(sum - 100) <= 0.1;
      pill.textContent = `Total: ${sum.toFixed(0)}%`;
      pill.className = ok
        ? 'px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700'
        : 'px-2 py-0.5 rounded bg-rose-50 border border-rose-200 font-mono text-[10px] font-bold text-rose-700';
    }

    renderSvgDonut('inv-tier-donut', [
      { value: lt, color: '#4f46e5' },
      { value: mr, color: '#059669' },
      { value: st, color: '#f59e0b' },
    ], `${lt.toFixed(0)}/${mr.toFixed(0)}/${st.toFixed(0)}`);
  }

  function renderAssetList(assets) {
    const wrap = document.getElementById('inv-assets-list');
    const sel = document.getElementById('lt-open-symbol');
    if (sel) {
      const prev = sel.value;
      sel.innerHTML = assets.map((a) => `<option value="${esc(a.base_symbol)}">${esc(a.base_symbol)} (${esc(a.mt5_symbol)})</option>`).join('');
      if (prev) sel.value = prev;
    }
    if (!wrap) return;
    if (!assets.length) {
      wrap.innerHTML = `<div class="py-4 text-center text-slate-400">No assets in Asset List. Click "Sync 18 Core".</div>`;
      return;
    }
    wrap.innerHTML = assets.map((a) => `
      <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border border-slate-200/80 bg-slate-50/50">
        <div class="flex items-center gap-2 min-w-0">
          <strong class="text-slate-900">${esc(a.base_symbol)}</strong>
          <span class="text-[10px] text-slate-400">${esc(a.mt5_symbol)}</span>
          <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[9px] text-slate-600">${esc(a.cluster_tag)}</span>
        </div>
        <button type="button" data-inv-del-asset="${esc(a.base_symbol)}" class="px-1.5 py-0.5 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-bold">✕</button>
      </div>`).join('');
  }

  function renderCorrelationHeatmap(corr) {
    const wrap = document.getElementById('inv-corr-heatmap');
    if (!wrap) return;
    const syms = Array.isArray(corr.symbols) ? corr.symbols : [];
    const mat = Array.isArray(corr.matrix) ? corr.matrix : [];
    if (!syms.length || !mat.length) {
      wrap.innerHTML = `<div class="py-6 text-center text-slate-400">Click "Refresh Matrix" to compute D1 correlation heatmap across your Asset List.</div>`;
      return;
    }
    const maxShow = Math.min(syms.length, 10);
    const subSyms = syms.slice(0, maxShow);
    const cellCls = (val, same) => {
      if (same) return 'bg-slate-100 text-slate-500';
      if (val >= 0.75) return 'bg-rose-100 text-rose-800 font-bold';
      if (val >= 0.4) return 'bg-amber-50 text-amber-800';
      if (val <= -0.4) return 'bg-emerald-50 text-emerald-800';
      return 'bg-white text-slate-600';
    };

    wrap.innerHTML = `
      <table class="w-full border-collapse text-[10px] font-mono">
        <thead>
          <tr>
            <th class="p-1 text-left text-slate-400">D1</th>
            ${subSyms.map((s) => `<th class="p-1 text-center text-slate-700">${esc(s)}</th>`).join('')}
          </tr>
        </thead>
        <tbody>
          ${subSyms.map((s, i) => `
            <tr>
              <td class="p-1 font-bold text-slate-800 text-left">${esc(s)}</td>
              ${subSyms.map((_, j) => {
                const v = Number((mat[i] && mat[i][j]) ?? 0);
                return `<td class="p-1 border border-slate-100 text-center ${cellCls(v, i === j)}">${v.toFixed(2)}</td>`;
              }).join('')}
            </tr>`).join('')}
        </tbody>
      </table>`;
  }

  function fmtDurationBetween(startIso, endIso) {
    if (!startIso || !endIso) return '0s';
    const a = parseIsoMs(startIso);
    const b = parseIsoMs(endIso);
    if (!Number.isFinite(a) || !Number.isFinite(b) || b <= a) return '0s';
    const sec = Math.floor((b - a) / 1000);
    const d = Math.floor(sec / 86400);
    const h = Math.floor((sec % 86400) / 3600);
    const m = Math.floor((sec % 3600) / 60);
    if (d > 0) return `${d}d ${h}h`;
    if (h > 0) return `${h}h ${m}m`;
    return `${m}m ${sec % 60}s`;
  }

  function renderTierTimingAndEvents(snap, tierKey, prefix) {
    const timing = (snap.tier_timing && snap.tier_timing[tierKey]) || {};
    const startedAt = timing.started_at || '';
    const lastRebalAt = timing.last_rebalance_at || '';
    const lastSum = timing.last_event_summary || '';
    const events = Array.isArray(timing.events) ? timing.events : [];

    const pTimerEl = document.getElementById(`${prefix}-portfolio-timer`);
    if (pTimerEl) {
      if (startedAt) {
        pTimerEl.setAttribute('data-elapsed-since', startedAt);
        pTimerEl.setAttribute('data-elapsed-prefix', 'Elapsed: ');
        pTimerEl.setAttribute('data-elapsed-suffix', '');
        pTimerEl.textContent = `Elapsed: ${fmtElapsedIso(startedAt)}`;
      } else {
        pTimerEl.removeAttribute('data-elapsed-since');
        pTimerEl.textContent = 'Elapsed: Not Started';
      }
    }

    const rebalEl = document.getElementById(`${prefix}-last-rebalance-badge`);
    if (rebalEl) {
      if (lastRebalAt) {
        rebalEl.setAttribute('data-elapsed-since', lastRebalAt);
        rebalEl.setAttribute('data-elapsed-prefix', 'Last Rebalance: ');
        rebalEl.setAttribute('data-elapsed-suffix', ' ago');
        rebalEl.textContent = `Last Rebalance: ${fmtElapsedIso(lastRebalAt)} ago`;
        rebalEl.title = lastSum || '';
      } else {
        rebalEl.removeAttribute('data-elapsed-since');
        rebalEl.textContent = 'Last Rebalance: —';
      }
    }

    const startPill = document.getElementById(`${prefix}-started-at-pill`);
    if (startPill) {
      startPill.textContent = startedAt ? `Started: ${new Date(startedAt).toLocaleString()}` : 'Started: Not Started';
    }

    const tlEl = document.getElementById(`${prefix}-timeline-list`);
    if (tlEl) {
      if (!events.length) {
        tlEl.innerHTML = `<div class="py-3 text-center text-slate-400">No portfolio events recorded yet. Clock starts on first position open.</div>`;
      } else {
        tlEl.innerHTML = events.map((ev) => {
          const dt = ev.details || {};
          const evType = String(ev.event_type || 'EVENT');
          const badgeCls = evType === 'NEW_ENTRY' ? 'bg-indigo-100 text-indigo-800'
            : evType === 'HEDGE_LOCK' ? 'bg-amber-100 text-amber-900'
            : (evType === 'CLOSE' || evType === 'OFFSET_CLOSE') ? 'bg-rose-100 text-rose-800'
            : 'bg-emerald-100 text-emerald-800';
          const sinceStart = startedAt ? fmtDurationBetween(startedAt, ev.created_at) : '0s';
          const timeStr = ev.created_at ? new Date(ev.created_at).toLocaleString() : '';
          return `
            <div class="rounded-lg border border-slate-200 bg-slate-50/60 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-1.5 py-0.5 rounded font-bold text-[10px] ${badgeCls}">${esc(evType)}</span>
                <strong class="text-slate-900">${esc(ev.symbol || '')}</strong>
                <span class="text-slate-600">${esc(dt.summary || '')}</span>
              </div>
              <div class="text-slate-500 text-[10px]">
                <span>+${esc(sinceStart)} from start</span> · <span>${esc(timeStr)}</span>
              </div>
            </div>`;
        }).join('');
      }
    }
  }

  function renderLongTermBaskets(snap) {
    const baskets = Array.isArray(snap.baskets) ? snap.baskets : [];
    const ltBids = new Set(baskets.filter((b) => String(b.tier || 'LONG_TERM').toUpperCase() === 'LONG_TERM').map((b) => Number(b.id)));
    const firstLt = baskets.find((b) => String(b.tier || 'LONG_TERM').toUpperCase() === 'LONG_TERM');
    ui.selectedBasketId = firstLt ? Number(firstLt.id) : 0;

    const allPos = Array.isArray(snap.positions) ? snap.positions : [];
    const allHedges = Array.isArray(snap.hedges) ? snap.hedges : [];
    const posList = allPos.filter((p) => ltBids.has(Number(p.basket_id)));
    const hedgeList = allHedges.filter((h) => ltBids.has(Number(h.basket_id)));

    setText('lt-active-basket-title', `Active Long-Term Positions (${posList.length})`);
    setText('lt-slots-pill', `${posList.length} Active`);

    const slotsEl = document.getElementById('lt-active-slots');
    if (slotsEl) {
      if (!posList.length) {
        slotsEl.innerHTML = `<div class="py-6 text-slate-400">No active Long-Term positions. Use Guided Slot Entry on the right to open one.</div>`;
      } else {
        const totVal = posList.reduce((acc, p) => acc + Math.max(0, Number(p.current_value_usd || p.allocated_usd || 0)), 0) || 1;
        slotsEl.innerHTML = posList.map((p) => {
          const heldRisk = Number(p.allocated_risk_usd ?? p.allocated_usd ?? 0);
          const curVal = Number(p.current_value_usd || heldRisk);
          const curWt = ((curVal / totVal) * 100).toFixed(1);
          const pnl = Number(p.floating_pnl_usd || 0);
          const pmode = String(p.protection_mode || 'hedge').toLowerCase() === 'hard_sl' ? 'Hard SL' : 'Hedge Trigger';
          const trigPx = Number(p.trigger_price || 0);
          const dropPct = Number(p.drop_pct || 0);
          const openedTxt = p.opened_at ? new Date(p.opened_at).toLocaleString() : '—';
          return `
            <div class="rounded-xl border ${p.hedge_trigger_hit ? 'border-amber-400 bg-amber-50/50' : 'border-slate-200 bg-slate-50/50'} p-3 space-y-2 text-left">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                  <strong class="text-sm text-slate-900">${esc(p.symbol)}</strong>
                  <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold ${p.direction === 'BUY' ? 'bg-blue-100 text-blue-800' : 'bg-slate-900 text-white'}">${esc(p.direction)}</span>
                  <span class="text-[11px] text-slate-500">${esc(p.volume)}L @ ${esc(p.entry_price)}</span>
                  <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-700" data-elapsed-since="${esc(p.opened_at || '')}" data-elapsed-prefix="⏱ ">⏱ ${esc(fmtElapsedIso(p.opened_at))}</span>
                  ${p.hedge_trigger_hit ? `<span class="px-1.5 py-0.5 rounded bg-amber-500 text-white text-[9px] font-extrabold">HEDGE TRIGGER HIT</span>` : ''}
                </div>
                <strong class="text-xs ${pnl >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtSignedUsd(pnl)} · Swap ${fmtSignedUsd(p.swap_usd || 0)}</strong>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-600">
                <span>Held Risk: <strong class="text-amber-700">${fmtUsd(heldRisk)}</strong> (${dropPct ? `${dropPct}%` : '—'} · ${esc(pmode)}${trigPx > 0 ? ` @ ${trigPx}` : ''})</span>
                <span>Entered: ${esc(openedTxt)} (${curWt}%)</span>
              </div>
              <div class="h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                <div class="h-full bg-indigo-600" style="width:${Math.min(100, Number(curWt))}%"></div>
              </div>
              <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <button type="button" data-lt-pos-act="add" data-pos-id="${esc(p.id)}" class="px-2 py-1 rounded border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[10px] font-bold">+ Add</button>
                <button type="button" data-lt-pos-act="trim" data-pos-id="${esc(p.id)}" class="px-2 py-1 rounded border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[10px] font-bold">Trim 50%</button>
                <button type="button" data-lt-pos-act="hedge" data-pos-id="${esc(p.id)}" class="px-2 py-1 rounded border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-[10px] font-bold">Hedge Lock</button>
                <button type="button" data-lt-pos-act="close" data-pos-id="${esc(p.id)}" class="px-2 py-1 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[10px] font-bold">Close</button>
              </div>
            </div>`;
        }).join('');
      }
    }

    // Tier-Isolated Hedged / Locked Bucket
    renderTierHedgesBucket(snap, 'LONG_TERM', 'lt', hedgeList);
  }

  function renderTierHedgesBucket(snap, tierKey, prefix, hedgeList) {
    const tStats = (snap.tier_stats && snap.tier_stats[tierKey]) || {};
    const tierName = tierKey === 'LONG_TERM' ? 'Long-Term' : (tierKey === 'MID_TERM' ? 'Mid-Term' : 'Short-Term');
    const profitBuf = Number(tStats.profit_buffer_usd ?? Math.max(0, Number(tStats.floating_pnl_usd || 0)));
    const lockedLoss = Number(
      tStats.locked_hedge_loss_usd
      ?? hedgeList.reduce((acc, h) => {
        const net = Number(h.net_locked_pnl_usd ?? (Number(h.locked_pnl_usd || 0) !== 0 ? h.locked_pnl_usd : -Math.abs(Number(h.locked_loss_usd || 0))));
        return acc + (net < 0 ? Math.abs(net) : 0);
      }, 0)
    );
    const covPct = lockedLoss > 0 ? Math.min(100, (profitBuf / lockedLoss) * 100) : (profitBuf > 0 ? 100 : 0);
    const readyOffset = lockedLoss > 0 && profitBuf >= lockedLoss;

    setText(`${prefix}-hedge-count-pill`, `${hedgeList.length} Locked`);
    setText(`${prefix}-recovery-lbl`, `${tierName} Profit Buffer: +${fmtUsd(profitBuf)} vs Locked Loss: ${fmtUsd(lockedLoss)}`);
    const pctEl = document.getElementById(`${prefix}-recovery-pct`);
    if (pctEl) {
      pctEl.textContent = readyOffset ? '100% Covered · READY TO OFFSET' : `${covPct.toFixed(0)}% Covered`;
      pctEl.className = readyOffset ? 'text-emerald-700 font-extrabold' : 'text-emerald-700';
    }
    const recBar = document.getElementById(`${prefix}-recovery-bar`);
    if (recBar) {
      recBar.style.width = `${covPct.toFixed(1)}%`;
      recBar.className = `h-full rounded-full transition-all duration-300 ${readyOffset ? 'bg-emerald-600' : 'bg-indigo-600'}`;
    }

    const hedgesEl = document.getElementById(`${prefix}-hedges-list`);
    if (!hedgesEl) return;
    if (!hedgeList.length) {
      hedgesEl.innerHTML = `<div class="py-2 text-slate-400">No hedged / locked positions in ${esc(tierName)} bucket.</div>`;
      return;
    }

    hedgesEl.innerHTML = hedgeList.map((h) => {
      const netPnl = Number(h.net_locked_pnl_usd ?? (Number(h.locked_pnl_usd || 0) !== 0 ? h.locked_pnl_usd : -Math.abs(Number(h.locked_loss_usd || 0))));
      const swap = Number(h.live_swap_usd || 0);
      const relRisk = Number(h.released_risk_usd || 0);
      const hedgedTxt = h.hedged_at ? new Date(h.hedged_at).toLocaleString() : '—';
      const unlockAttr = prefix === 'lt' ? `data-lt-hedge-act="unlock" data-hedge-id="${esc(h.id)}"` : `data-inv-hdg="unlock_hedge:${esc(h.id)}"`;
      const offsetAttr = prefix === 'lt' ? `data-lt-hedge-act="offset" data-hedge-id="${esc(h.id)}"` : `data-inv-hdg="offset_close_hedge:${esc(h.id)}"`;
      return `
        <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-3 flex flex-wrap items-center justify-between gap-2 text-left">
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <strong class="text-slate-900">${esc(h.symbol)}</strong>
              <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-bold">${esc(h.original_direction)} + ${esc(h.hedge_direction)} (${esc(h.volume)}L)</span>
              ${relRisk > 0 ? `<span class="px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[9px] font-bold">Released +${fmtUsd(relRisk)} Risk</span>` : ''}
              <span class="px-1.5 py-0.5 rounded bg-white border border-amber-200 text-[10px] font-bold text-amber-900" data-elapsed-since="${esc(h.hedged_at || '')}" data-elapsed-prefix="⏱ ">⏱ ${esc(fmtElapsedIso(h.hedged_at))}</span>
            </div>
            <div class="text-[10px] text-slate-600 flex flex-wrap items-center gap-2">
              <span>Net Locked PnL: <strong class="${netPnl >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtSignedUsd(netPnl)}</strong></span>
              <span>· Swap: <strong>${fmtSignedUsd(swap)}</strong></span>
              <span>· Locked: ${esc(hedgedTxt)}</span>
            </div>
          </div>
          <div class="flex items-center gap-1.5">
            <button type="button" ${unlockAttr} class="px-2.5 py-1 rounded border border-indigo-200 bg-white hover:bg-indigo-50 text-indigo-700 text-[10px] font-bold">Unlock</button>
            <button type="button" ${offsetAttr} class="px-2.5 py-1 rounded border border-emerald-300 bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold">Offset Close</button>
          </div>
        </div>`;
    }).join('');
  }

  function renderAnalysisAndBuilder(snap) {
    const an = snap.last_analysis || {};
    const assets = Array.isArray(an.assets) ? an.assets : [];
    setText('an-inv-count-pill', `${assets.length} Assets`);

    const grid = document.getElementById('an-inv-asset-grid');
    if (grid) {
      if (!assets.length) {
        grid.innerHTML = `<div class="col-span-full py-6 text-center text-slate-400">Click "Run Quant + ML Scan" to analyze your active Asset List.</div>`;
      } else {
        grid.innerHTML = assets.map((a) => {
          const sc = Number(a.score || 0);
          const scCls = sc >= 70 ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : (sc >= 60 ? 'text-indigo-700 bg-indigo-50 border-indigo-200' : 'text-slate-600 bg-slate-100 border-slate-200');
          const re = getAssetRangeEta(a.symbol);
          const sug = (re && re.suggested_drop_pct) || null;
          const sugHtml = sug
            ? `<div class="col-span-2 pt-1 border-t border-slate-100 text-slate-600">Sug Drop (S/M/L): <strong class="text-indigo-700">${sug.short_term}% / ${sug.mid_term}% / ${sug.long_term}%</strong> · Daily TR: <strong>${re.avg_daily_tr_pct}%</strong></div>`
            : '';
          return `
            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3 space-y-2 text-left">
              <div class="flex items-center justify-between gap-2">
                <div>
                  <strong class="text-sm text-slate-900">${esc(a.symbol)}</strong>
                  <span class="ml-1 text-[10px] text-slate-500">${esc(a.cluster)}</span>
                </div>
                <span class="px-2 py-0.5 rounded border text-[10px] font-extrabold ${scCls}">Score ${sc.toFixed(1)}</span>
              </div>
              <div class="grid grid-cols-2 gap-1.5 text-[10px] bg-white rounded border border-slate-200/80 p-2">
                <div><span class="text-slate-400 block">TREND / ZONE</span><strong class="text-slate-800">${esc(a.macro_trend)} · ${esc(a.pullback_zone)}</strong></div>
                <div><span class="text-slate-400 block">ML TRENDING</span><strong class="text-indigo-700">${esc(a.trending_prob_pct)}% · Tail ${esc(a.tail_risk_score)}</strong></div>
                <div><span class="text-slate-400 block">60D MOM / VOL</span><strong class="text-slate-800">${Number(a.momentum_60d_pct) >= 0 ? '+' : ''}${esc(a.momentum_60d_pct)}% · ${esc(a.annual_vol_pct)}%</strong></div>
                <div><span class="text-slate-400 block">SWAP CARRY</span><strong class="${Number(a.swap_annual_est_pct) >= 0 ? 'text-emerald-700' : 'text-amber-700'}">${esc(a.swap_annual_est_pct)}% / yr</strong></div>
                ${sugHtml}
              </div>
            </div>`;
        }).join('');
      }
    }

    const sug = an.top5_suggestion || {};
    if (sug.summary) setText('an-inv-sug-summary', sug.summary);
    if (!ui.builderAllocations.length && Array.isArray(sug.picked) && sug.picked.length) {
      ui.builderAllocations = sug.picked.map((p) => ({
        symbol: p.symbol,
        weight_pct: Number(p.suggested_weight_pct || 16),
      }));
    }
    renderBuilderRows();
  }

  function renderBuilderRows() {
    const wrap = document.getElementById('inv-builder-rows');
    if (!wrap) return;
    if (!ui.builderAllocations.length) {
      wrap.innerHTML = `<div class="py-4 text-center text-slate-400">Run Quant+ML Scan or click "Load Top-5 Suggestion".</div>`;
      renderSvgDonut('inv-basket-donut', [{ value: 100, color: '#e2e8f0' }], '0%');
      return;
    }

    const colors = ['#4f46e5', '#059669', '#f59e0b', '#0ea5e9', '#ec4899'];
    const totalInv = ui.builderAllocations.reduce((acc, a) => acc + Math.max(0, Number(a.weight_pct || 0)), 0);
    const dryPct = Math.max(0, 100 - totalInv);
    const slices = ui.builderAllocations.map((a, i) => ({ value: Number(a.weight_pct || 0), color: colors[i % colors.length] }));
    if (dryPct > 0) slices.push({ value: dryPct, color: '#e2e8f0' });
    renderSvgDonut('inv-basket-donut', slices, `${totalInv.toFixed(0)}% Inv`);

    wrap.innerHTML = ui.builderAllocations.map((a, i) => `
      <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50/50">
        <div class="flex items-center gap-2">
          <span class="w-2.5 h-2.5 rounded-sm" style="background:${colors[i % colors.length]}"></span>
          <strong class="text-slate-900">${esc(a.symbol)}</strong>
        </div>
        <div class="flex items-center gap-2">
          <input type="number" step="1" min="1" max="35" data-builder-wt="${i}" value="${esc(a.weight_pct)}" class="w-16 px-2 py-1 rounded border border-slate-300 bg-white text-xs font-bold text-slate-900" />
          <span class="text-slate-500">%</span>
          <button type="button" data-builder-del="${i}" class="text-rose-600 font-bold text-xs px-1">✕</button>
        </div>
      </div>`).join('') + `<div class="text-[11px] text-slate-500 pt-1">Dry Powder Reserve: <strong>${dryPct.toFixed(1)}%</strong></div>`;
  }

  async function runSimulation(triggerBtn = null) {
    if (!S().api) return;
    return withBtnLoader(triggerBtn, async () => {
      const cap = parseFloat((document.getElementById('inv-sim-capital') || {}).value) || 1000;
      const allocs = ui.builderAllocations.length
        ? ui.builderAllocations
        : [{ symbol: 'US500', weight_pct: 40 }, { symbol: 'GBPNZD', weight_pct: 40 }];
      try {
        const res = await S().api('/investment/simulate', {
          method: 'POST',
          body: { tier: 'LONG_TERM', horizon: ui.simHorizon, initial_capital: cap, allocations: allocs },
        });
        if (res && res.data) {
          renderSimulation(res.data);
        }
      } catch (err) {
        if (S().showToast) S().showToast(err.message || 'Simulation failed', true);
      }
    }, 'Simulating…');
  }

  function renderSimulation(sim) {
    const scenarios = sim.scenarios || {};
    const order = [
      { key: 'base', label: 'Base', color: '#4f46e5' },
      { key: 'bull', label: 'Bull', color: '#059669' },
      { key: 'crash_blip', label: 'Crash (-15/-25%)', color: '#e11d48' },
      { key: 'choppy', label: 'Choppy + Swap', color: '#f59e0b' },
      { key: 'what_if_compare', label: 'What-If Equal', color: '#0ea5e9' },
    ];

    const cardsEl = document.getElementById('inv-sim-cards');
    if (cardsEl) {
      cardsEl.innerHTML = order.map((o) => {
        const s = scenarios[o.key];
        if (!s) return '';
        return `
          <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-1">
            <div class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-sm" style="background:${o.color}"></span>
              <strong class="text-slate-900 font-sans text-xs">${esc(o.label)}</strong>
            </div>
            <div class="text-sm font-extrabold text-slate-900">${fmtUsd(s.end_p50)} <span class="text-[10px] font-semibold ${s.return_p50_pct >= 0 ? 'text-emerald-700' : 'text-rose-700'}">(${s.return_p50_pct >= 0 ? '+' : ''}${s.return_p50_pct}%)</span></div>
            <div class="text-[10px] text-slate-500">P10–P90: ${fmtUsd(s.end_p10)} – ${fmtUsd(s.end_p90)}</div>
            <div class="text-[10px] text-slate-500">Max DD: <strong class="text-rose-700">-${s.max_drawdown_pct}%</strong> · Swap: ${fmtSignedUsd(s.cumulative_swap_usd)}</div>
          </div>`;
      }).join('');
    }

    const container = document.getElementById('inv-sim-chart');
    if (!container || typeof window.LightweightCharts === 'undefined') return;
    if (!ui.simChart) {
      ui.simChart = window.LightweightCharts.createChart(container, {
        width: container.clientWidth || 700,
        height: container.clientHeight || 290,
        layout: { background: { type: 'solid', color: '#ffffff' }, textColor: '#475569', fontFamily: 'JetBrains Mono, monospace' },
        grid: { vertLines: { color: '#f1f5f9' }, horzLines: { color: '#f1f5f9' } },
        rightPriceScale: { borderColor: '#e2e8f0' },
        timeScale: { borderColor: '#e2e8f0' },
      });
      order.forEach((o) => {
        ui.simSeries[o.key] = ui.simChart.addLineSeries({ color: o.color, lineWidth: 2, title: o.label });
      });
    } else if (container.clientWidth > 100) {
      ui.simChart.applyOptions({ width: container.clientWidth, height: container.clientHeight || 290 });
    }

    const baseUnix = Math.floor(Date.now() / 1000);
    order.forEach((o) => {
      const s = scenarios[o.key];
      if (!s || !Array.isArray(s.curve) || !ui.simSeries[o.key]) return;
      const pts = s.curve.map((c) => ({ time: baseUnix + Number(c.day) * 86400, value: Number(c.p50) }));
      ui.simSeries[o.key].setData(pts);
    });
    ui.simChart.timeScale().fitContent();
  }

  function bindEvents() {
    if (ui.eventsBound) return;
    ui.eventsBound = true;

    document.querySelectorAll('[data-inv-refresh]').forEach((b) => b.addEventListener('click', () => loadSnapshot(false)));
    document.querySelectorAll('[data-inv-go-lt]').forEach((b) => b.addEventListener('click', () => S().switchToTab && S().switchToTab('investment-long-term')));
    document.querySelectorAll('[data-inv-go-tab]').forEach((b) => b.addEventListener('click', () => {
      const targetTab = b.getAttribute('data-inv-go-tab');
      if (targetTab && S().switchToTab) S().switchToTab(targetTab);
    }));
    document.querySelectorAll('[data-inv-checkin]').forEach((b) => b.addEventListener('click', () => {
      const tier = b.getAttribute('data-inv-checkin');
      if (tier) submitReviewCheckin(tier, b);
    }));
    document.querySelectorAll('[data-inv-go-sim]').forEach((b) => b.addEventListener('click', () => S().switchToTab && S().switchToTab('investment-analysis-long')));
    document.querySelectorAll('[data-inv-run-analysis]').forEach((b) => b.addEventListener('click', () => sendCmd('analyze_long_term', {}, 'Quant + ML scan queued...')));

    ['inv-tier-lt', 'inv-tier-mr', 'inv-tier-st'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.addEventListener('input', updateTierPreview);
    });

    const tierForm = document.getElementById('form-inv-tier-split');
    if (tierForm) {
      tierForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const lt = parseFloat((document.getElementById('inv-tier-lt') || {}).value) || 0;
        const mr = parseFloat((document.getElementById('inv-tier-mr') || {}).value) || 0;
        const st = parseFloat((document.getElementById('inv-tier-st') || {}).value) || 0;
        await sendCmd('update_tier_split', { long_term_pct: lt, medium_range_pct: mr, short_term_pct: st });
      });
    }

    const addAssetForm = document.getElementById('form-inv-add-asset');
    if (addAssetForm) {
      addAssetForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const inp = document.getElementById('inv-add-asset-input');
        const sym = ((inp && inp.value) || '').trim().toUpperCase();
        if (!sym) return;
        await sendCmd('add_asset', { symbol: sym });
        if (inp) inp.value = '';
      });
    }

    const seedBtn = document.getElementById('btn-inv-seed-assets');
    if (seedBtn) seedBtn.addEventListener('click', () => sendCmd('seed_core_assets', {}));

    const assetsWrap = document.getElementById('inv-assets-list');
    if (assetsWrap) {
      assetsWrap.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-inv-del-asset]');
        if (btn) sendCmd('remove_asset', { symbol: btn.dataset.invDelAsset });
      });
    }

    const createBasketForm = document.getElementById('form-lt-create-basket');
    if (createBasketForm) {
      createBasketForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const nameEl = document.getElementById('lt-new-basket-name');
        const budEl = document.getElementById('lt-new-basket-budget');
        await sendCmd('create_basket', {
          name: (nameEl && nameEl.value.trim()) || 'Long-Term Basket',
          allocated_budget_usd: parseFloat((budEl && budEl.value) || '0') || 0,
        });
        if (nameEl) nameEl.value = '';
      });
    }

    const basketsStrip = document.getElementById('lt-baskets-strip');
    if (basketsStrip) {
      basketsStrip.addEventListener('click', (e) => {
        const sel = e.target.closest('[data-lt-select-basket]');
        if (sel) {
          ui.selectedBasketId = Number(sel.dataset.ltSelectBasket);
          renderLongTermBaskets(ui.snapshot || {});
          return;
        }
        const del = e.target.closest('[data-lt-del-basket]');
        if (del) {
          sendCmd('delete_basket', { basket_id: Number(del.dataset.ltDelBasket) });
        }
      });
    }

    const openPosForm = document.getElementById('form-lt-open-pos');
    if (openPosForm) {
      openPosForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const calc = computeEntryPreview('lt');
        sendCmd('open_basket_position', {
          basket_id: Number(ui.selectedBasketId || 0),
          tier: 'LONG_TERM',
          symbol: calc.symbol,
          direction: calc.direction,
          protection_mode: calc.mode,
          drop_pct: calc.dropPct,
          trigger_price: calc.triggerPrice,
          volume: calc.volume,
          allocated_risk_usd: calc.riskUsd,
          allocated_usd: calc.riskUsd,
          target_weight_pct: 0,
        }, null, openPosForm.querySelector('[type="submit"]'));
      });
    }

    const slotsEl = document.getElementById('lt-active-slots');
    if (slotsEl) {
      slotsEl.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-lt-pos-act]');
        if (!btn) return;
        const pid = Number(btn.dataset.posId || 0);
        const act = btn.dataset.ltPosAct;
        if (act === 'add') sendCmd('add_position', { position_id: pid, add_volume: 0.01, add_usd: 10 });
        if (act === 'trim') sendCmd('trim_position', { position_id: pid, trim_pct: 50 });
        if (act === 'hedge') sendCmd('hedge_lock_position', { position_id: pid });
        if (act === 'close') sendCmd('close_position', { position_id: pid });
      });
    }

    const hedgesEl = document.getElementById('lt-hedges-list');
    if (hedgesEl) {
      hedgesEl.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-lt-hedge-act]');
        if (!btn) return;
        const hid = Number(btn.dataset.hedgeId || 0);
        const act = btn.dataset.ltHedgeAct;
        if (act === 'unlock') sendCmd('unlock_hedge', { hedge_id: hid });
        if (act === 'offset') sendCmd('offset_close_hedge', { hedge_id: hid });
      });
    }

    const loadTop5Btn = document.getElementById('btn-inv-load-top5');
    if (loadTop5Btn) {
      loadTop5Btn.addEventListener('click', () => {
        const an = (ui.snapshot && ui.snapshot.last_analysis) || {};
        const picked = (an.top5_suggestion && an.top5_suggestion.picked) || [];
        if (!picked.length) {
          if (S().showToast) S().showToast('Run Quant + ML Scan first to generate Top-5 suggestion', true);
          return;
        }
        ui.builderAllocations = picked.map((p) => ({ symbol: p.symbol, weight_pct: Number(p.suggested_weight_pct || 16) }));
        renderBuilderRows();
        runSimulation();
      });
    }

    const saveBasketBtn = document.getElementById('btn-inv-save-as-basket');
    if (saveBasketBtn) {
      saveBasketBtn.addEventListener('click', () => {
        const cap = parseFloat((document.getElementById('inv-sim-capital') || {}).value) || 100;
        sendCmd('create_basket', {
          name: `Top-5 Macro (${new Date().toLocaleDateString()})`,
          allocated_budget_usd: cap,
          target_allocations: ui.builderAllocations,
        });
      });
    }

    const builderWrap = document.getElementById('inv-builder-rows');
    if (builderWrap) {
      builderWrap.addEventListener('input', (e) => {
        const inp = e.target.closest('[data-builder-wt]');
        if (!inp) return;
        const idx = Number(inp.dataset.builderWt);
        if (ui.builderAllocations[idx]) {
          ui.builderAllocations[idx].weight_pct = parseFloat(inp.value) || 0;
          renderBuilderRows();
        }
      });
      builderWrap.addEventListener('click', (e) => {
        const del = e.target.closest('[data-builder-del]');
        if (!del) return;
        ui.builderAllocations.splice(Number(del.dataset.builderDel), 1);
        renderBuilderRows();
      });
    }

    document.querySelectorAll('[data-sim-horizon]').forEach((btn) => {
      btn.addEventListener('click', () => {
        ui.simHorizon = btn.dataset.simHorizon || '1Y';
        document.querySelectorAll('.sim-h-btn').forEach((b) => {
          const active = b === btn;
          b.className = active
            ? 'sim-h-btn px-2 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs'
            : 'sim-h-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600';
        });
        runSimulation();
      });
    });

    const simBtn = document.getElementById('btn-inv-run-sim');
    if (simBtn) simBtn.addEventListener('click', runSimulation);

    bindPhase23Events();
  }

  // ---------- Phase 2 (Mid-Term), Phase 3 (Short-Term) & Unified Analytics ----------
  const extraState = {
    mtBasketId: null,
    stBasketId: null,
    mtHorizon: '2M',
    stHorizon: '2W',
    mtChart: null,
    stChart: null,
    histChart: null,
    mtAllocs: [],
    stAllocs: [],
  };

  function renderTierBuilder(prefix) {
    const allocs = prefix === 'mt' ? extraState.mtAllocs : extraState.stAllocs;
    const wrap = document.getElementById(`${prefix}-builder-rows`);
    const donutId = `${prefix}-basket-donut`;
    if (!wrap) return;
    if (!allocs.length) {
      wrap.innerHTML = `<div class="py-3 text-center text-slate-400">Run Scan or click "Load Top-5 Suggestion".</div>`;
      renderSvgDonut(donutId, [{ value: 100, color: '#e2e8f0' }], '0%');
      return;
    }
    const colors = ['#4f46e5', '#059669', '#f59e0b', '#0ea5e9', '#ec4899'];
    const tot = allocs.reduce((acc, a) => acc + Math.max(0, Number(a.weight_pct || 0)), 0);
    const dry = Math.max(0, 100 - tot);
    const slices = allocs.map((a, i) => ({ value: Number(a.weight_pct || 0), color: colors[i % colors.length] }));
    if (dry > 0) slices.push({ value: dry, color: '#e2e8f0' });
    renderSvgDonut(donutId, slices, `${tot.toFixed(0)}% Inv`);

    wrap.innerHTML = allocs.map((a, i) => `
      <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50/50">
        <div class="flex items-center gap-2">
          <span class="w-2.5 h-2.5 rounded-sm" style="background:${colors[i % colors.length]}"></span>
          <strong class="text-slate-900">${esc(a.symbol)}</strong>
          <span class="text-[10px] text-slate-500">${esc(a.direction || '')}</span>
        </div>
        <div class="flex items-center gap-2">
          <input type="number" step="1" min="1" max="35" data-extra-wt="${prefix}:${i}" value="${esc(a.weight_pct)}" class="w-16 px-2 py-1 rounded border border-slate-300 bg-white text-xs font-bold text-slate-900" />
          <span class="text-slate-500">%</span>
          <button type="button" data-extra-del="${prefix}:${i}" class="text-rose-600 font-bold text-xs px-1">✕</button>
        </div>
      </div>`).join('') + `<div class="text-[11px] text-slate-500 pt-1">Dry Powder Reserve: <strong>${dry.toFixed(1)}%</strong></div>`;
  }

  function renderTierAnalysisGrid(analysisObj, prefix) {
    const assets = (analysisObj && analysisObj.assets) || [];
    setText(`an-${prefix}-count-pill`, `${assets.length} Assets`);
    const grid = document.getElementById(`an-${prefix}-asset-grid`);
    if (grid) {
      grid.innerHTML = assets.length
        ? assets.map((a) => {
          const scoreCls = Number(a.score) >= 60 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200';
          const dirCls = a.direction === 'BUY' ? 'text-emerald-700' : (a.direction === 'SELL' ? 'text-rose-700' : 'text-slate-600');
          const reasons = Array.isArray(a.reasons) ? a.reasons.slice(0, 2).join(' · ') : '';
          const re = getAssetRangeEta(a.symbol);
          const sug = (re && re.suggested_drop_pct) || null;
          const sugLine = sug
            ? `<div class="text-[10px] text-slate-600 font-mono">Sug Drop (S/M/L): <strong class="text-indigo-700">${sug.short_term}% / ${sug.mid_term}% / ${sug.long_term}%</strong> · Daily TR: <strong>${re.avg_daily_tr_pct}%</strong></div>`
            : '';
          if (prefix === 'mt') {
            return `
              <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-2">
                <div class="flex items-center justify-between gap-2">
                  <div>
                    <strong class="text-slate-900">${esc(a.symbol)}</strong>
                    <span class="ml-1.5 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">Cluster #${esc(a.cluster_rank || '-')} ${esc(a.cluster || '')}</span>
                  </div>
                  <span class="px-2 py-0.5 rounded border font-bold text-[11px] ${scoreCls}">${Number(a.score || 0).toFixed(1)} · <span class="${dirCls}">${esc(a.direction)}</span></span>
                </div>
                <div class="grid grid-cols-2 gap-2 text-[11px]">
                  <div><span class="text-slate-400 block">CYCLE / 90D VAL Z</span><strong class="text-slate-800">${esc(a.pullback_zone)} (Z=${Number(a.val_zscore_90d || 0).toFixed(2)})</strong></div>
                  <div><span class="text-slate-400 block">45D / 90D MOM</span><strong class="text-slate-800">${Number(a.momentum_45d_pct || 0).toFixed(1)}% / ${Number(a.momentum_90d_pct || 0).toFixed(1)}%</strong></div>
                  <div><span class="text-slate-400 block">ML ROTATION PROB</span><strong class="text-indigo-700">${Number(a.sector_rotation_prob_pct || a.trending_prob_pct || 50).toFixed(0)}% · Cycle Risk ${Number(a.cycle_drawdown_risk_score || a.tail_risk_score || 50).toFixed(0)}</strong></div>
                  <div><span class="text-slate-400 block">3M-1Y SWAP</span><strong class="${Number(a.swap_annual_est_pct) >= 0 ? 'text-emerald-700' : 'text-amber-700'}">${Number(a.swap_annual_est_pct || 0).toFixed(2)}% / yr</strong></div>
                </div>
                ${sugLine}
                <div class="text-[10px] text-slate-500 border-t border-slate-100 pt-1.5">${esc(reasons)}</div>
              </div>`;
          }
          return `
            <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-2">
              <div class="flex items-center justify-between gap-2">
                <div>
                  <strong class="text-slate-900">${esc(a.symbol)}</strong>
                  <span class="ml-1.5 px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold">H4 RSI ${esc(a.h4_rsi14 ?? '-')}</span>
                </div>
                <span class="px-2 py-0.5 rounded border font-bold text-[11px] ${scoreCls}">${Number(a.score || 0).toFixed(1)} · <span class="${dirCls}">${esc(a.direction)}</span></span>
              </div>
              <div class="grid grid-cols-2 gap-2 text-[11px]">
                <div><span class="text-slate-400 block">SWING SIGNAL</span><strong class="text-slate-800">${esc(a.swing_signal || a.pullback_zone)}</strong></div>
                <div><span class="text-slate-400 block">SWING SL / TP (R:R)</span><strong class="text-slate-800">${esc(a.swing_sl_pct ?? 1.5)}% / ${esc(a.swing_tp_pct ?? 3.2)}% (1:${esc(a.swing_rr ?? 2.1)})</strong></div>
                <div><span class="text-slate-400 block">10D / 25D RS</span><strong class="text-slate-800">${Number(a.momentum_10d_pct || 0).toFixed(1)}% / ${Number(a.momentum_25d_pct || 0).toFixed(1)}%</strong></div>
                <div><span class="text-slate-400 block">ML SWING / CHOP</span><strong class="text-indigo-700">${Number(a.swing_continuation_prob_pct || a.trending_prob_pct || 50).toFixed(0)}% · Chop ${Number(a.choppy_trap_risk_score || a.tail_risk_score || 50).toFixed(0)}</strong></div>
              </div>
              ${sugLine}
              <div class="text-[10px] text-slate-500 border-t border-slate-100 pt-1.5">${esc(reasons)}</div>
            </div>`;
        }).join('')
        : 'Click Scan to analyze your active Asset List.';
    }

    const sug = (analysisObj && analysisObj.top5_suggestion) || {};
    if (sug.summary) setText(`an-${prefix}-sug-summary`, sug.summary);
    const listKey = prefix === 'mt' ? 'mtAllocs' : 'stAllocs';
    if (!extraState[listKey].length && Array.isArray(sug.picked) && sug.picked.length) {
      extraState[listKey] = sug.picked.map((p) => ({
        symbol: p.symbol,
        direction: p.direction,
        weight_pct: Number(p.suggested_weight_pct || 16),
      }));
    }
    renderTierBuilder(prefix);
  }

  function computeEntryPreview(prefix) {
    const snap = ui.snapshot || {};
    const tierKey = prefix === 'lt' ? 'LONG_TERM' : (prefix === 'mt' ? 'MID_TERM' : 'SHORT_TERM');
    const tStats = (snap.tier_stats && snap.tier_stats[tierKey]) || {};
    const availCap = Number(tStats.available_cap_usd ?? tStats.remaining_usd ?? 0);

    const symEl = document.getElementById(`${prefix}-open-symbol`);
    const dirEl = document.getElementById(`${prefix}-open-dir`);
    const modeEl = document.getElementById(`${prefix}-open-mode`);
    const dropEl = document.getElementById(`${prefix}-open-drop`);
    const volEl = document.getElementById(`${prefix}-open-vol`);

    const symbol = (symEl && symEl.value) || '';
    const direction = ((dirEl && dirEl.value) || 'BUY').toUpperCase();
    const mode = ((modeEl && modeEl.value) || 'hedge').toLowerCase();
    const dropPct = Math.max(0.01, parseFloat((dropEl && dropEl.value) || '2.0') || 2.0);
    const volume = Math.max(0.01, parseFloat((volEl && volEl.value) || '0.01') || 0.01);

    const aObj = (snap.assets || []).find((a) => String(a.base_symbol) === symbol) || {};
    const digits = Number(aObj.digits || 5);
    const entry = direction === 'BUY' ? Number(aObj.ask || aObj.bid || 0) : Number(aObj.bid || aObj.ask || 0);
    const triggerPrice = entry > 0
      ? Number((direction === 'BUY' ? entry * (1 - dropPct / 100) : entry * (1 + dropPct / 100)).toFixed(digits))
      : 0;
    const tickSize = Number(aObj.tick_size || 0);
    const tickVal = Number(aObj.tick_value || 0);
    let riskUsd = 0;
    if (entry > 0 && triggerPrice > 0 && tickSize > 0 && tickVal > 0) {
      const lossPerLot = (Math.abs(entry - triggerPrice) / tickSize) * tickVal;
      riskUsd = Math.round(volume * lossPerLot * 100) / 100;
    }
    const remCap = Math.round((availCap - riskUsd) * 100) / 100;
    return { symbol, direction, mode, dropPct, volume, entry, triggerPrice, digits, riskUsd, availCap, remCap, aObj };
  }

  function updateMarginPreview(prefix) {
    const snap = ui.snapshot || {};
    const am = snap.account_margin || {};
    const calc = computeEntryPreview(prefix);
    const volEl = document.getElementById(`${prefix}-open-vol`);
    if (volEl && calc.aObj.volume_step) {
      volEl.step = String(calc.aObj.volume_step);
      if (calc.aObj.volume_min) volEl.min = String(calc.aObj.volume_min);
    }

    const trigEl = document.getElementById(`${prefix}-prev-trigger`);
    if (trigEl) {
      trigEl.textContent = calc.entry > 0
        ? `${calc.entry.toFixed(calc.digits)} → ${calc.triggerPrice.toFixed(calc.digits)}`
        : '—';
    }
    const riskEl = document.getElementById(`${prefix}-prev-risk`);
    if (riskEl) {
      riskEl.textContent = fmtUsd(calc.riskUsd);
      riskEl.className = calc.riskUsd > calc.availCap + 0.01 ? 'text-rose-700' : 'text-amber-700';
    }
    const remEl = document.getElementById(`${prefix}-prev-rem`);
    if (remEl) {
      remEl.textContent = fmtUsd(calc.remCap);
      remEl.className = calc.remCap < -0.01 ? 'text-rose-700' : 'text-indigo-700';
    }

    const btn = document.getElementById(`${prefix}-open-submit`);
    if (btn && !btn.dataset.loading) {
      const exceeds = calc.riskUsd > 0 && calc.riskUsd > (calc.availCap + 0.01);
      const blocked = calc.availCap <= 0 || exceeds;
      btn.disabled = blocked;
      btn.classList.toggle('opacity-50', blocked);
      btn.classList.toggle('cursor-not-allowed', blocked);
      btn.textContent = exceeds
        ? `Exceeds Available Cap (${fmtUsd(calc.availCap)})`
        : (calc.availCap <= 0 ? 'No Available Cap ($0.00)' : 'Open Guided Position');
    }

    const mEl = document.getElementById(`${prefix}-margin-info`);
    if (mEl) {
      const mPer001 = Number(calc.aObj.margin_per_001 || 0);
      const estMargin = mPer001 > 0 ? (mPer001 * (calc.volume / 0.01)) : 0;
      const freeM = Number(am.margin_free || 0);
      const usedM = Number(am.margin_used || 0);
      const lvl = Number(am.margin_level || 0);
      mEl.innerHTML = `Est. Margin: <strong class="text-slate-900">${estMargin > 0 ? fmtUsd(estMargin) : '—'}</strong> · Free: <strong class="text-emerald-700">${fmtUsd(freeM)}</strong> · Used: <strong>${fmtUsd(usedM)}</strong>${lvl > 0 ? ` (${lvl.toFixed(0)}%)` : ''}`;
    }

    // Historical Optimal Drop % Suggestion + Visual Time-Window Fit Gauge (All 3 Tiers)
    const re = calc.aObj && calc.aObj.range_eta ? calc.aObj.range_eta : null;
    const sugTxtEl = document.getElementById(`${prefix}-suggest-text`);
    const applyBtn = document.getElementById(`${prefix}-apply-suggest`);
    const etaEl = document.getElementById(`${prefix}-eta-readout`);
    const tierMeta = prefix === 'lt'
      ? {
        key: 'long_term',
        lbl: 'Long-Term',
        winText: '3M+ Hold',
        minD: 90,
        maxD: 180,
        scaleMax: 180,
        openEnded: true,
        ticks: ['0d', '1M', '3M', '6M+'],
      }
      : (prefix === 'mt'
        ? {
          key: 'mid_term',
          lbl: 'Mid-Term',
          winText: '1M – 3M',
          minD: 30,
          maxD: 90,
          scaleMax: 120,
          openEnded: false,
          ticks: ['0d', '1M', '2M', '3M', '4M+'],
        }
        : {
          key: 'short_term',
          lbl: 'Short-Term',
          winText: '1W – 1M',
          minD: 7,
          maxD: 30,
          scaleMax: 45,
          openEnded: false,
          ticks: ['0d', '1W', '2W', '1M', '6W+'],
        });

    if (re && re.suggested_drop_pct) {
      const sugVal = Number(re.suggested_drop_pct[tierMeta.key] || 0);
      const trPct = Number(re.avg_daily_tr_pct || 0);
      const isApplied = Math.abs(calc.dropPct - sugVal) <= 0.06;

      if (sugTxtEl) {
        sugTxtEl.innerHTML = `
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Recommended Drop · ${esc(tierMeta.lbl)} (${esc(tierMeta.winText)})</div>
          <div class="flex items-baseline gap-2 mt-0.5">
            <span class="text-sm font-extrabold font-mono text-indigo-700">${sugVal.toFixed(1)}%</span>
            <span class="text-[10px] text-slate-500">Avg move ${trPct.toFixed(2)}%/day</span>
          </div>`;
      }
      if (applyBtn) {
        applyBtn.dataset.suggestVal = sugVal.toFixed(1);
        applyBtn.classList.remove('hidden');
        if (isApplied) {
          applyBtn.textContent = '✓ Applied';
          applyBtn.className = 'shrink-0 px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-bold transition';
        } else {
          applyBtn.textContent = `Use ${sugVal.toFixed(1)}%`;
          applyBtn.className = 'shrink-0 px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition';
        }
      }

      const eta = interpolateEta(re, calc.dropPct);
      if (etaEl && eta) {
        const typD = Math.max(0.5, Number(eta.typical_days || 1));
        const fastD = Math.max(0.5, Number(eta.fast_days || typD));
        const slowD = Math.max(typD, Number(eta.slow_days || typD));

        // Classify how well the current Drop % fits this Tier's Time Window
        let fitLabel = `Matches ${tierMeta.winText}`;
        let fitBadgeCls = 'bg-emerald-100 text-emerald-800 border-emerald-200';
        let pinCls = 'bg-emerald-600 ring-emerald-200';
        let fillCls = 'bg-emerald-500/35';
        let fitHint = `Your ±${calc.dropPct.toFixed(1)}% buffer fits cleanly inside the ${tierMeta.winText} window.`;

        if (typD < tierMeta.minD) {
          fitLabel = 'Too Tight';
          fitBadgeCls = 'bg-amber-100 text-amber-800 border-amber-200';
          pinCls = 'bg-amber-500 ring-amber-200';
          fillCls = 'bg-amber-400/35';
          fitHint = `Usually reached in ${fmtEtaDays(typD)} — tighter than ${tierMeta.winText}. Consider widening toward ${sugVal.toFixed(1)}%.`;
        } else if (!tierMeta.openEnded && typD > tierMeta.maxD) {
          fitLabel = 'Very Wide';
          fitBadgeCls = 'bg-sky-100 text-sky-800 border-sky-200';
          pinCls = 'bg-sky-600 ring-sky-200';
          fillCls = 'bg-sky-400/35';
          fitHint = `Usually takes ${fmtEtaDays(typD)} — wider/slower than ${tierMeta.winText}. Extra safe, lower lot size.`;
        }

        const toPct = (d) => Math.max(0, Math.min(100, (d / tierMeta.scaleMax) * 100));
        const zoneStart = toPct(tierMeta.minD);
        const zoneEnd = tierMeta.openEnded ? 100 : toPct(tierMeta.maxD);
        const zoneWidth = Math.max(4, zoneEnd - zoneStart);
        const bandStart = toPct(fastD);
        const bandEnd = toPct(slowD);
        const bandWidth = Math.max(2, bandEnd - bandStart);
        const pinPos = Math.max(2, Math.min(98, toPct(typD)));
        const basisTxt = eta.estimated
          ? 'Estimated from daily volatility'
          : `Based on ${eta.hit_count} historical moves`;

        etaEl.innerHTML = `
          <div class="pt-2 border-t border-slate-200/80 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] font-bold text-slate-700">Time to Hit ±${calc.dropPct.toFixed(1)}%</span>
              <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold ${fitBadgeCls}">${esc(fitLabel)}</span>
            </div>

            <!-- Visual Time Window Match Bar -->
            <div class="space-y-1">
              <div class="relative h-3 w-full rounded-full bg-slate-200/80 overflow-visible">
                <!-- Ideal Tier Window Target Zone -->
                <div class="absolute top-0 bottom-0 rounded-full bg-emerald-200/70 border border-emerald-400/60" style="left:${zoneStart.toFixed(1)}%;width:${zoneWidth.toFixed(1)}%" title="Target ${esc(tierMeta.winText)} Window"></div>
                <!-- Fast-to-Slow Spread Band -->
                <div class="absolute top-0.5 bottom-0.5 rounded-full ${fillCls}" style="left:${bandStart.toFixed(1)}%;width:${bandWidth.toFixed(1)}%"></div>
                <!-- Typical ETA Marker Pin -->
                <div class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-3.5 h-3.5 rounded-full ${pinCls} ring-4 shadow-xs border-2 border-white" style="left:${pinPos.toFixed(1)}%" title="Typical ETA: ${esc(fmtEtaDays(typD))}"></div>
              </div>
              <div class="flex items-center justify-between text-[9px] font-mono text-slate-400">
                ${tierMeta.ticks.map((t) => `<span>${esc(t)}</span>`).join('')}
              </div>
            </div>

            <!-- 3 Clean Speed Tiles -->
            <div class="grid grid-cols-3 gap-1.5 text-center">
              <div class="rounded-lg bg-white border border-slate-200/90 py-1.5 px-1">
                <div class="text-[9px] font-semibold text-slate-400 uppercase">Fast</div>
                <div class="font-mono text-xs font-bold text-slate-700 mt-0.5">${esc(fmtEtaDays(fastD))}</div>
              </div>
              <div class="rounded-lg bg-white border border-indigo-200 py-1.5 px-1 shadow-2xs">
                <div class="text-[9px] font-bold text-indigo-500 uppercase">Typical</div>
                <div class="font-mono text-xs font-extrabold text-indigo-700 mt-0.5">${esc(fmtEtaDays(typD))}</div>
              </div>
              <div class="rounded-lg bg-white border border-slate-200/90 py-1.5 px-1">
                <div class="text-[9px] font-semibold text-slate-400 uppercase">Slow</div>
                <div class="font-mono text-xs font-bold text-slate-700 mt-0.5">${esc(fmtEtaDays(slowD))}</div>
              </div>
            </div>

            <div class="text-[10px] text-slate-500 leading-snug">${esc(fitHint)} <span class="text-slate-400">· ${esc(basisTxt)}</span></div>
          </div>`;
      }
    } else {
      if (sugTxtEl) sugTxtEl.innerHTML = `<span class="text-slate-500">Syncing daily history for ${esc(tierMeta.lbl)}…</span>`;
      if (applyBtn) applyBtn.classList.add('hidden');
      if (etaEl) etaEl.innerHTML = `<div class="text-[10px] text-slate-400">Waiting for D1 history…</div>`;
    }
  }

  function renderTierDesk(snap, tierKey, prefix) {
    const tCfg = snap.tier_config || {};
    const invBudget = Number(snap.investment_budget_usd || 0);
    const tierPct = tierKey === 'MID_TERM' ? Number(tCfg.medium_range_pct ?? 30) : Number(tCfg.short_term_pct ?? 20);
    const tStats = (snap.tier_stats && snap.tier_stats[tierKey]) || {};
    const baseCap = Number(
      tStats.budget_usd ?? (tierKey === 'MID_TERM' ? tCfg.medium_range_budget_usd : tCfg.short_term_budget_usd) ?? (invBudget * (tierPct / 100))
    );
    const tierCap = Number(tStats.tier_cap_usd ?? baseCap);
    const heldRisk = Number(tStats.held_risk_usd ?? tStats.allocated_usd ?? 0);
    const profitBuf = Number(tStats.profit_buffer_usd ?? Math.max(0, Number(tStats.floating_pnl_usd || 0)));
    const liveEq = Number(tStats.live_equity_usd ?? tStats.equity_usd ?? tierCap);
    const availCap = Number(tStats.available_cap_usd ?? tStats.remaining_usd ?? Math.max(0, liveEq - heldRisk));
    const availPct = liveEq > 0 ? Math.max(0, Math.min(100, (availCap / liveEq) * 100)) : 0;
    const label = tierKey === 'MID_TERM' ? `Mid-Term (${tierPct}%)` : `Short-Term (${tierPct}%)`;

    setText(`${prefix}-stat-tier-cap`, fmtUsd(tierCap));
    setText(`${prefix}-stat-held-risk`, fmtUsd(heldRisk));
    setText(`${prefix}-stat-profit-buffer`, `+${fmtUsd(profitBuf)}`);
    setText(`${prefix}-stat-live-equity`, fmtUsd(liveEq));
    setText(`${prefix}-stat-available-cap`, fmtUsd(availCap));
    setText(`${prefix}-tier-budget-summary`, `Available Balance: ${fmtUsd(availCap)} / ${fmtUsd(liveEq)} (${availPct.toFixed(1)}% Full · -${fmtUsd(heldRisk)} Held Risk)`);
    setText(`${prefix}-tier-budget-remaining`, `${fmtUsd(availCap)} Remaining`);
    const bar = document.getElementById(`${prefix}-tier-budget-bar`);
    if (bar) {
      bar.style.width = `${availPct.toFixed(1)}%`;
      bar.className = `h-full rounded-full transition-all duration-300 ${availPct < 15 ? 'bg-rose-600' : availPct < 35 ? 'bg-amber-500' : 'bg-emerald-600'}`;
    }

    const brief = (snap.briefings && snap.briefings[tierKey]) || {};
    const bEl = document.getElementById(`${prefix}-briefing-body`);
    if (bEl) {
      if (brief.generated_at) {
        const opps = (brief.top_opportunities || []).join(' · ') || 'No setups >= 60 yet';
        bEl.textContent = `Health ${brief.health_score || 50}/100 · ${brief.playbook || ''} · Top: ${opps}`;
      } else {
        bEl.textContent = `Click "Refresh Info Briefing" to generate ${label} Quant+ML briefing.`;
      }
    }

    const symSel = document.getElementById(`${prefix}-open-symbol`);
    if (symSel) {
      const assets = (snap.assets || []).filter((a) => !String(a.base_symbol || '').toUpperCase().includes('XAU') && !String(a.base_symbol || '').toUpperCase().includes('GOLD'));
      const cur = symSel.value;
      symSel.innerHTML = assets.map((a) => `<option value="${esc(a.base_symbol)}">${esc(a.base_symbol)}</option>`).join('');
      if (cur && assets.some((a) => a.base_symbol === cur)) symSel.value = cur;
    }

    const baskets = (snap.baskets || []).filter((b) => String(b.tier || 'LONG_TERM').toUpperCase() === tierKey);
    const tierBids = new Set(baskets.map((b) => Number(b.id)));
    const stateKey = prefix === 'mt' ? 'mtBasketId' : 'stBasketId';
    extraState[stateKey] = baskets.length ? Number(baskets[0].id) : 0;

    const pos = (snap.positions || []).filter((p) => tierBids.has(Number(p.basket_id)));
    renderTierTimingAndEvents(snap, tierKey, prefix);
    setText(`${prefix}-active-basket-title`, `Active ${tierKey === 'MID_TERM' ? 'Mid-Term' : 'Short-Term'} Positions (${pos.length})`);
    setText(`${prefix}-slots-pill`, `${pos.length} Active`);
    const slotsEl = document.getElementById(`${prefix}-active-slots`);
    if (slotsEl) {
      slotsEl.innerHTML = pos.length
        ? pos.map((p) => {
          const pnl = Number(p.floating_pnl_usd || 0);
          const heldR = Number(p.allocated_risk_usd ?? p.allocated_usd ?? 0);
          const pmode = String(p.protection_mode || 'hedge').toLowerCase() === 'hard_sl' ? 'Hard SL' : 'Hedge Trigger';
          const trigPx = Number(p.trigger_price || 0);
          const dropPct = Number(p.drop_pct || 0);
          const openedTxt = p.opened_at ? new Date(p.opened_at).toLocaleString() : '—';
          return `
            <div class="rounded-xl border ${p.hedge_trigger_hit ? 'border-amber-400 bg-amber-50/50' : 'border-slate-200 bg-white'} p-3 text-left space-y-1.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                  <strong class="text-slate-900">${esc(p.symbol)}</strong> · ${esc(p.direction)} ${p.volume}L · Held Risk <strong class="text-amber-700">${fmtUsd(heldR)}</strong>
                  <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-700" data-elapsed-since="${esc(p.opened_at || '')}" data-elapsed-prefix="⏱ ">⏱ ${esc(fmtElapsedIso(p.opened_at))}</span>
                  ${p.hedge_trigger_hit ? `<span class="px-1.5 py-0.5 rounded bg-amber-500 text-white text-[9px] font-extrabold">HEDGE TRIGGER HIT</span>` : ''}
                </div>
                <div class="flex items-center gap-2">
                  <strong class="${pnl >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtSignedUsd(pnl)}</strong>
                  <button type="button" data-inv-cmd="hedge_lock_position:${p.id}" class="px-2 py-1 rounded bg-amber-100 text-amber-900 text-[11px] font-semibold">Hedge Lock</button>
                  <button type="button" data-inv-cmd="close_position:${p.id}" class="px-2 py-1 rounded bg-rose-600 text-white text-[11px] font-semibold">Close</button>
                </div>
              </div>
              <div class="text-[10px] text-slate-500 flex flex-wrap justify-between gap-2">
                <span>${esc(pmode)} (${dropPct ? `${dropPct}%` : '—'}${trigPx > 0 ? ` @ ${trigPx}` : ''})</span>
                <span>Entered: ${esc(openedTxt)}</span>
              </div>
            </div>
          `;
        }).join('')
        : `No active ${label} positions yet. Open one using Guided Entry.`;
    }

    const hdgs = (snap.hedges || []).filter((h) => tierBids.has(Number(h.basket_id)));
    renderTierHedgesBucket(snap, tierKey, prefix, hdgs);
  }

  function renderUnifiedAnalytics(snap) {
    const invBudget = Number(snap.investment_budget_usd || 0);
    const tStats = snap.tier_stats || {};
    const tCfg = snap.tier_config || {};
    const an = snap.analytics || {};
    const comb = an.combined || {};
    const positions = Array.isArray(snap.positions) ? snap.positions : [];
    const hedges = Array.isArray(snap.hedges) ? snap.hedges : [];
    const baskets = Array.isArray(snap.baskets) ? snap.baskets : [];
    const bTierMap = {};
    baskets.forEach((b) => { bTierMap[Number(b.id)] = String(b.tier || 'LONG_TERM').toUpperCase(); });

    const ltBud = Number((tStats.LONG_TERM && tStats.LONG_TERM.budget_usd) ?? tCfg.long_term_budget_usd ?? (invBudget * 0.5));
    const mtBud = Number((tStats.MID_TERM && tStats.MID_TERM.budget_usd) ?? tCfg.medium_range_budget_usd ?? (invBudget * 0.3));
    const stBud = Number((tStats.SHORT_TERM && tStats.SHORT_TERM.budget_usd) ?? tCfg.short_term_budget_usd ?? (invBudget * 0.2));

    const totAlloc = Number((tStats.LONG_TERM && tStats.LONG_TERM.allocated_usd) || 0)
      + Number((tStats.MID_TERM && tStats.MID_TERM.allocated_usd) || 0)
      + Number((tStats.SHORT_TERM && tStats.SHORT_TERM.allocated_usd) || 0);
    const totFloat = positions.reduce((a, p) => a + Number(p.floating_pnl_usd || 0), 0);
    const totSwap = positions.reduce((a, p) => a + Number(p.swap_usd || 0), 0);
    const utilPct = invBudget > 0 ? ((totAlloc / invBudget) * 100).toFixed(1) : '0.0';
    const roiPct = totAlloc > 0 ? ((totFloat / totAlloc) * 100).toFixed(2) : '0.00';
    const acctM = snap.account_margin || {};

    const kEl = document.getElementById('inv-analytics-kpis');
    if (kEl) {
      const items = [
        ['Total Investment Cap', fmtUsd(invBudget), `${fmtUsd(totAlloc)} Used (${utilPct}%)`],
        ['Combined Floating PnL', fmtUsd(totFloat), `ROI: ${roiPct}% · Swap: ${fmtUsd(totSwap)}`],
        ['Active Positions / Hedges', `${positions.length} / ${hedges.length}`, `Free Margin: ${fmtUsd(acctM.margin_free || 0)}`],
        ['Hedge Recovery', `${comb.recovery_pct ?? 100}%`, `Locked Loss: ${fmtUsd(comb.locked_hedge_loss_usd || 0)}`],
      ];
      kEl.innerHTML = items.map(([t, v, s]) => `
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 space-y-1">
          <div class="text-[11px] font-bold uppercase text-slate-500">${esc(t)}</div>
          <div class="text-base font-extrabold font-mono text-slate-900">${esc(v)}</div>
          <div class="text-[11px] font-mono text-slate-500">${esc(s)}</div>
        </div>
      `).join('');
    }

    const tcEl = document.getElementById('inv-analytics-tier-cards');
    if (tcEl) {
      const tiersInfo = [
        ['LONG_TERM', 'Long-Term (3M+ / Open-Ended)', ltBud, '#4f46e5'],
        ['MID_TERM', 'Mid-Term (1M–3M)', mtBud, '#0ea5e9'],
        ['SHORT_TERM', 'Short-Term (1W–1M)', stBud, '#059669'],
      ];
      tcEl.innerHTML = tiersInfo.map(([tk, lbl, defBud]) => {
        const ts = tStats[tk] || {};
        const tCap = Number(ts.tier_cap_usd ?? ts.budget_usd ?? defBud);
        const held = Number(ts.held_risk_usd ?? ts.allocated_usd ?? 0);
        const buf = Number(ts.profit_buffer_usd ?? Math.max(0, Number(ts.floating_pnl_usd || 0)));
        const eq = Number(ts.live_equity_usd ?? ts.equity_usd ?? tCap);
        const avail = Number(ts.available_cap_usd ?? ts.remaining_usd ?? Math.max(0, eq - held));
        const flt = Number(ts.floating_pnl_usd || 0);
        return `
          <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 space-y-1.5 font-mono">
            <div class="flex items-center justify-between">
              <strong class="text-slate-900 font-sans">${esc(lbl)}</strong>
              <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700">${fmtUsd(avail)} Avail</span>
            </div>
            <div class="text-[11px] text-slate-600">Tier Cap: <strong>${fmtUsd(tCap)}</strong> · Live Eq: <strong>${fmtUsd(eq)}</strong></div>
            <div class="text-[11px] text-slate-600">Held Risk: <strong class="text-amber-700">${fmtUsd(held)}</strong> · Buffer: <strong class="text-emerald-700">+${fmtUsd(buf)}</strong> · PnL: <strong class="${flt >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtSignedUsd(flt)}</strong></div>
          </div>`;
      }).join('');
    }

    renderSvgDonut('inv-analytics-donut', [
      { value: Math.max(0.01, ltBud), color: '#4f46e5' },
      { value: Math.max(0.01, mtBud), color: '#0ea5e9' },
      { value: Math.max(0.01, stBud), color: '#059669' },
    ], fmtUsd(invBudget));

    const tbEl = document.getElementById('inv-analytics-tier-bars');
    if (tbEl) {
      const list = [
        ['LONG_TERM', ltBud],
        ['MID_TERM', mtBud],
        ['SHORT_TERM', stBud],
      ];
      tbEl.innerHTML = list.map(([tk, defBud]) => {
        const ts = tStats[tk] || {};
        const b = Number(ts.budget_usd ?? defBud);
        const al = Number(ts.allocated_usd || 0);
        const uPct = b > 0 ? Math.min(100, (al / b) * 100) : 0;
        return `
          <div class="space-y-1">
            <div class="flex justify-between"><strong>${esc(tk)}</strong><span>${fmtUsd(al)} / ${fmtUsd(b)} (${uPct.toFixed(1)}%)</span></div>
            <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full bg-indigo-600" style="width:${uPct.toFixed(1)}%"></div></div>
          </div>`;
      }).join('');
    }

    const eqEl = document.getElementById('inv-analytics-eq-chart');
    if (eqEl && eqEl.offsetParent !== null && window.LightweightCharts) {
      if (extraState.anEqChart) { extraState.anEqChart.remove(); extraState.anEqChart = null; }
      extraState.anEqChart = window.LightweightCharts.createChart(eqEl, {
        width: eqEl.clientWidth || 500,
        height: 205,
        layout: { background: { color: '#ffffff' }, textColor: '#334155', fontFamily: 'JetBrains Mono, monospace' },
        grid: { vertLines: { color: '#f1f5f9' }, horzLines: { color: '#f1f5f9' } },
      });
      const baseT = Math.floor(Date.now() / 1000);
      const capLine = extraState.anEqChart.addLineSeries({ color: '#94a3b8', lineWidth: 1, lineStyle: 2, title: 'Hard Cap' });
      const eqLine = extraState.anEqChart.addAreaSeries({ lineColor: '#4f46e5', topColor: 'rgba(79,70,229,0.2)', bottomColor: 'rgba(79,70,229,0.01)', title: 'Equity' });
      const curEq = invBudget + totFloat;
      capLine.setData([
        { time: baseT - 86400 * 6, value: invBudget },
        { time: baseT, value: invBudget },
      ]);
      eqLine.setData([
        { time: baseT - 86400 * 6, value: invBudget },
        { time: baseT - 86400 * 3, value: invBudget + totFloat * 0.4 },
        { time: baseT, value: curEq },
      ]);
      extraState.anEqChart.timeScale().fitContent();
    }

    const recEl = document.getElementById('inv-analytics-recovery');
    if (recEl) {
      recEl.innerHTML = `
        <div class="flex justify-between"><span>Active Profit vs Locked Hedge Loss</span><strong>${comb.recovery_pct ?? 100}% Covered</strong></div>
        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full bg-emerald-600" style="width:${Math.min(100, Number(comb.recovery_pct ?? 100))}%"></div></div>
        <div class="text-[11px] text-slate-500 pt-1">Active Profit: <strong>${fmtUsd(snap.active_profit_usd || 0)}</strong> · Locked Loss: <strong>${fmtUsd(snap.locked_hedge_loss_usd || 0)}</strong></div>
      `;
    }

    const lbEl = document.getElementById('inv-analytics-leaderboard');
    const pillsWrap = document.getElementById('inv-an-tier-pills');
    const activeTierFilter = ui.analyticsTierFilter || 'ALL';
    const getPosTier = (p) => String(p.tier || bTierMap[Number(p.basket_id)] || 'LONG_TERM').toUpperCase();
    const groups = {
      LONG_TERM: positions.filter((p) => getPosTier(p) === 'LONG_TERM'),
      MID_TERM: positions.filter((p) => getPosTier(p) === 'MID_TERM'),
      SHORT_TERM: positions.filter((p) => getPosTier(p) === 'SHORT_TERM'),
    };
    if (pillsWrap) {
      const lbls = [
        ['ALL', `All (${positions.length})`],
        ['LONG_TERM', `Long-Term (${groups.LONG_TERM.length})`],
        ['MID_TERM', `Mid-Term (${groups.MID_TERM.length})`],
        ['SHORT_TERM', `Short-Term (${groups.SHORT_TERM.length})`],
      ];
      pillsWrap.innerHTML = lbls.map(([k, txt]) => {
        const isAct = activeTierFilter === k;
        return `<button type="button" data-inv-an-tier="${k}" class="px-2 py-1 rounded-md text-[10px] font-bold transition ${isAct ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">${esc(txt)}</button>`;
      }).join('');
      pillsWrap.querySelectorAll('[data-inv-an-tier]').forEach((btn) => {
        btn.addEventListener('click', () => {
          ui.analyticsTierFilter = btn.getAttribute('data-inv-an-tier') || 'ALL';
          renderAnalytics(snap);
        });
      });
    }
    if (lbEl) {
      const tierMeta = [
        ['LONG_TERM', 'Long-Term Positions', 'bg-indigo-50 text-indigo-800 border-indigo-200'],
        ['MID_TERM', 'Mid-Term Positions', 'bg-sky-50 text-sky-800 border-sky-200'],
        ['SHORT_TERM', 'Short-Term Positions', 'bg-amber-50 text-amber-800 border-amber-200'],
      ].filter(([k]) => activeTierFilter === 'ALL' || activeTierFilter === k);

      const sectionsHtml = tierMeta.map(([k, title, badgeCls]) => {
        const list = groups[k] || [];
        if (activeTierFilter === 'ALL' && !list.length) return '';
        const sumAlloc = list.reduce((a, p) => a + Number(p.allocated_usd || 0), 0);
        const sumPnl = list.reduce((a, p) => a + Number(p.floating_pnl_usd || 0), 0);
        const sumSwap = list.reduce((a, p) => a + Number(p.swap_usd || 0), 0);
        return `
          <div class="mb-4 last:mb-0 rounded-lg border border-slate-200/90 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-slate-50 border-b border-slate-200/80">
              <span class="px-2 py-0.5 rounded border text-[10px] font-extrabold ${badgeCls}">${esc(title)} (${list.length})</span>
              <div class="flex flex-wrap items-center gap-3 text-[11px] font-mono">
                <span>Alloc: <strong class="text-slate-900">${fmtUsd(sumAlloc)}</strong></span>
                <span>PnL: <strong class="${sumPnl >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtSignedUsd(sumPnl)}</strong></span>
                <span>Swap/Div: <strong class="${sumSwap >= 0 ? 'text-emerald-700' : 'text-amber-700'}">${fmtSignedUsd(sumSwap)}</strong></span>
              </div>
            </div>
            ${list.length ? `
              <table class="w-full text-left border-collapse text-[11px]">
                <thead>
                  <tr class="border-b border-slate-200 text-slate-500 text-[10px] uppercase">
                    <th class="py-1.5 px-2.5">Symbol</th>
                    <th class="py-1.5 px-2">Side / Lot</th>
                    <th class="py-1.5 px-2">Entry</th>
                    <th class="py-1.5 px-2">Alloc</th>
                    <th class="py-1.5 px-2">Floating PnL</th>
                    <th class="py-1.5 px-2">Swap / Dividends</th>
                    <th class="py-1.5 px-2.5 text-right">Status</th>
                  </tr>
                </thead>
                <tbody>
                  ${list.map((p) => {
                    const pnl = Number(p.floating_pnl_usd || 0);
                    const swp = Number(p.swap_usd || 0);
                    return `<tr class="border-b border-slate-100 hover:bg-slate-50/70">
                      <td class="py-1.5 px-2.5 font-bold text-slate-900">${esc(p.symbol)}</td>
                      <td class="py-1.5 px-2">${esc(p.direction)} ${esc(p.volume)}L</td>
                      <td class="py-1.5 px-2 text-slate-600">${esc(p.entry_price ?? '—')}</td>
                      <td class="py-1.5 px-2 font-semibold">${fmtUsd(p.allocated_usd)}</td>
                      <td class="py-1.5 px-2 font-bold ${pnl >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtSignedUsd(pnl)}</td>
                      <td class="py-1.5 px-2 font-semibold ${swp >= 0 ? 'text-emerald-700' : 'text-amber-700'}">${fmtSignedUsd(swp)}</td>
                      <td class="py-1.5 px-2.5 text-right"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-700">${esc(p.status || 'OPEN')}</span></td>
                    </tr>`;
                  }).join('')}
                </tbody>
              </table>` : '<div class="p-3 text-center text-slate-400">No active positions in this tier.</div>'}
          </div>`;
      }).join('');

      lbEl.innerHTML = sectionsHtml || 'No active positions across Long-Term, Mid-Term, or Short-Term yet.';
    }
  }

  function fmtHoldDuration(totalSec) {
    const s = Math.max(0, Math.floor(Number(totalSec) || 0));
    if (s === 0) return '—';
    const d = Math.floor(s / 86400);
    const h = Math.floor((s % 86400) / 3600);
    const m = Math.floor((s % 3600) / 60);
    if (d > 0) return `${d}d ${h}h`;
    if (h > 0) return `${h}h ${m}m`;
    if (m > 0) return `${m}m`;
    return `${s}s`;
  }

  function renderInvestmentHistory(snap) {
    const allTrades = Array.isArray(snap.closed_trades) ? snap.closed_trades : [];
    const tierFilterEl = document.getElementById('inv-hist-tier-filter');
    const outFilterEl = document.getElementById('inv-hist-outcome-filter');
    const tierFilter = tierFilterEl ? String(tierFilterEl.value || 'ALL').toUpperCase() : 'ALL';
    const outFilter = outFilterEl ? String(outFilterEl.value || 'ALL').toUpperCase() : 'ALL';

    const filtered = allTrades.filter((t) => {
      const tTier = String(t.tier || 'LONG_TERM').toUpperCase();
      const pnl = Number(t.realized_pnl_usd || 0);
      if (tierFilter !== 'ALL' && tTier !== tierFilter) return false;
      if (outFilter === 'WIN' && !(pnl > 0)) return false;
      if (outFilter === 'LOSS' && !(pnl < 0)) return false;
      return true;
    });

    setText('inv-hist-total-pill', `${allTrades.length} Closed`);
    setText('inv-hist-showing-pill', `${filtered.length} Shown`);

    const total = filtered.length;
    const wins = filtered.filter((t) => Number(t.realized_pnl_usd || 0) > 0);
    const losses = filtered.filter((t) => Number(t.realized_pnl_usd || 0) < 0);
    const beCount = Math.max(0, total - wins.length - losses.length);
    const grossProfit = wins.reduce((acc, t) => acc + Number(t.realized_pnl_usd || 0), 0);
    const grossLoss = losses.reduce((acc, t) => acc + Math.abs(Number(t.realized_pnl_usd || 0)), 0);
    const netPnl = filtered.reduce((acc, t) => acc + Number(t.realized_pnl_usd || 0), 0);
    const totalSwap = filtered.reduce((acc, t) => acc + Number(t.swap_usd || 0), 0);
    const winRate = total > 0 ? (wins.length / total) * 100 : 0;
    const pf = grossLoss > 0 ? (grossProfit / grossLoss) : (grossProfit > 0 ? 99.0 : 0);
    const avgWin = wins.length > 0 ? (grossProfit / wins.length) : 0;
    const avgLoss = losses.length > 0 ? (-grossLoss / losses.length) : 0;
    const expectancy = total > 0 ? (netPnl / total) : 0;

    let holdSum = 0;
    let holdCnt = 0;
    filtered.forEach((t) => {
      const a = parseIsoMs(t.opened_at);
      const b = parseIsoMs(t.closed_at);
      if (Number.isFinite(a) && Number.isFinite(b) && b >= a) {
        holdSum += (b - a) / 1000;
        holdCnt += 1;
      }
    });
    const avgHoldSec = holdCnt > 0 ? Math.floor(holdSum / holdCnt) : 0;

    let bestT = null;
    let worstT = null;
    filtered.forEach((t) => {
      const p = Number(t.realized_pnl_usd || 0);
      if (!bestT || p > Number(bestT.realized_pnl_usd || 0)) bestT = t;
      if (!worstT || p < Number(worstT.realized_pnl_usd || 0)) worstT = t;
    });

    const kpisEl = document.getElementById('inv-hist-kpis');
    if (kpisEl) {
      const wrCls = winRate >= 50 ? 'text-emerald-700' : (total > 0 ? 'text-amber-700' : 'text-slate-800');
      const netCls = netPnl >= 0 ? 'text-emerald-700' : 'text-rose-700';
      const pfText = pf >= 99 && grossLoss === 0 && grossProfit > 0 ? '∞' : pf.toFixed(2);
      kpisEl.innerHTML = `
        <div class="bg-white rounded-xl border border-slate-200/90 p-4">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Win Rate</div>
          <div class="text-xl font-extrabold font-mono mt-1 ${wrCls}">${winRate.toFixed(1)}%</div>
          <div class="text-[11px] font-mono text-slate-500 mt-1">${wins.length}W · ${losses.length}L${beCount ? ` · ${beCount}BE` : ''} (${total} total)</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/90 p-4">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Net Realized PnL</div>
          <div class="text-xl font-extrabold font-mono mt-1 ${netCls}">${fmtSignedUsd(netPnl)}</div>
          <div class="text-[11px] font-mono text-slate-500 mt-1">Expectancy: ${fmtSignedUsd(expectancy)} · Swap: ${fmtSignedUsd(totalSwap)}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/90 p-4">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Profit Factor &amp; Avg W/L</div>
          <div class="text-xl font-extrabold font-mono mt-1 text-slate-900">PF ${pfText}</div>
          <div class="text-[11px] font-mono text-slate-500 mt-1">Avg W <span class="text-emerald-700 font-bold">${fmtSignedUsd(avgWin)}</span> · Avg L <span class="text-rose-700 font-bold">${fmtSignedUsd(avgLoss)}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/90 p-4">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Avg Hold &amp; Extremes</div>
          <div class="text-xl font-extrabold font-mono mt-1 text-indigo-700">${fmtHoldDuration(avgHoldSec)}</div>
          <div class="text-[11px] font-mono text-slate-500 mt-1">Best: ${bestT ? `${esc(bestT.symbol)} ${fmtSignedUsd(bestT.realized_pnl_usd)}` : '—'} · Worst: ${worstT ? `${esc(worstT.symbol)} ${fmtSignedUsd(worstT.realized_pnl_usd)}` : '—'}</div>
        </div>`;
    }

    const tierCardsEl = document.getElementById('inv-hist-tier-cards');
    if (tierCardsEl) {
      const hs = snap.history_summary || {};
      const byTier = hs.by_tier || {};
      const defs = [
        { k: 'LONG_TERM', label: 'Long-Term (3M+)', accent: 'bg-indigo-600', badge: 'bg-indigo-50 text-indigo-700' },
        { k: 'MID_TERM', label: 'Mid-Term (1M–3M)', accent: 'bg-emerald-600', badge: 'bg-emerald-50 text-emerald-700' },
        { k: 'SHORT_TERM', label: 'Short-Term (1W–1M)', accent: 'bg-amber-500', badge: 'bg-amber-50 text-amber-700' },
      ];
      tierCardsEl.innerHTML = defs.map((d) => {
        const st = byTier[d.k] || { trades: 0, wins: 0, losses: 0, win_rate_pct: 0, net_pnl_usd: 0, profit_factor: 0 };
        const wr = Number(st.win_rate_pct || 0);
        const np = Number(st.net_pnl_usd || 0);
        const pfStr = Number(st.profit_factor || 0) >= 99 && Number(st.losses || 0) === 0 && np > 0 ? '∞' : Number(st.profit_factor || 0).toFixed(2);
        return `
          <div class="rounded-lg border border-slate-200 p-3 space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <span class="px-2 py-0.5 rounded font-bold text-[10px] ${d.badge}">${d.label}</span>
              <span class="font-mono text-xs font-extrabold ${np >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${fmtSignedUsd(np)}</span>
            </div>
            <div class="flex items-center justify-between text-[11px] font-mono text-slate-600">
              <span>Win Rate: <strong class="text-slate-900">${wr.toFixed(1)}%</strong> (${st.wins || 0}W / ${st.losses || 0}L)</span>
              <span>PF: <strong>${pfStr}</strong></span>
            </div>
            <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
              <div class="h-full rounded-full ${d.accent}" style="width:${Math.min(100, Math.max(0, wr))}%"></div>
            </div>
          </div>`;
      }).join('');
    }

    // Cumulative Realized PnL Chart
    const chartEl = document.getElementById('inv-hist-eq-chart');
    if (chartEl) {
      if (extraState.histChart) {
        try { extraState.histChart.remove(); } catch (_) {}
        extraState.histChart = null;
      }
      const chronological = [...filtered].reverse();
      setText('inv-hist-curve-pill', `${chronological.length} Trade${chronological.length === 1 ? '' : 's'} · Net ${fmtSignedUsd(netPnl)}`);
      if (!chronological.length) {
        chartEl.innerHTML = `<div class="h-full flex items-center justify-center text-xs font-mono text-slate-400">Close an investment trade to plot the cumulative realized PnL curve.</div>`;
      } else if (chartEl.offsetParent !== null && window.LightweightCharts) {
        chartEl.innerHTML = '';
        extraState.histChart = window.LightweightCharts.createChart(chartEl, {
          width: chartEl.clientWidth || 560,
          height: 204,
          layout: { background: { color: '#ffffff' }, textColor: '#334155', fontFamily: 'JetBrains Mono, monospace', fontSize: 11 },
          grid: { vertLines: { color: '#f1f5f9' }, horzLines: { color: '#f1f5f9' } },
          rightPriceScale: { borderColor: '#e2e8f0' },
          timeScale: { borderColor: '#e2e8f0', timeVisible: true, secondsVisible: false },
        });
        const isPos = netPnl >= 0;
        const ser = extraState.histChart.addAreaSeries({
          lineColor: isPos ? '#059669' : '#e11d48',
          topColor: isPos ? 'rgba(5,150,105,0.22)' : 'rgba(225,29,72,0.20)',
          bottomColor: isPos ? 'rgba(5,150,105,0.01)' : 'rgba(225,29,72,0.01)',
          lineWidth: 2,
          priceFormat: { type: 'price', precision: 2, minMove: 0.01 },
        });
        let cum = 0;
        let lastTs = 0;
        const pts = [];
        const firstMs = parseIsoMs(chronological[0].closed_at);
        const startTs = Number.isFinite(firstMs) ? Math.floor(firstMs / 1000) - 60 : Math.floor(Date.now() / 1000) - 120;
        pts.push({ time: startTs, value: 0 });
        lastTs = startTs;
        chronological.forEach((t) => {
          cum = Number((cum + Number(t.realized_pnl_usd || 0)).toFixed(2));
          const ms = parseIsoMs(t.closed_at);
          let ts = Number.isFinite(ms) ? Math.floor(ms / 1000) : lastTs + 60;
          if (ts <= lastTs) ts = lastTs + 1;
          lastTs = ts;
          pts.push({ time: ts, value: cum });
        });
        ser.setData(pts);
        extraState.histChart.timeScale().fitContent();
      }
    }

    // Closed Trades Table
    const tblEl = document.getElementById('inv-hist-table');
    if (tblEl) {
      if (!filtered.length) {
        tblEl.innerHTML = `<div class="py-6 text-center text-xs font-mono text-slate-400">No closed investment trades match the selected filter yet.</div>`;
      } else {
        const tierBadge = (tk) => {
          const t = String(tk || 'LONG_TERM').toUpperCase();
          if (t === 'MID_TERM') return '<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold text-[10px]">MID</span>';
          if (t === 'SHORT_TERM') return '<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-bold text-[10px]">SHORT</span>';
          return '<span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]">LONG</span>';
        };
        const typeBadge = (ct) => {
          const c = String(ct || 'CLOSE').toUpperCase();
          if (c === 'OFFSET_CLOSE') return '<span class="px-1.5 py-0.5 rounded bg-violet-50 text-violet-700 font-bold text-[10px]">HEDGE OFFSET</span>';
          return '<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">CLOSE</span>';
        };
        const fmtDt = (iso) => {
          const ms = parseIsoMs(iso);
          if (!Number.isFinite(ms)) return '—';
          return S().fmtBdtTime ? S().fmtBdtTime(Math.floor(ms / 1000)) : new Date(ms).toLocaleString();
        };
        tblEl.innerHTML = `
          <table class="w-full text-left border-collapse font-mono text-[11px]">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500 text-[10px] uppercase">
                <th class="py-2 pr-3">Symbol</th>
                <th class="py-2 pr-3">Tier</th>
                <th class="py-2 pr-3">Side / Lot</th>
                <th class="py-2 pr-3">Exit Type</th>
                <th class="py-2 pr-3">Entry → Close</th>
                <th class="py-2 pr-3">Held Risk</th>
                <th class="py-2 pr-3">Realized PnL</th>
                <th class="py-2 pr-3">Return / Risk</th>
                <th class="py-2 pr-3">Hold Time</th>
                <th class="py-2">Closed At (BDT)</th>
              </tr>
            </thead>
            <tbody>
              ${filtered.map((t) => {
                const pnl = Number(t.realized_pnl_usd || 0);
                const risk = Number(t.held_risk_usd || 0);
                const ror = risk > 0 ? (pnl / risk) * 100 : null;
                const a = parseIsoMs(t.opened_at);
                const b = parseIsoMs(t.closed_at);
                const holdSec = (Number.isFinite(a) && Number.isFinite(b) && b >= a) ? Math.floor((b - a) / 1000) : 0;
                const pnlCls = pnl > 0 ? 'text-emerald-700 font-extrabold' : (pnl < 0 ? 'text-rose-700 font-extrabold' : 'text-slate-600 font-bold');
                const dirCls = String(t.direction || '').toUpperCase() === 'BUY' ? 'text-emerald-700' : 'text-rose-700';
                const ep = Number(t.entry_price || 0);
                const cp = Number(t.close_price || 0);
                return `
                  <tr class="border-b border-slate-100 hover:bg-slate-50/70">
                    <td class="py-2 pr-3 font-bold text-slate-900">${esc(t.symbol)}</td>
                    <td class="py-2 pr-3">${tierBadge(t.tier)}</td>
                    <td class="py-2 pr-3"><span class="font-bold ${dirCls}">${esc(t.direction)}</span> ${Number(t.volume || 0).toFixed(2)}L</td>
                    <td class="py-2 pr-3">${typeBadge(t.close_type)}</td>
                    <td class="py-2 pr-3 text-slate-600">${ep > 0 ? ep.toFixed(4) : '—'} → ${cp > 0 ? cp.toFixed(4) : '—'}</td>
                    <td class="py-2 pr-3 text-slate-700">${fmtUsd(risk)}</td>
                    <td class="py-2 pr-3 ${pnlCls}">${fmtSignedUsd(pnl)}</td>
                    <td class="py-2 pr-3 ${pnlCls}">${ror !== null ? `${ror >= 0 ? '+' : ''}${ror.toFixed(1)}%` : '—'}</td>
                    <td class="py-2 pr-3 text-slate-600">${fmtHoldDuration(holdSec)}</td>
                    <td class="py-2 text-slate-500">${esc(fmtDt(t.closed_at))}</td>
                  </tr>`;
              }).join('')}
            </tbody>
          </table>`;
      }
    }
  }

  function renderPhase23AndAnalytics(snap) {
    renderTierDesk(snap, 'MID_TERM', 'mt');
    renderTierDesk(snap, 'SHORT_TERM', 'st');
    ['lt', 'mt', 'st'].forEach((p) => updateMarginPreview(p));
    renderTierAnalysisGrid(snap.mid_term_analysis || {}, 'mt');
    renderTierAnalysisGrid(snap.short_term_analysis || {}, 'st');
    renderUnifiedAnalytics(snap);
    renderInvestmentHistory(snap);
  }

  async function runTierSim(prefix, tierKey, triggerBtn = null) {
    if (!S().api) return;
    return withBtnLoader(triggerBtn, async () => {
      try {
        const horizon = prefix === 'mt' ? extraState.mtHorizon : extraState.stHorizon;
        const cap = parseFloat((document.getElementById(`${prefix}-sim-capital`) || {}).value) || 500;
        const list = prefix === 'mt' ? extraState.mtAllocs : extraState.stAllocs;
        const allocs = list.length ? list : [{ symbol: 'US500', weight_pct: 40 }, { symbol: 'GBPNZD', weight_pct: 40 }];
        const r = await S().api('/investment/simulate', {
          method: 'POST',
          body: { tier: tierKey, horizon, initial_capital: cap, allocations: allocs.slice(0, 5) },
        });
        const d = r && r.data;
        if (!d || !d.scenarios) return;
        const order = [
          { key: 'base', label: 'Base', color: '#4f46e5' },
          { key: 'bull', label: 'Bull', color: '#059669' },
          { key: 'crash_blip', label: 'Crash Blip', color: '#dc2626' },
          { key: 'choppy', label: 'Choppy', color: '#d97706' },
          { key: 'what_if_compare', label: 'What-If', color: '#0ea5e9' },
        ];
        const cEl = document.getElementById(`${prefix}-sim-cards`);
        if (cEl) {
          cEl.innerHTML = order.map((o) => {
            const sc = d.scenarios[o.key];
            if (!sc) return '';
            return `
              <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5 space-y-1">
                <div class="flex items-center gap-1.5 font-bold text-slate-900">
                  <span class="w-2.5 h-2.5 rounded-full" style="background:${o.color}"></span>
                  <span>${esc(o.label)}</span>
                </div>
                <div>P50: <strong>${fmtUsd(sc.end_p50)}</strong> (${sc.return_p50_pct >= 0 ? '+' : ''}${sc.return_p50_pct}%)</div>
                <div class="text-[10px] text-slate-500">P10 ${fmtUsd(sc.end_p10)} · P90 ${fmtUsd(sc.end_p90)}</div>
                <div class="text-[10px] text-rose-600">Max DD ${sc.max_drawdown_pct}% · Swap ${fmtUsd(sc.cumulative_swap_usd)}</div>
              </div>`;
          }).join('');
        }
        const chEl = document.getElementById(`${prefix}-sim-chart`);
        if (chEl && chEl.offsetParent !== null && window.LightweightCharts) {
          const k = prefix === 'mt' ? 'mtChart' : 'stChart';
          if (extraState[k]) { extraState[k].remove(); extraState[k] = null; }
          extraState[k] = window.LightweightCharts.createChart(chEl, {
            width: chEl.clientWidth || 640,
            height: 270,
            layout: { background: { color: '#ffffff' }, textColor: '#334155', fontFamily: 'JetBrains Mono, monospace' },
            grid: { vertLines: { color: '#f1f5f9' }, horzLines: { color: '#f1f5f9' } },
          });
          const baseT = Math.floor(Date.now() / 1000);
          order.forEach((o) => {
            const sc = d.scenarios[o.key];
            if (!sc || !Array.isArray(sc.curve)) return;
            const ser = extraState[k].addLineSeries({ color: o.color, lineWidth: 2, title: o.label });
            ser.setData(sc.curve.map((pt) => ({ time: baseT + Number(pt.day) * 86400, value: Number(pt.p50) })));
          });
          extraState[k].timeScale().fitContent();
        }
      } catch (err) {
        if (S().showToast) S().showToast(err.message || 'Tier simulation failed', true);
      }
    }, 'Simulating…');
  }

  function bindPhase23Events() {
    document.querySelectorAll('[data-tier-scan]').forEach((b) => {
      b.addEventListener('click', () => sendCmd('analyze_tier', { tier: b.dataset.tierScan }, null, b));
    });
    ['mt', 'st'].forEach((prefix) => {
      const tierKey = prefix === 'mt' ? 'MID_TERM' : 'SHORT_TERM';
      const fCreate = document.getElementById(`form-${prefix}-create-basket`);
      if (fCreate) {
        fCreate.addEventListener('submit', (e) => {
          e.preventDefault();
          sendCmd('create_basket', {
            name: document.getElementById(`${prefix}-new-basket-name`).value.trim(),
            allocated_budget_usd: parseFloat(document.getElementById(`${prefix}-new-basket-budget`).value) || 0,
            tier: tierKey,
          }, null, fCreate.querySelector('[type="submit"]'));
        });
      }
      const fOpen = document.getElementById(`form-${prefix}-open-pos`);
      if (fOpen) {
        fOpen.addEventListener('submit', (e) => {
          e.preventDefault();
          const stateKey = prefix === 'mt' ? 'mtBasketId' : 'stBasketId';
          const calc = computeEntryPreview(prefix);
          sendCmd('open_basket_position', {
            basket_id: Number(extraState[stateKey] || 0),
            tier: tierKey,
            symbol: calc.symbol,
            direction: calc.direction,
            protection_mode: calc.mode,
            drop_pct: calc.dropPct,
            trigger_price: calc.triggerPrice,
            volume: calc.volume,
            allocated_risk_usd: calc.riskUsd,
            allocated_usd: calc.riskUsd,
            target_weight_pct: 0,
          }, null, fOpen.querySelector('[type="submit"]'));
        });
      }
      const loadTopBtn = document.getElementById(`btn-${prefix}-load-top5`);
      if (loadTopBtn) {
        loadTopBtn.addEventListener('click', () => {
          const snap = ui.snapshot || {};
          const an = prefix === 'mt' ? (snap.mid_term_analysis || {}) : (snap.short_term_analysis || {});
          const picked = (an.top5_suggestion && an.top5_suggestion.picked) || [];
          extraState[prefix === 'mt' ? 'mtAllocs' : 'stAllocs'] = picked.map((p) => ({
            symbol: p.symbol,
            direction: p.direction,
            weight_pct: Number(p.suggested_weight_pct || 16),
          }));
          renderTierBuilder(prefix);
          runTierSim(prefix, tierKey, loadTopBtn);
        });
      }
      const saveBskBtn = document.getElementById(`btn-${prefix}-save-basket`);
      if (saveBskBtn) {
        saveBskBtn.addEventListener('click', () => {
          const snap = ui.snapshot || {};
          const tStats = (snap.tier_stats && snap.tier_stats[tierKey]) || {};
          const defRem = Number(tStats.remaining_usd ?? tStats.budget_usd ?? 0).toFixed(2);
          const list = prefix === 'mt' ? extraState.mtAllocs : extraState.stAllocs;
          const label = prefix === 'mt' ? 'Mid-Term Cycle' : 'Short-Term Swing';
          const name = window.prompt(`Basket Name (${label}):`, `${label} Top-5`);
          if (!name) return;
          const budget = parseFloat(window.prompt(`Allocate Budget ($) [Tier Remaining: $${defRem}]:`, defRem) || '0');
          if (!(budget >= 0)) return;
          sendCmd('create_basket', { name, allocated_budget_usd: budget, tier: tierKey, target_allocations: list }, null, saveBskBtn);
        });
      }
      const simBtn = document.getElementById(`btn-${prefix}-run-sim`);
      if (simBtn) simBtn.addEventListener('click', () => runTierSim(prefix, tierKey, simBtn));
      document.querySelectorAll(`[data-${prefix}-sim-h]`).forEach((btn) => {
        btn.addEventListener('click', () => {
          if (prefix === 'mt') extraState.mtHorizon = btn.dataset.mtSimH || '6M';
          else extraState.stHorizon = btn.dataset.stSimH || '1M';
          document.querySelectorAll(`.${prefix}-sim-btn`).forEach((b) => {
            b.className = b === btn
              ? `${prefix}-sim-btn px-2 py-1 rounded-md text-[11px] font-bold bg-white text-indigo-700 shadow-xs`
              : `${prefix}-sim-btn px-2 py-1 rounded-md text-[11px] font-semibold text-slate-600`;
          });
          runTierSim(prefix, tierKey, btn);
        });
      });
    });

    ['lt', 'mt', 'st'].forEach((p) => {
      ['symbol', 'dir', 'mode'].forEach((f) => {
        const el = document.getElementById(`${p}-open-${f}`);
        if (el) el.addEventListener('change', () => updateMarginPreview(p));
      });
      ['drop', 'vol'].forEach((f) => {
        const el = document.getElementById(`${p}-open-${f}`);
        if (el) el.addEventListener('input', () => updateMarginPreview(p));
      });
      const apBtn = document.getElementById(`${p}-apply-suggest`);
      if (apBtn) {
        apBtn.addEventListener('click', () => {
          const val = apBtn.dataset.suggestVal;
          const dropEl = document.getElementById(`${p}-open-drop`);
          if (val && dropEl) {
            dropEl.value = val;
            updateMarginPreview(p);
          }
        });
      }
    });

    const hTierEl = document.getElementById('inv-hist-tier-filter');
    if (hTierEl) hTierEl.addEventListener('change', () => renderInvestmentHistory(ui.snapshot || {}));
    const hOutEl = document.getElementById('inv-hist-outcome-filter');
    if (hOutEl) hOutEl.addEventListener('change', () => renderInvestmentHistory(ui.snapshot || {}));

    document.addEventListener('input', (e) => {
      const wt = e.target.closest('[data-extra-wt]');
      if (!wt) return;
      const [p, i] = wt.dataset.extraWt.split(':');
      const list = p === 'mt' ? extraState.mtAllocs : extraState.stAllocs;
      if (list[Number(i)]) {
        list[Number(i)].weight_pct = parseFloat(wt.value) || 0;
        renderTierBuilder(p);
      }
    });

    document.addEventListener('click', (e) => {
      const del = e.target.closest('[data-extra-del]');
      if (del) {
        const [p, i] = del.dataset.extraDel.split(':');
        const list = p === 'mt' ? extraState.mtAllocs : extraState.stAllocs;
        list.splice(Number(i), 1);
        renderTierBuilder(p);
        return;
      }
      const sel = e.target.closest('[data-extra-sel]');
      if (sel) {
        const [p, id] = sel.dataset.extraSel.split(':');
        extraState[p === 'mt' ? 'mtBasketId' : 'stBasketId'] = Number(id);
        renderPhase23AndAnalytics(ui.snapshot || {});
      }
      const cmdBtn = e.target.closest('[data-inv-cmd]');
      if (cmdBtn) {
        const [act, pid] = cmdBtn.dataset.invCmd.split(':');
        sendCmd(act, { position_id: Number(pid) }, null, cmdBtn);
      }
      const hdgBtn = e.target.closest('[data-inv-hdg]');
      if (hdgBtn) {
        const [act, hid] = hdgBtn.dataset.invHdg.split(':');
        sendCmd(act, { hedge_id: Number(hid) }, null, hdgBtn);
      }
    });
  }

  window.InvestmentUI = {
    onOpen(tabName) {
      ui.open = true;
      ui.activeTab = tabName || ui.activeTab || 'investment-home';
      bindEvents();
      loadSnapshot(true).then(() => {
        setTimeout(() => {
          if (ui.activeTab === 'investment-analysis-long') runSimulation();
          else if (ui.activeTab === 'investment-analysis-mid') runTierSim('mt', 'MID_TERM');
          else if (ui.activeTab === 'investment-analysis-short') runTierSim('st', 'SHORT_TERM');
          else if (ui.activeTab === 'investment-analytics') renderUnifiedAnalytics(ui.snapshot || {});
          else if (ui.activeTab === 'investment-history') renderInvestmentHistory(ui.snapshot || {});
        }, 80);
      });
      clearInterval(ui.pollTimer);
      ui.pollTimer = setInterval(() => {
        if (ui.open) loadSnapshot(true);
      }, 6000);
      clearInterval(ui.tickTimer);
      ui.tickTimer = setInterval(() => {
        if (ui.open) refreshAllElapsedTimers();
      }, 1000);
    },
    onLeave() {
      ui.open = false;
      clearInterval(ui.pollTimer);
      clearInterval(ui.tickTimer);
      ui.pollTimer = null;
      ui.tickTimer = null;
    },
  };

  // Global lightweight 1s ticker so portfolio/position elapsed timers always tick cleanly
  setInterval(refreshAllElapsedTimers, 1000);
})();
