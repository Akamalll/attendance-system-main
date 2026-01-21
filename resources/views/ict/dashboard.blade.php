@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

@section('title', 'ICT Dashboard')

@section('content')
<section class="space-y-4">
    <article class="overflow-hidden rounded-[14px] border border-blue-100 bg-white">
        <div class="px-4 pb-4 pt-3 md:px-6" data-filter-container>
            @php
                $filters = array_merge([
                    'start_date' => '',
                    'end_date' => '',
                    'status' => '',
                ], $filters ?? []);
                $search = $search ?? '';
                $statusOptions = [
                    '' => 'All Statuses',
                    \App\Models\Task::STATUS_ASSIGNED => 'Assigned',
                    \App\Models\Task::STATUS_ON_PROGRESS => 'In Progress',
                    \App\Models\Task::STATUS_SELESAI => 'Completed',
                    \App\Models\Task::STATUS_CANCELED => 'Canceled',
                ];
                $hasFilter = ($filters['start_date'] ?? '') !== '' || ($filters['end_date'] ?? '') !== '' || ($filters['status'] ?? '') !== '' || trim((string) $search) !== '';
                $filtersActive = ($hasFilterApplied ?? false) || $hasFilter;
            @endphp

            <header class="mb-3 space-y-4 px-2 md:px-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="pt-4 text-2xl font-semibold text-blue-900">ICT Work Dashboard</h2>
                </div>

                <form method="GET" class="space-y-3" data-filter-form>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-2 lg:grid-cols-5 lg:gap-2">
                        <div class="flex flex-col">
                            <label for="start_date" class="text-xs font-semibold uppercase tracking-wide text-blue-700">Start Date</label>
                            <input
                                type="date"
                                id="start_date"
                                name="start_date"
                                value="{{ $filters['start_date'] ?? '' }}"
                                class="mt-1 h-8 rounded-lg border border-blue-200 bg-white px-3 text-sm text-gray-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                        </div>
                        <div class="flex flex-col">
                            <label for="end_date" class="text-xs font-semibold uppercase tracking-wide text-blue-700">End Date</label>
                            <input
                                type="date"
                                id="end_date"
                                name="end_date"
                                value="{{ $filters['end_date'] ?? '' }}"
                                class="mt-1 h-8 rounded-lg border border-blue-200 bg-white px-3 text-sm text-gray-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                        </div>
                        <div class="flex flex-col">
                            <label for="status" class="text-xs font-semibold uppercase tracking-wide text-blue-700">Status</label>
                            <select
                                id="status"
                                name="status"
                                class="mt-1 h-8 rounded-lg border border-blue-200 bg-white px-3 text-sm text-gray-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200">
                                @foreach($statusOptions as $value => $label)
                                    <option value="{{ $value }}" {{ ($filters['status'] ?? '') === $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex flex-col md:col-span-2 lg:col-span-2">
                            <label for="task-search" class="text-xs font-semibold uppercase tracking-wide text-blue-700">Search</label>
                            <div class="mt-1 flex flex-col gap-2 md:flex-row md:items-center md:gap-2">
                                <div class="relative flex-1">
                                    <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-gray-400 transition peer-focus:text-gray-500">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="11" cy="11" r="7"></circle>
                                            <path d="m20 20-3.5-3.5"></path>
                                        </svg>
                                    </span>
                                    <input
                                        class="peer h-8 w-full rounded-lg border border-blue-200 bg-white py-1.5 pl-8 pr-4 text-sm text-gray-700 transition focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200 placeholder:text-[14px] placeholder:text-[#777777]"
                                        type="search"
                                        name="q"
                                        id="task-search"
                                        value="{{ $search }}"
                                        data-filter-search
                                        placeholder="Search work by name"
                                    />
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="submit" name="apply" value="1" data-filter-apply-button class="inline-flex h-8 items-center justify-center rounded-lg bg-blue-600 px-3 text-sm font-semibold text-white shadow transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200">
                                        Apply
                                    </button>
                                    @if($hasFilter || ($hasFilterApplied ?? false))
                                        <a href="{{ route('ict.dashboard') }}" class="inline-flex h-8 items-center justify-center rounded-lg border border-blue-200 px-3 text-sm font-semibold text-blue-600 transition hover:border-blue-300 hover:text-blue-700">
                                            Reset
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                @if(isset($summary))
                    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-2xl border border-blue-100 bg-white px-4 py-3 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Total Work</p>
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
                @endif
            </header>

            @if(session('success'))
                <div class="mt-3 flex items-start gap-3 rounded border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">
                    <span class="mt-1 h-2 w-2 rounded-full bg-green-500"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mt-3 flex items-start gap-3 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                    <span class="mt-1 h-2 w-2 rounded-full bg-red-500"></span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($entries->count())
                <div class="pt-3 overflow-hidden rounded border-b border-blue-100 bg-white" data-table-wrapper>
                    <div class="overflow-x-auto">
                        <table class="min-w-full table-auto border-collapse bg-white text-sm text-gray-700 align-middle rounded-[14px] overflow-hidden">
                            <colgroup>
                                <col style="width: 25%;" />
                                <col style="width: 50%;" />
                                <col style="width: 25%;" />
                            </colgroup>
                            <thead class="bg-blue-100 text-blue-800">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-base font-semibold first:rounded-tl-[14px]">Work</th>
                                    <th scope="col" class="px-6 py-3 text-center text-base font-semibold">Progress</th>
                                    <th scope="col" class="px-6 py-3 text-center text-base font-semibold last:rounded-tr-[14px]">Status</th>
                                </tr>
                            </thead>
                            @foreach($entries as $entry)
                                @php
                                    /** @var \App\Models\Task $task */
                                    $task = $entry['task'];
                                    $statusKey = \App\Models\Task::canonicalStatus($task->status);
                                    $statusLabelMap = [
                                        \App\Models\Task::STATUS_ASSIGNED => 'Assigned',
                                        \App\Models\Task::STATUS_ON_PROGRESS => 'In Progress',
                                        \App\Models\Task::STATUS_SELESAI => 'Completed',
                                        \App\Models\Task::STATUS_CANCELED => 'Canceled',
                                    ];
                                    $canonicalStatus = \App\Models\Task::canonicalStatus($statusKey);
                                    $statusLabel = $statusLabelMap[$canonicalStatus] ?? \App\Models\Task::displayStatusLabel($canonicalStatus);
                                    $progressPercent = (int) $entry['progress'];
                                    $isCompleted = (bool) $entry['is_completed'];

                                    $statusTextClasses = [
                                        \App\Models\Task::STATUS_SELESAI => 'text-green-600',
                                        \App\Models\Task::STATUS_ON_PROGRESS => 'text-yellow-600',
                                        \App\Models\Task::STATUS_ASSIGNED => 'text-red-600',
                                    ];

                                    $statusTextClass = $statusTextClasses[$statusKey] ?? 'text-gray-700';

                                @endphp
                                @php
                                    $searchTerm = \Illuminate\Support\Str::lower(trim((string) ($entry['search_term'] ?? $task->nama ?? '')));
                                @endphp
                                <tbody class="border-t border-blue-100 first:border-t-0" data-search-term="{{ e($searchTerm) }}">
                                    <tr class="entry-row bg-white transition-colors duration-200 hover:bg-blue-50">
                                        <td class="px-6 py-2 align-middle">
                                            <div class="flex items-start">
                                                <a href="{{ route('tasks.show', $task) }}"
                                                   class="text-sm font-semibold leading-snug text-blue-600 transition hover:text-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300 focus-visible:ring-offset-2"
                                                   title="{{ $task->nama }}">
                                                    {{ $task->nama }}
                                                </a>
                                            </div>
                                        </td>
                                        <td class="px-6 py-2 align-middle">
                                            <div class="mx-auto flex w-full max-w-[340px] items-center gap-3 text-[11px] font-semibold">
                                                <div class="h-2 flex-1 rounded-full bg-blue-100">
                                                    <div class="h-full rounded-full bg-gradient-to-r from-blue-400 via-blue-500 to-blue-600 transition-all duration-300" style="width: {{ min($progressPercent, 100) }}%;"></div>
                                                </div>
                                                <span class="min-w-[38px] text-right text-blue-700">{{ $progressPercent }}%</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-2 align-middle">
                                            <div class="flex items-center justify-center">
                                                <span class="text-sm font-semibold {{ $statusTextClass }}">
                                                    {{ $statusLabel }}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            @endforeach
                        </table>
                    </div>
                    <div class="hidden py-6 text-center text-sm text-gray-500" data-table-no-results>
                        No work matches the current search.
                    </div>
                </div>
            @else
                <div class="rounded border border-blue-100 bg-white px-6 py-12 text-center">
                    @if($filtersActive)
                        <p class="text-base font-semibold text-gray-600">No work matches the applied filters.</p>
                    @else
                        <p class="text-base font-semibold text-gray-600">No work is available yet.</p>
                    @endif
                </div>
            @endif
        </div>
    </article>

    @if($entries->count() && $entries->hasPages())
        <nav aria-label="Pagination" class="mt-4 flex justify-center">
            <div class="mx-auto flex w-full max-w-3xl flex-col gap-3 rounded-[14px] border border-blue-100 bg-white px-4 py-3 text-sm text-gray-600 md:flex-row md:items-center md:justify-between">
                <p class="text-center md:text-left">
                    Showing {{ $entries->firstItem() }}&ndash;{{ $entries->lastItem() }} of {{ $entries->total() }} work items
                </p>
                <div class="flex justify-center md:justify-end">
                    {{ $entries->onEachSide(1)->links('vendor.pagination.tailwind') }}
                </div>
            </div>
        </nav>
@endif
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const containers = document.querySelectorAll('[data-filter-container]');

    containers.forEach((container) => {
        const form = container.querySelector('[data-filter-form]');
        if (!form) {
            return;
        }

        const searchInput = form.querySelector('[data-filter-search]');
        const tableWrapper = container.querySelector('[data-table-wrapper]');
        const noResults = container.querySelector('[data-table-no-results]');
        const table = tableWrapper ? tableWrapper.querySelector('table') : null;

        if (!searchInput || !tableWrapper || !table) {
            return;
        }

        const entryNodes = Array.from(tableWrapper.querySelectorAll('[data-search-term]'));

        const applyFilter = () => {
            const rawValue = searchInput.value || '';
            const tokens = rawValue
                .toLowerCase()
                .split(/\s+/)
                .map((token) => token.trim())
                .filter((token) => token.length > 0);

            let visibleCount = 0;

            entryNodes.forEach((entry) => {
                const term = (entry.getAttribute('data-search-term') || '').toLowerCase();
                const matches = tokens.length === 0 || tokens.every((token) => term.includes(token));
                entry.hidden = !matches;
                entry.classList.toggle('hidden', !matches);

                if (matches) {
                    visibleCount += 1;
                }
            });

            const hideTable = visibleCount === 0;
            table.hidden = hideTable;
            table.classList.toggle('hidden', hideTable);

            if (noResults) {
                const showNoResults = visibleCount === 0;
                noResults.hidden = !showNoResults;
                noResults.classList.toggle('hidden', !showNoResults);
            }
        };

        searchInput.addEventListener('input', applyFilter);
        searchInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
            }
        });

        applyFilter();
    });
});
</script>
@endpush
