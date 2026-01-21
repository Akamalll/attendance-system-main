@extends('layouts.dashboard')

@section('title', 'Task Detail | ' . $task->nama)

@section('content')
@php
    $statusKey = \App\Models\Task::canonicalStatus($task->status ?? \App\Models\Task::STATUS_ASSIGNED);
    $statusLabelMap = [
        \App\Models\Task::STATUS_ASSIGNED => 'Assigned',
        \App\Models\Task::STATUS_ON_PROGRESS => 'In Progress',
        \App\Models\Task::STATUS_SELESAI => 'Completed',
        \App\Models\Task::STATUS_CANCELED => 'Canceled',
    ];
    $statusLabel = $statusLabelMap[$statusKey] ?? \App\Models\Task::displayStatusLabel($statusKey);
    $isDone = \Illuminate\Support\Str::lower($statusKey) === \Illuminate\Support\Str::lower(\App\Models\Task::STATUS_SELESAI);
    $progressPercent = (int) round($task->progress ?? 0);
    $showExportButtons = $progressPercent >= 100
        && \Illuminate\Support\Str::lower($statusKey) === \Illuminate\Support\Str::lower(\App\Models\Task::STATUS_SELESAI);
    $completionPhotoUrl = $task->completion_photo_url;
    $completionPhotoName = $task->completion_photo ? basename($task->completion_photo) : null;
    $completedAtDisplay = $task->completed_at
        ? $task->completed_at->timezone(config('app.timezone'))->format('d/m/Y H:i')
        : null;
    $completedByName = optional($task->completedBy)->name;
    $isDoneInput = old('is_done', $isDone ? '1' : '0') == '1';
    $completionNoteValue = old('completion_note', $task->completion_note ?? '');
    $completionNoteErrorBag = $errors->completionNote ?? null;
    $completionNoteError = $completionNoteErrorBag ? $completionNoteErrorBag->first('completion_note') : null;
    $tenggatDisplay = $task->tenggat_waktu
        ? \Illuminate\Support\Carbon::parse($task->tenggat_waktu)->format('d/m/Y')
        : '-';
    $picList = $task->pic_list;
    $user = Auth::user();
    $currentRole = $user ? \App\Models\User::canonicalRole($user->role) : null;
    $isUserRole = $currentRole === \App\Models\User::ROLE_USER;
    $taskLockedForUser = $isUserRole && $progressPercent >= 100 && $completionPhotoUrl;
    $originalIsUserRole = $isUserRole;
    $userActionsLocked = false;
    if ($originalIsUserRole) {
        $taskStatusCanonical = \App\Models\Task::canonicalStatus($task->status);
        $userActionsLocked = $taskStatusCanonical === \App\Models\Task::STATUS_SELESAI;
        $taskLockedForUser = $userActionsLocked;
        $isUserRole = false;
    }
    $fallbackBackUrl = match ($currentRole) {
        \App\Models\User::ROLE_USER => route('dashboard'),
        \App\Models\User::ROLE_HELPDESK => route('koor.progress'),
        default => route('koor.pelaporan'),
    };
    $previousUrl = url()->previous();
    $backUrl = $previousUrl && $previousUrl !== url()->current() ? $previousUrl : $fallbackBackUrl;

    $ictUsers = isset($ictUsers) ? $ictUsers : collect();
    $selectedPicsForEdit = [];
    $currentStatusForEdit = null;
    $statusOptionsForEdit = [];
    $managerSubtasks = collect();

    if (! $isUserRole) {
        $selectedPicsForEdit = old('pic');

        if (is_null($selectedPicsForEdit)) {
            $selectedPicsForEdit = $task->pic_list->all();
        }

        if (is_string($selectedPicsForEdit)) {
            $decoded = json_decode($selectedPicsForEdit, true);
            if (is_array($decoded)) {
                $selectedPicsForEdit = $decoded;
            } elseif ($selectedPicsForEdit !== '') {
                $selectedPicsForEdit = collect(explode(',', $selectedPicsForEdit))
                    ->map(static fn ($value) => \Illuminate\Support\Str::of($value)->trim()->toString())
                    ->filter()
                    ->values()
                    ->all();
            } else {
                $selectedPicsForEdit = [];
            }
        }

        if (! is_array($selectedPicsForEdit)) {
            $selectedPicsForEdit = [$selectedPicsForEdit];
        }

        $selectedPicsForEdit = collect($selectedPicsForEdit)
            ->map(static fn ($pic) => trim((string) $pic))
            ->filter(static fn ($pic) => $pic !== '')
            ->values()
            ->all();

        $currentStatusForEdit = \App\Models\Task::canonicalStatus(old('status', $task->status));
        $statusOptionsForEdit = [
            \App\Models\Task::STATUS_ASSIGNED,
            \App\Models\Task::STATUS_ON_PROGRESS,
            \App\Models\Task::STATUS_SELESAI,
        ];

        $rawSubtasks = old('subtasks');
        if (is_array($rawSubtasks)) {
            $managerSubtasks = collect($rawSubtasks)->map(function ($data) {
                return [
                    'id' => $data['id'] ?? null,
                    'title' => $data['title'] ?? '',
                    'completed' => !empty($data['completed']),
                    'delete' => !empty($data['delete']),
                ];
            })->filter(fn ($data) => ! $data['delete'])->values();
        } else {
            $managerSubtasks = $task->subtasks->map(function ($subtask) {
                return [
                    'id' => $subtask->id,
                    'title' => $subtask->title,
                    'completed' => (bool) $subtask->is_completed,
                    'delete' => false,
                ];
            })->values();
        }
    }

    $userEditHasErrors = $errors->has('photo') || $errors->has('file');
    $managerErrorKeys = ['nama', 'deskripsi', 'tenggat_waktu', 'pic', 'pic.*', 'pic_other', 'status', 'photo', 'file', 'subtasks', 'subtasks.*', 'subtasks.*.title'];
    $managerEditHasErrors = false;
    foreach ($managerErrorKeys as $errorKey) {
        if ($errors->has($errorKey)) {
            $managerEditHasErrors = true;
            break;
        }
    }
@endphp

