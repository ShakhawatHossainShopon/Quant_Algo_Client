<?php declare(strict_types=1); ?>
<div id="tab-noc" class="space-y-5<?= ($activeTab === 'noc' ? '' : ' hidden') ?>">

        <!-- Dual-Tab Switcher: Core VPS Details vs Trading Engine Details -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-2 flex flex-wrap items-center justify-between gap-2">
          <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/80">
            <button id="vps-subtab-btn-core" type="button" class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-white text-indigo-700 shadow-sm border border-slate-200/80 transition">
              Core VPS Details
            </button>
            <button id="vps-subtab-btn-trading" type="button" class="px-3.5 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 border border-transparent transition">
              Trading Engine Details
            </button>
          </div>
          <div id="core-vps-header-pill" class="px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-[11px] font-mono text-slate-600">
            Core-VPS: —
          </div>
        </div>

        <div id="vps-subtab-core" class="space-y-5">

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
                <button id="btn-mode-day" type="button" class="btn-seg tw-seg flex-1 sm:flex-initial px-3 py-2 rounded-lg text-xs font-medium text-slate-600 border border-transparent hover:text-slate-900 transition" data-mode="SCHEDULED_10_22">☀️ Scheduled (10:00 AM–10:00 PM)</button>
                <button id="btn-mode-247" type="button" class="btn-seg tw-seg flex-1 sm:flex-initial px-3 py-2 rounded-lg text-xs font-medium text-slate-600 border border-transparent hover:text-slate-900 transition" data-mode="FULL_24_7">🔥 24/7 Full VPS</button>
              </div>
              <div class="flex flex-wrap items-center gap-2">
                <div id="sleep-countdown-card" class="hidden inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-[11px] font-mono font-semibold text-indigo-700">
                  <span id="sleep-countdown-text">⏳ Sleep in —</span>
                </div>
                <button id="btn-vps-edit-sched" type="button" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition">Edit Schedule ▾</button>
              </div>
            </div>
          </div>

          <!-- Collapsible Manual Schedule Editor (AM/PM · Synced with Core-VPS) -->
          <div id="vps-sched-editor" class="hidden mt-3.5 pt-3.5 border-t border-slate-100 flex flex-col lg:flex-row lg:items-end justify-between gap-3">
            <div class="flex flex-wrap items-end gap-4">
              <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Start / Wake Time (BDT)</label>
                <div class="inline-flex items-center gap-1.5">
                  <select id="vps-sched-start-hr" class="border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-semibold font-mono bg-white text-slate-800">
                    <option value="1">01</option><option value="2">02</option><option value="3">03</option><option value="4">04</option>
                    <option value="5">05</option><option value="6">06</option><option value="7">07</option><option value="8">08</option>
                    <option value="9">09</option><option value="10" selected>10</option><option value="11">11</option><option value="12">12</option>
                  </select>
                  <span class="font-bold text-slate-400">:</span>
                  <select id="vps-sched-start-min" class="border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-semibold font-mono bg-white text-slate-800">
                    <option value="00" selected>00</option><option value="15">15</option><option value="30">30</option><option value="45">45</option>
                  </select>
                  <select id="vps-sched-start-ap" class="border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-bold font-mono bg-slate-50 text-slate-800">
                    <option value="AM" selected>AM</option><option value="PM">PM</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">End / Sleep Time (BDT)</label>
                <div class="inline-flex items-center gap-1.5">
                  <select id="vps-sched-end-hr" class="border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-semibold font-mono bg-white text-slate-800">
                    <option value="1">01</option><option value="2">02</option><option value="3">03</option><option value="4">04</option>
                    <option value="5">05</option><option value="6">06</option><option value="7">07</option><option value="8">08</option>
                    <option value="9">09</option><option value="10" selected>10</option><option value="11">11</option><option value="12">12</option>
                  </select>
                  <span class="font-bold text-slate-400">:</span>
                  <select id="vps-sched-end-min" class="border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-semibold font-mono bg-white text-slate-800">
                    <option value="00" selected>00</option><option value="15">15</option><option value="30">30</option><option value="45">45</option>
                  </select>
                  <select id="vps-sched-end-ap" class="border border-slate-300 rounded-lg px-2 py-1.5 text-xs font-bold font-mono bg-slate-50 text-slate-800">
                    <option value="AM">AM</option><option value="PM" selected>PM</option>
                  </select>
                </div>
              </div>
              <div class="flex flex-wrap items-center gap-1.5 pb-0.5">
                <span class="text-[11px] text-slate-400 font-semibold">Presets:</span>
                <button type="button" data-vps-sched-preset="10:00 AM|10:00 PM" class="px-2 py-1 text-[11px] font-semibold rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700">10 AM–10 PM</button>
                <button type="button" data-vps-sched-preset="12:00 PM|12:00 AM" class="px-2 py-1 text-[11px] font-semibold rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700">12 PM–12 AM</button>
                <button type="button" data-vps-sched-preset="9:00 AM|11:00 PM" class="px-2 py-1 text-[11px] font-semibold rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700">9 AM–11 PM</button>
              </div>
            </div>
            <button id="btn-vps-save-sched" type="button" class="inline-flex items-center justify-center gap-1.5 px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition shrink-0">Save Schedule</button>
          </div>

          <!-- Monthly Auto-Reset & Archive Timeline (Resets on 1st of Every Month 00:00 BDT) -->
          <div class="mt-4 pt-3.5 border-t border-slate-100">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200/80 font-mono text-[10px] font-bold uppercase text-indigo-700">Monthly Auto-Reset · 1st of Month</span>
                <span id="vps-month-cycle-label" class="font-bold text-slate-800">—</span>
                <span id="vps-month-day-meta" class="font-mono text-[11px] text-slate-500">Day — / —</span>
              </div>
              <div class="flex flex-wrap items-center gap-2 font-mono text-[11px]">
                <span class="text-slate-500">Next Auto-Archive &amp; Reset:</span>
                <strong id="vps-month-next-date" class="text-slate-800">—</strong>
                <span id="vps-month-reset-countdown" class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 font-bold text-emerald-700">— left</span>
              </div>
            </div>
            <div class="mt-2 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
              <div id="vps-month-progress-bar" class="h-full rounded-full bg-indigo-600 transition-all duration-500" style="width:0%"></div>
            </div>
            <div class="mt-1 flex items-center justify-between text-[10px] font-mono text-slate-400">
              <span id="vps-month-start-lbl">1st (00:00 BDT)</span>
              <span>Archives completed month → Resets Uptime, Energy &amp; Logs to 0</span>
              <span id="vps-month-end-lbl">Next 1st (00:00 BDT)</span>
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
              <span id="energy-pred30-pill" class="pill pill-amber real-content font-mono-num" title="30-day projected bill based on rolling average usage">30d Est: ~৳0.00</span>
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

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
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

              <div class="rounded-xl bg-amber-50/50 border border-amber-200/80 p-3.5">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">30-Day Prediction</div>
                <div class="skel-wrap mt-1.5">
                  <div class="skeleton skel-kpi"></div>
                  <div id="energy-pred30-cost" class="real-content text-xl font-bold font-mono-num text-amber-900">~৳0.00</div>
                </div>
                <div class="skel-wrap mt-1">
                  <div class="skeleton skel-meta"></div>
                  <div id="energy-pred30-kwh" class="real-content text-xs font-mono-num text-amber-700/80">0.00 kWh · 0.000/day</div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- 5. Laptop State Time Breakdown -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
          <!-- State Time Breakdown (12 cols) -->
          <div class="lg:col-span-12 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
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
        </section>

        <!-- Registered Core Services & Agents -->
        <section id="core-services-card" class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
          <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
              <h2 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Registered Core Services &amp; Agents</h2>
              <p class="text-xs text-slate-500 mt-0.5">Hosted by Core-VPS Supervisor (<span class="font-mono">127.0.0.1:5050</span>)</p>
            </div>
            <span id="core-services-summary" class="pill pill-indigo font-mono-num shrink-0">0 / 0 Running</span>
          </div>
          <div class="p-4 sm:p-5 overflow-x-auto">
            <table class="noc-table w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                  <th class="pb-2.5 pr-3">Service / Agent</th>
                  <th class="pb-2.5 px-3">App</th>
                  <th class="pb-2.5 px-3">Status</th>
                  <th class="pb-2.5 px-3">Port</th>
                  <th class="pb-2.5 px-3">PID</th>
                  <th class="pb-2.5 px-3">Health</th>
                  <th class="pb-2.5 pl-3">Uptime</th>
                </tr>
              </thead>
              <tbody id="core-services-tbody" class="divide-y divide-slate-100 text-slate-700">
                <tr><td colspan="7" class="py-5 text-center text-slate-400">Waiting for Core-VPS telemetry...</td></tr>
              </tbody>
            </table>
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
        </div><!-- /#vps-subtab-core -->

        <!-- TAB 2: Trading Engine Details -->
        <div id="vps-subtab-trading" class="space-y-5 hidden">
          <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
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

            <!-- Trading Engine Runtime Summary (7 cols) -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col">
              <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                <div>
                  <h2 class="text-sm sm:text-[15px] font-bold text-slate-900 tracking-tight">Trading Engine Runtime</h2>
                  <p class="text-xs text-slate-500 mt-0.5">Pure Trading Agent (<span class="font-mono">C:\mt5-vps</span>) supervised by Core-VPS</p>
                </div>
                <span id="te-sync-status" class="pill pill-indigo font-mono-num shrink-0">:5000 · v10.2.0</span>
              </div>

              <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-center justify-between">
                  <span class="text-slate-500">MT5 Process</span>
                  <strong id="te-mt5-proc" class="font-semibold text-slate-900">—</strong>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-center justify-between">
                  <span class="text-slate-500">Account Mode</span>
                  <strong id="te-account-mode" class="font-mono-num font-semibold text-slate-900">—</strong>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-center justify-between">
                  <span class="text-slate-500">Live Algo Clients</span>
                  <strong id="te-algo-summary" class="font-mono-num font-semibold text-slate-900">—</strong>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-center justify-between">
                  <span class="text-slate-500">Manual Desk (820001)</span>
                  <strong id="te-manual-status" class="font-semibold text-slate-900">—</strong>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-center justify-between">
                  <span class="text-slate-500">Investment Engine (830001)</span>
                  <strong id="te-invest-status" class="font-semibold text-slate-900">—</strong>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-center justify-between">
                  <span class="text-slate-500">Hedge Engine (840001)</span>
                  <strong id="te-hedge-status" class="font-semibold text-slate-900">—</strong>
                </div>
              </div>
            </div>
          </section>
        </div><!-- /#vps-subtab-trading -->
      </div>
