@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

@section('content')
<link rel="stylesheet" href="/css/progress.css" />
<div class="edit-profile-wrapper">
    <div class="relative min-h-screen">
        <div class="container mx-auto py-8 px-4">
        <div class="max-w-7xl mx-auto">  

            <div class="bg-white rounded-2xl shadow-2xl border-2 border-blue-200 overflow-hidden animate__animated animate__fadeInUp px-10 py-8">
                <div class="flex items-center gap-3 mb-6 bg-blue-50 border-b-2 border-blue-200 px-6 py-4 rounded-t-2xl">
                    <h2 class="text-2xl font-bold text-blue-700">Daftar Peminjaman</h2>
                </div>

            <div style="overflow-x:auto;">
                <table class="min-w-full bg-white rounded-xl overflow-hidden">
                    <thead>
                        <tr class="bg-blue-100 text-blue-800">
                            <th class="py-4 px-6 text-left font-bold text-base">Nama Peminjam</th>
                            <th class="py-4 px-6 text-left font-bold text-base">Divisi</th>
                            <th class="py-4 px-6 text-left font-bold text-base">Barang</th>
                            <th class="py-4 px-6 text-left font-bold text-base">Jumlah Pinjam</th>
                            <th class="py-4 px-6 text-center font-bold text-base">Tanggal Pinjam</th>
                            <th class="py-4 px-6 text-center font-bold text-base">Deadline</th>
                            <th class="py-4 px-6 text-center font-bold text-base">Status</th>
                            <th class="py-4 px-6 text-center font-bold text-base">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($peminjamans as $p)
                        <tr>
                            <td class="py-4 px-6 text-center">{{ $p->user->name }}</td>
                            <td class="py-4 px-6 text-center">{{ $p->user->role }}</td>
                            <td class="py-4 px-6 text-center">{{ $p->barang->nama_barang }}</td>
                            <td class="py-4 px-6 text-center">{{ $p->jumlah_pinjam }}</td>
                            <td class="py-4 px-6 text-center">{{ $p->tanggal_pinjam }}</td>
                            <td class="py-4 px-6 text-center">{{ $p->deadline ?? '-' }}</td>
                            <td class="py-4 px-6 text-center">
                                @if($p->status == 'pending')
                                    <span style="color: #e67e22; font-weight: 600;">Pending</span>
                                @elseif($p->status == 'approved')
                                    <span style="color: #0a7c1c; font-weight: 600;">Approved</span>
                                @elseif($p->status == 'rejected')
                                    <span style="color: #ed1c24; font-weight: 600;">Rejected</span>
                                @elseif($p->status == 'returned')
                                    <span style="color: #0a7c1c; font-weight: 600;">Returned</span>
                                @endif
                            </td>
                            <td style="display: flex; gap: 6px;">
                                <a href="{{ route('koor.peminjaman.show', $p->id) }}" class="save-profile-btn" style="padding:6px 14px; font-size:14px;">Detail</a>
                                @if($p->status === 'returned')
                                <form method="POST" action="{{ route('koor.peminjaman.destroy', $p->id) }}" onsubmit="return confirm('Hapus riwayat peminjaman ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-hapus-barang" style="padding:6px 14px; font-size:14px;">Hapus</button>
                                </form>
                                @endif
                                @if($p->status === 'rejected')
                                <form method="POST" action="{{ route('koor.peminjaman.destroy', $p->id) }}" onsubmit="return confirm('Hapus peminjaman yang ditolak ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-hapus-barang" style="padding:6px 14px; font-size:14px;">Hapus</button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="py-8 px-6 text-center text-gray-500">Belum ada data peminjaman.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-6">
                {{ $peminjamans->links() }}
            </div>
        </div>
    </div>
</div>

@endsection 
