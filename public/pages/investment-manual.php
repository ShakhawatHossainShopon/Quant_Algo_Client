<?php declare(strict_types=1); ?>
<div id="tab-investment-manual" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-manual' ? '' : ' hidden') ?>">

  <!-- Header & Quick Intro -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Portfolio Investment — সম্পূর্ণ বাংলা ম্যানুয়াল (Phase 1)</h2>
          <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold uppercase text-indigo-700">Human-in-the-Loop</span>
          <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">Magic #830001</span>
        </div>
        <p class="text-xs text-slate-600 mt-1">
          কোন পেজের কোন টাইটেল, কোন সেকশন এবং কোন বাটন কী কাজ করে — সবকিছু ধাপে ধাপে সহজ বাংলায় নিচে দেওয়া হলো।
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button type="button" onclick="window.__quantShell && window.__quantShell.switchToTab('investment-home')" class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-semibold text-indigo-700 transition">1. Investment Home &rarr;</button>
        <button type="button" onclick="window.__quantShell && window.__quantShell.switchToTab('investment-analysis-long')" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">2. Analysis &amp; Sim &rarr;</button>
        <button type="button" onclick="window.__quantShell && window.__quantShell.switchToTab('investment-long-term')" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">3. Long-Term Portfolio &rarr;</button>
      </div>
    </div>

    <!-- Core Rule Box -->
    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 text-xs text-slate-700 space-y-1.5">
      <div class="font-extrabold text-amber-900">সবচেয়ে গুরুত্বপূর্ণ ৩টি নিয়ম (শুরু করার আগে জেনে নিন):</div>
      <ul class="list-disc pl-5 space-y-1">
        <li><strong>কোনো অটো ট্রেডিং নেই (No Auto-Trading):</strong> এই সিস্টেম নিজে থেকে আপনার কোনো ট্রেড ওপেন, ক্লোজ বা রিব্যালেন্স করবে না। Quant + ML আপনাকে শুধু বিশ্লেষণ, স্কোর, সিমুলেশন এবং সতর্কতা (Alert) দেখাবে — <strong>প্রতিটি চূড়ান্ত সিদ্ধান্ত আপনি নিজে নেবেন।</strong></li>
        <li><strong>বাজেটের মূল উৎস Capital Allocation:</strong> Investment-এর মোট বাজেট সেট করতে হয় <code>Capital &rarr; Capital Allocation</code> পেজ থেকে। Investment পেজের ভেতরে বাজেট শুধু দেখা যায় (Read-Only)।</li>
        <li><strong>সব ৩টি Tier এখন লাইভ (Information Automation):</strong> <strong>Long-Term (50% · MN1/W1)</strong>, <strong>Mid-Term (30% · W1/D1)</strong> এবং <strong>Short-Term (20% · D1/H4)</strong> — সবগুলোর Quant+ML স্ক্যান ও ব্রিফিং VPS-এ স্বয়ংক্রিয়ভাবে আপডেট হয়, তবে ট্রেড শুধু আপনার ক্লিকেই ওপেন হয়।</li>
        <li><strong>GOLD (XAUUSD / XAU) সম্পূর্ণ নিষিদ্ধ:</strong> ইনভেস্টমেন্ট এবং হেজিং — কোনোটিতেই GOLD ব্যবহার করা যাবে না (সিস্টেম থেকে সম্পূর্ণ রিমুভ করা হয়েছে)।</li>
        <li><strong>Investment Analytics (/investment-analytics):</strong> ৩টি Tier ও সব বাস্কেটের সম্মিলিত ROI, Utilization, Swap ও Hedge Recovery এক পেজে দেখা যায়।</li>
      </ul>
    </div>
  </section>

  <!-- Quick 5-Step Workflow -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">শুরু থেকে শেষ পর্যন্ত কাজের ধাপ (Step-by-Step Workflow)</h3>
      <p class="text-[11px] text-slate-500 mt-0.5">আপনি নতুন হলে ঠিক এই ৫টি ধাপ অনুসরণ করুন</p>
    </div>
    <div class="p-4 grid grid-cols-1 md:grid-cols-5 gap-3 text-xs">
      <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-1">
        <span class="inline-block px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-bold">ধাপ ১</span>
        <div class="font-extrabold text-slate-900">বাজেট ঠিক করা</div>
        <p class="text-slate-600"><code>Capital Allocation</code> পেজে গিয়ে <strong>Investment Budget</strong> (যেমন $500 বা $1000) সেট করে সেভ করুন।</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-1">
        <span class="inline-block px-2 py-0.5 rounded bg-indigo-600 text-white font-mono text-[10px] font-bold">ধাপ ২</span>
        <div class="font-extrabold text-slate-900">Home সেটআপ</div>
        <p class="text-slate-600"><code>Investment Home</code>-এ গিয়ে Tier ভাগ (যেমন ৫০% Long-Term) সেভ করুন এবং <strong>Sync 18 Core</strong> দিয়ে অ্যাসেট লিস্ট আনুন।</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-1">
        <span class="inline-block px-2 py-0.5 rounded bg-indigo-600 text-white font-mono text-[10px] font-bold">ধাপ ৩</span>
        <div class="font-extrabold text-slate-900">Quant + ML স্ক্যান</div>
        <p class="text-slate-600"><code>Long-Term Analysis &amp; Sim</code> পেজে গিয়ে <strong>Run Quant + ML Scan</strong> ক্লিক করে সেরা ৫টি অ্যাসেট দেখুন।</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-1">
        <span class="inline-block px-2 py-0.5 rounded bg-indigo-600 text-white font-mono text-[10px] font-bold">ধাপ ৪</span>
        <div class="font-extrabold text-slate-900">সিমুলেশন ও বাস্কেট</div>
        <p class="text-slate-600"><strong>Simulate</strong> দিয়ে ১ বছর/৫ বছরের ঝুঁকি দেখে <strong>Save to Long-Term Basket</strong>-এ ক্লিক করুন।</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 space-y-1">
        <span class="inline-block px-2 py-0.5 rounded bg-emerald-600 text-white font-mono text-[10px] font-bold">ধাপ ৫</span>
        <div class="font-extrabold text-slate-900">ট্রেড ওপেন ও পর্যবেক্ষণ</div>
        <p class="text-slate-600"><code>Long-Term Portfolio</code>-তে গিয়ে নিজের পছন্দমতো ট্রেড ওপেন করুন এবং Watcher অ্যালার্ট ফলো করুন।</p>
      </div>
    </div>
  </section>

  <!-- PAGE 1: INVESTMENT HOME -->
  <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-indigo-100 bg-indigo-50/60">
      <div>
        <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-indigo-700">Page 1 · /investment-home</span>
        <h3 class="text-sm font-extrabold text-slate-900">১. Investment Home — মূল ড্যাশবোর্ড, বাজেট ও অ্যাসেট লিস্ট</h3>
      </div>
      <button type="button" onclick="window.__quantShell && window.__quantShell.switchToTab('investment-home')" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-semibold">পেজে যান &rarr;</button>
    </div>

    <div class="p-4 space-y-3 text-xs text-slate-700">
      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ১.১: Investment Home ও Budget Progress Bar (সবার উপরের কার্ড)</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>বাজেট প্রগ্রেস বার:</strong> <code>$Allocated / $Investment Budget</code> — আপনার মোট Investment বাজেটের কত ডলার এখন বাস্কেটগুলোতে ব্যবহার হচ্ছে এবং কত ডলার বাকি (<code>Remaining</code>) আছে তা দেখায়।</li>
          <li><strong>Refresh বাটন:</strong> MT5 এবং VPS থেকে সর্বশেষ লাইভ তথ্য রিফ্রেশ করে আনে।</li>
          <li><strong>Manage Budget in Capital &rarr;:</strong> ক্লিক করলে সরাসরি <code>Capital Allocation</code> পেজে নিয়ে যায়, যেখান থেকে আপনি মোট Investment বাজেট বাড়াতে বা কমাতে পারবেন।</li>
        </ul>
      </div>

      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ১.২: Investment Tier Distribution (বাজেট ভাগ ও Donut চার্ট)</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>বাম পাশের Donut চার্ট:</strong> আপনার বাজেট কীভাবে ৩টি টাইমফ্রেমে ভাগ হয়েছে তা রঙিন গোল চার্টে দেখায়।</li>
          <li><strong>Long-Term (MN1/W1) [ACTIVE]:</strong> ডিফল্ট <strong>50%</strong>। বর্তমানে শুধু এই অংশটিই লাইভ ট্রেড ও অ্যানালাইসিসের জন্য সক্রিয়।</li>
          <li><strong>Medium-Range [Phase 2] ও Short-Term [Phase 3]:</strong> ডিফল্ট যথাক্রমে <strong>30%</strong> এবং <strong>20%</strong>। এগুলো ভবিষ্যতে চালু হবে, তবে চাইলে এখনই শতাংশ (%) বদলাতে পারবেন।</li>
          <li><strong>শর্ত ও Save Tier Split:</strong> ৩টি ঘরের যোগফল অবশ্যই <strong>100%</strong> হতে হবে (<code>Total: 100%</code> সবুজ দেখাবে), তারপর <strong>Save Tier Split</strong> বাটনে ক্লিক করে সেভ করবেন।</li>
        </ul>
      </div>

      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ১.৩: Manual Asset List (অ্যাসেট তালিকা)</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>কাজ:</strong> পোর্টফোলিওতে আপনি কোন কোন পেয়ার বা অ্যাসেট নিয়ে কাজ করতে চান, তার তালিকা। <strong>এই তালিকার বাইরের কোনো অ্যাসেট পোর্টফোলিওতে ব্যবহার করা যাবে না।</strong></li>
          <li><strong>Sync 18 Core বাটন:</strong> এক ক্লিকেই ১৮টি বাছাইকৃত মূল অ্যাসেট (<code>AUDJPY, AUDNZD, CADJPY, EURAUD, EURJPY, EURNZD, GBPAUD, GBPJPY, GBPNZD, GBPUSD, USDJPY, BTCUSDT, ETHUSD, XAUUSD, US30, USTEC, US500, USOIL</code>) যোগ করে দেয় (ব্রোকারের সাফিক্স যেমন <code>m</code> অটো মিলিয়ে নেয়)।</li>
          <li><strong>+ Add Asset:</strong> নিজের পছন্দমতো নতুন সিম্বল লিখে লিস্টে যোগ করা যায়, অথবা ডিলিট বাটন দিয়ে বাদ দেওয়া যায়।</li>
        </ul>
      </div>

      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ১.৪: D1 Correlation Heatmap (কোরিলেশন হিটম্যাপ)</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>কাজ:</strong> ডেইলি (D1) রিটার্নের ওপর ভিত্তি করে কোন দুটি অ্যাসেট একই দিকে চলে এবং কোন দুটি বিপরীত দিকে চলে তা একটি রঙিন গ্রিডে দেখায়।</li>
          <li><strong>কেন দরকার:</strong> যদি দুটি অ্যাসেটের Correlation <code>&gt; 0.75</code> হয়, তার মানে দুটি একসাথে নিলে আপনার ঝুঁকি দ্বিগুণ হয়ে যাবে। হিটম্যাপ দেখে আপনি ভিন্ন ভিন্ন ক্যাটাগরির অ্যাসেট বেছে নিতে পারবেন।</li>
          <li><strong>Refresh Matrix বাটন:</strong> MT5 থেকে নতুন D1 ডেটা এনে হিটম্যাপ আপডেট করে।</li>
        </ul>
      </div>
    </div>
  </section>

  <!-- PAGE 2: LONG-TERM ANALYSIS & SIMULATOR -->
  <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-indigo-100 bg-indigo-50/60">
      <div>
        <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-indigo-700">Page 2 · /investment-analysis-long</span>
        <h3 class="text-sm font-extrabold text-slate-900">২. Long-Term Analysis &amp; Simulator — AI/ML বিশ্লেষণ ও ভবিষ্যৎ সিমুলেটর</h3>
      </div>
      <button type="button" onclick="window.__quantShell && window.__quantShell.switchToTab('investment-analysis-long')" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-semibold">পেজে যান &rarr;</button>
    </div>

    <div class="p-4 space-y-3 text-xs text-slate-700">
      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ২.১: Run Quant + ML Scan (উপরের বাটন)</div>
        <p>এই বাটনে ক্লিক করলে আপনার <code>Manual Asset List</code>-এর প্রতিটি অ্যাসেটের মাসিক (MN1), সাপ্তাহিক (W1) এবং দৈনিক (D1) ডেটা স্ক্যান করে Quant ফ্যাক্টর এবং Machine Learning মডেল রান হয়।</p>
      </div>

      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ২.২: Per-Asset Quant + ML Intelligence Grid (প্রতিটি অ্যাসেটের কার্ড)</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>Score (০ থেকে ১০০):</strong> যত বেশি স্কোর (সাধারণত ৬০+), অ্যাসেটটি লং-টার্ম বিনিয়োগের জন্য তত ভালো।</li>
          <li><strong>Quant ফ্যাক্টর:</strong> Macro Trend (<code>EMA50 vs EMA200</code> ও MN1/W1 ডিরেকশন), ৬০ দিনের Momentum, Pullback জোন (ATR দূরত্ব), এবং <strong>Overnight Swap/Carry</strong> (রাতে পজিশন ধরে রাখলে সোয়াপ লাভ নাকি খরচ হবে)।</li>
          <li><strong>ML Information (শুধু তথ্যের জন্য):</strong>
            <ul class="list-circle pl-5 mt-0.5 space-y-0.5">
              <li><code>Trending % vs Choppy %</code> — মার্কেট এখন ট্রেন্ডে আছে নাকি সাইডওয়েজ আটকে আছে তার সম্ভাবনা।</li>
              <li><code>Tail / Drawdown Risk</code> — হঠাৎ বড় ড্রডাউন হওয়ার ঝুঁকি কতটুকু।</li>
            </ul>
          </li>
          <li><strong>কারণ (Reason):</strong> প্রতিটি কার্ডে লেখা থাকে কেন অ্যাসেটটি সাজেশনে নেওয়া হয়েছে (Picked) বা বাদ দেওয়া হয়েছে (Skipped)।</li>
        </ul>
      </div>

      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ২.৩: Interactive Top-5 Basket Builder (সেরা ৫টি অ্যাসেটের বাস্কেট তৈরি)</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>Load Top-5 Suggestion বাটন:</strong> Quant + ML অনুযায়ী সবচেয়ে ভালো ও বৈচিত্র্যময় (Diversified) সর্বোচ্চ <strong>৫টি অ্যাসেট</strong> অটো লোড করে দেয় (একই ক্লাস্টার থেকে সবগুলো নেয় না)।</li>
          <li><strong>20% Dry Powder (নগদ রিজার্ভ):</strong> মোট বাস্কেট বাজেটের ২০% সবসময় হাতে নগদ রিজার্ভ হিসেবে রাখে, যাতে মার্কেট ডিপ দিলে বা অ্যাডজাস্ট করতে চাইলে ব্যালেন্স থাকে। বাকি ৮০% ইনভেস্ট হয় (একটি অ্যাসেটে সর্বোচ্চ ৩৫% ওয়েট)।</li>
          <li><strong>কাস্টম ওয়েট ও Donut চার্ট:</strong> আপনি চাইলে শতাংশ (%) হাত দিয়ে পরিবর্তন করতে পারেন, পাশে Donut চার্ট সাথে সাথে আপডেট হবে।</li>
          <li><strong>Save to Long-Term Basket বাটন:</strong> আপনার পছন্দমতো নাম ও বাজেট দিয়ে এই সাজেশনটি সরাসরি <code>Long-Term Portfolio</code> পেজে নতুন বাস্কেট হিসেবে সেভ করে দেয়।</li>
        </ul>
      </div>

      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ২.৪: Multi-Horizon Portfolio Simulator (ভবিষ্যৎ ফলাফল পরীক্ষা)</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>টাইম হরাইজন বাটন (<code>1M</code>, <code>3M</code>, <code>1Y</code>, <code>2Y</code>, <code>5Y</code>):</strong> ১ মাস থেকে ৫ বছর পর্যন্ত সময়ে এই বাস্কেটটি কেমন পারফর্ম করতে পারে তা গ্রাফে দেখায়।</li>
          <li><strong>Capital ($) ও Simulate বাটন:</strong> কত ডলার দিয়ে টেস্ট করতে চান (যেমন <code>1000</code>) লিখে <strong>Simulate</strong> চাপলে LightweightCharts-এ ইকুইটি কার্ভ ও নিচে ৫টি কেসের কার্ড আসে:
            <ol class="list-decimal pl-5 mt-1 space-y-0.5">
              <li><strong>Base:</strong> স্বাভাবিক মার্কেট অবস্থায় সম্ভাব্য ফলাফল।</li>
              <li><strong>Bull:</strong> মার্কেট শক্তিশালী ট্রেন্ডে থাকলে কেমন লাভ হতে পারে।</li>
              <li><strong>Crash Blip (-15% / -25%):</strong> হঠাৎ মার্কেট ১৫% বা ২৫% ক্র্যাশ করলে পোর্টফোলিও কতটুকু ড্রডাউন খাবে এবং কীভাবে রিকভার করবে।</li>
              <li><strong>Choppy Sideways:</strong> মার্কেট সাইডওয়েজ থাকলে ওভারনাইট Swap খরচের পর নেট কী অবস্থা হবে।</li>
              <li><strong>What-If Compare:</strong> ওয়েট বা অ্যাসেট বদলালে তুলনামূলক কী পার্থক্য হয়।</li>
            </ol>
          </li>
          <li><strong>P10 / P50 / P90 ও Swap Cost:</strong> প্রতিটি কার্ডে খারাপ অবস্থা (P10), মাঝামাঝি বা গড় অবস্থা (P50), ভালো অবস্থা (P90), সর্বোচ্চ ড্রডাউন এবং আনুমানিক মোট Swap খরচ দেখায়।</li>
        </ul>
      </div>
    </div>
  </section>

  <!-- PAGE 3: LONG-TERM PORTFOLIO -->
  <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-indigo-100 bg-indigo-50/60">
      <div>
        <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-indigo-700">Page 3 · /investment-long-term</span>
        <h3 class="text-sm font-extrabold text-slate-900">৩. Long-Term Portfolio — বাস্কেট, লাইভ ট্রেড, হেজ বাকেট ও AI Watcher</h3>
      </div>
      <button type="button" onclick="window.__quantShell && window.__quantShell.switchToTab('investment-long-term')" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-semibold">পেজে যান &rarr;</button>
    </div>

    <div class="p-4 space-y-3 text-xs text-slate-700">
      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ৩.১: Header, Magic #830001 ও Long-Term Budget Bar</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>Magic #830001:</strong> আপনার Algo এবং Manual ট্রেডের থেকে সম্পূর্ণ আলাদা একটি Magic Number, যেন একটির হিসাব আরেকটির সাথে না মেশে।</li>
          <li><strong>Long-Term Allocated Bar:</strong> শুধু Long-Term Tier-এর বাজেটের মধ্যে কত ডলার বাস্কেটগুলোতে বরাদ্দ হয়েছে তা দেখায়।</li>
          <li><strong>Refresh Watcher:</strong> বর্তমান সব ওপেন পজিশন এবং হেজ পজিশন স্ক্যান করে নতুন পরামর্শ (Alert) বের করে।</li>
        </ul>
      </div>

      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ৩.২: Long-Term Baskets (একাধিক বাস্কেট ম্যানেজার)</div>
        <p>আপনি চাইলে একাধিক Long-Term বাস্কেট বানাতে পারবেন (যেমন: <em>Core Macro</em>, <em>Gold &amp; Crypto</em>)। নাম ও বাজেট ($) লিখে <strong>+ Create Basket</strong> চাপলে নতুন বাস্কেট তৈরি হয়। স্ট্রিপ থেকে যেকোনো বাস্কেটে ক্লিক করে সেটির ভেতরের স্লট দেখতে বা ডিলিট করতে পারবেন।</p>
      </div>

      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ৩.৩: Active Basket Slots (0 / 5) ও Guided Slot Entry</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>সর্বোচ্চ ৫টি স্লট:</strong> একটি বাস্কেটে একসাথে সর্বোচ্চ ৫টি অ্যাক্টিভ পজিশন রাখা যায়, যাতে ফোকাস ও ঝুঁকি নিয়ন্ত্রণে থাকে।</li>
          <li><strong>Guided Slot Entry (ডান পাশের ফর্ম):</strong> এখান থেকে <code>Asset</code> (শুধু আপনার Active List থেকে), <code>Direction (BUY/SELL)</code>, <code>Volume (Lot)</code>, <code>Allocated ($)</code> এবং <code>Target Wt %</code> দিয়ে <strong>Open Guided Position</strong> চাপলে MT5-এ ট্রেডটি ওপেন হবে।</li>
          <li><strong>প্রতিটি স্লটের অ্যাকশন বাটন:</strong>
            <ul class="list-circle pl-5 mt-0.5 space-y-0.5">
              <li><code>Add</code> — পজিশনটির ভলিউম একটু বাড়ানো।</li>
              <li><code>Trim</code> — প্রফিট বা ঝুঁকি কমাতে আংশিক ক্লোজ করা।</li>
              <li><code>Hedge Lock</code> — যদি কোনো ট্রেড বিপরীতে যায় কিন্তু আপনি এখনই লস বুক করতে না চান, তাহলে এটি চাপলে সমান বিপরীত ট্রেড ওপেন হয়ে পজিশনটি লক হয়ে যাবে।</li>
              <li><code>Close</code> — পজিশনটি পুরোপুরি ক্লোজ করা।</li>
            </ul>
          </li>
        </ul>
      </div>

      <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-3.5 space-y-1.5">
        <div class="font-extrabold text-amber-900">সেকশন ৩.৪: Hedged / Locked Positions Bucket (লক করা পজিশনের আলাদা বাকেট)</div>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>Outside 5 Active Slots · 0 Net Exposure:</strong> কোনো পজিশনকে <strong>Hedge Lock</strong> করলে সেটি অটো ডিলিট হয় না, বরং ৫টি অ্যাক্টিভ স্লট থেকে বের হয়ে নিচের এই আলাদা <strong>Hedge Bucket</strong>-এ চলে আসে। ফলে আপনার মূল বাস্কেটে একটি নতুন স্লট খালি হয়ে যায় নতুন ভালো অ্যাসেট নেওয়ার জন্য!</li>
          <li><strong>Recovery Progress Bar (Active Profit vs Locked Hedge Loss):</strong> আপনার অ্যাক্টিভ বাস্কেটের প্রফিট লক করা হেজের লসের কত % কভার করেছে তা এখানে লাইভ দেখায়।</li>
          <li><strong>বাটন:</strong> মার্কেট পক্ষে ফিরলে <strong>Unlock</strong> করে হেজ খুলতে পারেন, অথবা অ্যাক্টিভ প্রফিট দিয়ে লস কভার হয়ে গেলে <strong>Offset &amp; Close</strong> করে লস রিকভার করে একসাথে ক্লোজ করতে পারেন।</li>
        </ul>
      </div>

      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">
        <div class="font-extrabold text-slate-900">সেকশন ৩.৫: Continuous AI / ML Portfolio Watcher (সার্বক্ষণিক পরামর্শদাতা)</div>
        <p>এটি ব্যাকগ্রাউন্ডে আপনার বাস্কেটগুলো পর্যবেক্ষণ করে ৪ ধরনের সতর্কতা (Alert) দেয় — কিন্তু নিজে কিছু পরিবর্তন করে না:</p>
        <ul class="list-disc pl-5 space-y-1">
          <li><strong>DRIFT_ALERT:</strong> কোনো অ্যাসেটের ওয়েট টার্গেট থেকে <code>±5%</code> বা বেশি সরে গেলে জানায় (আপনি Trim, Rebalance বা Hold করতে পারেন)।</li>
          <li><strong>WEAKNESS_REPLACE:</strong> কোনো ধরে রাখা অ্যাসেটের Quant স্কোর কমে গেলে বা ML Tail-Risk বেড়ে গেলে সতর্ক করে এবং Asset List থেকে বিকল্প সেরা অ্যাসেট সাজেস্ট করে।</li>
          <li><strong>CORRELATION_SPIKE:</strong> বাস্কেটের দুটি অ্যাসেটের কোরিলেশন <code>&gt; 0.75</code> হয়ে গেলে ঝুঁকির সতর্কতা দেয়।</li>
          <li><strong>HEDGE_GUIDANCE:</strong> হেজ বাকেটে থাকা কোনো লক করা পজিশন আনলক করার উপযুক্ত হলে বা Active Profit দিয়ে Offset &amp; Close করার সময় হলে সাথে সাথে জানায়।</li>
        </ul>
      </div>
    </div>
  </section>

</div>
