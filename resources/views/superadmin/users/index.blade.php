@extends('layouts.dashboard')

@section('title', 'User Management')
@section('content_wrapper_class', 'max-w-none')

@section('content')
<div class="w-full space-y-10 px-3 py-10 md:px-5">
  {{-- Flash Messages --}}
  @foreach (['success' => 'green', 'error' => 'red', 'info' => 'blue'] as $flashKey => $color)
    @if (session($flashKey))
      <div class="rounded-2xl border-l-4 border-{{ $color }}-500 bg-{{ $color }}-50 px-5 py-4 text-sm font-medium text-{{ $color }}-700 shadow-sm">
        {{ session($flashKey) }}
      </div>
    @endif
  @endforeach

  {{-- Header & Stats --}}
  <section class="relative overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-gray-100">
    <div class="relative flex flex-col gap-8 px-8 py-9 text-gray-900 sm:px-10 lg:flex-row lg:items-center lg:justify-between">
      <div class="max-w-xl">
        <h1 class="text-3xl font-bold text-gray-900 sm:text-4xl">User Management</h1>
      </div>
    </div>

    @php
      // NOTE: Idealnya perhitungan ini dipindah ke Controller agar View tetap murni presentational.
      $stats          = $stats ?? [];
      $roleOptions    = $roleOptions ?? [];
      $roleBreakdown  = $roleBreakdown ?? [];

      $managerBreakdown = [
        'Admin'    => $roleBreakdown['admin'] ?? 0,
        'Helpdesk' => $roleBreakdown['helpdesk'] ?? 0,
      ];

      $managerDetail = collect($managerBreakdown)
        ->filter(fn ($count) => (int) $count > 0)
        ->map(fn ($count, $label) => number_format($count) . ' ' . $label)
        ->implode(' | ');
      $managerDetail = $managerDetail !== '' ? $managerDetail : 'No data yet';

      $regularBreakdown = collect($roleBreakdown)->except(['admin', 'helpdesk']);
      $regularDetail = $regularBreakdown
        ->filter(fn ($count) => (int) $count > 0)
        ->map(function ($count, $roleKey) use ($roleOptions) {
          $label = $roleOptions[$roleKey] ?? \Illuminate\Support\Str::headline($roleKey);
          return number_format($count) . ' ' . $label;
        })
        ->implode(' | ');
      $regularDetail = $regularDetail !== '' ? $regularDetail : 'No division role accounts yet.';
    @endphp

    <div class="border-t border-gray-100 px-8 pb-9 sm:px-10">
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <article class="rounded-2xl bg-gray-50 px-5 py-5 shadow-sm ring-1 ring-gray-100">
          <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total Users</p>
          <p class="mt-2 text-3xl font-bold text-gray-900 sm:text-4xl">{{ number_format($stats['total'] ?? 0) }}</p>
          <p class="mt-1 text-xs text-gray-500">All active accounts in the system</p>
        </article>

        <article class="rounded-2xl bg-blue-50 px-5 py-5 shadow-sm ring-1 ring-blue-100">
          <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Helpdesk & Admin Roles</p>
          <p class="mt-2 text-3xl font-bold text-blue-900 sm:text-4xl">{{ number_format($stats['managerial'] ?? 0) }}</p>
          <p class="mt-1 text-xs text-blue-700/80">{{ $managerDetail }}</p>
        </article>

        <article class="rounded-2xl bg-white px-5 py-5 shadow-sm ring-1 ring-gray-100">
          <p class="text-xs font-semibold uppercase tracking-wide text-gray-600">Division Roles</p>
          <p class="mt-2 text-3xl font-bold text-gray-900 sm:text-4xl">{{ number_format($stats['regular'] ?? 0) }}</p>
          <p class="mt-1 text-xs text-gray-500">{{ $regularDetail }}</p>
        </article>
      </div>
    </div>
  </section>

  {{-- Filters --}}
  @php
    $filters     = $filters ?? ['search' => request('search'), 'role' => request('role')];
    $roleLabels  = $roleOptions ?? [];
  @endphp

  <section class="rounded-3xl border border-gray-100 bg-white shadow-xl">
      <div class="flex flex-col gap-5 border-b border-gray-100 px-6 py-6 lg:flex-row lg:items-center lg:justify-between">
        <div>
          <h2 class="text-lg font-semibold text-gray-900">User Directory</h2>
          <p class="text-sm text-gray-500">Use the filters to find users and manage their roles directly from the table.</p>
        </div>

        <form method="GET" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center sm:gap-2 lg:w-auto">
          <label for="search" class="sr-only">Search users</label>
          <div class="relative flex-1 sm:w-56">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
              </svg>
            </span>
            <input
              id="search"
              name="search"
              type="search"
              value="{{ $filters['search'] }}"
              placeholder="Search name, email, or division"
              class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2 pl-9 pr-8 text-sm text-gray-700 placeholder-gray-400 transition focus:border-blue-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-100"
            />
            @if ($filters['search'])
              <a
                href="{{ route('superadmin.users.index', array_filter(['role' => $filters['role']])) }}"
                class="absolute inset-y-0 right-2 flex items-center text-gray-400 hover:text-gray-600"
                aria-label="Clear search"
              >&times;</a>
            @endif
          </div>

          <label for="role" class="sr-only">Role filter</label>
          <select
            id="role"
            name="role"
            class="w-full rounded-xl border border-gray-200 bg-white py-2 px-3 text-sm font-medium text-gray-700 transition focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100 sm:w-40"
          >
            <option value="">All roles</option>
            @foreach ($roleLabels as $value => $label)
              <option value="{{ $value }}" {{ $filters['role'] === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>

          <div class="flex gap-2">
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-200">
              Apply
            </button>
            @if ($filters['search'] || $filters['role'])
              <a href="{{ route('superadmin.users.index') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200">
                Reset
              </a>
            @endif
          </div>
        </form>
      </div>

      {{-- Table --}}
      <div class="overflow-x-visible">
        <table class="min-w-full divide-y divide-gray-100">
          <thead class="bg-gray-50">
            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
              <th scope="col" class="px-6 py-3">Name</th>
              <th scope="col" class="px-6 py-3">Email</th>
              <th scope="col" class="px-6 py-3">Role</th>
              <th scope="col" class="px-6 py-3">Status</th>
              <th scope="col" class="px-6 py-3 text-center">Actions</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100 bg-white text-sm text-gray-600">
            @forelse ($users as $user)
              @php
                $normalizedRole        = \App\Models\User::canonicalRole($user->role);
                $roleLabel             = $roleLabels[$normalizedRole] ?? \Illuminate\Support\Str::headline($normalizedRole);
                $isSelf                = auth()->id() === $user->id;
                $isAdministrator       = $normalizedRole === \App\Models\User::ROLE_ADMIN;
                $administratorCount    = $roleBreakdown[\App\Models\User::ROLE_ADMIN] ?? 0;
                $isLastAdministrator   = $isAdministrator && ($administratorCount <= 1);
                $isActive              = (bool) $user->is_active;

                $canToggleStatus       = !$isSelf && (!$isLastAdministrator || !$isActive);
                $toggleActionLabel     = $isActive ? 'Deactivate' : 'Activate';
                $toggleActionClasses   = $isActive
                  ? 'bg-amber-500 hover:bg-amber-600 focus:ring-amber-200'
                  : 'bg-emerald-500 hover:bg-emerald-600 focus:ring-emerald-200';
                $toggleConfirmMessage  = $toggleActionLabel . ' account ' . $user->name . '?';
                $toggleDisabledReason  = null;
                if (! $canToggleStatus) {
                    $toggleDisabledReason = $isSelf
                    ? 'You cannot change your own account status from this page.'
                    : 'The last administrator cannot be deactivated.';
                }

                $passwordPanelId       = 'password-panel-' . $user->id;
                $canPromoteToHelpdesk = !in_array($normalizedRole, [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_HELPDESK], true);
                $canDemoteToDivision     = $normalizedRole === \App\Models\User::ROLE_HELPDESK;
                $canChangeRole           = !$isSelf;
                $hasRoleActions          = $canPromoteToHelpdesk || $canDemoteToDivision || $canChangeRole;
              @endphp

              <tr class="transition-colors duration-150 hover:bg-gray-50">
                <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-gray-900">{{ $user->name }}</td>
                <td class="whitespace-nowrap px-6 py-4 text-sm">{{ $user->email }}</td>
                <td class="whitespace-nowrap px-6 py-4">
                  <span id="role-label-{{ $user->id }}" class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-gray-700">{{ $roleLabel }}</span>
                </td>
                <td class="whitespace-nowrap px-6 py-4">
                  @php
                    $statusLabel = $isActive ? 'Active' : 'Inactive';
                  @endphp
                  <div class="flex items-center gap-3">
                    @if ($canToggleStatus)
                      <form
                        action="{{ route('superadmin.users.toggle-active', $user) }}"
                        method="POST"
                        data-confirm="{{ $toggleConfirmMessage }}"
                        data-status-toggle-form
                        class="inline-flex items-center"
                      >
                        @csrf
                        @method('PATCH')
                        <button
                          type="submit"
                          class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer items-center rounded-full border border-transparent transition focus:outline-none focus:ring-2 focus:ring-blue-200 focus:ring-offset-2 {{ $isActive ? 'bg-emerald-500' : 'bg-slate-300' }}"
                          role="switch"
                          aria-checked="{{ $isActive ? 'true' : 'false' }}"
                          data-status-toggle
                           title="{{ $toggleActionLabel }} account {{ $user->name }}"
                        >
                          <span class="sr-only">{{ $toggleActionLabel }} account {{ $user->name }}</span>
                          <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition {{ $isActive ? 'translate-x-5' : 'translate-x-1' }}"></span>
                        </button>
                        <span class="sr-only" data-status-toggle-label>{{ $statusLabel }}</span>
                      </form>
                    @elseif ($toggleDisabledReason)
                      <span class="text-xs font-medium text-slate-400" title="{{ $toggleDisabledReason }}">
                        {{ $isSelf ? 'Your account' : 'Last administrator' }}
                      </span>
                    @endif
                  </div>
                </td>

                <td class="whitespace-nowrap px-6 py-4">
                  <div class="flex w-full flex-wrap items-center justify-center gap-3">
                    {{-- Menu: Manage Data --}}
                    <div class="relative" data-action-menu>
                      <button
                        type="button"
                        class="inline-flex h-10 min-w-[150px] items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-2"
                        data-action-trigger aria-haspopup="true" aria-expanded="false"
                      >
                        Manage Data
                        <svg class="ml-2 h-4 w-4 text-slate-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                      </button>
                      <div class="action-menu absolute right-0 top-full z-30 mt-2 hidden w-52 rounded-xl border border-slate-200 bg-white p-3 text-sm shadow-xl" data-action-menu-panel>
                        <a href="{{ route('superadmin.users.show', $user) }}" class="block rounded-lg px-3 py-2 font-medium text-slate-600 transition hover:bg-slate-100">Details</a>
                        <a href="{{ route('superadmin.users.edit', $user) }}" class="mt-1 block rounded-lg px-3 py-2 font-semibold text-blue-600 transition hover:bg-blue-50">Edit</a>
                        @if (!$isSelf && !$isLastAdministrator)
                          <form action="{{ route('superadmin.users.destroy', $user) }}" method="POST" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex w-full items-center justify-between rounded-lg px-3 py-2 text-left font-semibold text-red-600 transition hover:bg-red-50" onclick="return confirm('Delete user {{ $user->name }}?');">
                              Delete
                              <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3m4 0H5"/></svg>
                            </button>
                          </form>
                        @endif
                      </div>
                    </div>

                    {{-- Menu: Manage Roles --}}
                    @if ($hasRoleActions)
                      <div class="relative" data-action-menu>
                        <button
                          type="button"
                          class="inline-flex h-10 min-w-[150px] items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-2"
                          data-action-trigger aria-haspopup="true" aria-expanded="false"
                        >
                           Manage Roles
                          <svg class="ml-2 h-4 w-4 text-slate-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                        </button>
                        <div class="action-menu absolute right-0 top-full z-30 mt-2 hidden w-60 rounded-xl border border-slate-200 bg-white p-3 text-sm shadow-xl" data-action-menu-panel>
                          @if ($canPromoteToHelpdesk)
                            <form action="{{ route('superadmin.users.promote', $user) }}" method="POST">
                              @csrf
                              <button type="submit" class="inline-flex w-full items-center justify-between rounded-lg px-3 py-2 text-left font-semibold text-emerald-600 transition hover:bg-emerald-50">
                                 Promote to Helpdesk
                                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7 7 7M5 21h14"/></svg>
                              </button>
                            </form>
                          @elseif ($canDemoteToDivision)
                            <form action="{{ route('superadmin.users.demote', $user) }}" method="POST">
                              @csrf
                              <button type="submit" class="inline-flex w-full items-center justify-between rounded-lg px-3 py-2 text-left font-semibold text-amber-600 transition hover:bg-amber-50">
                                 Move to Division Role
                                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7-7-7M19 3H5"/></svg>
                              </button>
                            </form>
                          @endif

                          @if ($canChangeRole)
                            <form action="{{ route('superadmin.users.change-role', $user) }}" method="POST" class="mt-3 space-y-2 border-t border-slate-100 pt-2" data-role-change-form data-user-id="{{ $user->id }}">
                              @csrf
                              @method('PATCH')

                               <label for="role-{{ $user->id }}" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">New Role</label>
                              <select
                                id="role-{{ $user->id }}"
                                name="role"
                                class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100"
                                data-role-change
                                data-role-label-target="role-label-{{ $user->id }}"
                                data-current-role="{{ $normalizedRole }}"
                              >
                                @foreach ($roleLabels as $value => $label)
                                  <option value="{{ $value }}" {{ $normalizedRole === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                              </select>
                            </form>
                          @endif
                        </div>
                      </div>
                    @endif

                    {{-- Menu: Status & Access --}}
                    <div class="relative" data-action-menu>
                      <button
                        type="button"
                        class="inline-flex h-10 min-w-[150px] items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-2"
                        data-action-trigger aria-haspopup="true" aria-expanded="false"
                      >
                         Status &amp; Access
                        <svg class="ml-2 h-4 w-4 text-slate-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                      </button>
                      <div class="action-menu absolute right-0 top-full z-30 mt-2 hidden w-56 rounded-xl border border-slate-200 bg-white p-3 text-sm shadow-xl" data-action-menu-panel>
                        @if ($toggleDisabledReason)
                          <span class="block rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-400" title="{{ $toggleDisabledReason }}">
                            {{ $isSelf ? 'Your account' : 'Last administrator' }}
                          </span>
                        @else
                          <p class="text-xs font-medium text-slate-400">
                            Use the status switch in the table to enable or disable the account.
                          </p>
                        @endif

                        <button
                          type="button"
                          class="mt-2 inline-flex w-full items-center justify-between rounded-lg px-3 py-2 text-left font-semibold text-blue-600 transition hover:bg-blue-50"
                          data-password-panel="{{ $passwordPanelId }}"
                          aria-controls="{{ $passwordPanelId }}"
                          aria-expanded="false"
                        >
                          Reset Password
                          <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 11c1.657 0 3-1.567 3-3.5S13.657 4 12 4 9 5.567 9 7.5 10.343 11 12 11zm0 0v10m-4 0h8"/></svg>
                        </button>
                      </div>
                    </div>
                  </div>

                  {{-- Password Panel --}}
                  <div id="{{ $passwordPanelId }}" class="password-panel hidden mt-3 w-full md:min-w-[28rem] md:max-w-[36rem] mx-auto rounded-2xl border border-slate-200 bg-white p-5 text-sm shadow-lg md:ml-0 md:mr-0 break-words whitespace-normal">
                    <form action="{{ route('superadmin.users.update-password', $user) }}" method="POST" class="flex flex-col gap-3">
                      @csrf
                      @method('PATCH')

                      <div class="space-y-2">
                        <label for="password-{{ $user->id }}" class="text-xs font-semibold uppercase tracking-wide text-slate-600">Password Baru</label>
                        <input type="password" name="password" id="password-{{ $user->id }}" minlength="8" autocomplete="new-password" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700 placeholder-slate-400 transition focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100" />
                      </div>

                      <div class="space-y-2">
                        <label for="password-confirm-{{ $user->id }}" class="text-xs font-semibold uppercase tracking-wide text-slate-600">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" id="password-confirm-{{ $user->id }}" minlength="8" autocomplete="new-password" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-700 placeholder-slate-400 transition focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100" />
                        <p class="text-xs text-slate-400">Minimal 8 karakter. Password baru berlaku segera setelah disimpan.</p>
                      </div>

                      <div class="flex flex-col gap-3 pt-2">
                        <div class="text-xs text-slate-400">Pastikan kedua field sama untuk mengaktifkan password baru.</div>
                        <div class="flex items-center justify-end gap-2">
                          <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-200">Simpan</button>
                          <button type="button" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-200" data-password-close="{{ $passwordPanelId }}">Batal</button>
                        </div>
                      </div>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">No users match the current filters. Reset the filters to see all records.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- Pagination --}}
      <div class="border-t border-gray-100 px-6 py-4">
        {{ $users->links() }}
      </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
  const SELECTORS = {
    menuWrapper: '[data-action-menu]',
    menuTrigger: '[data-action-trigger]',
    menuPanel:   '[data-action-menu-panel]',
    passTrigger: '[data-password-panel]',
    passClose:   '[data-password-close]'
  };

  const STATUS_SELECTORS = {
    form: '[data-status-toggle-form]',
    button: '[data-status-toggle]',
    label: '[data-status-toggle-label]'
  };

  const ROLE_SELECTORS = {
    select: '[data-role-change]'
  };

  function setExpanded(el, expanded) {
    if (!el) return;
    el.setAttribute('aria-expanded', String(expanded));
  }

  function toggleClass(el, cls, on) {
    if (!el) return;
    el.classList.toggle(cls, on);
  }

  function closeAllActionMenus(exceptWrapper) {
    document.querySelectorAll(SELECTORS.menuWrapper).forEach(wrapper => {
      if (exceptWrapper && wrapper === exceptWrapper) return;
      const trigger = wrapper.querySelector(SELECTORS.menuTrigger);
      const panel   = wrapper.querySelector(SELECTORS.menuPanel);
      toggleClass(panel, 'hidden', true);
      setExpanded(trigger, false);
    });
  }

  function bindStatusToggleForms() {
    document.querySelectorAll(STATUS_SELECTORS.form).forEach(form => {
      if (form.dataset.statusToggleReady === '1') return;
      form.dataset.statusToggleReady = '1';

      form.addEventListener('submit', function (event) {
        if (event.defaultPrevented) return;
        if (form.dataset.statusToggleSubmitting === '1') return;
        form.dataset.statusToggleSubmitting = '1';

        const toggleBtn = form.querySelector(STATUS_SELECTORS.button);
        if (toggleBtn) {
          toggleBtn.classList.add('opacity-70', 'cursor-not-allowed');
          toggleBtn.setAttribute('aria-disabled', 'true');
          toggleBtn.setAttribute('data-status-toggle-busy', '1');
        }

        const label = form.querySelector(STATUS_SELECTORS.label);
        if (label) {
          label.classList.add('opacity-70');
        }
      });
    });
  }

  bindStatusToggleForms();
  bindRoleChangeSelects();

  function getToastContainer() {
    let container = document.getElementById('global-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'global-toast-container';
      container.className = 'pointer-events-none fixed top-4 right-4 z-50 flex flex-col gap-2';
      document.body.appendChild(container);
    }
    return container;
  }

  function showToast(message, variant = 'success') {
    const container = getToastContainer();
    const toast = document.createElement('div');
    const baseClass = 'pointer-events-auto inline-flex min-w-[220px] max-w-xs items-start gap-2 rounded-xl border px-4 py-3 text-sm font-semibold shadow-lg transition duration-300';
    const variants = {
      success: 'border-green-200 bg-green-50 text-green-700',
      error: 'border-red-200 bg-red-50 text-red-700'
    };
    toast.className = `${baseClass} ${variants[variant] || variants.success}`;
    toast.textContent = message;
    container.appendChild(toast);

    requestAnimationFrame(() => {
      toast.classList.remove('opacity-0', 'translate-y-2');
    });

    setTimeout(() => {
      toast.classList.add('opacity-0', 'translate-y-2');
      toast.addEventListener('transitionend', () => toast.remove(), { once: true });
    }, 3500);
  }

  function updateRoleLabel(targetId, label) {
    if (!targetId) return;
    const labelEl = document.getElementById(targetId);
    if (labelEl) {
      labelEl.textContent = label;
    }
  }

  function submitRoleChange(select) {
    const form = select.closest('[data-role-change-form]');
    if (!form) return;

    const url = form.getAttribute('action');
    if (!url) return;

    const currentValue = select.dataset.currentRole;
    const nextValue = select.value;
    if (nextValue === currentValue) {
      return;
    }

    const formData = new FormData(form);
    formData.set('role', nextValue);

    select.disabled = true;
    select.classList.add('opacity-60', 'cursor-wait');

    fetch(url, {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      credentials: 'same-origin',
    })
      .then(async (response) => {
        if (!response.ok) {
          let message = 'Failed to update role.';
          try {
            const payload = await response.json();
            if (payload && payload.message) {
              message = payload.message;
            }
          } catch (_) {
            // ignore parse error
          }
          throw new Error(message);
        }
        return response.json();
      })
      .then((payload) => {
        const label = payload?.label || select.options[select.selectedIndex]?.text || nextValue;
        updateRoleLabel(select.dataset.roleLabelTarget, label);
        select.dataset.currentRole = nextValue;
        showToast(payload?.message || 'Role updated successfully.', 'success');
      })
      .catch((error) => {
        showToast(error.message || 'Failed to update role.', 'error');
        select.value = currentValue;
      })
      .finally(() => {
        select.disabled = false;
        select.classList.remove('opacity-60', 'cursor-wait');
      });
  }

  function bindRoleChangeSelects() {
    document.querySelectorAll(ROLE_SELECTORS.select).forEach((select) => {
      if (select.dataset.roleChangeReady === '1') return;
      select.dataset.roleChangeReady = '1';

      select.addEventListener('change', () => {
        submitRoleChange(select);
      });
    });
  }

  document.addEventListener('click', (evt) => {
    // Action menu toggle
    const actionTrigger = evt.target.closest(SELECTORS.menuTrigger);
    if (actionTrigger) {
      const wrapper = actionTrigger.closest(SELECTORS.menuWrapper);
      const panel   = wrapper?.querySelector(SELECTORS.menuPanel);
      if (!wrapper || !panel) return;

      const expanded = actionTrigger.getAttribute('aria-expanded') === 'true';
      if (expanded) {
        toggleClass(panel, 'hidden', true);
        setExpanded(actionTrigger, false);
      } else {
        closeAllActionMenus(wrapper);
        toggleClass(panel, 'hidden', false);
        setExpanded(actionTrigger, true);
      }
      evt.preventDefault();
      evt.stopPropagation();
      return;
    }

    // Close when clicking outside
    if (!evt.target.closest(SELECTORS.menuWrapper)) {
      closeAllActionMenus();
    }

    // Password panel open
    const passTrigger = evt.target.closest(SELECTORS.passTrigger);
    if (passTrigger) {
      closeAllActionMenus();
      const panelId = passTrigger.getAttribute('data-password-panel');
      const panel   = document.getElementById(panelId);
      if (!panel) return;

      const expanded = passTrigger.getAttribute('aria-expanded') === 'true';
      const next = !expanded;
      setExpanded(passTrigger, next);
      toggleClass(panel, 'hidden', !next);

      if (next) {
        const firstInput = panel.querySelector('input[type="password"]');
        if (firstInput) requestAnimationFrame(() => firstInput.focus());
      } else {
        panel.querySelectorAll('input[type="password"]').forEach(i => (i.value = ''));
      }
      return;
    }

    // Password panel close
    const closeBtn = evt.target.closest(SELECTORS.passClose);
    if (closeBtn) {
      const panelId = closeBtn.getAttribute('data-password-close');
      const panel   = document.getElementById(panelId);
      if (!panel) return;
      toggleClass(panel, 'hidden', true);
      panel.querySelectorAll('input[type="password"]').forEach(i => (i.value = ''));
      const triggerNode = document.querySelector(`${SELECTORS.passTrigger}[data-password-panel="${panelId}"]`);
      setExpanded(triggerNode, false);
    }
  });

  document.addEventListener('keydown', (evt) => {
    if (evt.key === 'Escape') closeAllActionMenus();
  });
})();
</script>
@endpush
