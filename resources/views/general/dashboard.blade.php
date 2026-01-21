@extends('layouts.dashboard')
@php
    $role = \App\Models\User::canonicalRole(Auth::user()->role);
    $roleLabel = \App\Models\User::displayRole($role);
@endphp

@section('title', 'Dashboard ' . $roleLabel)

@section('content')
@if($role !== \App\Models\User::ROLE_ADMIN)
    <section class="mx-auto flex max-w-4xl flex-col gap-10 py-10">
        @if($peminjaman)
            @php
                $statusMap = [
                    'pending' => ['bg-amber-100 text-amber-700', 'Pending'],
                    'approved' => ['bg-emerald-100 text-emerald-700', 'Disetujui'],
                    'rejected' => ['bg-rose-100 text-rose-700', 'Ditolak'],
                    'returned' => ['bg-slate-100 text-slate-600', 'Dikembalikan'],
                ];
                [$badgeClass, $badgeLabel] = $statusMap[$peminjaman->status] ?? ['bg-slate-100 text-slate-600', ucfirst($peminjaman->status)];
            @endphp
            <article class="rounded-2xl bg-white/90 p-6 shadow-lg ring-1 ring-black/5">
                <header class="mb-4 flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wide text-rose-600">Status Peminjaman Barang</p>
                        <dl class="mt-3 space-y-2 text-sm text-slate-700">
                            <div>
                                <dt class="font-medium text-slate-900">Barang</dt>
                                <dd class="text-slate-700">{{ $peminjaman->barang->nama_barang ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-slate-900">Tanggal Pinjam</dt>
                                <dd class="text-slate-700">{{ $peminjaman->tanggal_pinjam }}</dd>
                            </div>
                            @if($peminjaman->status === 'approved' && $peminjaman->deadline)
                                <div>
                                    <dt class="font-medium text-slate-900">Deadline</dt>
                                    <dd class="text-slate-700">{{ $peminjaman->deadline }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                    <span class="inline-flex rounded-full px-4 py-1 text-sm font-semibold {{ $badgeClass }}">{{ $badgeLabel }}</span>
                </header>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    @if($peminjaman->status === 'approved')
                        <form method="POST" action="{{ route('general.peminjaman.return', $peminjaman->id) }}">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="inline-flex items-center rounded-full bg-rose-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-600">
                                Tandai Dikembalikan
                            </button>
                        </form>
                    @endif
                </div>
            </article>
        @endif

        <div class="flex flex-wrap items-center justify-center gap-4">
            <a href="{{ route('general.peminjaman.create') }}" class="inline-flex items-center justify-center rounded-full bg-rose-500 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-600">
                Ajukan Peminjaman
            </a>
            <a href="{{ route('general.peminjaman.history') }}" class="inline-flex items-center justify-center rounded-full bg-sky-500 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-600">
                Lihat Riwayat Peminjaman
            </a>
        </div>

        <footer class="mt-6 flex items-center justify-center gap-3 text-sm font-semibold text-slate-800">
            <img src="{{ asset('image/logo.png') }}" alt="Logo" class="h-12 w-auto">
            <span>ICT SUPPORT</span>
        </footer>
    </section>
@else
    <section class="mx-auto flex min-h-[50vh] max-w-md flex-col items-center justify-center gap-6 py-12 text-center">
        <div class="rounded-2xl bg-white/90 px-8 py-10 shadow-lg ring-1 ring-black/5">
            <h2 class="text-2xl font-semibold text-slate-900">Halo, Admin!</h2>
            <p class="mt-2 text-sm text-slate-600">Gunakan menu <strong>Akses</strong> atau tombol Home di navbar untuk mengelola user.</p>
            <a href="{{ route('superadmin.users.index') }}" class="mt-6 inline-flex items-center justify-center rounded-full bg-rose-500 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-600">
                Buka Manajemen User
            </a>
        </div>
    </section>
@endif
@endsection
