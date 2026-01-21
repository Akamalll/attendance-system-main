@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

@section('content')
<section class="space-y-6">
    <article class="overflow-hidden rounded-[14px] border border-blue-100 bg-white shadow-sm">
        <div class="px-4 pb-5 pt-4 md:px-6">
            <header class="mb-4">
                <h2 class="text-2xl font-semibold text-blue-900">Work Report Export</h2>
            </header>

            @php
                $taskQueryParams = array_filter($taskFilters['query'] ?? [], fn ($value) => $value !== null && $value !== '');
                $taskFilterExcelUrl = route('koor.reports.tasks.export_excel', $taskQueryParams);
            @endphp

            <form method="GET" class="rounded-2xl border border-blue-50 bg-blue-50/60 px-4 py-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">Start Date</span>
                        <input
                            type="date"
                            name="start_date"
                            value="{{ $taskFilters['start_date'] }}"
                            class="h-9 rounded-lg border border-blue-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                    </label>
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">End Date</span>
                        <input
                            type="date"
                            name="end_date"
                            value="{{ $taskFilters['end_date'] }}"
                            class="h-9 rounded-lg border border-blue-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                    </label>
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">Status</span>
                        <select
                            name="status"
                            class="h-9 rounded-lg border border-blue-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200">
                            @foreach($taskStatusOptions as $value => $label)
                                <option value="{{ $value }}" @selected($taskFilters['status'] === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-xs font-semibold uppercase tracking-wide text-blue-700">Search</span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $taskFilters['search'] }}"
                            placeholder="Work name or keyword"
                            class="h-9 rounded-lg border border-blue-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200" />
                    </label>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-full bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1">
                        Apply Filters
                    </button>
                    <a
                        href="{{ route('koor.reports.index') }}"
                        class="inline-flex items-center justify-center rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-200 focus-visible:ring-offset-1">
                        Reset
                    </a>
                    <a
                        href="{{ $taskFilterExcelUrl }}"
                        class="inline-flex items-center gap-2 rounded-full border border-emerald-300 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200 focus-visible:ring-offset-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16v4H4z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6M9 16h6" />
                        </svg>
                        Excel
                    </a>
                </div>
            </form>

            <div class="mt-6">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-blue-700">Statistics Summary</h3>
                <section class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-blue-100 bg-white px-4 py-3 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Total Work</p>
                        <p class="mt-1 text-2xl font-bold text-blue-900">{{ $taskSummary['total'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-100 bg-white px-4 py-3 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Completed</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $taskSummary['completed'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl border border-amber-100 bg-white px-4 py-3 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">In Progress</p>
                        <p class="mt-1 text-2xl font-bold text-amber-600">{{ $taskSummary['in_progress'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-2xl border border-rose-100 bg-white px-4 py-3 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">Canceled</p>
                        <p class="mt-1 text-2xl font-bold text-rose-600">{{ $taskSummary['canceled'] ?? 0 }}</p>
                    </div>
                </section>
            </div>

            <section class="mt-5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" class="h-4 w-4 rounded border border-slate-300 text-blue-600 focus:ring-2 focus:ring-blue-200" data-task-select-all />
                        <span>Select All</span>
                    </label>
                    <span class="hidden text-sm text-slate-500" data-selected-counter>
                        0 work items selected
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        data-task-export="pdf"
                        class="inline-flex items-center gap-2 rounded-full border border-blue-300 bg-blue-50 px-3 py-1.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16h8M8 12h4m7 8H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h7l7 7v8a1 1 0 0 1-1 1z" />
                        </svg>
                        PDF (Selected)
                    </button>
                    <a
                        href="{{ $taskFilterExcelUrl }}"
                        class="inline-flex items-center gap-2 rounded-full border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200 focus-visible:ring-offset-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4h16v4H4z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6M9 16h6" />
                        </svg>
                        Excel (All)
                    </a>
                </div>
            </section>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full table-auto text-sm text-slate-700">
                    <thead class="bg-blue-100 text-blue-800">
                        <tr class="text-center">
                            <th class="w-12 px-3 py-3 text-center">
                                <span class="sr-only">Select work item</span>
                            </th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">ID</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Work Name</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Status</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Progress</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Due Date</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">PIC</th>
                            <th class="px-3 py-3 text-center font-semibold uppercase tracking-wide">Last Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($taskEntries as $entry)
                            <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                                <td class="px-3 py-3 align-middle">
                                    <input
                                        type="checkbox"
                                        value="{{ $entry['id'] }}"
                                        class="h-4 w-4 rounded border border-slate-300 text-blue-600 focus:ring-2 focus:ring-blue-200"
                                        data-task-checkbox />
                                </td>
                                <td class="px-3 py-3 align-middle text-sm font-semibold text-slate-700">
                                    #{{ $entry['id'] }}
                                </td>
                                <td class="px-3 py-3 align-middle text-sm">
                                    <div class="flex flex-col items-start gap-1">
                                        <a href="{{ $entry['detail_url'] }}" class="font-semibold text-blue-700 underline-offset-4 hover:underline">
                                            {{ $entry['name'] }}
                                        </a>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-middle text-center">
                                    <span class="text-sm font-semibold {{ $entry['status_color'] }}">{{ $entry['status_label'] }}</span>
                                </td>
                                <td class="px-3 py-3 align-middle text-center">
                                    <span class="text-sm font-semibold text-slate-700">{{ $entry['progress'] }}%</span>
                                </td>
                                <td class="px-3 py-3 align-middle text-center">
                                    <span class="text-sm text-slate-700">{{ $entry['due_date_display'] }}</span>
                                </td>
                                <td class="px-3 py-3 align-middle text-center">
                                    <span class="text-sm text-slate-700">{{ $entry['pic_names'] }}</span>
                                </td>
                                <td class="px-3 py-3 align-middle text-center">
                                    <span class="text-sm text-slate-700">{{ $entry['updated_at_display'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-6 text-center text-sm text-slate-500">
                                    No work items were found for the current filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($taskEntries instanceof \Illuminate\Contracts\Pagination\Paginator)
                <div class="mt-4">
                    {{ $taskEntries->links() }}
                </div>
            @endif

            <form id="task-export-pdf-form" method="GET" action="{{ route('koor.reports.tasks.export_pdf') }}" class="hidden">
                @foreach($taskFilters['query'] as $key => $value)
                    @if($value !== null && $value !== '')
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <input type="hidden" name="task_ids" value="" data-task-export-ids="pdf">
            </form>
        </div>
    </article>

</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.history && typeof window.history.replaceState === 'function') {
        var search = window.location.search;
        if (search && search.length > 1) {
            var newUrl = window.location.pathname + window.location.hash;
            window.history.replaceState({}, document.title, newUrl);
        }
    }

    const selectAll = document.querySelector('[data-task-select-all]');
    const counter = document.querySelector('[data-selected-counter]');
    const rowCheckboxes = Array.from(document.querySelectorAll('[data-task-checkbox]'));
    const exportButtons = document.querySelectorAll('[data-task-export]');
    const pdfExportForm = document.getElementById('task-export-pdf-form');
    const pdfExportInput = pdfExportForm ? pdfExportForm.querySelector('[data-task-export-ids="pdf"]') : null;

    function buildUrlFromForm(form, overrides = {}) {
        const formData = new FormData(form);

        Object.entries(overrides).forEach(function ([key, value]) {
            if (value === null || value === undefined) {
                formData.delete(key);
            } else {
                formData.set(key, value);
            }
        });

        const params = new URLSearchParams();
        formData.forEach(function (value, key) {
            if ((value ?? '') !== '') {
                params.append(key, value);
            }
        });

        const query = params.toString();
        const action = form.getAttribute('action') || '';
        return query ? action + '?' + query : action;
    }

    function openPrintPreview(url) {
        if (!url) {
            return;
        }

        fetch(url, { credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.text();
            })
            .then(function (html) {
                const iframe = document.createElement('iframe');
                iframe.style.position = 'fixed';
                iframe.style.width = '0';
                iframe.style.height = '0';
                iframe.style.border = '0';
                iframe.style.opacity = '0';
                iframe.setAttribute('aria-hidden', 'true');
                document.body.appendChild(iframe);

                const iframeWindow = iframe.contentWindow;
                const iframeDocument = iframe.contentDocument || iframeWindow.document;

                let cleaned = false;
                const handleParentFocus = function () {
                    cleanup();
                };
                const handleAfterPrint = function () {
                    setTimeout(cleanup, 250);
                };
                const cleanup = function () {
                    if (cleaned) {
                        return;
                    }
                    cleaned = true;
                    try {
                        iframeWindow.removeEventListener('afterprint', handleAfterPrint);
                    } catch (error) {
                        // ignore
                    }
                    window.removeEventListener('focus', handleParentFocus);
                    iframe.remove();
                };

                window.addEventListener('focus', handleParentFocus);

                iframeWindow.addEventListener('afterprint', handleAfterPrint);

                iframe.addEventListener('load', function () {
                    try {
                        iframeWindow.focus();
                        iframeWindow.print();
                    } catch (error) {
                        cleanup();
                        if (typeof showToast === 'function') {
                            showToast('Unable to open the print dialog automatically.', 'error');
                        } else {
                            window.alert('Unable to open the print dialog automatically. Please try again.');
                        }
                    }
                });

                iframeDocument.open();
                iframeDocument.write(html);
                iframeDocument.close();

                setTimeout(function () {
                    if (!cleaned) {
                        cleanup();
                    }
                }, 120000);
            })
            .catch(function () {
                if (typeof showToast === 'function') {
                    showToast('Failed to display the PDF preview.', 'error');
                } else {
                    window.alert('Failed to display the PDF preview.');
                }
            });
    }

    function selectedIds() {
        return rowCheckboxes
            .filter(function (checkbox) { return checkbox.checked; })
            .map(function (checkbox) { return checkbox.value; });
    }

    function updateCounter() {
        const ids = selectedIds();
        const total = rowCheckboxes.length;

        if (counter) {
            if (ids.length > 0) {
                counter.textContent = ids.length + ' work items selected';
                counter.classList.remove('hidden');
            } else {
                counter.classList.add('hidden');
            }
        }

        if (selectAll) {
            selectAll.checked = total > 0 && ids.length === total;
            selectAll.indeterminate = ids.length > 0 && ids.length < total;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            const checked = selectAll.checked;
            rowCheckboxes.forEach(function (checkbox) {
                checkbox.checked = checked;
            });
            updateCounter();
        });
    }

    rowCheckboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateCounter);
    });

    exportButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const ids = selectedIds();

            if (!pdfExportForm || !pdfExportInput) {
                return;
            }

            if (ids.length === 0) {
            window.alert('Please select at least one work item before exporting.');
                return;
            }

            const url = buildUrlFromForm(pdfExportForm, { task_ids: ids.join(',') });
            openPrintPreview(url);
        });
    });

    document.querySelectorAll('[data-task-pdf-url]').forEach(function (button) {
        button.addEventListener('click', function () {
            const url = button.getAttribute('data-task-pdf-url');
            if (url && url !== '#') {
                openPrintPreview(url);
            }
        });
    });


    updateCounter();
});
</script>
@endpush
