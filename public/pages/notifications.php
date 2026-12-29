<?php declare(strict_types=1); ?>
<div id="tab-notifications" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'notifications' ? '' : ' hidden') ?>">

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-b border-slate-100 bg-slate-50/70">
      <div class="flex flex-wrap items-center gap-2.5 min-w-0">
        <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono text-[10px] font-extrabold uppercase tracking-wider">Alerts Hub</span>
        <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Universal Notifications</h2>
        <span id="notif-page-unread-pill" class="px-2 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">0 unread</span>
      </div>
      <div class="flex flex-wrap items-center gap-1.5 shrink-0">
        <button type="button" id="btn-notif-page-refresh" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
        <button type="button" id="btn-notif-page-mark-all" class="px-2.5 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-bold text-indigo-700 transition">Mark All Read</button>
        <button type="button" id="btn-notif-page-clear" class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-xs font-bold text-rose-700 transition">Clear</button>
      </div>
    </div>

    <!-- Category + Severity Filter Bar -->
    <div class="px-4 py-2.5 border-b border-slate-100 bg-white flex flex-wrap items-center justify-between gap-2">
      <div id="notif-page-cat-tabs" class="flex flex-wrap items-center gap-1.5"></div>
      <div class="flex items-center gap-1.5">
        <select id="notif-page-sev-filter" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 text-[11px] font-semibold text-slate-700 outline-none">
          <option value="all">All Severities</option>
          <option value="success">Success</option>
          <option value="info">Info</option>
          <option value="warn">Warning</option>
          <option value="error">Error / Critical</option>
        </select>
      </div>
    </div>

    <!-- Full Notification Feed -->
    <div id="notif-page-list" class="divide-y divide-slate-100 bg-white">
      <div class="p-8 text-center text-xs text-slate-400 font-mono">Loading notifications…</div>
    </div>
  </section>

</div>
