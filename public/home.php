<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>LyQuant — Quantitative Research &amp; Capital Engineering</title>
  <meta name="description" content="LyQuant is a private quantitative research and capital engineering firm focused on algorithmic execution, smart asset allocation, and low-loss protection." />
  <link rel="icon" type="image/png" href="/assets/lyquant-logo.png?v=2" />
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
  <style>
    @keyframes floatSlow {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-8px); }
    }
    .animate-float-slow { animation: floatSlow 6s ease-in-out infinite; }
    .reveal-up {
      opacity: 0;
      transform: translateY(24px);
      transition: opacity 0.7s cubic-bezier(0.16, 1, 0.3, 1), transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .reveal-up.is-visible {
      opacity: 1;
      transform: translateY(0);
    }
    .bento-card {
      transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .bento-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.08), 0 0 0 1px rgba(99, 102, 241, 0.18);
    }
    .hero-grid-bg {
      background-image:
        linear-gradient(to right, rgba(15, 23, 42, 0.04) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(15, 23, 42, 0.04) 1px, transparent 1px);
      background-size: 48px 48px;
    }
    @keyframes loaderBar {
      0% { width: 0%; }
      65% { width: 82%; }
      100% { width: 100%; }
    }
    .animate-loader-bar {
      animation: loaderBar 0.65s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .spotlight-card {
      position: relative;
      overflow: hidden;
    }
    .spotlight-card::before {
      content: '';
      position: absolute;
      inset: 0;
      pointer-events: none;
      background: radial-gradient(380px circle at var(--mx, 50%) var(--my, 50%), rgba(79, 70, 229, 0.07), transparent 65%);
      opacity: 0;
      transition: opacity 0.25s ease;
    }
    .spotlight-card:hover::before {
      opacity: 1;
    }
  </style>
</head>
<body class="min-h-screen bg-[#FAFBFD] text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900 overflow-x-hidden">

  <!-- Branded Preloader -->
  <div id="lq-preloader" class="fixed inset-0 z-[100] bg-[#FAFBFD] flex flex-col items-center justify-center gap-4 transition-opacity duration-500">
    <img src="/assets/lyquant-logo.png?v=2" alt="LyQuant" class="w-14 h-14 object-contain animate-pulse" />
    <div class="w-40 h-1 rounded-full bg-slate-200 overflow-hidden">
      <div class="h-full bg-slate-900 rounded-full animate-loader-bar"></div>
    </div>
    <div class="text-[11px] font-mono font-semibold tracking-widest text-slate-400 uppercase">LyQuant · Initializing</div>
  </div>

  <!-- Top Scroll Progress Bar -->
  <div id="lq-scroll-bar" class="fixed top-0 left-0 h-[2.5px] bg-gradient-to-r from-slate-900 via-indigo-600 to-emerald-500 z-[60] transition-[width] duration-75" style="width:0%"></div>

  <!-- Soft Ambient Light Orbs -->
  <div class="fixed inset-0 pointer-events-none hero-grid-bg"></div>
  <div class="fixed -top-48 right-[-10%] w-[620px] h-[620px] rounded-full bg-indigo-200/35 blur-3xl pointer-events-none"></div>
  <div class="fixed top-[45%] -left-48 w-[500px] h-[500px] rounded-full bg-emerald-100/45 blur-3xl pointer-events-none"></div>

  <!-- Floating Glass Header -->
  <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl">
    <div class="max-w-7xl mx-auto px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
      <a href="#top" class="flex items-center gap-3 group">
        <img src="/assets/lyquant-logo.png?v=2" alt="LyQuant Logo" class="w-9 h-9 object-contain shrink-0 group-hover:scale-105 transition-transform" />
        <div>
          <div class="text-sm font-black tracking-tight text-slate-900 leading-none">LYQUANT</div>
          <div class="text-[10px] font-mono text-slate-500 tracking-wider mt-0.5">QUANTITATIVE CAPITAL</div>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-8 text-xs font-semibold text-slate-600">
        <a href="#what-we-do" class="hover:text-slate-900 transition">What We Do</a>
        <a href="#how-it-works" class="hover:text-slate-900 transition">How It Works</a>
        <a href="#protection" class="hover:text-slate-900 transition">Risk Protection</a>
        <a href="#infrastructure" class="hover:text-slate-900 transition">Private Desk</a>
      </nav>

      <div class="flex items-center gap-2.5">
        <a href="#infrastructure" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-indigo-600 text-xs font-bold text-white shadow-sm transition-all">
          <span>Private Fund</span>
        </a>
      </div>
    </div>
  </header>

  <main id="top" class="relative z-10">
    <!-- Hero Section -->
    <section class="max-w-7xl mx-auto px-5 sm:px-8 pt-14 pb-20 lg:pt-24 lg:pb-28">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">
        <!-- Left Copy -->
        <div class="lg:col-span-6 space-y-6 reveal-up is-visible">
          <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-slate-200/90 shadow-xs text-[11px] font-mono font-semibold text-slate-700">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            PRIVATE QUANTITATIVE CAPITAL SYSTEM
          </div>

          <h1 class="text-4xl sm:text-5xl lg:text-[54px] font-bold tracking-tight text-slate-900 leading-[1.08]">
            Smart Algorithms.
            <span class="block mt-1 bg-gradient-to-r from-indigo-600 via-violet-600 to-emerald-600 bg-clip-text text-transparent">
              Built for Low-Loss Growth.
            </span>
          </h1>

          <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-xl">
            <strong class="text-slate-900 font-semibold">LyQuant</strong> is a private quantitative research and capital engineering firm. Instead of guessing or relying on emotion, our software uses math, real-time market data, and strict risk limits to protect capital first and grow steadily across global markets.
          </p>

          <div class="flex flex-wrap items-center gap-3.5 pt-1">
            <a href="#what-we-do" class="px-6 py-3 rounded-xl bg-slate-900 hover:bg-indigo-600 text-sm font-bold text-white shadow-lg shadow-slate-900/10 transition-all">
              Explore What We Do
            </a>
            <a href="#how-it-works" class="px-6 py-3 rounded-xl bg-white border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-sm font-semibold text-slate-700 shadow-xs transition-all">
              How It Works
            </a>
          </div>

          <div class="pt-5 grid grid-cols-3 gap-4 border-t border-slate-200/80 max-w-lg">
            <div>
              <div class="text-xl sm:text-2xl font-black font-mono text-slate-900">24/5</div>
              <div class="text-[11px] text-slate-500 font-medium">Automated Execution</div>
            </div>
            <div>
              <div class="text-xl sm:text-2xl font-black font-mono text-indigo-600">Multi-Desk</div>
              <div class="text-[11px] text-slate-500 font-medium">Balanced Allocation</div>
            </div>
            <div>
              <div class="text-xl sm:text-2xl font-black font-mono text-emerald-600">Low-Loss</div>
              <div class="text-[11px] text-slate-500 font-medium">Strict Risk Guard</div>
            </div>
          </div>
        </div>

        <!-- Right: Animated Dribbble-Style Quantitative Regime Canvas -->
        <div class="lg:col-span-6 reveal-up is-visible">
          <div class="relative animate-float-slow">
            <div class="absolute -inset-3 rounded-3xl bg-gradient-to-tr from-indigo-500/15 via-sky-400/10 to-emerald-400/15 blur-xl"></div>
            <div class="relative rounded-3xl bg-white/95 backdrop-blur-md border border-slate-200/90 shadow-2xl shadow-slate-200/80 overflow-hidden">
              <!-- Top Window Chrome -->
              <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50/70">
                <div class="flex items-center gap-2">
                  <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                  <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                  <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                  <span class="ml-2 text-[11px] font-mono font-semibold text-slate-500">lyquant.market.telemetry</span>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-mono font-bold text-emerald-700">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                  SYNCHRONIZED
                </span>
              </div>

              <!-- Live Animated Canvas -->
              <div class="p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <div class="text-[11px] font-mono uppercase tracking-wider text-slate-400">Interactive System Preview</div>
                    <div id="hero-card-title" class="text-sm font-extrabold text-slate-900 mt-0.5">Live Liquidity &amp; Risk Envelope</div>
                  </div>
                  <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 border border-slate-200/80 text-[11px] font-semibold">
                    <button type="button" data-wave-mode="algo" class="lq-mode-btn px-2.5 py-1 rounded-lg bg-white text-slate-900 shadow-xs transition">Algorithmic</button>
                    <button type="button" data-wave-mode="shield" class="lq-mode-btn px-2.5 py-1 rounded-lg text-slate-500 hover:text-slate-900 transition">Risk Shield</button>
                    <button type="button" data-wave-mode="vault" class="lq-mode-btn px-2.5 py-1 rounded-lg text-slate-500 hover:text-slate-900 transition">Profit Vault</button>
                  </div>
                </div>

                <div class="relative h-56 rounded-2xl bg-gradient-to-b from-slate-50 to-white border border-slate-100 overflow-hidden">
                  <canvas id="lyquant-wave-canvas" class="w-full h-full block"></canvas>
                  <div class="absolute top-3 right-3 px-2.5 py-1 rounded-md bg-white/90 backdrop-blur border border-slate-200/80 text-[10px] font-mono font-bold text-indigo-600" id="hero-regime-badge">BALANCED</div>
                </div>

                <!-- Abstracted Interactive Telemetry Tiles -->
                <div class="grid grid-cols-3 gap-3">
                  <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <div id="tile-1-lbl" class="text-[10px] font-mono text-slate-400">CAPITAL SPLIT</div>
                    <div id="tile-1-val" class="text-xs font-extrabold text-slate-900 mt-1">Risk-Balanced</div>
                  </div>
                  <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <div id="tile-2-lbl" class="text-[10px] font-mono text-slate-400">RISK SHIELD</div>
                    <div id="tile-2-val" class="text-xs font-extrabold text-emerald-700 mt-1">Auto-Protected</div>
                  </div>
                  <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <div id="tile-3-lbl" class="text-[10px] font-mono text-slate-400">PROFIT VAULT</div>
                    <div id="tile-3-val" class="text-xs font-extrabold text-indigo-700 mt-1">Locked Safely</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- What We Do / Bento Grid -->
    <section id="what-we-do" class="border-t border-slate-200/80 bg-white py-20">
      <div class="max-w-7xl mx-auto px-5 sm:px-8 space-y-12">
        <div class="max-w-2xl space-y-3 reveal-up">
          <div class="text-xs font-mono font-bold uppercase tracking-widest text-indigo-600">01 · What We Do</div>
          <h2 class="text-3xl sm:text-4xl font-black tracking-tight text-slate-900">Protect First. Compound Steadily.</h2>
          <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
            Most market participants lose because of emotion and oversized exposure. LyQuant removes guesswork by following strict quantitative rules, separating risk pools, and locking in gains automatically.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="bento-card reveal-up rounded-2xl border border-slate-200/90 bg-[#FAFBFD] p-7 space-y-4">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-200/80 text-indigo-600 flex items-center justify-center">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900">Data-Driven Execution</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Our algorithms scan market conditions in real time and only allocate capital when liquidity and volatility match our safety rules.
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl border border-slate-200/90 bg-[#FAFBFD] p-7 space-y-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900">Low-Loss Protection</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Capital is divided across separate portfolio desks with hard loss limits, so one rough market session never puts the whole fund at risk.
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl border border-slate-200/90 bg-[#FAFBFD] p-7 space-y-4">
            <div class="w-11 h-11 rounded-xl bg-sky-50 border border-sky-200/80 text-sky-600 flex items-center justify-center">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375" /></svg>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900">Profit Ring-Fencing</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Realized gains are separated into a protected reserve vault away from active market risk, keeping earned returns safe from future swings.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- 3-Stage Animated Architecture Pipeline -->
    <section id="how-it-works" class="border-t border-slate-200/80 py-20">
      <div class="max-w-7xl mx-auto px-5 sm:px-8 space-y-12">
        <div class="flex flex-wrap items-end justify-between gap-4 reveal-up">
          <div class="max-w-xl space-y-2">
            <div class="text-xs font-mono font-bold uppercase tracking-wider text-emerald-600">02 · How It Works</div>
            <h2 class="text-3xl font-black tracking-tight text-slate-900">Three Simple Steps Behind Every Allocation</h2>
          </div>
          <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-xs font-mono text-slate-500">System Overview</span>
        </div>

        <div class="relative grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="bento-card reveal-up rounded-2xl bg-white border border-slate-200/90 p-6 space-y-3">
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-mono text-[11px] font-bold">STEP 01</span>
              <span class="text-xs font-mono text-slate-400">Filter</span>
            </div>
            <h3 class="text-base font-extrabold text-slate-900">Market Filtering</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
              Noisy or unstable market periods are automatically skipped. The system waits patiently for clear, high-probability conditions.
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl bg-white border border-slate-200/90 p-6 space-y-3">
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-mono text-[11px] font-bold">STEP 02</span>
              <span class="text-xs font-mono text-slate-400">Allocate</span>
            </div>
            <h3 class="text-base font-extrabold text-slate-900">Smart Capital Split</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
              Funds are split cleanly across algorithmic, manual, investment, and hedge desks under strict caps so no single desk can over-expose the account.
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl bg-white border border-slate-200/90 p-6 space-y-3">
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px] font-bold">STEP 03</span>
              <span class="text-xs font-mono text-slate-400">Protect</span>
            </div>
            <h3 class="text-base font-extrabold text-slate-900">Auto-Guard &amp; Profit Lock</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
              Live safety shields monitor drawdown every second, pause risky entries when limits approach, and move realized profits into a safe reserve.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- Protection & Private Infrastructure -->
    <section id="protection" class="border-t border-slate-200/80 bg-white py-20">
      <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bento-card reveal-up rounded-3xl border border-slate-200/90 bg-[#FAFBFD] p-8 space-y-5">
          <div class="text-xs font-mono font-bold uppercase tracking-wider text-indigo-600">03 · Risk Protection</div>
          <h3 class="text-2xl font-black text-slate-900">Disciplined, Emotion-Free Execution</h3>
          <p class="text-sm text-slate-600 leading-relaxed">
            Every position passes pre-trade risk checks and runs inside automated daily and account-wide safety limits. Protection happens automatically — never delayed by hesitation.
          </p>
          <div class="grid grid-cols-2 gap-3 pt-2 text-xs font-mono">
            <div class="rounded-xl bg-white border border-slate-200/80 p-3.5">
              <div class="text-slate-400 text-[10px]">RISK TRACKING</div>
              <div class="text-slate-900 font-bold mt-1">Real-Time Guarded</div>
            </div>
            <div class="rounded-xl bg-white border border-slate-200/80 p-3.5">
              <div class="text-slate-400 text-[10px]">DOWNSIDE CONTROL</div>
              <div class="text-emerald-700 font-bold mt-1">Automated Hedging</div>
            </div>
          </div>
        </div>

        <div id="infrastructure" class="bento-card reveal-up rounded-3xl border border-slate-200/90 bg-slate-900 text-white p-8 space-y-5">
          <div class="text-xs font-mono font-bold uppercase tracking-wider text-indigo-300">04 · Private Infrastructure</div>
          <h3 class="text-2xl font-black text-white">Proprietary Capital Only</h3>
          <p class="text-sm text-slate-300 leading-relaxed">
            LyQuant operates strictly as a private quantitative capital engineering system managing internal capital on dedicated servers. All strategy rules, parameters, and execution models remain confidential.
          </p>
          <div class="pt-3 flex flex-wrap items-center justify-between gap-4 border-t border-slate-800">
            <div class="text-xs font-mono text-slate-400">
              Access Policy: <span class="text-white font-bold">Authorized Operators Only</span>
            </div>
            <span class="px-3 py-1.5 rounded-lg bg-slate-800 text-[11px] font-mono font-semibold text-slate-300">
              No Public Solicitation
            </span>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="border-t border-slate-200/80 bg-[#FAFBFD] py-8">
    <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs font-mono text-slate-500">
      <span>&copy; <?= date('Y') ?> LyQuant · Quantitative Research &amp; Capital Engineering</span>
      <span>trade.ponno-stack.shop · Private Infrastructure</span>
    </div>
  </footer>

  <script>
    (function () {
      // Smooth Preloader dismiss
      const preloader = document.getElementById('lq-preloader');
      if (preloader) {
        setTimeout(() => {
          preloader.style.opacity = '0';
          preloader.style.pointerEvents = 'none';
          setTimeout(() => preloader.remove(), 500);
        }, 580);
      }

      // Top Scroll Progress Bar
      const scrollBar = document.getElementById('lq-scroll-bar');
      window.addEventListener('scroll', () => {
        if (!scrollBar) return;
        const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        scrollBar.style.width = `${Math.min(100, (window.scrollY / max) * 100)}%`;
      }, { passive: true });

      // Cursor Spotlight Glow on Cards
      document.querySelectorAll('.bento-card').forEach((card) => {
        card.classList.add('spotlight-card');
        card.addEventListener('mousemove', (e) => {
          const r = card.getBoundingClientRect();
          card.style.setProperty('--mx', `${e.clientX - r.left}px`);
          card.style.setProperty('--my', `${e.clientY - r.top}px`);
        });
      });

      const obs = new IntersectionObserver((entries) => {
        entries.forEach((en) => {
          if (en.isIntersecting) {
            en.target.classList.add('is-visible');
            obs.unobserve(en.target);
          }
        });
      }, { threshold: 0.12 });
      document.querySelectorAll('.reveal-up').forEach((el) => obs.observe(el));

      // Interactive Mode Switcher + Animated Waveform
      const modeConfigs = {
        algo: {
          title: 'Live Liquidity & Risk Envelope',
          badge: 'ALGO ACTIVE',
          speed: 0.032,
          ampScale: 1.0,
          t1: ['CAPITAL SPLIT', 'Risk-Balanced'],
          t2: ['EXECUTION', 'Disciplined'],
          t3: ['SLIPPAGE GUARD', 'Strict Filter'],
        },
        shield: {
          title: 'Multi-Stage Drawdown Containment',
          badge: 'SHIELD ARMED',
          speed: 0.018,
          ampScale: 0.58,
          t1: ['DAILY GUARD', 'Auto-Throttled'],
          t2: ['EXPOSURE CAP', 'Low-Loss Mode'],
          t3: ['HEDGE ENGINE', 'Standby Ready'],
        },
        vault: {
          title: 'Isolated Profit Ring-Fencing',
          badge: 'VAULT LOCKED',
          speed: 0.024,
          ampScale: 0.82,
          t1: ['TRADING RISK', 'Separated'],
          t2: ['REALIZED GAINS', 'Ring-Fenced'],
          t3: ['RESERVE POOL', 'Protected'],
        },
      };
      let activeWaveMode = 'algo';
      const regimeBadge = document.getElementById('hero-regime-badge');
      document.querySelectorAll('.lq-mode-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          const m = btn.dataset.waveMode || 'algo';
          if (!modeConfigs[m]) return;
          activeWaveMode = m;
          document.querySelectorAll('.lq-mode-btn').forEach((b) => {
            const on = b === btn;
            b.className = on
              ? 'lq-mode-btn px-2.5 py-1 rounded-lg bg-white text-slate-900 shadow-xs transition'
              : 'lq-mode-btn px-2.5 py-1 rounded-lg text-slate-500 hover:text-slate-900 transition';
          });
          const cfg = modeConfigs[m];
          const setEl = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
          setEl('hero-card-title', cfg.title);
          if (regimeBadge) regimeBadge.textContent = cfg.badge;
          setEl('tile-1-lbl', cfg.t1[0]); setEl('tile-1-val', cfg.t1[1]);
          setEl('tile-2-lbl', cfg.t2[0]); setEl('tile-2-val', cfg.t2[1]);
          setEl('tile-3-lbl', cfg.t3[0]); setEl('tile-3-val', cfg.t3[1]);
        });
      });

      const canvas = document.getElementById('lyquant-wave-canvas');
      if (!canvas) return;
      const ctx = canvas.getContext('2d');
      let t = 0;

      function resize() {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const rect = canvas.getBoundingClientRect();
        canvas.width = Math.max(300, Math.floor(rect.width * dpr));
        canvas.height = Math.max(180, Math.floor(rect.height * dpr));
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      }
      resize();
      window.addEventListener('resize', resize);

      function draw() {
        const rect = canvas.getBoundingClientRect();
        const w = rect.width;
        const h = rect.height;
        const cfg = modeConfigs[activeWaveMode] || modeConfigs.algo;
        ctx.clearRect(0, 0, w, h);

        ctx.strokeStyle = 'rgba(148, 163, 184, 0.14)';
        ctx.lineWidth = 1;
        for (let y = 36; y < h; y += 36) {
          ctx.beginPath();
          ctx.moveTo(0, y);
          ctx.lineTo(w, y);
          ctx.stroke();
        }

        const layers = [
          { amp: 24 * cfg.ampScale, freq: 0.016, color: 'rgba(15, 23, 42, 0.85)', fill: 'rgba(15, 23, 42, 0.05)', width: 2.2 },
          { amp: 16 * cfg.ampScale, freq: 0.024, color: 'rgba(79, 70, 229, 0.8)', fill: 'rgba(79, 70, 229, 0.06)', width: 1.8 },
          { amp: 11 * cfg.ampScale, freq: 0.034, color: 'rgba(16, 185, 129, 0.7)', fill: null, width: 1.5 },
        ];

        layers.forEach((L, idx) => {
          ctx.beginPath();
          const baseY = h * 0.54;
          for (let x = 0; x <= w; x += 4) {
            const env = Math.sin((x / w) * Math.PI);
            const y = baseY - Math.sin(x * L.freq + t * (idx + 1) * 0.7) * L.amp * env
                            - Math.cos(x * L.freq * 0.5 - t * 0.9) * (L.amp * 0.45) * env;
            if (x === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
          }
          ctx.strokeStyle = L.color;
          ctx.lineWidth = L.width;
          ctx.stroke();

          if (L.fill) {
            ctx.lineTo(w, h);
            ctx.lineTo(0, h);
            ctx.closePath();
            ctx.fillStyle = L.fill;
            ctx.fill();
          }
        });

        const px = ((t * 42) % (w - 40)) + 20;
        const envP = Math.sin((px / w) * Math.PI);
        const py = h * 0.54 - Math.sin(px * 0.016 + t * 0.7) * (24 * cfg.ampScale) * envP - Math.cos(px * 0.008 - t * 0.9) * (10.8 * cfg.ampScale) * envP;
        ctx.beginPath();
        ctx.arc(px, py, 4.5, 0, Math.PI * 2);
        ctx.fillStyle = '#0f172a';
        ctx.fill();
        ctx.beginPath();
        ctx.arc(px, py, 10, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(15, 23, 42, 0.14)';
        ctx.fill();

        t += cfg.speed;
        requestAnimationFrame(draw);
      }
      draw();
    })();
  </script>
</body>
</html>
