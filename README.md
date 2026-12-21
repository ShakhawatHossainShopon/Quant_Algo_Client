# Quant Algo Client — Pure PHP + SQLite + Vanilla JS (`v10.2.26`)

Zero-build, lightweight trading and 24/7 MT5 Personal VPS dashboard deployed directly via FTPS to `https://trade.ponnostack.shop`.

## Version & Synced Release Log
- **Current Version:** `v10.2.26` (tracked in `VERSION` & `public/VERSION`, displayed live in the app header/sidebar and synced with `VPS-Quantitative-research`)
- **`v10.2.26` (Fix — Live Floating PnL on 90% Gauge):** Added dedicated **`Live Floating PnL`** readout on the `90% Gate` card and updated `daily_loss_usd` to reflect live floating drawdown (`max(0, -dailyNet, -mt5Floating)`) so the 90% progress bar moves live in sync with VPS (`CapitalController.php`, `drawdown-control.php`, `capital_analytics.js?v=29`).
- **`v10.2.25` (Fix — Live Manual `open_risk_usd` + 3:00 AM BDT Countdown):** Fixed `CapitalController.php` reading `open_risk_usd` (instead of `risk_usd`) for Manual Desk open SL risk on `/drawdown-control`, and added a live 1-second ticking `Resets in HHh MMm SSs (03:00 AM BDT)` countdown badge (`drawdown-control.php`, `capital_analytics.js?v=28`).
- **`v10.2.24` (UI/UX — Collapsible Daily Limit Input):** Collapsed `Daily Limit ($)`, `Enable 90% Auto-Hedge`, and `Save Settings` by default behind a clean **`Configure ▾`** toggle (`drawdown-control.php`, `capital_analytics.js?v=27`).
- **`v10.2.23` (Patch — Explicit 80% & 90% Dollar Labels):** Added explicit dollar amounts in both Daily Drawdown gate headers (`($80.00)` / `(-$90.00)`) and clearer `80% Entry Stop` / `90% Auto-Hedge` threshold badges (`drawdown-control.php`, `capital_analytics.js?v=26`).
- **`v10.2.22` (UI/UX — Explanatory Daily Drawdown Gauges):** Upgraded `/drawdown-control` with dual visual gauges (`80%` Risk-Taken meter showing Realized Loss + Open SL Risk & `ENTRIES OPEN/BLOCKED` indicator; `90%` Equity DD meter showing Today Net PnL, `100%` cap & `MONITORING/HEDGED` indicator), live `80%`/`90%` threshold previews, and clear inline rule explanations (`drawdown-control.php`, `capital_analytics.js?v=25`).
- **`v10.2.21` (Patch — Universal Drawdown Zero-Balance Gate):** Removed manual Limit & Anchor inputs from Card 1 (`Universal Drawdown`); it now acts as a default `ON` zero-balance/zero-equity (`$0.00`) broker-failover safety gate, synced with `VPS-Quantitative-research v10.2.3`.
- **`v10.2.20` (Feature — Drawdown Control Panel):** Added clean, simple 2-card **`Drawdown Control`** (`/drawdown-control`) in Capital workspace: **Universal Drawdown** (closes ALL positions on hit) and **Daily Drawdown** (`3:00 AM BDT` daily reset, single `$` limit auto-computing `80%` Algo/Manual Risk-Taken entry stop + `90%` Auto-Hedge Investment `ON/OFF` toggle, synced with `VPS-Quantitative-research v10.2.2`).
- **`v10.2.19` (Patch):** Upgraded **Investment Analytics** (`/investment-analytics`) to show ALL active positions grouped by **Long-Term**, **Mid-Term**, and **Short-Term** with tier filter pills, subtotals, Entry price, Floating PnL, and **Swap / Dividends** (`investment-analytics.php`, `investment.js?v=18`).
- **`v10.2.18` (Patch):** Made `#mt-bias-badge` compact (`text-[9px] max-w-[140px] truncate` in `manual_trade.js?v=44`) and added clean breathing padding (`px-3 py-1.5`, `mt-1.5 h-1.5`) to `manual-budget-strip` (`public/index.php`).
- **`v10.2.17` (Patch):** Added `manual-analytics` clean URL rewrite rule to `public/.htaccess` (fixes 404 on reload) and restored the full-width slim Manual Budget progress bar inside `manual-budget-strip` (`public/index.php`).
- **`v10.2.16` (Patch):**
  - Added dynamic **Asset Filter pills** (`All Assets`, `BTCUSDTm`, `XAUUSDm`, etc.) in **Manual Analytics** (`/manual-analytics`) filtering Open Positions, Pending Orders, Equity & Stats, Daily Drawdown trades, and History (`manual_trade.js?v=43`).
  - Ultra-compacted **Manual Trade** (`/manual-trade`) by merging the Watchlist + Mode + Bias + Quote bar into a single line, slimming `manual-budget-strip` and `<main>` padding (`public/index.php`, `manual-trade.php`) so the page fits cleanly without scrollbars while keeping the chart size unchanged.
