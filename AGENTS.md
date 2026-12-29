# Agent Development Guidelines — `Quant_Algo_Client`

These rules apply to all AI coding agents working in `Quant_Algo_Client` (Pure PHP + SQLite + Vanilla JS dashboard for `https://trade.ponnostack.shop`).

---

## 1. Deployment, Versioning & Verification
- **Auto-Deploy via GitHub Actions:** Pushing to `main` automatically deploys `./public/` via `.github/workflows/deploy.yml` (preserving `storage/**`). **Never** tell the user to `git pull` on their laptop for `Quant_Algo_Client`.
- **Dual Version Sync (Mandatory):** Whenever bumping the app version, ALWAYS update **both** `VERSION` and `public/VERSION` to the exact same version (`public/index.php` reads `public/VERSION`).
- **Cache Busting (Mandatory):** Whenever editing any JS or CSS file under `public/assets/`, increment its `?v=N` query string in `public/index.php`.
- **Clean URL Routing (Mandatory):** Whenever adding a new page route under `public/pages/`, add its rewrite rule to `public/.htaccess` so reloading that page never returns 404.
- **Pre-Push Verification:** Always run `node --check` on every modified JS file before committing.
- **Discussion-First Rule:** If the user says `"discussion only"`, inspect code read-only and do NOT edit any files until approved. Work one step at a time carefully without breaking running functionalities.

---

## 2. UI/UX, Charting & Mobile Standards
- **Design System:** Preserve the clean Light Mode institutional aesthetic and full mobile responsiveness across all pages and toolbars.
- **Clean Charts by Default:** All overlay toggles on Algo & Manual charts MUST default to **OFF** on load so charts stay clean until the user enables what they need.
- **Decoupled Chart Layers (Never Mix):**
  1. `Entry Module Visuals` (`showEntryMod` — #1 toggle): MSS, 50% Fibo, Dynamic SL/TP, FVG/OB primitives & live horizontal trigger lines.
  2. `Strategy Drawing` (`showStrat`): strategy-specific drawings & `strategy_box` overlays (e.g., ORB 30m boxes).
  3. `Kill Zones` (`showKillZones`): global NY Kill Zone overlays only.
- **Live Spread Line:** Always keep the live `ASK` (Spread) dotted price line visible on Manual & Algo charts without altering trade execution logic.
- **Manual Trade Touch Safety:** POI & Dead Zone draggable lines MUST default to **Locked** (`🔒 Lock / 🔓 Drag ON`) with an `👁️ Hide/Show` toggle so mobile zooming never drags levels accidentally.
- **Trade Snapshot (`Snap`) Accuracy:**
  - Always match the exact `ticket + direction` (never pick wrong/stale trades).
  - Default to the MSS timeframe, freeze candles at the exit candle (no forward future bars), and render only verified SL/TP/MSS/Fibo data (never invent/guess values).
- **Algo Execution Guard Badges:** Whenever `VPS-Quantitative-research` introduces a new Execution Guard `cause_code`, map it to a clean pill badge in `missedCauseMeta()` inside `public/assets/algo_clients.js`.

---

## 3. Capital Allocation, Notifications & Feature Isolation
- **Department Budget Isolation (`CapitalController.php`):** Department budgets (`Algo`, `Manual`, `Investment`, `Hedge`, `Margin`) are fixed allocations. Realized losses in any department MUST stay isolated to that department and MUST NEVER be subtracted from the unallocated Free Pool.
- **Algo Budget Check:** Algo creation wizard validates against `algoBudgetRemaining` (Algo department budget), not Free Pool (`unallocatedUsd`).
- **Universal Notification Center:** Covers ALL 5 workspaces (`Manual`, `Algo`, `Invest`, `Hedge`, `Capital`) across both the top navbar bell dropdown and the full `/notifications` page.
- **Utility Feature Isolation:** Keep standalone helper tools (such as `Bar Watch`) self-contained without touching unrelated core trading modules.
- **Sync Contract with `VPS-Quantitative-research`:** Strategy drawings, Entry Module visuals, live intra-bar triggers, and session countdowns are driven dynamically from VPS telemetry — never hardcode strategy-specific logic in frontend JS.
