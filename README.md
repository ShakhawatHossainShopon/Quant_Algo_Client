# Quant Algo Client — Pure PHP + SQLite + Vanilla JS

Zero-build, lightweight trading and 24/7 MT5 Personal VPS dashboard deployed directly via FTPS to `https://trade.ponnostack.shop`.

## Stack
- **Backend API:** Pure PHP 8+ (`public/api/`) + SQLite WAL (`public/storage/vps.sqlite`) with zero-bloat auto-cleansing
- **Frontend:** Server-rendered PHP shell (`index.php`, `login.php`) + Vanilla JS (`assets/app.js`) + responsive Dark CSS (`assets/style.css`)
- **CI/CD:** Direct FTPS deployment of `./public/` via GitHub Actions (no Node/npm/Vite build step, `storage/**` preserved)
