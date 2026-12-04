<?php declare(strict_types=1); ?>
<div id="tab-daily-drawdown" class="stack-lg<?= ($activeTab === 'daily-drawdown' ? '' : ' hidden') ?>">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Daily Drawdown Guards</h2>
            <p class="section-sub">Production daily circuit breakers synced automatically from Laptop VPS (<code>quant/daily_drawdown/</code>)</p>
          </div>
          <div class="rm-head-actions">
            <span id="dd-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-daily-drawdown" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <section id="daily-drawdown-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:18px;"></div>
        <div class="rm-core-grid" style="margin-bottom:18px;">
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
        </div>
      </section>

      <div id="daily-drawdown-list" class="stack-lg"></div>
    </div>
