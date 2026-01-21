@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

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
                ];
                $hasFilter = ($filters['start_date'] ?? '') !== '' || ($filters['end_date'] ?? '') !== '' || ($filters['status'] ?? '') !== '' || $search !== '';
            @endphp

            <header class="mb-3 space-y-4 px-2 md:px-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-2xl font-semibold text-blue-900">Work Dashboard</h2>
                    <a href="{{ route('tasks.create') }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200 focus-visible:ring-offset-1">
                        <span class="sr-only">Create Work</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                    </a>
                </div>

                <form method="GET" data-filter-form>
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
                                    @if($hasFilter)
                                        <a href="{{ route('koor.progress') }}" class="inline-flex h-8 items-center justify-center rounded-lg border border-blue-200 px-3 text-sm font-semibold text-blue-600 transition hover:border-blue-300 hover:text-blue-700">
                                            Reset
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <p class="text-sm text-gray-600">
                    <span>Total Work: <span class="font-semibold text-gray-800">{{ $summary['total'] }}</span></span>
                    <span class="mx-2 text-gray-400">|</span>
                    <span>Completed: <span class="font-semibold text-gray-800">{{ $summary['completed'] }}</span></span>
                    <span class="mx-2 text-gray-400">|</span>
                    <span>Canceled: <span class="font-semibold text-gray-800">{{ $summary['canceled'] ?? 0 }}</span></span>
                    <span class="mx-2 text-gray-400">|</span>
                    <span>In Progress: <span class="font-semibold text-gray-800">{{ $summary['pending'] }}</span></span>
                    <span class="mx-2 text-gray-400">|</span>
                    <span>Average Progress: <span class="font-semibold text-gray-800">{{ $summary['average_progress'] }}%</span></span>
                </p>
            </header>

            @if(session('success'))
                <div class="mb-4 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
                    {{ session('error') }}
                </div>
            @endif

            @if($entries->count())
                <div class="pt-3" data-table-wrapper>
                    <div class="overflow-x-auto">
                        <table class="min-w-full table-auto bg-white text-sm text-slate-700 align-middle">
                            <colgroup>
                                <col class="w-[28%]" />
                                <col class="w-[18%]" />
                                <col class="w-[18%]" />
                                <col class="w-[18%]" />
                                @if(!empty($canManageTasks))
                                    <col class="w-[18%]" />
                                @endif
                            </colgroup>
                            <thead class="bg-blue-100 text-blue-800">
                                <tr>
                                    <th scope="col" class="px-5 py-4 text-left text-sm font-semibold uppercase tracking-wide first:rounded-tl-[14px]">Work</th>
                                    <th scope="col" class="px-5 py-4 text-center text-sm font-semibold uppercase tracking-wide">Due Date</th>
                                    <th scope="col" class="px-5 py-4 text-center text-sm font-semibold uppercase tracking-wide">Progress</th>
                                    <th scope="col" class="px-5 py-4 text-center text-sm font-semibold uppercase tracking-wide {{ empty($canManageTasks) ? 'last:rounded-tr-[14px]' : '' }}">Status</th>
                                    @if(!empty($canManageTasks))
                                        <th scope="col" class="px-5 py-4 text-center text-sm font-semibold uppercase tracking-wide last:rounded-tr-[14px]">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            @foreach($entries as $entry)
                                @if(($entry['type'] ?? 'single') === 'group')
                                    @include('koor.progress.partials.group', [
                                        'entry' => $entry,
                                        'canManageTasks' => $canManageTasks ?? false,
                                    ])
                                @else
                                    @include('koor.progress.partials.single', [
                                        'entry' => $entry,
                                        'canManageTasks' => $canManageTasks ?? false,
                                    ])
                                @endif
                            @endforeach
                        </table>
                    </div>
                </div>
                <div class="hidden py-6 text-center text-sm text-gray-500" data-table-no-results>
                    No work matches the current search.
                </div>
            @else
                <div class="rounded border border-blue-100 bg-white px-6 py-12 text-center">
                    <p class="text-base font-semibold text-gray-600">
                        {{ $hasFilter ? 'No work items match the applied filters.' : 'No work items are available yet.' }}
                    </p>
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

