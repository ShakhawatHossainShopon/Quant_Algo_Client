<?php declare(strict_types=1); ?>
<div id="tab-hedge-manual" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'hedge-manual' ? '' : ' hidden') ?>">

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Hedge Trading — সম্পূর্ণ বাংলা ম্যানুয়াল</h2>
          <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold text-indigo-700">Magic #840001</span>
          <span class="px-2 py-0.5 rounded bg-rose-50 border border-rose-200 font-mono text-[10px] font-bold text-rose-700">No GOLD / XAU</span>
        </div>
        <p class="text-xs text-slate-600 mt-1">হেজ ট্রেডিং দিয়ে কীভাবে মার্কেট কোন দিকে যাবে তা অনুমান না করেই নিয়মিত প্রফিট করা যায় — সহজ বাংলা গাইড।</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="button" onclick="window.__quantShell && window.__quantShell.switchToTab('hedge-home')" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Hedge Home &rarr;</button>
        <button type="button" onclick="window.__quantShell && window.__quantShell.switchToTab('hedge-strategies')" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700">Strategies &rarr;</button>
      </div>
    </div>
  </section>

  <section class="bg-white rounded-xl border border-indigo-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-indigo-100 bg-indigo-50/60">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">১. হেজ ফান্ডের ৪টি প্রফিট স্ট্র্যাটেজি কীভাবে কাজ করে?</h3>
    </div>
    <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3 text-xs text-slate-700">
      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1">
        <div class="font-extrabold text-slate-900">১) Stat-Arb Pair (Z-Score স্প্রেড প্রফিট)</div>
        <p>দুটি ঘনিষ্ঠভাবে সম্পর্কিত পেয়ার (যেমন <code>US500</code> ও <code>USTEC</code>, বা <code>EURJPY</code> ও <code>GBPJPY</code>) একসাথে বিপরীত দিকে নেওয়া হয়। যখন দুটির দামের ব্যবধান (<code>|Z-Score| &gt;= 2.0</code>) অস্বাভাবিক বেড়ে যায়, তখন দামিটা <code>SELL</code> আর সস্তাটা <code>BUY</code> করা হয়। ব্যবধান কমে <code>Z = 0.0</code>-তে ফিরলেই মার্কেট উপরে যাক বা নিচে যাক — <strong>দুই পায়ের নেট প্রফিট লক হয়!</strong></p>
      </div>
      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1">
        <div class="font-extrabold text-slate-900">২) Positive-Carry Hedge (সোয়াপ ইয়েল্ড প্রফিট)</div>
        <p>এমন দুটি উচ্চ-কোরিলেটেড পেয়ার (<code>r &gt;= 0.70</code>) খুঁজে বের করে যাদের একদিকে <code>BUY</code> ও অন্যদিকে <code>SELL</code> রাখলে দিকের ঝুঁকি কাটাকাটি হয়ে যায়, কিন্তু প্রতিদিন ব্রোকারের <strong>Overnight Swap থেকে পজিটিভ আয় ($)</strong> জমা হয়।</p>
      </div>
      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1">
        <div class="font-extrabold text-slate-900">৩) Volatility Range Hedge</div>
        <p>সাইডওয়েজ রেঞ্জে থাকা অ্যাসেটে মূল লেগ এবং ATR-ভিত্তিক কাউন্টার-হেজ জোন তৈরি করে রেঞ্জ বাউন্ডে প্রফিট তোলা ও রিট্রেসে হেজ লেগ থেকে প্রফিট বের করা হয়।</p>
      </div>
      <div class="rounded-xl border border-slate-200 p-3.5 space-y-1">
        <div class="font-extrabold text-slate-900">৪) Tail-Risk Shield (ক্র্যাশ সুরক্ষা ও প্রফিট)</div>
        <p>মার্কেটে হঠাৎ অস্থিরতা (<code>Vol Expansion Ratio</code>) বেড়ে গেলে আপনার পুরো পোর্টফোলিওর বিপরীতে ইনভার্স-বিটা প্রোটেক্টিভ শিল্ড হিসাব করে দেয়, যেন ক্র্যাশের সময়ও প্রফিট হয়।</p>
      </div>
    </div>
  </section>

  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">২. ধাপে ধাপে ব্যবহার নির্দেশিকা</h3>
    </div>
    <div class="p-4 space-y-2 text-xs text-slate-700">
      <p><strong>ধাপ ১ (বাজেট):</strong> <code>Capital Allocation</code> পেজে গিয়ে <strong>Hedge Budget</strong> সেট করুন।</p>
      <p><strong>ধাপ ২ (স্ক্যান ও সিমুলেট):</strong> <code>Hedge Strategies</code> পেজে গিয়ে <strong>Scan All 4 Strategies</strong> চাপুন, Z-Score চার্ট ও <code>1W–1Y</code> সিমুলেশন দেখুন।</p>
      <p><strong>ধাপ ৩ (ইউনিট ও ট্রেড):</strong> <code>Hedge Home</code>-এ আপনার বাজেটের ভেতর একাধিক <strong>Hedge Unit</strong> তৈরি করুন এবং <strong>Guided Hedge Pair Entry</strong> দিয়ে দুই লেগ একসাথে ওপেন করুন।</p>
      <p><strong>ধাপ ৪ (ওয়াচার ও অ্যানালিটিক্স):</strong> <code>Z → 0</code> হলে Watcher আপনাকে জানাবে — তখন <strong>Close Pair</strong> চাপুন এবং <code>Hedge Analytics</code>-এ আপনার Market-Neutral Equity Curve দেখুন।</p>
    </div>
  </section>

</div>
