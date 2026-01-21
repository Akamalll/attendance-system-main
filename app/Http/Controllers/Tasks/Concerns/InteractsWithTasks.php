<?php

namespace App\Http\Controllers\Tasks\Concerns;

use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait InteractsWithTasks
{
    protected function ensureTaskViewable(Task $task): void
    {
        $user = Auth::user();

        if ($user->role === User::ROLE_USER) {
            if (! $this->taskPicListContains($task, $user->name)) {
                abort(403);
            }
        } elseif (! $this->userCanManageTasks($user)) {
            abort(403);
        }
    }

    private function assertCanManageTasks(?User $user = null): void
    {
        if (! $this->userCanManageTasks($user)) {
            abort(403);
        }
    }

    private function userCanManageTasks(?User $user = null): bool
    {
        $user = $user ?: Auth::user();

        if (! $user) {
            return false;
        }

        $role = Str::lower(User::canonicalRole($user->role));

        return in_array($role, [User::ROLE_HELPDESK, User::ROLE_ADMIN], true);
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

    private function resolvePublicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $normalized = $this->normalizePhotoPath($path);
        $candidates = [];

        if ($normalized) {
            $candidates[] = ['disk' => true, 'path' => $normalized];
        }

        $trimmed = ltrim(str_replace('\\', '/', (string) $path), '/');
        if ($trimmed !== '') {
            $candidates[] = ['disk' => true, 'path' => $trimmed];
            $candidates[] = ['disk' => false, 'path' => $trimmed];
        }

        foreach ($candidates as $candidate) {
            $candidatePath = $candidate['path'];

            if ($candidate['disk'] && Storage::disk('public')->exists($candidatePath)) {
                return Storage::disk('public')->url($candidatePath);
            }

            $publicRelative = 'storage/' . $candidatePath;
            if (file_exists(public_path($publicRelative))) {
                return asset($publicRelative);
            }

            if (file_exists(public_path($candidatePath))) {
                return asset($candidatePath);
            }
        }

        return null;
    }

    private function syncSubtasks(Task $task, array $subtasksData, bool $replaceExisting = true): void
    {
        $existingSubtasks = $task->subtasks()->get();
        $existingById = $existingSubtasks->keyBy('id');
        $existingByTitle = $existingSubtasks
            ->mapWithKeys(function ($subtask) {
                return [Str::lower(Str::of($subtask->title)->trim()->toString()) => $subtask];
            });

        $handledIds = [];

        $normalized = collect($subtasksData)
            ->map(function ($item) {
                if (is_string($item)) {
                    return ['title' => $item];
                }

                return is_array($item) ? $item : [];
            })
            ->filter(function ($item) {
                $title = isset($item['title']) ? trim($item['title']) : '';

                return ($title !== '') || isset($item['id']);
            })
            ->values();

        if ($normalized->isEmpty()) {
            if ($replaceExisting && $existingSubtasks->isNotEmpty()) {
                $task->subtasks()->delete();
                $task->syncProgressAndStatus();
            }

            return;
        }

        $basePosition = $replaceExisting
            ? 0
            : (($existingSubtasks->max('position') ?? -1) + 1);

        foreach ($normalized as $index => $data) {
            $title = isset($data['title']) ? trim($data['title']) : '';
            $subtaskId = $data['id'] ?? null;
            $delete = filter_var($data['delete'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $isCompleted = filter_var($data['completed'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $position = $basePosition + $index;

            if ($subtaskId && $existingById->has($subtaskId)) {
                $subtask = $existingById->get($subtaskId);

                if ($delete || $title === '') {
                    $subtask->delete();
                    continue;
                }

                $subtask->update([
                    'title' => $title,
                    'position' => $replaceExisting ? $index : $subtask->position,
                    'is_completed' => $isCompleted,
                ]);
                $handledIds[] = $subtask->id;
                continue;
            }

            if ($delete || $title === '') {
                continue;
            }

            $titleKey = Str::lower(Str::of($title)->trim()->toString());
            if (! $replaceExisting && $existingByTitle->has($titleKey)) {
                $subtask = $existingByTitle->get($titleKey);

                $updated = [];
                if ($isCompleted !== (bool) $subtask->is_completed) {
                    $updated['is_completed'] = $isCompleted;
                }
                if ($position !== null && $position !== $subtask->position) {
                    $updated['position'] = $position;
                }

                if ($updated !== []) {
                    $subtask->update($updated);
                }

                continue;
            }

            $task->subtasks()->create([
                'title' => $title,
                'position' => $replaceExisting ? $index : $position,
                'is_completed' => $isCompleted,
            ]);
        }

        if ($replaceExisting) {
            $idsToDelete = $existingById->keys()->diff($handledIds);
            if ($idsToDelete->isNotEmpty()) {
                $task->subtasks()->whereIn('id', $idsToDelete->all())->delete();
            }
        }

        $task->syncProgressAndStatus();
    }
    private function normalizePersonValue(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return Str::of($value)
            ->trim()
            ->squish()
            ->toString();
    }

    private function normalizePicEntries(array $entries): array
    {
        return collect($entries)
            ->map(function ($entry) {
                return $this->normalizePersonValue((string) $entry);
            })
            ->filter(function ($entry) {
                return $entry !== '';
            })
            ->unique(function ($entry) {
                return Str::lower($entry);
            })
            ->values()
            ->all();
    }

    private function formatPicValue(array $entries): string
    {
        return collect($entries)
            ->filter()
            ->implode(',');
    }

    private function taskPicListContains(Task $task, string $name): bool
    {
        $needle = Str::lower($this->normalizePersonValue($name));

        return $task->pic_list->contains(function ($pic) use ($needle) {
            return Str::lower($pic) === $needle;
        });
    }
    private function makeProgressListingEntry(Task $task, ?Collection $subtasks = null): array
    {
        $subtasks ??= $task->subtasks;
        $subtasks = $subtasks->sortBy('position')->values();

        $completed = $subtasks->where('is_completed', true)->count();
        $total = $subtasks->count();

        $progress = $total > 0
            ? (int) round(($completed / max(1, $total)) * 100)
            : (int) round($task->progress ?? 0);

        $statusKey = Task::canonicalStatus($task->status);

        if ($statusKey === Task::STATUS_ASSIGNED) {
            if ($total === 0) {
                if ($task->completed_at) {
                    $statusKey = Task::STATUS_SELESAI;
                }
            } elseif ($completed === $total) {
                $statusKey = Task::STATUS_SELESAI;
            } elseif ($completed > 0) {
                $statusKey = Task::STATUS_ON_PROGRESS;
            }
        }

        $statusLabel = Task::displayStatusLabel($statusKey);
        $isCompleted = Str::lower($statusKey) === Str::lower(Task::STATUS_SELESAI);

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

        $picList = $task->pic_list instanceof Collection ? $task->pic_list->implode(' ') : collect($task->pic_list ?? [])->filter()->implode(' ');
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
                $subtasks->pluck('title')->implode(' '),
            ])->filter()->implode(' ')
        );

        return [
            'entry_id' => 'task-' . $task->id,
            'task' => $task,
            'progress' => max(0, min(100, $progress)),
            'status_key' => $statusKey,
            'status_label' => $statusLabel,
            'is_completed' => $isCompleted,
            'due_date' => $dueDate,
            'sort_timestamp' => $latestActivity instanceof Carbon ? $latestActivity->getTimestamp() : (int) $latestActivity,
            'search_term' => $searchTerm,
            'completed_at' => $task->completed_at,
            'completed_by_name' => optional($task->completedBy)->name,
            'completion_note' => $task->completion_note,
            'completion_photo_url' => $task->completion_photo_url,
            'canceled_at' => $task->canceled_at,
            'canceled_by_name' => optional($task->canceledBy)->name,
            'cancel_reason' => $task->cancel_reason,
        ];
    }

    private function buildStructuredTasks(Collection $tasks): Collection
    {
        $groups = [];

        foreach ($tasks as $task) {
            $groupTitle = $this->extractGroupTitle($task->nama);
            if (! $groupTitle) {
                continue;
            }

            $subTitle = trim(Str::after($task->nama, '-'));

            if (! isset($groups[$groupTitle])) {
                $groups[$groupTitle] = [
                    'main_title' => $groupTitle,
                    'subtasks' => collect(),
                    'main_task' => null,
                ];
            }

            $groups[$groupTitle]['subtasks']->push([
                'task' => $task,
                'title' => $subTitle !== '' ? $subTitle : $task->nama,
            ]);
        }

        foreach ($tasks as $task) {
            $name = trim((string) $task->nama);

            if ($name === '') {
                continue;
            }

            if (! Str::contains($name, '-') && isset($groups[$name]) && ! $groups[$name]['main_task']) {
                $groups[$name]['main_task'] = $task;
            }
        }

        $structured = collect();
        $processedGroups = [];

        foreach ($tasks as $task) {
            $name = trim((string) $task->nama);
            $groupTitle = $this->extractGroupTitle($name);

            if ($groupTitle && isset($groups[$groupTitle])) {
                if (! isset($processedGroups[$groupTitle])) {
                    $structured->push($this->formatGroupedEntry($groups[$groupTitle]));
                    $processedGroups[$groupTitle] = true;
                }
                continue;
            }

            if (isset($groups[$name]) && ! isset($processedGroups[$name])) {
                $structured->push($this->formatGroupedEntry($groups[$name]));
                $processedGroups[$name] = true;
                continue;
            }

            $structured->push($this->formatSingleEntry($task));
        }

        return $structured;
    }

    private function formatGroupedEntry(array $group): array
    {
        $subtasks = isset($group['subtasks']) ? collect($group['subtasks']) : collect();
        $total = $subtasks->count();
        $averageProgress = $total > 0 ? (int) round($subtasks->avg(function ($entry) {
            return (int) ($entry['task']->progress ?? 0);
        })) : 0;
        $completed = $subtasks->filter(function ($entry) {
            return (int) ($entry['task']->progress ?? 0) >= 100;
        })->count();

        $mainTask = $group['main_task'] ?? null;
        $mainProgress = $mainTask ? (int) round($mainTask->progress ?? 0) : null;
        $mainDone = $mainProgress !== null ? $mainProgress >= 100 : false;

        $isDone = ($total > 0 && $completed === $total) || $mainDone;

        if ($total > 0) {
            $progressPercent = $isDone ? 100 : (int) round(($completed / max(1, $total)) * 100);
        } elseif ($mainProgress !== null) {
            $progressPercent = (int) max(0, min(100, $mainProgress));
        } else {
            $progressPercent = $averageProgress;
        }

        return [
            'type' => 'group',
            'entry_id' => $this->entryIdForGroup($group['main_title']),
            'main_title' => $group['main_title'],
            'main_task' => $group['main_task'],
            'subtasks' => $subtasks->map(function ($entry) {
                return [
                    'task' => $entry['task'],
                    'title' => $entry['title'],
                ];
            }),
            'total_subtasks' => $total,
            'completed_subtasks' => $completed,
            'progress_percent' => $progressPercent,
            'average_progress' => $total > 0 ? $averageProgress : ($mainProgress ?? 0),
            'is_done' => $isDone,
            'search_term' => Str::lower(
                collect([
                    $group['main_title'] ?? null,
                    optional($mainTask)->nama,
                    optional($mainTask)->deskripsi,
                    optional($mainTask)->fungsi,
                    optional($mainTask)->pic_peminta,
                    optional(optional($mainTask)->completedBy)->name,
                    optional(optional($mainTask)->canceledBy)->name,
                    optional($mainTask)->pic_list instanceof Collection ? $mainTask->pic_list->implode(' ') : collect(optional($mainTask)->pic_list ?? [])->filter()->implode(' '),
                ])
                    ->merge($subtasks->map(function ($entry) {
                        $task = $entry['task'] ?? null;
                        return collect([
                            $entry['title'] ?? null,
                            optional($task)->deskripsi,
                            optional($task)->fungsi,
                            optional($task)->pic_peminta,
                            optional(optional($task)->completedBy)->name,
                            optional(optional($task)->canceledBy)->name,
                            $task && $task->pic_list instanceof Collection ? $task->pic_list->implode(' ') : collect($task->pic_list ?? [])->filter()->implode(' '),
                        ]);
                    })->flatten())
                    ->filter()
                    ->implode(' ')
            ),
        ];
    }




    private function formatSingleEntry(Task $task): array
    {
        $picList = $task->pic_list instanceof Collection ? $task->pic_list->implode(' ') : collect($task->pic_list ?? [])->filter()->implode(' ');

        return [
            'type' => 'single',
            'entry_id' => $this->entryIdForTask($task),
            'task' => $task,
            'due_date' => $this->parseDateValue($task->tenggat_waktu),
            'search_term' => Str::lower(
                collect([
                    $task->nama,
                    $task->deskripsi,
                    $task->fungsi,
                    $task->pic_peminta,
                    $picList,
                    optional($task->completedBy)->name,
                    optional($task->canceledBy)->name,
                ])->filter()->implode(' ')
            ),
        ];
    }


    private function resolveDueDateFromGroup(?Task $mainTask, Collection $subtasks): ?\Carbon\CarbonInterface
    {
        $dates = collect();

        if ($mainTask && $mainTask->tenggat_waktu) {
            $dates->push($mainTask->tenggat_waktu);
        }

        $subtasks->each(function ($entry) use ($dates) {
            $task = $entry['task'] ?? null;
            if ($task && $task->tenggat_waktu) {
                $dates->push($task->tenggat_waktu);
            }
        });

        return $dates
            ->map(function ($value) {
                return $this->parseDateValue($value);
            })
            ->filter()
            ->sortByDesc(function ($date) {
                return $date->getTimestamp();
            })
            ->first();
    }

    private function parseDateValue($value): ?\Carbon\CarbonInterface
    {
        if ($value instanceof \Carbon\CarbonInterface) {
            return $value;
        }

        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $exception) {
            return null;
        }
    }


    private function entrySortTimestamp(array $entry): int
    {
        $candidates = collect();

        if (($entry['type'] ?? '') === 'group') {
            $mainTask = $entry['main_task'] ?? null;
            if ($mainTask) {
                $candidates->push($mainTask->created_at, $mainTask->updated_at);
            }

            collect($entry['subtasks'] ?? [])->each(function ($subEntry) use ($candidates) {
                $task = $subEntry['task'] ?? null;
                if ($task) {
                    $candidates->push($task->created_at, $task->updated_at);
                }
            });
        } elseif (($entry['type'] ?? '') === 'single') {
            $task = $entry['task'] ?? null;
            if ($task) {
                $candidates->push($task->created_at, $task->updated_at);
            }
        }

        $timestamp = $candidates
            ->map(fn ($value) => $this->parseDateValue($value))
            ->filter()
            ->sortByDesc(fn ($date) => $date->getTimestamp())
            ->first();

        return $timestamp ? $timestamp->getTimestamp() : 0;
    }

    private function extractGroupTitle(?string $name): ?string
    {
        $name = trim((string) $name);

        if ($name === '' || ! Str::contains($name, '-')) {
            return null;
        }

        [$groupTitle] = array_map('trim', explode('-', $name, 2));

        return $groupTitle !== '' ? $groupTitle : null;
    }

    private function entryIdForGroup(string $groupTitle): string
    {
        return 'group-' . sha1(Str::lower($groupTitle));
    }

    private function entryIdForTask(Task $task): string
    {
        $groupTitle = $this->extractGroupTitle($task->nama);

        return $groupTitle ? $this->entryIdForGroup($groupTitle) : 'task-' . $task->id;
    }

    private function jsonTaskEntryResponse(Task $task, ?string $message = null)
    {
        $tasks = Task::with([
            'subtasks' => function ($query) {
                $query->orderBy('position');
            },
            'completedBy',
            'canceledBy',
        ])->orderByDesc('created_at')->get();

        $structuredTasks = $this->buildStructuredTasks($tasks);
        $entryId = $this->entryIdForTask($task);
        $entry = $structuredTasks->firstWhere('entry_id', $entryId);

        if (! $entry) {
            return response()->json(['success' => false], 404);
        }

        $viewContext = request()->input('view_context');

        if ($viewContext === 'pelaporan') {
            $viewName = $entry['type'] === 'group'
                ? 'koor.pelaporan.partials.group'
                : 'koor.pelaporan.partials.single';
        } else {
            $viewName = $entry['type'] === 'group'
                ? 'koor.progress.partials.group'
                : 'koor.progress.partials.single';
        }

        $html = view($viewName, [
            'entry' => $entry,
            'canManageTasks' => $this->userCanManageTasks(),
        ])->render();

        return response()->json([
            'success' => true,
            'entry_id' => $entryId,
            'html' => $html,
            'message' => $message,
        ]);
    }
}