@if(!empty($canManageTasks))
    <div
        id="cancel-task-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cancel-task-modal-title">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 id="cancel-task-modal-title" class="text-lg font-semibold text-slate-900">Cancel Work</h3>
                    <p class="mt-1 text-sm text-slate-600">
                        Provide a reason for canceling
                        <span data-cancel-task-name class="font-semibold text-slate-800"></span>.
                    </p>
                </div>
                <button
                    type="button"
                    class="inline-flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 p-0 text-slate-500 transition hover:bg-slate-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-200 focus-visible:ring-offset-1"
                    data-cancel-modal-close
                    aria-label="Close Cancel Work modal">
                    <svg xmlns="http://www.w3.org/2000/svg" class="block h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </div>
            <div class="mt-5 space-y-2">
                <label for="cancel-task-reason" class="text-sm font-semibold text-slate-700">Cancellation Reason</label>
                <textarea
                    id="cancel-task-reason"
                    data-cancel-reason-input
                    rows="4"
                    maxlength="2000"
                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    placeholder="Describe why this work should be canceled"></textarea>
                <p data-cancel-error class="hidden text-sm font-semibold text-red-600"></p>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button
                    type="button"
                    data-cancel-modal-close
                    class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-200 focus-visible:ring-offset-1">
                    Close
                </button>
                <button
                    type="button"
                    data-cancel-modal-confirm
                    class="inline-flex items-center justify-center rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-200 focus-visible:ring-offset-1">
                    Confirm
                </button>
            </div>
        </div>
    </div>

    <div
        id="delete-task-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-task-modal-title">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 id="delete-task-modal-title" class="text-lg font-semibold text-slate-900">Delete Work</h3>
                    <p class="mt-1 text-sm text-slate-600">
                        Type <span class="font-semibold text-slate-800">DELETE</span> to confirm the deletion of
                        <span data-delete-task-name class="font-semibold text-slate-800"></span>.
                    </p>
                </div>
                <button
                    type="button"
                    class="inline-flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 p-0 text-slate-500 transition hover:bg-slate-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-200 focus-visible:ring-offset-1"
                    data-delete-modal-close
                    aria-label="Close Delete Work modal">
                    <svg xmlns="http://www.w3.org/2000/svg" class="block h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </div>
            <div class="mt-5 space-y-2">
                <label for="delete-task-confirmation" class="text-sm font-semibold text-slate-700">Confirmation</label>
                <input
                    id="delete-task-confirmation"
                    type="text"
                    data-delete-confirmation-input
                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 focus:border-red-400 focus:outline-none focus:ring-2 focus:ring-red-200"
                    placeholder="Type DELETE here">
                <p data-delete-error class="hidden text-sm font-semibold text-red-600"></p>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button
                    type="button"
                    data-delete-modal-close
                    class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-200 focus-visible:ring-offset-1">
                    Close
                </button>
                <button
                    type="button"
                    data-delete-modal-confirm
                    class="inline-flex items-center justify-center rounded-full bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-200 focus-visible:ring-offset-1">
                    Delete
                </button>
            </div>
        </div>
    </div>
@endif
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

