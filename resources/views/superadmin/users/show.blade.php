@extends('layouts.dashboard')

@section('title', 'Detail User')

@section('content')
<div class="mx-auto w-full max-w-4xl px-6 py-10 space-y-8">
    <section class="rounded-3xl bg-white p-6 shadow-xl">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $user->name }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('superadmin.users.edit', $user) }}" class="inline-flex items-center gap-2 rounded-xl border border-blue-500 px-4 py-2 text-sm font-semibold text-blue-600 transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    <svg class="h-4 w-4 text-blue-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a1.5 1.5 0 0 1 2.121 0l1.53 1.53a1.5 1.5 0 0 1 0 2.122l-9.722 9.722-3.182 1.06 1.06-3.182 9.193-9.252Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 19.5H18a1.5 1.5 0 0 0 1.5-1.5V10.5" />
                    </svg>
                    <span>Edit</span>
                </a>
                <a href="{{ route('superadmin.users.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200">
                    <svg class="h-4 w-4 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6 4.5 12l6 6M19.5 12H4.5" />
                    </svg>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </section>

    @php
        $roleHeadline = \Illuminate\Support\Str::headline($user->role);
    @endphp

    <div class="grid gap-6 md:grid-cols-[1.4fr,1fr]">
        <div class="rounded-3xl bg-white p-8 shadow-xl">
            <dl class="space-y-6 text-sm text-gray-700">
                <div class="flex items-start justify-between gap-6">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Nama</dt>
                    <dd class="text-base font-semibold text-gray-900">{{ $user->name }}</dd>
                </div>
                <div class="flex items-start justify-between gap-6">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Email</dt>
                    <dd class="text-base text-gray-800">{{ $user->email }}</dd>
                </div>
                <div class="flex items-start justify-between gap-6">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Role</dt>
                    <dd class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-slate-600">
                        <svg class="h-3.5 w-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 12.75a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5ZM4.5 20.25a7.5 7.5 0 0 1 15 0" />
                        </svg>
                        <span>{{ $roleHeadline }}</span>
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-6">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Divisi</dt>
                    <dd class="text-base text-gray-800">{{ $user->divisi ?? '-' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-6">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dibuat</dt>
                    <dd class="text-base text-gray-800">{{ $user->created_at?->format('d M Y \a\t H:i') }}</dd>
                </div>
                <div class="flex items-start justify-between gap-6">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Terakhir diperbarui</dt>
                    <dd class="text-base text-gray-800">{{ $user->updated_at?->format('d M Y \a\t H:i') ?? '-' }}</dd>
                </div>
            </dl>
        </div>

        <aside class="space-y-4">
            <div class="rounded-3xl border border-red-100 bg-white p-6 shadow-xl">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-red-50">
                        <svg class="h-5 w-5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4.5m0 1.5a6 6 0 0 0-6 6v2.25l-.75 1.5h13.5l-.75-1.5V12a6 6 0 0 0-6-6Zm0 9.75h.007v.008H12v-.008Z" />
                        </svg>
                    </div>
                    <h2 class="text-base font-semibold text-gray-900">Status Akses</h2>
                </div>
                <p class="mt-3 text-sm text-gray-600">Role saat ini: <strong>{{ $roleHeadline }}</strong>.</p>
            </div>
            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-xl">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-gray-50">
                        <svg class="h-5 w-5 text-gray-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12a7.5 7.5 0 0 1 13.1-5.1m2.4 5.1a7.5 7.5 0 0 1-13.1 5.1m0 0V18m0-1.5H9m10.5-4.5h-4.5M9 6V4.5" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-gray-900">Tindakan cepat</h3>
                </div>
                <div class="mt-4 flex flex-col gap-3">
                    <a href="{{ route('superadmin.users.edit', $user) }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200">
                        <svg class="h-4 w-4 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a1.5 1.5 0 0 1 2.121 0l1.53 1.53a1.5 1.5 0 0 1 0 2.122l-9.722 9.722-3.182 1.06 1.06-3.182 9.193-9.252Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 19.5H18a1.5 1.5 0 0 0 1.5-1.5V10.5" />
                        </svg>
                        <span>Perbarui data</span>
                    </a>
                    <form action="{{ route('superadmin.users.destroy', $user) }}" method="POST" onsubmit="return confirm('Hapus user {{ $user->name }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-500 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-red-600 focus:outline-none focus:ring-2 focus:ring-red-200">
                            <svg class="h-4 w-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 7.5h12m-9 3v6m6-6v6M9.75 4.5h4.5L15 6H9l.75-1.5ZM5.25 6H18.75V18.75A2.25 2.25 0 0 1 16.5 21h-9a2.25 2.25 0 0 1-2.25-2.25V6Z" />
                            </svg>
                            <span>Hapus user</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

