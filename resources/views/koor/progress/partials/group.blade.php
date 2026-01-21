@php
    use App\Models\Task;
    use Illuminate\Support\Str;

    $status = Task::canonicalStatus($entry['status'] ?? Task::STATUS_ASSIGNED);
    $statusLabelMap = [
        Task::STATUS_ASSIGNED => 'Assigned',
        Task::STATUS_ON_PROGRESS => 'In Progress',
        Task::STATUS_SELESAI => 'Completed',
        Task::STATUS_CANCELED => 'Canceled',
    ];
    $statusLabel = $statusLabelMap[$status] ?? Task::displayStatusLabel($status);

    $statusColors = [
        Task::STATUS_ASSIGNED => 'text-gray-500',
        Task::STATUS_ON_PROGRESS => 'text-yellow-500',
        Task::STATUS_SELESAI => 'text-green-600',
        Task::STATUS_CANCELED => 'text-red-500',
    ];
    $statusColor = $statusColors[$status] ?? 'text-slate-600';

    $progressPercent = (int) ($entry['progress_percent'] ?? 0);
    $progressPercent = max(0, min(100, $progressPercent));

    $entryId = $entry['entry_id'] ?? uniqid('group-');
    $dueDate = $entry['due_date'] ?? null;

    $canManageTasks = !empty($canManageTasks);
    $searchTerm = Str::lower(trim((string) ($entry['search_term'] ?? ($entry['main_title'] ?? ''))));
@endphp

<tbody class="entry entry--group" data-entry-id="{{ $entryId }}" data-search-term="{{ e($searchTerm) }}">
    <tr class="entry-row bg-white transition-colors duration-150 hover:bg-slate-50">
        <td class="col-task px-3 py-2 align-middle">
            <div class="flex flex-col gap-0.5">
                <span class="text-[13px] font-semibold leading-snug text-gray-800">{{ $entry['main_title'] ?? 'Work Group' }}</span>
                @if(($entry['total_subtasks'] ?? 0) > 0)
                    <span class="text-[11px] text-gray-500">{{ $entry['total_subtasks'] }} linked subtasks</span>
                @endif
            </div>
        </td>
        <td class="col-date px-3 py-2 text-center align-middle whitespace-nowrap text-[12px]">
            @if($dueDate)
                <span class="font-semibold text-slate-700">{{ $dueDate }}</span>
            @else
                <span class="text-[11px] text-gray-400">-</span>
            @endif
        </td>
        <td class="col-progress px-3 py-2 align-middle">
            <div class="flex flex-col items-center gap-0.5">
                <div class="relative h-1.5 w-full rounded-full bg-blue-100">
                    <div class="h-full rounded-full bg-gradient-to-r from-blue-400 via-blue-500 to-blue-600 transition-all duration-300" style="width: {{ $progressPercent }}%;"></div>
                </div>
                <span class="text-[11px] font-semibold text-blue-700">{{ $progressPercent }}%</span>
            </div>
        </td>
        <td class="col-status px-3 py-2 align-middle text-center">
            <span class="text-sm font-semibold {{ $statusColor }}">{{ $statusLabel }}</span>
        </td>
        @if($canManageTasks)
            <td class="col-actions px-3 py-2 align-middle text-center">
                <span class="text-[11px] text-gray-400">-</span>
            </td>
        @endif
    </tr>
</tbody>
