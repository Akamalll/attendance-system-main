@php
    $photoUrl = $task->photo_preview_url;
    $photoPlaceholder = asset('images/photo-placeholder.svg');
@endphp

@if($photoUrl)
    <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:gap-4">
        <a href="{{ $photoUrl }}" target="_blank" class="block overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm transition hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">
            <img src="{{ $photoUrl }}" alt="Task photo" loading="lazy" class="h-28 w-28 object-cover sm:h-32 sm:w-32">
        </a>
        <div class="flex flex-col gap-1 text-sm text-slate-600">
            <span class="font-semibold text-slate-700">{{ basename($task->photo) }}</span>
            <a href="{{ $photoUrl }}" target="_blank" class="inline-flex items-center gap-1 text-blue-600 underline">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M5 4a2 2 0 012-2h4l2 2h2a2 2 0 012 2v4h-2V6H5v8h4v2H5a2 2 0 01-2-2V4z"/>
                    <path d="M15 14h-3v-2h3V9l4 4-4 4v-3z"/>
                </svg>
                View full size
            </a>
            @if(!empty($showDeleteAction))
                <button type="button" class="delete-photo-btn text-red-600 underline transition hover:text-red-700" data-confirm="The task photo will be removed permanently from this record. Continue?">Delete Photo</button>
            @endif
        </div>
    </div>
@elseif($task->photo)
    <div class="flex items-center gap-3">
        <img src="{{ $photoPlaceholder }}" alt="Photo not found" class="h-20 w-20 rounded-lg border border-slate-200 object-cover">
        <span class="text-sm text-slate-600">Photo not found.</span>
        @if(!empty($showDeleteAction))
            <button type="button" class="delete-photo-btn text-red-600 underline transition hover:text-red-700" data-confirm="The task photo will be removed permanently from this record. Continue?">Delete Photo</button>
        @endif
    </div>
@else
    <div class="text-sm text-slate-600">
        No photo uploaded yet.
    </div>
@endif
