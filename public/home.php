<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Vectra Quant — Systematic Capital Engineering &amp; Quantitative Execution</title>
  <meta name="description" content="Vectra Quant is a private quantitative research and execution firm engineering adaptive multi-regime liquidity models and deterministic risk governance." />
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
    @keyframes pulseLine {
      0% { stroke-dashoffset: 240; }
      100% { stroke-dashoffset: 0; }
    }
    @keyframes shimmerSweep {
      0% { transform: translateX(-100%); }
      100% { transform: translateX(200%); }
    }
    .animate-float-slow { animation: floatSlow 6s ease-in-out infinite; }
    .animate-pulse-line { stroke-dasharray: 12 8; animation: pulseLine 8s linear infinite; }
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
      transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.35s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.35s ease;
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
  </style>
</head>
<body class="min-h-screen bg-[#FAFBFD] text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900 overflow-x-hidden">

  <!-- Soft Ambient Light Orbs -->
  <div class="fixed inset-0 pointer-events-none hero-grid-bg"></div>
  <div class="fixed -top-48 right-[-10%] w-[620px] h-[620px] rounded-full bg-indigo-200/35 blur-3xl pointer-events-none"></div>
  <div class="fixed top-[45%] -left-48 w-[500px] h-[500px] rounded-full bg-emerald-100/45 blur-3xl pointer-events-none"></div>

  <!-- Floating Glass Header -->
  <header class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/80 backdrop-blur-xl">
    <div class="max-w-7xl mx-auto px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
      <a href="#top" class="flex items-center gap-3 group">
        <div class="w-9 h-9 rounded-xl bg-slate-900 text-white flex items-center justify-center shadow-sm group-hover:bg-indigo-600 transition-colors">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
          </svg>
        </div>
        <div>
          <div class="text-sm font-black tracking-tight text-slate-900">VECTRA QUANT</div>
          <div class="text-[10px] font-mono text-slate-500 tracking-wider">CAPITAL ENGINEERING</div>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-8 text-xs font-semibold text-slate-600">
        <a href="#philosophy" class="hover:text-slate-900 transition">Philosophy</a>
        <a href="#architecture" class="hover:text-slate-900 transition">Architecture</a>
        <a href="#governance" class="hover:text-slate-900 transition">Governance</a>
        <a href="#infrastructure" class="hover:text-slate-900 transition">Infrastructure</a>
      </nav>

      <div class="flex items-center gap-2.5">
        <a href="#infrastructure" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-indigo-600 text-xs font-bold text-white shadow-sm transition-all">
          <span>Private Mandate</span>
        </a>
      </div>
    </div>
  </header>

  <main id="top" class="relative z-10">
    <!-- Hero Section -->
    <section class="max-w-7xl mx-auto px-5 sm:px-8 pt-14 pb-20 lg:pt-24 lg:pb-28">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">
        <!-- Left Copy -->
        <div class="lg:col-span-6 space-y-7 reveal-up is-visible">
          <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white border border-slate-200/90 shadow-xs text-[11px] font-mono font-semibold text-slate-700">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            PROPRIETARY QUANTITATIVE EXECUTION FIRM
          </div>

          <h1 class="text-4xl sm:text-5xl lg:text-[54px] font-black tracking-tight text-slate-900 leading-[1.06]">
            Deterministic Alpha.
            <span class="block mt-1 bg-gradient-to-r from-indigo-600 via-violet-600 to-emerald-600 bg-clip-text text-transparent">
              Engineered for Regimes.
            </span>
          </h1>

          <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-xl">
            <strong class="text-slate-900 font-semibold">Vectra Quant</strong> designs and operates autonomous multi-asset execution systems. By combining stochastic volatility calibration with strict notional risk partitioning, we compound capital across shifting liquidity regimes without discretionary bias.
          </p>

          <div class="flex flex-wrap items-center gap-3.5 pt-1">
            <a href="#philosophy" class="px-6 py-3 rounded-xl bg-slate-900 hover:bg-indigo-600 text-sm font-bold text-white shadow-lg shadow-slate-900/10 transition-all">
              Explore Methodology
            </a>
            <a href="#architecture" class="px-6 py-3 rounded-xl bg-white border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-sm font-semibold text-slate-700 shadow-xs transition-all">
              System Architecture
            </a>
          </div>

          <div class="pt-4 grid grid-cols-3 gap-4 border-t border-slate-200/80 max-w-lg">
            <div>
              <div class="text-xl sm:text-2xl font-black font-mono text-slate-900">24/5</div>
              <div class="text-[11px] text-slate-500 font-medium">Autonomous Execution</div>
            </div>
            <div>
              <div class="text-xl sm:text-2xl font-black font-mono text-indigo-600">Multi-Sleeve</div>
              <div class="text-[11px] text-slate-500 font-medium">Uncorrelated Routing</div>
            </div>
            <div>
              <div class="text-xl sm:text-2xl font-black font-mono text-emerald-600">Zero-Leak</div>
              <div class="text-[11px] text-slate-500 font-medium">Tail-Risk Containment</div>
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
                  <span class="ml-2 text-[11px] font-mono font-semibold text-slate-500">vectra.regime.telemetry</span>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-mono font-bold text-emerald-700">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                  SYNCHRONIZED
                </span>
              </div>

              <!-- Live Animated Canvas -->
              <div class="p-5 space-y-4">
                <div class="flex items-center justify-between">
                  <div>
                    <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Synthetic Regime Envelope</div>
                    <div class="text-sm font-extrabold text-slate-900 mt-0.5">Adaptive Volatility &amp; Liquidity Surface</div>
                  </div>
                  <div class="text-right">
                    <div class="text-[10px] font-mono text-slate-400">ENTROPY STATE</div>
                    <div id="hero-regime-badge" class="text-xs font-mono font-bold text-indigo-600">CONVERGENT</div>
                  </div>
                </div>

                <div class="relative h-56 rounded-2xl bg-gradient-to-b from-slate-50 to-white border border-slate-100 overflow-hidden">
                  <canvas id="vectra-wave-canvas" class="w-full h-full block"></canvas>
                </div>

                <!-- Abstracted Telemetry Tiles -->
                <div class="grid grid-cols-3 gap-3">
                  <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <div class="text-[10px] font-mono text-slate-400">ALLOCATION MODEL</div>
                    <div class="text-xs font-extrabold text-slate-900 mt-1">Variance-Scaled</div>
                  </div>
                  <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <div class="text-[10px] font-mono text-slate-400">RISK SHIELD</div>
                    <div class="text-xs font-extrabold text-emerald-700 mt-1">Autonomous Gate</div>
                  </div>
                  <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <div class="text-[10px] font-mono text-slate-400">TREASURY LOCK</div>
                    <div class="text-xs font-extrabold text-indigo-700 mt-1">Ring-Fenced</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Philosophy / Bento Grid -->
    <section id="philosophy" class="border-t border-slate-200/80 bg-white py-20">
      <div class="max-w-7xl mx-auto px-5 sm:px-8 space-y-12">
        <div class="max-w-2xl space-y-3 reveal-up">
          <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-indigo-600">01 · Core Philosophy</div>
          <h2 class="text-3xl sm:text-4xl font-black tracking-tight text-slate-900">Built Around Capital Preservation First.</h2>
          <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
            Markets punish static assumptions. Vectra Quant treats risk capacity as a finite resource — dynamically partitioning exposure across independent execution sleeves.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="bento-card reveal-up rounded-2xl border border-slate-200/90 bg-[#FAFBFD] p-7 space-y-4">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-200/80 text-indigo-600 flex items-center justify-center">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900">Regime-Conditioned Alpha</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Execution engines continuously classify microstructure liquidity and cross-session dispersion before routing a single unit of risk.
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl border border-slate-200/90 bg-[#FAFBFD] p-7 space-y-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900">Asymmetric Risk Envelopes</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Multi-stage exposure throttles and automated correlation defenses cap adverse tail events while allowing convex upside to compound.
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl border border-slate-200/90 bg-[#FAFBFD] p-7 space-y-4">
            <div class="w-11 h-11 rounded-xl bg-sky-50 border border-sky-200/80 text-sky-600 flex items-center justify-center">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375" /></svg>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900">Treasury Ring-Fencing</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Realized gains are systematically swept into isolated reserve vaults, decoupling compounded equity from active market variance.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- 3-Stage Animated Architecture Pipeline -->
    <section id="architecture" class="border-t border-slate-200/80 py-20">
      <div class="max-w-7xl mx-auto px-5 sm:px-8 space-y-12">
        <div class="flex flex-wrap items-end justify-between gap-4 reveal-up">
          <div class="max-w-xl space-y-2">
            <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-emerald-600">02 · Execution Pipeline</div>
            <h2 class="text-3xl font-black tracking-tight text-slate-900">How Capital Flows Through the Stack</h2>
          </div>
          <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-xs font-mono text-slate-500">Abstracted System Overview</span>
        </div>

        <div class="relative grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="bento-card reveal-up rounded-2xl bg-white border border-slate-200/90 p-6 space-y-3">
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-mono text-[11px] font-bold">STAGE 01</span>
              <span class="text-xs font-mono text-slate-400">Filter</span>
            </div>
            <h3 class="text-base font-extrabold text-slate-900">Signal Entropy &amp; Regime Gate</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
              Raw market feeds pass through multi-horizon volatility and structural liquidity filters. Low-expectancy regimes are automatically suppressed.
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl bg-white border border-slate-200/90 p-6 space-y-3">
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-mono text-[11px] font-bold">STAGE 02</span>
              <span class="text-xs font-mono text-slate-400">Allocate</span>
            </div>
            <h3 class="text-base font-extrabold text-slate-900">Notional Capital Partitioning</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
              Approved sleeves receive strictly bounded risk budgets derived from a centralized notional ceiling, ensuring zero cross-sleeve over-leverage.
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl bg-white border border-slate-200/90 p-6 space-y-3">
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px] font-bold">STAGE 03</span>
              <span class="text-xs font-mono text-slate-400">Protect</span>
            </div>
            <h3 class="text-base font-extrabold text-slate-900">Autonomous Risk &amp; Yield Sweep</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
              Continuous mark-to-market telemetry enforces hard drawdown circuit breakers while sweeping realized alpha into protected treasury reserves.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- Governance & Infrastructure -->
    <section id="governance" class="border-t border-slate-200/80 bg-white py-20">
      <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bento-card reveal-up rounded-3xl border border-slate-200/90 bg-[#FAFBFD] p-8 space-y-5">
          <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-indigo-600">03 · Governance</div>
          <h3 class="text-2xl font-black text-slate-900">Zero-Discretion Risk Discipline</h3>
          <p class="text-sm text-slate-600 leading-relaxed">
            Human emotion is the primary source of variance in discretionary trading. Vectra Quant replaces ad-hoc overrides with deterministic pre-trade checks, automated exposure throttling, and strict conservation-of-capital invariants.
          </p>
          <div class="grid grid-cols-2 gap-3 pt-2 text-xs font-mono">
            <div class="rounded-xl bg-white border border-slate-200/80 p-3.5">
              <div class="text-slate-400 text-[10px]">EXPOSURE CONTROL</div>
              <div class="text-slate-900 font-bold mt-1">Real-Time Throttled</div>
            </div>
            <div class="rounded-xl bg-white border border-slate-200/80 p-3.5">
              <div class="text-slate-400 text-[10px]">TAIL PROTECTION</div>
              <div class="text-emerald-700 font-bold mt-1">Automated Hedging</div>
            </div>
          </div>
        </div>

        <div id="infrastructure" class="bento-card reveal-up rounded-3xl border border-slate-200/90 bg-slate-900 text-white p-8 space-y-5">
          <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-indigo-300">04 · Infrastructure</div>
          <h3 class="text-2xl font-black text-white">Private Proprietary Network</h3>
          <p class="text-sm text-slate-300 leading-relaxed">
            Vectra Quant operates exclusively as a private proprietary trading organization deploying internal capital across dedicated bare-metal nodes. All alpha models, signal weights, and execution heuristics remain strictly confidential.
          </p>
          <div class="pt-3 flex flex-wrap items-center justify-between gap-4 border-t border-slate-800">
            <div class="text-xs font-mono text-slate-400">
              Mandate: <span class="text-white font-bold">Strictly Proprietary Capital</span>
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
      <span>&copy; <?= date('Y') ?> Vectra Quant · Proprietary Capital Engineering</span>
      <span>trade.ponno-stack.shop · Private Infrastructure</span>
    </div>
  </footer>

  <script>
    (function () {
      // Smooth scroll-reveal observer
      const obs = new IntersectionObserver((entries) => {
        entries.forEach((en) => {
          if (en.isIntersecting) {
            en.target.classList.add('is-visible');
            obs.unobserve(en.target);
          }
        });
      }, { threshold: 0.12 });
      document.querySelectorAll('.reveal-up').forEach((el) => obs.observe(el));

      // Interactive Animated Quantitative Regime Waveform Canvas
      const canvas = document.getElementById('vectra-wave-canvas');
      if (!canvas) return;
      const ctx = canvas.getContext('2d');
      let t = 0;
      const regimeBadge = document.getElementById('hero-regime-badge');
      const regimes = ['CONVERGENT', 'LOW-ENTROPY', 'EXPANSION', 'HEDGED'];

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
        ctx.clearRect(0, 0, w, h);

        // Subtle horizontal reference grid
        ctx.strokeStyle = 'rgba(148, 163, 184, 0.14)';
        ctx.lineWidth = 1;
        for (let y = 36; y < h; y += 36) {
          ctx.beginPath();
          ctx.moveTo(0, y);
          ctx.lineTo(w, y);
          ctx.stroke();
        }

        const layers = [
          { amp: 24, freq: 0.016, speed: 0.022, color: 'rgba(99, 102, 241, 0.85)', fill: 'rgba(99, 102, 241, 0.08)', width: 2.2 },
          { amp: 16, freq: 0.024, speed: 0.031, color: 'rgba(16, 185, 129, 0.8)', fill: 'rgba(16, 185, 129, 0.06)', width: 1.8 },
          { amp: 11, freq: 0.034, speed: 0.017, color: 'rgba(14, 165, 233, 0.55)', fill: null, width: 1.4 },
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

        // Traveling focal node
        const px = ((t * 42) % (w - 40)) + 20;
        const envP = Math.sin((px / w) * Math.PI);
        const py = h * 0.54 - Math.sin(px * 0.016 + t * 0.7) * 24 * envP - Math.cos(px * 0.008 - t * 0.9) * 10.8 * envP;
        ctx.beginPath();
        ctx.arc(px, py, 4.5, 0, Math.PI * 2);
        ctx.fillStyle = '#4f46e5';
        ctx.fill();
        ctx.beginPath();
        ctx.arc(px, py, 10, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(79, 70, 229, 0.16)';
        ctx.fill();

        if (regimeBadge && Math.floor(t * 10) % 45 === 0) {
          regimeBadge.textContent = regimes[Math.floor((t / 4) % regimes.length)];
        }
        t += 0.03;
        requestAnimationFrame(draw);
      }
      draw();
    })();
  </script>
</body>
</html>
