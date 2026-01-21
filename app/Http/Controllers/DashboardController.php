<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Tasks\TaskReportingController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\Peminjaman;
use App\Models\Task;
use App\Support\TaskListingQuery;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        $role = Str::lower($user->role);

        switch ($role) {
            case User::ROLE_ADMIN:
                return redirect()->route('koor.pelaporan');
            case User::ROLE_HELPDESK:
                return app(TaskReportingController::class)->progressKoor();
            case User::ROLE_USER:
                return redirect()->route('ict.dashboard');
            default:
                $peminjaman = Peminjaman::where('user_id', $user->id)
                    ->where('status', '!=', 'returned')
                    ->latest()
                    ->first();
                return view('general.dashboard', compact('peminjaman'));
        }
    }

    public function dashboardICT(Request $request)
    {
        $user = Auth::user();
        if (Str::lower(User::canonicalRole($user->role)) !== User::ROLE_USER) {
            abort(403);
        }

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

        $search = $context['search'] ?? '';
        $name = Str::of($user->name)->trim()->toString();
        $needle = Str::lower($name);
        $picSetExpression = 'LOWER(REPLACE(REPLACE(REPLACE(pic, "[", ""), "]", ""), "\\\\\"", ""))';

        $tasksQuery = Task::query()
            ->with(['subtasks' => function ($query) {
                $query->orderBy('position');
            }])
            ->whereRaw("FIND_IN_SET(?, {$picSetExpression})", [$needle]);

        if ($applyFilters) {
            TaskListingQuery::apply($tasksQuery, $context);
        } else {
            $defaultStatuses = collect($context['default_statuses'] ?? [])
                ->map(fn ($value) => Task::canonicalStatus($value))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (! empty($defaultStatuses)) {
                $tasksQuery->whereIn('status', $defaultStatuses);
            }
        }

        $tasks = $tasksQuery
            ->orderByDesc('updated_at')
            ->orderByDesc('completed_at')
            ->orderByDesc('created_at')
            ->get();

        $entries = $tasks
            ->map(function (Task $task) {
                return $this->formatIctTaskEntry($task);
            })
            ->sortByDesc('sort_timestamp')
            ->values();

        $searchTokens = collect(preg_split('/\s+/', Str::lower($search), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($token) => Str::lower($token))
            ->filter();

        if ($searchTokens->isNotEmpty()) {
            $entries = $entries->filter(function (array $entry) use ($searchTokens) {
                $haystack = Str::lower($entry['search_term'] ?? '');
                if (! is_string($haystack) || $haystack === '') {
                    return false;
                }

                return $searchTokens->every(fn ($token) => Str::contains($haystack, $token));
            })->values();
        }

        $perPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginatedEntries = new LengthAwarePaginator(
            $entries->forPage($page, $perPage)->values(),
            $entries->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $totalTasks = $entries->count();
        $completedTasks = $entries->filter(function (array $entry) {
            return Task::canonicalStatus($entry['status_key'] ?? null) === Task::STATUS_SELESAI;
        })->count();
        $inProgressTasks = $entries->filter(function (array $entry) {
            return Task::canonicalStatus($entry['status_key'] ?? null) === Task::STATUS_ON_PROGRESS;
        })->count();
        $canceledTasks = $entries->filter(function (array $entry) {
            $task = $entry['task'] ?? null;
            return $task instanceof Task && Task::canonicalStatus($task->status) === Task::STATUS_CANCELED;
        })->count();
        $activeEntries = $entries->reject(function (array $entry) {
            $task = $entry['task'] ?? null;
            return $task instanceof Task && Task::canonicalStatus($task->status) === Task::STATUS_CANCELED;
        });
        $averageProgress = $activeEntries->count() > 0
            ? (int) round($activeEntries->avg(function (array $entry) {
                return (int) ($entry['progress'] ?? 0);
            }))
            : 0;

        $summary = [
            'total' => $totalTasks,
            'completed' => $completedTasks,
            'in_progress' => $inProgressTasks,
            'pending' => max(0, $totalTasks - $completedTasks - $inProgressTasks - $canceledTasks),
            'average_progress' => $averageProgress,
            'canceled' => $canceledTasks,
        ];

        $filtersForView = [
            'start_date' => $context['start_date_input'] ?? '',
            'end_date' => $context['end_date_input'] ?? '',
            'status' => $context['status'] ?? '',
        ];

        $hasSearch = $context['has_search'] ?? false;
        $hasStatusFilter = $context['has_status_filter'] ?? false;
        $hasDateFilter = $context['has_manual_date_filter'] ?? false;
        $hasFilterApplied = $hasSearch || $hasStatusFilter || $hasDateFilter;

        return view('ict.dashboard', [
            'entries' => $paginatedEntries,
            'summary' => $summary,
            'filters' => $filtersForView,
            'search' => $search,
            'hasFilterApplied' => $hasFilterApplied,
        ]);
    }

    public function progressICT()
    {
        return redirect()->route('ict.dashboard');
    }

    private function formatIctTaskEntry(Task $task): array
    {
        $task->loadMissing('subtasks');

        $subtasks = $task->subtasks->sortBy('position')->values();

        $completed = $subtasks->where('is_completed', true)->count();
        $total = $subtasks->count();

        $progress = $total > 0
            ? (int) round(($completed / max(1, $total)) * 100)
            : (int) round($task->progress ?? 0);

        if ($total === 0) {
            $statusKey = Task::canonicalStatus($task->status);
        } elseif ($completed === $total) {
            $statusKey = Task::STATUS_SELESAI;
        } elseif ($completed > 0) {
            $statusKey = Task::STATUS_ON_PROGRESS;
        } else {
            $statusKey = Task::STATUS_ASSIGNED;
        }

        $statusKey = Task::canonicalStatus($statusKey);
        $statusLabel = Task::displayStatusLabel($statusKey);

        $dueDate = $task->tenggat_waktu instanceof Carbon
            ? $task->tenggat_waktu->copy()
            : ($task->tenggat_waktu ? Carbon::parse($task->tenggat_waktu) : null);
        $latestActivity = $task->updated_at instanceof Carbon
            ? $task->updated_at->copy()
            : ($task->updated_at ? Carbon::parse($task->updated_at) : null);

        $completedAt = $task->completed_at;
        if ($completedAt) {
            $completedCarbon = $completedAt instanceof Carbon
                ? $completedAt->copy()
                : Carbon::parse($completedAt);

            if (! $latestActivity || $completedCarbon->greaterThan($latestActivity)) {
                $latestActivity = $completedCarbon;
            }
        }

        if (! $latestActivity) {
            $createdAt = $task->created_at;
            $latestActivity = $createdAt instanceof Carbon
                ? $createdAt->copy()
                : ($createdAt ? Carbon::parse($createdAt) : Carbon::now());
        }

        $picList = $task->pic_list instanceof \Illuminate\Support\Collection
            ? $task->pic_list->implode(' ')
            : collect($task->pic_list ?? [])->filter()->implode(' ');

        $searchTerm = Str::lower(
            collect([
                $task->nama,
                $task->deskripsi,
                $task->fungsi,
                $task->pic_peminta,
                $picList,
                optional($task->completedBy)->name,
                optional($task->canceledBy)->name,
                $statusLabel,
                $dueDate ? $dueDate->format('d/m/Y') : null,
            ])
                ->merge($subtasks->pluck('title'))
                ->filter()
                ->implode(' ')
        );

        return [
            'entry_id' => 'task-' . $task->id,
            'task' => $task,
            'progress' => max(0, min(100, $progress)),
            'status_key' => $statusKey,
            'status_label' => $statusLabel,
            'is_completed' => Str::lower($statusKey) === Str::lower(Task::STATUS_SELESAI),
            'due_date' => $dueDate,
            'sort_timestamp' => $latestActivity instanceof Carbon ? $latestActivity->getTimestamp() : (int) $latestActivity,
            'search_term' => $searchTerm,
            'subtasks' => $subtasks,
        ];
    }
}