- **`v10.2.15` (Patch):** Compacted Manual Trade header, budget strip, watchlist/mode toolbar, and `MANUAL DESK #820001` ticker padding (`public/pages/manual-trade.php`, `public/index.php`) to eliminate vertical/horizontal scrollbars while keeping the chart size unchanged.
- **`v10.2.14` (Patch):** Added **Asset Scanner & Type Filter** (`All`, `Forex`, `Metals`, `Crypto`, `Indices`, `Commodities / Other` + symbol search + clickable asset condition card) in **Market Analysis** (`public/pages/market-analysis.php`, `public/assets/app.js?v=57`).
- **`v10.2.13` (Patch):** Moved the Manual Desk Analytics, Equity Curve, 4-Step Risk, Daily Drawdown, History, Logs & AI Profile dock into its own dedicated page `/manual-analytics` (`public/pages/manual-analytics.php`) with a sidebar link under Manual Trade and a `Analytics & Logs ↗` shortcut in `MANUAL DESK #820001` (`app.js?v=56`), preserving 100% of existing functionalities.
- **`v10.2.12` (Patch):** Changed the Drawdown Used progress bar (`#prop-hyp-dd-bar`) to always render in red (`bg-rose-600`) instead of green (`capital-allocation.php`, `capital_analytics.js?v=22`).
- **`v10.2.11` (Patch):** Added dynamic **Min Withdraw ($)** setting (`min_withdraw_usd` in `Database.php` / `CapitalController.php` + Monthly Payout button status) and moved `Active`, `Max DD Limit %`, and `Min Withdraw ($)` into a collapsible `Configure ▾` panel hidden by default (`capital-allocation.php`, `capital_analytics.js?v=21`).
- **`v10.2.10` (Patch):** Simplified the target badge to `5% Target: +$X.XX` (removed `(+Y% Real)` suffix; `capital-allocation.php`, `capital_analytics.js?v=20`).
- **`v10.2.9` (Patch):** Added a compact dynamic **10% Target Profit** estimation badge (`10% Target: +$X (+Y% Real)`) in **Drawdown-Backed Capital Scaling** (`capital-allocation.php`, `capital_analytics.js?v=19`).
- **`v10.2.8` (Patch):** Displayed clean live **Real Balance %** (`X.X% of Balance`) under each Department Budget card (`Algo`, `Manual`, `Investment`, `Hedge`, `Margin`) in Capital Allocation (`public/assets/capital_analytics.js?v=18`).
- **`v10.2.7` (Patch):** Polished institutional terminology (**Drawdown-Backed Capital Scaling**, **Risk Capital**, **Notional Account Size**, **Notional Equity**, **Remaining Drawdown Allowance**, `Scaled %`) across all 4 Capital pages, and made the **Account Baseline & Reset** strip collapsible (hidden by default) in `capital-allocation.php` (`capital_analytics.js?v=17`).
- **`v10.2.6` (Patch):** Separated **Investment** (Sky Blue `#0ea5e9` / `bg-sky-500`) and **Hedge** (Amber `#f59e0b` / `bg-amber-500`) into distinct bars, legends, and department card colors in Capital Allocation (`public/pages/capital-allocation.php`, `public/assets/capital_analytics.js?v=16`) matching Account Health.
- **`v10.2.5` (Feature — Prop-Firm Hypothesis Mode):** Added Drawdown-Backed Virtual Account Size (`real_capital / (dd_pct / 100)`) across Capital backend (`POST /capital/prop-hypothesis`, `prop_hypothesis` in `GET /capital/overview`, `prop_pnl_pct` in `buildTimeBasedPnl`) and all 4 Capital pages (`capital-allocation`, `capital-account`, `capital-pnl`, `capital-analytics`) with `?v=15` cache-buster.
- **`v10.2.4` (Patch):** Bumped cache-busting query string for `capital_analytics.js` (`?v=14`) in `public/index.php` and added `change` + `input` dirty-state listeners so browsers immediately pick up the `v10.2.3` polling-overwrite fix and `v10.2.2` Margin Guard pill without manual cache clearing.
- **`v10.2.3` (Patch):** Fixed Capital Allocation budget inputs (`Algo`, `Manual`, `Investment`, `Hedge`, `Margin`) getting overwritten by background polling while unsaved (`data-dirty="1"` guard in `public/assets/capital_analytics.js`).
- **`v10.2.2` (Patch):** Added live **Margin Guard** status pill (`Margin Guard: ACTIVE ($Used / $Budget)` / `MARGIN FULL — New Entries Paused`) in Capital Allocation (`public/pages/capital-allocation.php`, `public/assets/capital_analytics.js`), synced with `VPS-Quantitative-research` `v10.2.1` Live MT5 Margin Budget Hard-Guard.
- **`v10.2.1` (Patch):** Manual Trade **Split Mode (`splitMtf`)** now defaults to **OFF** on page load (`public/assets/manual_trade.js`); users can toggle `⊞ Split` ON manually anytime while Algo Client remains unchanged.
- **`v10.2.0` (Minor):** Dual-Tab VPS Overview (`Core VPS Details` + `Trading Engine Details`) decoupled from `Core-VPS` (`:5050`).
- **`v10.1.4` (Patch):** Fixed `untracked_mt5_delta_usd` and `combined_net_pnl` after **Start Fresh** so pre-reset Manual Desk realized PnL never shows as a false `Untracked MT5` offset (`$0.00` clean reset).
- **`v10.1.3` (Patch):**
  - Added **Account Starting Baseline & 1-Click Fresh Start Reset** (`POST /capital/baseline`) in **Capital Allocation** & **Capital → PnL**, keeping **Actual MT5 PnL** (`Live Equity + Payouts - Deposits - Baseline`) 100% aligned with Live MT5 Balance and letting the user start fresh from current Live MT5 Balance at any time.
