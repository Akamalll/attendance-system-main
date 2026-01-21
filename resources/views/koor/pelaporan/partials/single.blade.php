@php
    /** @var \App\Models\Task $task */
    $task = $entry['task'];
    $entryId = $entry['entry_id'] ?? ('task-' . $task->id);
    $formId = \Illuminate\Support\Str::slug($entryId, '-') . '-delete-form';

    $task->loadMissing('subtasks');
    $progress = (int) round($task->progress ?? 0);

    $statusKey = \App\Models\Task::canonicalStatus($task->status ?? \App\Models\Task::STATUS_ASSIGNED);
    $statusLabelMap = [
        \App\Models\Task::STATUS_ASSIGNED => 'Assigned',
        \App\Models\Task::STATUS_ON_PROGRESS => 'In Progress',
        \App\Models\Task::STATUS_SELESAI => 'Completed',
        \App\Models\Task::STATUS_CANCELED => 'Canceled',
    ];
    $statusLabel = $statusLabelMap[$statusKey] ?? \App\Models\Task::displayStatusLabel($statusKey);
    $isDone = \Illuminate\Support\Str::lower($statusKey) === \Illuminate\Support\Str::lower(\App\Models\Task::STATUS_SELESAI);

    $statusColors = [
        \App\Models\Task::STATUS_ASSIGNED => 'text-gray-500',
        \App\Models\Task::STATUS_ON_PROGRESS => 'text-yellow-500',
        \App\Models\Task::STATUS_SELESAI => 'text-green-600',
        \App\Models\Task::STATUS_CANCELED => 'text-red-500',
    ];
    $statusClass = $statusColors[$statusKey] ?? 'text-slate-600';

    $finishedAt = $task->completed_at ?: ($isDone ? $task->updated_at : null);
    $finishedAtDisplay = $finishedAt instanceof \Carbon\CarbonInterface
        ? $finishedAt->timezone(config('app.timezone'))->format('d/m/Y H:i')
        : null;

@endphp

<tbody class="entry entry--single border-t border-blue-100 first:border-t-0" data-entry-id="{{ $entryId }}">
    <tr class="bg-white transition-colors duration-200 hover:bg-blue-50">
        <td class="px-4 py-4 align-middle">
            <div class="flex flex-col gap-1">
                <a href="{{ route('tasks.show', $task) }}" class="text-sm font-semibold text-blue-700 underline-offset-4 hover:underline">
                    {{ $task->nama }}
                </a>
            </div>
        </td>
        <td class="px-4 py-4 text-center align-middle text-sm text-gray-600">
            @if($finishedAtDisplay)
                <time datetime="{{ $finishedAt ? $finishedAt->toIso8601String() : '' }}" class="font-semibold text-blue-700">
                    {{ $finishedAtDisplay }}
                </time>
            @else
                <span class="text-xs text-gray-500">-</span>
            @endif
        </td>
        <td class="px-4 py-4 align-middle text-center">
            <span class="text-sm font-semibold {{ $statusClass }}">{{ $statusLabel }}</span>
        </td>
        <td class="px-4 py-4 align-middle">
            <div class="flex items-center justify-center gap-2">
                <form
                    id="{{ $formId }}"
                    method="POST"
                    action="{{ route('tasks.destroy', $task) }}"
                    data-task-delete
                    class="inline-flex">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="confirmation" value="">
                    <button
                        type="button"
                        data-open-delete-modal
                        data-form-id="{{ $formId }}"
                        data-task-name="{{ $task->nama }}"
                        class="inline-flex items-center justify-center rounded-full border border-red-300 bg-red-100 px-3 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-200 focus-visible:ring-offset-1">
                        Delete
                    </button>
                </form>
            </div>
        </td>
    </tr>
</tbody>
