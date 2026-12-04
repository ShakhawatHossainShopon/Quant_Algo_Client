<?php declare(strict_types=1); ?>
<div id="tab-admins" class="<?= ($activeTab === 'admins' ? '' : ' hidden') ?>">
      <section class="card">
        <div class="section-head">
          <div>
            <h2 class="section-title">Admin Users</h2>
            <p class="section-sub">Manage accounts authorized to access this VPS NOC</p>
          </div>
          <button id="btn-add-admin" class="btn btn-primary">+ Add Admin</button>
        </div>

        <div class="table-wrap">
          <table class="noc-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="admins-tbody">
              <tr><td colspan="6" class="empty-cell">Loading admins...</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
