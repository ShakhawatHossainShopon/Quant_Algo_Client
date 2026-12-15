# Quant Algo Client — Pure PHP + SQLite + Vanilla JS

Zero-build, lightweight trading and 24/7 MT5 Personal VPS dashboard deployed directly via FTPS to `https://trade.ponnostack.shop`.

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
