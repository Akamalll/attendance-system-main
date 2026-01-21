<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'Dashboard')</title>
    <link href="https://fonts.googleapis.com/css?family=Plus+Jakarta+Sans:400&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css?family=Sansation:400&display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

    <script>
      tailwind.config = {
        theme: {
          extend: {
            fontFamily: {
              sans: ["Plus Jakarta Sans", "ui-sans-serif", "system-ui", "sans-serif"],
              display: ["Sansation", "ui-sans-serif", "system-ui", "sans-serif"],
            }
          }
        }
      }
    </script>
</head>
<body class="min-h-screen antialiased font-sans text-slate-800" style="background-color: #F6FAFF;">
    <style>
      /* Lightweight perf tweaks for instant-feel interactions (no visual change) */
      a, button, .action-btn, .check-button, .task-toggle, .subtask-action-btn {
        -webkit-tap-highlight-color: transparent;
        cursor: pointer;
        transition-duration: 120ms !important;
      }
      .task-toggle__icon { will-change: transform; }
      .action-btn, .check-button { will-change: transform, background-color, color, border-color; }
    </style>

    @php
        $role = Auth::check() ? Auth::user()->role : null;
        $isAdmin = $role === \App\Models\User::ROLE_ADMIN;
        $activeAdmin = $isAdmin ? request()->routeIs('superadmin.users.*') : false;
        $activeHome  = ! $isAdmin ? request()->routeIs('dashboard') : false;
        $navLinks = [];

        $koorLinks = [
            [
                'label' => 'Tasks',
                'href' => route('koor.progress'),
                'active' => request()->is('koor/progress*') || request()->routeIs('koor.progress') || request()->routeIs('tasks.*'),
            ],
            [
                'label' => 'Lending',
                'href' => route('koor.peminjaman.index'),
                'active' => request()->is('koor/peminjaman*') || request()->routeIs('koor.peminjaman.*'),
            ],
            [
                'label' => 'Inventory',
                'href' => route('koor.barang.index'),
                'active' => request()->is('koor/barang*') || request()->routeIs('koor.barang.*'),
            ],
            [
                'label' => 'Reports',
                'href' => route('koor.pelaporan'),
                'active' => request()->is('koor/pelaporan*') || request()->routeIs('koor.pelaporan'),
            ],
            [
                'label' => 'Export Reports',
                'href' => route('koor.reports.index'),
                'active' => request()->routeIs('koor.reports.index'),
                'children' => [
                    [
                        'label' => 'Task Report',
                        'href' => route('koor.reports.index'),
                        'active' => request()->routeIs('koor.reports.index'),
                    ],
                    [
                        'label' => 'Attendance Report',
                        'href' => route('koor.reports.attendance'),
                        'active' => request()->routeIs('koor.reports.attendance'),
                    ],
                ],
            ],
        ];

        if ($role === \App\Models\User::ROLE_HELPDESK) {
            $navLinks = $koorLinks;
        } elseif ($role === \App\Models\User::ROLE_USER) {
            $navLinks = [
                [
                    'label' => 'Home',
                    'href' => route('ict.dashboard'),
                    'active' => request()->routeIs('ict.dashboard'),
                ],
                [
                    'label' => 'Lending',
                    'href' => route('ict.peminjaman.list'),
                    'active' => request()->routeIs('ict.peminjaman.list'),
                ],
                [
                    'label' => 'Inventory',
                    'href' => route('ict.inventory'),
                    'active' => request()->routeIs('ict.inventory'),
                ],
                /*
                [
                    'label' => 'Reports',
                    'href' => route('ict.pelaporan'),
                    'active' => request()->routeIs('ict.pelaporan'),
                ],
                */
            ];
        } elseif ($isAdmin) {
            $navLinks = $koorLinks;
            $navLinks[] = [
                'label' => 'Settings',
                'href' => '#',
                'active' => request()->routeIs('superadmin.*') || request()->routeIs('presence.*'),
                'children' => [
                    [
                        'label' => 'Presence',
                        'href' => route('presence.settings'),
                        'active' => request()->routeIs('presence.*'),
                    ],
                    [
                        'label' => 'User Access',
                        'href' => route('superadmin.users.index'),
                        'active' => request()->routeIs('superadmin.*'),
                    ],
                ],
            ];
        }
    @endphp

    <header class="fixed inset-x-0 top-0 z-50 border-b border-black/5 bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-6 py-3">
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex items-center" aria-hidden="true">
                    <img src="{{ asset('image/pep-x-nobg.png') }}" alt="Pertamina EP Cepu" class="h-8 w-auto select-none pointer-events-none" />
                </span>
                <nav class="flex flex-wrap items-center gap-3 text-sm">
                    @if(! empty($navLinks))
                        @foreach($navLinks as $link)
                            @php
                                $children = $link['children'] ?? [];
                                $childActive = ! empty($children) ? collect($children)->contains(fn ($child) => $child['active'] ?? false) : false;
                                $linkActive = ($link['active'] ?? false) || $childActive;
                            @endphp

                            @if(! empty($children))
                                <div class="relative group">
                                    <a href="#"
                                       role="button"
                                       onclick="return false;"
                                       class="inline-flex items-center rounded-full px-4 py-2 ring-1 shadow-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1
                                              {{ $linkActive
                                                    ? 'bg-blue-600 text-white ring-transparent shadow'
                                                    : 'bg-white text-blue-600 ring-slate-200 hover:bg-blue-50 hover:text-blue-700 group-hover:bg-blue-50 group-hover:text-blue-700 group-focus-within:bg-blue-50 group-focus-within:text-blue-700' }}"
                                       aria-haspopup="true"
                                       aria-expanded="{{ $linkActive ? 'true' : 'false' }}">
                                        {{ $link['label'] }}
                                    </a>
                                    <div
                                        class="invisible absolute left-0 z-40 mt-2 w-56 rounded-xl border border-blue-50 bg-white/95 backdrop-blur-sm p-2 text-sm shadow-lg transition-all duration-150 transform opacity-0 -translate-y-1 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 group-focus-within:visible group-focus-within:opacity-100 group-focus-within:translate-y-0">
                                        @foreach($children as $child)
                                            <a href="{{ $child['href'] }}"
                                               class="block rounded-lg px-4 py-2 transition duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1
                                                      {{ ($child['active'] ?? false)
                                                            ? 'bg-blue-600 text-white shadow'
                                                            : 'text-slate-600 hover:bg-blue-50 hover:text-blue-700 focus-visible:bg-blue-50 focus-visible:text-blue-700' }}"
                                               @if($child['active'] ?? false) aria-current="page" @endif>
                                                {{ $child['label'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <a href="{{ $link['href'] }}"
                                   class="inline-flex items-center rounded-full px-4 py-2 ring-1 shadow-sm transition
                                          {{ $linkActive
                                                ? 'bg-blue-600 text-white ring-transparent shadow'
                                                : 'bg-white text-blue-600 ring-slate-200 hover:bg-blue-50 hover:text-blue-600' }}"
                                   @if($linkActive) aria-current="page" @endif>
                                   {{ $link['label'] }}
                                </a>
                            @endif
                        @endforeach
                    @endif

                    @if(empty($navLinks))
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex items-center gap-2 rounded-full px-4 py-2 ring-1 shadow-sm transition
                                  {{ ($activeAdmin || $activeHome)
                                        ? 'bg-blue-600 text-white ring-transparent shadow'
                                        : 'bg-white text-blue-600 ring-slate-200 hover:bg-blue-50 hover:text-blue-600' }}"
                           @if($activeAdmin || $activeHome) aria-current="page" @endif>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/10" aria-hidden="true">
                                <svg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><path d='M3 12L12 3l9 9'/><path d='M9 21V9h6v12'/></svg>
                            </span>
                            Home
                        </a>
                    @endif
                </nav>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <!-- Profile -->
                <button
                    id="openProfileModal"
                    class="inline-flex h-10 items-center gap-2 rounded-full bg-white px-4 text-sm font-semibold text-blue-600 shadow-md ring-1 ring-blue-100 transition
                           hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300 focus-visible:ring-offset-2"
                >
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-blue-500" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-8 0v2"/>
                            <circle cx="12" cy="11" r="4"/>
                        </svg>
                    </span>
                    <span>{{ Auth::user()->name }}</span>
                </button>

                <form method="POST" action="{{ route('logout') }}" class="m-0" data-confirm="Sign out from this session?">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex h-10 items-center gap-2 rounded-full bg-red-600 px-4 text-sm font-semibold text-white shadow-lg shadow-red-300/50 transition
                               hover:bg-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-300 focus-visible:ring-offset-2"
                    >
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/10" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                        </span>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    @php
        $contentWrapperClass = trim($__env->yieldContent('content_wrapper_class', 'max-w-7xl'));
    @endphp

    <!-- Page Content -->
    <main id="page" class="relative z-10">
        <div class="min-h-screen pt-16">
            <div class="mx-auto {{ $contentWrapperClass }} px-6 py-6">
                @yield('content')
            </div>
        </div>
    </main>

    <!-- Profile Modal -->
    <div
        id="modalProfileBg"
        class="fixed inset-0 z-[1000] hidden pointer-events-none flex items-center justify-center bg-black/30 p-4 overflow-y-auto opacity-0 transition-opacity duration-200"
        aria-hidden="true"
    >
        <div
            id="modalProfileBox"
            class="relative w-full max-w-md sm:max-w-lg transform rounded-xl bg-white p-6 opacity-0 scale-95 shadow-2xl transition-all duration-200"
        >
            <div class="mb-4 text-center">
                <span class="mx-auto mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-white text-blue-600 shadow">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-8 0v2"/>
                        <circle cx="12" cy="11" r="4"/>
                    </svg>
                </span>
            </div>

             <h2 class="mb-5 text-center font-display text-xl font-bold text-slate-800">Profile</h2>

            <div class="mb-6 flex flex-col gap-3">
                <div class="flex items-center gap-3 rounded-lg bg-slate-50 p-3 shadow-sm">
                    <span class="grid h-7 w-7 place-items-center text-blue-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-8 0v2"/><circle cx="12" cy="11" r="4"/></svg>
                    </span>
                    <span class="min-w-[80px] text-sm font-semibold text-blue-600">Name</span>
                    <span class="ml-auto text-right text-sm font-medium text-slate-800">{{ Auth::user()->name }}</span>
                </div>

                <div class="flex items-center gap-3 rounded-lg bg-slate-50 p-3 shadow-sm">
                    <span class="grid h-7 w-7 place-items-center text-blue-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    </span>
                    <span class="min-w-[80px] text-sm font-semibold text-blue-600">Email</span>
                    <span class="ml-auto text-right text-sm font-medium text-slate-800">{{ Auth::user()->email }}</span>
                </div>

                <div class="flex items-center gap-3 rounded-lg bg-slate-50 p-3 shadow-sm">
                    <span class="grid h-7 w-7 place-items-center text-blue-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21V8a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v11"/><path d="M9 13h6"/><path d="M9 17h6"/></svg>
                    </span>
                    <span class="min-w-[80px] text-sm font-semibold text-blue-600">Role</span>
                    @if($role === \App\Models\User::ROLE_ADMIN)
                        <a href="{{ route('superadmin.users.index') }}" class="ml-auto text-right text-sm font-medium text-blue-600 hover:text-blue-700 hover:underline">{{ \App\Models\User::displayRole(Auth::user()->role) }}</a>
                    @else
                        <span class="ml-auto text-right text-sm font-medium text-slate-800">{{ \App\Models\User::displayRole(Auth::user()->role) }}</span>
                    @endif
                </div>

                <div class="flex items-center gap-3 rounded-lg bg-slate-50 p-3 shadow-sm">
                    <span class="grid h-7 w-7 place-items-center text-blue-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </span>
                    <span class="min-w-[80px] text-sm font-semibold text-blue-600">Joined</span>
                    <span class="ml-auto text-right text-sm font-medium text-slate-800">{{ Auth::user()->created_at->format('d M Y') }}</span>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <button type="button" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-lg transition hover:bg-blue-700 hover:shadow-xl" onclick="goToProfileEdit()">
                    Edit Profile
                </button>
            </div>
        </div>
    </div>

    <script>
        // Modal helpers
        function openProfileModal() {
            const bg = document.getElementById('modalProfileBg');
            const box = document.getElementById('modalProfileBox');
            bg.classList.remove('hidden','pointer-events-none');
            bg.setAttribute('aria-hidden', 'false');
            requestAnimationFrame(() => {
                bg.classList.remove('opacity-0');
                box.classList.remove('opacity-0','scale-95');
            });
        }
        function closeProfileModal() {
            const bg = document.getElementById('modalProfileBg');
            const box = document.getElementById('modalProfileBox');
            bg.classList.add('opacity-0');
            box.classList.add('opacity-0','scale-95');
            setTimeout(()=>{ bg.classList.add('hidden','pointer-events-none'); bg.setAttribute('aria-hidden', 'true'); }, 200);
        }
        function goToProfileDetail() { closeProfileModal(); window.location.href = "{{ route('profile.edit') }}"; }
        function goToProfileEdit() { closeProfileModal(); window.location.href = "{{ route('profile.edit') }}"; }

        // Bind profile button (except when already on the profile edit page)
        @if (!request()->routeIs('profile.edit'))
            document.getElementById('openProfileModal').onclick = openProfileModal;
        @else
            document.getElementById('openProfileModal').onclick = function(e) { e.preventDefault(); };
        @endif

        // Close modal when clicking the backdrop or pressing Escape
        document.getElementById('modalProfileBg').onclick = function(e) { if (e.target === this) closeProfileModal(); };
        document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeProfileModal(); });

        // Confirm photo deletion (if delete buttons are present)
        function setupDeletePhotoConfirmation() {
            const deleteForm = document.getElementById('delete-task-photo-form');
            if (!deleteForm) return;
            const defaultMessage = 'This task photo will be permanently removed from this record. Continue?';
            const buttons = document.querySelectorAll('.delete-photo-btn');

            buttons.forEach(function (button) {
                if (button.dataset.confirmBound === '1') return;
                button.dataset.confirmBound = '1';
                button.removeAttribute('onclick');

                const message = button.getAttribute('data-confirm') || defaultMessage;
                button.dataset.confirm = message;

                button.addEventListener('click', function (event) {
                    event.preventDefault();
                    if (confirm(message)) deleteForm.submit();
                });
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', setupDeletePhotoConfirmation);
        } else {
            setupDeletePhotoConfirmation();
        }

        // Fast path: pointerdown to reduce perceived delay on toggles
        document.addEventListener('pointerdown', function (e) {
            const btn = e.target.closest('.task-toggle');
            if (!btn || e.button !== 0) return; // primary pointer only

            // mark to skip subsequent click
            btn.dataset._pdHandled = '1';

            const controlsId = btn.getAttribute('aria-controls');
            const row = document.getElementById(controlsId);
            if (!row) return;

            const expanded = btn.getAttribute('aria-expanded') === 'true';
            const nowExpanded = !expanded;

            btn.setAttribute('aria-expanded', String(nowExpanded));
            const tbody = btn.closest('tbody');
            if (tbody) tbody.dataset.expanded = String(nowExpanded);

            row.hidden = !nowExpanded;

            const icon = btn.querySelector('.task-toggle__icon');
            if (icon) {
                icon.classList.add('transform', 'transition-transform', 'duration-200');
                icon.classList.toggle('rotate-90', nowExpanded);
            }
        }, { passive: true });

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.task-toggle');
            if (!btn) return;

            // skip if already handled on pointerdown
            if (btn.dataset._pdHandled === '1') { delete btn.dataset._pdHandled; return; }

            const controlsId = btn.getAttribute('aria-controls');
            const row = document.getElementById(controlsId);
            if (!row) return;

            const expanded = btn.getAttribute('aria-expanded') === 'true';
            const nowExpanded = !expanded;

            btn.setAttribute('aria-expanded', String(nowExpanded));
            const tbody = btn.closest('tbody');
            if (tbody) tbody.dataset.expanded = String(nowExpanded);

            row.hidden = !nowExpanded;

            const icon = btn.querySelector('.task-toggle__icon');
            if (icon) {
                icon.classList.add('transform', 'transition-transform', 'duration-200');
                icon.classList.toggle('rotate-90', nowExpanded);
            }
        });

        // konfirmasi form dengan data-confirm
        (function attachLogoutConfirm(){
            document.querySelectorAll('form[data-confirm]').forEach(function (form) {
                if (form.dataset._confirmBound === '1') return;
                form.dataset._confirmBound = '1';
                form.addEventListener('submit', function (e) {
                    const msg = form.getAttribute('data-confirm') || 'Are you sure you want to log out?';
                    if (!confirm(msg)) e.preventDefault();
                });
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
