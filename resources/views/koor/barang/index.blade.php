@extends('layouts.dashboard')

@section('show_background_image', 'false')
@section('page_background_color', '#F6FAFF')

@section('content')
<link rel="stylesheet" href="/css/progress.css" />
<link rel="stylesheet" href="/css/koor-barang.css" />
<style>
    /* Samakan warna tombol Detail dengan dashboard pekerjaan, tanpa mengubah JS/fungsionalitas */
    .inventory-table .btn-detail-barang {
        background: #2563eb; /* bg-blue-600 */
        color: #fff;
        border: none;
        border-radius: 0.5rem; /* rounded-lg */
        padding: 0.25rem 0.75rem; /* py-1 px-3 */
        font-weight: 700; /* font-bold */
        box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    }
    .inventory-table .btn-detail-barang:hover {
        background: #1d4ed8; /* hover:scale-110 effect preserved by tailwind class */
    }
</style>
<div class="edit-profile-wrapper">
    <div class="relative min-h-screen">
        <div class="container mx-auto py-8 px-4">
            <div class="max-w-7xl mx-auto">
                <div class="bg-white rounded-2xl shadow-2xl border-2 border-blue-200 overflow-hidden animate__animated animate__fadeInUp px-10 py-8">
                    <div class="flex items-center gap-3 mb-6 bg-blue-50 border-b-2 border-blue-200 px-6 py-4 rounded-t-2xl">
                        <h2 class="text-2xl font-bold text-blue-700">Inventory</h2>
                        <a href="{{ route('koor.barang.create') }}" class="ml-auto bg-green-600 text-white px-4 py-2 rounded-lg transition duration-200 flex items-center font-bold text-sm transform hover:scale-105 animate__animated animate__fadeInRight">Tambah Barang</a>
                    </div>

                    <div class="p-2">
                        @if(isset($barangs) && $barangs->count())
                        <div class="overflow-x-auto inventory-table">
                            <table class="min-w-full bg-white rounded-xl overflow-hidden">
                                <thead>
                                    <tr class="bg-blue-100 text-blue-800">
                                        <th class="py-4 px-6 text-left font-bold text-base">Nama Barang</th>
                                        <th class="py-4 px-6 text-left font-bold text-base">Jumlah</th>
                                        <th class="py-4 px-6 text-center font-bold text-base">Status</th>
                                        <th class="py-4 px-6 text-center font-bold text-base">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                @foreach($barangs as $barang)
                                    @php
                                        $pendingSum = (int) ($barang->pending_borrowed_sum ?? 0);
                                        $approvedSum = (int) ($barang->approved_borrowed_sum ?? 0);
                                        $totalDipinjam = $pendingSum + $approvedSum;
                                        $activeCount = (int) ($barang->active_loans_count ?? 0);
                                    @endphp
                                    <tr class="hover:bg-blue-50 transition duration-150 {{ $loop->even ? 'bg-blue-50/50' : '' }} animate__animated animate__fadeInUp">
                                        <td class="py-4 px-6 font-semibold text-gray-900">{{ $barang->nama_barang }}</td>
                                        <td class="py-4 px-6 text-gray-700">{{ $barang->jumlah }}</td>
                                        <td class="py-4 px-6 text-center">
                                            @if($approvedSum > 0)
                                                <span class="inline-block bg-yellow-400 text-black font-bold rounded px-2 py-1 text-xs">DIPINJAM ({{ $approvedSum }})</span>
                                            @elseif($pendingSum > 0)
                                                <span class="inline-block bg-blue-500 text-white font-bold rounded px-2 py-1 text-xs">MASIH TERSEDIA</span>
                                            @else
                                                <span class="inline-block bg-green-600 text-white font-bold rounded px-2 py-1 text-xs">TIDAK DIPINJAM</span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-6 text-center">
                                            <div class="flex items-center justify-center space-x-2">
                                                <button class="bg-blue-600 text-white px-3 py-1 rounded-lg text-sm transition duration-200 shadow-md font-bold transform hover:scale-110 btn-detail-barang"
                                                    data-nama="{{ $barang->nama_barang }}"
                                                    data-deskripsi="{{ $barang->deskripsi }}"
                                                    data-jumlah="{{ $barang->jumlah }}"
                                                    data-peminjaman-aktif="{{ $activeCount }}"
                                                    data-total-dipinjam="{{ $totalDipinjam }}">
                                                    Detail
                                                </button>
                                                <form method="POST" action="{{ route('koor.barang.destroy', $barang->id) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus barang ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded-lg text-sm hover:bg-red-700 transition duration-200 shadow-md font-bold transform hover:scale-110"
                                                        @if($activeCount > 0)
                                                            disabled title="Barang tidak dapat dihapus karena sedang dipinjam"
                                                        @endif>
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-6">
                            {{ $barangs->links() }}
                        </div>
                        @else
                        <div class="text-center py-12 animate__animated animate__fadeIn animate__delay-1s">
                            <div class="text-gray-400 text-7xl mb-4">📦</div>
                            <p class="text-gray-500 text-lg font-semibold">Belum ada barang.</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-barang-bg" id="modalBarangBg">
    <div class="modal-barang">
        <button class="close-btn" onclick="closeModalBarang()">&times;</button>
        <h3 id="modalBarangNama"></h3>
        <div class="modal-label">Deskripsi:</div>
        <div id="modalBarangDeskripsi" class="modal-content"></div>
        <div class="modal-info"><b>Jumlah Tersedia:</b> <span id="modalBarangJumlah"></span></div>
        <div class="modal-info"><b>Jumlah Dipinjam:</b> <span id="modalBarangTotalDipinjam"></span></div>
        <div class="modal-info"><b>Peminjam:</b> <span id="modalBarangPeminjamanAktif"></span></div>
    </div>
</div>
<script>
function closeModalBarang() {
    document.getElementById('modalBarangBg').classList.remove('active');
}
document.querySelectorAll('.btn-detail-barang').forEach(function(btn) {
    btn.onclick = function() {
        var jumlahTotal = parseInt(btn.getAttribute('data-jumlah'));
        var totalDipinjam = parseInt(btn.getAttribute('data-total-dipinjam'));
        var jumlahTersedia = jumlahTotal - totalDipinjam;
        
        document.getElementById('modalBarangNama').textContent = btn.getAttribute('data-nama');
        document.getElementById('modalBarangDeskripsi').textContent = btn.getAttribute('data-deskripsi');
        document.getElementById('modalBarangJumlah').textContent = Math.max(jumlahTersedia, 0);
        document.getElementById('modalBarangTotalDipinjam').textContent = btn.getAttribute('data-total-dipinjam');

        document.getElementById('modalBarangPeminjamanAktif').textContent = btn.getAttribute('data-peminjaman-aktif');
        document.getElementById('modalBarangBg').classList.add('active');
    };
});
document.getElementById('modalBarangBg').onclick = function(e) {
    if (e.target === this) closeModalBarang();
};
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModalBarang();
});

setTimeout(function() {
    var notifications = document.querySelectorAll('[style*="position: fixed"]');
    notifications.forEach(function(notification) {
        notification.style.display = 'none';
    });
}, 3000);
</script>
@endsection 