- **`v10.1.2` (Patch):**
  - Added permanent `algo_trade_archive` table in `Database.php` (auto-archived on every telemetry sync & before `deleteAlgoClient()`), ensuring closed Algo trades & realized PnL are **never lost** from **Capital → PnL**, **Account Analytics**, or **Account Health** even after an Algo Client is stopped and deleted.
- **`v10.1.1` (Patch):**
  - Fixed **Algo Department Budget** calculation so `Used` tracks active `allocated_capital` (e.g., `$200 + $200 = $400 Used / $100 Remaining`) instead of letting realized profits consume the department budget, while displaying live equity valuation separately (`Eq: $457.62`).
  - Fixed **Capital → PnL (`/capital-pnl`) & Algo Analytics** missing Algo closed trades by reading `$tel['trades']` (with fallback to `$tel['recent_trades']`), so Algo realized PnL flows immediately into Daily/Weekly/Monthly/Yearly PnL, Payout Calculator, and Growth Curves.
- **`v10.1` (Major Release — Multi-Asset Algo Client & Multi-Asset Backtest):**
  - Explicit **Single-Asset** vs **Multi-Asset (2–5 Assets)** mode selector in both Algo Client Creation (`/algo-clients`) and Backtest Wizard (`/backtest`).
  - Shared capital pool + real-time floating open-risk step-down (`FourStepDynamicRiskModel`), two-level `max_open_trades` guard (per-asset max `1` + universal client cap `1..5`), and universal `DailyTradeSafeguard` across all symbols.
  - **Central Asset Switcher (`ALL (Central) | Asset 1 | ...`)** + **Per-Asset Performance Breakdown** in both Live Algo Supervision (switching Live Chart, MTF Live Tracking, Strategy Gates, Equity Curve, Positions & History per asset) and Backtest Results.
  - Enforces 1-Asset-1-Active-Algo uniqueness across ALL symbols of multi-asset clients while keeping Single-Asset mode 100% untouched.
