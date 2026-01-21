@extends('layouts.dashboard')

@section('title', 'Create Task')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@section('content')
@php
    $subtasksOld = collect(old('subtasks', []))->map(function ($subtask) {
        if (is_string($subtask)) {
            return ['title' => $subtask];
        }

        return is_array($subtask) ? $subtask : [];
    });

    $oldDueDateIso = old('tenggat_waktu');
    $oldDueDateValue = '';

    if ($oldDueDateIso) {
        try {
            $oldDueDateValue = \Illuminate\Support\Carbon::parse($oldDueDateIso)->format('Y-m-d');
        } catch (\Throwable $exception) {
            $oldDueDateValue = $oldDueDateIso;
        }
    }

    $picOld = collect(old('pic', []));
@endphp

<section class="mx-auto max-w-4xl px-4 py-6">
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg">
        <div class="h-1 bg-gradient-to-r from-slate-400 via-slate-500 to-slate-600"></div>
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-slate-50 via-slate-100 to-slate-50 px-6 pt-2 pb-1 md:px-8">
            <h1 class="text-2xl font-semibold text-slate-800">New Task</h1>
        </div>

        <div class="px-6 pb-6 pt-0 md:px-8">
            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700 shadow-sm">
                    <p class="font-semibold">Please review the following information:</p>
                    <ul class="mt-2 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li class="leading-relaxed">{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('tasks.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div class="grid gap-6 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="nama" class="block text-sm font-medium text-slate-700">Task Name</label>
                        <input
                            id="nama"
                            type="text"
                            name="nama"
                            value="{{ old('nama') }}"
                            class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-slate-200"
                            required
                        >
                    </div>

                    <div class="md:col-span-2">
                        <label for="pic_peminta" class="block text-sm font-medium text-slate-700">Requestor</label>
                        <input
                            id="pic_peminta"
                            type="text"
                            name="pic_peminta"
                            value="{{ old('pic_peminta') }}"
                            class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-slate-200"
                            required
                        >
                    </div>

                    <div class="md:col-span-2">
                        <label for="deskripsi" class="block text-sm font-medium text-slate-700">Description</label>
                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            rows="4"
                            class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 transition focus:border-slate-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-slate-200"
                            required
                        >{{ old('deskripsi') }}</textarea>
                    </div>
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label for="tenggat_waktu" class="block text-sm font-medium text-slate-700">Due Date</label>
                        <input
                            id="tenggat_waktu"
                            name="tenggat_waktu"
                            type="date"
                            value="{{ $oldDueDateValue }}"
                            class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-slate-200"
                            required
                        >
                    </div>

                    @if(Auth::user()->role === \App\Models\User::ROLE_USER)
                        <div>
                            <label class="block text-sm font-medium text-slate-700">PIC (Assignee)</label>
                            <input
                                type="text"
                                value="{{ Auth::user()->name }}"
                                class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm text-slate-600"
                                readonly
                                disabled
                            >
                        </div>
                    @else
                        <div>
                            <label for="pic-select" class="block text-sm font-medium text-slate-700">PIC (Assignee)</label>
                            <select
                                id="pic-select"
                                name="pic[]"
                                multiple
                                class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-slate-200"
                                required
                            >
                                @foreach($ictUsers as $user)
                                    <option value="{{ $user->name }}" {{ $picOld->contains($user->name) ? 'selected' : '' }}>{{ $user->name }}</option>
                                @endforeach
                                <option value="other" {{ $picOld->contains('other') ? 'selected' : '' }}>Other</option>
                            </select>
                            <input
                                type="text"
                                name="pic_other"
                                id="pic-other-input"
                                class="mt-3 hidden w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-slate-200"
                                placeholder="Separate additional PIC names with commas"
                                value="{{ old('pic_other') }}"
                            >
                        </div>
                    @endif
                </div>

                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="text-sm font-medium text-slate-700">Subtasks</span>
                        <button
                            type="button"
                            id="add-create-subtask"
                            class="inline-flex items-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-600 transition hover:border-slate-400 hover:text-slate-700"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                            </svg>
                            Add Subtask
                        </button>
                    </div>

                    <div id="create-subtasks-container" class="space-y-3" data-next-index="{{ $subtasksOld->count() }}">
                        @forelse($subtasksOld as $index => $subtask)
                            <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 shadow-sm md:flex-row md:items-center md:gap-4" data-subtask-index="{{ $index }}">
                                <input type="hidden" name="subtasks[{{ $index }}][delete]" value="0" class="subtask-delete-flag">
                                <div class="flex-1">
                                    <input
                                        type="text"
                                        name="subtasks[{{ $index }}][title]"
                                        value="{{ $subtask['title'] ?? '' }}"
                                        placeholder="Subtask name"
                                        class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-slate-200"
                                    >
                                </div>
                                <div class="flex md:mt-0">
                                    <button type="button" class="remove-subtask inline-flex items-center gap-2 rounded-xl bg-rose-100 px-3 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-200">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 5.293a1 1 0 011.414 0L10 8.586l3.293-3.293a1 1 0 011.414 1.414L11.414 10l3.293 3.293a1 1 0 01-1.414 1.414L10 11.414l-3.293 3.293a1 1 0 01-1.414-1.414L8.586 10 5.293 6.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                        Remove
                                    </button>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No Subtasks added yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="grid gap-6 border-t border-slate-100 pt-6 md:grid-cols-2">
                    <div>
                        <label for="photo" class="block text-sm font-medium text-slate-700">Task Photo</label>
                        <input
                            id="photo"
                            type="file"
                            name="photo"
                            accept="image/*"
                            class="sr-only"
                            data-file-input
                            required
                        >
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <button
                                type="button"
                                data-file-trigger="photo"
                                class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2 text-sm font-semibold text-white shadow transition hover:from-blue-500 hover:to-blue-600 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-200"
                            >
                                Select
                            </button>
                            <span
                                data-file-name="photo"
                                data-file-placeholder="No file selected"
                                class="text-sm text-slate-500"
                            >
                                No file selected
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Supported formats: JPG, PNG, GIF. Max size 2MB.</p>
                    </div>
                    <div>
                        <label for="file" class="block text-sm font-medium text-slate-700">Document Attachment (optional)</label>
                        <input
                            id="file"
                            type="file"
                            name="file"
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt"
                            class="sr-only"
                            data-file-input
                        >
                        <div class="mt-2 flex flex-wrap items-center gap-3">
                            <button
                                type="button"
                                data-file-trigger="file"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-slate-200"
                            >
                                Select
                            </button>
                            <span
                                data-file-name="file"
                                data-file-placeholder="No file selected"
                                class="text-sm text-slate-500"
                            >
                                No file selected
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Supported formats: PDF, DOC(X), XLS(X), PPT(X), TXT. Max size 2MB.</p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('koor.progress') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-slate-400 hover:text-slate-800"
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-md transition hover:from-blue-500 hover:to-blue-600 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-200"
                    >
                        Save Task
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    (function handleOtherPic() {
        const select = document.getElementById('pic-select');
        const otherInput = document.getElementById('pic-other-input');

        if (!select || !otherInput) return;

        const toggleOtherInput = function () {
            const hasOther = Array.from(select.selectedOptions).some(option => option.value === 'other');
            if (hasOther) {
                otherInput.classList.remove('hidden');
                otherInput.focus();
            } else {
                otherInput.classList.add('hidden');
                otherInput.value = '';
            }
        };

        select.addEventListener('change', toggleOtherInput);
        toggleOtherInput();
    })();

    (function handleCustomFileInputs() {
        const inputs = document.querySelectorAll('[data-file-input]');

        if (!inputs.length) {
            return;
        }

        const formatFileList = (fileList, placeholder) => {
            if (!fileList || fileList.length === 0) {
                return placeholder;
            }

            if (fileList.length === 1) {
                return fileList[0].name;
            }

            return `${fileList.length} files selected`;
        };

        inputs.forEach((input) => {
            const id = input.id;
            if (!id) {
                return;
            }

            const trigger = document.querySelector(`[data-file-trigger="${id}"]`);
            const nameLabel = document.querySelector(`[data-file-name="${id}"]`);
            const placeholder = nameLabel?.dataset.filePlaceholder || 'No file selected';

            const updateLabel = () => {
                if (!nameLabel) {
                    return;
                }
                nameLabel.textContent = formatFileList(input.files, placeholder);
            };

            if (trigger) {
                trigger.addEventListener('click', () => {
                    input.click();
                });
            }

            input.addEventListener('change', updateLabel);
            updateLabel();
        });
    })();

    const container = document.getElementById('create-subtasks-container');
    const addButton = document.getElementById('add-create-subtask');

    if (!container || !addButton) return;

    let nextIndex = parseInt(container.dataset.nextIndex, 10);
    if (Number.isNaN(nextIndex)) {
        nextIndex = container.querySelectorAll('[data-subtask-index]').length;
    }

    addButton.addEventListener('click', () => {
        const wrapper = document.createElement('div');
        wrapper.className = 'flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 shadow-sm md:flex-row md:items-center md:gap-4';
        wrapper.dataset.subtaskIndex = nextIndex;
        wrapper.innerHTML = `
            <input type="hidden" name="subtasks[${nextIndex}][delete]" value="0" class="subtask-delete-flag">
            <div class="flex-1">
                <input
                    type="text"
                    name="subtasks[${nextIndex}][title]"
                    placeholder="Subtask name"
                    class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-slate-200"
                >
            </div>
            <div class="flex md:mt-0">
                <button type="button" class="remove-subtask inline-flex items-center gap-2 rounded-xl bg-rose-100 px-3 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-200">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.293 5.293a1 1 0 011.414 0L10 8.586l3.293-3.293a1 1 0 011.414 1.414L11.414 10l3.293 3.293a1 1 0 01-1.414 1.414L10 11.414l-3.293 3.293a1 1 0 01-1.414-1.414L8.586 10 5.293 6.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                    Remove
                </button>
            </div>
        `;
        container.appendChild(wrapper);
        nextIndex += 1;
    });

    container.addEventListener('click', (event) => {
        if (event.target.closest('.remove-subtask')) {
            const wrapper = event.target.closest('[data-subtask-index]');
            if (!wrapper) return;
            const deleteFlag = wrapper.querySelector('.subtask-delete-flag');
            if (deleteFlag) deleteFlag.value = 1;
            wrapper.remove();
        }
    });
});
</script>
@endpush
@endsection
