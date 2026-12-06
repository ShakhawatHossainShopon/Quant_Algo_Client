<?php declare(strict_types=1); ?>
<div id="tab-strategies" class="space-y-4<?= ($activeTab === 'strategies' ? '' : ' hidden') ?>">
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-3.5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <h2 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">Quant Strategies</h2>
        <p class="text-xs sm:text-[13px] text-slate-500 mt-0.5">
          Production strategies synced automatically from Laptop VPS (<code class="px-1.5 py-0.5 rounded bg-slate-100 text-indigo-700 font-mono text-[11px]">quant/strategies/</code>)
        </p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <span id="strat-count-pill" class="pill pill-indigo">Syncing...</span>
        <button type="button" id="btn-refresh-strategies" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">Refresh</button>
      </div>
    </div>

    <!-- Search, Filter & View Toggle -->
    <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1">
        <input
          type="text"
          id="strat-search"
          placeholder="Search strategy name, model_id, or keyword..."
          class="w-full sm:w-64 px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        />
        <select id="strat-filter" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 focus:outline-none">
          <option value="ALL">All Strategies</option>
          <option value="trend">Trend / EMA / Pullback</option>
          <option value="mean">Mean Reversion / RSI / BB</option>
          <option value="smc">SMC / ICT / FVG</option>
          <option value="breakout">Breakout / ORB / VWAP</option>
        </select>
      </div>
      <div class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-50 p-0.5 self-start sm:self-auto" id="strat-view-toggle">
        <button type="button" data-strat-view="grid" class="px-2.5 py-1 rounded-lg bg-white shadow-xs text-[11px] font-bold text-slate-900">Grid</button>
        <button type="button" data-strat-view="table" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold text-slate-500 hover:text-slate-800">Table</button>
      </div>
    </div>
  </section>

  <section id="strategies-loading" class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 hidden">
    <div class="skeleton skel-headline"></div>
    <div class="skeleton skel-sub mb-4"></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
      <div class="skeleton skel-input"></div>
      <div class="skeleton skel-input"></div>
      <div class="skeleton skel-input"></div>
    </div>
  </section>

  <div id="strategies-list"></div>
</div>
