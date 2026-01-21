<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Subtask extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'title',
        'is_completed',
        'position',
        'completed_at',
        'completion_photo',
        'completion_note',
        'completed_by',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
    ];

    protected $touches = [
        'task',
    ];

    protected static function booted(): void
    {
        static::saving(function (Subtask $subtask) {
            if ($subtask->isDirty('is_completed')) {
                $subtask->completed_at = $subtask->is_completed
                    ? ($subtask->completed_at ?? now())
                    : null;
            }
        });

        $sync = static function (Subtask $subtask): void {
            $subtask->syncTaskProgress();
        };

        static::saved($sync);
        static::deleted($sync);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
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

    private function syncTaskProgress(): void
    {
        $task = $this->relationLoaded('task') ? $this->task : $this->task()->first();

        if ($task) {
            $task->syncProgressAndStatus();
        }
    }
}