- **`v10.0.5`**: Downloadable Monthly PnL Statements (CSV + Print/PDF), permanent `monthly_pnl_statements` auto-archival + 1st-of-month fresh reset, and live in-app version badge (`VERSION` + `README.md`).
- **`v10.0.4`**: Added **PnL (Monthly)** time-based section (`/capital-pnl`) inside Capital workspace with Monthly Hero Spotlight, Payout Calculator, Daily Calendar, Weekly/Monthly/Yearly charts & breakdown.
- **`v10.0.3`**: Updated VPS Fixed schedule to **10:00 AM – 10:00 PM BDT** (`SCHEDULED_10_22`) + guaranteed 1st-of-month VPS auto-rollover & live Monthly Reset Timeline bar.
- **`v10.0.1`**: Added 5th **Margin Department** inside Capital Allocation with live MT5 margin usage progress bar & strict Live MT5 Balance cap validation.
- **`v10.0.0`**: Production baseline — 6 Workspaces (`Capital`, `Algo`, `Manual`, `Invest`, `Hedge`, `VPS`), Investment 3-Tier Risk-Hold + ETA Time-Window Gauge + Investment History, Hedge Desk, Algo Analytics, and Account Health Dashboard.

## Stack
- **Backend API:** Pure PHP 8+ (`public/api/`) + SQLite WAL (`public/storage/vps.sqlite`) with zero-bloat auto-cleansing
- **Frontend:** Server-rendered PHP shell (`index.php`, `login.php`) + Vanilla JS (`assets/app.js`) + responsive Dark CSS (`assets/style.css`)
- **CI/CD:** Direct FTPS deployment of `./public/` via GitHub Actions (no Node/npm/Vite build step, `storage/**` preserved)


## Portfolio Investment Module (Phase 1 — Long-Term)
- **Controller:** `public/api/controllers/InvestmentController.php` (`/api/investment/snapshot`, `/api/investment/command`, `/api/investment/simulate`, `/api/investment/pending`, `/api/investment/command-ack`)
- **Pages:**
  - `/investment-home` (`public/pages/investment-home.php`): Investment Budget progress bar (from Capital Allocation), Tier Split (`50% / 30% / 20%`) + Donut, Manual Asset List + D1 Correlation Heatmap
  - `/investment-long-term` (`public/pages/investment-long-term.php`): Multi-Basket Long-Term Manager (max 5 active slots), Guided Slot Actions (`Add`, `Trim`, `Hedge Lock`, `Close`), Separate `Hedged / Locked Positions` bucket (`Unlock`, `Offset Close`), and Continuous AI/ML Watcher Alerts
  - `/investment-analysis-long` (`public/pages/investment-analysis-long.php`): Per-Asset Quant + ML Intelligence Grid, Interactive Top-5 Basket Builder, and Multi-Horizon Simulator (`1M`, `3M`, `1Y`, `2Y`, `5Y`) across 5 scenarios (`Base`, `Bull`, `Crash Blip`, `Choppy`, `What-If Compare`)
- **Frontend Script:** `public/assets/investment.js`
