<?php declare(strict_types=1); ?>
<div id="tab-hedge-home" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'hedge-home' ? '' : ' hidden') ?>">

  <!-- Dynamic Hedge Budget Progress Bar -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Hedge Trading Workspace</h2>
          <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-[10px] font-bold uppercase text-amber-800">Coming Next</span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Independent strategy-based hedging capital pool linked to Master Capital Hub</p>
      </div>
      <button type="button" data-go-capital class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 hover:underline">Manage Budget in Capital &rarr;</button>
    </div>

    <div class="mt-4 pt-3.5 border-t border-slate-100">
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
        <span id="hedge-budget-summary" class="font-semibold text-slate-700">$0.00 Used / $0.00 Allocated</span>
        <strong id="hedge-budget-remaining" class="text-indigo-700">$0.00 Remaining</strong>
      </div>
      <div class="mt-2 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
        <div id="hedge-budget-bar" class="h-full rounded-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
      </div>
    </div>
  </section>

  <!-- Strategy-Based Hedging Workspace Boilerplate Card -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-5 space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h3 class="text-sm font-extrabold text-slate-900">Strategy-Based Hedging Desk</h3>
      <span class="px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-bold text-slate-600">Independent Strategy-Based Hedging Desk · Coming Next</span>
    </div>
    <p class="text-xs text-slate-500 leading-relaxed max-w-2xl">
      Dedicated delta-neutral, cross-pair correlation, and drawdown-shield hedging strategies will deploy here under their own isolated MT5 Magic Numbers and Hedge Department Budget.
    </p>
  </section>

</div>
