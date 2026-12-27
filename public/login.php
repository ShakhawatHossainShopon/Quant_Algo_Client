<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Vectra Quant — Proprietary Quantitative Execution &amp; Capital Engineering</title>
  <meta name="description" content="Vectra Quant is a private quantitative trading and capital engineering firm operating systematic multi-regime execution infrastructure." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet" />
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
  <link rel="stylesheet" href="/assets/style.css?v=32" />
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased selection:bg-indigo-500/30 selection:text-indigo-200">
  <!-- Subtle Ambient Grid Background -->
  <div class="fixed inset-0 pointer-events-none opacity-25" style="background-image: radial-gradient(rgba(99,102,241,0.22) 1px, transparent 1px); background-size: 28px 28px;"></div>
  <div class="fixed -top-40 -right-40 w-[520px] h-[520px] rounded-full bg-indigo-600/15 blur-3xl pointer-events-none"></div>
  <div class="fixed -bottom-40 -left-40 w-[460px] h-[460px] rounded-full bg-emerald-500/10 blur-3xl pointer-events-none"></div>

  <!-- Top Navigation -->
  <header class="sticky top-0 z-40 border-b border-slate-800/80 bg-slate-950/80 backdrop-blur-md">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
      <a href="#top" class="flex items-center gap-3 group">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-700 text-white flex items-center justify-center shadow-lg shadow-indigo-500/20">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
          </svg>
        </div>
        <div>
          <div class="text-sm font-black tracking-wider text-white uppercase">Vectra Quant</div>
          <div class="text-[10px] font-mono text-slate-400 tracking-wide">SYSTEMATIC CAPITAL ENGINEERING</div>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-7 text-xs font-semibold text-slate-300">
        <a href="#overview" class="hover:text-white transition">Overview</a>
        <a href="#methodology" class="hover:text-white transition">Methodology</a>
        <a href="#governance" class="hover:text-white transition">Risk Governance</a>
        <a href="#infrastructure" class="hover:text-white transition">Infrastructure</a>
      </nav>

      <a href="#portal" class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-xs font-bold text-white shadow-sm shadow-indigo-500/20 transition">
        Operator Access
      </a>
    </div>
  </header>

  <main id="top" class="relative z-10">
    <!-- Hero + Integrated Sign In -->
    <section id="overview" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-16 lg:pt-20 lg:pb-24">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
        <!-- Left: Institutional Positioning -->
        <div class="lg:col-span-7 space-y-6">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/30 text-[11px] font-mono font-semibold text-indigo-300">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            PROPRIETARY QUANTITATIVE RESEARCH &amp; EXECUTION FIRM
          </div>

          <h1 class="text-3xl sm:text-5xl font-black tracking-tight text-white leading-[1.1]">
            Adaptive Liquidity Execution &amp;
            <span class="bg-gradient-to-r from-indigo-400 via-sky-300 to-emerald-300 bg-clip-text text-transparent">
              Non-Linear Risk Engineering
            </span>
          </h1>

          <p class="text-sm sm:text-base text-slate-300 leading-relaxed max-w-2xl">
            <strong class="text-white">Vectra Quant</strong> is a private quantitative trading and capital management entity deploying regime-conditioned execution models across global liquid markets. Our proprietary framework decouples alpha generation from discretionary bias through deterministic capital allocation, stochastic volatility calibration, and multi-layered tail-risk containment.
          </p>

          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3.5 pt-2">
            <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
              <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Execution Model</div>
              <div class="mt-1 text-sm font-extrabold text-white">Multi-Regime</div>
              <div class="mt-0.5 text-[11px] text-slate-400">Volatility-normalized sizing</div>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
              <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Risk Mandate</div>
              <div class="mt-1 text-sm font-extrabold text-emerald-400">Asymmetric</div>
              <div class="mt-0.5 text-[11px] text-slate-400">Hard drawdown containment</div>
            </div>
            <div class="col-span-2 sm:col-span-1 rounded-xl border border-slate-800 bg-slate-900/70 p-3.5">
              <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Asset Universe</div>
              <div class="mt-1 text-sm font-extrabold text-indigo-300">Cross-Asset</div>
              <div class="mt-0.5 text-[11px] text-slate-400">FX · Metals · Digital Liquidity</div>
            </div>
          </div>
        </div>

        <!-- Right: Operator Sign In Portal -->
        <div id="portal" class="lg:col-span-5">
          <div class="bg-white text-slate-900 rounded-2xl border border-slate-200/90 shadow-2xl shadow-indigo-950/50 p-6 sm:p-7 space-y-5">
            <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
              <div>
                <h2 class="text-base font-extrabold tracking-tight text-slate-900">Operator Sign In</h2>
                <p class="text-[11px] font-mono text-slate-500 mt-0.5">Vectra Quant · Private Control Terminal</p>
              </div>
              <span class="px-2 py-1 rounded-md bg-emerald-50 border border-emerald-200 text-[10px] font-mono font-bold text-emerald-700">ENCRYPTED</span>
            </div>

            <div id="login-error" class="hidden rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-700"></div>

            <form id="login-form" class="space-y-4">
              <label class="block space-y-1.5">
                <span class="block text-xs font-semibold text-slate-700">Operator ID</span>
                <input type="text" id="username" name="username" autocomplete="username" placeholder="Enter username" required
                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-sm text-slate-900 placeholder:text-slate-400 transition-colors" />
              </label>
              <label class="block space-y-1.5">
                <span class="block text-xs font-semibold text-slate-700">Access Key</span>
                <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Enter password" required
                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-sm text-slate-900 placeholder:text-slate-400 transition-colors" />
              </label>
              <button type="submit" id="login-btn"
                class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-indigo-700 text-sm font-bold text-white shadow-sm transition-colors disabled:opacity-60">
                Authenticate &amp; Enter Terminal
              </button>
            </form>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[10px] font-mono text-slate-400">
              <span>Restricted Institutional Access</span>
              <span>trade.ponno-stack.shop</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Methodology Section -->
    <section id="methodology" class="border-t border-slate-800/80 bg-slate-900/40 py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <div class="max-w-2xl space-y-2">
          <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-indigo-400">01 · Quantitative Methodology</div>
          <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">How Vectra Quant Operates</h2>
          <p class="text-sm text-slate-400">
            Our research and execution stack combines statistical signal validation with strict capital-partitioning invariants — isolating alpha sleeves from systemic market shocks.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
          <div class="rounded-2xl border border-slate-800 bg-slate-950/80 p-6 space-y-3">
            <div class="text-xs font-mono font-bold text-indigo-400">01 / SIGNAL SYNTHESIS</div>
            <h3 class="text-base font-extrabold text-white">Regime-Conditioned Alpha</h3>
            <p class="text-xs text-slate-400 leading-relaxed">
              Independent quantitative engines evaluate structural liquidity imbalances, cross-session dispersion, and intraday volatility regimes prior to capital commitment.
            </p>
          </div>

          <div class="rounded-2xl border border-slate-800 bg-slate-950/80 p-6 space-y-3">
            <div class="text-xs font-mono font-bold text-emerald-400">02 / CAPITAL PARTITIONING</div>
            <h3 class="text-base font-extrabold text-white">Notional Risk Budgeting</h3>
            <p class="text-xs text-slate-400 leading-relaxed">
              Capital is dynamically partitioned across uncorrelated execution sleeves using variance-scaled notional ceilings, preventing single-strategy concentration risk.
            </p>
          </div>

          <div class="rounded-2xl border border-slate-800 bg-slate-950/80 p-6 space-y-3">
            <div class="text-xs font-mono font-bold text-sky-400">03 / TREASURY ISOLATION</div>
            <h3 class="text-base font-extrabold text-white">Automated Profit Ring-Fencing</h3>
            <p class="text-xs text-slate-400 leading-relaxed">
              Realized alpha is systematically swept into segregated treasury reserves, ensuring compounded gains are insulated from active market-exposure cycles.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- Risk Governance & Infrastructure -->
    <section id="governance" class="border-t border-slate-800/80 py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/50 p-6 sm:p-7 space-y-4">
          <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-emerald-400">02 · Risk Governance</div>
          <h3 class="text-xl font-extrabold text-white">Deterministic Drawdown Containment</h3>
          <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
            Every active sleeve operates inside continuous pre-trade and post-trade risk envelopes. Exposure throttles, correlation hedges, and equity-preservation circuit breakers execute autonomously without manual intervention.
          </p>
          <ul class="space-y-2 text-xs font-mono text-slate-300 pt-1">
            <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>Continuous mark-to-market exposure telemetry</li>
            <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>Multi-stage drawdown circuit breakers &amp; dynamic hedging</li>
            <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>Zero-leakage capital conservation invariants</li>
          </ul>
        </div>

        <div id="infrastructure" class="rounded-2xl border border-slate-800 bg-slate-900/50 p-6 sm:p-7 space-y-4">
          <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-indigo-400">03 · Private Infrastructure</div>
          <h3 class="text-xl font-extrabold text-white">Dedicated Execution &amp; Telemetry Core</h3>
          <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
            Vectra Quant operates strictly as a proprietary trading organization managing internal capital on dedicated low-latency execution nodes. All model parameters, signal weights, and order-routing logic remain strictly confidential.
          </p>
          <div class="grid grid-cols-2 gap-3 pt-2 text-xs font-mono">
            <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-3">
              <div class="text-slate-500 text-[10px]">ACCESS POLICY</div>
              <div class="text-white font-bold mt-0.5">Private / Invite-Only</div>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-3">
              <div class="text-slate-500 text-[10px]">TELEMETRY</div>
              <div class="text-emerald-400 font-bold mt-0.5">Real-Time Encrypted</div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="border-t border-slate-800/80 py-8 text-center text-xs font-mono text-slate-500">
    <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
      <span>&copy; <?= date('Y') ?> Vectra Quant · Proprietary Quantitative Trading &amp; Capital Engineering</span>
      <span>Private Infrastructure · No Public Solicitation</span>
    </div>
  </footer>

  <script>
    (function () {
      const form = document.getElementById('login-form');
      const errBox = document.getElementById('login-error');
      const btn = document.getElementById('login-btn');
      const existingToken = localStorage.getItem('quant_token');

      if (existingToken && form) {
        let adminName = 'Operator';
        try {
          const adm = JSON.parse(localStorage.getItem('quant_admin') || '{}');
          if (adm && adm.username) adminName = adm.username;
        } catch (e) {}
        form.innerHTML = `
          <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 space-y-3 text-center">
            <div class="text-xs font-bold text-emerald-800">Authenticated as <span class="font-mono">${adminName}</span></div>
            <a href="/" class="block w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-indigo-700 text-sm font-bold text-white shadow-sm transition-colors">
              Enter Control Terminal &rarr;
            </a>
            <button type="button" id="btn-site-logout" class="text-[11px] font-semibold text-slate-500 hover:text-rose-600 underline underline-offset-2 transition">
              Sign Out
            </button>
          </div>
        `;
        const loBtn = document.getElementById('btn-site-logout');
        if (loBtn) {
          loBtn.addEventListener('click', () => {
            localStorage.removeItem('quant_token');
            localStorage.removeItem('quant_admin');
            window.location.reload();
          });
        }
        return;
      }

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errBox.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Authenticating...';
        try {
          const res = await fetch('/api/auth/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              username: document.getElementById('username').value.trim(),
              password: document.getElementById('password').value
            })
          });
          const data = await res.json();
          if (!res.ok || !data.success) {
            throw new Error(data.message || 'Invalid credentials');
          }
          localStorage.setItem('quant_token', data.data.token);
          localStorage.setItem('quant_admin', JSON.stringify(data.data.admin));
          window.location.replace('/');
        } catch (err) {
          errBox.textContent = err.message || 'Unable to sign in';
          errBox.classList.remove('hidden');
          btn.disabled = false;
          btn.textContent = 'Authenticate & Enter Terminal';
        }
      });
    })();
  </script>
</body>
</html>