document.addEventListener('DOMContentLoaded', function () {
    const toastContainerId = 'global-toast-container';
    const busyClasses = ['opacity-60', 'pointer-events-none', 'cursor-not-allowed'];

    function getToastContainer() {
        let container = document.getElementById(toastContainerId);
        if (!container) {
            container = document.createElement('div');
            container.id = toastContainerId;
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
            success: 'border-emerald-200 bg-emerald-50 text-emerald-700',
            error: 'border-red-200 bg-red-50 text-red-700',
        };
        toast.className = `${baseClass} ${variants[variant] || variants.success} opacity-0 translate-y-2`;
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
    const CANCEL_REASON_LIMIT = 2000;

    function setButtonDisabled(button, disabled) {
        if (!button) return;
        button.disabled = disabled;
        button.classList.toggle('opacity-60', disabled);
        button.classList.toggle('pointer-events-none', disabled);
        button.classList.toggle('cursor-not-allowed', disabled);
    }

    const exportButton = document.querySelector('[data-export-excel]');
    if (exportButton) {
        const url = exportButton.getAttribute('data-export-url');

        exportButton.addEventListener('click', async function (event) {
            event.preventDefault();

            if (!url || exportButton.dataset.loading === '1') {
                return;
            }

            exportButton.dataset.loading = '1';
            exportButton.setAttribute('aria-busy', 'true');
            exportButton.classList.add(...busyClasses);

            try {
                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                    },
                    credentials: 'same-origin'
                });

                if (!response.ok) {
                    let message = 'Excel export failed.';
                    const contentType = response.headers.get('Content-Type') || '';

                    if (contentType.includes('application/json')) {
                        try {
                            const payload = await response.json();
                            if (payload && typeof payload.message === 'string' && payload.message.trim() !== '') {
                                message = payload.message;
                            }
                        } catch (jsonError) {
                            // ignore parse error
                        }
                    } else {
                        try {
                            const text = await response.text();
                            if (text && text.trim() !== '') {
                                message = text.trim();
                            }
                        } catch (textError) {
                            // ignore parse error
                        }
                    }

                    throw new Error(message);
                }

                const blob = await response.blob();
                const filename = response.headers.get('X-Export-Filename') || `export-work-${Date.now()}.xlsx`;
                const downloadUrl = window.URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = downloadUrl;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                setTimeout(() => {
                    window.URL.revokeObjectURL(downloadUrl);
                    link.remove();
                }, 1600);

                showToast('Excel exported successfully.', 'success');
            } catch (error) {
                const message = error && error.message ? error.message : 'Excel export failed.';
                showToast(message, 'error');
            } finally {
                exportButton.dataset.loading = '0';
                exportButton.removeAttribute('aria-busy');
                exportButton.classList.remove(...busyClasses);
            }
        });
    }

    const cancelModal = document.getElementById('cancel-task-modal');
    const cancelTaskNameLabel = cancelModal ? cancelModal.querySelector('[data-cancel-task-name]') : null;
    const cancelReasonInput = cancelModal ? cancelModal.querySelector('[data-cancel-reason-input]') : null;
    const cancelErrorMessage = cancelModal ? cancelModal.querySelector('[data-cancel-error]') : null;
    const cancelCloseButtons = cancelModal ? cancelModal.querySelectorAll('[data-cancel-modal-close]') : [];
    const cancelConfirmButton = cancelModal ? cancelModal.querySelector('[data-cancel-modal-confirm]') : null;

    const deleteModal = document.getElementById('delete-task-modal');
    const deleteTaskNameLabel = deleteModal ? deleteModal.querySelector('[data-delete-task-name]') : null;
    const deleteConfirmationInput = deleteModal ? deleteModal.querySelector('[data-delete-confirmation-input]') : null;
    const deleteErrorMessage = deleteModal ? deleteModal.querySelector('[data-delete-error]') : null;
    const deleteCloseButtons = deleteModal ? deleteModal.querySelectorAll('[data-delete-modal-close]') : [];
    const deleteConfirmButton = deleteModal ? deleteModal.querySelector('[data-delete-modal-confirm]') : null;

    let activeModal = null;
    let activeCancelForm = null;
    let activeDeleteForm = null;

    function openModal(modal) {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        activeModal = modal;
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');

        if (modal === cancelModal) {
            activeCancelForm = null;
            if (cancelReasonInput) {
                cancelReasonInput.value = '';
            }
            if (cancelErrorMessage) {
                cancelErrorMessage.textContent = '';
                cancelErrorMessage.classList.add('hidden');
            }
        } else if (modal === deleteModal) {
            activeDeleteForm = null;
            if (deleteConfirmationInput) {
                deleteConfirmationInput.value = '';
            }
            if (deleteErrorMessage) {
                deleteErrorMessage.textContent = '';
                deleteErrorMessage.classList.add('hidden');
            }
            if (deleteConfirmButton) {
                setButtonDisabled(deleteConfirmButton, true);
            }
        }

        if (activeModal === modal) {
            activeModal = null;
            document.body.classList.remove('overflow-hidden');
        }
    }

    function focusElement(element) {
        if (!element) return;
        requestAnimationFrame(() => {
            try {
                element.focus({ preventScroll: true });
            } catch (error) {
                element.focus();
            }
        });
    }

    function handleCancelConfirm() {
        if (!activeCancelForm) {
            return;
        }

        if (!cancelReasonInput) {
            activeCancelForm.submit();
            closeModal(cancelModal);
            return;
        }

        const reason = cancelReasonInput.value.trim();

        if (reason === '') {
            if (cancelErrorMessage) {
                cancelErrorMessage.textContent = 'Cancellation reason is required.';
                cancelErrorMessage.classList.remove('hidden');
            }
            cancelReasonInput.focus();
            return;
        }

        if (reason.length > CANCEL_REASON_LIMIT) {
            if (cancelErrorMessage) {
                cancelErrorMessage.textContent = `Cancellation reason must not exceed ${CANCEL_REASON_LIMIT} characters.`;
                cancelErrorMessage.classList.remove('hidden');
            }
            cancelReasonInput.focus();
            return;
        }

        if (cancelErrorMessage) {
            cancelErrorMessage.textContent = '';
            cancelErrorMessage.classList.add('hidden');
        }

        const reasonField = activeCancelForm.querySelector('input[name="cancel_reason"]');
        if (reasonField) {
            reasonField.value = reason;
        }

        closeModal(cancelModal);
        activeCancelForm.submit();
    }

    function handleDeleteConfirm() {
        if (!activeDeleteForm) {
            return;
        }

        if (!deleteConfirmationInput) {
            const confirmationField = activeDeleteForm.querySelector('input[name="confirmation"]');
            if (confirmationField) {
                confirmationField.value = 'DELETE';
            }
            closeModal(deleteModal);
            activeDeleteForm.submit();
            return;
        }

        const confirmationValue = deleteConfirmationInput.value.trim().toUpperCase();

        if (confirmationValue !== 'DELETE') {
            if (deleteErrorMessage) {
                deleteErrorMessage.textContent = 'Please type DELETE to continue.';
                deleteErrorMessage.classList.remove('hidden');
            }
            deleteConfirmationInput.focus();
            return;
        }

        if (deleteErrorMessage) {
            deleteErrorMessage.textContent = '';
            deleteErrorMessage.classList.add('hidden');
        }

        const confirmationField = activeDeleteForm.querySelector('input[name="confirmation"]');
        if (confirmationField) {
            confirmationField.value = 'DELETE';
        }

        closeModal(deleteModal);
        activeDeleteForm.submit();
    }

    if (cancelModal) {
        cancelModal.addEventListener('click', function (event) {
            if (event.target === cancelModal) {
                closeModal(cancelModal);
            }
        });
        cancelCloseButtons.forEach((button) => {
            button.addEventListener('click', function () {
                closeModal(cancelModal);
            });
        });
        if (cancelConfirmButton) {
            cancelConfirmButton.addEventListener('click', handleCancelConfirm);
        }
    }

    if (deleteModal) {
        deleteModal.addEventListener('click', function (event) {
            if (event.target === deleteModal) {
                closeModal(deleteModal);
            }
        });
        deleteCloseButtons.forEach((button) => {
            button.addEventListener('click', function () {
                closeModal(deleteModal);
            });
        });
        if (deleteConfirmButton) {
            deleteConfirmButton.addEventListener('click', handleDeleteConfirm);
            setButtonDisabled(deleteConfirmButton, true);
        }
        if (deleteConfirmationInput) {
            deleteConfirmationInput.addEventListener('input', function () {
                const value = deleteConfirmationInput.value.trim().toUpperCase();
                const matches = value === 'DELETE';
                if (deleteErrorMessage) {
                    deleteErrorMessage.textContent = '';
                    deleteErrorMessage.classList.add('hidden');
                }
                setButtonDisabled(deleteConfirmButton, !matches);
            });
        }
    }

    document.addEventListener('click', function (event) {
        const cancelTrigger = event.target.closest('[data-open-cancel-modal]');
        if (cancelTrigger && cancelModal) {
            event.preventDefault();

            const formId = cancelTrigger.getAttribute('data-form-id');
            const form = formId ? document.getElementById(formId) : cancelTrigger.closest('form');
            if (!form) {
                return;
            }

            activeCancelForm = form;
            const taskName = cancelTrigger.getAttribute('data-task-name') || 'this work';
            if (cancelTaskNameLabel) {
                cancelTaskNameLabel.textContent = taskName;
            }
            if (cancelErrorMessage) {
                cancelErrorMessage.textContent = '';
                cancelErrorMessage.classList.add('hidden');
            }
            if (cancelReasonInput) {
                cancelReasonInput.value = '';
            }

            openModal(cancelModal);
            focusElement(cancelReasonInput);
            return;
        }

        const deleteTrigger = event.target.closest('[data-open-delete-modal]');
        if (deleteTrigger && deleteModal) {
            event.preventDefault();

            const formId = deleteTrigger.getAttribute('data-form-id');
            const form = formId ? document.getElementById(formId) : deleteTrigger.closest('form');
            if (!form) {
                return;
            }

            activeDeleteForm = form;
            const taskName = deleteTrigger.getAttribute('data-task-name') || 'this work';
            if (deleteTaskNameLabel) {
                deleteTaskNameLabel.textContent = taskName;
            }
            if (deleteErrorMessage) {
                deleteErrorMessage.textContent = '';
                deleteErrorMessage.classList.add('hidden');
            }
            if (deleteConfirmationInput) {
                deleteConfirmationInput.value = '';
            }
            if (deleteConfirmButton) {
                setButtonDisabled(deleteConfirmButton, true);
            }

            openModal(deleteModal);
            focusElement(deleteConfirmationInput);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && activeModal) {
            event.preventDefault();
            closeModal(activeModal);
        }
    });
});
</script>
@endpush
