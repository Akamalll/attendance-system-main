@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

@section('content')
<section class="space-y-4">
    <article class="overflow-hidden rounded-3xl border border-blue-100 bg-white shadow-xl">
        <div class="space-y-4 px-4 py-6 md:px-6">
            <header class="px-2 md:px-0">
                <h2 class="text-2xl font-semibold text-blue-900">Work Reports</h2>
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

            @if($entries->count())
                <div class="overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full table-fixed bg-white text-sm text-gray-700 align-middle">
                            <thead class="bg-blue-100 text-blue-900 text-xs font-semibold uppercase tracking-wide">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-center align-middle" style="width: 40%;">Work Name</th>
                                    <th scope="col" class="px-4 py-3 text-center align-middle" style="width: 20%;">Completed At</th>
                                    <th scope="col" class="px-4 py-3 text-center align-middle" style="width: 20%;">Status</th>
                                    <th scope="col" class="px-4 py-3 text-center align-middle" style="width: 20%;">Actions</th>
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
                    <p class="text-base font-semibold text-gray-600">No work is available yet.</p>
                </div>
            @endif
        </div>
    </article>

    @if($entries->count() && $entries->hasPages())
        <nav aria-label="Pagination" class="mt-3 flex justify-center">
            {{ $entries->onEachSide(1)->links('vendor.pagination.tailwind') }}
        </nav>
    @endif

    @if($entries->count())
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
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const deleteModal = document.getElementById('delete-task-modal');
    if (!deleteModal) {
        return;
    }

    const deleteTaskNameLabel = deleteModal.querySelector('[data-delete-task-name]');
    const deleteConfirmationInput = deleteModal.querySelector('[data-delete-confirmation-input]');
    const deleteErrorMessage = deleteModal.querySelector('[data-delete-error]');
    const deleteCloseButtons = deleteModal.querySelectorAll('[data-delete-modal-close]');
    const deleteConfirmButton = deleteModal.querySelector('[data-delete-modal-confirm]');
    let activeDeleteForm = null;

    const busyClasses = ['opacity-60', 'pointer-events-none', 'cursor-not-allowed'];

    function setButtonDisabled(button, disabled) {
        button.disabled = disabled;
        busyClasses.forEach((className) => {
            if (disabled) {
                button.classList.add(className);
            } else {
                button.classList.remove(className);
            }
        });
    }

    function openDeleteModal(trigger) {
        const formId = trigger.getAttribute('data-form-id');
        const form = formId ? document.getElementById(formId) : trigger.closest('form');

        if (!form) {
            return;
        }

        activeDeleteForm = form;

        const taskName = trigger.getAttribute('data-task-name') || 'this work';
        if (deleteTaskNameLabel) {
            deleteTaskNameLabel.textContent = taskName;
        }

        if (deleteConfirmationInput) {
            deleteConfirmationInput.value = '';
            deleteConfirmationInput.focus();
        }

        if (deleteErrorMessage) {
            deleteErrorMessage.textContent = '';
            deleteErrorMessage.classList.add('hidden');
        }

        if (deleteConfirmButton) {
            setButtonDisabled(deleteConfirmButton, true);
        }

        deleteModal.classList.remove('hidden');
        deleteModal.classList.add('flex');
    }

    function closeDeleteModal() {
        deleteModal.classList.add('hidden');
        deleteModal.classList.remove('flex');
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

    function handleDeleteConfirm() {
        if (!activeDeleteForm) {
            return;
        }

        const confirmationValue = deleteConfirmationInput
            ? deleteConfirmationInput.value.trim().toUpperCase()
            : 'DELETE';

        if (deleteConfirmationInput && confirmationValue !== 'DELETE') {
            if (deleteErrorMessage) {
                deleteErrorMessage.textContent = 'Please type DELETE to continue.';
                deleteErrorMessage.classList.remove('hidden');
            }
            deleteConfirmationInput.focus();
            return;
        }

        const confirmationField = activeDeleteForm.querySelector('input[name="confirmation"]');
        if (confirmationField) {
            confirmationField.value = 'DELETE';
        }

        closeDeleteModal();
        activeDeleteForm.submit();
    }

    document.querySelectorAll('[data-open-delete-modal]').forEach((button) => {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            openDeleteModal(button);
        });
    });

    if (deleteModal) {
        deleteModal.addEventListener('click', function (event) {
            if (event.target === deleteModal) {
                closeDeleteModal();
            }
        });
    }

    deleteCloseButtons.forEach((button) => {
        button.addEventListener('click', function () {
            closeDeleteModal();
        });
    });

    if (deleteConfirmButton) {
        deleteConfirmButton.addEventListener('click', handleDeleteConfirm);
        setButtonDisabled(deleteConfirmButton, true);
    }

    if (deleteConfirmationInput) {
        deleteConfirmationInput.addEventListener('input', function () {
            const value = deleteConfirmationInput.value.trim().toUpperCase();
            const isValid = value === 'DELETE';

            if (deleteErrorMessage) {
                deleteErrorMessage.textContent = '';
                deleteErrorMessage.classList.add('hidden');
            }

            if (deleteConfirmButton) {
                setButtonDisabled(deleteConfirmButton, !isValid);
            }
        });
    }
});
</script>
@endpush
