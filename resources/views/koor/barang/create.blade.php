@extends('layouts.dashboard')

@section('title', 'Tambah Barang')

@section('content')
<section class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-3xl border border-slate-200 bg-white/95 shadow-xl backdrop-blur">
        <div class="border-b border-slate-100 px-6 py-5 md:px-10">
            <h1 class="text-2xl font-semibold text-slate-900">Tambah Barang</h1>
        </div>

        <div class="px-6 py-6 md:px-10">
            @if ($errors->any())
                <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <p class="font-semibold">Periksa kembali data berikut:</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('koor.barang.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="nama_barang" class="text-sm font-semibold text-slate-700">Nama Barang</label>
                    <input
                        id="nama_barang"
                        type="text"
                        name="nama_barang"
                        value="{{ old('nama_barang') }}"
                        class="mt-2 block w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-900 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                        required
                        autofocus
                    >
                </div>

                <div>
                    <label for="deskripsi" class="text-sm font-semibold text-slate-700">Deskripsi</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="3"
                        class="mt-2 block w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-900 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                    >{{ old('deskripsi') }}</textarea>
                </div>

                <div>
                    <label for="jumlah" class="text-sm font-semibold text-slate-700">Jumlah</label>
                    <input
                        id="jumlah"
                        type="number"
                        name="jumlah"
                        min="1"
                        value="{{ old('jumlah') }}"
                        class="mt-2 block w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-900 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                        required
                    >
                </div>

                <div class="flex flex-col items-stretch gap-3 border-t border-slate-100 pt-6 md:flex-row md:justify-end">
                    <a
                        href="{{ route('koor.barang.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:text-slate-800"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300"
                    >
                        Simpan Barang
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
