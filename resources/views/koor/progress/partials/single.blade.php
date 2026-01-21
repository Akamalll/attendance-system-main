@php
    use App\Models\Task;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Str;

    /** @var \App\Models\Task $task */
    $task = $entry['task'];
    $entryId = $entry['entry_id'] ?? ('task-' . $task->id);

    $statusKey = Task::canonicalStatus($entry['status_key'] ?? $task->status ?? Task::STATUS_ASSIGNED);
    $statusLabelMap = [
        Task::STATUS_ASSIGNED => 'Assigned',
        Task::STATUS_ON_PROGRESS => 'In Progress',
        Task::STATUS_SELESAI => 'Completed',
        Task::STATUS_CANCELED => 'Canceled',
    ];
    $statusLabel = $statusLabelMap[$statusKey] ?? Task::displayStatusLabel($statusKey);

    $statusColors = [
        Task::STATUS_ASSIGNED => 'text-gray-500',
        Task::STATUS_ON_PROGRESS => 'text-yellow-500',
        Task::STATUS_SELESAI => 'text-green-600',
        Task::STATUS_CANCELED => 'text-red-500',
    ];
    $statusColor = $statusColors[$statusKey] ?? 'text-slate-600';

    $progressPercent = (int) ($entry['progress'] ?? ($task->progress ?? 0));
    $progressPercent = max(0, min(100, $progressPercent));

    $rawDueDate = $entry['due_date'] ?? $task->tenggat_waktu ?? null;
    $dueDate = $rawDueDate instanceof Carbon ? $rawDueDate : ($rawDueDate ? Carbon::parse($rawDueDate) : null);

    $canManageTasks = !empty($canManageTasks);
    $canCancelTask = $canManageTasks && in_array($statusKey, [Task::STATUS_ASSIGNED, Task::STATUS_ON_PROGRESS], true);
    $canDeleteTask = $canManageTasks && in_array($statusKey, [Task::STATUS_ASSIGNED, Task::STATUS_ON_PROGRESS, Task::STATUS_CANCELED], true);

    $formIdBase = Str::slug($entryId, '-');
    $cancelFormId = $formIdBase . '-cancel-form';
    $deleteFormId = $formIdBase . '-delete-form';
    $searchTerm = Str::lower(trim((string) ($entry['search_term'] ?? $task->nama ?? '')));
@endphp

<tbody class="entry entry--single" data-entry-id="{{ $entryId }}" data-search-term="{{ e($searchTerm) }}">
    <tr class="entry-row bg-white transition-colors duration-150 hover:bg-slate-50">
        <td class="col-task min-w-[200px] px-3 py-2 align-middle">
            <div class="flex flex-col gap-0.5">
                <a href="{{ route('tasks.show', $task) }}" class="text-[13px] font-semibold leading-snug text-blue-700 underline-offset-4 hover:underline">
                    {{ $task->nama }}
                </a>
                @if(! empty($task->keterangan))
                    <span class="text-[11px] text-gray-500">{{ $task->keterangan }}</span>
                @endif
            </div>
        </td>
        <td class="col-date px-3 py-2 align-middle text-center whitespace-nowrap text-[12px]">
            @if($dueDate)
                <time datetime="{{ $dueDate->toIso8601String() }}" class="font-semibold text-slate-700">{{ $dueDate->format('d/m/Y') }}</time>
            @else
                <span class="text-[11px] text-gray-400">-</span>
            @endif
        </td>
        <td class="col-progress px-3 py-2 align-middle">
            <div class="flex flex-col items-center gap-0.5">
                <div class="relative h-1.5 w-full rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-gradient-to-r from-blue-400 via-blue-500 to-blue-600 transition-all duration-300" style="width: {{ $progressPercent }}%;"></div>
                </div>
                <span class="text-[11px] font-semibold text-slate-700">{{ $progressPercent }}%</span>
            </div>
        </td>
        <td class="col-status px-3 py-2 align-middle text-center">
            <div class="flex items-center justify-center">
                <span class="text-sm font-semibold {{ $statusColor }}">{{ $statusLabel }}</span>
            </div>
        </td>
        @if($canManageTasks)
            <td class="col-actions px-3 py-2 align-middle">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    @if($canCancelTask)
                        <form
                            id="{{ $cancelFormId }}"
                            method="POST"
                            action="{{ route('tasks.cancel', $task) }}"
                            data-task-cancel
                            data-task-name="{{ $task->nama }}"
                            class="inline-flex">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="cancel_reason" value="">
                                <button
                                    type="button"
                                    data-open-cancel-modal
                                    data-form-id="{{ $cancelFormId }}"
                                    data-task-name="{{ $task->nama }}"
                                    class="inline-flex items-center justify-center rounded-full border border-amber-300 bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700 transition hover:bg-amber-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-200 focus-visible:ring-offset-1">
                                Cancel
                                </button>
                        </form>
                    @endif

                    @if($canDeleteTask)
                        <form
                            id="{{ $deleteFormId }}"
                            method="POST"
                            action="{{ route('tasks.destroy', $task) }}"
                            data-task-delete
                            data-task-name="{{ $task->nama }}"
                            class="inline-flex">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="confirmation" value="">
                                <button
                                    type="button"
                                    data-open-delete-modal
                                    data-form-id="{{ $deleteFormId }}"
                                    data-task-name="{{ $task->nama }}"
                                    class="inline-flex items-center justify-center rounded-full border border-red-300 bg-red-100 px-3 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-200 focus-visible:ring-offset-1">
                                Delete
                                </button>
                        </form>
                    @endif

                    @if(! $canCancelTask && ! $canDeleteTask)
                        <span class="text-[11px] text-gray-400">No actions available</span>
                    @endif
                </div>
            </td>
        @endif
    </tr>
</tbody>
