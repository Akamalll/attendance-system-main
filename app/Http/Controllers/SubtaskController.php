<?php

namespace App\Http\Controllers;

use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubtaskController extends Controller
{
    public function toggle(Request $request, Subtask $subtask)
    {
        $task = $subtask->task()->with('subtasks')->firstOrFail();
        $user = Auth::user();

        $role = Str::lower(User::canonicalRole($user->role));

        if (! in_array($role, [User::ROLE_HELPDESK, User::ROLE_ADMIN], true)) {
            $isIct = $role === User::ROLE_USER;
            $isAssigned = $isIct && $this->taskAllowsIctUser($task, $user->name);

            if (! $isIct || ! $isAssigned) {
                abort(403);
            }
        }

        if ($request->has('completed_state')) {
            $desiredState = filter_var($request->input('completed_state'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $isCompleted = is_null($desiredState) ? ! $subtask->is_completed : (bool) $desiredState;
        } else {
            $isCompleted = ! $subtask->is_completed;
        }

        if ($role === User::ROLE_USER) {
            if (($task->progress >= 100 && filled($task->completion_photo)) || ($subtask->is_completed && $isCompleted !== $subtask->is_completed)) {
                $message = 'Subtask cannot be edited because progress has reached 100%.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 403);
                }

                return redirect()
                    ->route('tasks.show', $task)
                    ->with('error', $message);
            }
        }

        $markingComplete = $isCompleted && ! $subtask->is_completed;

        $timestamp = now();

        $subtask->forceFill([
            'is_completed' => $isCompleted,
            'completed_at' => $isCompleted ? ($subtask->completed_at ?? $timestamp) : null,
            'completed_by' => $isCompleted ? ($subtask->completed_by ?: $user->id) : null,
        ])->save();

        $task->syncProgressAndStatus();

        if ($request->expectsJson()) {
            return $this->jsonTaskEntryResponseFor($request, $task);
        }

        $message = $isCompleted ? 'Subtask marked as completed.' : 'Subtask reopened.';

        return back()->with('success', $message);
    }

    public function destroy(Subtask $subtask): RedirectResponse
    {
        $task = $subtask->task()->with('subtasks')->firstOrFail();
        $user = Auth::user();

        if (! in_array(Str::lower(User::canonicalRole($user->role)), [User::ROLE_HELPDESK, User::ROLE_ADMIN], true)) {
            abort(403);
        }

        $subtask->delete();
        $task->syncProgressAndStatus();

        return back()->with('success', 'Subtask deleted successfully.');
    }

    public function updateCompletion(Request $request, Task $task, Subtask $subtask)
    {
        if ($subtask->task_id !== $task->id) {
            abort(404);
        }

        $user = Auth::user();
        $role = Str::lower(User::canonicalRole($user->role));

        if (! in_array($role, [User::ROLE_HELPDESK, User::ROLE_ADMIN], true)) {
            $isIct = $role === User::ROLE_USER;
            $isAssigned = $isIct && $this->taskAllowsIctUser($task, $user->name);

            if (! $isIct || ! $isAssigned) {
                abort(403);
            }
        }

        if ($role === User::ROLE_USER) {
            if (($task->progress >= 100 && filled($task->completion_photo)) || $subtask->is_completed) {
                $message = 'Subtask cannot be updated because progress has reached 100%.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 403);
                }

                return redirect()->route('tasks.show', $task)->with('error', $message);
            }
        }

        $validated = $request->validate([
            'is_done' => 'required|boolean',
            'completion_note' => 'nullable|string',
            'completion_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $markDone = (bool) $validated['is_done'];
        $noteProvided = array_key_exists('completion_note', $validated);
        $noteValue = $noteProvided ? trim((string) $validated['completion_note']) : null;

        $photoPath = null;
        if ($request->hasFile('completion_photo')) {
            $photoPath = $request->file('completion_photo')->store('subtask-completion-photos', 'public');

            if ($subtask->completion_photo && $subtask->completion_photo !== $photoPath) {
                Storage::disk('public')->delete($subtask->completion_photo);
            }
        }

        DB::transaction(function () use ($subtask, $task, $markDone, $user, $photoPath, $noteProvided, $noteValue) {
            $now = now();

            $updates = [];

            if ($photoPath) {
                $updates['completion_photo'] = $photoPath;
            }

            if ($noteProvided) {
                $updates['completion_note'] = $noteValue === '' ? null : $noteValue;
            }

            if ($markDone) {
                $updates['is_completed'] = true;
                $updates['completed_at'] = $subtask->completed_at ?? $now;
                $updates['completed_by'] = $user->id;
            } else {
                $updates['is_completed'] = false;
                $updates['completed_at'] = null;
                $updates['completed_by'] = null;
            }

            if (! empty($updates)) {
                $subtask->forceFill($updates)->save();
            }

            $task->refresh();
            $task->syncProgressAndStatus();
        });

        $message = $markDone
            ? 'Subtask marked as completed.'
            : 'Subtask status reverted to in progress.';

        if ($request->expectsJson()) {
            $subtask->refresh();
            $completedAtInstance = $subtask->completed_at
                ? $subtask->completed_at->timezone(config('app.timezone'))
                : null;

            return response()->json([
                'success' => true,
                'subtask_id' => $subtask->id,
                'task_id' => $task->id,
                'is_completed' => (bool) $subtask->is_completed,
                'completed_at' => optional($subtask->completed_at)->toDateTimeString(),
                'completed_at_display' => $completedAtInstance ? $completedAtInstance->format('d/m/Y H:i') : null,
                'completed_by' => $subtask->completed_by,
                'completed_by_name' => optional($subtask->completedBy)->name,
                'completion_photo_url' => $subtask->completion_photo_url,
                'completion_note' => $subtask->completion_note,
            ]);
        }

        return redirect()->route('tasks.show', $task)->with('success', $message);
    }

    private function jsonTaskEntryResponseFor(Request $request, Task $task)
    {
        $tasks = Task::with(['subtasks' => function ($query) {
            $query->orderBy('position');
        }])->orderByDesc('updated_at')->get();

        $structuredTasks = $this->buildStructuredTasks($tasks);
        $entryId = $this->entryIdForTask($task);
        $entry = $structuredTasks->firstWhere('entry_id', $entryId);

        if (! $entry) {
            return response()->json(['success' => false], 404);
        }

        $viewContext = $request->input('view_context');

        if ($viewContext === 'pelaporan') {
            $viewName = $entry['type'] === 'group'
                ? 'koor.pelaporan.partials.group'
                : 'koor.pelaporan.partials.single';
        } else {
            $viewName = $entry['type'] === 'group'
                ? 'koor.progress.partials.group'
                : 'koor.progress.partials.single';
        }

        $html = view($viewName, ['entry' => $entry])->render();

        return response()->json([
            'success' => true,
            'entry_id' => $entryId,
            'html' => $html,
        ]);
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
        ];
    }

    private function formatSingleEntry(Task $task): array
    {
        return [
            'type' => 'single',
            'entry_id' => $this->entryIdForTask($task),
            'task' => $task,
        ];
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

    private function taskAllowsIctUser(Task $task, string $name): bool
    {
        $needle = Str::lower(Str::of($name)->trim());

        return $task->pic_list->contains(function ($pic) use ($needle) {
            return Str::lower(Str::of($pic)->trim()) === $needle;
        });
    }
}
