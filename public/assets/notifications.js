(function () {
  'use strict';

  const CATS = [
    { key: 'all', label: 'All' },
    { key: 'manual', label: 'Manual' },
    { key: 'algo', label: 'Algo' },
    { key: 'invest', label: 'Invest' },
    { key: 'hedge', label: 'Hedge' },
    { key: 'capital', label: 'Capital' },
  ];

  const CAT_STYLES = {
    manual: 'bg-indigo-50 border-indigo-200 text-indigo-700',
    algo: 'bg-violet-50 border-violet-200 text-violet-700',
    invest: 'bg-emerald-50 border-emerald-200 text-emerald-700',
    hedge: 'bg-amber-50 border-amber-200 text-amber-800',
    capital: 'bg-slate-100 border-slate-200 text-slate-700',
  };

  const SEV_DOT = {
    success: 'bg-emerald-500',
    warn: 'bg-amber-500',
    error: 'bg-rose-500',
    info: 'bg-indigo-500',
  };

  const state = {
    open: false,
    category: 'all',
    severity: 'all',
    items: [],
    unreadCount: 0,
    catUnread: {},
    lastTopId: null,
    loading: false,
  };

  function S() {
    return window.QuantShared || {};
  }

  function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  }

  function fmtRelTime(unixSec) {
    if (!unixSec) return '';
    const diff = Math.max(0, Math.floor(Date.now() / 1000) - Number(unixSec));
    let rel = 'just now';
    if (diff >= 86400) rel = `${Math.floor(diff / 86400)}d ago`;
    else if (diff >= 3600) rel = `${Math.floor(diff / 3600)}h ago`;
    else if (diff >= 60) rel = `${Math.floor(diff / 60)}m ago`;
    else if (diff >= 5) rel = `${diff}s ago`;
    try {
      const bdt = new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Dhaka',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
      }).format(new Date(Number(unixSec) * 1000));
      return `${rel} · ${bdt}`;
    } catch (_) {
      return rel;
    }
  }

  function apiReq(path, method = 'GET', body = undefined) {
    if (S().api) {
      return S().api(path, { method, body });
    }
    const token = (window.localStorage && window.localStorage.getItem('quant_token')) || '';
    return fetch(`/api${path}`, {
      method,
      headers: {
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: body !== undefined ? JSON.stringify(body) : undefined,
    }).then((r) => r.json());
  }

  function updateBadges() {
    const cnt = Number(state.unreadCount || 0);
    const txt = cnt > 99 ? '99+' : String(cnt);
    ['notif-badge-desk', 'notif-badge-mob', 'nav-notif-cnt'].forEach((id) => {
      const el = document.getElementById(id);
      if (!el) return;
      el.textContent = txt;
      el.classList.toggle('hidden', cnt <= 0);
    });
  }

  function ensurePopover() {
    let pop = document.getElementById('lq-notif-popover');
    if (pop) return pop;
    pop = document.createElement('div');
    pop.id = 'lq-notif-popover';
    pop.className = 'hidden fixed inset-x-2 top-14 sm:inset-x-auto sm:right-6 sm:top-14 sm:w-[400px] z-[90] bg-white rounded-xl border border-slate-200 shadow-2xl overflow-hidden';
    pop.innerHTML = `
      <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <span class="text-xs font-extrabold text-slate-900">Notifications</span>
          <span id="lq-notif-pop-unread" class="px-1.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 font-mono text-[10px] font-bold">0</span>
        </div>
        <div class="flex items-center gap-1.5">
          <button type="button" id="lq-notif-mark-all" class="px-2 py-1 rounded-md text-[10px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 transition">Mark all read</button>
          <button type="button" id="lq-notif-clear" class="px-2 py-1 rounded-md text-[10px] font-semibold text-slate-500 hover:bg-slate-200/70 transition">Clear</button>
          <button type="button" id="lq-notif-close" class="w-6 h-6 rounded-md text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 text-xs font-bold">✕</button>
        </div>
      </div>
      <div id="lq-notif-tabs" class="px-2.5 py-1.5 bg-white border-b border-slate-100 flex items-center gap-1 overflow-x-auto no-scrollbar"></div>
      <div id="lq-notif-list" class="max-h-[60dvh] sm:max-h-[380px] overflow-y-auto divide-y divide-slate-100 bg-white"></div>
      <div class="px-3.5 py-2 bg-slate-50 border-t border-slate-200 text-center">
        <button type="button" id="lq-notif-open-full" class="text-[11px] font-bold text-indigo-700 hover:text-indigo-900 transition">View all notifications (Full Page) →</button>
      </div>
    `;
    document.body.appendChild(pop);

    pop.querySelector('#lq-notif-close').addEventListener('click', () => setOpen(false));
    pop.querySelector('#lq-notif-open-full').addEventListener('click', () => {
      setOpen(false);
      if (S().switchToTab) S().switchToTab('notifications');
    });
    pop.querySelector('#lq-notif-mark-all').addEventListener('click', async () => {
      try {
        const res = await apiReq('/notifications/read', 'POST', { all: true, category: state.category });
        if (res && res.success && res.data) applyData(res.data, false);
      } catch (_) {}
    });
    pop.querySelector('#lq-notif-clear').addEventListener('click', async () => {
      try {
        const res = await apiReq('/notifications/clear', 'POST', { category: state.category });
        if (res && res.success && res.data) applyData(res.data, false);
      } catch (_) {}
    });

    document.addEventListener('click', (e) => {
      if (!state.open) return;
      if (e.target.closest('#lq-notif-popover') || e.target.closest('#btn-notif-desk') || e.target.closest('#btn-notif-mob')) {
        return;
      }
      setOpen(false);
    });

    return pop;
  }

  function renderPopover() {
    const pop = ensurePopover();
    const unEl = pop.querySelector('#lq-notif-pop-unread');
    if (unEl) unEl.textContent = `${state.unreadCount} unread`;

    const tabsEl = pop.querySelector('#lq-notif-tabs');
    if (tabsEl) {
      tabsEl.innerHTML = CATS.map((c) => {
        const isAct = c.key === state.category;
        const cUn = c.key === 'all' ? state.unreadCount : Number(state.catUnread[c.key] || 0);
        const cls = isAct
          ? 'bg-slate-900 text-white border-slate-900'
          : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100';
        return `<button type="button" data-notif-cat="${c.key}" class="px-2 py-1 rounded-md border text-[10px] font-bold shrink-0 inline-flex items-center gap-1 transition ${cls}">
          <span>${c.label}</span>
          ${cUn > 0 ? `<span class="px-1 rounded-full text-[9px] font-mono ${isAct ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-700'}">${cUn}</span>` : ''}
        </button>`;
      }).join('');
      tabsEl.querySelectorAll('button[data-notif-cat]').forEach((b) => {
        b.addEventListener('click', () => {
          state.category = b.getAttribute('data-notif-cat') || 'all';
          fetchNotifications(false);
        });
      });
    }

    const listEl = pop.querySelector('#lq-notif-list');
    if (!listEl) return;
    if (!state.items.length) {
      listEl.innerHTML = `
        <div class="p-8 text-center space-y-1">
          <div class="text-xs font-bold text-slate-600">No notifications yet</div>
          <div class="text-[11px] text-slate-400">Live status changes across Manual, Radar, Algo, Invest, Hedge &amp; Capital will appear here automatically.</div>
        </div>`;
      return;
    }

    listEl.innerHTML = state.items.map((it) => {
      const unread = !it.is_read;
      const cat = String(it.category || 'capital');
      const catCls = CAT_STYLES[cat] || CAT_STYLES.capital;
      const dotCls = SEV_DOT[it.severity] || SEV_DOT.info;
      return `
        <button type="button" data-notif-id="${Number(it.id)}" data-notif-tab="${esc(it.tab || '')}" class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 transition flex items-start gap-2.5 ${unread ? 'bg-indigo-50/35' : 'bg-white'}">
          <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 ${dotCls}"></span>
          <div class="min-w-0 flex-1 space-y-0.5">
            <div class="flex items-center justify-between gap-1.5">
              <span class="text-[11px] font-extrabold text-slate-900 truncate">${esc(it.title)}</span>
              <span class="px-1.5 py-0.5 rounded border text-[9px] font-bold uppercase shrink-0 ${catCls}">${esc(cat)}</span>
            </div>
            <div class="text-[11px] text-slate-600 leading-snug break-words">${esc(it.message)}</div>
            <div class="text-[10px] font-mono text-slate-400">${esc(fmtRelTime(it.created_at_unix))}</div>
          </div>
          ${unread ? '<span class="w-2 h-2 rounded-full bg-indigo-600 mt-1.5 shrink-0" title="Unread"></span>' : ''}
        </button>`;
    }).join('');

    listEl.querySelectorAll('button[data-notif-id]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const nid = Number(btn.getAttribute('data-notif-id') || 0);
        const tab = btn.getAttribute('data-notif-tab') || '';
        if (nid > 0) {
          try {
            const res = await apiReq('/notifications/read', 'POST', { id: nid, category: state.category });
            if (res && res.success && res.data) applyData(res.data, false);
          } catch (_) {}
        }
        if (tab && S().switchToTab) {
          setOpen(false);
          S().switchToTab(tab);
        }
      });
    });
  }

  function renderFullPage() {
    const listEl = document.getElementById('notif-page-list');
    if (!listEl) return;

    const pillEl = document.getElementById('notif-page-unread-pill');
    if (pillEl) pillEl.textContent = `${state.unreadCount} unread`;

    const tabsEl = document.getElementById('notif-page-cat-tabs');
    if (tabsEl) {
      tabsEl.innerHTML = CATS.map((c) => {
        const isAct = c.key === state.category;
        const cUn = c.key === 'all' ? state.unreadCount : Number(state.catUnread[c.key] || 0);
        const cls = isAct
          ? 'bg-slate-900 text-white border-slate-900'
          : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100';
        return `<button type="button" data-npage-cat="${c.key}" class="px-2.5 py-1 rounded-lg border text-[11px] font-bold inline-flex items-center gap-1.5 transition ${cls}">
          <span>${c.label}</span>
          ${cUn > 0 ? `<span class="px-1.5 py-0.2 rounded-full text-[9px] font-mono ${isAct ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-700'}">${cUn}</span>` : ''}
        </button>`;
      }).join('');
      tabsEl.querySelectorAll('button[data-npage-cat]').forEach((b) => {
        b.addEventListener('click', () => {
          state.category = b.getAttribute('data-npage-cat') || 'all';
          fetchNotifications(false);
        });
      });
    }

    const filtered = state.severity === 'all'
      ? state.items
      : state.items.filter((it) => String(it.severity || 'info') === state.severity);

    if (!filtered.length) {
      listEl.innerHTML = `
        <div class="p-10 text-center space-y-1.5">
          <div class="text-sm font-extrabold text-slate-700">No notifications found</div>
          <div class="text-xs text-slate-400">Live status changes across Manual, Trigger Radar, Algo, Invest, Hedge &amp; Capital will automatically log here.</div>
        </div>`;
      return;
    }

    listEl.innerHTML = filtered.map((it) => {
      const unread = !it.is_read;
      const cat = String(it.category || 'capital');
      const catCls = CAT_STYLES[cat] || CAT_STYLES.capital;
      const dotCls = SEV_DOT[it.severity] || SEV_DOT.info;
      return `
        <button type="button" data-npage-id="${Number(it.id)}" data-npage-tab="${esc(it.tab || '')}" class="w-full text-left px-4 py-3 hover:bg-slate-50 transition flex items-start gap-3 ${unread ? 'bg-indigo-50/35' : 'bg-white'}">
          <span class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0 ${dotCls}"></span>
          <div class="min-w-0 flex-1 space-y-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2 min-w-0">
                <span class="text-xs sm:text-[13px] font-extrabold text-slate-900">${esc(it.title)}</span>
                <span class="px-1.5 py-0.5 rounded border text-[9px] font-bold uppercase shrink-0 ${catCls}">${esc(cat)}</span>
              </div>
              <span class="text-[10px] font-mono text-slate-400 shrink-0">${esc(fmtRelTime(it.created_at_unix))}</span>
            </div>
            <div class="text-xs text-slate-600 leading-relaxed break-words">${esc(it.message)}</div>
          </div>
          ${unread ? '<span class="w-2 h-2 rounded-full bg-indigo-600 mt-2 shrink-0" title="Unread"></span>' : ''}
        </button>`;
    }).join('');

    listEl.querySelectorAll('button[data-npage-id]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const nid = Number(btn.getAttribute('data-npage-id') || 0);
        const tab = btn.getAttribute('data-npage-tab') || '';
        if (nid > 0) {
          try {
            const res = await apiReq('/notifications/read', 'POST', { id: nid, category: state.category });
            if (res && res.success && res.data) applyData(res.data, false);
          } catch (_) {}
        }
        if (tab && S().switchToTab) {
          S().switchToTab(tab);
        }
      });
    });
  }

  function applyData(data, allowToast) {
    const list = Array.isArray(data.notifications) ? data.notifications : [];
    const topItem = list.length ? list[0] : null;
    if (allowToast && state.lastTopId !== null && topItem && Number(topItem.id) > state.lastTopId && !topItem.is_read) {
      if (S().showToast) {
        S().showToast(`🔔 ${topItem.title}`, topItem.severity === 'error');
      }
    }
    if (topItem && Number(topItem.id) > Number(state.lastTopId || 0)) {
      state.lastTopId = Number(topItem.id);
    } else if (state.lastTopId === null) {
      state.lastTopId = topItem ? Number(topItem.id) : 0;
    }

    state.items = list;
    state.unreadCount = Number(data.unread_count || 0);
    state.catUnread = data.category_unread || {};
    updateBadges();
    if (state.open) renderPopover();
    renderFullPage();
  }

  async function fetchNotifications(allowToast = true) {
    if (state.loading) return;
    state.loading = true;
    try {
      const res = await apiReq(`/notifications?category=${encodeURIComponent(state.category)}&limit=150`);
      if (res && res.success && res.data) {
        applyData(res.data, allowToast);
      }
    } catch (_) {
    } finally {
      state.loading = false;
    }
  }

  function setOpen(next) {
    state.open = Boolean(next);
    const pop = ensurePopover();
    pop.classList.toggle('hidden', !state.open);
    if (state.open) {
      renderPopover();
      fetchNotifications(false);
    }
  }

  function init() {
    ['btn-notif-desk', 'btn-notif-mob'].forEach((id) => {
      const btn = document.getElementById(id);
      if (btn) {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          setOpen(!state.open);
        });
      }
    });
    const pgRefresh = document.getElementById('btn-notif-page-refresh');
    if (pgRefresh) pgRefresh.addEventListener('click', () => fetchNotifications(false));
    const pgMarkAll = document.getElementById('btn-notif-page-mark-all');
    if (pgMarkAll) pgMarkAll.addEventListener('click', async () => {
      try {
        const res = await apiReq('/notifications/read', 'POST', { all: true, category: state.category });
        if (res && res.success && res.data) applyData(res.data, false);
      } catch (_) {}
    });
    const pgClear = document.getElementById('btn-notif-page-clear');
    if (pgClear) pgClear.addEventListener('click', async () => {
      try {
        const res = await apiReq('/notifications/clear', 'POST', { category: state.category });
        if (res && res.success && res.data) applyData(res.data, false);
      } catch (_) {}
    });
    const sevSel = document.getElementById('notif-page-sev-filter');
    if (sevSel) sevSel.addEventListener('change', () => {
      state.severity = sevSel.value || 'all';
      renderFullPage();
    });

    fetchNotifications(false);
    setInterval(() => fetchNotifications(true), 10000);
  }

  document.addEventListener('DOMContentLoaded', init);
})();