<section class="mx-auto max-w-5xl space-y-6">
    <div class="rounded-3xl border border-blue-100 bg-white shadow-xl">
        <div class="border-b border-blue-50 px-6 py-6 md:px-8">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-500">Task Details</p>
                    <h1 class="mt-1 text-2xl font-bold text-blue-900">{{ $task->nama }}</h1>
                </div>
                <div class="flex flex-col items-start gap-2 text-sm md:items-end">
                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                        <span class="inline-flex h-2 w-2 rounded-full {{ $isDone ? 'bg-green-500' : ($progressPercent > 0 ? 'bg-yellow-500' : 'bg-red-500') }}"></span>
                        {{ $statusLabel }}
                    </span>
                    <div class="flex items-center gap-3 text-sm text-blue-800">
                        <span class="font-semibold">{{ $progressPercent }}%</span>
                        <span class="hidden text-xs text-gray-400 md:inline">Progress</span>
                        <div class="hidden h-2 w-36 overflow-hidden rounded-full bg-blue-100 md:block">
                            <div class="h-full rounded-full bg-blue-500 transition-all duration-300" style="width: {{ min($progressPercent, 100) }}%;"></div>
                        </div>
                    </div>
                    @if($completedAtDisplay)
                        <div class="text-xs text-gray-500">
                            <span>Completed:</span>
                            <span class="font-semibold text-gray-700">{{ $completedAtDisplay }}</span>
                            @if($completedByName)
                                <span class="mx-1 text-gray-400">&bull;</span>
                                <span class="text-gray-600">by {{ $completedByName }}</span>
                            @endif
                        </div>
                    @endif
                    <div class="flex flex-wrap items-center gap-2 pt-1 md:justify-end">
                        @if(!$isUserRole && !($originalIsUserRole && $userActionsLocked))
                            <button
                                type="button"
                                data-action="open-manager-edit"
                                class="{{ $managerEditHasErrors ? 'hidden ' : '' }}inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white px-4 py-2 text-xs font-semibold text-blue-700 shadow-sm transition hover:border-blue-300 hover:text-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1"
                            >
                                Edit Task
                            </button>
                        @endif
                        @if($showExportButtons)
                            <button
                                type="button"
                                data-export-pdf
                                data-export-url="{{ route('tasks.export_pdf', $task) }}"
                                class="inline-flex items-center gap-2 rounded-full bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300 focus-visible:ring-offset-1"
                                title="Export task details to PDF">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M7 7h10" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M7 11h10" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M7 15h4" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M5 3h14a2 2 0 0 1 2 2v14l-4-4H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Export PDF</span>
                            </button>
                            <button
                                type="button"
                                data-export-excel
                                data-export-url="{{ route('koor.reports.tasks.export_excel', ['task_ids' => $task->id]) }}"
                                class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-1"
                                title="Export task details to Excel">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M5 4h9l5 5v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 4v5h5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M9 10l6 6m0-6l-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Export Excel</span>
                            </button>
                        @endif
                    </div>
                    @if($originalIsUserRole && $userActionsLocked)
                        <div class="mt-2 text-xs font-semibold text-red-600">
                            Editing is locked because this task has been completed.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-5 px-6 py-6 md:px-8">
            @if(session('success'))
                <div class="flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">
                    <span class="mt-1 h-2 w-2 rounded-full bg-green-500"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                    <span class="mt-1 h-2 w-2 rounded-full bg-red-500"></span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <p class="font-semibold">Please review the following issues:</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($taskLockedForUser)
                <div class="rounded-2xl border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
                    Editing is unavailable because the task progress has reached 100%.
                </div>
            @endif

            <section aria-labelledby="task-metadata" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2">
                    <article class="rounded-2xl border border-blue-50 bg-blue-50/60 px-5 py-4">
                        <h2 id="task-metadata" class="text-sm font-semibold uppercase tracking-wide text-blue-500">Metadata</h2>
                        <dl class="mt-3 space-y-3 text-sm text-gray-700">
                            <div>
                                <dt class="text-xs uppercase tracking-wide text-gray-500">Task Name</dt>
                                <dd class="font-semibold text-gray-800">{{ $task->nama }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs uppercase tracking-wide text-gray-500">Description</dt>
                                <dd class="whitespace-pre-line">{{ $task->deskripsi }}</dd>
                            </div>
                        </dl>
                    </article>
                    <article class="rounded-2xl border border-blue-50 bg-blue-50/60 px-5 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-blue-500">Additional Information</h2>
                        <dl class="mt-3 space-y-3 text-sm text-gray-700">
                            <div>
                                <dt class="text-xs uppercase tracking-wide text-gray-500">Due Date</dt>
                                <dd class="font-semibold text-gray-800">{{ $tenggatDisplay }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs uppercase tracking-wide text-gray-500">Assigned PIC</dt>
                                <dd class="font-semibold text-gray-800">{{ $picList->implode(', ') ?: '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs uppercase tracking-wide text-gray-500">Requestor</dt>
                                <dd class="font-semibold text-gray-800">{{ trim((string) $task->pic_peminta) !== '' ? $task->pic_peminta : '-' }}</dd>
                            </div>
                        </dl>
                    </article>
                </div>

                @if(!$isUserRole && !($originalIsUserRole && $userActionsLocked))
                    <article id="manager-edit-form" class="{{ $managerEditHasErrors ? '' : 'hidden ' }}rounded-2xl border border-blue-50 bg-white px-5 py-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-blue-500">Edit Task</h2>
                            <button
                                type="button"
                                data-action="cancel-manager-edit"
                                class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-slate-400 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-200"
                            >
                                Cancel
                            </button>
                        </div>
                        <form id="manager-edit-form" method="POST" action="{{ route('tasks.update', $task) }}" enctype="multipart/form-data" class="mt-5 space-y-6">
                            @csrf
                            @method('PUT')

                            <div class="grid gap-5 md:grid-cols-2">
                                <div class="md:col-span-2">
                                    <label for="manager-nama" class="block text-sm font-semibold text-slate-700">Task Name</label>
                                    <input
                                        id="manager-nama"
                                        type="text"
                                        name="nama"
                                        value="{{ old('nama', $task->nama) }}"
                                        class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100"
                                        required
                                    >
                                </div>

                                <div>
                                    <label for="manager-pic-peminta" class="block text-sm font-semibold text-slate-700">Requestor</label>
                                    <input
                                        id="manager-pic-peminta"
                                        type="text"
                                        name="pic_peminta"
                                        value="{{ old('pic_peminta', $task->pic_peminta) }}"
                                        class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100"
                                    >
                                </div>

                                <div>
                                    <label for="manager-tenggat" class="block text-sm font-semibold text-slate-700">Due Date</label>
                                    <input
                                        id="manager-tenggat"
                                        type="date"
                                        name="tenggat_waktu"
                                        value="{{ old('tenggat_waktu', optional($task->tenggat_waktu)->format('Y-m-d')) }}"
                                        class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100"
                                        required
                                    >
                                </div>

                                <div class="md:col-span-2">
                                    <label for="manager-deskripsi" class="block text-sm font-semibold text-slate-700">Description</label>
                                    <textarea
                                        id="manager-deskripsi"
                                        name="deskripsi"
                                        rows="4"
                                        class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-900 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100"
                                        required
                                    >{{ old('deskripsi', $task->deskripsi) }}</textarea>
                                </div>

                                <div class="md:col-span-2">
                                    <label for="pic-select" class="block text-sm font-semibold text-slate-700">Assigned PIC</label>
                                    <select
                                        id="pic-select"
                                        name="pic[]"
                                        multiple
                                        class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100"
                                        required
                                    >
                                        @foreach($ictUsers as $ictUser)
                                            <option value="{{ $ictUser->name }}" {{ in_array($ictUser->name, $selectedPicsForEdit, true) ? 'selected' : '' }}>{{ $ictUser->name }}</option>
                                        @endforeach
                                        <option value="other" {{ in_array('other', $selectedPicsForEdit, true) ? 'selected' : '' }}>Other</option>
                                    </select>
                                    <input
                                        type="text"
                                        name="pic_other"
                                        id="pic-other-input"
                                        class="mt-3 hidden w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100"
                                        placeholder="Separate additional PIC names with commas"
                                        value="{{ old('pic_other') }}"
                                    >
                                </div>

                                <div>
                                    <label for="manager-status" class="block text-sm font-semibold text-slate-700">Status</label>
                                    <select
                                        id="manager-status"
                                        name="status"
                                        class="mt-2 block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100"
                                    >
                                        @foreach($statusOptionsForEdit as $statusOption)
                                            @php
                                                $label = [
                                                    \App\Models\Task::STATUS_ASSIGNED => 'Assigned',
                                                    \App\Models\Task::STATUS_ON_PROGRESS => 'In Progress',
                                                    \App\Models\Task::STATUS_SELESAI => 'Completed',
                                                ][$statusOption] ?? \App\Models\Task::displayStatusLabel($statusOption);
                                            @endphp
                                            <option value="{{ $statusOption }}" {{ \App\Models\Task::canonicalStatus($statusOption) === $currentStatusForEdit ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div class="rounded-xl border border-blue-50 bg-blue-50/70 px-4 py-3 text-sm">
                                    @if($task->file)
                                        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                                            <span class="text-gray-700">{{ basename($task->file) }}</span>
                                            <a href="{{ asset('storage/' . $task->file) }}" target="_blank" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">
                                                Download Attachment
                                            </a>
                                        </div>
                                    @else
                                        <p class="text-gray-500">No attachments available.</p>
                                    @endif
                                </div>

                                <div class="space-y-3">
                                    <label for="manager-file" class="block text-sm font-semibold text-slate-700">Upload Document (optional)</label>
                                    <input
                                        id="manager-file"
                                        type="file"
                                        name="file"
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png"
                                        class="sr-only"
                                        data-file-input
                                    >
                                    <div class="flex flex-wrap items-center gap-3">
                                        <button
                                            type="button"
                                            data-file-trigger="manager-file"
                                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-slate-200"
                                        >
                                            Upload Document
                                        </button>
                                        <span
                                            data-file-name="manager-file"
                                            data-file-placeholder="No file selected"
                                            class="text-sm text-slate-500"
                                        >
                                            No file selected
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500">Supported formats: PDF, DOC(X), XLS(X), PPT(X), TXT, JPG, PNG. Max size 5MB.</p>
                                </div>

                                <div class="space-y-3">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Initial assignment photo</h3>
                                @if($task->photo)
                                    <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-3">
                                        <a href="{{ $task->photo_preview_url }}" target="_blank" class="group relative block h-24 w-24 overflow-hidden rounded-xl shadow-sm ring-1 ring-slate-200 transition hover:ring-blue-300">
                                            <img src="{{ $task->photo_preview_url }}" alt="Initial assignment photo" class="h-full w-full object-cover transition duration-200 group-hover:scale-105" loading="lazy">
                                            <span class="absolute inset-0 flex items-center justify-center bg-slate-900/40 text-[10px] font-semibold uppercase tracking-wide text-white opacity-0 transition group-hover:opacity-100">View</span>
                                        </a>
                                        <div class="text-xs text-gray-600">
                                            <p class="font-semibold text-gray-700">{{ basename($task->photo) }}</p>
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                <a href="{{ $task->photo_preview_url }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 px-2.5 py-1 text-[11px] font-semibold text-blue-600 transition hover:border-blue-300 hover:text-blue-700">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                        <path d="M4 4a2 2 0 012-2h4l2 2h4a2 2 0 012 2v2h-2V6h-3.586l-2-2H6v12h4v2H6a2 2 0 01-2-2V4z"/>
                                                        <path d="M15 13h-3v-2h3V8l4 4-4 4v-3z"/>
                                                    </svg>
                                                    View
                                                </a>
                                                <a href="{{ $task->photo_preview_url }}" download class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:border-slate-300 hover:text-slate-800">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                        <path d="M3 14a2 2 0 012-2h2v2H5v2h10v-2h-2v-2h2a2 2 0 012 2v3H3v-3z"/>
                                                        <path d="M11 2v7.586l1.293-1.293 1.414 1.414L10 13l-3.707-3.293 1.414-1.414L9 9.586V2h2z"/>
                                                    </svg>
                                                    Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-4 text-sm text-slate-600">
                                        No initial photo uploaded.
                                    </div>
                                @endif
                                    <div class="flex flex-wrap items-center gap-3">
                                        <button
                                            type="button"
                                            data-file-trigger="manager-photo"
                                            class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200"
                                        >
                                            Edit Photo
                                        </button>
                                        @if($task->photo)
                                            <button
                                                type="button"
                                                class="delete-photo-btn inline-flex items-center justify-center rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-600 shadow-sm transition hover:bg-red-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-200"
                                            data-confirm="The task photo will be removed permanently from this record. Continue?"
                                        >
                                            Delete Photo
                                        </button>
                                        @endif
                                        <span
                                            data-file-name="manager-photo"
                                            data-file-placeholder="No file selected"
                                            class="text-xs text-slate-500"
                                        >
                                            No file selected
                                        </span>
                                    </div>
                                    <input
                                        id="manager-photo"
                                        type="file"
                                        name="photo"
                                        accept="image/*"
                                        class="sr-only"
                                        data-file-input
                                    >
                                    <p class="text-xs text-slate-500">Supported formats: JPG, PNG, GIF. Max size 2MB.</p>
                                </div>

                        </form>
                    </article>
                @endif
                {{-- Attachments display --}}
                <article class="rounded-2xl border border-blue-50 bg-white px-5 py-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-blue-500">Attachments</h2>
                        @if($originalIsUserRole && ! $taskLockedForUser)
                            <button
                                type="button"
                                data-action="open-user-edit"
                                class="{{ $userEditHasErrors ? 'hidden ' : '' }}inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white px-4 py-2 text-xs font-semibold text-blue-700 shadow-sm transition hover:border-blue-300 hover:text-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1"
                            >
                                Edit Attachments
                            </button>
                        @endif
                    </div>
                    <div class="mt-3 space-y-4 text-sm text-gray-700">
                        <div class="rounded-xl border border-blue-100 bg-blue-50/70 px-4 py-3">
                            @if($task->file)
                                <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                                    <span class="text-gray-700">{{ basename($task->file) }}</span>
                                    <a href="{{ asset('storage/'.$task->file) }}" target="_blank" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">
                                        Download Attachment
                                    </a>
                                </div>
                            @else
                                <p class="text-gray-500">No attachments available.</p>
                            @endif
                        </div>
                        <div class="space-y-3">
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Initial assignment photo</h3>
                            @if($task->photo)
                                <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-3">
                                    <a href="{{ $task->photo_preview_url }}" target="_blank" class="group relative block h-24 w-24 overflow-hidden rounded-xl shadow-sm ring-1 ring-slate-200 transition hover:ring-blue-300">
                                        <img src="{{ $task->photo_preview_url }}" alt="Initial assignment photo" class="h-full w-full object-cover transition duration-200 group-hover:scale-105" loading="lazy">
                                        <span class="absolute inset-0 flex items-center justify-center bg-slate-900/40 text-[10px] font-semibold uppercase tracking-wide text-white opacity-0 transition group-hover:opacity-100">View</span>
                                    </a>
                                    <div class="text-xs text-gray-600">
                                        <p class="font-semibold text-gray-700">{{ basename($task->photo) }}</p>
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            <a href="{{ $task->photo_preview_url }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 px-2.5 py-1 text-[11px] font-semibold text-blue-600 transition hover:border-blue-300 hover:text-blue-700">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M4 4a2 2 0 012-2h4l2 2h4a2 2 0 012 2v2h-2V6h-3.586l-2-2H6v12h4v2H6a2 2 0 01-2-2V4z"/>
                                                    <path d="M15 13h-3v-2h3V8l4 4-4 4v-3z"/>
                                                </svg>
                                                View
                                            </a>
                                            <a href="{{ $task->photo_preview_url }}" download class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:border-slate-300 hover:text-slate-800">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M3 14a2 2 0 012-2h2v2H5v2h10v-2h-2v-2h2a2 2 0 012 2v3H3v-3z"/>
                                                    <path d="M11 2v7.586l1.293-1.293 1.414 1.414L10 13l-3.707-3.293 1.414-1.414L9 9.586V2h2z"/>
                                                </svg>
                                                Download
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-4 text-sm text-slate-600">
                                    No initial photo uploaded.
                                </div>
                            @endif
                        </div>
                    </div>
                    @if($originalIsUserRole && $taskLockedForUser)
                        <p class="mt-4 text-xs font-semibold text-gray-500">Changes to attachments are locked because the task progress has reached 100%.</p>
                    @endif
                </article>

                @if($originalIsUserRole && ! $taskLockedForUser)
                    <article id="user-edit-form" class="{{ $userEditHasErrors ? '' : 'hidden ' }}rounded-2xl border border-blue-50 bg-white px-5 py-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-blue-500">Edit Attachments</h2>
                            <button
                                type="button"
                                data-action="cancel-user-edit"
                                class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-slate-400 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-200"
                            >
                                Cancel
                            </button>
                        </div>
                        <form method="POST" action="{{ route('tasks.update', $task) }}" enctype="multipart/form-data" class="mt-5 space-y-5">
                            @csrf
                            @method('PUT')

                            <div class="space-y-3">
                                <div class="rounded-xl border border-blue-50 bg-blue-50/70 px-4 py-4">
                                    @include('tasks.partials.photo-preview', ['task' => $task, 'showDeleteAction' => false])
                                </div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <button
                                        type="button"
                                        data-file-trigger="user-photo"
                                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200"
                                    >
                                        Edit Photo
                                    </button>
                                    @if($task->photo)
                                        <button
                                            type="button"
                                            class="delete-photo-btn inline-flex items-center justify-center rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-600 shadow-sm transition hover:bg-red-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-200"
                                        data-confirm="The task photo will be removed permanently from this record. Continue?"
                                    >
                                        Delete Photo
                                    </button>
                                    @endif
                                    <span
                                        data-file-name="user-photo"
                                        data-file-placeholder="No file selected"
                                        class="text-xs text-slate-500"
                                    >
                                        No file selected
                                    </span>
                                </div>
                                <input
                                    id="user-photo"
                                    type="file"
                                    name="photo"
                                    accept="image/*"
                                    class="sr-only"
                                    data-file-input
                                >
                                <p class="text-xs text-slate-500">Supported formats: JPG, PNG, GIF. Max size 2MB.</p>
                            </div>

                            <div class="space-y-3">
                                <label for="user-file" class="block text-sm font-semibold text-slate-700">Document Attachment (optional)</label>
                                <input
                                    id="user-file"
                                    type="file"
                                    name="file"
                                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png"
                                    class="sr-only"
                                    data-file-input
                                >
                                <div class="flex flex-wrap items-center gap-3">
                                    <button
                                        type="button"
                                        data-file-trigger="user-file"
                                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-slate-200"
                                    >
                                        Upload Document
                                    </button>
                                    <span
                                        data-file-name="user-file"
                                        data-file-placeholder="No file selected"
                                        class="text-sm text-slate-500"
                                    >
                                        No file selected
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500">Supported formats: PDF, DOC(X), XLS(X), PPT(X), TXT, JPG, PNG. Max size 2MB.</p>
                            </div>

                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300"
                                >
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </article>
                @endif
            </section>

            <section aria-labelledby="subtasks">
                <article class="rounded-2xl border border-blue-100 bg-white px-5 py-5 shadow-sm">
                    <header class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <h2 id="subtasks" class="text-sm font-semibold uppercase tracking-wide text-blue-500">Subtasks</h2>
                            <span class="text-xs font-semibold text-gray-500">{{ $task->subtasks->count() }} items</span>
                        </div>
                        @if(!$isUserRole && !($originalIsUserRole && $userActionsLocked))
                            <button
                                type="button"
                                data-action="add-subtask"
                                class="{{ $managerEditHasErrors ? '' : 'hidden ' }}inline-flex items-center justify-center gap-2 rounded-full border border-blue-200 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-wide text-blue-700 shadow-sm transition hover:border-blue-300 hover:text-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-200 focus-visible:ring-offset-1"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 010 2h-5v5a1 1 0 01-2 0v-5H4a1 1 0 010-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/>
                                </svg>
                                Add Subtask
                            </button>
                        @endif
                    </header>

                    @php
                        $allSubtasksCompleted = $task->subtasks->every(fn ($item) => (bool) $item->is_completed);
                        $forceCompletionVisible = $currentRole === \App\Models\User::ROLE_ADMIN;
                        $showCompletionForm = $forceCompletionVisible || $allSubtasksCompleted;
                    @endphp

                    @if($task->subtasks->isEmpty())
                        <div class="mt-4 rounded-xl border border-blue-50 bg-blue-50/70 px-4 py-6 text-center text-sm text-gray-500">
                            No subtasks have been added yet.
                        </div>
                    @else
                        <ul class="mt-4 divide-y divide-blue-50">
                            @foreach($task->subtasks as $subtask)
                                @php
                                    $subtaskTitle = $subtask->title ?: 'Subtask';
                                    $isSubtaskDone = (bool) $subtask->is_completed;
                                    $subtaskFinishedAt = $subtask->completed_at
                                        ? $subtask->completed_at->timezone(config('app.timezone'))->format('d/m/Y H:i')
                                        : null;
                                    $subtaskCompletionPhotoUrl = $subtask->completion_photo_url;
                                    $subtaskCompletionPhotoName = $subtask->completion_photo ? basename($subtask->completion_photo) : null;
                                    $subtaskCompletedByName = optional($subtask->completedBy)->name;
                                    $subtaskOldActive = (int) old('subtask_id') === $subtask->id;
                                    $subtaskLocked = $originalIsUserRole && ($taskLockedForUser || $subtask->is_completed);
                                @endphp
                                <li class="py-4 first:pt-0 last:pb-0">
                                    <form method="POST"
                                          action="{{ route('tasks.subtasks.complete', [$task, $subtask]) }}"
                                          class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between"
                                          data-subtask-form
                                          data-subtask-id="{{ $subtask->id }}"
                                          data-subtask-locked="{{ $subtaskLocked ? 'true' : 'false' }}"
                                          data-lock-after-complete="{{ $originalIsUserRole ? 'true' : 'false' }}"
                                          data-subtask-auto-save="{{ $originalIsUserRole ? 'false' : 'true' }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="subtask_id" value="{{ $subtask->id }}">
                                        <div class="md:flex-1">
                                            <p class="text-sm font-semibold text-gray-800">{{ $loop->iteration }}. {{ $subtaskTitle }}</p>
                                            <p class="text-xs text-gray-500" data-subtask-status-row>
                                                <span data-subtask-status-text>
                                                    @if($subtaskFinishedAt)
                                                        Completed {{ $subtaskFinishedAt }}
                                                    @else
                                                        Not completed yet
                                                    @endif
                                                </span>
                                                <span class="mx-1 text-gray-400 {{ $subtaskCompletedByName ? '' : 'hidden' }}" data-subtask-status-separator>&bull;</span>
                                                <span class="{{ $subtaskCompletedByName ? '' : 'hidden' }}" data-subtask-completed-by-text>
                                                    @if($subtaskCompletedByName)
                                                        by {{ $subtaskCompletedByName }}
                                                    @endif
                                                </span>
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2 md:justify-end">
                                            <input type="hidden" name="is_done" value="{{ $isSubtaskDone ? '1' : '0' }}" data-subtask-state>
                                            <label class="flex items-center gap-2 {{ $subtaskLocked ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}" data-subtask-toggle-label>
                                                <input
                                                    type="checkbox"
                                                    value="1"
                                                    class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500"
                                                    data-subtask-toggle
                                                    {{ $isSubtaskDone ? 'checked' : '' }}
                                                    {{ $subtaskLocked ? 'disabled' : '' }} />
                                                <span class="text-sm font-semibold text-gray-800">Mark as complete</span>
                                            </label>
                                            @if($originalIsUserRole)
                                                @if($subtaskLocked)
                                                    <span class="text-xs font-semibold text-gray-400">Locked</span>
                                                @else
                                                    <button
                                                        type="submit"
                                                        class="inline-flex items-center justify-center rounded-full bg-blue-600 px-3 py-1 text-xs font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300"
                                                        data-subtask-save>
                                                        Save
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if(!$isUserRole && !($originalIsUserRole && $userActionsLocked))
                        <div id="manager-subtask-editor" class="{{ $managerEditHasErrors ? 'mt-4 space-y-3' : 'hidden mt-4 space-y-3' }}">
                            <div data-subtask-container data-next-index="{{ $managerSubtasks->count() }}" class="space-y-3">
                                @foreach($managerSubtasks as $index => $subtask)
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 space-y-3" data-subtask-index="{{ $index }}">
                                        <input type="hidden" name="subtasks[{{ $index }}][id]" value="{{ $subtask['id'] }}" form="manager-edit-form">
                                        <input type="hidden" name="subtasks[{{ $index }}][delete]" value="0" class="subtask-delete-flag" form="manager-edit-form">
                                        <div class="flex flex-col gap-3 md:flex-row md:items-center">
                                            <div class="flex-1">
                                                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Title</label>
                                                <input type="text" name="subtasks[{{ $index }}][title]" value="{{ $subtask['title'] }}" form="manager-edit-form" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                                            </div>
                                            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-600">
                                                <input type="checkbox" name="subtasks[{{ $index }}][completed]" value="1" form="manager-edit-form" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" {{ $subtask['completed'] ? 'checked' : '' }}>
                                                Completed
                                            </label>
                                            <button type="button" class="subtask-remove inline-flex items-center justify-center rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                                                Remove
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                                <p class="text-sm text-slate-500 {{ $managerSubtasks->isEmpty() ? '' : 'hidden' }}" data-subtask-empty>No subtasks available.</p>
                            </div>
                        </div>
                    @endif
                </article>
            </section>

            <section aria-labelledby="completion-note-section" class="space-y-4" data-completion-note-wrapper>
                <h2 id="completion-note-section" class="text-sm font-semibold uppercase tracking-wide text-blue-500">Completion Note</h2>

                <form method="POST"
                      action="{{ route('tasks.completion_note', $task) }}"
                      class="space-y-3 rounded-2xl border border-blue-100 bg-white px-5 py-4 shadow-sm"
                      data-completion-note-form>
                    @csrf
                    @method('PATCH')
                    <div class="space-y-2">
                        <label for="completion_note" class="text-xs font-semibold uppercase tracking-wide text-gray-600">
                            Add any notes related to the completion proof
                        </label>
                        <textarea
                            id="completion_note"
                            name="completion_note"
                            rows="5"
                            class="block w-full rounded-xl border border-blue-200 bg-white px-3 py-2 text-sm text-gray-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200 {{ $completionNoteError ? 'border-red-300 focus:border-red-400 focus:ring-red-200' : '' }}"
                            placeholder="Write a completion note for this task"
                            {{ $taskLockedForUser ? 'disabled' : '' }}>{{ $completionNoteValue }}</textarea>
                        @if($completionNoteError)
                            <p class="text-xs font-semibold text-red-600">{{ $completionNoteError }}</p>
                        @endif
                    </div>

                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <p>Use this note to capture important context when the task is completed.</p>
                        @if($taskLockedForUser)
                            <span class="inline-flex items-center justify-center rounded-full bg-gray-200 px-5 py-2 text-sm font-semibold text-gray-500 cursor-not-allowed">
                                Locked
                            </span>
                        @else
                            <button type="submit" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">
                                Save Note
                            </button>
                        @endif
                    </div>
                </form>
            </section>

            <section aria-labelledby="completion-section" class="space-y-4" data-completion-wrapper data-force-completion="{{ $forceCompletionVisible ? 'true' : 'false' }}">
                <h2 id="completion-section" class="text-sm font-semibold uppercase tracking-wide text-blue-500">Task Completion</h2>

                <div data-completion-form-container class="{{ $showCompletionForm ? '' : 'hidden' }}">
                    <form method="POST"
                          action="{{ route('tasks.complete', $task) }}"
                          enctype="multipart/form-data"
                          class="space-y-4 rounded-2xl border border-blue-100 bg-white px-5 pt-4 pb-5 shadow-sm"
                          data-completion-form
                          data-existing-photo="{{ $completionPhotoUrl ? 'true' : 'false' }}"
                          data-requires-photo="true">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="is_done" value="1">

                        <div class="space-y-4">
                            <div class="space-y-2">
                                <label for="completion_photo" class="text-xs font-semibold uppercase tracking-wide text-gray-600">
                                    Completion photo <span class="text-red-500">*</span>
                                </label>
                                <input
                                    type="file"
                                    id="completion_photo"
                                    name="completion_photo"
                                    accept=".jpg,.jpeg,.png,.webp"
                                    class="block w-full rounded-xl border border-blue-200 bg-white px-3 py-2 text-sm text-gray-700 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-200"
                                    data-completion-photo
                                    {{ $taskLockedForUser ? 'disabled' : '' }} />
                                <p class="text-xs text-gray-500">Accepted formats: JPG, JPEG, PNG, or WEBP (max 4MB). Upload a photo before marking the task as completed.</p>
                                <p class="text-xs font-semibold text-red-600 {{ ($errors->has('completion_photo') && ! old('subtask_id')) ? '' : 'hidden' }}" data-photo-error>
                                    {{ $errors->has('completion_photo') && ! old('subtask_id') ? $errors->first('completion_photo') : '' }}
                                </p>
                                @if($completionPhotoUrl)
                                    <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-3">
                                        <a href="{{ $completionPhotoUrl }}" target="_blank" class="group relative block h-24 w-24 overflow-hidden rounded-xl shadow-sm ring-1 ring-slate-200 transition hover:ring-blue-300">
                                            <img src="{{ $completionPhotoUrl }}" alt="Completion photo" class="h-full w-full object-cover transition duration-200 group-hover:scale-105" loading="lazy">
                                            <span class="absolute inset-0 flex items-center justify-center bg-slate-900/40 text-[10px] font-semibold uppercase tracking-wide text-white opacity-0 transition group-hover:opacity-100">View</span>
                                        </a>
                                        <div class="text-xs text-gray-600">
                                            <p class="font-semibold text-gray-700">Completion photo</p>
                                            @if($completionPhotoName)
                                                <p class="truncate text-gray-500" title="{{ $completionPhotoName }}">{{ $completionPhotoName }}</p>
                                            @endif
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                <a href="{{ $completionPhotoUrl }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 px-2.5 py-1 text-[11px] font-semibold text-blue-600 transition hover:border-blue-300 hover:text-blue-700">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                        <path d="M4 4a2 2 0 012-2h4l2 2h4a2 2 0 012 2v2h-2V6h-3.586l-2-2H6v12h4v2H6a2 2 0 01-2-2V4z"/>
                                                        <path d="M15 13h-3v-2h3V8l4 4-4 4v-3z"/>
                                                    </svg>
                                                    View
                                                </a>
                                                <a href="{{ $completionPhotoUrl }}" download class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:border-slate-300 hover:text-slate-800">
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                        <path d="M3 14a2 2 0 012-2h2v2H5v2h10v-2h-2v-2h2a2 2 0 012 2v3H3v-3z"/>
                                                        <path d="M11 2v7.586l1.293-1.293 1.414 1.414L10 13l-3.707-3.293 1.414-1.414L9 9.586V2h2z"/>
                                                    </svg>
                                                    Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 text-xs text-gray-500">
                            <p>Once the photo is uploaded, click save to mark this task as <strong>Completed</strong>.</p>
                            @if($taskLockedForUser)
                                <span class="inline-flex items-center justify-center rounded-full bg-gray-200 px-5 py-2 text-sm font-semibold text-gray-500 cursor-not-allowed">
                                    Locked
                                </span>
                            @else
                                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-blue-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">
                                    Save
                                </button>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="{{ $showCompletionForm ? 'hidden' : '' }} rounded-2xl border border-blue-100 bg-blue-50/60 px-5 py-6 text-center text-sm text-gray-600" data-completion-placeholder>
                    <p class="font-semibold text-gray-700">Complete every subtask before finishing the main task.</p>
                    <p class="mt-2 text-xs text-gray-500">The completion upload will be available once all subtasks are done.</p>
                </div>
            </section>

            <div class="mt-6 border-t border-blue-50 pt-6">
                <div class="flex flex-wrap items-center justify-end gap-3">
                    <a href="{{ $backUrl }}"
                       class="inline-flex items-center justify-center rounded-full border border-blue-200 px-5 py-2 text-sm font-semibold text-blue-600 transition hover:border-blue-300 hover:text-blue-700">
                        Back
                    </a>
                    @if(!$isUserRole && !($originalIsUserRole && $userActionsLocked))
                        <button
                            type="submit"
                            form="manager-edit-form"
                            data-manager-save-button
                            class="{{ $managerEditHasErrors ? '' : 'hidden ' }}inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-md transition hover:from-blue-500 hover:to-blue-600 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-200"
                        >
                            Save Changes
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

<form id="delete-task-photo-form" method="POST" action="{{ route('tasks.photo.delete', $task) }}" class="hidden">
    @csrf
    @method('DELETE')
</form>

@push('scripts')
<script>
(() => {
    const init = () => {
        const toastContainerId = 'global-toast-container';
        const busyClasses = ['opacity-60', 'pointer-events-none', 'cursor-not-allowed'];

        const initializeCustomFileInputs = () => {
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
                    trigger.addEventListener('click', () => input.click());
                }

                input.addEventListener('change', updateLabel);
                updateLabel();
            });
        };

        const initializeOtherPicInput = () => {
            const select = document.getElementById('pic-select');
            const otherInput = document.getElementById('pic-other-input');

            if (!select || !otherInput) {
                return;
            }

            const toggleOtherInput = () => {
                const hasOther = Array.from(select.selectedOptions).some(option => option.value === 'other');
                if (hasOther) {
                    otherInput.classList.remove('hidden');
                    if (otherInput.offsetParent !== null) {
                        otherInput.focus();
                    }
                } else {
                    otherInput.classList.add('hidden');
                    otherInput.value = '';
                }
            };

            select.addEventListener('change', toggleOtherInput);
            toggleOtherInput();
        };

        const setupEditToggles = () => {
            const managerForm = document.getElementById('manager-edit-form');
            const managerSubtaskEditor = document.getElementById('manager-subtask-editor');
            const managerOpenButton = document.querySelector('[data-action="open-manager-edit"]');
            const managerSaveButton = document.querySelector('[data-manager-save-button]');
            const managerAddButton = document.querySelector('[data-action="add-subtask"]');
            const managerCancelButton = managerForm ? managerForm.querySelector('[data-action="cancel-manager-edit"]') : null;

            if (managerForm && managerOpenButton && managerCancelButton) {
                const firstField = managerForm.querySelector('input, textarea, select');
                const showManagerForm = () => {
                    managerForm.classList.remove('hidden');
                    if (managerSubtaskEditor) {
                        managerSubtaskEditor.classList.remove('hidden');
                    }
                    if (managerSaveButton) {
                        managerSaveButton.classList.remove('hidden');
                    }
                    if (managerAddButton) {
                        managerAddButton.classList.remove('hidden');
                    }
                    managerOpenButton.classList.add('hidden');
                    if (firstField) {
                        firstField.focus();
                    }
                };
                const hideManagerForm = () => {
                    managerForm.classList.add('hidden');
                    if (managerSubtaskEditor) {
                        managerSubtaskEditor.classList.add('hidden');
                    }
                    if (managerSaveButton) {
                        managerSaveButton.classList.add('hidden');
                    }
                    if (managerAddButton) {
                        managerAddButton.classList.add('hidden');
                    }
                    managerOpenButton.classList.remove('hidden');
                };

                managerOpenButton.addEventListener('click', showManagerForm);
                managerCancelButton.addEventListener('click', hideManagerForm);

                if (!managerForm.classList.contains('hidden') || (managerSubtaskEditor && !managerSubtaskEditor.classList.contains('hidden'))) {
                    managerOpenButton.classList.add('hidden');
                    if (managerSubtaskEditor) {
                        managerSubtaskEditor.classList.remove('hidden');
                    }
                    if (managerSaveButton) {
                        managerSaveButton.classList.remove('hidden');
                    }
                    if (managerAddButton) {
                        managerAddButton.classList.remove('hidden');
                    }
                    if (firstField) {
                        firstField.focus();
                    }
                }
            }

            const userForm = document.getElementById('user-edit-form');
            const userOpenButton = document.querySelector('[data-action="open-user-edit"]');
            const userCancelButton = userForm ? userForm.querySelector('[data-action="cancel-user-edit"]') : null;

            if (userForm && userOpenButton && userCancelButton) {
                const firstInput = userForm.querySelector('input[type="file"]');
                const showUserForm = () => {
                    userForm.classList.remove('hidden');
                    userOpenButton.classList.add('hidden');
                    if (firstInput) {
                        firstInput.focus();
                    }
                };
                const hideUserForm = () => {
                    userForm.classList.add('hidden');
                    userOpenButton.classList.remove('hidden');
                };

                userOpenButton.addEventListener('click', showUserForm);
                userCancelButton.addEventListener('click', hideUserForm);

                if (!userForm.classList.contains('hidden')) {
                    userOpenButton.classList.add('hidden');
                    if (firstInput) {
                        firstInput.focus();
                    }
                }
            }
        };

        const setupSubtaskEditor = () => {
            const container = document.querySelector('[data-subtask-container]');
            if (!container) {
                return;
            }

            let nextIndex = parseInt(container.dataset.nextIndex || '0', 10);
            if (!Number.isFinite(nextIndex)) {
                nextIndex = container.querySelectorAll('[data-subtask-index]').length;
            }

            const emptyMessage = container.querySelector('[data-subtask-empty]');
            const addButton = document.querySelector('[data-action="add-subtask"]');

            const updateEmptyState = () => {
                if (!emptyMessage) {
                    return;
                }
                const visibleItem = container.querySelector('[data-subtask-index]:not(.subtask-hidden)');
                if (visibleItem) {
                    emptyMessage.classList.add('hidden');
                } else {
                    emptyMessage.classList.remove('hidden');
                }
            };

            const buildSubtaskMarkup = (index) => `
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 space-y-3" data-subtask-index="${index}">
                                <input type="hidden" name="subtasks[${index}][id]" value="" form="manager-edit-form">
                    <input type="hidden" name="subtasks[${index}][delete]" value="0" class="subtask-delete-flag" form="manager-edit-form">
                    <div class="flex flex-col gap-3 md:flex-row md:items-center">
                        <div class="flex-1">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Title</label>
                            <input type="text" name="subtasks[${index}][title]" value="" form="manager-edit-form" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-600">
                            <input type="checkbox" name="subtasks[${index}][completed]" value="1" form="manager-edit-form" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            Completed
                        </label>
                        <button type="button" class="subtask-remove inline-flex items-center justify-center rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                            Remove
                        </button>
                    </div>
                </div>
            `;

            if (addButton) {
                addButton.addEventListener('click', () => {
                    const wrapper = document.createElement('div');
                    wrapper.innerHTML = buildSubtaskMarkup(nextIndex);
                    const newNode = wrapper.firstElementChild;
                    if (emptyMessage && emptyMessage.parentElement === container) {
                        container.insertBefore(newNode, emptyMessage);
                    } else {
                        container.appendChild(newNode);
                    }
                    nextIndex += 1;
                    container.dataset.nextIndex = String(nextIndex);
                    updateEmptyState();
                });
            }

            container.addEventListener('click', (event) => {
                const removeButton = event.target.closest('.subtask-remove');
                if (!removeButton) {
                    return;
                }

                const wrapper = removeButton.closest('[data-subtask-index]');
                if (!wrapper) {
                    return;
                }

                const deleteField = wrapper.querySelector('.subtask-delete-flag');
                const idField = wrapper.querySelector('input[name$="[id]"]');

                if (deleteField && idField && idField.value) {
                    deleteField.value = '1';
                    wrapper.classList.add('subtask-hidden');
                    wrapper.style.display = 'none';
                } else {
                    wrapper.remove();
                }

                updateEmptyState();
            });

            updateEmptyState();
        };

        initializeCustomFileInputs();
        initializeOtherPicInput();
        setupEditToggles();
        setupSubtaskEditor();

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
                success: 'border-green-200 bg-green-50 text-green-700',
                error: 'border-red-200 bg-red-50 text-red-700'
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

        function bindSubtaskForms() {
            const subtaskForms = Array.from(document.querySelectorAll('[data-subtask-form]'));
            if (subtaskForms.length === 0) {
                return;
            }

            const completionWrapper = document.querySelector('[data-completion-wrapper]');
            const completionFormContainer = completionWrapper ? completionWrapper.querySelector('[data-completion-form-container]') : null;
            const completionPlaceholder = completionWrapper ? completionWrapper.querySelector('[data-completion-placeholder]') : null;
            const forceCompletionVisible = completionWrapper ? completionWrapper.dataset.forceCompletion === 'true' : false;

            const updateCompletionVisibility = function () {
                const allCheckboxes = Array.from(document.querySelectorAll('[data-subtask-toggle]'));

                const allChecked = allCheckboxes.length > 0 && allCheckboxes.every(function (checkbox) {
                    return checkbox.checked;
                });

                const wasHidden = completionFormContainer ? completionFormContainer.classList.contains('hidden') : false;
                const shouldShowCompletion = forceCompletionVisible || allChecked;

                if (completionFormContainer) {
                    completionFormContainer.classList.toggle('hidden', !shouldShowCompletion);
                    if (!forceCompletionVisible && shouldShowCompletion && wasHidden) {
                        setTimeout(function () {
                            completionFormContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            const focusTarget = completionFormContainer.querySelector('[data-completion-photo]');
                            if (focusTarget) {
                                try {
                                    focusTarget.focus({ preventScroll: true });
                                } catch (error) {
                                    focusTarget.focus();
                                }
                            }
                        }, 150);
                    }
                }

                if (completionPlaceholder) {
                    completionPlaceholder.classList.toggle('hidden', shouldShowCompletion);
                }
            };

            const updateSubtaskStatusDisplay = function (form, payload) {
                const statusTextNode = form.querySelector('[data-subtask-status-text]');
                const separatorNode = form.querySelector('[data-subtask-status-separator]');
                const completedByNode = form.querySelector('[data-subtask-completed-by-text]');
                const checkbox = form.querySelector('[data-subtask-toggle]');
                const labelNode = form.querySelector('[data-subtask-toggle-label]');
                const stateInput = form.querySelector('[data-subtask-state]');

                if (checkbox) {
                    checkbox.checked = !!payload.is_completed;
                }
                if (stateInput) {
                    stateInput.value = payload.is_completed ? '1' : '0';
                }

                if (statusTextNode) {
                    if (payload.is_completed) {
                        const displayValue = payload.completed_at_display ? `Completed ${payload.completed_at_display}` : 'Completed';
                        statusTextNode.textContent = displayValue;
                    } else {
                        statusTextNode.textContent = 'Not completed yet';
                    }
                }

                const completedByName = payload.completed_by_name || '';
                if (separatorNode) {
                    separatorNode.classList.toggle('hidden', !completedByName);
                }
                if (completedByNode) {
                    if (completedByName) {
                        completedByNode.textContent = `by ${completedByName}`;
                        completedByNode.classList.remove('hidden');
                    } else {
                        completedByNode.textContent = '';
                        completedByNode.classList.add('hidden');
                    }
                }

                const lockAfterComplete = form.getAttribute('data-lock-after-complete') === 'true';
                if (lockAfterComplete) {
                    const shouldLock = !!payload.is_completed;
                    form.setAttribute('data-subtask-locked', shouldLock ? 'true' : 'false');
                    if (checkbox) {
                        checkbox.disabled = shouldLock;
                    }
                    if (labelNode) {
                        if (shouldLock) {
                            labelNode.classList.add('cursor-not-allowed', 'opacity-50');
                            labelNode.classList.remove('cursor-pointer');
                        } else {
                            labelNode.classList.remove('cursor-not-allowed', 'opacity-50');
                            labelNode.classList.add('cursor-pointer');
                        }
                    }
                }
            };

            subtaskForms.forEach(function (form) {
                const checkbox = form.querySelector('[data-subtask-toggle]');
                const stateInput = form.querySelector('[data-subtask-state]');
                const autoSaveEnabled = form.getAttribute('data-subtask-auto-save') !== 'false';
                const isLocked = form.getAttribute('data-subtask-locked') === 'true';

                const syncStateValue = function () {
                    if (stateInput && checkbox) {
                        stateInput.value = checkbox.checked ? '1' : '0';
                    }
                };

                syncStateValue();

                form.addEventListener('submit', function () {
                    syncStateValue();
                });

                if (!checkbox || isLocked) {
                    return;
                }

                checkbox.addEventListener('change', function () {
                    syncStateValue();

                    if (!autoSaveEnabled) {
                        updateCompletionVisibility();
                        return;
                    }

                    const isChecked = checkbox.checked;
                    const action = form.getAttribute('action');
                    const method = (form.getAttribute('method') || 'POST').toUpperCase();
                    const formData = new FormData(form);
                    formData.set('is_done', isChecked ? '1' : '0');

                    checkbox.disabled = true;

                    fetch(action, {
                        method: method === 'GET' ? 'GET' : 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: method === 'GET' ? null : formData,
                        credentials: 'same-origin',
                    })
                        .then(function (response) {
                            if (!response.ok) {
                                throw new Error('Failed to update subtask.');
                            }
                            return response.json();
                        })
                        .then(function (payload) {
                            if (!payload || payload.success !== true) {
                                throw new Error(payload && payload.message ? payload.message : 'Unable to update subtask.');
                            }
                            updateSubtaskStatusDisplay(form, payload);
                            updateCompletionVisibility();
                        })
                        .catch(function (error) {
                            const message = error && error.message ? error.message : 'Failed to update subtask.';
                            showToast(message, 'error');
                            checkbox.checked = !isChecked;
                            syncStateValue();
                        })
                        .finally(function () {
                            const shouldDisable = form.getAttribute('data-subtask-locked') === 'true';
                            checkbox.disabled = shouldDisable;
                        });
                });
            });

            updateCompletionVisibility();
        }

        function bindCompletionForms() {
            document.querySelectorAll('[data-completion-form]').forEach(function (form) {
                const photoInput = form.querySelector('[data-completion-photo]');
                const errorNode = form.querySelector('[data-photo-error]');
                let hasExisting = form.getAttribute('data-existing-photo') === 'true';

                const clearError = function () {
                    if (errorNode) {
                        errorNode.classList.add('hidden');
                        errorNode.textContent = '';
                    }
                };

                if (photoInput) {
                    photoInput.addEventListener('change', function () {
                        clearError();
                        hasExisting = photoInput.files && photoInput.files.length > 0;
                    });
                }

                form.addEventListener('submit', function (event) {
                    clearError();
                    const requiresPhoto = form.getAttribute('data-requires-photo') === 'true';
                    if (!requiresPhoto) {
                        return;
                    }

                    const hasNewPhoto = photoInput && photoInput.files && photoInput.files.length > 0;
                    if (!hasExisting && !hasNewPhoto) {
                        event.preventDefault();
                        if (errorNode) {
                            errorNode.textContent = 'Upload a completion photo before saving.';
                            errorNode.classList.remove('hidden');
                        } else {
                            alert('Upload a completion photo before saving.');
                        }
                    }
                });
            });
        }

        function setupPdfExport() {
            const button = document.querySelector('[data-export-pdf]');
            if (!button) {
                return;
            }

            const url = button.getAttribute('data-export-url');
            if (!url) {
                button.disabled = true;
                button.classList.add('opacity-50', 'cursor-not-allowed');
                return;
            }

            button.addEventListener('click', async function (event) {
                event.preventDefault();

                if (button.dataset.loading === '1') {
                    return;
                }

                button.dataset.loading = '1';
                button.setAttribute('aria-busy', 'true');
                button.classList.add(...busyClasses);

                try {
                    const previewUrl = `${url}?download=0`;
                    const iframeId = 'task-pdf-preview-frame';
                    let iframe = document.getElementById(iframeId);

                    if (!iframe) {
                        iframe = document.createElement('iframe');
                        iframe.id = iframeId;
                        iframe.className = 'no-print';
                        iframe.style.position = 'fixed';
                        iframe.style.width = '0';
                        iframe.style.height = '0';
                        iframe.style.border = '0';
                        iframe.style.visibility = 'hidden';
                        document.body.appendChild(iframe);
                    }

                    iframe.onload = function () {
                        try {
                            const frameWindow = iframe.contentWindow;
                            if (frameWindow) {
                                frameWindow.focus();
                            }
                        } catch (err) {
                            console.error(err);
                        }

                        setTimeout(() => {
                            iframe.removeAttribute('src');
                        }, 1500);
                    };

                    const urlWithTs = previewUrl.includes('?')
                        ? `${previewUrl}&ts=${Date.now()}`
                        : `${previewUrl}?ts=${Date.now()}`;
                    iframe.src = urlWithTs;
                } catch (error) {
                    const fallback = error && error.message ? error.message : 'PDF export failed.';
                    showToast(fallback, 'error');
                } finally {
                    button.dataset.loading = '0';
                    button.removeAttribute('aria-busy');
                    button.classList.remove(...busyClasses);
                }
            });
        }

        function setupExcelExport() {
            document.querySelectorAll('[data-export-excel]').forEach(function (button) {
                const url = button.getAttribute('data-export-url');
                if (!url) {
                    button.disabled = true;
                    button.classList.add('opacity-50', 'cursor-not-allowed');
                    return;
                }

                button.addEventListener('click', function (event) {
                    event.preventDefault();
                    window.location.href = url;
                });
            });
        }

        bindSubtaskForms();
        bindCompletionForms();
        setupPdfExport();
        setupExcelExport();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
</script>
@endpush
