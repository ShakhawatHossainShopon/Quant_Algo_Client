(function () {
  'use strict';

  const shared = () => window.QuantShared;

  const con = {
    initialized: false,
    paused: false,
    levelFilter: 'ALL',   // ALL | ERRORS | WARNINGS | INFO
    sourceFilter: 'ALL',  // ALL | LIVE_ALGO | MT5 | SYNC | SENTINEL | BACKTEST | API
    search: '',
    entries: [],
    meta: { error_count_15m: 0, error_count_total: 0, warning_count_total: 0, last_error: null, updated_at: null },
    expandedSeqs: new Set(),
    pollTimer: null,
  };

  function levelBadge(level) {
    const lv = String(level || 'INFO').toUpperCase();
    if (lv === 'ERROR' || lv === 'CRITICAL') return { text: lv, cls: 'pill-rose', rowCls: 'con-line-err' };
    if (lv === 'WARNING' || lv === 'WARN') return { text: 'WARN', cls: 'pill-amber', rowCls: 'con-line-warn' };
    return { text: 'INFO', cls: 'pill-neutral', rowCls: '' };
  }

  function sourceBadgeCls(src) {
    switch (String(src || '').toUpperCase()) {
      case 'LIVE_ALGO': return 'pill-indigo';
      case 'MT5': return 'pill-emerald';
      case 'SENTINEL': return 'pill-amber';
      case 'BACKTEST': return 'pill-indigo';
      case 'SYNC': return 'pill-neutral';
      default: return 'pill-neutral';
    }
  }

  function getFilteredEntries() {
    const q = con.search.trim().toLowerCase();
    return con.entries.filter((e) => {
      const lv = String(e.level || 'INFO').toUpperCase();
      if (con.levelFilter === 'ERRORS' && lv !== 'ERROR' && lv !== 'CRITICAL') return false;
      if (con.levelFilter === 'WARNINGS' && lv !== 'WARNING') return false;
      if (con.levelFilter === 'INFO' && lv !== 'INFO') return false;

      const src = String(e.source || 'API').toUpperCase();
      if (con.sourceFilter !== 'ALL' && src !== con.sourceFilter) return false;

      if (q) {
        const hay = `${e.seq} ${lv} ${src} ${e.location || ''} ${e.message || ''} ${e.traceback || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });
  }

  function updateNavBadge(err15m) {
    const badge = document.getElementById('nav-console-err-badge');
    if (!badge) return;
    const n = Number(err15m || 0);
    badge.textContent = String(n);
    badge.classList.toggle('hidden', n <= 0);
  }

  function renderConsole() {
    const esc = shared().esc;
    const filtered = getFilteredEntries();

    const err15 = Number(con.meta.error_count_15m || 0);
    const errTot = Number(con.meta.error_count_total || 0);
    const warnTot = Number(con.meta.warning_count_total || 0);
    updateNavBadge(err15);

    document.getElementById('con-err15-pill').textContent = `Errors (15m): ${err15}`;
    document.getElementById('con-err15-pill').className = `pill ${err15 > 0 ? 'pill-rose' : 'pill-emerald'}`;
    document.getElementById('con-warn-pill').textContent = `Warnings: ${warnTot}`;
    document.getElementById('con-total-pill').textContent = `Showing ${filtered.length} / ${con.entries.length} lines`;
    document.getElementById('con-sync-meta').textContent = con.meta.updated_at
      ? `Sanitized ring buffer (latest 120 lines) · Last Sync: ${shared().fmtIsoToBdt(con.meta.updated_at)} BDT · Total Errors: ${errTot}`
      : 'Waiting for first backend log snapshot from Laptop VPS...';

    const vp = document.getElementById('con-log-viewport');
    if (!filtered.length) {
      vp.innerHTML = `<div class="con-empty">${con.entries.length ? 'No log lines match the active filters.' : 'Waiting for live backend logs from Laptop VPS...'}</div>`;
      return;
    }

    const wasAtBottom = vp.scrollHeight - vp.scrollTop - vp.clientHeight < 40;

    vp.innerHTML = filtered
      .map((e) => {
        const lb = levelBadge(e.level);
        const sCls = sourceBadgeCls(e.source);
        const hasTb = Boolean(e.traceback);
        const isOpen = hasTb && con.expandedSeqs.has(Number(e.seq));
        const timeBdt = shared().fmtIsoToBdt(e.ts_iso);
        return `
          <div class="con-line ${lb.rowCls}" data-con-seq="${esc(e.seq)}">
            <div class="con-line-main">
              <span class="con-seq">#${esc(e.seq)}</span>
              <span class="con-time">${esc(timeBdt)}</span>
              <span class="pill ${lb.cls} con-pill">${esc(lb.text)}</span>
              <span class="pill ${sCls} con-pill">${esc(e.source || 'API')}</span>
              <span class="con-loc" title="${esc(e.location || '')}">${esc(e.location || '—')}</span>
              <span class="con-msg">${esc(e.message || '')}</span>
              ${hasTb ? `<button type="button" class="btn btn-outline btn-xs con-tb-btn" data-toggle-tb="${esc(e.seq)}">${isOpen ? 'Hide Traceback' : 'Traceback'}</button>` : ''}
            </div>
            ${hasTb ? `<pre class="con-tb-pre ${isOpen ? '' : 'hidden'}">${esc(e.traceback)}</pre>` : ''}
          </div>`;
      })
      .join('');

    if (wasAtBottom && !con.paused) {
      vp.scrollTop = vp.scrollHeight;
    }
  }

  async function fetchLogs(force = false) {
    if (con.paused && !force) return;
    try {
      const res = await shared().api('/vps/logs');
      if (res && res.success && res.data) {
        con.entries = Array.isArray(res.data.entries) ? res.data.entries : [];
        con.meta = {
          error_count_15m: Number(res.data.error_count_15m || 0),
          error_count_total: Number(res.data.error_count_total || 0),
          warning_count_total: Number(res.data.warning_count_total || 0),
          last_error: res.data.last_error || null,
          updated_at: res.data.updated_at || null,
        };
        renderConsole();
      }
    } catch (err) {
      shared().showToast(err.message || 'Failed loading backend console logs', true);
    }
  }

  function copyFilteredLogs() {
    const filtered = getFilteredEntries();
    if (!filtered.length) {
      shared().showToast('No visible log lines to copy', true);
      return;
    }
    const lines = filtered.map((e) => {
      const base = `#${e.seq} | ${shared().fmtIsoToBdt(e.ts_iso)} BDT | ${e.level} | ${e.source} | ${e.location} | ${e.message}`;
      return e.traceback ? `${base}\n${e.traceback}` : base;
    });
    const text = lines.join('\n');
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(
        () => shared().showToast(`Copied ${filtered.length} console line(s)`),
        () => shared().showToast('Clipboard copy failed', true)
      );
    } else {
      const ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      ta.remove();
      shared().showToast(`Copied ${filtered.length} console line(s)`);
    }
  }

  function stopPolling() {
    if (con.pollTimer) {
      clearInterval(con.pollTimer);
      con.pollTimer = null;
    }
  }

  function wireEvents() {
    document.querySelectorAll('[data-con-level]').forEach((btn) => {
      btn.addEventListener('click', () => {
        con.levelFilter = btn.dataset.conLevel;
        document.querySelectorAll('[data-con-level]').forEach((b) => b.classList.toggle('active', b === btn));
        renderConsole();
      });
    });

    document.getElementById('con-source-filter').addEventListener('change', (e) => {
      con.sourceFilter = e.target.value;
      renderConsole();
    });

    document.getElementById('con-search').addEventListener('input', (e) => {
      con.search = e.target.value || '';
      renderConsole();
    });

    const pauseBtn = document.getElementById('btn-con-pause');
    pauseBtn.addEventListener('click', () => {
      con.paused = !con.paused;
      pauseBtn.textContent = con.paused ? 'Resume Refresh' : 'Pause Refresh';
      pauseBtn.classList.toggle('btn-primary', con.paused);
      pauseBtn.classList.toggle('btn-outline', !con.paused);
      if (!con.paused) fetchLogs(true);
    });

    document.getElementById('btn-con-refresh').addEventListener('click', () => fetchLogs(true));
    document.getElementById('btn-con-copy').addEventListener('click', copyFilteredLogs);

    document.getElementById('con-log-viewport').addEventListener('click', (e) => {
      const btn = e.target.closest('[data-toggle-tb]');
      if (!btn) return;
      const seq = Number(btn.dataset.toggleTb);
      if (con.expandedSeqs.has(seq)) con.expandedSeqs.delete(seq);
      else con.expandedSeqs.add(seq);
      renderConsole();
    });
  }

  window.ConsoleUI = {
    async onOpen() {
      if (!con.initialized) {
        con.initialized = true;
        wireEvents();
      }
      stopPolling();
      await fetchLogs(true);
      const vp = document.getElementById('con-log-viewport');
      if (vp) vp.scrollTop = vp.scrollHeight;
      con.pollTimer = setInterval(() => fetchLogs(false), 3000);
    },
    onLeave() {
      stopPolling();
    },
    updateNavBadge,
  };
})();
