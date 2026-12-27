<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>লাইকোয়ান্ট (LyQuant) — কোয়ান্টিটেটিভ ট্রেডিং ও মূলধন ব্যবস্থাপনা</title>
  <meta name="description" content="লাইকোয়ান্ট (LyQuant) একটি প্রাইভেট কোয়ান্টিটেটিভ ট্রেডিং ও ক্যাপিটাল ইঞ্জিনিয়ারিং প্রতিষ্ঠান, যা গাণিতিক মডেল ও কঠোর ঝুঁকি নিয়ন্ত্রণের মাধ্যমে মূলধন পরিচালনা করে।" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['Hind Siliguri', 'Inter', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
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
        <!-- Custom Vectra Quant Geometric V-Wave Logo -->
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-slate-900 via-indigo-950 to-indigo-700 text-white flex items-center justify-center shadow-md shadow-indigo-500/15 group-hover:scale-105 transition-transform">
          <svg class="w-6 h-6" viewBox="0 0 32 32" fill="none">
            <path d="M6 9L14.5 23.5L18.5 16.5" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M16.5 13L20.5 20L26 9" stroke="#34D399" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
            <circle cx="26" cy="9" r="2" fill="#34D399" />
          </svg>
        </div>
        <div>
          <div class="text-sm font-black tracking-tight text-slate-900 leading-none">লাইকোয়ান্ট</div>
          <div class="text-[10px] font-mono text-slate-500 tracking-wider mt-0.5">LYQUANT</div>
        </div>
      </a>

      <nav class="hidden md:flex items-center gap-7 text-[13px] font-semibold text-slate-600">
        <a href="#philosophy" class="hover:text-slate-900 transition">আমরা কী করি</a>
        <a href="#architecture" class="hover:text-slate-900 transition">কীভাবে কাজ করে</a>
        <a href="#governance" class="hover:text-slate-900 transition">ঝুঁকি নিয়ন্ত্রণ</a>
        <a href="#infrastructure" class="hover:text-slate-900 transition">অবকাঠামো</a>
      </nav>

      <div class="flex items-center gap-2.5">
        <a href="#infrastructure" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-indigo-600 text-xs font-bold text-white shadow-sm transition-all">
          <span>প্রাইভেট ফান্ড</span>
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
          <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-slate-200/90 shadow-xs text-xs font-semibold text-slate-700">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            প্রাইভেট কোয়ান্টিটেটিভ ট্রেডিং ও ক্যাপিটাল ইঞ্জিনিয়ারিং
          </div>

          <h1 class="text-3xl sm:text-5xl lg:text-[50px] font-bold tracking-tight text-slate-900 leading-[1.15]">
            বুদ্ধিমান অ্যালগরিদম।
            <span class="block mt-1 bg-gradient-to-r from-indigo-600 via-violet-600 to-emerald-600 bg-clip-text text-transparent">
              সুরক্ষিত মূলধন পরিচালনা।
            </span>
          </h1>

          <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-xl">
            <strong class="text-slate-900 font-bold">লাইকোয়ান্ট (LyQuant)</strong> একটি প্রাইভেট কোয়ান্টিটেটিভ ট্রেডিং প্রতিষ্ঠান। আমরা আবেগ বা অনুমানের বদলে গাণিতিক মডেল, মার্কেট ডেটা বিশ্লেষণ এবং কঠোর ঝুঁকি ব্যবস্থাপনার মাধ্যমে বৈশ্বিক বাজারে মূলধন পরিচালনা করি — যাতে বাজারের যেকোনো পরিস্থিতিতে মূলধন নিরাপদ রেখে স্থিতিশীল ফলাফল পাওয়া যায়।
          </p>

          <div class="flex flex-wrap items-center gap-3.5 pt-1">
            <a href="#philosophy" class="px-6 py-3 rounded-xl bg-slate-900 hover:bg-indigo-600 text-sm font-bold text-white shadow-lg shadow-slate-900/10 transition-all">
              বিস্তারিত জানুন
            </a>
            <a href="#architecture" class="px-6 py-3 rounded-xl bg-white border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-sm font-semibold text-slate-700 shadow-xs transition-all">
              সিস্টেম কীভাবে কাজ করে
            </a>
          </div>

          <div class="pt-5 grid grid-cols-3 gap-4 border-t border-slate-200/80 max-w-lg">
            <div>
              <div class="text-lg sm:text-xl font-bold text-slate-900">২৪/৫ সক্রিয়</div>
              <div class="text-xs text-slate-500">স্বয়ংক্রিয় পরিচালনা</div>
            </div>
            <div>
              <div class="text-lg sm:text-xl font-bold text-indigo-600">বহুমুখী খাত</div>
              <div class="text-xs text-slate-500">সুষম ঝুঁকি বণ্টন</div>
            </div>
            <div>
              <div class="text-lg sm:text-xl font-bold text-emerald-600">জিরো-লিক</div>
              <div class="text-xs text-slate-500">কঠোর মূলধন সুরক্ষা</div>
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
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-bold text-emerald-700">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                  সক্রিয় সিস্টেম
                </span>
              </div>

              <!-- Live Animated Canvas -->
              <div class="p-5 space-y-4">
                <div class="flex items-center justify-between">
                  <div>
                    <div class="text-[11px] font-semibold text-slate-400">লাইভ মার্কেট মডেল</div>
                    <div class="text-sm font-bold text-slate-900 mt-0.5">বাজারের গতি ও ঝুঁকি বিশ্লেষণ</div>
                  </div>
                  <div class="text-right">
                    <div class="text-[10px] font-mono text-slate-400">সিস্টেম অবস্থা</div>
                    <div id="hero-regime-badge" class="text-xs font-bold text-indigo-600">স্থিতিশীল</div>
                  </div>
                </div>

                <div class="relative h-56 rounded-2xl bg-gradient-to-b from-slate-50 to-white border border-slate-100 overflow-hidden">
                  <canvas id="vectra-wave-canvas" class="w-full h-full block"></canvas>
                </div>

                <!-- Abstracted Telemetry Tiles -->
                <div class="grid grid-cols-3 gap-3">
                  <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <div class="text-[10px] text-slate-400 font-semibold">মূলধন কাঠামো</div>
                    <div class="text-xs font-bold text-slate-900 mt-1">সুষম বিভাজন</div>
                  </div>
                  <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <div class="text-[10px] text-slate-400 font-semibold">ঝুঁকি সুরক্ষা</div>
                    <div class="text-xs font-bold text-emerald-700 mt-1">স্বয়ংক্রিয় গার্ড</div>
                  </div>
                  <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                    <div class="text-[10px] text-slate-400 font-semibold">মুনাফা ভল্ট</div>
                    <div class="text-xs font-bold text-indigo-700 mt-1">আলাদা সংরক্ষণ</div>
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
          <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">০১ · আমরা কী করি</div>
          <h2 class="text-3xl sm:text-4xl font-bold tracking-tight text-slate-900">আগে মূলধন রক্ষা, তারপর ধারাবাহিক মুনাফা।</h2>
          <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
            সাধারণ ট্রেডিংয়ে আবেগ ও ভুল সিদ্ধান্তের কারণে মূলধন ঝুঁকিতে পড়ে। লাইকোয়ান্ট (LyQuant)-এ প্রতিটি সিদ্ধান্ত নেওয়া হয় সুনির্দিষ্ট নিয়ম ও গাণিতিক হিসাবের ওপর ভিত্তি করে।
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="bento-card reveal-up rounded-2xl border border-slate-200/90 bg-[#FAFBFD] p-7 space-y-4">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-200/80 text-indigo-600 flex items-center justify-center">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" /></svg>
            </div>
            <h3 class="text-lg font-bold text-slate-900">বাজারের গতিবিধি বিশ্লেষণ</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              আমাদের নিজস্ব অ্যালগরিদম রিয়েল-টাইমে বাজারের তারল্য এবং অস্থিরতা যাচাই করে। অনুকূল পরিবেশ না থাকলে সিস্টেম নিজেই অপেক্ষা করে।
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl border border-slate-200/90 bg-[#FAFBFD] p-7 space-y-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
            </div>
            <h3 class="text-lg font-bold text-slate-900">স্তরভিত্তিক ঝুঁকি সুরক্ষা</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              পুরো মূলধন কখনো এক জায়গায় ঝুঁকিতে ফেলা হয় না। একাধিক স্বাধীন কৌশলে মূলধন ভাগ করা থাকে, যাতে একটি অংশে চাপ এলেও পুরো ফান্ড নিরাপদ থাকে।
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl border border-slate-200/90 bg-[#FAFBFD] p-7 space-y-4">
            <div class="w-11 h-11 rounded-xl bg-sky-50 border border-sky-200/80 text-sky-600 flex items-center justify-center">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375" /></svg>
            </div>
            <h3 class="text-lg font-bold text-slate-900">মুনাফা আলাদা সংরক্ষণ</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              অর্জিত লাভ নিয়মিতভাবে মূল ট্রেডিং ঝুঁকি থেকে আলাদা সুরক্ষিত ভল্টে সরিয়ে রাখা হয় — ফলে আগের লাভ কখনো অপ্রত্যাশিত ঝুঁকির মুখে পড়ে না।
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
            <div class="text-xs font-bold uppercase tracking-wider text-emerald-600">০২ · সিস্টেম কীভাবে কাজ করে</div>
            <h2 class="text-3xl font-bold tracking-tight text-slate-900">৩ ধাপের সুশৃঙ্খল প্রক্রিয়া</h2>
          </div>
          <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-xs text-slate-500">সহজ কাঠামো</span>
        </div>

        <div class="relative grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="bento-card reveal-up rounded-2xl bg-white border border-slate-200/90 p-6 space-y-3">
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-mono text-[11px] font-bold">ধাপ ০১</span>
              <span class="text-xs text-slate-400">যাচাই</span>
            </div>
            <h3 class="text-base font-bold text-slate-900">মার্কেট ফিল্টারিং ও বিশ্লেষণ</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
              বাজারের অস্থিরতা ও প্রবণতা যাচাই করে অতিরিক্ত ঝুঁকিপূর্ণ সময়গুলো স্বয়ংক্রিয়ভাবে বাদ দেওয়া হয় এবং কেবল সঠিক সুযোগ বেছে নেওয়া হয়।
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl bg-white border border-slate-200/90 p-6 space-y-3">
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-mono text-[11px] font-bold">ধাপ ০২</span>
              <span class="text-xs text-slate-400">বণ্টন</span>
            </div>
            <h3 class="text-base font-bold text-slate-900">পরিকল্পিত মূলধন বণ্টন</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
              কেন্দ্রীয় ঝুঁকি সীমার ভেতরে থেকে প্রতিটি ট্রেডিং ও ইনভেস্টমেন্ট খাতে সুনির্দিষ্ট অনুপাতে মূলধন বরাদ্দ করা হয়, যাতে কোনো খাতেই অতিরিক্ত চাপ না পড়ে।
            </p>
          </div>

          <div class="bento-card reveal-up rounded-2xl bg-white border border-slate-200/90 p-6 space-y-3">
            <div class="flex items-center justify-between">
              <span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px] font-bold">ধাপ ০৩</span>
              <span class="text-xs text-slate-400">সুরক্ষা</span>
            </div>
            <h3 class="text-base font-bold text-slate-900">স্বয়ংক্রিয় নিয়ন্ত্রণ ও সংরক্ষণ</h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
              প্রতি মুহূর্তে বাজারের অবস্থা পর্যবেক্ষণ করে স্বয়ংক্রিয় নিরাপত্তা ব্যবস্থা ক্ষতির সীমা আটকে দেয় এবং অর্জিত মুনাফা আলাদা করে সংরক্ষণ করে।
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- Governance & Infrastructure -->
    <section id="governance" class="border-t border-slate-200/80 bg-white py-20">
      <div class="max-w-7xl mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bento-card reveal-up rounded-3xl border border-slate-200/90 bg-[#FAFBFD] p-8 space-y-5">
          <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">০৩ · ঝুঁকি নিয়ন্ত্রণ</div>
          <h3 class="text-2xl font-bold text-slate-900">আবেগহীন ও শৃঙ্খলাবদ্ধ ব্যবস্থাপনা</h3>
          <p class="text-sm text-slate-600 leading-relaxed">
            ট্রেডিংয়ে সবচেয়ে বড় ক্ষতি হয় মানুষের তাৎক্ষণিক আবেগ বা নিয়মের বাইরে যাওয়ার কারণে। লাইকোয়ান্টে প্রতিটি লেনদেন কঠোর প্রি-চেক, স্বয়ংক্রিয় ড্রডাউন সীমা এবং সুরক্ষা গার্ডের অধীনে পরিচালিত হয়।
          </p>
          <div class="grid grid-cols-2 gap-3 pt-2 text-xs">
            <div class="rounded-xl bg-white border border-slate-200/80 p-3.5">
              <div class="text-slate-400 text-[11px]">ঝুঁকি পর্যবেক্ষণ</div>
              <div class="text-slate-900 font-bold mt-1">রিয়েল-টাইম নিয়ন্ত্রিত</div>
            </div>
            <div class="rounded-xl bg-white border border-slate-200/80 p-3.5">
              <div class="text-slate-400 text-[11px]">সুরক্ষা ব্যবস্থা</div>
              <div class="text-emerald-700 font-bold mt-1">স্বয়ংক্রিয় হেজিং ও লক</div>
            </div>
          </div>
        </div>

        <div id="infrastructure" class="bento-card reveal-up rounded-3xl border border-slate-200/90 bg-slate-900 text-white p-8 space-y-5">
          <div class="text-xs font-bold uppercase tracking-wider text-indigo-300">০৪ · প্রাইভেট অবকাঠামো</div>
          <h3 class="text-2xl font-bold text-white">সম্পূর্ণ ব্যক্তিগত প্রোপ্রাইটারি সিস্টেম</h3>
          <p class="text-sm text-slate-300 leading-relaxed">
            লাইকোয়ান্ট (LyQuant) শুধুমাত্র নিজস্ব মূলধন পরিচালনার জন্য নির্মিত একটি প্রাইভেট ট্রেডিং সিস্টেম। এটি ডেডিকেটেড সার্ভারে পরিচালিত হয় এবং এর অভ্যন্তরীণ কৌশল, গাণিতিক প্যারামিটার ও অ্যালগরিদম সম্পূর্ণ গোপনীয় রাখা হয়।
          </p>
          <div class="pt-3 flex flex-wrap items-center justify-between gap-4 border-t border-slate-800">
            <div class="text-xs text-slate-400">
              ব্যবহার নীতি: <span class="text-white font-bold">শুধুমাত্র অনুমোদিত অপারেটর</span>
            </div>
            <span class="px-3 py-1.5 rounded-lg bg-slate-800 text-[11px] font-semibold text-slate-300">
              পাবলিক ইনভেস্টমেন্ট গ্রহণ করা হয় না
            </span>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="border-t border-slate-200/80 bg-[#FAFBFD] py-8">
    <div class="max-w-7xl mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
      <span>&copy; <?= date('Y') ?> লাইকোয়ান্ট (LyQuant) · প্রাইভেট কোয়ান্টিটেটিভ ক্যাপিটাল ইঞ্জিনিয়ারিং</span>
      <span class="font-mono">trade.ponno-stack.shop · Private Infrastructure</span>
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
      const regimes = ['স্থিতিশীল', 'অনুকূল বাজার', 'সুরক্ষিত', 'সক্রিয় বিশ্লেষণ'];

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

        ctx.strokeStyle = 'rgba(148, 163, 184, 0.14)';
        ctx.lineWidth = 1;
        for (let y = 36; y < h; y += 36) {
          ctx.beginPath();
          ctx.moveTo(0, y);
          ctx.lineTo(w, y);
          ctx.stroke();
        }

        const layers = [
          { amp: 24, freq: 0.016, color: 'rgba(99, 102, 241, 0.85)', fill: 'rgba(99, 102, 241, 0.08)', width: 2.2 },
          { amp: 16, freq: 0.024, color: 'rgba(16, 185, 129, 0.8)', fill: 'rgba(16, 185, 129, 0.06)', width: 1.8 },
          { amp: 11, freq: 0.034, color: 'rgba(14, 165, 233, 0.55)', fill: null, width: 1.4 },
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
