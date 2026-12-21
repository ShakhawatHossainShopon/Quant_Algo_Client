<?php declare(strict_types=1); ?>
<div id="tab-drawdown-control" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'drawdown-control' ? '' : ' hidden') ?>">

  <!-- Simple Header -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2.5">
      <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Drawdown Control</h2>
      <span id="dc-univ-pill" class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">Universal: OFF</span>
      <span id="dc-daily-pill" class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">Daily: OK</span>
      <span data-cap-updated class="text-[11px] font-mono text-slate-400">Syncing…</span>
    </div>
    <button type="button" data-cap-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
  </section>

  <!-- Simple 2-Card Control Form -->
  <form id="form-dd-control" class="grid grid-cols-1 lg:grid-cols-2 gap-4">

    <!-- 1. Universal Drawdown (Account Balance Protection) -->
    <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
          <div>
            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">1. Universal Drawdown</h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Account-level limit — closes ALL open positions if hit</p>
          </div>
          <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-800 cursor-pointer">
            <input id="dc-univ-enabled" type="checkbox" class="rounded border-slate-300 text-slate-900 focus:ring-slate-500" />
            <span>ON</span>
          </label>
        </div>

        <div class="p-4 space-y-3">
          <div class="flex items-center justify-between text-xs font-mono bg-slate-50 rounded-lg border border-slate-200/80 px-3 py-2">
            <span class="text-slate-600">Current Loss: <strong id="dc-univ-loss" class="text-rose-700">-$0.00</strong></span>
            <span id="dc-univ-anchor-lbl" class="text-slate-500">Anchor: $0.00</span>
          </div>
          <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
            <div id="dc-univ-bar" class="h-full bg-rose-600 transition-all duration-300" style="width:0%"></div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 mb-1">Universal Limit ($)</label>
              <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
                <input id="dc-univ-limit" type="number" step="1" min="0" value="0" placeholder="500" class="w-full pl-7 pr-3 py-2 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-500" />
              </div>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 mb-1">Anchor Balance ($ · 0 = Auto)</label>
              <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
                <input id="dc-univ-anchor" type="number" step="1" min="0" value="0" placeholder="0" class="w-full pl-7 pr-3 py-2 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-500" />
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 2. Daily Drawdown (3:00 AM BDT Reset · 80% Entry Block + 90% Auto-Hedge Investment) -->
    <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-indigo-100 bg-indigo-50/40">
          <div>
            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">2. Daily Drawdown <span class="text-[10px] font-mono font-bold text-indigo-600 ml-1">(3:00 AM BDT Reset)</span></h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Auto-calculates 80% entry stop &amp; 90% Investment hedge inside your limit</p>
          </div>
          <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-indigo-200 text-xs font-bold text-indigo-700 cursor-pointer">
            <input id="dc-daily-enabled" type="checkbox" checked class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500" />
            <span>ON</span>
          </label>
        </div>

        <div class="p-4 space-y-3">
          <div class="grid grid-cols-2 gap-2 text-xs font-mono">
            <div class="rounded-lg border border-slate-200/80 bg-slate-50 px-3 py-2">
              <span class="text-[10px] font-sans text-slate-500 block">Algo/Manual Risk (80% Gate)</span>
              <strong id="dc-daily-risk-taken" class="text-slate-900">$0.00 / $80.00</strong>
            </div>
            <div class="rounded-lg border border-slate-200/80 bg-slate-50 px-3 py-2">
              <span class="text-[10px] font-sans text-slate-500 block">Today Equity DD (90% Hedge)</span>
              <strong id="dc-daily-loss" class="text-rose-700">-$0.00 / -$90.00</strong>
            </div>
          </div>
          <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
            <div id="dc-daily-bar" class="h-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 items-end">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 mb-1">Daily Limit ($)</label>
              <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-slate-400">$</span>
                <input id="dc-daily-limit" type="number" step="1" min="0" value="100" placeholder="100" class="w-full pl-7 pr-3 py-2 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
            </div>
            <label class="rounded-lg border border-amber-200/90 bg-amber-50/40 px-3 py-2 flex items-center justify-between gap-2 cursor-pointer">
              <div>
                <div class="text-xs font-extrabold text-amber-900">90% Auto-Hedge</div>
                <div class="text-[10px] text-amber-700">Lock Investment (Keep Algo/Manual)</div>
              </div>
              <input id="dc-daily-hedge-90" type="checkbox" checked class="w-4 h-4 rounded border-amber-300 text-amber-600 focus:ring-amber-500 shrink-0" />
            </label>
          </div>
        </div>
      </div>

      <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex items-center justify-end">
        <button type="submit" id="btn-dc-save" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition">Save Settings</button>
      </div>
    </section>

  </form>
</div>
