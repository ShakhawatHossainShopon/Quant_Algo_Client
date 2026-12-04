<?php declare(strict_types=1); ?>
<div id="tab-console" class="stack-lg<?= ($activeTab === 'console' ? '' : ' hidden') ?>">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Live Backend Console &amp; Error Monitor</h2>
            <p id="con-sync-meta" class="section-sub">Sanitized real-time line-by-line stream from Laptop VPS (secrets automatically redacted)</p>
          </div>
          <div class="rm-head-actions">
            <span id="con-err15-pill" class="pill pill-emerald">Errors (15m): 0</span>
            <span id="con-warn-pill" class="pill pill-amber">Warnings: 0</span>
            <span id="con-total-pill" class="pill pill-neutral">0 lines</span>
            <button type="button" id="btn-con-pause" class="btn btn-outline btn-xs">Pause Refresh</button>
            <button type="button" id="btn-con-copy" class="btn btn-outline btn-xs">Copy Logs</button>
            <button type="button" id="btn-con-refresh" class="btn btn-primary btn-xs">Refresh</button>
          </div>
        </div>

        <div class="con-toolbar">
          <div class="con-chip-group" role="group" aria-label="Filter log level">
            <button type="button" class="con-chip active" data-con-level="ALL">ALL</button>
            <button type="button" class="con-chip" data-con-level="ERRORS">ERRORS</button>
            <button type="button" class="con-chip" data-con-level="WARNINGS">WARNINGS</button>
            <button type="button" class="con-chip" data-con-level="INFO">INFO</button>
          </div>

          <select id="con-source-filter" class="bt-select con-source-sel" aria-label="Filter source">
            <option value="ALL">All Sources</option>
            <option value="LIVE_ALGO">LIVE_ALGO</option>
            <option value="MT5">MT5</option>
            <option value="SYNC">SYNC</option>
            <option value="SENTINEL">SENTINEL</option>
            <option value="BACKTEST">BACKTEST</option>
            <option value="API">API</option>
          </select>

          <input type="text" id="con-search" class="con-search-input" placeholder="Search message, file:line, or traceback..." autocomplete="off" />
        </div>

        <div id="con-log-viewport" class="con-viewport">
          <div class="con-empty">Loading live backend console...</div>
        </div>
      </section>
    </div>
