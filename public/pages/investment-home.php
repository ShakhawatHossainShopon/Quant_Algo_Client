<?php declare(strict_types=1); ?>
<div id="tab-investment-home" class="space-y-4 max-w-full overflow-x-hidden<?= ($activeTab === 'investment-home' ? '' : ' hidden') ?>">

  <!-- Investment Budget Progress Bar (Synced from Capital Allocation, Read-Only Limit) -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">Investment Home</h2>
          <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-[10px] font-bold uppercase text-indigo-700">Human-in-the-Loop</span>
          <span id="inv-last-updated" class="text-[11px] font-mono text-slate-500">Syncing…</span>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Long-Term (3M+ / Open-Ended Carry) · Mid-Term (1M–3M) · Short-Term (1W–1M) · GOLD/XAU Excluded</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" data-inv-refresh class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Refresh</button>
        <button type="button" data-go-capital class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 hover:underline">Manage Budget in Capital &rarr;</button>
      </div>
    </div>

    <div class="mt-4 pt-3.5 border-t border-slate-100">
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
        <span id="inv-budget-summary" class="font-semibold text-slate-700">$0.00 Allocated / $0.00 Investment Budget</span>
        <strong id="inv-budget-remaining" class="text-indigo-700">$0.00 Remaining</strong>
      </div>
      <div class="mt-2 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
        <div id="inv-budget-bar" class="h-full rounded-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
      </div>
    </div>
  </section>

  <!-- Tier Distribution (50% Long-Term / 30% Mid-Term / 20% Short-Term) + Visual Donut -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Investment Tier Distribution</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Split your Investment Budget across the 3 horizons (must total 100%)</p>
      </div>
      <span id="inv-tier-total-pill" class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 font-mono text-[10px] font-bold text-emerald-700">Total: 100%</span>
    </div>

    <form id="form-inv-tier-split" class="p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
      <div class="lg:col-span-4 flex flex-col items-center justify-center p-2">
        <div id="inv-tier-donut" class="w-40 h-40"></div>
      </div>

      <div class="lg:col-span-8 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="rounded-xl border border-indigo-200/80 bg-indigo-50/35 p-3 space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-extrabold text-slate-900">Long-Term (3M+ Carry)</span>
              <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[9px] font-bold">ACTIVE</span>
            </div>
            <div class="flex items-center gap-1.5">
              <input id="inv-tier-lt" type="number" step="1" min="0" max="100" value="50" class="w-20 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
              <span class="text-xs font-mono font-bold text-slate-500">%</span>
            </div>
            <div id="inv-tier-lt-usd" class="text-[11px] font-mono text-indigo-700 font-semibold">$0.00</div>
          </div>

          <div class="rounded-xl border border-slate-200/90 bg-slate-50/60 p-3 space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-extrabold text-slate-700">Mid-Term (1M–3M)</span>
              <span class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[9px] font-bold">ACTIVE</span>
            </div>
            <div class="flex items-center gap-1.5">
              <input id="inv-tier-mr" type="number" step="1" min="0" max="100" value="30" class="w-20 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
              <span class="text-xs font-mono font-bold text-slate-500">%</span>
            </div>
            <div id="inv-tier-mr-usd" class="text-[11px] font-mono text-slate-600">$0.00</div>
          </div>

          <div class="rounded-xl border border-slate-200/90 bg-slate-50/60 p-3 space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-extrabold text-slate-700">Short-Term (1W–1M)</span>
              <span class="px-1.5 py-0.5 rounded bg-amber-600 text-white text-[9px] font-bold">ACTIVE</span>
            </div>
            <div class="flex items-center gap-1.5">
              <input id="inv-tier-st" type="number" step="1" min="0" max="100" value="20" class="w-20 px-2 py-1 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold text-slate-900" />
              <span class="text-xs font-mono font-bold text-slate-500">%</span>
            </div>
            <div id="inv-tier-st-usd" class="text-[11px] font-mono text-slate-600">$0.00</div>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
          <div class="flex items-center gap-2">
            <button type="button" data-inv-go-lt class="px-3 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-semibold text-indigo-700 transition">Open Long-Term Portfolio &rarr;</button>
            <button type="button" data-inv-go-sim class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Analysis &amp; Simulator &rarr;</button>
          </div>
          <button type="submit" id="btn-inv-save-split" class="px-4 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">Save Tier Split</button>
        </div>
      </div>
    </form>
  </section>

  <!-- Portfolio Review Routine & Check-In Tracker (Synced Server-Side) -->
  <section class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
      <div>
        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Portfolio Review Routine &amp; Check-In Tracker</h3>
        <p class="text-[11px] text-slate-500 mt-0.5">Follow your disciplined check-in schedule — click <strong>Check In</strong> after reviewing a tier to reset its cycle counter</p>
      </div>
      <span id="inv-review-overall-pill" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] font-bold text-slate-600">Syncing…</span>
    </div>

    <div class="p-4 grid grid-cols-1 md:grid-cols-3 gap-3">
      <!-- Long-Term Routine (Every 30 Days) -->
      <div class="rounded-xl border border-indigo-200/80 bg-indigo-50/25 p-3.5 flex flex-col justify-between gap-3">
        <div class="space-y-2">
          <div class="flex items-center justify-between gap-2">
            <div>
              <div class="text-xs font-extrabold text-slate-900">Long-Term (3M+)</div>
              <div class="text-[10px] font-mono font-bold text-indigo-700">Every 30 Days · Monthly</div>
            </div>
            <span id="inv-rev-badge-long_term" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[9px] font-bold uppercase text-slate-600">Not Checked</span>
          </div>
          <p class="text-[11px] leading-relaxed text-slate-600 bg-white/80 border border-indigo-100 rounded-lg px-2.5 py-2">
            মাসে ১ বার রিভিউ করুন — রোজ হাত দেবেন না, ধৈর্য ধরে কম্পাউন্ড হতে দিন। বড় প্রফিটে (+15–20%) <strong>Trim 50%</strong> এবং হেজ হিট করলে Dry Powder দিয়ে রিকভারি প্ল্যান করুন।
          </p>
          <div class="rounded-lg bg-white border border-slate-200/80 p-2.5 space-y-1 text-[11px] font-mono">
            <div class="flex items-center justify-between gap-2">
              <span class="text-slate-500">Checked Ago:</span>
              <strong id="inv-rev-elapsed-long_term" class="text-slate-900">—</strong>
            </div>
            <div class="flex items-center justify-between gap-2">
              <span class="text-slate-500">Next Review:</span>
              <strong id="inv-rev-next-long_term" class="text-indigo-700">—</strong>
            </div>
            <div class="flex items-center justify-between gap-2 text-[10px] text-slate-500 pt-0.5 border-t border-slate-100">
              <span id="inv-rev-date-long_term">Last: Never</span>
              <span id="inv-rev-count-long_term" class="font-bold text-slate-600">#0</span>
            </div>
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="inv-rev-bar-long_term" class="h-full rounded-full bg-indigo-600 transition-all duration-300" style="width:0%"></div>
          </div>
        </div>
        <div class="flex items-center gap-2 pt-0.5">
          <button type="button" data-inv-checkin="long_term" class="flex-1 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition shadow-xs">&#10003; Check In</button>
          <button type="button" data-inv-go-tab="investment-long-term" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Open &rarr;</button>
        </div>
      </div>

      <!-- Mid-Term Routine (Every 15 Days) -->
      <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/25 p-3.5 flex flex-col justify-between gap-3">
        <div class="space-y-2">
          <div class="flex items-center justify-between gap-2">
            <div>
              <div class="text-xs font-extrabold text-slate-900">Mid-Term (1M–3M)</div>
              <div class="text-[10px] font-mono font-bold text-emerald-700">Every 15 Days · Bi-Weekly</div>
            </div>
            <span id="inv-rev-badge-mid_term" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[9px] font-bold uppercase text-slate-600">Not Checked</span>
          </div>
          <p class="text-[11px] leading-relaxed text-slate-600 bg-white/80 border border-emerald-100 rounded-lg px-2.5 py-2">
            ১৫ দিনে ১ বার রিভিউ করুন — ম্যাক্রো ডাইভারজেন্স ঠিক আছে কি না দেখুন, এবং ভালো প্রফিটে <strong>Trim 50%</strong> করে প্রফিট লক করুন।
          </p>
          <div class="rounded-lg bg-white border border-slate-200/80 p-2.5 space-y-1 text-[11px] font-mono">
            <div class="flex items-center justify-between gap-2">
              <span class="text-slate-500">Checked Ago:</span>
              <strong id="inv-rev-elapsed-mid_term" class="text-slate-900">—</strong>
            </div>
            <div class="flex items-center justify-between gap-2">
              <span class="text-slate-500">Next Review:</span>
              <strong id="inv-rev-next-mid_term" class="text-emerald-700">—</strong>
            </div>
            <div class="flex items-center justify-between gap-2 text-[10px] text-slate-500 pt-0.5 border-t border-slate-100">
              <span id="inv-rev-date-mid_term">Last: Never</span>
              <span id="inv-rev-count-mid_term" class="font-bold text-slate-600">#0</span>
            </div>
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="inv-rev-bar-mid_term" class="h-full rounded-full bg-emerald-600 transition-all duration-300" style="width:0%"></div>
          </div>
        </div>
        <div class="flex items-center gap-2 pt-0.5">
          <button type="button" data-inv-checkin="mid_term" class="flex-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-xs">&#10003; Check In</button>
          <button type="button" data-inv-go-tab="investment-mid-term" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Open &rarr;</button>
        </div>
      </div>

      <!-- Short-Term Routine (Every 7 Days) -->
      <div class="rounded-xl border border-amber-200/80 bg-amber-50/25 p-3.5 flex flex-col justify-between gap-3">
        <div class="space-y-2">
          <div class="flex items-center justify-between gap-2">
            <div>
              <div class="text-xs font-extrabold text-slate-900">Short-Term (1W–1M)</div>
              <div class="text-[10px] font-mono font-bold text-amber-700">Every 7 Days · Weekly</div>
            </div>
            <span id="inv-rev-badge-short_term" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[9px] font-bold uppercase text-slate-600">Not Checked</span>
          </div>
          <p class="text-[11px] leading-relaxed text-slate-600 bg-white/80 border border-amber-100 rounded-lg px-2.5 py-2">
            সপ্তাহে ১ বার রিভিউ করুন — ভালো প্রফিট (+$10–$20 বা টার্গেট) এলে ক্লোজ করে নতুন টপ মোমেন্টাম অ্যাসেটে রোটেট করুন।
          </p>
          <div class="rounded-lg bg-white border border-slate-200/80 p-2.5 space-y-1 text-[11px] font-mono">
            <div class="flex items-center justify-between gap-2">
              <span class="text-slate-500">Checked Ago:</span>
              <strong id="inv-rev-elapsed-short_term" class="text-slate-900">—</strong>
            </div>
            <div class="flex items-center justify-between gap-2">
              <span class="text-slate-500">Next Review:</span>
              <strong id="inv-rev-next-short_term" class="text-amber-700">—</strong>
            </div>
            <div class="flex items-center justify-between gap-2 text-[10px] text-slate-500 pt-0.5 border-t border-slate-100">
              <span id="inv-rev-date-short_term">Last: Never</span>
              <span id="inv-rev-count-short_term" class="font-bold text-slate-600">#0</span>
            </div>
          </div>
          <div class="h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
            <div id="inv-rev-bar-short_term" class="h-full rounded-full bg-amber-500 transition-all duration-300" style="width:0%"></div>
          </div>
        </div>
        <div class="flex items-center gap-2 pt-0.5">
          <button type="button" data-inv-checkin="short_term" class="flex-1 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition shadow-xs">&#10003; Check In</button>
          <button type="button" data-inv-go-tab="investment-short-term" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition">Open &rarr;</button>
        </div>
      </div>
    </div>
  </section>

  <!-- Manual Asset List Manager & Correlation Heatmap -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <div>
          <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">Manual Asset List</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Portfolios may ONLY use assets in this active list</p>
        </div>
        <button type="button" id="btn-inv-seed-assets" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700">Sync 18 Core</button>
      </div>

      <div class="p-4 space-y-3">
        <form id="form-inv-add-asset" class="flex items-center gap-2">
          <input id="inv-add-asset-input" type="text" maxlength="24" placeholder="e.g. EURJPY, US500, BTCUSDT (No GOLD)" required class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white font-mono text-xs font-bold uppercase text-slate-900" />
          <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shrink-0">+ Add Asset</button>
        </form>
        <div id="inv-assets-list" class="max-h-[340px] overflow-y-auto space-y-1.5 text-xs font-mono text-slate-500">
          Loading Asset List…
        </div>
      </div>
    </section>

    <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
      <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <div>
          <h3 class="text-xs sm:text-sm font-extrabold text-slate-900">D1 Correlation Heatmap</h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Pairwise return correlation across active Asset List (&gt;0.75 flags concentration)</p>
        </div>
        <button type="button" data-inv-run-analysis class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-semibold">Refresh Matrix</button>
      </div>
      <div id="inv-corr-heatmap" class="p-4 overflow-x-auto text-xs text-slate-400 font-mono text-center">
        Run analysis to compute D1 correlation heatmap across your Asset List.
      </div>
    </section>
  </div>

</div>
