@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

@section('title', 'Peminjaman ICT')

@section('content')
<section class="space-y-4">
    <article class="overflow-hidden rounded-[14px] border border-blue-100 bg-white">
        <div class="px-4 pb-4 pt-3 md:px-6">
            <header class="mb-4 flex flex-col gap-2 px-2 md:flex-row md:items-center md:justify-between md:px-0">
                <div class="space-y-1">
                    <h2 class="text-2xl font-semibold text-blue-900 pt-4">Daftar Peminjaman</h2>
                    <p class="text-[13px] text-gray-600">
                        Ringkasan peminjaman aset ICT. Aksi perubahan data hanya dapat dilakukan oleh Helpdesk.
                    </p>
                </div>
            </header>

            @if(session('success'))
                <div class="mb-3 flex items-start gap-3 rounded border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700">
                    <span class="mt-1 h-2 w-2 rounded-full bg-green-500"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <div class="overflow-hidden rounded border border-blue-100">
                <div class="overflow-x-auto">
                    <table class="min-w-full table-auto bg-white text-sm text-gray-700">
                        <thead class="bg-blue-100 text-blue-800">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Nama Peminjam</th>
                                <th class="px-4 py-3 text-left font-semibold">Divisi</th>
                                <th class="px-4 py-3 text-left font-semibold">Barang</th>
                                <th class="px-4 py-3 text-center font-semibold">Jumlah</th>
                                <th class="px-4 py-3 text-center font-semibold">Tanggal Pinjam</th>
                                <th class="px-4 py-3 text-center font-semibold">Deadline</th>
                                <th class="px-4 py-3 text-center font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-blue-50">
                            @forelse($peminjamans as $peminjaman)
                                <tr class="bg-white transition-colors duration-150 hover:bg-blue-50/70">
                                    <td class="px-4 py-3 align-middle text-sm font-semibold text-gray-800">{{ $peminjaman->user->name }}</td>
                                    <td class="px-4 py-3 align-middle text-sm text-gray-600">{{ strtoupper($peminjaman->user->role ?? '-') }}</td>
                                    <td class="px-4 py-3 align-middle text-sm text-gray-700">{{ $peminjaman->barang->nama_barang ?? '-' }}</td>
                                    <td class="px-4 py-3 align-middle text-center text-sm font-semibold text-blue-700">{{ $peminjaman->jumlah_pinjam }}</td>
                                    <td class="px-4 py-3 align-middle text-center text-sm text-gray-600">
                                        {{ optional(\Carbon\Carbon::parse($peminjaman->tanggal_pinjam))->format('d/m/Y') }}
                                    </td>
                                    <td class="px-4 py-3 align-middle text-center text-sm text-gray-600">
                                        {{ $peminjaman->deadline ? \Carbon\Carbon::parse($peminjaman->deadline)->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="px-4 py-3 align-middle">
                                        @php
                                            $badgeMap = [
                                                'pending' => ['label' => 'Pending', 'class' => 'bg-yellow-100 text-yellow-700 border border-yellow-200'],
                                                'approved' => ['label' => 'Approved', 'class' => 'bg-green-100 text-green-700 border border-green-200'],
                                                'rejected' => ['label' => 'Rejected', 'class' => 'bg-red-100 text-red-600 border border-red-200'],
                                                'returned' => ['label' => 'Returned', 'class' => 'bg-blue-100 text-blue-700 border border-blue-200'],
                                            ];
                                            $status = strtolower($peminjaman->status ?? 'pending');
                                            $badge = $badgeMap[$status] ?? $badgeMap['pending'];
                                        @endphp
                                        <div class="flex justify-center">
                                            <span class="{{ $badge['class'] }} inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold">
                                                {{ $badge['label'] }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500">
                                        Belum ada data peminjaman yang ditampilkan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">
                {{ $peminjamans->onEachSide(1)->links('vendor.pagination.tailwind') }}
            </div>
        </div>
    </article>
</section>
@endsection
