@php
    $entryId      = $entry['entry_id'] ?? uniqid('entry-');
    $deleteFormId = \Illuminate\Support\Str::slug($entryId, '-') . '-delete-form';
    $mainTitle    = $entry['main_title'] ?? 'Work';
    $mainTask     = $entry['main_task'] ?? null;
    $subtasks     = collect($entry['subtasks'] ?? []);
    $fallbackTask = optional($subtasks->first())['task'] ?? null;
    $primaryTask  = $mainTask ?: $fallbackTask;

    $progressPercent = (int) max(0, min(100, $entry['progress_percent'] ?? 0));
    $isDone = (bool) ($entry['is_done'] ?? false);

    $status = \App\Models\Task::STATUS_ASSIGNED;
    if ($isDone) {
        $status = \App\Models\Task::STATUS_SELESAI;
    } elseif ($progressPercent > 0) {
        $status = \App\Models\Task::STATUS_ON_PROGRESS;
    }

    $status = \App\Models\Task::canonicalStatus($status);
    $statusLabelMap = [
        \App\Models\Task::STATUS_ASSIGNED => 'Assigned',
        \App\Models\Task::STATUS_ON_PROGRESS => 'In Progress',
        \App\Models\Task::STATUS_SELESAI => 'Completed',
        \App\Models\Task::STATUS_CANCELED => 'Canceled',
    ];
    $statusLabel = $statusLabelMap[$status] ?? \App\Models\Task::displayStatusLabel($status);

    $statusStyles = [
        \App\Models\Task::STATUS_SELESAI => ['bg' => 'bg-green-100 text-green-700 border border-green-200', 'dot' => 'bg-green-500'],
        \App\Models\Task::STATUS_ON_PROGRESS => ['bg' => 'bg-yellow-100 text-yellow-700 border border-yellow-200', 'dot' => 'bg-yellow-500'],
        \App\Models\Task::STATUS_ASSIGNED => ['bg' => 'bg-red-100 text-red-700 border border-red-200', 'dot' => 'bg-red-500'],
    ];

    $statusClass = $statusStyles[$status]['bg'] ?? 'bg-red-100 text-red-700 border border-red-200';
    $statusDotClass = $statusStyles[$status]['dot'] ?? 'bg-red-500';

    $finishedAt = null;
    if ($isDone) {
        $candidates = collect();
        if ($primaryTask && $primaryTask->completed_at) {
            $candidates->push($primaryTask->completed_at);
        }
        $subtasks->each(function ($item) use ($candidates) {
            $task = $item['task'] ?? null;
            if ($task && $task->completed_at) {
                $candidates->push($task->completed_at);
            }
        });
        $finishedAt = $candidates
            ->filter()
            ->sortByDesc(fn ($date) => $date instanceof \Carbon\CarbonInterface ? $date->getTimestamp() : 0)
            ->first();
    }

    $finishedAtDisplay = $finishedAt instanceof \Carbon\CarbonInterface
        ? $finishedAt->timezone(config('app.timezone'))->format('d/m/Y H:i')
        : null;

@endphp

<tbody class="entry entry--group border-t border-blue-100 first:border-t-0" data-entry-id="{{ $entryId }}">
    <tr class="bg-white transition-colors duration-200 hover:bg-blue-50">
        <td class="px-4 py-4 align-middle">
            <div class="flex flex-col gap-1">
                @if($primaryTask)
                    <a href="{{ route('tasks.show', $primaryTask) }}" class="text-sm font-semibold text-blue-700 underline-offset-4 hover:underline">
                        {{ $mainTitle }}
                    </a>
                @else
                    <span class="text-sm font-semibold text-gray-800">{{ $mainTitle }}</span>
                @endif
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
            @if($primaryTask)
                <div class="flex items-center justify-center gap-2">
                    <a href="{{ route('tasks.show', $primaryTask) }}" class="inline-flex items-center justify-center rounded-full border border-blue-300 bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 transition hover:bg-blue-200">
                        Details
                    </a>
                    <form
                        id="{{ $deleteFormId }}"
                        method="POST"
                        action="{{ route('tasks.destroy', $primaryTask) }}"
                        data-task-delete
                        class="inline-flex">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="confirmation" value="">
                        <button
                            type="button"
                            data-open-delete-modal
                            data-form-id="{{ $deleteFormId }}"
                            data-task-name="{{ $primaryTask ? $primaryTask->nama : $mainTitle }}"
                            class="inline-flex items-center justify-center rounded-full border border-red-300 bg-red-100 px-3 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-200 focus-visible:ring-offset-1">
                            Delete
                        </button>
                    </form>
                </div>
            @else
                <span class="text-xs text-gray-400">-</span>
            @endif
        </td>
    </tr>
</tbody>
