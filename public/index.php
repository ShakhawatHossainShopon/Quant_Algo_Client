<?php
declare(strict_types=1);

$routeToTab = [
    ''                      => 'capital-allocation',
    'capital-app-setup'     => 'capital-app-setup',
    'capital-allocation'    => 'capital-allocation',
    'capital-pnl'           => 'capital-pnl',
    'capital-forecast'      => 'capital-forecast',
    'capital-weekly'        => 'capital-weekly',
    'capital-yearly'        => 'capital-yearly',
    'capital-profit-bucket' => 'capital-profit-bucket',
    'capital-profit-payout' => 'capital-profit-payout',
    'capital-account'       => 'capital-account',
    'capital-analytics'        => 'capital-analytics',
    'drawdown-control'         => 'drawdown-control',
    'bar-watch'                => 'bar-watch',
    'notifications'            => 'notifications',
    'investment-home'           => 'investment-home',
    'investment-long-term'      => 'investment-long-term',
    'investment-analysis-long'  => 'investment-analysis-long',
    'investment-mid-term'       => 'investment-mid-term',
    'investment-analysis-mid'   => 'investment-analysis-mid',
    'investment-short-term'     => 'investment-short-term',
    'investment-analysis-short' => 'investment-analysis-short',
    'investment-analytics'      => 'investment-analytics',
    'investment-history'        => 'investment-history',
    'hedge-home'                => 'hedge-home',
    'hedge-strategies'          => 'hedge-strategies',
    'hedge-analytics'           => 'hedge-analytics',
    'vps-overview'          => 'noc',
    'noc'                   => 'noc',
    'manual-trade'          => 'manual-trade',
    'manual-analytics'      => 'manual-analytics',
    'trigger-radar'         => 'trigger-radar',
    'manual-workspace'      => 'manual-workspace',
    'algo-clients'          => 'algo-clients',
    'algo-analytics'        => 'algo-analytics',
    'backtest'              => 'backtest',
    'strategies'            => 'strategies',
    'market-analysis'       => 'market-analysis',
    'risk-models'           => 'risk-models',
    'daily-drawdown'        => 'daily-drawdown',
    'console'               => 'console',
    'admins'                => 'admins',
];

$rawPage = strtolower(trim((string)($_GET['page'] ?? ''), '/ '));
if ($rawPage === '' && isset($_SERVER['REQUEST_URI'])) {
    $uriPath = strtolower(trim((string)(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''), '/'));
    if ($uriPath !== '' && $uriPath !== 'index.php' && isset($routeToTab[$uriPath])) {
        $rawPage = $uriPath;
    }
}
$activeTab = $routeToTab[$rawPage] ?? 'capital-allocation';
if ($rawPage === '' && empty($_COOKIE['quant_logged_in'])) {
    require __DIR__ . '/home.php';
    exit;
}

$tabTitles = [
    'capital-app-setup'     => 'Core Settings',
    'capital-allocation'    => 'Capital Allocation',
    'capital-pnl'           => 'Time-Based PnL',
    'capital-forecast'      => 'PnL % & Forecast',
    'capital-weekly'        => 'Weekly PnL %',
    'capital-yearly'        => 'Yearly PnL %',
    'capital-profit-bucket' => 'Profit Bucket',
    'capital-profit-payout' => 'Payouts',
    'capital-account'       => 'Account & Balance Health',
    'capital-analytics'        => 'Account Analytics',
    'drawdown-control'         => 'Drawdown Control',
    'bar-watch'                => 'Bar Watch',
    'notifications'            => 'Notifications',
    'investment-home'           => 'Investment Home',
    'investment-long-term'      => 'Long-Term Portfolio',
    'investment-analysis-long'  => 'Long-Term Analysis & Simulator',
    'investment-mid-term'       => 'Mid-Term Portfolio',
    'investment-analysis-mid'   => 'Mid-Term Analysis & Simulator',
    'investment-short-term'     => 'Short-Term Portfolio',
    'investment-analysis-short' => 'Short-Term Analysis & Simulator',
    'investment-analytics'      => 'Investment Analytics',
    'investment-history'        => 'Investment History',
    'hedge-home'                => 'Hedge Trading Desk',
    'hedge-strategies'          => 'Hedge Strategies & Simulator',
    'hedge-analytics'           => 'Hedge Analytics',
    'noc'                   => 'VPS Overview',
    'manual-trade'          => 'Manual Trade',
    'manual-analytics'      => 'Manual Analytics',
    'trigger-radar'         => 'Trigger Radar',
    'manual-workspace'      => 'Daily Workspace',
    'algo-clients'          => 'Algo Clients',
    'algo-analytics'        => 'Algo Analytics',
    'backtest'              => 'Backtest Engine',
    'strategies'            => 'Strategies (Blueprints)',
    'market-analysis'       => 'Market Analysis (Indicators)',
    'risk-models'           => 'Risk Models (Blueprints)',
    'daily-drawdown'        => 'Daily Drawdown (Blueprints)',
    'console'               => 'Live Backend Console',
    'admins'                => 'Admin Access Control',
];
$tabToWorkspace = [
    'capital-app-setup'     => 'capital',
    'capital-allocation'    => 'capital',
    'capital-pnl'           => 'capital',
    'capital-forecast'      => 'capital',
    'capital-weekly'        => 'capital',
    'capital-yearly'        => 'capital',
    'capital-profit-bucket' => 'capital',
    'capital-profit-payout' => 'capital',
    'capital-account'       => 'capital',
    'capital-analytics'     => 'capital',
    'drawdown-control'      => 'capital',
    'bar-watch'             => 'capital',
    'notifications'         => 'capital',
    'algo-clients'          => 'algo',
    'algo-analytics'        => 'algo',
    'backtest'              => 'algo',
    'strategies'            => 'algo',
    'market-analysis'       => 'algo',
    'risk-models'           => 'algo',
    'daily-drawdown'        => 'algo',
    'manual-trade'             => 'manual',
    'manual-analytics'         => 'manual',
    'trigger-radar'            => 'manual',
    'manual-workspace'         => 'manual',
    'investment-home'           => 'invest',
    'investment-long-term'      => 'invest',
    'investment-analysis-long'  => 'invest',
    'investment-mid-term'       => 'invest',
    'investment-analysis-mid'   => 'invest',
    'investment-short-term'     => 'invest',
    'investment-analysis-short' => 'invest',
    'investment-analytics'      => 'invest',
    'investment-history'        => 'invest',
    'hedge-home'                => 'hedge',
    'hedge-strategies'          => 'hedge',
    'hedge-analytics'           => 'hedge',
    'noc'                   => 'vps',
    'console'               => 'vps',
    'admins'                => 'vps',
];
$workspaceLabels = [
    'capital' => 'Capital',
    'algo'    => 'Algo',
    'manual'  => 'Manual',
    'invest'  => 'Invest',
    'hedge'   => 'Hedge',
    'vps'     => 'VPS',
];
$appVersion = trim((string)(@file_get_contents(__DIR__ . '/VERSION') ?: @file_get_contents(dirname(__DIR__) . '/VERSION'))) ?: '0.0.0';
$activeWorkspace = $tabToWorkspace[$activeTab] ?? 'vps';
$activeTitle = $tabTitles[$activeTab] ?? 'VPS Overview';
$isMoreActive = in_array($activeTab, ['market-analysis', 'risk-models', 'daily-drawdown'], true);
$navCls = static fn(string $tab): string => $activeTab === $tab ? ' active' : '';
$wsBtnCls = static fn(string $ws): string => $activeWorkspace === $ws
    ? 'bg-white text-indigo-700 shadow-xs font-bold border border-slate-200/80'
    : 'text-slate-500 hover:text-slate-900 font-semibold border border-transparent';
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($activeTitle, ENT_QUOTES, 'UTF-8') ?> — LyQuant</title>
  <link rel="icon" type="image/png" href="/assets/lyquant-logo.png?v=2" />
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
  <link rel="stylesheet" href="/assets/style.css?v=48" />
  <style>
    #desktop-nav[data-nav-ready="0"] [data-nav-group] { display: none; }
    #desktop-nav[data-nav-ready="1"] #sidebar-skeleton { display: none; }
    #mobile-bottom-nav[data-bnav-ready="0"] .tw-bnav-item { visibility: hidden; }
  </style>
