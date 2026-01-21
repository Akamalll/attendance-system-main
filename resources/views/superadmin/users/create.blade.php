@extends('layouts.dashboard')

@section('title', 'Tambah User')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-10 lg:px-0">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Tambah User Baru</h1>
        <a href="{{ route('superadmin.users.index') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-red-500 transition hover:text-red-600">
            <span aria-hidden="true">&larr;</span>
            Kembali ke manajemen user
        </a>
    </div>

    <div class="rounded-3xl border border-gray-100 bg-white p-8 shadow-xl">
        <form action="{{ route('superadmin.users.store') }}" method="POST" class="space-y-6">
            @csrf
            <div class="grid gap-6 md:grid-cols-2">
                <div class="md:col-span-1">
                    <label for="name" class="block text-sm font-semibold text-gray-700">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="mt-2 w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-800 focus:border-red-400 focus:outline-none focus:ring-2 focus:ring-red-100" placeholder="Contoh: Sandrina Dwi" />
                    @error('name')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="md:col-span-1">
                    <label for="email" class="block text-sm font-semibold text-gray-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-2 w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-800 focus:border-red-400 focus:outline-none focus:ring-2 focus:ring-red-100" placeholder="nama@perusahaan.com" />
                    @error('email')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="md:col-span-1">
                    <label for="divisi" class="block text-sm font-semibold text-gray-700">Divisi (opsional)</label>
                    <input id="divisi" name="divisi" type="text" value="{{ old('divisi') }}" class="mt-2 w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-800 focus:border-red-400 focus:outline-none focus:ring-2 focus:ring-red-100" placeholder="Contoh: ICT" />
                    @error('divisi')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="md:col-span-1">
                    <label for="role" class="block text-sm font-semibold text-gray-700">Role Pengguna</label>
                    <select id="role" name="role" required class="mt-2 w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-800 focus:border-red-400 focus:outline-none focus:ring-2 focus:ring-red-100">
                        <option value="" disabled {{ old('role') ? '' : 'selected' }}>Pilih role</option>
                        @foreach ($roleOptions as $value => $label)
                            <option value="{{ $value }}" {{ old('role') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-gray-700">Password Awal</label>
                <input id="password" name="password" type="password" required class="mt-2 w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-800 focus:border-red-400 focus:outline-none focus:ring-2 focus:ring-red-100" placeholder="Minimal 8 karakter" />
                <p class="mt-2 text-xs text-gray-500">Password dapat diubah oleh user setelah login pertama.</p>
                @error('password')
                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-4">
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-500 px-4 py-3 text-sm font-semibold text-white shadow-lg transition hover:bg-red-600 focus:outline-none focus:ring-2 focus:ring-red-200">
                    Simpan User Baru
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
