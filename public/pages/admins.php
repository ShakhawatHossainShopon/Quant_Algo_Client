<?php declare(strict_types=1); ?>
<div id="tab-admins" class="space-y-5<?= ($activeTab === 'admins' ? '' : ' hidden') ?>">
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-5 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <h2 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">Admin Users</h2>
        <p class="text-xs sm:text-[13px] text-slate-500 mt-0.5">Manage accounts authorized to access this VPS NOC</p>
      </div>
      <button type="button" id="btn-add-admin" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-sm transition-colors self-start sm:self-center">
        + Add Admin
      </button>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200/80">
      <table class="noc-table w-full">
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
