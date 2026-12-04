<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Quant Algo VPS — trade.ponnostack.shop</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
            mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
          },
        },
      },
    };
  </script>
  <link rel="stylesheet" href="assets/style.css?v=27" />
</head>
<body class="is-loading bg-slate-50 text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900">
  <!-- Desktop Fixed Institutional Sidebar (always visible on >= 1024px) -->
  <aside class="desktop-sidebar fixed inset-y-0 left-0 w-64 flex-col bg-white border-r border-slate-200/90 z-30 shadow-[1px_0_0_rgba(15,23,42,0.03)]">
    <!-- Brand -->
    <div class="px-5 py-4 border-b border-slate-200/80">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-slate-900 text-white flex items-center justify-center shadow-sm shrink-0">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
          </svg>
        </div>
        <div class="min-w-0">
          <div class="text-[14px] font-extrabold tracking-tight text-slate-900 truncate">QUANT ALGO</div>
          <div class="text-[11px] font-mono font-medium text-slate-500 truncate">VPS NOC · E40-70</div>
        </div>
      </div>
    </div>

    <!-- Grouped Navigation (All 8 Pages Linked Cleanly) -->
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
      <div>
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Infrastructure</div>
        <div class="space-y-1">
          <button type="button" class="tw-nav-item active w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="noc">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7m0 0a3 3 0 01-3 3m0 3h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008zm-3 6h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008z" /></svg>
            <span>VPS Overview</span>
          </button>
        </div>
      </div>

      <div>
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Trading Engine</div>
        <div class="space-y-1">
          <button type="button" class="tw-nav-item w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="algo-clients">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
            <span>Algo Clients</span>
          </button>
          <button type="button" class="tw-nav-item w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="backtest">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" /></svg>
            <span>Backtest</span>
          </button>
        </div>
      </div>

      <div>
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Quant Blueprints</div>
        <div class="space-y-1">
          <button type="button" class="tw-nav-item w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="strategies">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" /></svg>
            <span>Strategies</span>
          </button>
          <button type="button" class="tw-nav-item w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="risk-models">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
            <span>Risk Models</span>
          </button>
          <button type="button" class="tw-nav-item w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="daily-drawdown">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <span>Daily Drawdown</span>
          </button>
        </div>
      </div>

      <div>
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">System</div>
        <div class="space-y-1">
          <button type="button" class="tw-nav-item w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="console">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 7.5l3 2.25-3 2.25m4.5 0h3m-9 8.25h13.5A2.25 2.25 0 0021 18V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v12a2.25 2.25 0 002.25 2.25z" /></svg>
            <span>Console</span>
            <span id="nav-console-err-badge" class="nav-err-badge hidden ml-auto">0</span>
          </button>
          <button type="button" class="tw-nav-item w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="admins">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
            <span>Admins</span>
          </button>
        </div>
      </div>
    </nav>

    <!-- Sidebar Footer -->
    <div class="p-3 border-t border-slate-100 space-y-2">
      <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/70">
        <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Production Node</div>
        <div class="text-[11px] font-mono font-semibold text-slate-700 truncate">trade.ponnostack.shop</div>
      </div>
      <button id="btn-logout" type="button" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" /></svg>
        <span>Sign Out</span>
      </button>
    </div>
  </aside>

  <!-- Mobile Slim Sticky Topbar (< 1024px — navigation moved to Native App Bottom Bar) -->
  <header class="mobile-header sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/90">
    <div class="flex items-center justify-between px-4 py-2.5">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center shrink-0 shadow-sm">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
          </svg>
        </div>
        <div class="min-w-0">
          <div class="text-[13px] font-extrabold tracking-tight text-slate-900 leading-tight truncate">QUANT ALGO</div>
          <div id="mobile-page-subtitle" class="text-[10px] font-mono text-slate-500 truncate">VPS Overview · E40-70</div>
        </div>
      </div>
      <button id="btn-mobile-logout" type="button" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-slate-600 bg-slate-50 border border-slate-200 hover:bg-rose-50 hover:text-rose-700">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" /></svg>
        <span>Sign Out</span>
      </button>
    </div>
  </header>

  <!-- Native App-Style Mobile Bottom Navigation (< 1024px) -->
  <nav class="mobile-bottom-nav fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-4px_16px_rgba(15,23,42,0.06)] items-stretch justify-around px-1 pt-1.5" aria-label="Mobile Navigation">
    <button type="button" class="tw-bnav-item active flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="noc">
      <span class="tw-bnav-icon-wrap w-9 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7" /></svg>
      </span>
      <span>Overview</span>
    </button>

    <button type="button" class="tw-bnav-item flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="algo-clients">
      <span class="tw-bnav-icon-wrap w-9 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
      </span>
      <span>Algos</span>
    </button>

    <button type="button" class="tw-bnav-item flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="backtest">
      <span class="tw-bnav-icon-wrap w-9 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" /></svg>
      </span>
      <span>Backtest</span>
    </button>

    <button type="button" class="tw-bnav-item flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500 relative" data-tab="console">
      <span class="tw-bnav-icon-wrap w-9 h-6 rounded-full flex items-center justify-center transition relative">
        <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 7.5l3 2.25-3 2.25m4.5 0h3m-9 8.25h13.5A2.25 2.25 0 0021 18V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v12a2.25 2.25 0 002.25 2.25z" /></svg>
        <span id="mob-console-err-dot" class="hidden absolute -top-0.5 right-0.5 w-2 h-2 rounded-full bg-rose-600 ring-2 ring-white"></span>
      </span>
      <span>Console</span>
    </button>

    <button id="btn-mobile-more" type="button" class="tw-bnav-item flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" aria-expanded="false" aria-controls="mobile-more-sheet">
      <span class="tw-bnav-icon-wrap w-9 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[18px] h-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
      </span>
      <span>More</span>
    </button>
  </nav>

  <!-- Mobile Slide-Up Bottom Sheet for Quant Blueprints & System (< 1024px) -->
  <div id="mobile-more-sheet" class="mobile-sheet-root hidden fixed inset-0 z-50">
    <div id="mobile-sheet-backdrop" class="absolute inset-0 bg-slate-900/40 backdrop-blur-[2px]"></div>
    <div class="absolute inset-x-0 bottom-0 bg-white rounded-t-2xl border-t border-slate-200 shadow-2xl px-4 pt-3 pb-6">
      <div class="w-10 h-1 rounded-full bg-slate-300 mx-auto mb-3.5"></div>
      <div class="flex items-center justify-between mb-3 px-1">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Quant Blueprints &amp; System</span>
        <button id="btn-close-mobile-sheet" type="button" class="text-xs font-semibold text-slate-500 hover:text-slate-900 px-2 py-1 rounded-lg bg-slate-100">Close</button>
      </div>
      <div class="grid grid-cols-2 gap-2.5">
        <button type="button" class="tw-sheet-item flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="strategies">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3" /></svg>
          <span>Strategies</span>
        </button>
        <button type="button" class="tw-sheet-item flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="risk-models">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
          <span>Risk Models</span>
        </button>
        <button type="button" class="tw-sheet-item flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="daily-drawdown">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
          <span>Daily Drawdown</span>
        </button>
        <button type="button" class="tw-sheet-item flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="admins">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
          <span>Admins</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Main Workspace Container -->
  <div class="workspace-shell min-h-screen">
    <!-- Institutional Desktop Workspace Header Bar -->
    <div class="desktop-sidebar sticky top-0 z-20 h-14 px-8 bg-white/90 backdrop-blur border-b border-slate-200/80 items-center justify-between">
      <div class="flex items-center gap-2 text-xs">
        <span class="font-semibold text-slate-400">Quant Terminal</span>
        <span class="text-slate-300">/</span>
        <span id="workspace-page-title" class="font-bold text-slate-900">VPS Overview</span>
      </div>
      <div class="flex items-center gap-2.5 text-[11px] font-mono text-slate-500">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200/80 text-slate-700 font-semibold">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Exness MT5 Node
        </span>
        <span class="px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200/80">UTC+6 BDT</span>
      </div>
    </div>

    <main class="max-w-[1340px] mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-6">
      <div id="toast" class="toast hidden"></div>

      <!-- Critical Action Required Banner -->
      <section id="action-required-banner" class="hidden mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3.5 text-rose-900 shadow-sm">
        <div class="text-sm font-bold text-rose-800">🚨 Manual Power-On Required</div>
        <div id="action-required-detail" class="text-xs text-rose-700 mt-1 leading-relaxed">
          The laptop VPS has shut down on low battery or been unexpectedly offline for over 6 hours.
        </div>
      </section>

      <!-- =========================================================
           PAGE 1: VPS NOC OVERVIEW (100% TAILWIND PURE LIGHT MODE)
           ========================================================= -->
      <div id="tab-noc" class="space-y-5">

        <!-- 1. Executive Live Status & Operating Mode Command Bar -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5">
          <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="min-w-0 space-y-1">
              <div class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Live Laptop Status</div>
              <div class="skel-wrap">
                <div class="skeleton skel-headline"></div>
                <div id="vps-status-badge" class="real-content text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 leading-snug">Waiting for heartbeat...</div>
              </div>
              <div id="vps-status-reason" class="real-content text-xs sm:text-[13px] font-medium text-slate-600"></div>
              <div class="skel-wrap pt-0.5">
                <div class="skeleton skel-sub"></div>
                <div id="vps-sync-meta" class="real-content text-[11px] font-mono text-slate-500">Last sync: —</div>
              </div>
            </div>

            <div class="flex flex-col sm:items-start xl:items-end gap-2 shrink-0">
              <div class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Operating Mode (1-Click)</div>
              <div class="inline-flex flex-wrap sm:flex-nowrap items-center gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/80 w-full sm:w-auto">
                <button id="btn-mode-day" type="button" class="btn-seg tw-seg flex-1 sm:flex-initial px-3 py-2 rounded-lg text-xs font-medium text-slate-600 border border-transparent hover:text-slate-900 transition" data-mode="SCHEDULED_12_21">☀️ Fixed (12 PM – 9 PM BDT)</button>
                <button id="btn-mode-247" type="button" class="btn-seg tw-seg flex-1 sm:flex-initial px-3 py-2 rounded-lg text-xs font-medium text-slate-600 border border-transparent hover:text-slate-900 transition" data-mode="FULL_24_7">🔥 24/7 Full VPS</button>
              </div>
              <div id="sleep-countdown-card" class="hidden inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-[11px] font-mono font-semibold text-indigo-700">
                <span id="sleep-countdown-text">⏳ Sleep in —</span>
              </div>
            </div>
          </div>
        </section>

        <!-- 2. FIRST MAIN SECTION: Laptop Physical & Hardware Health -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
          <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div>
              <h2 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Laptop Physical &amp; Hardware Health</h2>
              <p class="text-xs text-slate-500 mt-0.5">Real-time chassis, power, resource, and process telemetry from Lenovo E40-70</p>
            </div>
            <div class="skel-wrap shrink-0">
              <div class="skeleton skel-pill"></div>
              <span id="lid-state-pill" class="pill pill-neutral real-content">Lid: Unknown</span>
            </div>
          </div>

          <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Power & Battery -->
            <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 p-4 flex flex-col">
              <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200/70">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Power &amp; Battery</span>
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
              </div>
              <div class="skel-wrap flex-1">
                <div class="skeleton skel-row"></div>
                <div class="skeleton skel-row"></div>
                <div class="skeleton skel-row"></div>
                <div class="real-content space-y-2.5 text-xs">
                  <div class="flex items-center justify-between gap-2 py-0.5">
                    <span class="text-slate-500">AC Power</span>
                    <strong id="hw-ac" class="font-semibold text-slate-900 text-right">—</strong>
                  </div>
                  <div class="flex items-center justify-between gap-2 py-0.5 border-t border-slate-200/50 pt-2">
                    <span class="text-slate-500">Battery Charge</span>
                    <strong id="hw-battery-charge" class="font-mono-num font-semibold text-slate-900 text-right">—</strong>
                  </div>
                  <div class="flex items-center justify-between gap-2 py-0.5 border-t border-slate-200/50 pt-2">
                    <span class="text-slate-500">Conservation Lock</span>
                    <strong id="hw-conservation" class="font-semibold text-slate-900 text-right">—</strong>
                  </div>
                  <div class="flex items-center justify-between gap-2 py-0.5 border-t border-slate-200/50 pt-2">
                    <span class="text-slate-500">Battery Health</span>
                    <strong id="hw-battery-health" class="font-mono-num font-semibold text-slate-900 text-right">—</strong>
                  </div>
                </div>
              </div>
            </div>

            <!-- System Resources -->
            <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 p-4 flex flex-col">
              <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200/70">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">System Resources</span>
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
              </div>
              <div class="skel-wrap flex-1">
                <div class="skeleton skel-row"></div>
                <div class="skeleton skel-row"></div>
                <div class="skeleton skel-row"></div>
                <div class="real-content space-y-2.5 text-xs">
                  <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                      <span class="text-slate-500">CPU Load</span>
                      <strong id="hw-cpu-text" class="font-mono-num font-semibold text-slate-900">—</strong>
                    </div>
                    <div class="h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                      <div id="hw-cpu-bar" class="meter-fill meter-indigo h-full rounded-full transition-all duration-300" style="width:0%"></div>
                    </div>
                  </div>
                  <div class="pt-1">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                      <span class="text-slate-500">Memory (RAM)</span>
                      <strong id="hw-ram-text" class="font-mono-num font-semibold text-slate-900">—</strong>
                    </div>
                    <div class="h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                      <div id="hw-ram-bar" class="meter-fill meter-emerald h-full rounded-full transition-all duration-300" style="width:0%"></div>
                    </div>
                  </div>
                  <div class="flex items-center justify-between gap-2 border-t border-slate-200/50 pt-2">
                    <span class="text-slate-500">Disk C: Free / Total</span>
                    <strong id="hw-disk-text" class="font-mono-num font-semibold text-slate-900 text-right">—</strong>
                  </div>
                  <div class="border-t border-slate-200/50 pt-2">
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-slate-500">CPU Thermal</span>
                      <strong id="hw-temp-text" class="font-mono-num font-semibold text-slate-900 text-right">—</strong>
                    </div>
                    <div class="text-[10px] text-slate-400 mt-1 leading-snug">Cool &lt;45°C · Normal 45–65°C · Warm 65–80°C · Hot 80–90°C · Crit &gt;90°C</div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Connectivity & Runtime -->
            <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 p-4 flex flex-col">
              <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200/70">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Connectivity &amp; Runtime</span>
                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
              </div>
              <div class="skel-wrap flex-1">
                <div class="skeleton skel-row"></div>
                <div class="skeleton skel-row"></div>
                <div class="skeleton skel-row"></div>
                <div class="real-content space-y-2.5 text-xs">
                  <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Wi-Fi Network</span>
                    <strong id="hw-wifi" class="font-semibold text-slate-900 text-right">—</strong>
                  </div>
                  <div class="border-t border-slate-200/50 pt-2">
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-slate-500">Network Latency</span>
                      <strong id="hw-latency" class="font-mono-num font-semibold text-slate-900 text-right">—</strong>
                    </div>
                    <div class="text-[10px] text-slate-400 mt-1 leading-snug">BD→SG CDN RTT: &lt;80ms Good · 80–180ms Fair · &gt;180ms High</div>
                  </div>
                  <div class="flex items-center justify-between gap-2 border-t border-slate-200/50 pt-2">
                    <span class="text-slate-500">Windows Uptime</span>
                    <strong id="hw-win-uptime" class="font-mono-num font-semibold text-slate-900 text-right">—</strong>
                  </div>
                  <div class="flex items-center justify-between gap-2 border-t border-slate-200/50 pt-2">
                    <span class="text-slate-500">Sentinel Uptime</span>
                    <strong id="hw-sentinel-uptime" class="font-mono-num font-semibold text-slate-900 text-right">—</strong>
                  </div>
                  <div class="flex items-center justify-between gap-2 border-t border-slate-200/50 pt-2">
                    <span class="text-slate-500">MT5 Process</span>
                    <strong id="hw-mt5-proc" class="font-mono-num font-semibold text-slate-900 text-right">—</strong>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- 3. Pure-Time Uptime & Gap KPI Grid (ZERO PERCENTAGES) -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
          <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Running Continuously</div>
            <div class="skel-wrap mt-2">
              <div class="skeleton skel-kpi"></div>
              <div id="kpi-continuous" class="real-content text-2xl sm:text-[26px] font-bold font-mono-num tracking-tight text-slate-900">0m</div>
            </div>
            <div class="skel-wrap mt-1.5">
              <div class="skeleton skel-meta"></div>
              <div id="kpi-continuous-sub" class="real-content text-xs text-slate-500">Uninterrupted session</div>
            </div>
          </article>

          <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Today's Gap</div>
            <div class="skel-wrap mt-2">
              <div class="skeleton skel-kpi"></div>
              <div id="kpi-today-gap" class="real-content text-2xl sm:text-[26px] font-bold font-mono-num tracking-tight text-slate-900">0m</div>
            </div>
            <div class="skel-wrap mt-1.5">
              <div class="skeleton skel-meta"></div>
              <div id="kpi-today-active" class="real-content text-xs font-mono-num text-slate-500">Active: 0m</div>
            </div>
          </article>

          <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">This Week's Gap (7d)</div>
            <div class="skel-wrap mt-2">
              <div class="skeleton skel-kpi"></div>
              <div id="kpi-week-gap" class="real-content text-2xl sm:text-[26px] font-bold font-mono-num tracking-tight text-slate-900">0m</div>
            </div>
            <div class="skel-wrap mt-1.5">
              <div class="skeleton skel-meta"></div>
              <div id="kpi-week-active" class="real-content text-xs font-mono-num text-slate-500">Active: 0m</div>
            </div>
          </article>

          <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">This Month's Gap</div>
            <div class="skel-wrap mt-2">
              <div class="skeleton skel-kpi"></div>
              <div id="kpi-month-gap" class="real-content text-2xl sm:text-[26px] font-bold font-mono-num tracking-tight text-slate-900">0m</div>
            </div>
            <div class="skel-wrap mt-1.5">
              <div class="skeleton skel-meta"></div>
              <div id="kpi-month-active" class="real-content text-xs font-mono-num text-slate-500">Active: 0m · Power cuts: 0</div>
            </div>
          </article>
        </section>

        <!-- 4. Collapsible Electricity & Estimated Bill (BDT) Card -->
        <section id="energy-card" class="is-collapsed bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
          <div id="energy-toggle-header" class="px-4 sm:px-5 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3 cursor-pointer hover:bg-slate-50/70 transition select-none" role="button" tabindex="0" aria-expanded="false">
            <div>
              <h2 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">⚡ Electricity &amp; Estimated Bill (BDT)</h2>
              <p class="text-xs text-slate-500 mt-0.5">Real-time load-calibrated wall draw &amp; BDT bill (click to expand)</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <div class="skel-wrap">
                <div class="skeleton skel-pill"></div>
                <span id="energy-live-watts-pill" class="pill pill-indigo real-content font-mono-num">0.0 W · Load-Calibrated</span>
              </div>
              <span id="energy-header-summary" class="pill pill-emerald real-content font-mono-num">Month: ৳0.00</span>
              <button type="button" id="btn-toggle-energy" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 transition" aria-label="Toggle Estimated Bill">
                <span id="energy-chevron">▾</span> Details
              </button>
            </div>
          </div>

          <div id="energy-collapsible-body" class="border-t border-slate-100 px-4 sm:px-5 py-4 bg-slate-50/50 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <form id="form-tariff" class="inline-flex flex-wrap items-center gap-2">
                <label for="tariff-input" class="text-xs font-semibold text-slate-600">Electricity Rate (৳ / Unit)</label>
                <input type="number" id="tariff-input" step="0.1" min="0.1" max="500" value="11.0" required class="w-24 px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-mono-num font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" />
                <button type="submit" id="btn-save-tariff" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 transition">Save</button>
              </form>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div class="rounded-xl bg-white border border-slate-200/80 p-3.5">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Today</div>
                <div class="skel-wrap mt-1.5">
                  <div class="skeleton skel-kpi"></div>
                  <div id="energy-today-cost" class="real-content text-xl font-bold font-mono-num text-slate-900">৳0.00</div>
                </div>
                <div class="skel-wrap mt-1">
                  <div class="skeleton skel-meta"></div>
                  <div id="energy-today-kwh" class="real-content text-xs font-mono-num text-slate-500">0.000 kWh</div>
                </div>
              </div>

              <div class="rounded-xl bg-white border border-slate-200/80 p-3.5">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">This Week (7d)</div>
                <div class="skel-wrap mt-1.5">
                  <div class="skeleton skel-kpi"></div>
                  <div id="energy-week-cost" class="real-content text-xl font-bold font-mono-num text-slate-900">৳0.00</div>
                </div>
                <div class="skel-wrap mt-1">
                  <div class="skeleton skel-meta"></div>
                  <div id="energy-week-kwh" class="real-content text-xs font-mono-num text-slate-500">0.000 kWh</div>
                </div>
              </div>

              <div class="rounded-xl bg-white border border-slate-200/80 p-3.5">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">This Month</div>
                <div class="skel-wrap mt-1.5">
                  <div class="skeleton skel-kpi"></div>
                  <div id="energy-month-cost" class="real-content text-xl font-bold font-mono-num text-slate-900">৳0.00</div>
                </div>
                <div class="skel-wrap mt-1">
                  <div class="skeleton skel-meta"></div>
                  <div id="energy-month-kwh" class="real-content text-xs font-mono-num text-slate-500">0.000 kWh</div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- 5. Laptop State Time Breakdown + MT5 Terminal Link -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
          <!-- State Time Breakdown (7 cols) -->
          <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
              <div>
                <h2 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Laptop State Time Breakdown</h2>
                <p class="text-xs text-slate-500 mt-0.5">Exact cumulative time spent in each operating state (BDT UTC+6)</p>
              </div>
              <span id="breakdown-month-pill" class="pill pill-indigo font-mono-num shrink-0">—</span>
            </div>

            <div class="p-4 sm:p-5 skel-wrap">
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="real-content overflow-x-auto">
                <table class="w-full text-left text-xs">
                  <thead>
                    <tr class="border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                      <th class="pb-2.5 pr-3">State</th>
                      <th class="pb-2.5 px-3">Today</th>
                      <th class="pb-2.5 pl-3">Current Month</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-slate-100 text-slate-700">
                    <tr class="hover:bg-slate-50/70">
                      <td class="py-2.5 pr-3 font-medium"><span class="inline-block w-2 h-2 rounded-full bg-emerald-500 mr-2"></span>Active Running</td>
                      <td id="bd-today-active" class="py-2.5 px-3 font-mono-num font-semibold text-slate-900">0m</td>
                      <td id="bd-month-active" class="py-2.5 pl-3 font-mono-num font-semibold text-slate-900">0m</td>
                    </tr>
                    <tr class="hover:bg-slate-50/70">
                      <td class="py-2.5 pr-3 font-medium"><span class="inline-block w-2 h-2 rounded-full bg-amber-500 mr-2"></span>Trying to Activate</td>
                      <td id="bd-today-trying" class="py-2.5 px-3 font-mono-num font-semibold text-slate-900">0m</td>
                      <td id="bd-month-trying" class="py-2.5 pl-3 font-mono-num font-semibold text-slate-900">0m</td>
                    </tr>
                    <tr class="hover:bg-slate-50/70">
                      <td class="py-2.5 pr-3 font-medium"><span class="inline-block w-2 h-2 rounded-full bg-indigo-500 mr-2"></span>Night Sleep</td>
                      <td id="bd-today-night" class="py-2.5 px-3 font-mono-num font-semibold text-slate-900">0m</td>
                      <td id="bd-month-night" class="py-2.5 pl-3 font-mono-num font-semibold text-slate-900">0m</td>
                    </tr>
                    <tr class="hover:bg-slate-50/70">
                      <td class="py-2.5 pr-3 font-medium"><span class="inline-block w-2 h-2 rounded-full bg-amber-400 mr-2"></span>Power-Cut Sleep</td>
                      <td id="bd-today-powercut" class="py-2.5 px-3 font-mono-num font-semibold text-slate-900">0m</td>
                      <td id="bd-month-powercut" class="py-2.5 pl-3 font-mono-num font-semibold text-slate-900">0m</td>
                    </tr>
                    <tr class="hover:bg-slate-50/70">
                      <td class="py-2.5 pr-3 font-medium"><span class="inline-block w-2 h-2 rounded-full bg-rose-500 mr-2"></span>Offline Gap</td>
                      <td id="bd-today-gap" class="py-2.5 px-3 font-mono-num font-semibold text-slate-900">0m</td>
                      <td id="bd-month-gap" class="py-2.5 pl-3 font-mono-num font-semibold text-slate-900">0m</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- MT5 Terminal Link Card (5 cols) -->
          <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col">
            <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
              <div>
                <h2 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">MT5 Terminal Link</h2>
                <p class="text-xs text-slate-500 mt-0.5">Broker bridge connectivity &amp; live balance</p>
              </div>
              <div class="skel-wrap shrink-0">
                <div class="skeleton skel-pill"></div>
                <span id="mt5-conn-pill" class="pill pill-neutral real-content">Checking...</span>
              </div>
            </div>

            <div class="p-4 sm:p-5 flex-1 skel-wrap">
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="real-content space-y-3 text-xs">
                <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                  <span class="text-slate-500">Account Number</span>
                  <strong id="mt5-login" class="font-mono-num font-semibold text-slate-900">—</strong>
                </div>
                <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                  <span class="text-slate-500">Broker Server</span>
                  <strong id="mt5-server" class="font-mono-num font-semibold text-slate-900">—</strong>
                </div>
                <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                  <span class="text-slate-500">Account Type</span>
                  <span id="mt5-type-pill" class="pill pill-neutral">—</span>
                </div>
                <div class="mt-2 rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-3 flex items-center justify-between gap-2">
                  <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Live Balance</span>
                  <strong id="mt5-balance" class="text-lg font-extrabold font-mono-num text-slate-900">—</strong>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- 6. Current Month State Log (Scrollable) + Static Monthly Archives -->
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-5">
          <!-- Current Month State Log (7 cols) -->
          <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
              <h2 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Current Month State Log</h2>
              <p class="text-xs text-slate-500 mt-0.5">Recent state intervals (bounded to current BDT month)</p>
            </div>

            <div class="p-4 sm:p-5 skel-wrap">
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div class="real-content overflow-x-auto max-h-[340px] overflow-y-auto rounded-xl border border-slate-200/70">
                <table class="noc-table w-full text-left text-xs">
                  <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 z-10">
                    <tr>
                      <th class="py-2.5 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">State</th>
                      <th class="py-2.5 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Cause / Reason</th>
                      <th class="py-2.5 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Start (BDT)</th>
                      <th class="py-2.5 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">End (BDT)</th>
                      <th class="py-2.5 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Duration</th>
                    </tr>
                  </thead>
                  <tbody id="state-events-tbody" class="divide-y divide-slate-100">
                    <tr><td colspan="5" class="py-6 text-center text-slate-400">No intervals recorded yet</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Static Monthly Archives (5 cols) -->
          <div class="xl:col-span-5 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-slate-100">
              <h2 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Static Monthly Archives</h2>
              <p class="text-xs text-slate-500 mt-0.5">Permanent low-footprint summaries of completed months</p>
            </div>

            <div class="p-4 sm:p-5 skel-wrap">
              <div class="skeleton skel-row"></div>
              <div class="skeleton skel-row"></div>
              <div id="monthly-archives-container" class="real-content">
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 text-xs text-slate-500">
                  Current month active — first static archive locks at month end.
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>

    <!-- ALGO CLIENTS TAB (LIVE EXECUTION + REMOTE SUPERVISION) -->
    <div id="tab-algo-clients" class="stack-lg hidden">
      <!-- Step 15: VPS Offline / Sleeping Safety Warning Banner (List + Supervision Views) -->
      <div id="ac-vps-offline-banner" class="ac-offline-banner hidden" role="alert">
        <span class="ac-offline-icon">&#9888;</span>
        <div class="ac-offline-body">
          <strong id="ac-vps-offline-title">VPS Offline / Sleeping — Live Algo Execution Suspended</strong>
          <div id="ac-vps-offline-sub">Broker SL/TP remains active on any open MT5 trades. Queued commands will execute automatically once VPS reconnects.</div>
        </div>
        <span id="ac-vps-offline-pill" class="pill pill-amber">VPS OFFLINE</span>
      </div>

      <section class="card">
        <div class="section-head compact-head">
          <div>
            <div class="rm-title-row">
              <h2 class="section-title">Live Algo Clients</h2>
              <span id="ac-account-mode-pill" class="pill pill-neutral">MT5: Checking...</span>
            </div>
            <p class="section-sub">Strict 1 Asset = 1 Active Algo Client · Unique MT5 Magic Number Isolation · Option A Pause/Stop</p>
          </div>
          <div class="rm-head-actions">
            <button type="button" id="btn-ac-back-list" class="btn btn-outline hidden">&larr; All Algo Clients</button>
            <button type="button" id="btn-ac-new-wizard" class="btn btn-primary">+ Create Algo Client</button>
            <button type="button" id="btn-ac-refresh" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
        <div class="ac-alloc-bar-wrap">
          <div class="ac-alloc-meta">
            <span id="ac-alloc-summary">Allocated Capital: — / Live MT5 Balance: —</span>
            <strong id="ac-unalloc-summary">Remaining Unallocated: —</strong>
          </div>
          <div class="meter-track" style="margin:6px 0 0;">
            <div id="ac-alloc-meter" class="meter-fill meter-indigo" style="width:0%"></div>
          </div>
        </div>
      </section>

      <!-- VIEW 1: ALGO CLIENTS LIST (DEFAULT) -->
      <section id="ac-list-view" class="card">
        <div class="section-head compact-head">
          <div>
            <h3 class="section-title">Active &amp; Saved Algo Clients</h3>
            <p class="section-sub">Click Supervise to monitor live positions, market brain, risk tier, daily safeguard &amp; real-time controls</p>
          </div>
          <span id="ac-count-pill" class="pill pill-indigo">0 Clients</span>
        </div>
        <div id="ac-clients-container">
          <div class="empty-banner">Loading live Algo Clients...</div>
        </div>
      </section>

      <!-- VIEW 2: 4-STEP ALGO CLIENT CREATION WIZARD (NO DATE RANGE) -->
      <section id="ac-wizard-card" class="card hidden">
        <div class="section-head compact-head">
          <div>
            <h3 class="section-title">Create New Live Algo Client</h3>
            <p class="section-sub">Independent per-client configuration · Enforces 1 Asset = 1 Active Algo &amp; Total Allocation &le; Live MT5 Balance</p>
          </div>
          <button type="button" id="btn-ac-cancel-wizard" class="btn btn-outline btn-xs">Cancel</button>
        </div>

        <div class="bt-stepper">
          <button type="button" class="bt-step-pill active" data-ac-step="1"><span>1</span> Asset &amp; TF</button>
          <button type="button" class="bt-step-pill" data-ac-step="2"><span>2</span> Risk &amp; Sizing</button>
          <button type="button" class="bt-step-pill" data-ac-step="3"><span>3</span> Daily Drawdown</button>
          <button type="button" class="bt-step-pill" data-ac-step="4"><span>4</span> Strategy &amp; Start</button>
        </div>

        <form id="ac-wizard-form" novalidate>
          <!-- STEP 1 -->
          <div class="ac-step-pane" data-ac-pane="1">
            <div class="rm-core-grid-3">
              <div class="rm-field">
                <label>Algo Client Name</label>
                <input type="text" id="ac-name" placeholder="e.g. BTC M5 Core Alpha" maxlength="120" />
                <small>Optional (auto-named if blank)</small>
              </div>
              <div class="rm-field ac-symbol-field">
                <label>MT5 Asset (1 Asset = 1 Active Algo)</label>
                <input type="text" id="ac-symbol-search" autocomplete="off" placeholder="Search available MT5 symbol..." />
                <div id="ac-symbol-dropdown" class="bt-symbol-dropdown hidden"></div>
                <small id="ac-symbol-meta">Active symbols are marked In Use</small>
              </div>
              <div class="rm-field">
                <label>Timeframe</label>
                <select id="ac-timeframe" class="bt-select">
                  <option value="M1">M1 (1 Minute)</option>
                  <option value="M5" selected>M5 (5 Minutes)</option>
                  <option value="M15">M15 (15 Minutes)</option>
                  <option value="M30">M30 (30 Minutes)</option>
                  <option value="H1">H1 (1 Hour)</option>
                  <option value="H4">H4 (4 Hours)</option>
                  <option value="D1">D1 (Daily)</option>
                </select>
                <small>Evaluated on closed candle only</small>
              </div>
            </div>
          </div>

          <!-- STEP 2 -->
          <div class="ac-step-pane hidden" data-ac-pane="2">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Risk Model Blueprint</label>
                <select id="ac-risk-model-select" class="bt-select"></select>
              </div>
              <div class="bt-pane-badges">
                <span id="ac-alloc-pct-badge" class="pill pill-indigo">Allocation: —</span>
                <button type="button" id="btn-ac-autoscale" class="btn btn-outline btn-xs">Auto-Scale to Capital</button>
              </div>
            </div>

            <div class="rm-core-grid">
              <div class="rm-field">
                <label>Allocated Capital ($)</label>
                <input type="number" id="ac-rm-capital" step="any" min="1" value="500" />
              </div>
              <div class="rm-field">
                <label>Profit Target ($)</label>
                <input type="number" id="ac-rm-target" step="any" min="1" value="550" />
              </div>
              <div class="rm-field">
                <label>Terminal Floor ($)</label>
                <input type="number" id="ac-rm-floor" step="any" min="0" value="450" />
              </div>
              <div class="rm-field">
                <label>Max Open Trades</label>
                <input type="number" id="ac-rm-max-open" step="1" min="1" value="1" />
              </div>
              <div class="rm-field">
                <label>Sizer Tolerance ($)</label>
                <input type="number" id="ac-ps-tolerance" step="any" min="0" value="2" />
              </div>
            </div>

            <div class="rm-ladder-grid">
              <div class="rm-ladder-box">
                <div class="rm-ladder-head"><div class="rm-ladder-title"><span class="dot dot-emerald"></span>4-Step Profit Scaling</div></div>
                <div class="table-wrap">
                  <table class="rm-ladder-table">
                    <thead><tr><th>Step</th><th>Min ($)</th><th>Max ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                    <tbody id="ac-profit-tiers-tbody"></tbody>
                  </table>
                </div>
              </div>
              <div class="rm-ladder-box">
                <div class="rm-ladder-head"><div class="rm-ladder-title"><span class="dot dot-amber"></span>4-Step Drawdown Defense</div></div>
                <div class="table-wrap">
                  <table class="rm-ladder-table">
                    <thead><tr><th>Step</th><th>Max ($)</th><th>Min ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                    <tbody id="ac-dd-tiers-tbody"></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- STEP 3 -->
          <div class="ac-step-pane hidden" data-ac-pane="3">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Daily Drawdown Blueprint</label>
                <select id="ac-dd-model-select" class="bt-select"></select>
              </div>
              <span id="ac-dd-reset-badge" class="pill pill-amber">Auto Reset: 03:00 AM BDT</span>
            </div>
            <div class="rm-core-grid">
              <div class="rm-field"><label>Reset Hour (BDT 0-23)</label><input type="number" id="ac-dd-reset-hour" step="1" min="0" max="23" value="3" /></div>
              <div class="rm-field"><label>Max Trades Daily</label><input type="number" id="ac-dd-max-trades" step="1" min="1" value="6" /></div>
              <div class="rm-field"><label>Max Daily Losses</label><input type="number" id="ac-dd-max-losses" step="1" min="1" value="4" /></div>
              <div class="rm-field"><label>Min Trades for WR</label><input type="number" id="ac-dd-min-trades-wr" step="1" min="1" value="5" /></div>
              <div class="rm-field"><label>Min Win Rate (%)</label><input type="number" id="ac-dd-min-wr" step="any" min="0" max="100" value="40" /></div>
            </div>
          </div>

          <!-- STEP 4 -->
          <div class="ac-step-pane hidden" data-ac-pane="4">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Strategy Blueprint</label>
                <select id="ac-strategy-select" class="bt-select"></select>
              </div>
              <span class="pill pill-emerald">Closed Candle · Live Execution</span>
            </div>
            <div class="rm-core-grid-3">
              <div class="rm-field"><label>Fast EMA Period</label><input type="number" id="ac-st-fast-ema" step="1" min="2" value="20" /></div>
              <div class="rm-field"><label>Slow EMA Period</label><input type="number" id="ac-st-slow-ema" step="1" min="5" value="50" /></div>
              <div class="rm-field"><label>ATR Period</label><input type="number" id="ac-st-atr-period" step="1" min="2" value="14" /></div>
              <div class="rm-field"><label>ATR SL Multiplier</label><input type="number" id="ac-st-atr-mult" step="any" min="0.1" value="1.5" /></div>
              <div class="rm-field"><label>Risk-to-Reward (1:X)</label><input type="number" id="ac-st-rr" step="any" min="0.1" value="1.5" /></div>
              <div class="rm-field"><label>Max Spread / SL Ratio</label><input type="number" id="ac-st-spread" step="any" min="0.01" max="1" value="0.15" /></div>
            </div>
            <div id="ac-review-strip" class="rm-summary-strip"></div>
          </div>

          <div id="ac-submit-loader" class="bt-running-banner hidden" style="margin-bottom:12px;">
            <span class="bt-spinner"></span>
            <span>Starting Live Algo Client on Laptop VPS MetaTrader 5...</span>
          </div>

          <div class="rm-actions-bar">
            <button type="button" id="btn-ac-prev" class="btn btn-outline hidden">&larr; Back</button>
            <div class="rm-actions-btns" style="margin-left:auto;">
              <button type="button" id="btn-ac-next" class="btn btn-primary">Next Step &rarr;</button>
              <button type="submit" id="btn-ac-submit" class="btn btn-primary hidden">Create &amp; Start Algo Client</button>
            </div>
          </div>
        </form>
      </section>

      <!-- VIEW 3: LIVE SUPERVISION DASHBOARD (AUTO-REFRESHES EVERY 3s) -->
      <section id="ac-detail-view" class="card hidden">
        <div class="stack-lg">
          <div class="rm-card-header" style="margin-bottom:0;">
            <div>
              <div class="rm-title-row">
                <h3 id="ac-sup-title" class="rm-model-title">—</h3>
                <span id="ac-sup-status-pill" class="pill pill-emerald">—</span>
                <span id="ac-sup-mode-pill" class="pill pill-neutral">—</span>
                <span id="ac-sup-magic-pill" class="rm-code-tag">Magic #—</span>
              </div>
              <p id="ac-sup-meta" class="rm-model-desc">—</p>
            </div>
            <div class="rm-actions-btns" id="ac-sup-controls">
              <button type="button" id="btn-ac-pause" class="btn btn-outline btn-xs">Pause</button>
              <button type="button" id="btn-ac-resume" class="btn btn-primary btn-xs hidden">Resume</button>
              <button type="button" id="btn-ac-stop" class="btn btn-outline btn-xs">Stop</button>
              <button type="button" id="btn-ac-force-close" class="btn btn-danger-soft hidden">Force Close Open Trades</button>
              <button type="button" id="btn-ac-rollover" class="btn btn-primary btn-xs hidden">Manual Rollover</button>
              <button type="button" id="btn-ac-edit-cfg" class="btn btn-outline btn-xs">Edit Config</button>
              <button type="button" id="btn-ac-excel" class="btn btn-outline btn-xs">Export Excel</button>
              <button type="button" id="btn-ac-delete" class="btn btn-danger-soft hidden">Delete</button>
            </div>
          </div>

          <div class="ac-option-note">
            <strong>Option A Safety:</strong> Pause &amp; Stop immediately block new entries while existing open trades stay managed by broker SL/TP. Use <strong>Force Close Open Trades</strong> to close only this client's isolated Magic Number at market.
          </div>

          <!-- Position Sizing Live Alert Banner -->
          <div id="ac-sizer-alert-banner" class="critical-banner hidden">
            <div class="critical-title">⚠️ Universal Position Sizer Alert — RISK_RANGE_NOT_MATCHED</div>
            <div id="ac-sizer-alert-detail" class="critical-detail">—</div>
          </div>

          <!-- SECTION 1: LIVE STRATEGY STATUS & REAL-TIME GATE CHECKLIST -->
          <div id="ac-live-strategy-card" class="ac-sup-panel">
            <div class="ac-strat-banner">
              <div>
                <div class="eyebrow">LIVE STRATEGY STATUS &amp; REAL-TIME GATE CHECKLIST</div>
                <div id="ac-strat-headline" class="ac-strat-headline">Connecting to live strategy telemetry...</div>
                <div id="ac-strat-waiting" class="ac-strat-waiting">Waiting for next 3s sync heartbeat</div>
              </div>
              <div class="ac-strat-right">
                <span id="ac-can-trade-pill" class="pill pill-neutral">Can Trade: —</span>
                <span id="ac-next-candle-pill" class="pill pill-indigo">Next Candle: —</span>
              </div>
            </div>

            <div id="ac-sizing-band-bar" class="ac-sizing-band-bar">
              <span id="ac-sizing-band-pill" class="pill pill-neutral">Lot Sizing in Band: —</span>
              <span id="ac-sizing-band-detail" class="ac-sizing-band-detail">Evaluating live ATR stop-loss against Universal Position Sizer...</span>
            </div>

            <div class="ac-gates-grid" id="ac-gates-grid"></div>
            <div class="ac-strat-checks-strip" id="ac-strat-checks-strip"></div>
          </div>

          <!-- SECTION 2: CUSTOM PURE LIGHT-MODE SVG LIVE MT5 PRICE & INDICATOR CHART -->
          <div id="ac-price-chart-card" class="bt-chart-box">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live MT5 Price &amp; Strategy Indicators</h4>
                <p id="ac-price-chart-sub" class="section-sub">Real MetaTrader 5 closed bars + live tick + strategy overlays (hover for crosshair)</p>
              </div>
              <div class="ac-price-head-right">
                <span id="ac-live-price-pill" class="pill pill-indigo">Bid — / Ask —</span>
                <div id="ac-price-legend" class="bt-chart-legend"></div>
              </div>
            </div>
            <div id="ac-price-chart-wrap" class="ac-price-chart-wrap">
              <svg id="ac-price-svg" class="ac-price-svg" viewBox="0 0 860 300" preserveAspectRatio="none"></svg>
              <div id="ac-price-tooltip" class="bt-chart-tooltip hidden"></div>
            </div>
          </div>

          <!-- SECTION 3: BROAD LIVE RISK MANAGEMENT 4-STEP PANEL -->
          <div id="ac-risk-panel-card" class="ac-sup-panel">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live Risk Management — 4-Step Dynamic Overview</h4>
                <p class="section-sub">Real-time balance isolation, effective risk after open trades, Floor-to-Target progress &amp; active ladder step</p>
              </div>
              <div class="rm-head-actions">
                <span id="ac-risk-active-badge" class="pill pill-indigo">Stage: —</span>
                <span id="ac-risk-cycle-pill" class="pill pill-neutral">Cycle #1</span>
              </div>
            </div>

            <div class="bt-kpi-grid" id="ac-risk-metrics-grid"></div>

            <!-- Visual Floor-to-Target Progress Bar -->
            <div class="ac-ft-wrap">
              <div class="ac-ft-labels">
                <span id="ac-ft-floor-lbl">Floor: —</span>
                <span id="ac-ft-base-lbl">Base: —</span>
                <span id="ac-ft-target-lbl">Target: —</span>
              </div>
              <div class="ac-ft-track">
                <div class="ac-ft-mid-mark"></div>
                <div id="ac-ft-fill" class="ac-ft-fill" style="left:50%;width:0%;"></div>
                <div id="ac-ft-dot" class="ac-ft-dot" style="left:50%;"></div>
              </div>
              <div class="ac-ft-sub">
                <span id="ac-ft-cushion-floor">Above Floor: —</span>
                <span id="ac-ft-rem-target">To Target: —</span>
              </div>
            </div>

            <!-- Side-by-Side 4-Step Profit Scaling & Drawdown Defense Ladders (Active Row Highlighted) -->
            <div class="rm-ladder-grid" style="margin-top:14px;margin-bottom:0;">
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-emerald"></span>Profit Scaling Ladder (Steps 1–4)</div>
                  <span class="pill pill-emerald">min &le; bal &lt; max</span>
                </div>
                <div class="table-wrap">
                  <table class="noc-table">
                    <thead><tr><th>Step</th><th>Balance Range</th><th>Cushion</th><th>Risk</th><th>Reward</th><th>Status</th></tr></thead>
                    <tbody id="ac-live-profit-ladder"></tbody>
                  </table>
                </div>
              </div>
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-amber"></span>Drawdown Defense Ladder (Steps 1–4)</div>
                  <span class="pill pill-amber">min &lt; bal &le; max</span>
                </div>
                <div class="table-wrap">
                  <table class="noc-table">
                    <thead><tr><th>Step</th><th>Balance Range</th><th>Cushion</th><th>Risk</th><th>Reward</th><th>Status</th></tr></thead>
                    <tbody id="ac-live-dd-ladder"></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- 6 Live Supervision KPIs -->
          <div class="bt-kpi-grid" id="ac-sup-kpis"></div>

          <!-- Live Open Positions Table -->
          <div>
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live Open MT5 Positions (Isolated by Magic Number)</h4>
                <p id="ac-open-sub" class="section-sub">Real-time floating PnL &amp; committed open risk</p>
              </div>
            </div>
            <div class="table-wrap">
              <table class="noc-table">
                <thead>
                  <tr>
                    <th>Ticket</th>
                    <th>Direction</th>
                    <th>Lot</th>
                    <th>Entry</th>
                    <th>Live Price</th>
                    <th>SL</th>
                    <th>TP</th>
                    <th>Committed Risk</th>
                    <th>Floating PnL</th>
                  </tr>
                </thead>
                <tbody id="ac-open-tbody">
                  <tr><td colspan="9" class="empty-cell">No open positions</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Live Strategy & Market Brain Card -->
          <div class="bt-config-snapshot">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live Strategy &amp; Market Brain</h4>
                <p class="section-sub">Latest closed candle indicators, live spread guard &amp; last engine decision</p>
              </div>
              <span id="ac-brain-trend-pill" class="pill pill-neutral">—</span>
            </div>
            <div id="ac-brain-grid" class="bt-deep-strip"></div>
          </div>

          <!-- Interactive SVG Equity Curve -->
          <div class="bt-chart-box">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Live Equity Curve</h4>
                <p class="section-sub">Reconciled trade-by-trade MT5 deals (hover dots for details)</p>
              </div>
              <div class="bt-chart-legend">
                <span><i class="dot dot-emerald"></i>Win</span>
                <span><i class="dot dot-rose"></i>Loss</span>
                <span><i class="dot dot-indigo"></i>Equity</span>
              </div>
            </div>
            <div id="ac-equity-chart-wrap" class="bt-equity-chart-wrap">
              <svg id="ac-equity-svg" class="bt-equity-svg" viewBox="0 0 820 280" preserveAspectRatio="none"></svg>
              <div id="ac-chart-tooltip" class="bt-chart-tooltip hidden"></div>
            </div>
          </div>

          <!-- Step 15: Missed Trades & Causes Scrollable Audit Table -->
          <div id="ac-missed-trades-card" class="ac-sup-panel">
            <div class="section-head compact-head">
              <div>
                <h4 class="section-title">Missed Trades &amp; Causes Audit</h4>
                <p id="ac-missed-sub" class="section-sub">Read-only audit of BUY/SELL setups skipped due to VPS offline/sleep, risk band, safeguard, spread, or open cap</p>
              </div>
              <span id="ac-missed-count-pill" class="pill pill-neutral">0 Missed</span>
            </div>
            <div id="ac-missed-breakdown" class="ac-missed-badges"></div>
            <div class="table-wrap ac-missed-scroll">
              <table class="noc-table">
                <thead>
                  <tr>
                    <th>Candle Time (BDT)</th>
                    <th>Direction</th>
                    <th>Signal / SL / TP</th>
                    <th>Cause</th>
                    <th>Reason Detail</th>
                  </tr>
                </thead>
                <tbody id="ac-missed-tbody">
                  <tr><td colspan="5" class="empty-cell">No missed trades recorded</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Trade History + Live Decision & Alert Log -->
          <div class="rm-ladder-grid">
            <div>
              <div class="section-head compact-head">
                <div><h4 class="section-title">Reconciled Live Trade History</h4><p class="section-sub">Idempotent closed MT5 deals</p></div>
              </div>
              <div class="table-wrap bt-trades-scroll">
                <table class="noc-table">
                  <thead>
                    <tr>
                      <th>Deal #</th>
                      <th>Closed (BDT)</th>
                      <th>Side</th>
                      <th>Lot</th>
                      <th>Entry / Exit</th>
                      <th>Stage</th>
                      <th>PnL</th>
                      <th>Bal After</th>
                    </tr>
                  </thead>
                  <tbody id="ac-trades-tbody">
                    <tr><td colspan="8" class="empty-cell">No closed trades yet</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div>
              <div class="section-head compact-head">
                <div><h4 class="section-title">Live Decision &amp; Alert Log</h4><p class="section-sub">Latest real-time engine events</p></div>
              </div>
              <div id="ac-events-list" class="bt-blocked-list" style="max-height:360px;"></div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- BACKTEST TAB (HISTORY-FIRST -> NEW WIZARD -> DEEP RESULT + EXCEL EXPORT) -->
    <div id="tab-backtest" class="stack-lg hidden">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Unified 4-Pillar Backtest Engine</h2>
            <p class="section-sub">Real Laptop MT5 historical OHLCV + per-bar spread · Independent per-run blueprints · Excel export &amp; deep trade inspection</p>
          </div>
          <div class="rm-head-actions">
            <button type="button" id="btn-bt-back-history" class="btn btn-outline hidden">&larr; Back to History</button>
            <button type="button" id="btn-bt-new-wizard" class="btn btn-primary">+ New Backtest</button>
            <button type="button" id="btn-bt-refresh" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <!-- VIEW 1: BACKTEST HISTORY (DEFAULT VIEW) -->
      <section id="bt-history-view" class="card">
        <div class="section-head compact-head">
          <div>
            <h3 class="section-title">Saved Backtest History</h3>
            <p id="bt-history-sub" class="section-sub">Click any run to inspect deep analytics, equity curve &amp; trades, export to Excel, or delete</p>
          </div>
          <span id="bt-history-count" class="pill pill-indigo">0 Runs</span>
        </div>
        <div id="bt-history-container">
          <div class="empty-banner">Loading saved backtests...</div>
        </div>
      </section>

      <!-- VIEW 2: 4-STEP BACKTEST CREATION WIZARD (OPENED ONLY WHEN "+ New Backtest" CLICKED) -->
      <section id="bt-wizard-card" class="card hidden">
        <div class="section-head compact-head">
          <div>
            <h3 class="section-title">Create New Backtest</h3>
            <p class="section-sub">Configure this run's Asset, Date Range, Risk Model, Daily Drawdown, and Strategy inputs (code defaults pre-filled)</p>
          </div>
          <button type="button" id="btn-bt-cancel-wizard" class="btn btn-outline btn-xs">Cancel</button>
        </div>

        <div class="bt-stepper">
          <button type="button" class="bt-step-pill active" data-bt-step="1"><span>1</span> Basic &amp; Date</button>
          <button type="button" class="bt-step-pill" data-bt-step="2"><span>2</span> Risk &amp; Sizing</button>
          <button type="button" class="bt-step-pill" data-bt-step="3"><span>3</span> Daily Drawdown</button>
          <button type="button" class="bt-step-pill" data-bt-step="4"><span>4</span> Strategy &amp; Run</button>
        </div>

        <form id="bt-wizard-form" novalidate>
          <!-- STEP 1: Basic & Date Range -->
          <div class="bt-step-pane" data-bt-pane="1">
            <div class="rm-core-grid-2">
              <div class="rm-field">
                <label>Run Name</label>
                <input type="text" id="bt-run-name" placeholder="e.g. BTCUSDm M5 · 7D Backtest" maxlength="120" />
                <small>Optional label (auto-generated if left blank)</small>
              </div>
              <div class="rm-field bt-symbol-field">
                <label>MT5 Asset (Searchable)</label>
                <input type="text" id="bt-symbol-search" autocomplete="off" placeholder="Search MT5 symbol (e.g. BTCUSDm, EURUSDm)..." required />
                <div id="bt-symbol-dropdown" class="bt-symbol-dropdown hidden"></div>
                <small id="bt-symbol-meta">Loading live MT5 symbol catalog...</small>
              </div>
            </div>

            <div class="rm-core-grid-3">
              <div class="rm-field">
                <label>Timeframe</label>
                <select id="bt-timeframe" class="bt-select">
                  <option value="M1">M1 (1 Minute)</option>
                  <option value="M5" selected>M5 (5 Minutes)</option>
                  <option value="M15">M15 (15 Minutes)</option>
                  <option value="M30">M30 (30 Minutes)</option>
                  <option value="H1">H1 (1 Hour)</option>
                  <option value="H4">H4 (4 Hours)</option>
                  <option value="D1">D1 (Daily)</option>
                </select>
                <small>Real MT5 historical bars</small>
              </div>
              <div class="rm-field">
                <label>Date From (UTC)</label>
                <input type="date" id="bt-date-from" required />
                <div class="bt-quick-dates">
                  <button type="button" class="btn btn-outline btn-xs" data-bt-days="7">7D</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-days="14">14D</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-days="30">30D</button>
                </div>
              </div>
              <div class="rm-field">
                <label>Date To (UTC)</label>
                <input type="date" id="bt-date-to" required />
                <small>Clamped to latest closed MT5 candle</small>
              </div>
            </div>

            <label class="bt-toggle-row">
              <input type="checkbox" id="bt-auto-rollover" />
              <span><strong>Auto-Rollover on Profit Target</strong> — automatically lock profit and start next cycle instead of halting at Profit Target (default: Off = Halt)</span>
            </label>
          </div>

          <!-- STEP 2: Risk Management & Position Sizing (Per-Run Independent) -->
          <div class="bt-step-pane hidden" data-bt-pane="2">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Risk Model Blueprint</label>
                <select id="bt-risk-model-select" class="bt-select"></select>
              </div>
              <div class="bt-pane-badges">
                <span id="bt-alloc-pct-badge" class="pill pill-indigo">Allocated: —% of Live MT5 Balance</span>
                <button type="button" id="btn-bt-autoscale" class="btn btn-outline btn-xs">Auto-Scale to Capital</button>
              </div>
            </div>

            <div class="rm-core-grid">
              <div class="rm-field">
                <label>Allocated Capital ($)</label>
                <input type="number" id="bt-rm-capital" step="any" min="1" value="2000" required />
              </div>
              <div class="rm-field">
                <label>Profit Target ($)</label>
                <input type="number" id="bt-rm-target" step="any" min="1" value="2200" required />
              </div>
              <div class="rm-field">
                <label>Terminal Floor ($)</label>
                <input type="number" id="bt-rm-floor" step="any" min="0" value="1800" required />
              </div>
              <div class="rm-field">
                <label>Max Open Trades</label>
                <input type="number" id="bt-rm-max-open" step="1" min="1" value="1" required />
              </div>
              <div class="rm-field">
                <label>Sizer Tolerance ($)</label>
                <input type="number" id="bt-ps-tolerance" step="any" min="0" value="2" required />
                <small>Band: [Target - tol, Target]</small>
              </div>
            </div>

            <div class="rm-ladder-grid">
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-emerald"></span>Per-Run 4-Step Profit Scaling</div>
                </div>
                <div class="table-wrap">
                  <table class="rm-ladder-table">
                    <thead><tr><th>Step</th><th>Min ($)</th><th>Max ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                    <tbody id="bt-profit-tiers-tbody"></tbody>
                  </table>
                </div>
              </div>
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-amber"></span>Per-Run 4-Step Drawdown Defense</div>
                </div>
                <div class="table-wrap">
                  <table class="rm-ladder-table">
                    <thead><tr><th>Step</th><th>Max ($)</th><th>Min ($)</th><th>Cushion ($)</th><th>Risk ($)</th></tr></thead>
                    <tbody id="bt-dd-tiers-tbody"></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- STEP 3: Daily Drawdown Form (Per-Run Independent) -->
          <div class="bt-step-pane hidden" data-bt-pane="3">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Daily Drawdown Blueprint</label>
                <select id="bt-dd-model-select" class="bt-select"></select>
              </div>
              <span id="bt-dd-reset-badge" class="pill pill-amber">Auto Reset: 03:00 AM BDT</span>
            </div>

            <div class="rm-core-grid">
              <div class="rm-field">
                <label>Reset Hour (BDT 0-23)</label>
                <input type="number" id="bt-dd-reset-hour" step="1" min="0" max="23" value="3" required />
              </div>
              <div class="rm-field">
                <label>Max Trades Daily</label>
                <input type="number" id="bt-dd-max-trades" step="1" min="1" value="6" required />
              </div>
              <div class="rm-field">
                <label>Max Daily Losses</label>
                <input type="number" id="bt-dd-max-losses" step="1" min="1" value="4" required />
              </div>
              <div class="rm-field">
                <label>Min Trades for WR</label>
                <input type="number" id="bt-dd-min-trades-wr" step="1" min="1" value="5" required />
              </div>
              <div class="rm-field">
                <label>Min Win Rate (%)</label>
                <input type="number" id="bt-dd-min-wr" step="any" min="0" max="100" value="40" required />
              </div>
            </div>
          </div>

          <!-- STEP 4: Strategy Form & Run -->
          <div class="bt-step-pane hidden" data-bt-pane="4">
            <div class="bt-pane-top">
              <div class="rm-field" style="min-width:240px;">
                <label>Strategy Blueprint</label>
                <select id="bt-strategy-select" class="bt-select"></select>
              </div>
              <span class="pill pill-emerald">Closed Candle · Zero Lookahead</span>
            </div>

            <div class="rm-core-grid-3">
              <div class="rm-field">
                <label>Fast EMA Period</label>
                <input type="number" id="bt-st-fast-ema" step="1" min="2" value="20" required />
              </div>
              <div class="rm-field">
                <label>Slow EMA Period</label>
                <input type="number" id="bt-st-slow-ema" step="1" min="5" value="50" required />
              </div>
              <div class="rm-field">
                <label>ATR Period</label>
                <input type="number" id="bt-st-atr-period" step="1" min="2" value="14" required />
              </div>
              <div class="rm-field">
                <label>ATR SL Multiplier</label>
                <input type="number" id="bt-st-atr-mult" step="any" min="0.1" value="1.5" required />
              </div>
              <div class="rm-field">
                <label>Risk-to-Reward (1:X)</label>
                <input type="number" id="bt-st-rr" step="any" min="0.1" value="1.5" required />
              </div>
              <div class="rm-field">
                <label>Max Spread / SL Ratio</label>
                <input type="number" id="bt-st-spread" step="any" min="0.01" max="1" value="0.15" required />
              </div>
            </div>

            <div id="bt-review-strip" class="rm-summary-strip"></div>
          </div>

          <div id="bt-submit-loader" class="bt-running-banner hidden" style="margin-bottom:12px;">
            <span class="bt-spinner"></span>
            <span id="bt-submit-loader-text">Submitting backtest to Laptop VPS MetaTrader 5...</span>
          </div>

          <div class="rm-actions-bar">
            <button type="button" id="btn-bt-prev" class="btn btn-outline hidden">&larr; Back</button>
            <div class="rm-actions-btns" style="margin-left:auto;">
              <button type="button" id="btn-bt-next" class="btn btn-primary">Next Step &rarr;</button>
              <button type="submit" id="btn-bt-submit" class="btn btn-primary hidden">Run Backtest</button>
            </div>
          </div>
        </form>
      </section>

      <!-- VIEW 3: DEEP BACKTEST RESULT VIEW (OPENED WHEN A RUN IS SELECTED OR LAUNCHED) -->
      <section id="bt-detail-view" class="card hidden">
        <div class="stack-lg">
          <div class="rm-card-header" style="margin-bottom:0;">
            <div>
              <div class="rm-title-row">
                <h3 id="bt-res-title" class="rm-model-title">—</h3>
                <span id="bt-res-status-pill" class="pill pill-indigo">—</span>
              </div>
              <p id="bt-res-meta" class="rm-model-desc">—</p>
            </div>
            <div class="rm-actions-btns">
              <button type="button" id="btn-bt-export-excel" class="btn btn-outline hidden">Export Excel (.xls)</button>
              <button type="button" id="btn-bt-delete-active" class="btn btn-danger-soft">Delete Run</button>
            </div>
          </div>

          <div id="bt-running-banner" class="bt-running-banner hidden">
            <span class="bt-spinner"></span>
            <span id="bt-running-text">Queued — waiting for Laptop VPS MT5 engine to pick up and execute historical bars...</span>
          </div>

          <div id="bt-error-banner" class="inline-alert inline-alert-danger hidden"></div>

          <div id="bt-completed-view" class="stack-lg hidden">
            <!-- Summary KPI Grid -->
            <div class="bt-kpi-grid" id="bt-res-kpis"></div>

            <!-- Deep Analytics Strip (Long/Short, Streaks, Best/Worst, Expectancy) -->
            <div class="bt-deep-strip" id="bt-deep-analytics"></div>

            <!-- Interactive Pure Light-Mode Equity Line Chart -->
            <div class="bt-chart-box">
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Equity Curve (Trade-by-Trade)</h4>
                  <p class="section-sub">Hover any marker for Trade #, Direction, Risk Stage, Lot, PnL, and Equity</p>
                </div>
                <div class="bt-chart-legend">
                  <span><i class="dot dot-emerald"></i>Win</span>
                  <span><i class="dot dot-rose"></i>Loss</span>
                  <span><i class="dot dot-indigo"></i>Equity</span>
                </div>
              </div>
              <div id="bt-equity-chart-wrap" class="bt-equity-chart-wrap">
                <svg id="bt-equity-svg" class="bt-equity-svg" viewBox="0 0 820 280" preserveAspectRatio="none"></svg>
                <div id="bt-chart-tooltip" class="bt-chart-tooltip hidden"></div>
              </div>
            </div>

            <!-- REPORT 1: Day-by-Day Trading & Daily Drawdown Performance -->
            <div>
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Day-by-Day &amp; Daily Drawdown Report (BDT Trading Days)</h4>
                  <p id="bt-daily-sub" class="section-sub">Trades per day, daily Win Rate, PnL, and exact Daily Drawdown guard behavior (grouped by reset hour BDT)</p>
                </div>
              </div>
              <div class="table-wrap bt-trades-scroll" style="max-height:280px;">
                <table class="noc-table">
                  <thead>
                    <tr>
                      <th>Trading Day (BDT)</th>
                      <th>Trades</th>
                      <th>Wins / Losses</th>
                      <th>Daily WR</th>
                      <th>Spread Paid</th>
                      <th>Daily PnL</th>
                      <th>End Equity</th>
                      <th>Daily Drawdown Guard Status</th>
                    </tr>
                  </thead>
                  <tbody id="bt-daily-tbody"></tbody>
                </table>
              </div>
            </div>

            <!-- REPORT 2 & 3: Risk Management Stage Breakdown + Strategy Direction Performance -->
            <div class="rm-ladder-grid">
              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-indigo"></span>Risk Management Performance (By Risk Stage)</div>
                </div>
                <div class="table-wrap">
                  <table class="noc-table">
                    <thead>
                      <tr>
                        <th>Risk Stage</th>
                        <th>Trades</th>
                        <th>W / L</th>
                        <th>WR</th>
                        <th>Avg Risk</th>
                        <th>Net PnL</th>
                      </tr>
                    </thead>
                    <tbody id="bt-risk-stage-tbody"></tbody>
                  </table>
                </div>
              </div>

              <div class="rm-ladder-box">
                <div class="rm-ladder-head">
                  <div class="rm-ladder-title"><span class="dot dot-emerald"></span>Strategy Performance (BUY vs SELL)</div>
                </div>
                <div class="table-wrap">
                  <table class="noc-table">
                    <thead>
                      <tr>
                        <th>Direction</th>
                        <th>Trades</th>
                        <th>W / L</th>
                        <th>WR</th>
                        <th>Avg Win / Loss</th>
                        <th>PF</th>
                        <th>Net PnL</th>
                      </tr>
                    </thead>
                    <tbody id="bt-strat-dir-tbody"></tbody>
                  </table>
                </div>
              </div>
            </div>

            <!-- Run Configuration Snapshot (Exact Inputs Used for This Backtest) -->
            <div class="bt-config-snapshot">
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Run Configuration Snapshot</h4>
                  <p class="section-sub">Exact independent Strategy, Risk Model, Position Sizer &amp; Daily Drawdown inputs used for this run</p>
                </div>
              </div>
              <div id="bt-config-grid" class="bt-config-grid"></div>
            </div>

            <!-- Scrollable & Filterable Trade History Table -->
            <div>
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Trade History</h4>
                  <p id="bt-trades-sub" class="section-sub">All simulated MT5 trades with exact Bid/Ask fills &amp; real per-bar spread</p>
                </div>
                <div class="bt-filter-group" id="bt-trade-filters">
                  <button type="button" class="btn btn-outline btn-xs active" data-bt-filter="ALL">All</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-filter="WIN">Wins</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-filter="LOSS">Losses</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-filter="BUY">BUY</button>
                  <button type="button" class="btn btn-outline btn-xs" data-bt-filter="SELL">SELL</button>
                </div>
              </div>
              <div class="table-wrap bt-trades-scroll">
                <table class="noc-table">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Entry (BDT)</th>
                      <th>Exit (BDT)</th>
                      <th>Side</th>
                      <th>Lot</th>
                      <th>Entry</th>
                      <th>Exit</th>
                      <th>SL / TP</th>
                      <th>Spread</th>
                      <th>Risk Stage</th>
                      <th>Risk</th>
                      <th>PnL</th>
                      <th>Equity</th>
                      <th>Outcome</th>
                    </tr>
                  </thead>
                  <tbody id="bt-trades-tbody"></tbody>
                </table>
              </div>
            </div>

            <!-- Compact Blocked Alerts List -->
            <div>
              <div class="section-head compact-head">
                <div>
                  <h4 class="section-title">Blocked &amp; Safeguard Alerts</h4>
                  <p class="section-sub">Latest 30 skipped entries (<code>RISK_RANGE_NOT_MATCHED</code>, Daily Safeguard pauses, Spread Guard)</p>
                </div>
              </div>
              <div id="bt-blocked-list" class="bt-blocked-list"></div>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- RISK MODELS TAB -->
    <div id="tab-risk-models" class="stack-lg hidden">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Risk Management Models</h2>
            <p class="section-sub">Production risk models synced automatically from Laptop VPS (<code>quant/risk_management_model/</code>)</p>
          </div>
          <div class="rm-head-actions">
            <span id="rm-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-risk-models" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <!-- Shimmer Loading State for Risk Models -->
      <section id="risk-models-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:18px;"></div>
        <div class="rm-core-grid" style="margin-bottom:18px;">
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
        </div>
        <div class="skeleton skel-row"></div>
        <div class="skeleton skel-row"></div>
        <div class="skeleton skel-row"></div>
      </section>

      <!-- Discovered Risk Model Cards -->
      <div id="risk-models-list" class="stack-lg"></div>

      <!-- Standalone Universal Position Sizer Section -->
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Universal Position Sizer</h2>
            <p class="section-sub">Standalone MT5 lot-sizing engine synced from <code>quant/position_sizing/</code> (applies across all Risk Models &amp; MT5 assets)</p>
          </div>
          <div class="rm-head-actions">
            <span id="ps-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-position-sizers" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <section id="position-sizers-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:14px;"></div>
        <div class="skeleton skel-row"></div>
      </section>

      <div id="position-sizers-list" class="stack-lg"></div>
    </div>

    <!-- STRATEGIES TAB -->
    <div id="tab-strategies" class="stack-lg hidden">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Quant Strategies</h2>
            <p class="section-sub">Production strategies synced automatically from Laptop VPS (<code>quant/strategies/</code>)</p>
          </div>
          <div class="rm-head-actions">
            <span id="strat-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-strategies" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <section id="strategies-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:18px;"></div>
        <div class="rm-core-grid-3" style="margin-bottom:18px;">
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
        </div>
      </section>

      <div id="strategies-list" class="stack-lg"></div>
    </div>

    <!-- DAILY DRAWDOWN TAB -->
    <div id="tab-daily-drawdown" class="stack-lg hidden">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Daily Drawdown Guards</h2>
            <p class="section-sub">Production daily circuit breakers synced automatically from Laptop VPS (<code>quant/daily_drawdown/</code>)</p>
          </div>
          <div class="rm-head-actions">
            <span id="dd-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-daily-drawdown" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <section id="daily-drawdown-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:18px;"></div>
        <div class="rm-core-grid" style="margin-bottom:18px;">
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
        </div>
      </section>

      <div id="daily-drawdown-list" class="stack-lg"></div>
    </div>

    <!-- LIVE BACKEND CONSOLE TAB (PURE LIGHT-MODE LINE-BY-LINE ERROR MONITOR) -->
    <div id="tab-console" class="stack-lg hidden">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Live Backend Console &amp; Error Monitor</h2>
            <p id="con-sync-meta" class="section-sub">Sanitized real-time line-by-line stream from Laptop VPS (secrets automatically redacted)</p>
          </div>
          <div class="rm-head-actions">
            <span id="con-err15-pill" class="pill pill-emerald">Errors (15m): 0</span>
            <span id="con-warn-pill" class="pill pill-amber">Warnings: 0</span>
            <span id="con-total-pill" class="pill pill-neutral">0 lines</span>
            <button type="button" id="btn-con-pause" class="btn btn-outline btn-xs">Pause Refresh</button>
            <button type="button" id="btn-con-copy" class="btn btn-outline btn-xs">Copy Logs</button>
            <button type="button" id="btn-con-refresh" class="btn btn-primary btn-xs">Refresh</button>
          </div>
        </div>

        <div class="con-toolbar">
          <div class="con-chip-group" role="group" aria-label="Filter log level">
            <button type="button" class="con-chip active" data-con-level="ALL">ALL</button>
            <button type="button" class="con-chip" data-con-level="ERRORS">ERRORS</button>
            <button type="button" class="con-chip" data-con-level="WARNINGS">WARNINGS</button>
            <button type="button" class="con-chip" data-con-level="INFO">INFO</button>
          </div>

          <select id="con-source-filter" class="bt-select con-source-sel" aria-label="Filter source">
            <option value="ALL">All Sources</option>
            <option value="LIVE_ALGO">LIVE_ALGO</option>
            <option value="MT5">MT5</option>
            <option value="SYNC">SYNC</option>
            <option value="SENTINEL">SENTINEL</option>
            <option value="BACKTEST">BACKTEST</option>
            <option value="API">API</option>
          </select>

          <input type="text" id="con-search" class="con-search-input" placeholder="Search message, file:line, or traceback..." autocomplete="off" />
        </div>

        <div id="con-log-viewport" class="con-viewport">
          <div class="con-empty">Loading live backend console...</div>
        </div>
      </section>
    </div>

    <!-- ADMINS TAB -->
    <div id="tab-admins" class="hidden">
      <section class="card">
        <div class="section-head">
          <div>
            <h2 class="section-title">Admin Users</h2>
            <p class="section-sub">Manage accounts authorized to access this VPS NOC</p>
          </div>
          <button id="btn-add-admin" class="btn btn-primary">+ Add Admin</button>
        </div>

        <div class="table-wrap">
          <table class="noc-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="admins-tbody">
              <tr><td colspan="6" class="empty-cell">Loading admins...</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>
  </div>

  <!-- ADD ADMIN MODAL -->
  <div id="modal-add-admin" class="modal-backdrop hidden">
    <div class="modal-card">
      <div class="modal-head">
        <h3>Add Admin User</h3>
        <button class="btn-icon" data-close-modal="modal-add-admin">✕</button>
      </div>
      <form id="form-add-admin" class="form-stack">
        <label class="field">
          <span>Username</span>
          <input type="text" id="new-admin-user" required />
        </label>
        <label class="field">
          <span>Email</span>
          <input type="email" id="new-admin-email" />
        </label>
        <label class="field">
          <span>Password (min 6 chars)</span>
          <input type="password" id="new-admin-pass" minlength="6" required />
        </label>
        <label class="field">
          <span>Role</span>
          <select id="new-admin-role">
            <option value="admin">admin</option>
            <option value="superadmin">superadmin</option>
          </select>
        </label>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal="modal-add-admin">Cancel</button>
          <button type="submit" class="btn btn-primary">Create Admin</button>
        </div>
      </form>
    </div>
  </div>

  <!-- EDIT ALGO CLIENT CONFIG MODAL -->
  <div id="modal-edit-algo" class="modal-backdrop hidden">
    <div class="modal-card" style="max-width:560px;">
      <div class="modal-head">
        <h3>Edit Per-Client Configuration</h3>
        <button class="btn-icon" data-close-modal="modal-edit-algo">✕</button>
      </div>
      <form id="form-edit-algo" class="form-stack" novalidate>
        <div class="rm-core-grid-2">
          <label class="field"><span>Allocated Capital ($)</span><input type="number" step="any" id="edit-ac-capital" /></label>
          <label class="field"><span>Profit Target ($)</span><input type="number" step="any" id="edit-ac-target" /></label>
          <label class="field"><span>Terminal Floor ($)</span><input type="number" step="any" id="edit-ac-floor" /></label>
          <label class="field"><span>Max Open Trades</span><input type="number" step="1" id="edit-ac-max-open" /></label>
          <label class="field"><span>Sizer Tolerance ($)</span><input type="number" step="any" id="edit-ac-tol" /></label>
          <label class="field"><span>Strategy R:R (1:X)</span><input type="number" step="any" id="edit-ac-rr" /></label>
          <label class="field"><span>Max Trades Daily</span><input type="number" step="1" id="edit-ac-max-trades" /></label>
          <label class="field"><span>Max Daily Losses</span><input type="number" step="1" id="edit-ac-max-losses" /></label>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn btn-outline" data-close-modal="modal-edit-algo">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Client Config</button>
        </div>
      </form>
    </div>
  </div>

  <script src="assets/app.js?v=24"></script>
  <script src="assets/backtest.js?v=24"></script>
  <script src="assets/algo_clients.js?v=24"></script>
  <script src="assets/console.js?v=24"></script>
  <script>
    (function () {
      var mobOut = document.getElementById('btn-mobile-logout');
      var deskOut = document.getElementById('btn-logout');
      if (mobOut && deskOut) mobOut.addEventListener('click', function () { deskOut.click(); });

      var titleMap = {
        'noc': 'VPS Overview',
        'algo-clients': 'Algo Clients',
        'backtest': 'Backtest Engine',
        'strategies': 'Strategies (Blueprints)',
        'risk-models': 'Risk Models (Blueprints)',
        'daily-drawdown': 'Daily Drawdown (Blueprints)',
        'console': 'Live Backend Console',
        'admins': 'Admin Access Control'
      };
      var moreTabs = { 'strategies': true, 'risk-models': true, 'daily-drawdown': true, 'admins': true };
      var pageTitleEl = document.getElementById('workspace-page-title');
      var mobSubEl = document.getElementById('mobile-page-subtitle');
      var moreBtn = document.getElementById('btn-mobile-more');
      var moreSheet = document.getElementById('mobile-more-sheet');
      var sheetBackdrop = document.getElementById('mobile-sheet-backdrop');
      var closeSheetBtn = document.getElementById('btn-close-mobile-sheet');

      function closeMoreSheet() {
        if (moreSheet) moreSheet.classList.add('hidden');
        if (moreBtn) moreBtn.setAttribute('aria-expanded', 'false');
      }
      function toggleMoreSheet() {
        if (!moreSheet) return;
        var isHidden = moreSheet.classList.toggle('hidden');
        if (moreBtn) moreBtn.setAttribute('aria-expanded', String(!isHidden));
      }

      if (moreBtn) moreBtn.addEventListener('click', toggleMoreSheet);
      if (sheetBackdrop) sheetBackdrop.addEventListener('click', closeMoreSheet);
      if (closeSheetBtn) closeSheetBtn.addEventListener('click', closeMoreSheet);

      document.querySelectorAll('[data-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var t = btn.dataset.tab;
          if (pageTitleEl && titleMap[t]) pageTitleEl.textContent = titleMap[t];
          if (mobSubEl && titleMap[t]) mobSubEl.textContent = titleMap[t] + ' · E40-70';
          if (moreBtn) moreBtn.classList.toggle('active', !!moreTabs[t]);
          closeMoreSheet();
        });
      });

      // Mirror desktop Console error badge onto Mobile Bottom Nav red dot
      var deskBadge = document.getElementById('nav-console-err-badge');
      var mobDot = document.getElementById('mob-console-err-dot');
      if (deskBadge && mobDot && typeof MutationObserver !== 'undefined') {
        var syncDot = function () {
          mobDot.classList.toggle('hidden', deskBadge.classList.contains('hidden'));
        };
        new MutationObserver(syncDot).observe(deskBadge, { attributes: true, attributeFilter: ['class'] });
        syncDot();
      }
    })();
  </script>
</body>
</html>
