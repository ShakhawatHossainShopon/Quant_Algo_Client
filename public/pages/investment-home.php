<?php declare(strict_types=1); ?>
<div id="tab-investment-home" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-home' ? '' : ' hidden') ?>">

  <!-- Dynamic Investment Budget Progress Bar -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Investment Portfolio Workspace</h2>
          <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-[10px] font-bold uppercase text-amber-800">Coming Next</span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Multi-horizon portfolio capital allocation linked to Master Capital Hub</p>
      </div>
      <button type="button" data-go-capital class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 hover:underline">Manage Budget in Capital &rarr;</button>
    </div>

    <div class="mt-4 pt-3.5 border-t border-slate-100">
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
        <span id="inv-budget-summary" class="font-semibold text-slate-700">$0.00 Used / $0.00 Allocated</span>
        <strong id="inv-budget-remaining" class="text-indigo-700">$0.00 Remaining</strong>
      </div>
      <div class="mt-2 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
        <div id="inv-budget-bar" class="h-full rounded-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
      </div>
    </div>
  </section>

  <!-- 3 Boilerplate Portfolio Cards -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 space-y-2">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-extrabold text-slate-900">Long-Term Portfolio</h3>
        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-bold text-slate-500">Structure Ready · Coming Next</span>
      </div>
      <p class="text-xs text-slate-500 leading-relaxed">Macro swing &amp; core index/commodity holding sleeves with low-turnover compounding.</p>
    </section>

    <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 space-y-2">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-extrabold text-slate-900">Medium-Range Portfolio</h3>
        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-bold text-slate-500">Structure Ready · Coming Next</span>
      </div>
      <p class="text-xs text-slate-500 leading-relaxed">Multi-week trend &amp; seasonal rotation baskets balanced by volatility parity.</p>
    </section>

    <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 space-y-2">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-extrabold text-slate-900">Short-Term Portfolio</h3>
        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-bold text-slate-500">Structure Ready · Coming Next</span>
      </div>
      <p class="text-xs text-slate-500 leading-relaxed">Tactical liquidity &amp; event-driven yield sleeves with strict drawdown caps.</p>
    </section>
  </div>

</div>