</head>
<body class="is-loading bg-slate-50 text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900" data-initial-tab="<?= htmlspecialchars($activeTab, ENT_QUOTES, 'UTF-8') ?>">
  <!-- Desktop Fixed Institutional Sidebar (>= 1024px) -->
  <aside class="desktop-sidebar fixed inset-y-0 left-0 w-64 flex-col bg-white border-r border-slate-200/90 z-30 shadow-[1px_0_0_rgba(15,23,42,0.03)]">
    <!-- Brand -->
    <div class="px-5 py-4 border-b border-slate-200/80">
      <div class="flex items-center gap-3">
        <img src="/assets/lyquant-logo.png?v=2" alt="LyQuant" class="w-9 h-9 object-contain shrink-0" />
        <div class="min-w-0">
          <div class="flex items-center gap-1.5">
            <span class="text-[14px] font-extrabold tracking-tight text-slate-900 truncate">LYQUANT</span>
            <span class="px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200/80 font-mono text-[9px] font-bold text-indigo-700">v<?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="text-[11px] font-mono font-medium text-slate-500 truncate">VPS NOC · E40-70</div>
        </div>
      </div>
    </div>

    <!-- 6-Workspace ("World") Switcher -->
    <div class="px-3 pt-3 pb-2.5 border-b border-slate-100">
      <div class="px-1 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Workspace</div>
      <div class="grid grid-cols-3 gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/70" role="tablist" aria-label="Workspaces">
        <button type="button" data-workspace="capital" class="ws-pill px-1 py-1.5 rounded-lg text-[11px] leading-none transition text-center <?= $wsBtnCls('capital') ?>">Capital</button>
        <button type="button" data-workspace="algo" class="ws-pill px-1 py-1.5 rounded-lg text-[11px] leading-none transition text-center <?= $wsBtnCls('algo') ?>">Algo</button>
        <button type="button" data-workspace="manual" class="ws-pill px-1 py-1.5 rounded-lg text-[11px] leading-none transition text-center <?= $wsBtnCls('manual') ?>">Manual</button>
        <button type="button" data-workspace="invest" class="ws-pill px-1 py-1.5 rounded-lg text-[11px] leading-none transition text-center <?= $wsBtnCls('invest') ?>">Invest</button>
        <button type="button" data-workspace="hedge" class="ws-pill px-1 py-1.5 rounded-lg text-[11px] leading-none transition text-center <?= $wsBtnCls('hedge') ?>">Hedge</button>
        <button type="button" data-workspace="vps" class="ws-pill px-1 py-1.5 rounded-lg text-[11px] leading-none transition text-center <?= $wsBtnCls('vps') ?>">VPS</button>
      </div>
    </div>

    <!-- Grouped Navigation (Filtered Cleanly by Active Workspace) -->
    <nav id="desktop-nav" data-nav-ready="0" class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
      <div id="sidebar-skeleton" class="space-y-2.5 px-2 py-1 animate-pulse" aria-hidden="true">
        <div class="h-2.5 w-24 rounded bg-slate-200/80 mb-3"></div>
        <div class="h-8 w-full rounded-lg bg-slate-100"></div>
        <div class="h-8 w-full rounded-lg bg-slate-100"></div>
        <div class="h-8 w-full rounded-lg bg-slate-100"></div>
        <div class="h-8 w-full rounded-lg bg-slate-100"></div>
        <div class="h-8 w-full rounded-lg bg-slate-100"></div>
        <div class="h-8 w-5/6 rounded-lg bg-slate-100"></div>
      </div>
      <div data-nav-group="treasury">
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Capital &amp; Treasury</div>
        <div class="space-y-1">
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-allocation') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-allocation">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
            <span>Capital Allocation</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-weekly') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-weekly">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5M8.25 13.5h7.5m-7.5 3h4.5" /></svg>
            <span>Weekly PnL %</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-pnl') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-pnl">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
            <span>PnL (Monthly)</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-forecast') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-forecast">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75M9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25M16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75" /></svg>
            <span>PnL % &amp; Forecast</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-yearly') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-yearly">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v12m0 0l-3.75-3.75M17.25 21L21 17.25" /></svg>
            <span>Yearly PnL % (12M)</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-profit-bucket') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-profit-bucket">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" /></svg>
            <span>Profit Bucket</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-profit-payout') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-profit-payout">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <span>Payouts</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-account') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-account">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
            <span>Account &amp; Balance Health</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-analytics') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-analytics">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" /></svg>
            <span>Account Analytics</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('drawdown-control') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="drawdown-control">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" /></svg>
            <span>Drawdown Control</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('bar-watch') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="bar-watch">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <span>Bar Watch</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('notifications') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="notifications">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>
            <span>Notifications</span>
            <span id="nav-notif-cnt" class="hidden ml-auto px-1.5 py-0.5 rounded-full bg-rose-600 text-white font-mono text-[9px] font-extrabold leading-none">0</span>
          </button>
          <button type="button" data-workspaces="capital" class="tw-nav-item<?= $navCls('capital-app-setup') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="capital-app-setup">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
            <span>Core Settings</span>
          </button>
        </div>
      </div>

      <div data-nav-group="investment">
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Investment Desk</div>
        <div class="space-y-1">
          <button type="button" data-workspaces="invest" class="tw-nav-item<?= $navCls('investment-home') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="investment-home">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>
            <span>Investment Home</span>
          </button>
          <button type="button" data-workspaces="invest" class="tw-nav-item<?= $navCls('investment-analytics') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="investment-analytics">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18" /></svg>
            <span>Investment Analytics</span>
          </button>
          <button type="button" data-workspaces="invest" class="tw-nav-item<?= $navCls('investment-long-term') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="investment-long-term">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z" /></svg>
            <span>Long-Term Portfolio</span>
          </button>
          <button type="button" data-workspaces="invest" class="tw-nav-item<?= $navCls('investment-mid-term') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="investment-mid-term">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375" /></svg>
            <span>Mid-Term Portfolio</span>
          </button>
          <button type="button" data-workspaces="invest" class="tw-nav-item<?= $navCls('investment-short-term') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="investment-short-term">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
            <span>Short-Term Portfolio</span>
          </button>
          <button type="button" data-workspaces="invest" class="tw-nav-item<?= $navCls('investment-history') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="investment-history">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <span>Investment History</span>
          </button>
        </div>
      </div>

      <div data-nav-group="investment-analysis">
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Analysis</div>
        <div class="space-y-1">
          <button type="button" data-workspaces="invest" class="tw-nav-item<?= $navCls('investment-analysis-long') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="investment-analysis-long">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" /></svg>
            <span>Long-Term Analysis &amp; Sim</span>
          </button>
          <button type="button" data-workspaces="invest" class="tw-nav-item<?= $navCls('investment-analysis-mid') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="investment-analysis-mid">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 14.25v2.25m3-4.5v4.5m3-6.75v6.75m3-9v9M6 20.25h12A2.25 2.25 0 0020.25 18V6A2.25 2.25 0 0018 3.75H6A2.25 2.25 0 003.75 6v12A2.25 2.25 0 006 20.25z" /></svg>
            <span>Mid-Term Analysis &amp; Sim</span>
          </button>
          <button type="button" data-workspaces="invest" class="tw-nav-item<?= $navCls('investment-analysis-short') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="investment-analysis-short">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z" /><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0013.5 3v7.5z" /></svg>
            <span>Short-Term Analysis &amp; Sim</span>
          </button>
        </div>
      </div>

      <div data-nav-group="hedge">
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Hedge Desk</div>
        <div class="space-y-1">
          <button type="button" data-workspaces="hedge" class="tw-nav-item<?= $navCls('hedge-home') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="hedge-home">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>
            <span>Hedge Home</span>
          </button>
          <button type="button" data-workspaces="hedge" class="tw-nav-item<?= $navCls('hedge-strategies') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="hedge-strategies">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22" /></svg>
            <span>Hedge Strategies</span>
          </button>
          <button type="button" data-workspaces="hedge" class="tw-nav-item<?= $navCls('hedge-analytics') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="hedge-analytics">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18" /></svg>
            <span>Hedge Analytics</span>
          </button>
        </div>
      </div>

      <div data-nav-group="infrastructure">
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Infrastructure</div>
        <div class="space-y-1">
          <button type="button" data-workspaces="vps" class="tw-nav-item<?= $navCls('noc') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="noc">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7m0 0a3 3 0 01-3 3m0 3h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008zm-3 6h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008z" /></svg>
            <span>VPS Overview</span>
          </button>
        </div>
      </div>

      <div data-nav-group="trading">
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Trading Engine</div>
        <div class="space-y-1">
          <button type="button" data-workspaces="manual" class="tw-nav-item<?= $navCls('trigger-radar') ?> w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="trigger-radar">
            <span class="flex items-center gap-2.5 min-w-0">
              <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 12a3 3 0 100-6 3 3 0 000 6zm0 0v9m-7.5-9a7.5 7.5 0 1115 0" /></svg>
              <span class="truncate">Trigger Radar</span>
            </span>
            <span id="nav-trigger-radar-cnt" class="hidden px-1.5 py-0.5 rounded-full bg-violet-600 text-white font-mono text-[10px] font-extrabold leading-none">0</span>
          </button>
          <button type="button" data-workspaces="manual" class="tw-nav-item<?= $navCls('manual-trade') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="manual-trade">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>
            <span>Manual Trade</span>
          </button>
          <button type="button" data-workspaces="manual" class="tw-nav-item<?= $navCls('manual-workspace') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="manual-workspace">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M6 3.75h12A2.25 2.25 0 0120.25 6v12A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V6A2.25 2.25 0 016 3.75z" /></svg>
            <span>Daily Workspace</span>
          </button>
          <button type="button" data-workspaces="manual" class="tw-nav-item<?= $navCls('manual-analytics') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="manual-analytics">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6" /></svg>
            <span>Manual Analytics</span>
          </button>
          <button type="button" data-workspaces="algo" class="tw-nav-item<?= $navCls('algo-clients') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="algo-clients">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
            <span>Algo Clients</span>
          </button>
          <button type="button" data-workspaces="algo" class="tw-nav-item<?= $navCls('algo-analytics') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="algo-analytics">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6" /></svg>
            <span>Algo Analytics</span>
          </button>
          <button type="button" data-workspaces="algo" class="tw-nav-item<?= $navCls('backtest') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="backtest">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" /></svg>
            <span>Backtest</span>
          </button>
        </div>
      </div>

      <div data-nav-group="blueprints">
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Quant Blueprints</div>
        <div class="space-y-1">
          <button type="button" data-workspaces="algo" class="tw-nav-item<?= $navCls('strategies') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="strategies">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" /></svg>
            <span>Strategies</span>
          </button>
          <button type="button" data-workspaces="algo manual" class="tw-nav-item<?= $navCls('market-analysis') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="market-analysis">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>
            <span>Market Analysis</span>
          </button>
          <button type="button" data-workspaces="algo manual" class="tw-nav-item<?= $navCls('risk-models') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="risk-models">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
            <span>Risk Models</span>
          </button>
          <button type="button" data-workspaces="algo manual" class="tw-nav-item<?= $navCls('daily-drawdown') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="daily-drawdown">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <span>Daily Drawdown</span>
          </button>
        </div>
      </div>

      <div data-nav-group="system">
        <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">System</div>
        <div class="space-y-1">
          <button type="button" data-workspaces="vps" class="tw-nav-item<?= $navCls('console') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="console">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 7.5l3 2.25-3 2.25m4.5 0h3m-9 8.25h13.5A2.25 2.25 0 0021 18V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v12a2.25 2.25 0 002.25 2.25z" /></svg>
            <span>Console</span>
            <span id="nav-console-err-badge" class="nav-err-badge hidden ml-auto">0</span>
          </button>
          <button type="button" data-workspaces="vps" class="tw-nav-item<?= $navCls('admins') ?> w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 border border-transparent text-left" data-tab="admins">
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
    </div>
  </aside>

  <!-- Mobile Slim Sticky Topbar (< 1024px) -->
  <header class="mobile-header sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/90">
    <div class="flex items-center justify-between px-4 py-2.5">
      <div class="flex items-center gap-2.5 min-w-0">
        <img src="/assets/lyquant-logo.png?v=2" alt="LyQuant" class="w-8 h-8 object-contain shrink-0" />
        <div class="min-w-0">
          <div class="flex items-center gap-1.5">
            <span class="text-[13px] font-extrabold tracking-tight text-slate-900 leading-tight truncate">LYQUANT</span>
            <span class="px-1 py-0.5 rounded bg-indigo-50 border border-indigo-200/80 font-mono text-[9px] font-bold text-indigo-700 leading-none">v<?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div id="mobile-page-subtitle" class="text-[10px] font-mono text-slate-500 truncate"><?= htmlspecialchars($activeTitle, ENT_QUOTES, 'UTF-8') ?> · E40-70</div>
        </div>
      </div>
      <div class="flex items-center gap-1.5 shrink-0">
        <span id="bw-mob-widget" class="hidden">
          <span class="inline-flex items-center gap-1">
            <button type="button" id="bw-mob-jump" class="px-1.5 py-1 rounded-md bg-emerald-50 border border-emerald-200 text-[10px] font-mono font-bold text-emerald-700 leading-none" title="Open Bar Watch">
              <span id="bw-mob-label">M5</span> · <span id="bw-mob-pct">0%</span>
            </button>
            <button type="button" id="bw-mob-bell" class="w-6 h-6 inline-flex items-center justify-center rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] leading-none" title="Toggle Bar Watch Alarm">🔔</button>
          </span>
        </span>
        <span id="mobile-vps-pill" class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-mono font-bold text-slate-600"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span><span>VPS</span></span>
        <button id="btn-notif-mob" type="button" class="relative w-7 h-7 inline-flex items-center justify-center rounded-lg bg-slate-50 border border-slate-200 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition" title="Notifications">
          <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>
          <span id="notif-badge-mob" class="hidden absolute -top-1 -right-1 min-w-[15px] h-[15px] px-1 rounded-full bg-rose-600 text-white text-[9px] font-mono font-extrabold inline-flex items-center justify-center leading-none">0</span>
        </button>
        <button id="btn-mobile-logout" type="button" class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg text-[11px] font-semibold text-slate-600 bg-slate-50 border border-slate-200 hover:bg-rose-50 hover:text-rose-700" title="Sign Out">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" /></svg>
        <span class="hidden sm:inline">Sign Out</span>
      </button>
      </div>
    </div>
    <!-- Mobile Compact 6-Workspace Switcher -->
    <div class="px-2.5 pb-2">
      <div class="grid grid-cols-6 gap-0.5 p-0.5 rounded-xl bg-slate-100 border border-slate-200/70" role="tablist" aria-label="Mobile Workspaces">
        <button type="button" data-workspace="capital" class="ws-pill px-0.5 py-1.5 rounded-lg text-[10px] leading-none transition text-center <?= $wsBtnCls('capital') ?>">Capital</button>
        <button type="button" data-workspace="algo" class="ws-pill px-0.5 py-1.5 rounded-lg text-[10px] leading-none transition text-center <?= $wsBtnCls('algo') ?>">Algo</button>
        <button type="button" data-workspace="manual" class="ws-pill px-0.5 py-1.5 rounded-lg text-[10px] leading-none transition text-center <?= $wsBtnCls('manual') ?>">Manual</button>
        <button type="button" data-workspace="invest" class="ws-pill px-0.5 py-1.5 rounded-lg text-[10px] leading-none transition text-center <?= $wsBtnCls('invest') ?>">Invest</button>
        <button type="button" data-workspace="hedge" class="ws-pill px-0.5 py-1.5 rounded-lg text-[10px] leading-none transition text-center <?= $wsBtnCls('hedge') ?>">Hedge</button>
        <button type="button" data-workspace="vps" class="ws-pill px-0.5 py-1.5 rounded-lg text-[10px] leading-none transition text-center <?= $wsBtnCls('vps') ?>">VPS</button>
      </div>
    </div>
    <!-- Sleek 3px Edge Progress Bar (zero extra height) -->
    <div id="bw-mob-edge" class="hidden w-full h-[3px] bg-slate-100 overflow-hidden">
      <div id="bw-mob-bar" class="h-full bg-emerald-500 transition-all duration-300" style="width: 0%"></div>
    </div>
  </header>

  <!-- Native App-Style Mobile Bottom Navigation (< 1024px, Dynamically Filtered by Active Workspace) -->
  <nav id="mobile-bottom-nav" data-bnav-ready="0" class="mobile-bottom-nav fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-[0_-4px_16px_rgba(15,23,42,0.06)] items-stretch justify-around px-0.5 pt-1.5" aria-label="Mobile Navigation">
    <button type="button" data-bnav-workspaces="capital" class="tw-bnav-item<?= $navCls('capital-allocation') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="capital-allocation">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75" /></svg>
      </span>
      <span>Allocate</span>
    </button>

    <button type="button" data-bnav-workspaces="capital" class="tw-bnav-item<?= $navCls('capital-weekly') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="capital-weekly">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5M8.25 13.5h7.5m-7.5 3h4.5" /></svg>
      </span>
      <span>Weekly</span>
    </button>

    <button type="button" data-bnav-workspaces="capital" class="tw-bnav-item<?= $navCls('capital-pnl') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="capital-pnl">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
      </span>
      <span>PnL</span>
    </button>

    <button type="button" data-bnav-workspaces="capital" class="tw-bnav-item<?= $navCls('capital-profit-bucket') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="capital-profit-bucket">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375" /></svg>
      </span>
      <span>Bucket</span>
    </button>

    <button type="button" data-bnav-workspaces="invest" class="tw-bnav-item<?= $navCls('investment-home') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="investment-home">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>
      </span>
      <span>Invest</span>
    </button>

    <button type="button" data-bnav-workspaces="invest" class="tw-bnav-item<?= $navCls('investment-long-term') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="investment-long-term">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18" /></svg>
      </span>
      <span>Long-Term</span>
    </button>

    <button type="button" data-bnav-workspaces="invest" class="tw-bnav-item<?= $navCls('investment-analytics') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="investment-analytics">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6" /></svg>
      </span>
      <span>Analytics</span>
    </button>

    <button type="button" data-bnav-workspaces="hedge" class="tw-bnav-item<?= $navCls('hedge-home') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="hedge-home">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>
      </span>
      <span>Hedge</span>
    </button>

    <button type="button" data-bnav-workspaces="hedge" class="tw-bnav-item<?= $navCls('hedge-strategies') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="hedge-strategies">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" /></svg>
      </span>
      <span>Strategies</span>
    </button>

    <button type="button" data-bnav-workspaces="hedge" class="tw-bnav-item<?= $navCls('hedge-analytics') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="hedge-analytics">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6" /></svg>
      </span>
      <span>Analytics</span>
    </button>

    <button type="button" data-bnav-workspaces="vps" class="tw-bnav-item<?= $navCls('noc') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="noc">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7" /></svg>
      </span>
      <span>Overview</span>
    </button>

    <button type="button" data-bnav-workspaces="manual" class="tw-bnav-item<?= $navCls('manual-trade') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="manual-trade">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>
      </span>
      <span>Manual</span>
    </button>

    <button type="button" data-bnav-workspaces="manual" class="tw-bnav-item<?= $navCls('manual-workspace') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="manual-workspace">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M6 3.75h12A2.25 2.25 0 0120.25 6v12A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V6A2.25 2.25 0 016 3.75z" /></svg>
      </span>
      <span>Workspace</span>
    </button>

    <button type="button" data-bnav-workspaces="manual" class="tw-bnav-item<?= $navCls('trigger-radar') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="trigger-radar">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 12a3 3 0 100-6 3 3 0 000 6zm0 0v9m-7.5-9a7.5 7.5 0 1115 0" /></svg>
      </span>
      <span>Radar</span>
    </button>

    <button type="button" data-bnav-workspaces="manual" class="tw-bnav-item<?= $navCls('market-analysis') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="market-analysis">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>
      </span>
      <span>Analysis</span>
    </button>

    <button type="button" data-bnav-workspaces="algo" class="tw-bnav-item<?= $navCls('algo-clients') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="algo-clients">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
      </span>
      <span>Algos</span>
    </button>

    <button type="button" data-bnav-workspaces="algo" class="tw-bnav-item<?= $navCls('algo-analytics') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="algo-analytics">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6" /></svg>
      </span>
      <span>Analytics</span>
    </button>

    <button type="button" data-bnav-workspaces="algo" class="tw-bnav-item<?= $navCls('backtest') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="backtest">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" /></svg>
      </span>
      <span>Backtest</span>
    </button>

    <button type="button" data-bnav-workspaces="algo" class="tw-bnav-item<?= $navCls('strategies') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="strategies">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3" /></svg>
      </span>
      <span>Strategies</span>
    </button>

    <button type="button" data-bnav-workspaces="vps" class="tw-bnav-item<?= $navCls('console') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500 relative" data-tab="console">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition relative">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 7.5l3 2.25-3 2.25m4.5 0h3m-9 8.25h13.5A2.25 2.25 0 0021 18V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v12a2.25 2.25 0 002.25 2.25z" /></svg>
        <span id="mob-console-err-dot" class="hidden absolute -top-0.5 right-0.5 w-2 h-2 rounded-full bg-rose-600 ring-2 ring-white"></span>
      </span>
      <span>Console</span>
    </button>

    <button type="button" data-bnav-workspaces="vps" class="tw-bnav-item<?= $navCls('admins') ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" data-tab="admins">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
      </span>
      <span>Admins</span>
    </button>

    <button id="btn-mobile-more" type="button" data-bnav-workspaces="capital invest algo manual" class="tw-bnav-item<?= $isMoreActive ? ' active' : '' ?> flex-1 flex flex-col items-center justify-center gap-0.5 py-1.5 text-[10px] font-medium text-slate-500" aria-expanded="false" aria-controls="mobile-more-sheet">
      <span class="tw-bnav-icon-wrap w-8 h-6 rounded-full flex items-center justify-center transition">
        <svg class="w-[17px] h-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
      </span>
      <span>More</span>
    </button>
  </nav>

  <!-- Mobile Slide-Up Bottom Sheet for Workspace Blueprints (< 1024px) -->
  <div id="mobile-more-sheet" class="mobile-sheet-root hidden fixed inset-0 z-50">
    <div id="mobile-sheet-backdrop" class="absolute inset-0 bg-slate-900/40 backdrop-blur-[2px]"></div>
    <div class="absolute inset-x-0 bottom-0 bg-white rounded-t-2xl border-t border-slate-200 shadow-2xl px-4 pt-3 pb-6">
      <div class="w-10 h-1 rounded-full bg-slate-300 mx-auto mb-3.5"></div>
      <div class="flex items-center justify-between mb-3 px-1">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Workspace Blueprints</span>
        <button id="btn-close-mobile-sheet" type="button" class="text-xs font-semibold text-slate-500 hover:text-slate-900 px-2 py-1 rounded-lg bg-slate-100">Close</button>
      </div>
      <div class="grid grid-cols-2 gap-2.5">
        <!-- Capital More Pages -->
        <button type="button" data-sheet-workspaces="capital" class="tw-sheet-item<?= $navCls('capital-forecast') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="capital-forecast">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75M9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25M16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75" /></svg>
          <span>PnL % &amp; Forecast</span>
        </button>
        <button type="button" data-sheet-workspaces="capital" class="tw-sheet-item<?= $navCls('capital-yearly') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="capital-yearly">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v12m0 0l-3.75-3.75M17.25 21L21 17.25" /></svg>
          <span>Yearly PnL % (12M)</span>
        </button>
        <button type="button" data-sheet-workspaces="capital" class="tw-sheet-item<?= $navCls('capital-profit-payout') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="capital-profit-payout">
          <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
          <span>Payouts</span>
        </button>
        <button type="button" data-sheet-workspaces="capital" class="tw-sheet-item<?= $navCls('capital-account') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="capital-account">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
          <span>Account Health</span>
        </button>
        <button type="button" data-sheet-workspaces="capital" class="tw-sheet-item<?= $navCls('capital-analytics') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="capital-analytics">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" /></svg>
          <span>Account Analytics</span>
        </button>
        <button type="button" data-sheet-workspaces="capital" class="tw-sheet-item<?= $navCls('drawdown-control') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="drawdown-control">
          <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126z" /></svg>
          <span>Drawdown Control</span>
        </button>
        <button type="button" data-sheet-workspaces="capital" class="tw-sheet-item<?= $navCls('capital-app-setup') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="capital-app-setup">
          <svg class="w-4 h-4 text-slate-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5" /></svg>
          <span>Core Settings</span>
        </button>

        <!-- Invest More Pages -->
        <button type="button" data-sheet-workspaces="invest" class="tw-sheet-item<?= $navCls('investment-mid-term') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="investment-mid-term">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375" /></svg>
          <span>Mid-Term Portfolio</span>
        </button>
        <button type="button" data-sheet-workspaces="invest" class="tw-sheet-item<?= $navCls('investment-short-term') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="investment-short-term">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
          <span>Short-Term Portfolio</span>
        </button>
        <button type="button" data-sheet-workspaces="invest" class="tw-sheet-item<?= $navCls('investment-analysis-long') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="investment-analysis-long">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22" /></svg>
          <span>Long-Term Sim</span>
        </button>
        <button type="button" data-sheet-workspaces="invest" class="tw-sheet-item<?= $navCls('investment-analysis-mid') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="investment-analysis-mid">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 14.25v2.25m3-4.5v4.5m3-6.75v6.75m3-9v9M6 20.25h12A2.25 2.25 0 0020.25 18V6A2.25 2.25 0 0018 3.75H6A2.25 2.25 0 003.75 6v12A2.25 2.25 0 006 20.25z" /></svg>
          <span>Mid-Term Sim</span>
        </button>
        <button type="button" data-sheet-workspaces="invest" class="tw-sheet-item<?= $navCls('investment-analysis-short') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="investment-analysis-short">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z" /><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0013.5 3v7.5z" /></svg>
          <span>Short-Term Sim</span>
        </button>
        <button type="button" data-sheet-workspaces="invest" class="tw-sheet-item<?= $navCls('investment-history') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="investment-history">
          <svg class="w-4 h-4 text-slate-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
          <span>Investment History</span>
        </button>

        <button type="button" data-sheet-workspaces="manual" class="tw-sheet-item<?= $navCls('trigger-radar') ?> flex items-center justify-between gap-2 p-3 rounded-xl bg-violet-50 border border-violet-200/80 text-xs font-bold text-violet-800 text-left" data-tab="trigger-radar">
          <span class="flex items-center gap-2">
            <svg class="w-4 h-4 text-violet-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 12a3 3 0 100-6 3 3 0 000 6zm0 0v9m-7.5-9a7.5 7.5 0 1115 0" /></svg>
            <span>Trigger Radar</span>
          </span>
          <span id="sheet-trigger-radar-cnt" class="hidden px-1.5 py-0.5 rounded-full bg-violet-600 text-white font-mono text-[10px] font-extrabold leading-none">0</span>
        </button>
        <button type="button" data-sheet-workspaces="manual" class="tw-sheet-item<?= $navCls('manual-workspace') ?> flex items-center gap-2.5 p-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-xs font-bold text-emerald-800 text-left" data-tab="manual-workspace">
          <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M6 3.75h12A2.25 2.25 0 0120.25 6v12A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V6A2.25 2.25 0 016 3.75z" /></svg>
          <span>Daily Workspace</span>
        </button>
        <button type="button" data-sheet-workspaces="algo" class="tw-sheet-item<?= $navCls('market-analysis') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="market-analysis">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>
          <span>Market Analysis</span>
        </button>
        <button type="button" data-sheet-workspaces="algo manual" class="tw-sheet-item<?= $navCls('risk-models') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="risk-models">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
          <span>Risk Models</span>
        </button>
        <button type="button" data-sheet-workspaces="algo manual" class="tw-sheet-item<?= $navCls('daily-drawdown') ?> flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-700 text-left" data-tab="daily-drawdown">
          <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
          <span>Daily Drawdown</span>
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
        <span id="workspace-world-label" class="px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-200/80 text-[11px] font-bold text-indigo-700"><?= htmlspecialchars($workspaceLabels[$activeWorkspace] ?? 'VPS', ENT_QUOTES, 'UTF-8') ?></span>
        <span class="text-slate-300">/</span>
        <span id="workspace-page-title" class="font-bold text-slate-900"><?= htmlspecialchars($activeTitle, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
      <div class="flex items-center gap-2.5 text-[11px] font-mono text-slate-500">
        <div id="bw-nav-widget" class="hidden">
          <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200/90">
            <button type="button" id="bw-nav-jump" class="inline-flex items-center gap-2 hover:opacity-80 transition" title="Open Bar Watch">
              <span id="bw-nav-label" class="font-bold text-slate-700">M5 #0</span>
              <span class="w-16 h-2 rounded-full bg-slate-200 overflow-hidden inline-block">
                <span id="bw-nav-bar" class="block h-full bg-emerald-500 rounded-full transition-all duration-300" style="width: 0%"></span>
              </span>
              <span id="bw-nav-pct" class="text-[10px] font-bold text-emerald-700">0%</span>
            </button>
            <button type="button" id="bw-nav-bell" class="px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] leading-none hover:bg-emerald-100 transition" title="Toggle Bar Watch Alarm">🔔</button>
          </div>
        </div>
        <span id="desktop-vps-pill" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200/80 text-slate-600 font-semibold">
          <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span><span>VPS: —</span>
        </span>
        <button id="btn-notif-desk" type="button" class="relative w-8 h-7 inline-flex items-center justify-center rounded-md bg-slate-100 hover:bg-indigo-50 border border-slate-200/80 text-slate-700 hover:text-indigo-700 transition" title="Universal Notifications">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" /></svg>
          <span id="notif-badge-desk" class="hidden absolute -top-1 -right-1 min-w-[16px] h-[16px] px-1 rounded-full bg-rose-600 text-white text-[9px] font-mono font-extrabold inline-flex items-center justify-center leading-none">0</span>
        </button>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 border border-slate-200/80 text-slate-700 font-semibold">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Exness MT5 Node
        </span>
        <span class="px-2.5 py-1 rounded-md bg-slate-50 border border-slate-200/80">UTC+6 BDT</span>
        <a href="/home" class="px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200 border border-slate-200/80 text-slate-700 font-semibold transition">Public Site &#8599;</a>
        <span class="px-2 py-1 rounded-md bg-indigo-50 border border-indigo-200/80 text-indigo-700 font-bold">v<?= htmlspecialchars($appVersion, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    </div>

    <main class="max-w-[1340px] mx-auto px-3 sm:px-5 lg:px-6 py-2 sm:py-3">
      <div id="toast" class="toast hidden"></div>

      <!-- Critical Action Required Banner -->
      <section id="action-required-banner" class="hidden mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3.5 text-rose-900 shadow-sm">
        <div class="text-sm font-bold text-rose-800">🚨 Manual Power-On Required</div>
        <div id="action-required-detail" class="text-xs text-rose-700 mt-1 leading-relaxed">
          The laptop VPS has shut down on low battery or been unexpectedly offline for over 6 hours.
        </div>
      </section>

      <!-- Modular Page Views (Each Page Lives in public/pages/*.php) -->
      <?php require __DIR__ . '/pages/capital-app-setup.php'; ?>
      <?php require __DIR__ . '/pages/capital-allocation.php'; ?>
      <?php require __DIR__ . '/pages/capital-pnl.php'; ?>
      <?php require __DIR__ . '/pages/capital-forecast.php'; ?>
      <?php require __DIR__ . '/pages/capital-weekly.php'; ?>
      <?php require __DIR__ . '/pages/capital-yearly.php'; ?>
      <?php require __DIR__ . '/pages/capital-profit-bucket.php'; ?>
      <?php require __DIR__ . '/pages/capital-profit-payout.php'; ?>
      <?php require __DIR__ . '/pages/capital-account.php'; ?>
      <?php require __DIR__ . '/pages/capital-analytics.php'; ?>
      <?php require __DIR__ . '/pages/drawdown-control.php'; ?>
      <?php require __DIR__ . '/pages/bar-watch.php'; ?>
      <?php require __DIR__ . '/pages/notifications.php'; ?>
      <?php require __DIR__ . '/pages/investment-home.php'; ?>
      <?php require __DIR__ . '/pages/investment-long-term.php'; ?>
      <?php require __DIR__ . '/pages/investment-analysis-long.php'; ?>
      <?php require __DIR__ . '/pages/investment-mid-term.php'; ?>
      <?php require __DIR__ . '/pages/investment-analysis-mid.php'; ?>
      <?php require __DIR__ . '/pages/investment-short-term.php'; ?>
      <?php require __DIR__ . '/pages/investment-analysis-short.php'; ?>
      <?php require __DIR__ . '/pages/investment-analytics.php'; ?>
      <?php require __DIR__ . '/pages/investment-history.php'; ?>
      <?php require __DIR__ . '/pages/hedge-home.php'; ?>
      <?php require __DIR__ . '/pages/hedge-strategies.php'; ?>
      <?php require __DIR__ . '/pages/hedge-analytics.php'; ?>
      <?php require __DIR__ . '/pages/vps-overview.php'; ?>
      <!-- Read-Only Manual Department Budget Strip (shown above Manual Trade without modifying manual-trade.php) -->
      <div id="manual-budget-strip" class="<?= ($activeTab === 'manual-trade' ? '' : 'hidden ') ?>mb-1.5 rounded-lg border border-emerald-200/80 bg-white px-3 py-1.5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
          <div class="flex flex-wrap items-center gap-1.5 font-mono">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
            <strong id="manual-budget-summary" class="text-slate-900">Manual Budget: —</strong>
            <span class="text-slate-300">·</span>
            <span id="manual-budget-equity" class="text-slate-600">Desk Equity: —</span>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" data-go-capital class="text-[10px] font-semibold text-indigo-600 hover:text-indigo-800 hover:underline">Adjust in Capital &rarr;</button>
          </div>
        </div>
        <div class="mt-1.5 h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
          <div id="manual-budget-bar" class="h-full rounded-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
        </div>
      </div>
      <?php require __DIR__ . '/pages/manual-trade.php'; ?>
      <?php require __DIR__ . '/pages/manual-analytics.php'; ?>
      <?php require __DIR__ . '/pages/trigger-radar.php'; ?>
      <?php require __DIR__ . '/pages/manual-workspace.php'; ?>
      <?php require __DIR__ . '/pages/algo-clients.php'; ?>
      <?php require __DIR__ . '/pages/algo-analytics.php'; ?>
      <?php require __DIR__ . '/pages/backtest.php'; ?>
      <?php require __DIR__ . '/pages/risk-models.php'; ?>
      <?php require __DIR__ . '/pages/strategies.php'; ?>
      <?php require __DIR__ . '/pages/market-analysis.php'; ?>
      <?php require __DIR__ . '/pages/daily-drawdown.php'; ?>
      <?php require __DIR__ . '/pages/console.php'; ?>
      <?php require __DIR__ . '/pages/admins.php'; ?>
    </main>
  </div>

  <!-- ADD ADMIN MODAL -->
  <div id="modal-add-admin" class="modal-backdrop hidden">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200/90 shadow-xl p-5 sm:p-6">
      <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-slate-100">
        <h3 class="text-base font-extrabold text-slate-900">Add Admin User</h3>
        <button type="button" class="w-8 h-8 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-800 flex items-center justify-center text-sm" data-close-modal="modal-add-admin">✕</button>
      </div>
      <form id="form-add-admin" class="space-y-3.5 mt-4">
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
        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700" data-close-modal="modal-add-admin">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm">Create Admin</button>
        </div>
      </form>
    </div>
  </div>

  <!-- EDIT ALGO CLIENT CONFIG MODAL -->
  <div id="modal-edit-algo" class="modal-backdrop hidden">
    <div class="w-full max-w-xl bg-white rounded-2xl border border-slate-200/90 shadow-xl p-5 sm:p-6">
      <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-slate-100">
        <h3 class="text-base font-extrabold text-slate-900">Edit Per-Client Configuration</h3>
        <button type="button" class="w-8 h-8 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-800 flex items-center justify-center text-sm" data-close-modal="modal-edit-algo">✕</button>
      </div>
      <form id="form-edit-algo" class="space-y-4 mt-4" novalidate>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <label class="field"><span>Allocated Capital ($)</span><input type="number" step="any" id="edit-ac-capital" /></label>
          <label class="field"><span>Profit Target ($)</span><input type="number" step="any" id="edit-ac-target" /></label>
          <label class="field"><span>Terminal Floor ($)</span><input type="number" step="any" id="edit-ac-floor" /></label>
          <label class="field"><span>Max Open Trades</span><input type="number" step="1" id="edit-ac-max-open" /></label>
          <label class="field"><span>Sizer Tolerance ($)</span><input type="number" step="any" id="edit-ac-tol" /></label>
          <label class="field"><span>Strategy R:R (1:X)</span><input type="number" step="any" id="edit-ac-rr" /></label>
          <label class="field"><span>Max Trades Daily</span><input type="number" step="1" id="edit-ac-max-trades" /></label>
          <label class="field"><span>Max Daily Losses</span><input type="number" step="1" id="edit-ac-max-losses" /></label>
        </div>
        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700" data-close-modal="modal-edit-algo">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm">Save Client Config</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://unpkg.com/lightweight-charts@4.2.0/dist/lightweight-charts.standalone.production.js"></script>
  <script src="/assets/app.js?v=83"></script>
  <script src="/assets/bar_watch.js?v=8"></script>
  <script src="/assets/notifications.js?v=2"></script>
  <script src="/assets/manual_workspace.js?v=5"></script>
  <script src="/assets/capital_analytics.js?v=50"></script>
  <script src="/assets/capital_forecast.js?v=5"></script>
  <script src="/assets/capital_weekly.js?v=2"></script>
  <script src="/assets/capital_yearly.js?v=3"></script>
  <script src="/assets/algo_analytics.js?v=1"></script>
  <script src="/assets/investment.js?v=19"></script>
  <script src="/assets/hedge.js?v=8"></script>
  <script src="/assets/backtest.js?v=42"></script>
  <script src="/assets/live_tracking_chart.js?v=34"></script>
  <script src="/assets/manual_trade.js?v=70"></script>
  <script src="/assets/algo_clients.js?v=56"></script>
  <script src="/assets/console.js?v=35"></script>
  <script>
    (function () {
      var mobOut = document.getElementById('btn-mobile-logout');
      var deskOut = document.getElementById('btn-logout');
      if (mobOut && deskOut) mobOut.addEventListener('click', function () { deskOut.click(); });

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
        btn.addEventListener('click', closeMoreSheet);
      });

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
