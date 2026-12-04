<?php declare(strict_types=1); ?>
<div id="tab-console" class="space-y-5<?= ($activeTab === 'console' ? '' : ' hidden') ?>">
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-4">
    <!-- Console Header & Action Bar -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3.5">
      <div class="min-w-0">
        <h2 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">Live Backend Console &amp; Error Monitor</h2>
        <p id="con-sync-meta" class="text-xs text-slate-500 font-mono mt-1 leading-relaxed">
          Sanitized real-time line-by-line stream from Laptop VPS (secrets automatically redacted)
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <span id="con-err15-pill" class="pill pill-emerald">Errors (15m): 0</span>
        <span id="con-warn-pill" class="pill pill-amber">Warnings: 0</span>
        <span id="con-total-pill" class="pill pill-neutral font-mono">0 lines</span>
        <button type="button" id="btn-con-pause" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">Pause Refresh</button>
        <button type="button" id="btn-con-copy" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">Copy Logs</button>
        <button type="button" id="btn-con-refresh" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm transition-colors">Refresh</button>
      </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="flex flex-col lg:flex-row lg:items-center gap-2.5 pt-3 border-t border-slate-100">
      <div class="con-chip-group flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter log level">
        <button type="button" class="con-chip active" data-con-level="ALL">ALL</button>
        <button type="button" class="con-chip" data-con-level="ERRORS">ERRORS</button>
        <button type="button" class="con-chip" data-con-level="WARNINGS">WARNINGS</button>
        <button type="button" class="con-chip" data-con-level="INFO">INFO</button>
      </div>

      <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1">
        <select id="con-source-filter" class="bt-select sm:w-44 text-xs" aria-label="Filter source">
          <option value="ALL">All Sources</option>
          <option value="LIVE_ALGO">LIVE_ALGO</option>
          <option value="MT5">MT5</option>
          <option value="SYNC">SYNC</option>
          <option value="SENTINEL">SENTINEL</option>
          <option value="BACKTEST">BACKTEST</option>
          <option value="API">API</option>
        </select>

        <input type="text" id="con-search" class="flex-1 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-xs text-slate-900 placeholder:text-slate-400" placeholder="Search message, file:line, or traceback..." autocomplete="off" />
      </div>
    </div>

    <!-- Pure Light-Mode Console Viewport -->
    <div id="con-log-viewport" class="con-viewport rounded-xl border border-slate-200/90">
      <div class="con-empty">Loading live backend console...</div>
    </div>
  </section>
</div>
