<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Task extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_ON_PROGRESS = 'on_progress';
    public const STATUS_FINISHED = 'finished';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_PENDING = 'pending';

    /**
     * @deprecated use STATUS_FINISHED instead.
     */
    public const STATUS_SELESAI = self::STATUS_FINISHED;

    protected $fillable = [
        'nama',
        'normalized_name',
        'deskripsi',
        'tenggat_waktu',
        'pic',
        'pic_peminta',
        'status',
        'file',
        'photo',
        'created_by',
        'completion_photo',
        'completion_note',
        'completed_by',
        'completed_at',
        'canceled_at',
        'canceled_by',
        'cancel_reason',
        'status_updated_by',
    ];

    protected $casts = [
        'tenggat_waktu' => 'date',
        'completed_at' => 'datetime',
        'canceled_at' => 'datetime',
    ];

    protected $appends = [
        'progress',
    ];

    protected static function booted(): void
    {
        static::saving(function (Task $task) {
            $task->status = $task->normalizeStatus($task->status);
            $task->normalized_name = self::normalizeName($task->nama);
        });
    }

    public function getPicListAttribute(): Collection
    {
        $pics = $this->pic;

        if (is_string($pics)) {
            $decoded = json_decode($pics, true);
            if (is_array($decoded)) {
                $pics = $decoded;
            } else {
                $pics = $pics === ''
                    ? []
                    : explode(',', $pics);
            }
        } elseif (! is_array($pics)) {
            $pics = [$pics];
        }

        return collect($pics)
            ->map(static fn ($pic) => Str::of($pic)->trim()->toString())
            ->filter(static fn ($pic) => $pic !== '')
            ->values();
    }

    public function getPhotoPreviewUrlAttribute(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        $normalized = str_replace('\\', '/', $this->photo);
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

        if ($normalized === '') {
            return null;
        }

        if (Storage::disk('public')->exists($normalized)) {
            return route('tasks.photo', $this);
        }

        $publicRelative = 'storage/' . $normalized;

        if (file_exists(public_path($publicRelative))) {
            return asset($publicRelative);
        }

        if (file_exists(public_path($normalized))) {
            return asset($normalized);
        }

        return null;
    }

    public function getCompletionPhotoUrlAttribute(): ?string
    {
        $path = $this->completion_photo;

        if (! $path) {
            return null;
        }

        $normalized = str_replace('\\', '/', $path);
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

        if ($normalized === '') {
            return null;
        }

        if (Storage::disk('public')->exists($normalized)) {
            return Storage::disk('public')->url($normalized);
        }

        $publicRelative = 'storage/' . $normalized;

        if (file_exists(public_path($publicRelative))) {
            return asset($publicRelative);
        }

        if (file_exists(public_path($normalized))) {
            return asset($normalized);
        }

        return null;
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class, 'task_id')->orderBy('position');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function canceledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'canceled_by');
    }

    public function statusUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_updated_by');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(TaskStatusLog::class)->latest('created_at');
    }

    public function getProgressAttribute(): int
    {
        return $this->resolveSubtaskSnapshot()['progress'];
    }

    public function getComputedProgressAttribute(): int
    {
        return $this->getProgressAttribute();
    }

    public function hasIncompleteSubtasks(): bool
    {
        $snapshot = $this->resolveSubtaskSnapshot();

        return $snapshot['total'] > 0 && $snapshot['completed'] < $snapshot['total'];
    }

    public function allSubtasksCompleted(): bool
    {
        $snapshot = $this->resolveSubtaskSnapshot();

        return $snapshot['total'] > 0 && $snapshot['completed'] === $snapshot['total'];
    }

    protected function resolveSubtaskSnapshot(): array
    {
        $this->loadMissing('subtasks');

        $total = $this->subtasks->count();
        $completed = $total > 0
            ? $this->subtasks->where('is_completed', true)->count()
            : 0;

        if ($total === 0) {
            $normalizedStatus = $this->normalizeStatus($this->status);
            $progress = ($normalizedStatus === self::STATUS_SELESAI || $this->completed_at)
                ? 100
                : 0;

            return [
                'total' => 0,
                'completed' => 0,
                'progress' => $progress,
            ];
        }

        $progress = (int) round(($completed / max($total, 1)) * 100);

        return [
            'total' => $total,
            'completed' => $completed,
            'progress' => max(0, min(100, $progress)),
        ];
    }




    public function syncProgressAndStatus(): void
    {
        $snapshot = $this->resolveSubtaskSnapshot();

        $status = $this->determineStatusFromSnapshot($snapshot['total'], $snapshot['completed']);

        $hasCompletionEvidence = ! empty($this->completion_photo);

        if ($status === self::STATUS_SELESAI) {
            $completedAt = $this->completed_at ?? now();
        } elseif ($status === self::STATUS_CANCELED) {
            $completedAt = null;
        } else {
            $completedAt = $hasCompletionEvidence ? ($this->completed_at ?? now()) : $this->completed_at;
        }

        $updates = [
            'status' => $status,
            'completed_at' => $completedAt,
        ];

        $changes = [];

        foreach ($updates as $column => $value) {
            $current = $this->getAttribute($column);

            if ($column === 'completed_at') {
                $currentValue = $current instanceof CarbonInterface
                    ? $current->toDateTimeString()
                    : null;
                $newValue = $value instanceof CarbonInterface
                    ? $value->toDateTimeString()
                    : null;

                if ($currentValue !== $newValue) {
                    $changes[$column] = $value;
                }

                continue;
            }

            if ($current !== $value) {
                $changes[$column] = $value;
            }
        }

        if (! empty($changes)) {
            $this->forceFill($changes)->saveQuietly();
        }
    }

    private function determineStatusFromSnapshot(int $total, int $completed): string
    {
        $currentStatus = self::canonicalStatus($this->status);

        if ($currentStatus === self::STATUS_CANCELED) {
            return self::STATUS_CANCELED;
        }

        if ($total === 0) {
            if ($currentStatus === self::STATUS_SELESAI || $this->completed_at) {
                return self::STATUS_SELESAI;
            }

            return self::STATUS_ASSIGNED;
        }

        if ($completed >= $total) {
            if (! empty($this->completion_photo) || $currentStatus === self::STATUS_SELESAI) {
                return self::STATUS_SELESAI;
            }

            return self::STATUS_ON_PROGRESS;
        }

        if ($completed > 0) {
            return self::STATUS_ON_PROGRESS;
        }

        return self::STATUS_ASSIGNED;
    }

    public static function normalizeName(?string $name): ?string
    {
        $normalized = Str::of((string) $name)
            ->squish()
            ->lower()
            ->toString();

        return $normalized === '' ? null : $normalized;
    }

    public static function canonicalStatus(?string $status): string
    {
        $status = trim((string) $status);

        if ($status === '') {
            return self::STATUS_ASSIGNED;
        }

        $map = [
            'assigned' => self::STATUS_ASSIGNED,
            'pending' => self::STATUS_ASSIGNED,
            'on progress' => self::STATUS_ON_PROGRESS,
            'on_progress' => self::STATUS_ON_PROGRESS,
            'in progress' => self::STATUS_ON_PROGRESS,
            'on-progress' => self::STATUS_ON_PROGRESS,
            'finished' => self::STATUS_SELESAI,
            'selesai' => self::STATUS_SELESAI,
            'complete' => self::STATUS_SELESAI,
            'completed' => self::STATUS_SELESAI,
            'canceled' => self::STATUS_CANCELED,
            'cancelled' => self::STATUS_CANCELED,
        ];

        $key = strtolower($status);

        return $map[$key] ?? $status;
    }

    public static function displayStatusLabel(?string $status): string
    {
        $normalized = Str::lower(self::canonicalStatus($status));

        return match ($normalized) {
            Str::lower(self::STATUS_SELESAI) => 'Selesai',
            Str::lower(self::STATUS_ON_PROGRESS) => 'Proses',
            Str::lower(self::STATUS_CANCELED) => 'Dibatalkan',
            default => 'Ditugaskan',
        };
    }

    private function normalizeStatus(?string $status): string
    {
        return self::canonicalStatus($status);
    }

    public function isAssigned(): bool
    {
        return Str::lower(self::canonicalStatus($this->status)) === Str::lower(self::STATUS_ASSIGNED);
    }

    public function isOnProgress(): bool
    {
        return Str::lower(self::canonicalStatus($this->status)) === Str::lower(self::STATUS_ON_PROGRESS);
    }

    public function isFinished(): bool
    {
        return Str::lower(self::canonicalStatus($this->status)) === Str::lower(self::STATUS_SELESAI);
    }

    public function isCanceled(): bool
    {
        return Str::lower(self::canonicalStatus($this->status)) === Str::lower(self::STATUS_CANCELED);
    }

    public function recordStatusChange(?string $oldStatus, string $newStatus, ?User $user = null, array $context = []): TaskStatusLog
    {
        return $this->statusLogs()->create([
            'old_status' => $oldStatus ? self::canonicalStatus($oldStatus) : null,
            'new_status' => self::canonicalStatus($newStatus),
            'user_id' => $user?->id,
            'context' => $context ?: null,
        ]);
    }
}
