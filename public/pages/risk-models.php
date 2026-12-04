<?php declare(strict_types=1); ?>
<div id="tab-risk-models" class="stack-lg<?= ($activeTab === 'risk-models' ? '' : ' hidden') ?>">
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Risk Management Models</h2>
            <p class="section-sub">Production risk models synced automatically from Laptop VPS (<code>quant/risk_management_model/</code>)</p>
          </div>
          <div class="rm-head-actions">
            <span id="rm-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-risk-models" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <!-- Shimmer Loading State for Risk Models -->
      <section id="risk-models-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:18px;"></div>
        <div class="rm-core-grid" style="margin-bottom:18px;">
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
          <div class="skeleton skel-input"></div>
        </div>
        <div class="skeleton skel-row"></div>
        <div class="skeleton skel-row"></div>
        <div class="skeleton skel-row"></div>
      </section>

      <!-- Discovered Risk Model Cards -->
      <div id="risk-models-list" class="stack-lg"></div>

      <!-- Standalone Universal Position Sizer Section -->
      <section class="card">
        <div class="section-head compact-head">
          <div>
            <h2 class="section-title">Universal Position Sizer</h2>
            <p class="section-sub">Standalone MT5 lot-sizing engine synced from <code>quant/position_sizing/</code> (applies across all Risk Models &amp; MT5 assets)</p>
          </div>
          <div class="rm-head-actions">
            <span id="ps-count-pill" class="pill pill-indigo">Syncing...</span>
            <button type="button" id="btn-refresh-position-sizers" class="btn btn-outline btn-xs">Refresh</button>
          </div>
        </div>
      </section>

      <section id="position-sizers-loading" class="card rm-skeleton-card hidden">
        <div class="skeleton skel-headline"></div>
        <div class="skeleton skel-sub" style="margin-bottom:14px;"></div>
        <div class="skeleton skel-row"></div>
      </section>

      <div id="position-sizers-list" class="stack-lg"></div>
    </div>
