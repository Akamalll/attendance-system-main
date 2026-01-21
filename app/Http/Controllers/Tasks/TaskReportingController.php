<?php

namespace App\Http\Controllers\Tasks;

use App\Exports\TasksWorkbookExport;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Tasks\Concerns\InteractsWithTasks;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskListingQuery;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class TaskReportingController extends Controller
{
    use InteractsWithTasks;

    public function progressKoor()
    {
        $this->assertCanManageTasks();

        $data = $this->buildProgressListingData(request());
        $entries = $data['entries'];

        $perPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginatedEntries = new LengthAwarePaginator(
            $entries->forPage($page, $perPage)->values(),
            $entries->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return view('koor.progress.index', [
            'entries' => $paginatedEntries,
            'summary' => $data['summary'],
            'filters' => $data['filters'],
            'search' => $data['search'],
            'hasManualDateFilter' => $data['hasManualDateFilter'],
            'noRecentTasks' => $data['noRecentTasks'],
            'hasSearch' => $data['hasSearch'],
            'hasStatusFilter' => $data['hasStatusFilter'],
            'hasDateFilter' => $data['hasDateFilter'],
            'canManageTasks' => $this->userCanManageTasks(),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $this->assertCanManageTasks();

        try {
            if (ob_get_level() > 0) {
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
            }

            $data = $this->buildProgressListingData($request);
            /** @var \Illuminate\Support\Collection<int, Task> $tasks */
            $tasks = $data['raw_tasks'];

            $tasks->load([
                'subtasks' => function ($query) {
                    $query->orderBy('position');
                },
                'subtasks.completedBy',
                'statusLogs' => function ($query) {
                    $query->orderBy('created_at');
                },
                'statusLogs.user',
                'completedBy',
                'canceledBy',
            ]);

            $exportTimezone = 'Asia/Jakarta';
            $timezoneLabel = 'WIB';
            $generatedAt = now()->timezone($exportTimezone);
            $currentUser = Auth::user();

            $creatorMap = User::query()
                ->whereIn('id', $tasks->pluck('created_by')->filter()->unique())
                ->pluck('name', 'id');

            $taskRows = [];

            foreach ($tasks as $task) {
                $picCollection = $task->pic_list instanceof Collection
                    ? $task->pic_list
                    : collect($task->pic_list);

                $taskRows[] = [
                    $task->id,
                    $task->nama,
                    Str::limit((string) $task->deskripsi, 200),
                    Task::displayStatusLabel($task->status),
                    (int) round($task->progress ?? 0),
                    $task->created_at ? $task->created_at->timezone($exportTimezone)->format('d/m/Y H:i') : '-',
                    $task->updated_at ? $task->updated_at->timezone($exportTimezone)->format('d/m/Y H:i') : '-',
                    $task->tenggat_waktu ? Carbon::parse($task->tenggat_waktu)->timezone($exportTimezone)->format('d/m/Y') : '-',
                    $picCollection->filter()->implode(', ') ?: '-',
                    $task->pic_peminta ?: '-',
                    $creatorMap[$task->created_by] ?? '-',
                    $task->fungsi ?? '-',
                    $task->completed_at ? $task->completed_at->timezone($exportTimezone)->format('d/m/Y H:i') : '-',
                    $task->completion_note ?: '-',
                    $task->canceled_at ? $task->canceled_at->timezone($exportTimezone)->format('d/m/Y H:i') : '-',
                    $task->cancel_reason ?: '-',
                ];
            }

            $detailRows = [];

            foreach ($tasks as $task) {
                foreach ($task->subtasks as $subtask) {
                    $detailRows[] = [
                        'Subtask',
                        $subtask->id,
                        $task->id,
                        $subtask->title ?: '-',
                        $subtask->is_completed ? 'Completed' : 'In Progress',
                        $subtask->completed_at
                            ? $subtask->completed_at->timezone($exportTimezone)->format('d/m/Y H:i')
                            : ($subtask->updated_at ? $subtask->updated_at->timezone($exportTimezone)->format('d/m/Y H:i') : '-'),
                        '-',
                        $subtask->completion_note ?: '-',
                        optional($subtask->completedBy)->name ?: '-',
                        $this->resolvePublicUrl($subtask->completion_photo) ?? '-',
                    ];
                }

                $statusLogs = $task->statusLogs instanceof Collection
                    ? $task->statusLogs->sortBy('created_at')
                    : collect();

                foreach ($statusLogs as $log) {
                    $oldStatus = Task::displayStatusLabel($log->old_status);
                    $newStatus = Task::displayStatusLabel($log->new_status);
                    $context = is_array($log->context) ? $log->context : [];
                    $attachmentLinks = '-';

                    $detailRows[] = [
                        'Riwayat Status',
                        $log->id,
                        $task->id,
                        trim($oldStatus . ' -> ' . $newStatus),
                        $newStatus,
                        $log->created_at ? $log->created_at->timezone($exportTimezone)->format('d/m/Y H:i') : '-',
                        '-',
                        $context['note'] ?? '-',
                        optional($log->user)->name ?: '-',
                        $attachmentLinks,
                    ];
                }
            }

            $filters = array_merge($data['filters'] ?? [], [
                'search' => $data['search'] ?? '',
            ]);

            $export = new TasksWorkbookExport(
                $taskRows,
                $detailRows,
                $data['summary'] ?? [],
                $filters,
                $timezoneLabel,
                $generatedAt->format('d/m/Y H:i'),
                optional($currentUser)->name
            );

            $fileName = sprintf('Laporan-Tugas_%s.xlsx', $generatedAt->format('Y-m-d'));

            return Excel::download(
                $export,
                $fileName,
                ExcelFormat::XLSX,
                [
                    'Cache-Control' => 'no-store, no-cache, must-revalidate',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                    'X-Export-Filename' => $fileName,
                ]
            );
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            $message = 'Failed to export Excel. Please try again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }
    }

    private function buildProgressListingData(Request $request): array
    {
        $hasSearchInput = trim((string) $request->query('q', '')) !== '';
        $hasStatusInput = trim((string) $request->query('status', '')) !== '';
        $hasStartInput = trim((string) $request->query('start_date', '')) !== '';
        $hasEndInput = trim((string) $request->query('end_date', '')) !== '';
        $applyFilters = $request->has('apply') || $hasSearchInput || $hasStatusInput || $hasStartInput || $hasEndInput;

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
            'search_columns' => ['nama', 'normalized_name'],
            'apply_search' => true,
            'default_range_days' => null,
        ]);

        $tasksQuery = Task::query()
            ->with([
                'subtasks' => function ($query) {
                    $query->orderBy('position');
                },
                'completedBy',
                'canceledBy',
            ]);

        if ($applyFilters) {
            TaskListingQuery::apply($tasksQuery, $context);
        }

        $tasks = $tasksQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $noRecentTasks = $applyFilters
            ? (! ($context['has_manual_date_filter'] ?? false) && $tasks->isEmpty())
            : $tasks->isEmpty();

        $taskEntries = $tasks->map(function (Task $task) {
            $task->loadMissing('subtasks');
            return $this->makeProgressListingEntry($task, $task->subtasks);
        })->values();

        $searchTokens = collect(preg_split('/\s+/', Str::lower($context['search'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($token) => Str::lower($token))
            ->filter();

        if ($searchTokens->isNotEmpty()) {
            $taskEntries = $taskEntries->filter(function (array $entry) use ($searchTokens) {
                $haystack = Str::lower($entry['search_term'] ?? '');
                if (! is_string($haystack) || $haystack === '') {
                    return false;
                }

                return $searchTokens->every(fn ($token) => Str::contains($haystack, $token));
            })->values();
        }

        $filteredTasks = $taskEntries->pluck('task')->values();

        $totalTasks = $filteredTasks->count();
        $finishedTasks = $filteredTasks->filter(function (Task $task) {
            return Task::canonicalStatus($task->status) === Task::STATUS_SELESAI;
        })->count();
        $canceledTasks = $filteredTasks->filter(function (Task $task) {
            return Task::canonicalStatus($task->status) === Task::STATUS_CANCELED;
        })->count();

        $activeTasks = $filteredTasks->reject(function (Task $task) {
            return Task::canonicalStatus($task->status) === Task::STATUS_CANCELED;
        });

        $progressValues = $activeTasks->map(function (Task $task) {
            return $task->progress;
        });

        $summary = [
            'total' => $totalTasks,
            'completed' => $finishedTasks,
            'pending' => max(0, $totalTasks - $finishedTasks - $canceledTasks),
            'average_progress' => $activeTasks->count() > 0 ? (int) round($progressValues->avg() ?? 0) : 0,
            'canceled' => $canceledTasks,
        ];

        $sortedEntries = $taskEntries
            ->sortByDesc(function (array $entry) {
                $createdAt = $entry['task']->created_at;

                if ($createdAt instanceof Carbon) {
                    return $createdAt->getTimestamp();
                }

                return $createdAt ? Carbon::parse($createdAt)->getTimestamp() : 0;
            })
            ->values();

        $filtersForView = [
            'start_date' => $context['start_date_input'] ?? '',
            'end_date' => $context['end_date_input'] ?? '',
            'status' => $context['status'] ?? '',
        ];

        $searchValueDisplay = $context['search'] ?? '';
        $hasSearch = $context['has_search'] ?? false;
        $hasStatusFilter = $context['has_status_filter'] ?? false;
        $hasDateFilter = $context['has_manual_date_filter'] ?? false;

        return [
            'entries' => $sortedEntries,
            'summary' => $summary,
            'raw_tasks' => $filteredTasks,
            'filters' => $filtersForView,
            'search' => $searchValueDisplay,
            'hasManualDateFilter' => $hasDateFilter,
            'noRecentTasks' => $noRecentTasks,
            'hasSearch' => $hasSearch,
            'hasStatusFilter' => $hasStatusFilter,
            'hasDateFilter' => $hasDateFilter,
        ];
    }




    public function pelaporan()
    {
        $this->assertCanManageTasks();

        $tasks = Task::query()
            ->with(['subtasks' => function ($query) {
                $query->orderBy('position');
            }])
            ->orderByDesc('created_at')
            ->get();

        $structuredTasks = $this->buildStructuredTasks($tasks)
            ->sortByDesc(fn ($entry) => $this->entrySortTimestamp($entry))
            ->values();

        $perPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginatedEntries = new LengthAwarePaginator(
            $structuredTasks->forPage($page, $perPage)->values(),
            $structuredTasks->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return view('koor.pelaporan.index', [
            'entries' => $paginatedEntries,
        ]);
    }

    public function pelaporanIct()
    {
        $user = Auth::user();
        if (Str::lower($user->role) !== User::ROLE_USER) {
            abort(403);
        }

        $name = Str::of($user->name)->trim()->toString();
        $needle = Str::lower($name);
        $picSetExpression = 'LOWER(REPLACE(REPLACE(REPLACE(pic, "[", ""), "]", ""), "\\\\\"", ""))';

        $tasks = Task::query()
            ->with(['subtasks' => function ($query) {
                $query->orderBy('position');
            }])
            ->whereRaw("FIND_IN_SET(?, {$picSetExpression})", [$needle])
            ->orderByDesc('updated_at')
            ->get();

        $summary = [
            'total' => 0,
            'completed' => 0,
            'in_progress' => 0,
            'canceled' => 0,
        ];

        foreach ($tasks as $task) {
            $summary['total']++;

            $status = Task::canonicalStatus($task->status);
            if ($status === Task::STATUS_SELESAI) {
                $summary['completed']++;
                continue;
            }

            if ($status === Task::STATUS_ON_PROGRESS) {
                $summary['in_progress']++;
                continue;
            }

            if ($status === Task::STATUS_CANCELED) {
                $summary['canceled']++;
            }
        }

        $summary['pending'] = max(
            0,
            $summary['total'] - $summary['completed'] - $summary['in_progress'] - $summary['canceled']
        );

        $structuredTasks = $this->buildStructuredTasks($tasks)
            ->sortByDesc(fn ($entry) => $this->entrySortTimestamp($entry))
            ->values();

        $perPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginatedEntries = new LengthAwarePaginator(
            $structuredTasks->forPage($page, $perPage)->values(),
            $structuredTasks->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return view('ict.pelaporan', [
            'entries' => $paginatedEntries,
            'summary' => $summary,
        ]);
    }
}
