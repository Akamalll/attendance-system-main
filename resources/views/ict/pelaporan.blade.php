@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

@section('title', 'ICT Reporting')

@section('content')
<section class="space-y-4">
    <article class="overflow-hidden rounded-3xl border border-blue-100 bg-white shadow-xl">
        <div class="space-y-4 px-4 py-6 md:px-6">
            <header class="px-2 md:px-0">
                <h2 class="text-2xl font-semibold text-blue-900">ICT Task Reporting</h2>
            </header>

            @if(session('success'))
                <div class="flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-green-700 text-sm font-semibold shadow-sm">
                    <span class="mt-1 h-2 w-2 rounded-full bg-green-500"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-red-700 text-sm font-semibold shadow-sm">
                    <span class="mt-1 h-2 w-2 rounded-full bg-red-500"></span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(isset($summary))
                <div class="rounded-3xl border border-blue-50 bg-blue-50/60 px-4 py-4 shadow-sm md:px-5">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-blue-700">Statistics Summary</h3>
                    <section class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-2xl border border-blue-100 bg-white px-4 py-3 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Total Tasks</p>
                            <p class="mt-1 text-2xl font-bold text-blue-900">{{ $summary['total'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl border border-emerald-100 bg-white px-4 py-3 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Completed</p>
                            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $summary['completed'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl border border-amber-100 bg-white px-4 py-3 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">In Progress</p>
                            <p class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['in_progress'] ?? 0 }}</p>
                        </div>
                        <div class="rounded-2xl border border-rose-100 bg-white px-4 py-3 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">Canceled</p>
                            <p class="mt-1 text-2xl font-bold text-rose-600">{{ $summary['canceled'] ?? 0 }}</p>
                        </div>
                    </section>
                </div>
            @endif

            @if($entries->count())
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full table-auto text-sm text-gray-700 align-middle bg-white">
                            <thead class="bg-blue-100 text-blue-900 text-xs font-semibold uppercase tracking-wide">
                                <tr>
                                    <th scope="col" class="px-4 py-2 text-left" style="width: 45%;">Task Name</th>
                                    <th scope="col" class="px-4 py-2 text-center" style="width: 20%;">Completion Date</th>
                                    <th scope="col" class="px-4 py-2 text-center" style="width: 15%;">Status</th>
                                    <th scope="col" class="px-4 py-2 text-center" style="width: 20%;">Actions</th>
                                </tr>
                            </thead>
                            @foreach($entries as $entry)
                                @if(($entry['type'] ?? '') === 'group')
                                    @include('koor.pelaporan.partials.group', ['entry' => $entry])
                                @else
                                    @include('koor.pelaporan.partials.single', ['entry' => $entry])
                                @endif
                            @endforeach
                        </table>
                    </div>
                </div>
            @else
                <div class="rounded-2xl border border-blue-100 bg-white px-6 py-12 text-center shadow-sm">
                    <p class="text-base font-semibold text-gray-600">No tasks to display yet.</p>
                </div>
            @endif
        </div>
    </article>

    @if($entries->count() && $entries->hasPages())
        <nav aria-label="Pagination" class="mt-3 flex justify-center">
            {{ $entries->onEachSide(1)->links('vendor.pagination.tailwind') }}
        </nav>
    @endif
</section>
@endsection

@push('scripts')
<script>
(() => {
    const parseHTML = (html) => {
        const template = document.createElement('template');
        template.innerHTML = html.trim();
        return template.content.firstElementChild;
    };

    const formatFinishedDates = (root = document) => {
        const elements = root.querySelectorAll ? root.querySelectorAll('.finished-at') : [];
        elements.forEach((el) => {
            const ts = el.getAttribute('data-timestamp');
            if (!ts) {
                return;
            }
            const date = new Date(Number(ts) * 1000);
            if (Number.isNaN(date.getTime())) {
                return;
            }
            el.textContent = date.toLocaleDateString(undefined, {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
        });
    };

    const setExpansion = (entry, expanded) => {
        if (!entry) {
            return;
        }
        entry.dataset.expanded = expanded ? 'true' : 'false';

        const toggle = entry.querySelector('.task-toggle');
        if (toggle) {
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            const icon = toggle.querySelector('.task-toggle__icon');
            if (icon) {
                icon.classList.toggle('rotate-90', expanded);
            }
        }

        const detailRow = entry.querySelector('[data-subtasks-row]');
        if (detailRow) {
            if (expanded) {
                detailRow.removeAttribute('hidden');
                detailRow.classList.remove('hidden');
            } else {
                detailRow.classList.add('hidden');
                detailRow.setAttribute('hidden', 'hidden');
            }
        }
    };

    const bindEntry = (entry) => {
        if (!entry || entry.dataset.jsBound === '1') {
            return;
        }
        entry.dataset.jsBound = '1';

        const toggle = entry.querySelector('.task-toggle');
        if (toggle) {
            toggle.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (toggle.dataset._pdHandled === '1') {
                    delete toggle.dataset._pdHandled;
                    return;
                }
                const expanded = entry.dataset.expanded === 'true';
                setExpansion(entry, !expanded);
            });
        }

        const forms = entry.querySelectorAll('.task-status-form');
        forms.forEach((form) => {
            if (form.dataset.jsBound === '1') {
                return;
            }
            form.dataset.jsBound = '1';

            const toggles = form.querySelectorAll('.task-status-toggle');
            toggles.forEach((toggle) => {
                if (toggle.dataset.jsBound === '1') {
                    return;
                }
                toggle.dataset.jsBound = '1';
                toggle.addEventListener('change', () => {
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                });
                toggle.addEventListener('click', (event) => event.stopPropagation());
            });

            form.addEventListener('submit', (event) => {
                event.preventDefault();

                const expanded = entry.dataset.expanded === 'true';
                const formData = new FormData(form);
                if (!formData.has('view_context')) {
                    formData.append('view_context', 'pelaporan');
                }
                const method = (form.method || 'POST').toUpperCase();

                fetch(form.action, {
                    method,
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                })
                    .then((response) => {
                        if (!response.ok) {
                            throw new Error('Request failed');
                        }
                        return response.json();
                    })
                    .then((payload) => {
                        if (!payload || !payload.success || !payload.entry_id || !payload.html) {
                            throw new Error('Invalid response payload');
                        }

                        const currentEntry = document.querySelector(`[data-entry-id="${payload.entry_id}"]`);
                        const replacement = parseHTML(payload.html);

                        if (!currentEntry || !replacement) {
                            window.location.reload();
                            return;
                        }

                        currentEntry.replaceWith(replacement);
                        const updatedEntry = document.querySelector(`[data-entry-id="${payload.entry_id}"]`);
                        if (updatedEntry) {
                            setExpansion(updatedEntry, expanded);
                            bindEntry(updatedEntry);
                            formatFinishedDates(updatedEntry);
                        }
                    })
                    .catch(() => {
                        window.location.reload();
                    });
            });
        });
    };

    document.querySelectorAll('[data-entry-id]').forEach((entry) => {
        bindEntry(entry);
        formatFinishedDates(entry);
    });

    formatFinishedDates(document);
})();
</script>
@endpush
