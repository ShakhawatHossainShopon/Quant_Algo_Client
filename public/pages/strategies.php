<?php declare(strict_types=1); ?>
<div id="tab-strategies" class="stack-lg<?= ($activeTab === 'strategies' ? '' : ' hidden') ?>">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Quant Strategies</h2>
            <p class="section-sub">Production strategies synced automatically from Laptop VPS (<code>quant/strategies/</code>)</p>
          </div>
          <div class="rm-head-actions">
            <span id="strat-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-strategies" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <section id="strategies-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:18px;"></div>
        <div class="rm-core-grid-3" style="margin-bottom:18px;">
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
        </div>
      </section>

      <div id="strategies-list" class="stack-lg"></div>
    </div>
