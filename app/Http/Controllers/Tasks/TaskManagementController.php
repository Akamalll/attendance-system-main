<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tasks\Concerns\InteractsWithTasks;
use App\Http\Requests\Tasks\CancelTaskRequest;
use App\Http\Requests\Tasks\FinishTaskRequest;
use App\Http\Requests\Tasks\StartTaskRequest;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\TaskStatusLog;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TaskManagementController extends Controller
{
    use InteractsWithTasks;

    public function create()
    {
        $this->assertCanManageTasks();

        $ictUsers = User::where('role', User::ROLE_USER)->orderBy('name')->get();

        return view('tasks.create', compact('ictUsers'));
    }

    public function store(Request $request)
    {
        $this->assertCanManageTasks();

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'tenggat_waktu' => 'required|date',
            'pic' => 'required|array|min:1',
            'pic.*' => 'required',
            'pic_peminta' => 'required|string',
            'pic_other' => 'required_if:pic,other',
            'status' => 'nullable|string|in:Assigned,On Progress,Finished,Selesai,Ditugaskan,Proses,Dibatalkan,Canceled',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png|max:2048',
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'subtasks' => 'nullable|array',
            'subtasks.*.title' => 'nullable|string|max:255',
            'subtasks.*.completed' => 'nullable|boolean',
        ]);

        $validated['pic_peminta'] = $this->normalizePersonValue($validated['pic_peminta'] ?? '');

        $picSelections = $request->pic;
        if (in_array('other', $picSelections)) {
            $others = array_map('trim', explode(',', (string) $request->pic_other));
            $picSelections = array_diff($picSelections, ['other']);
            $picSelections = array_merge($picSelections, $others);
        }

        $normalizedPics = $this->normalizePicEntries($picSelections);
        if ($normalizedPics === []) {
            throw ValidationException::withMessages([
                'pic' => 'At least one PIC must be selected.',
            ]);
        }
        $picValue = $this->formatPicValue($normalizedPics);
        unset($validated['pic_other']);

        if (! isset($validated['status']) || trim((string) $validated['status']) === '') {
            $validated['status'] = Task::STATUS_ASSIGNED;
        }

        $subtasksInput = $request->input('subtasks', []);
        $normalizedTaskName = Task::normalizeName($validated['nama'] ?? null);

        $task = DB::transaction(function () use ($request, $validated, $picValue, $subtasksInput, $normalizedTaskName) {
            $existingTask = null;

            if ($normalizedTaskName !== null) {
                $existingTask = Task::query()
                    ->where('normalized_name', $normalizedTaskName)
                    ->orderBy('id')
                    ->first();
            }

            if (! $existingTask) {
                $existingTask = Task::query()
                    ->whereRaw('LOWER(TRIM(nama)) = ?', [Str::lower(Str::squish($validated['nama']))])
                    ->orderBy('id')
                    ->first();
            }

            $isNew = ! $existingTask;

            $data = [
                'nama' => $validated['nama'],
                'normalized_name' => $normalizedTaskName,
                'deskripsi' => $validated['deskripsi'],
                'tenggat_waktu' => $validated['tenggat_waktu'],
                'pic' => $picValue,
                'pic_peminta' => $validated['pic_peminta'],
                'status' => $validated['status'],
                'status_updated_by' => Auth::id(),
            ];

            if ($existingTask) {
                $task = $existingTask;
                $task->fill($data);

                if (! $task->created_by) {
                    $task->created_by = Auth::id();
                }
            } else {
                $data['created_by'] = Auth::id();
                $task = Task::create($data);
            }

            if ($request->hasFile('file')) {
                $task->file = $request->file('file')->store('tasks', 'public');
            }

            if ($request->hasFile('photo')) {
                $task->photo = $request->file('photo')->store('task-photos', 'public');
            }

            $task->save();

            $this->syncSubtasks($task, $subtasksInput, $isNew);
            $task->syncProgressAndStatus();

            return $task;
        });

        return redirect()->route('koor.progress')->with('success', 'Task created successfully!');
    }



    public function edit(Task $task)
    {
        return redirect()->route('tasks.show', $task);
    }

    public function update(Request $request, Task $task)
    {
        $user = Auth::user();

        if ($user->role === User::ROLE_USER) {
            if (! $this->taskPicListContains($task, $user->name)) {
                abort(403);
            }

            if ($task->progress >= 100 && filled($task->completion_photo)) {
                return redirect()->route('tasks.show', $task)->with('error', 'Task can no longer be edited because the progress has reached 100%.');
            }

            $validated = $request->validate([
                'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png|max:2048',
                'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            $updates = [];

            if ($request->hasFile('file')) {
                $updates['file'] = $request->file('file')->store('tasks', 'public');
            }

            if ($request->hasFile('photo')) {
                $updates['photo'] = $request->file('photo')->store('task-photos', 'public');
            }

            if (! empty($updates)) {
                $task->update($updates);
                $task->syncProgressAndStatus();
            }

            return redirect()->route('tasks.show', $task)->with('success', 'Task updated successfully.');
        }

        $this->assertCanManageTasks($user);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'tenggat_waktu' => 'required|date',
            'pic' => 'required|array|min:1',
            'pic.*' => 'required',
            'pic_peminta' => 'required|string',
            'pic_other' => 'required_if:pic,other',
            'status' => 'nullable|string|in:Assigned,On Progress,Finished,Selesai,Ditugaskan,Proses,Dibatalkan,Canceled',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png|max:2048',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'subtasks' => 'nullable|array',
            'subtasks.*.id' => 'nullable|integer|exists:subtasks,id',
            'subtasks.*.title' => 'nullable|string|max:255',
            'subtasks.*.completed' => 'nullable|boolean',
            'subtasks.*.delete' => 'nullable|boolean',
        ]);

        $validated['pic_peminta'] = $this->normalizePersonValue($validated['pic_peminta'] ?? '');

        $picSelections = $request->pic;
        if (in_array('other', $picSelections)) {
            $others = array_map('trim', explode(',', (string) $request->pic_other));
            $picSelections = array_diff($picSelections, ['other']);
            $picSelections = array_merge($picSelections, $others);
        }
        $normalizedPics = $this->normalizePicEntries($picSelections);
        if ($normalizedPics === []) {
            throw ValidationException::withMessages([
                'pic' => 'At least one PIC must be selected.',
            ]);
        }

        $taskData = collect($validated)
            ->except(['pic_other', 'subtasks', 'file', 'photo'])
            ->toArray();

        if (isset($taskData['nama'])) {
            $taskData['normalized_name'] = Task::normalizeName($taskData['nama']);
        }

        $taskData['pic'] = $this->formatPicValue($normalizedPics);

        if (array_key_exists('status', $taskData) && trim((string) $taskData['status']) === '') {
            $taskData['status'] = Task::STATUS_ASSIGNED;
        }

        if ($request->hasFile('file')) {
            $taskData['file'] = $request->file('file')->store('tasks', 'public');
        }

        if ($request->hasFile('photo')) {
            $taskData['photo'] = $request->file('photo')->store('task-photos', 'public');
        }

        $task->update($taskData);

        $this->syncSubtasks($task, $request->input('subtasks', []));
        $task->syncProgressAndStatus();

        return redirect()->route('tasks.show', $task)->with('success', 'Task updated successfully.');
    }



    public function start(StartTaskRequest $request, Task $task)
    {
        $this->assertCanManageTasks();

        $currentStatus = Task::canonicalStatus($task->status);

        if ($currentStatus !== Task::STATUS_ASSIGNED) {
            throw ValidationException::withMessages([
                'status' => 'Task can only move to the In Progress status from Assigned.',
            ]);
        }

        $user = Auth::user();
        $note = trim((string) $request->input('note'));

        DB::transaction(function () use ($task, $user, $note, $currentStatus) {
            $task->forceFill([
                'status' => Task::STATUS_ON_PROGRESS,
                'status_updated_by' => $user->id,
                'canceled_at' => null,
                'canceled_by' => null,
                'cancel_reason' => null,
            ])->save();

            $context = [];
            if ($note !== '') {
                $context['note'] = $note;
            }

            $task->recordStatusChange($currentStatus, Task::STATUS_ON_PROGRESS, $user, $context);
        });

        $task->refresh()->load(['subtasks', 'completedBy', 'canceledBy']);

        $message = 'Task status changed to In Progress.';

        if ($request->expectsJson()) {
            return $this->jsonTaskEntryResponse($task, $message);
        }

        return back()->with('success', $message);
    }

    public function finish(FinishTaskRequest $request, Task $task)
    {
        $this->assertCanManageTasks();

        $currentStatus = Task::canonicalStatus($task->status);

        if ($currentStatus !== Task::STATUS_ON_PROGRESS) {
            throw ValidationException::withMessages([
                'status' => 'Task can only be marked complete from the In Progress status.',
            ]);
        }

        $user = Auth::user();
        $finishedAt = Carbon::parse($request->input('finished_at', now()));
        $note = trim((string) $request->input('finished_note'));

        DB::transaction(function () use ($task, $user, $finishedAt, $note, $currentStatus) {
            $task->forceFill([
                'status' => Task::STATUS_SELESAI,
                'completed_at' => $finishedAt,
                'completed_by' => $user->id,
                'completion_note' => $note !== '' ? $note : null,
                'status_updated_by' => $user->id,
                'canceled_at' => null,
                'canceled_by' => null,
                'cancel_reason' => null,
            ])->save();

            $context = [
                'finished_at' => $finishedAt->toIso8601String(),
            ];

            if ($note !== '') {
                $context['note'] = $note;
            }

            $task->recordStatusChange($currentStatus, Task::STATUS_SELESAI, $user, $context);
        });

        $task->refresh()->load(['subtasks', 'completedBy', 'canceledBy']);

        $message = 'Task marked as completed.';

        if ($request->expectsJson()) {
            return $this->jsonTaskEntryResponse($task, $message);
        }

        return back()->with('success', $message);
    }

    public function cancel(CancelTaskRequest $request, Task $task)
    {
        $this->assertCanManageTasks();

        $currentStatus = Task::canonicalStatus($task->status);

        if (! in_array($currentStatus, [Task::STATUS_ASSIGNED, Task::STATUS_ON_PROGRESS], true)) {
            throw ValidationException::withMessages([
                'status' => 'Task can only be canceled from the Assigned or In Progress status.',
            ]);
        }

        $user = Auth::user();
        $reason = trim((string) $request->input('cancel_reason'));

        DB::transaction(function () use ($task, $user, $reason, $currentStatus) {
            $task->forceFill([
                'status' => Task::STATUS_CANCELED,
                'cancel_reason' => $reason,
                'canceled_at' => now(),
                'canceled_by' => $user->id,
                'completed_at' => null,
                'completed_by' => null,
                'completion_note' => null,
                'status_updated_by' => $user->id,
            ])->save();

            $task->recordStatusChange($currentStatus, Task::STATUS_CANCELED, $user, [
                'reason' => $reason,
            ]);
        });

        $task->refresh()->load(['subtasks', 'completedBy', 'canceledBy']);

        $message = 'Task canceled.';

        if ($request->expectsJson()) {
            return $this->jsonTaskEntryResponse($task, $message);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, Task $task)
    {
        $this->assertCanManageTasks();

        $status = Task::canonicalStatus($task->status);

        if (! in_array($status, [Task::STATUS_ASSIGNED, Task::STATUS_ON_PROGRESS, Task::STATUS_CANCELED], true)) {
            throw ValidationException::withMessages([
                'status' => 'Task can only be deleted when the status is Assigned, In Progress, or Canceled.',
            ]);
        }

        $data = $request->validate([
            'confirmation' => ['nullable', 'string'],
        ]);

        if (Str::upper((string) ($data['confirmation'] ?? '')) !== 'HAPUS') {
            throw ValidationException::withMessages([
                'confirmation' => 'Type HAPUS to confirm the deletion.',
            ]);
        }

        $user = Auth::user();
        $oldStatus = $status;

        DB::transaction(function () use ($task, $user, $oldStatus) {
            $task->recordStatusChange($oldStatus, 'deleted', $user, []);
            $task->delete();
        });

        $message = 'Task deleted successfully.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'deleted' => true,
                'task_id' => $task->id,
            ]);
        }

        return redirect()->route('koor.progress')->with('success', $message);
    }

    public function show(Task $task)
    {
        $this->ensureTaskViewable($task);
        $task->load([
            'subtasks' => function ($query) {
                $query->orderBy('position');
            },
        ]);
        $task->load('completedBy', 'subtasks.completedBy');

        $user = Auth::user();
        $ictUsers = $this->userCanManageTasks($user)
            ? User::where('role', User::ROLE_USER)->orderBy('name')->get()
            : collect();

        return view('tasks.show', compact('task', 'ictUsers'));
    }

    public function exportPdf(Request $request, Task $task)
    {
        try {
            $this->ensureTaskViewable($task);

            $task->load([
                'subtasks' => function ($query) {
                    $query->orderBy('position');
                },
                'subtasks.completedBy',

                'statusLogs.user',
                'completedBy',
                'canceledBy',
            ]);

            $exportTimezone = 'Asia/Jakarta';
            $timezoneLabel = 'WIB';
            $now = now()->timezone($exportTimezone);

            $creator = $task->created_by
                ? User::query()->find($task->created_by)
                : null;

            $statusLabel = Task::displayStatusLabel($task->status);
            $progressPercent = (int) round($task->progress ?? 0);
            $picList = $task->pic_list;

            $picNames = $picList instanceof Collection
                ? $picList->filter()->implode(', ')
                : collect($picList)->filter()->implode(', ');

            $createdAtDisplay = $task->created_at
                ? $task->created_at->timezone($exportTimezone)->format('d/m/Y H:i')
                : null;

            $updatedAtDisplay = $task->updated_at
                ? $task->updated_at->timezone($exportTimezone)->format('d/m/Y H:i')
                : null;

            $dueDateDisplay = $task->tenggat_waktu
                ? Carbon::parse($task->tenggat_waktu)->timezone($exportTimezone)->format('d/m/Y H:i')
                : null;

            $canceledAtDisplay = $task->canceled_at
                ? $task->canceled_at->timezone($exportTimezone)->format('d/m/Y H:i')
                : null;

            $history = $task->statusLogs
                ->sortBy(fn (TaskStatusLog $log) => optional($log->created_at)?->getTimestamp() ?? 0)
                ->map(function (TaskStatusLog $log) use ($exportTimezone) {
                    $timestamp = $log->created_at
                        ? $log->created_at->timezone($exportTimezone)->format('d/m/Y H:i')
                        : null;

                    return [
                        'timestamp' => $timestamp,
                        'old_status' => Task::displayStatusLabel($log->old_status),
                        'new_status' => Task::displayStatusLabel($log->new_status),
                        'user' => optional($log->user)->name,
                        'note' => $log->context['note'] ?? null,
                    ];
                })
                ->values();

            $subtasks = $task->subtasks
                ->map(function (Subtask $subtask) use ($exportTimezone) {
                    $statusLabel = $subtask->is_completed ? 'Completed' : 'In Progress';
                    $completedAt = $subtask->completed_at
                        ? $subtask->completed_at->timezone($exportTimezone)->format('d/m/Y H:i')
                        : null;

                    return [
                        'title' => $subtask->title ?: '-',
                        'status' => $statusLabel,
                        'completed_at' => $completedAt,
                        'note' => $subtask->completion_note,
                        'pic' => optional($subtask->completedBy)->name,
                    ];
                })
                ->values();

            $identifier = $task->id;
            $slug = Str::slug((string) $task->nama);
            if ($slug !== '') {
                $identifier = $slug;
            }

            $fileName = sprintf('tugas-%s-%s.pdf', $identifier, $now->format('Ymd-Hi'));

            $viewData = [
                'task' => $task,
                'statusLabel' => $statusLabel,
                'progressPercent' => $progressPercent,
                'picList' => $picList,
                'picNames' => $picNames,
                'creatorName' => optional($creator)->name ?? '-',
                'history' => $history,
                'subtasks' => $subtasks,
            'completionPhotoUrl' => $task->completion_photo_url,
                'initialPhotoUrl' => $task->photo_preview_url,
                'completionPhotoInline' => $this->encodeImageForPdf($task->completion_photo),
                'initialPhotoInline' => $this->encodeImageForPdf($task->photo),
                'createdAtDisplay' => $createdAtDisplay,
                'updatedAtDisplay' => $updatedAtDisplay,
                'dueDateDisplay' => $dueDateDisplay,
                'canceledAtDisplay' => $canceledAtDisplay,
                'completionNote' => $task->completion_note,
                'cancelReason' => $task->cancel_reason,
                'generatedAt' => $now,
                'generatedBy' => Auth::user(),
                'timezoneLabel' => $timezoneLabel,
                'previewMode' => false,
                'downloadUrl' => null,
            ];

            if (! $request->boolean('download')) {
                return view('tasks.export_pdf', array_merge($viewData, [
                    'previewMode' => true,
                    'downloadUrl' => route('tasks.export_pdf', [
                        'task' => $task,
                        'download' => 1,
                    ]),
                ]));
            }

            $pdf = Pdf::loadView('tasks.export_pdf', $viewData)->setPaper('a4', 'portrait');

            $response = $pdf->download($fileName);
            $response->headers->set('X-Export-Filename', $fileName);
            $response->headers->set('X-Generated-At', $now->format('c'));

            return $response;
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            $message = 'Failed to export PDF. Please try again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }
    }

    public function updateCompletionNote(Request $request, Task $task)
    {
        $user = Auth::user();
        $role = Str::lower(User::canonicalRole($user->role));

        if (! $this->userCanManageTasks($user)) {
            $isIct = $role === User::ROLE_USER;
            $isAssigned = $isIct && $this->taskPicListContains($task, $user->name);

            if (! $isIct || ! $isAssigned) {
                abort(403);
            }
        }

        if ($role === User::ROLE_USER && $task->progress >= 100 && filled($task->completion_photo)) {
            $message = 'Task cannot be updated because progress has reached 100%.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            return redirect()->route('tasks.show', $task)->with('error', $message);
        }

        $validated = $request->validateWithBag('completionNote', [
            'completion_note' => 'nullable|string',
        ]);

        $note = trim((string) ($validated['completion_note'] ?? ''));

        $task->forceFill([
            'completion_note' => $note === '' ? null : $note,
        ])->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'task_id' => $task->id,
                'completion_note' => $task->completion_note,
            ]);
        }

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', 'Completion note updated.');
    }

    public function updateCompletion(Request $request, Task $task)
    {
        $user = Auth::user();
        $role = Str::lower(User::canonicalRole($user->role));

        if (! $this->userCanManageTasks($user)) {
            $isIct = $role === User::ROLE_USER;
            $isAssigned = $isIct && $this->taskPicListContains($task, $user->name);

            if (! $isIct || ! $isAssigned) {
                abort(403);
            }
        }

        $task->load(['subtasks' => function ($query) {
            $query->orderBy('position');
        }]);

        if ($role === User::ROLE_USER && $task->progress >= 100 && filled($task->completion_photo)) {
            $message = 'Task cannot be updated because progress has reached 100%.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            return redirect()->route('tasks.show', $task)->with('error', $message);
        }

        $validated = $request->validate([
            'is_done' => 'required|boolean',
            'completion_note' => 'nullable|string',
            'completion_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $markDone = (bool) $validated['is_done'];
        $noteProvided = array_key_exists('completion_note', $validated);
        $noteValue = $noteProvided ? trim((string) $validated['completion_note']) : null;

        if ($markDone && ! $request->hasFile('completion_photo') && empty($task->completion_photo)) {
            throw ValidationException::withMessages([
                'completion_photo' => 'Upload a completion photo before marking the task as finished.',
            ]);
        }

        $photoPath = null;
        if ($request->hasFile('completion_photo')) {
            $photoPath = $request->file('completion_photo')->store('task-completion-photos', 'public');

            if ($task->completion_photo && $task->completion_photo !== $photoPath) {
                Storage::disk('public')->delete($task->completion_photo);
            }
        }

        DB::transaction(function () use ($task, $markDone, $user, $photoPath, $noteProvided, $noteValue) {
            $now = now();

            if ($task->subtasks->isNotEmpty()) {
                $task->subtasks->each(function (Subtask $subtask) use ($markDone, $now) {
                    $subtask->is_completed = $markDone;
                    $subtask->completed_at = $markDone ? ($subtask->completed_at ?? $now) : null;
                    $subtask->save();
                });
            }

            $updates = [];

            if ($photoPath) {
                $updates['completion_photo'] = $photoPath;
            }

            if ($noteProvided) {
                $updates['completion_note'] = $noteValue === '' ? null : $noteValue;
            }

            if ($markDone) {
                $updates['status'] = Task::STATUS_SELESAI;
                $updates['completed_at'] = $now;
                $updates['completed_by'] = $user->id;
            } else {
                $updates['status'] = Task::STATUS_ON_PROGRESS;
                $updates['completed_at'] = null;
                $updates['completed_by'] = null;
            }

            if (! empty($updates)) {
                $task->forceFill($updates)->save();
            }

            $task->refresh();
            $task->syncProgressAndStatus();
        });

        $message = $markDone
            ? 'Task marked as completed successfully.'
            : 'Task status reverted to in progress.';

        if ($request->expectsJson()) {
            $task->refresh();
            return response()->json([
                'success' => true,
                'task_id' => $task->id,
                'status' => $task->status,
                'completed_at' => optional($task->completed_at)->toDateTimeString(),
                'completed_by' => $task->completed_by,
                'completion_photo_url' => $task->completion_photo_url,
                'completion_note' => $task->completion_note,
            ]);
        }

        return redirect()->route('tasks.show', $task)->with('success', $message);
    }

    public function toggleCompletion(Request $request, Task $task)
    {
        $user = Auth::user();
        $role = Str::lower(User::canonicalRole($user->role));

        if (! $this->userCanManageTasks($user)) {
            $isIct = $role === User::ROLE_USER;
            $isAssigned = $isIct && $this->taskPicListContains($task, $user->name);

            if (! $isIct || ! $isAssigned) {
                abort(403);
            }
        }

        $task->load(['subtasks' => function ($query) {
            $query->orderBy('position');
        }]);

        if ($role === User::ROLE_USER && $task->progress >= 100 && filled($task->completion_photo)) {
            $message = 'Task cannot be updated because progress has reached 100%.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            return redirect()->route('tasks.show', $task)->with('error', $message);
        }

        $hasSubtasks = $task->subtasks->isNotEmpty();

        if ($hasSubtasks) {
            $markComplete = ! $task->subtasks->every(function ($subtask) {
                return (bool) $subtask->is_completed;
            });

            if ($markComplete && empty($task->completion_photo)) {
                $message = 'Upload a completion photo from the task detail page before marking the task as finished.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }

                return redirect()
                    ->route('tasks.show', $task)
                    ->with('error', $message);
            }

            $timestamp = $markComplete ? now() : null;

            $task->subtasks->each(function ($subtask) use ($markComplete, $timestamp) {
                $subtask->is_completed = $markComplete;
                $subtask->completed_at = $markComplete ? ($subtask->completed_at ?? $timestamp) : null;
                $subtask->save();
            });

            $task->forceFill([
                'completed_by' => $markComplete ? ($task->completed_by ?: $user->id) : null,
                'completed_at' => $markComplete ? ($task->completed_at ?? $timestamp) : null,
                'status_updated_by' => $user->id,
            ])->saveQuietly();
        } else {
            $markComplete = Str::lower((string) $task->status) !== Str::lower(Task::STATUS_SELESAI);

            if ($markComplete && empty($task->completion_photo)) {
                $message = 'Upload a completion photo from the task detail page before marking the task as finished.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }

                return redirect()
                    ->route('tasks.show', $task)
                    ->with('error', $message);
            }

            $task->forceFill([
                'status' => $markComplete ? Task::STATUS_SELESAI : Task::STATUS_ASSIGNED,
                'completed_at' => $markComplete ? ($task->completed_at ?? now()) : null,
                'completed_by' => $markComplete ? ($task->completed_by ?: $user->id) : null,
                'status_updated_by' => $user->id,
            ])->saveQuietly();
        }

        $task->syncProgressAndStatus();
        $task->refresh();

        $message = $hasSubtasks
            ? ($markComplete ? 'Task and all subtasks marked as completed.' : 'Task and all subtasks reopened.')
            : ($markComplete ? 'Task marked as completed.' : 'Task reopened.');

        if ($request->expectsJson()) {
            return $this->jsonTaskEntryResponse($task);
        }

        return back()->with('success', $message);
    }




    public function photo(Task $task)
    {
        $this->ensureTaskViewable($task);

        $photoPath = $this->normalizePhotoPath($task->photo);

        if (! $photoPath) {
            abort(404);
        }

        if (Storage::disk('public')->exists($photoPath)) {
            $absolute = Storage::disk('public')->path($photoPath);

            return response()->file($absolute, [
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        }

        $publicRelative = 'storage/' . $photoPath;
        $publicPath = public_path($publicRelative);

        if (is_file($publicPath)) {
            return response()->file($publicPath);
        }

        $directPublicPath = public_path($photoPath);

        if (is_file($directPublicPath)) {
            return response()->file($directPublicPath);
        }

        abort(404);
    }

    public function updatePhoto(Request $request, Task $task)
    {
        $this->assertCanManageTasks();

        $data = $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('task-photos', 'public');
        }

        $task->update(['photo' => $data['photo'] ?? $task->photo]);

        return back()->with('success', 'Task photo updated successfully.');
    }

    public function deletePhoto(Task $task)
    {
        $this->ensureTaskViewable($task);

        $photoPath = $this->normalizePhotoPath($task->photo);

        if ($photoPath) {
            if (Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }

            $publicRelative = 'storage/' . $photoPath;
            $publicPath = public_path($publicRelative);
            if (is_file($publicPath)) {
                @unlink($publicPath);
            }

            $directPublicPath = public_path($photoPath);
            if (is_file($directPublicPath)) {
                @unlink($directPublicPath);
            }
        }

        $task->update(['photo' => null]);

        return back()->with('success', 'Task photo deleted successfully.');
    }
}
