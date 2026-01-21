@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

@section('title', 'Inventory ICT')

@section('content')
<section class="space-y-4">
    <article class="overflow-hidden rounded-[14px] border border-blue-100 bg-white">
        <div class="px-4 pb-4 pt-3 md:px-6">
            <header class="mb-4 flex flex-col gap-1 px-2 md:flex-row md:items-center md:justify-between md:px-0">
                <div class="space-y-1">
                    <h2 class="text-2xl font-semibold text-blue-900 pt-4">Inventory Aset ICT</h2>
                    <p class="text-[13px] text-gray-600">
                        Data inventaris bersifat baca-saja. Penambahan atau penghapusan barang dilakukan oleh Helpdesk.
                    </p>
                </div>
            </header>

            @if($barangs->count())
                <div class="overflow-hidden rounded border border-blue-100">
                    <div class="overflow-x-auto">
                        <table class="min-w-full table-auto bg-white text-sm text-gray-700 align-middle">
                            <thead class="bg-blue-100 text-blue-800">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold">Nama Barang</th>
                                    <th class="px-4 py-3 text-left font-semibold">Total</th>
                                    <th class="px-4 py-3 text-center font-semibold">Sedang Dipinjam</th>
                                    <th class="px-4 py-3 text-center font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-blue-50">
                                @foreach($barangs as $barang)
                                    @php
                                        $pending = (int) ($barang->pending_borrowed_sum ?? 0);
                                        $approved = (int) ($barang->approved_borrowed_sum ?? 0);
                                        $totalBorrowed = $pending + $approved;
                                        $available = max(0, (int) $barang->jumlah - $totalBorrowed);
                                    @endphp
                                    <tr class="bg-white transition-colors duration-150 hover:bg-blue-50/70">
                                        <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $barang->nama_barang }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700">{{ $barang->jumlah }}</td>
                                        <td class="px-4 py-3 text-center text-sm font-semibold text-blue-700">{{ $totalBorrowed }}</td>
                                        <td class="px-4 py-3 text-center">
                                            @if($approved > 0)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-yellow-100 px-3 py-1 text-xs font-semibold text-yellow-700 border border-yellow-200">
                                                    Dipinjam
                                                </span>
                                            @elseif($pending > 0)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 border border-blue-200">
                                                    Menunggu Persetujuan
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700 border border-green-200">
                                                    Tersedia ({{ $available }})
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="mt-4">
                    {{ $barangs->onEachSide(1)->links('vendor.pagination.tailwind') }}
                </div>
            @else
                <div class="rounded border border-blue-100 bg-white px-6 py-12 text-center">
                    <p class="text-base font-semibold text-gray-600">Belum ada data inventory.</p>
                </div>
            @endif
        </div>
    </article>
</section>
@endsection
