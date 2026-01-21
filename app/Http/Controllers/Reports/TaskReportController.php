<?php

namespace App\Http\Controllers\Reports;

use App\Exports\TasksWorkbookExport;
use App\Models\Task;
use App\Models\TaskStatusLog;
use App\Models\User;
use App\Support\TaskListingQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class TaskReportController extends BaseReportController
{
    public function index(Request $request)
    {
        $this->authorizeReports();

        [$taskContext, $taskFilters] = $this->resolveTaskFilters($request);
        [$taskEntries, $allTaskCollection] = $this->loadTaskEntries($taskContext);
        $taskSummary = $this->summarizeTasks($allTaskCollection);
        $statusOptions = $this->taskStatusOptions();

        return view('koor.exports.reports', [
            'taskEntries' => $taskEntries,
            'taskSummary' => $taskSummary,
            'taskFilters' => $taskFilters,
            'taskStatusOptions' => $statusOptions,
        ]);
    }

    public function exportTasksPdf(Request $request)
    {
        $this->authorizeReports();

        $selection = $this->parseIdList($request->query('task_ids', ''));
        [$taskContext] = $this->resolveTaskFilters($request);

        $tasks = $this->collectTasksForExport($taskContext, $selection);
        if ($tasks->isEmpty()) {
            return back()->with('error', 'No tasks matched the export criteria.');
        }

        $creatorMap = $this->resolveCreatorMap($tasks);
        $tasksData = $tasks->map(fn (Task $task) => $this->buildTaskPdfPayload($task, $creatorMap))->values()->all();
        $summary = $this->summarizeTasks($tasks);
        $filters = $this->exportTaskFilterMetadata($taskContext);

        $generatedAt = now(self::TIMEZONE);
        $taskIdsParam = implode(',', $selection);

        $downloadOverrides = [];
        if ($taskIdsParam !== '') {
            $downloadOverrides['task_ids'] = $taskIdsParam;
        }

        return $this->respondWithPdf(
            $request,
            'reports.exports.tasks-batch-pdf',
            [
                'tasksData' => $tasksData,
                'summary' => $summary,
                'filters' => $filters,
            ],
            'koor.reports.tasks.export_pdf',
            [],
            'laporan-tugas',
            $generatedAt,
            $downloadOverrides
        );
    }

    public function exportTasksExcel(Request $request)
    {
        $this->authorizeReports();

        $selection = $this->parseIdList($request->query('task_ids', ''));
        [$taskContext] = $this->resolveTaskFilters($request);

        $tasks = $this->collectTasksForExport($taskContext, $selection);
        if ($tasks->isEmpty()) {
            return back()->with('error', 'No tasks matched the export criteria.');
        }

        [$taskRows, $detailRows] = $this->buildTaskExportRows($tasks);

        $generatedAt = now(self::TIMEZONE);
        $filters = array_merge($this->exportTaskFilterMetadata($taskContext), [
            'start_date' => $taskContext['start_date_input'] ?? '',
            'end_date' => $taskContext['end_date_input'] ?? '',
            'status' => $taskContext['status'] ?? '',
            'search' => $taskContext['search'] ?? '',
        ]);

        $export = new TasksWorkbookExport(
            $taskRows,
            $detailRows,
            $this->summarizeTasks($tasks),
            $filters,
            self::TIMEZONE_LABEL,
            $generatedAt->format('d/m/Y H:i'),
            Auth::user()?->name
        );

        $fileName = sprintf('laporan-tugas-%s.xlsx', $generatedAt->format('Ymd-Hi'));
        return Excel::download($export, $fileName, ExcelFormat::XLSX);
    }

    private function resolveTaskFilters(Request $request): array
    {
        $context = TaskListingQuery::resolve($request, [
            'default_statuses' => [
                Task::STATUS_ASSIGNED,
                Task::STATUS_ON_PROGRESS,
                Task::STATUS_SELESAI,
                Task::STATUS_CANCELED,
            ],
            'allowed_status_filters' => [
                Task::STATUS_ASSIGNED,
                Task::STATUS_ON_PROGRESS,
                Task::STATUS_SELESAI,
                Task::STATUS_CANCELED,
            ],
            'default_range_days' => self::DEFAULT_TASK_RANGE_DAYS,
            'apply_search' => true,
        ]);

        $filters = [
            'start_date' => $context['start_date_input'] ?? '',
            'end_date' => $context['end_date_input'] ?? '',
            'status' => $context['status'] ?? '',
            'search' => $context['search'] ?? '',
            'query' => [
                'start_date' => $context['start_date_input'] ?? '',
                'end_date' => $context['end_date_input'] ?? '',
                'status' => $context['status'] ?? '',
                'q' => $context['search'] ?? '',
            ],
        ];

        return [$context, $filters];
    }

    private function loadTaskEntries(array $context): array
    {
        $query = Task::query()
            ->with([
                'subtasks' => function ($subtaskQuery) {
                    $subtaskQuery->orderBy('position');
                },
            ]);

        TaskListingQuery::apply($query, $context);

        $orderedQuery = clone $query;

        $tasksForSummary = (clone $query)
            ->orderByDesc('updated_at')
            ->orderByDesc('completed_at')
            ->orderByDesc('created_at')
            ->get();

        $creatorMap = $this->resolveCreatorMap($tasksForSummary);

        $perPage = 10;
        $paginator = $orderedQuery
            ->orderByDesc('updated_at')
            ->orderByDesc('completed_at')
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        $collection = $paginator->getCollection()->map(function (Task $task) use ($creatorMap) {
            $task->loadMissing('subtasks');
            return $this->formatTaskForReport($task, $creatorMap);
        })->values();

        $paginator->setCollection($collection);

        return [$paginator, $tasksForSummary];
    }

    private function summarizeTasks(Collection $tasks): array
    {
        $total = $tasks->count();
        $completed = $tasks->filter(fn (Task $task) => Task::canonicalStatus($task->status) === Task::STATUS_SELESAI)->count();
        $canceled = $tasks->filter(fn (Task $task) => Task::canonicalStatus($task->status) === Task::STATUS_CANCELED)->count();
        $inProgress = $tasks->filter(fn (Task $task) => Task::canonicalStatus($task->status) === Task::STATUS_ON_PROGRESS)->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'canceled' => $canceled,
            'in_progress' => $inProgress,
            'pending' => max(0, $total - $completed - $canceled - $inProgress),
        ];
    }

    private function taskStatusOptions(): array
    {
        return [
            '' => 'All Statuses',
            Task::STATUS_ASSIGNED => 'Assigned',
            Task::STATUS_ON_PROGRESS => 'In Progress',
            Task::STATUS_SELESAI => 'Completed',
            Task::STATUS_CANCELED => 'Canceled',
        ];
    }

    private function parseIdList(string $value): array
    {
        return collect(explode(',', $value))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function collectTasksForExport(array $context, array $selection): Collection
    {
        $query = Task::query()
            ->with([
                'subtasks' => function ($subtaskQuery) {
                    $subtaskQuery->orderBy('position');
                },
                'subtasks.completedBy',
                'statusLogs' => function ($logQuery) {
                    $logQuery->orderBy('created_at');
                },
                'statusLogs.user',
                'completedBy',
                'canceledBy',
            ]);

        TaskListingQuery::apply($query, $context);

        if (! empty($selection)) {
            $query->whereIn('id', $selection);
        }

        return $query
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->get();
    }

    private function formatTaskForReport(Task $task, array $creatorMap = []): array
    {
        $statusKey = Task::canonicalStatus($task->status);
        $statusLabel = $this->reportStatusLabel($statusKey);
        $statusColorClass = $this->statusColorClass($statusKey);
        $dueDate = $task->tenggat_waktu instanceof Carbon
            ? $task->tenggat_waktu
            : ($task->tenggat_waktu ? Carbon::parse($task->tenggat_waktu) : null);

        $picNames = $task->pic_list->implode(', ');

        return [
            'task' => $task,
            'id' => $task->id,
            'name' => $task->nama,
            'status_key' => $statusKey,
            'status_label' => $statusLabel,
            'status_color' => $statusColorClass,
            'progress' => (int) ($task->progress ?? 0),
            'due_date_display' => $dueDate ? $dueDate->format('d/m/Y') : '-',
            'due_date_iso' => $dueDate ? $dueDate->toDateString() : null,
            'pic_names' => $picNames !== '' ? $picNames : '-',
            'pic_raw' => $task->pic_list,
            'updated_at_display' => $task->updated_at ? $task->updated_at->timezone(self::TIMEZONE)->format('d/m/Y H:i') : '-',
            'created_at_display' => $task->created_at ? $task->created_at->timezone(self::TIMEZONE)->format('d/m/Y H:i') : '-',
            'creator_name' => $creatorMap[$task->created_by] ?? '-',
            'detail_url' => route('tasks.show', $task),
            'pdf_preview_url' => route('tasks.export_pdf', ['task' => $task]),
        ];
    }

    private function exportTaskFilterMetadata(array $context): array
    {
        return [
            'start_date' => $context['start_date_input'] ?? '',
            'end_date' => $context['end_date_input'] ?? '',
            'status' => $context['status'] ?? '',
            'search' => $context['search'] ?? '',
        ];
    }

    private function buildTaskExportRows(Collection $tasks): array
    {
        $tz = self::TIMEZONE;
        $taskRows = [];
        $detailRows = [];
        $creatorMap = $this->resolveCreatorMap($tasks);

        foreach ($tasks as $task) {
            $picCollection = $task->pic_list;

            $taskRows[] = [
                $task->id,
                $task->nama,
                Str::limit((string) $task->deskripsi, 200),
                $this->reportStatusLabel($task->status),
                (int) round($task->progress ?? 0),
                $task->created_at ? $task->created_at->timezone($tz)->format('d/m/Y H:i') : '-',
                $task->updated_at ? $task->updated_at->timezone($tz)->format('d/m/Y H:i') : '-',
                $task->tenggat_waktu ? Carbon::parse($task->tenggat_waktu)->timezone($tz)->format('d/m/Y') : '-',
                $picCollection->filter()->implode(', ') ?: '-',
                $task->pic_peminta ?: '-',
                $creatorMap[$task->created_by] ?? '-',
            ];

            foreach ($task->subtasks as $subtask) {
                $detailRows[] = [
                    'Subtask',
                    $subtask->id,
                    $task->id,
                    $subtask->title ?: '-',
                    $subtask->is_completed ? 'Completed' : 'In Progress',
                    $subtask->completed_at
                        ? $subtask->completed_at->timezone($tz)->format('d/m/Y H:i')
                        : ($subtask->updated_at ? $subtask->updated_at->timezone($tz)->format('d/m/Y H:i') : '-'),
                    '-',
                    $subtask->completion_note ?: '-',
                    optional($subtask->completedBy)->name ?: '-',
                    '-',
                ];
            }

            $statusLogs = $task->statusLogs instanceof Collection
                ? $task->statusLogs->sortBy('created_at')
                : collect();

            foreach ($statusLogs as $log) {
                $detailRows[] = [
                    'Status History',
                    $log->id,
                    $task->id,
                    trim($this->reportStatusLabel($log->old_status) . ' -> ' . $this->reportStatusLabel($log->new_status)),
                    $this->reportStatusLabel($log->new_status),
                    $log->created_at ? $log->created_at->timezone($tz)->format('d/m/Y H:i') : '-',
                    '-',
                    $log->context['note'] ?? '-',
                    optional($log->user)->name ?: '-',
                    '-',
                ];
            }
        }

        return [$taskRows, $detailRows];
    }

    private function buildTaskPdfPayload(Task $task, array $creatorMap = []): array
    {
        $tz = self::TIMEZONE;
        $statusLabel = $this->reportStatusLabel($task->status);
        $progressPercent = (int) round($task->progress ?? 0);

        $picList = $task->pic_list instanceof Collection ? $task->pic_list : collect($task->pic_list);
        $picNames = $picList->filter()->implode(', ') ?: '-';

        $createdAtDisplay = $task->created_at ? $task->created_at->timezone($tz)->format('d/m/Y H:i') : null;
        $updatedAtDisplay = $task->updated_at ? $task->updated_at->timezone($tz)->format('d/m/Y H:i') : null;
        $dueDateDisplay = $task->tenggat_waktu
            ? Carbon::parse($task->tenggat_waktu)->timezone($tz)->format('d/m/Y H:i')
            : null;
        $canceledAtDisplay = $task->canceled_at ? $task->canceled_at->timezone($tz)->format('d/m/Y H:i') : null;

        $subtasks = $task->subtasks instanceof Collection
            ? $task->subtasks->sortBy('position')->map(function ($subtask) use ($tz) {
                $statusLabel = $subtask->is_completed ? 'Completed' : 'In Progress';
                $completedAt = $subtask->completed_at
                    ? $subtask->completed_at->timezone($tz)->format('d/m/Y H:i')
                    : null;

                return [
                    'title' => $subtask->title ?: '-',
                    'status' => $statusLabel,
                    'completed_at' => $completedAt,
                    'note' => $subtask->completion_note,
                    'pic' => optional($subtask->completedBy)->name,
                ];
            })->values()
            : collect();

        $history = $task->statusLogs instanceof Collection
            ? $task->statusLogs->sortBy('created_at')->map(function (TaskStatusLog $log) use ($tz) {
                $timestamp = $log->created_at
                    ? $log->created_at->timezone($tz)->format('d/m/Y H:i')
                    : null;

                return [
                    'timestamp' => $timestamp,
                    'old_status' => $this->reportStatusLabel($log->old_status),
                    'new_status' => $this->reportStatusLabel($log->new_status),
                    'user' => optional($log->user)->name,
                    'note' => $log->context['note'] ?? null,
                ];
            })->values()
            : collect();

        return [
            'task' => $task,
            'statusLabel' => $statusLabel,
            'progressPercent' => $progressPercent,
            'picList' => $picList,
            'picNames' => $picNames,
            'creatorName' => $creatorMap[$task->created_by] ?? '-',
            'history' => $history,
            'subtasks' => $subtasks,
            'completionPhotoInline' => $this->encodeImageForPdf($task->completion_photo),
            'initialPhotoInline' => $this->encodeImageForPdf($task->photo),
            'createdAtDisplay' => $createdAtDisplay,
            'updatedAtDisplay' => $updatedAtDisplay,
            'dueDateDisplay' => $dueDateDisplay,
            'canceledAtDisplay' => $canceledAtDisplay,
            'completionNote' => $task->completion_note ?: null,
            'cancelReason' => $task->cancel_reason ?: null,
        ];
    }

    private function resolveCreatorMap(Collection $tasks): array
    {
        $ids = $tasks->pluck('created_by')->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        return User::query()
            ->whereIn('id', $ids)
            ->pluck('name', 'id')
            ->toArray();
    }

    private function reportStatusLabel(?string $statusKey): string
    {
        return match (Task::canonicalStatus($statusKey)) {
            Task::STATUS_ASSIGNED => 'Assigned',
            Task::STATUS_ON_PROGRESS => 'In Progress',
            Task::STATUS_SELESAI => 'Completed',
            Task::STATUS_CANCELED => 'Canceled',
            default => 'Unknown',
        };
    }

    private function encodeImageForPdf(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $candidates = [];

        $normalized = $this->normalizePhotoPath($path);
        if ($normalized) {
            $candidates[] = storage_path('app/public/' . ltrim($normalized, '/'));
            $candidates[] = public_path($normalized);
        }

        $trimmed = ltrim(str_replace('\\', '/', (string) $path), '/');
        if ($trimmed !== '') {
            $candidates[] = storage_path('app/public/' . $trimmed);
            $candidates[] = public_path($trimmed);
        }

        foreach ($candidates as $candidate) {
            if (! $candidate || ! file_exists($candidate)) {
                continue;
            }

            $contents = @file_get_contents($candidate);
            if ($contents === false) {
                continue;
            }

            $mimeType = mime_content_type($candidate) ?: 'image/jpeg';

            return 'data:' . $mimeType . ';base64,' . base64_encode($contents);
        }

        return null;
    }

    private function normalizePhotoPath(?string $photo): ?string
    {
        if (! $photo) {
            return null;
        }

        $normalized = str_replace('\\', '/', $photo);
        $normalized = ltrim($normalized, '/');

        if ($normalized === '') {
            return null;
        }

        if (Str::startsWith($normalized, 'storage/')) {
            $normalized = Str::after($normalized, 'storage/');
        }

        if (Str::startsWith($normalized, 'public/')) {
            $normalized = Str::after($normalized, 'public/');
        }

        return $normalized === '' ? null : $normalized;
    }

    private function statusColorClass(?string $statusKey): string
    {
        return match (Task::canonicalStatus($statusKey)) {
            Task::STATUS_ON_PROGRESS => 'text-yellow-500',
            Task::STATUS_SELESAI => 'text-green-600',
            Task::STATUS_CANCELED => 'text-red-500',
            default => 'text-gray-500',
        };
    }
}
