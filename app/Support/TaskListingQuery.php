<?php

namespace App\Support;

use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class TaskListingQuery
{
    /**
     * Resolve listing context (filters, range, search) from the incoming request.
     */
    public static function resolve(Request $request, array $options = []): array
    {
        $defaultStatuses = $options['default_statuses'] ?? [
            Task::STATUS_ASSIGNED,
            Task::STATUS_ON_PROGRESS,
            Task::STATUS_SELESAI,
        ];

        $allowedStatusFilters = $options['allowed_status_filters'] ?? $defaultStatuses;
        $defaultRangeDaysOption = $options['default_range_days'] ?? 3;
        $defaultRangeDays = $defaultRangeDaysOption === null ? null : (int) $defaultRangeDaysOption;
        $applySearch = (bool) ($options['apply_search'] ?? true);
        $searchColumns = array_values($options['search_columns'] ?? ['nama', 'normalized_name']);

        $now = Carbon::now();
        $startInput = trim((string) $request->query('start_date', ''));
        $endInput = trim((string) $request->query('end_date', ''));
        $statusInput = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $hasStart = $startInput !== '';
        $hasEnd = $endInput !== '';
        $hasManualDateFilter = $hasStart || $hasEnd;

        $rangeStart = $hasStart ? self::tryParseDate($startInput, true) : null;
        $rangeEnd = $hasEnd ? self::tryParseDate($endInput, false) : null;

        if (! $hasManualDateFilter) {
            if ($defaultRangeDays !== null) {
                $rangeEnd = $now->copy()->endOfDay();
                $rangeStart = $now->copy()->subDays(max($defaultRangeDays, 0))->startOfDay();
            } else {
                $rangeStart = null;
                $rangeEnd = null;
            }
        } elseif ($rangeStart && $rangeEnd && $rangeStart->greaterThan($rangeEnd)) {
            [$rangeStart, $rangeEnd] = [$rangeEnd->copy()->startOfDay(), $rangeStart->copy()->endOfDay()];
        }

        $status = null;
        $hasStatusFilter = false;

        if ($statusInput !== '') {
            $candidate = Task::canonicalStatus($statusInput);
            $allowed = collect($allowedStatusFilters)
                ->map(fn ($value) => Task::canonicalStatus($value))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (in_array($candidate, $allowed, true)) {
                $status = $candidate;
                $hasStatusFilter = true;
            }
        }

        return [
            'search' => $search,
            'has_search' => $search !== '',
            'status_input' => $statusInput,
            'status' => $status,
            'has_status_filter' => $hasStatusFilter,
            'start_date_input' => $startInput,
            'end_date_input' => $endInput,
            'range_start' => $rangeStart,
            'range_end' => $rangeEnd,
            'has_manual_date_filter' => $hasManualDateFilter,
            'default_statuses' => $defaultStatuses,
            'apply_search' => $applySearch,
            'search_columns' => $searchColumns,
            'default_range_days' => $defaultRangeDays,
        ];
    }

    /**
     * Apply the resolved listing context to the provided query builder.
     */
    public static function apply(Builder $query, array $context): void
    {
        $rangeStart = $context['range_start'] ?? null;
        $rangeEnd = $context['range_end'] ?? null;

        if ($rangeStart || $rangeEnd) {
            $query->where(function (Builder $timeQuery) use ($rangeStart, $rangeEnd) {
                if ($rangeStart && $rangeEnd) {
                    $timeQuery->whereBetween('updated_at', [$rangeStart, $rangeEnd])
                        ->orWhere(function (Builder $group) use ($rangeStart, $rangeEnd) {
                            $group->whereNotNull('completed_at')
                                ->whereBetween('completed_at', [$rangeStart, $rangeEnd]);
                        });
                } elseif ($rangeStart) {
                    $timeQuery->where('updated_at', '>=', $rangeStart)
                        ->orWhere(function (Builder $group) use ($rangeStart) {
                            $group->whereNotNull('completed_at')
                                ->where('completed_at', '>=', $rangeStart);
                        });
                } else {
                    $timeQuery->where('updated_at', '<=', $rangeEnd)
                        ->orWhere(function (Builder $group) use ($rangeEnd) {
                            $group->whereNotNull('completed_at')
                                ->where('completed_at', '<=', $rangeEnd);
                        });
                }
            });
        }

        $status = $context['status'] ?? null;
        $defaultStatuses = $context['default_statuses'] ?? [];

        if ($status) {
            $query->whereRaw('LOWER(status) = ?', [Str::lower(Task::canonicalStatus($status))]);
        } elseif (! empty($defaultStatuses)) {
            $canonical = collect($defaultStatuses)
                ->map(fn ($value) => Task::canonicalStatus($value))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (! empty($canonical)) {
                $query->whereIn('status', $canonical);
            }
        }

        $search = trim((string) ($context['search'] ?? ''));

        if ($search !== '' && ($context['apply_search'] ?? false)) {
            $searchLower = Str::lower($search);
            $columns = array_values(array_filter($context['search_columns'] ?? []));

            if (! empty($columns)) {
                $query->where(function (Builder $searchQuery) use ($columns, $searchLower) {
                    $first = true;

                    foreach ($columns as $column) {
                        $expression = "LOWER(COALESCE({$column}, '')) LIKE ?";
                        $parameter = "%{$searchLower}%";

                        if ($first) {
                            $searchQuery->whereRaw($expression, [$parameter]);
                            $first = false;
                        } else {
                            $searchQuery->orWhereRaw($expression, [$parameter]);
                        }
                    }
                });
            }
        }
    }

    private static function tryParseDate(string $value, bool $startOfDay): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            $carbon = Carbon::parse($value);
        } catch (\Throwable $exception) {
            return null;
        }

        return $startOfDay ? $carbon->startOfDay() : $carbon->endOfDay();
    }
}
