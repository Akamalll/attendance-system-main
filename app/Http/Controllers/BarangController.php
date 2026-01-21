<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Barang;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BarangController extends Controller
{
    public function index()
    {
        $barangs = Barang::query()
            ->withSum(['peminjamans as pending_borrowed_sum' => function ($query) {
                $query->where('status', 'pending');
            }], 'jumlah_pinjam')
            ->withSum(['peminjamans as approved_borrowed_sum' => function ($query) {
                $query->where('status', 'approved');
            }], 'jumlah_pinjam')
            ->withCount(['peminjamans as active_loans_count' => function ($query) {
                $query->whereIn('status', ['pending', 'approved']);
            }])
            ->orderBy('nama_barang')
            ->paginate(10)
            ->withQueryString();

        return view('koor.barang.index', compact('barangs'));
    }

    public function create()
    {
        return view('koor.barang.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'jumlah' => 'required|integer|min:1',
        ]);
        Barang::create([
            'nama_barang' => $request->nama_barang,
            'deskripsi' => $request->deskripsi,
            'jumlah' => $request->jumlah,
            'user_id' => Auth::id(),
        ]);
        return redirect()->route('koor.barang.index')->with('success', 'Item added successfully!');
    }

    public function destroy($id)
    {
        $barang = Barang::findOrFail($id);
        
        $peminjamanAktif = $barang->peminjamans()->whereIn('status', ['pending', 'approved'])->exists();
        
        if ($peminjamanAktif) {
            $jumlahPeminjaman = $barang->peminjamans()->whereIn('status', ['pending', 'approved'])->count();
            return redirect()->route('koor.barang.index')->with('error', "Item cannot be deleted because it is currently borrowed by {$jumlahPeminjaman} borrowers!");
        }
        
        $barang->delete();
        return redirect()->route('koor.barang.index')->with('success', 'Item deleted successfully!');
    }

    public function inventoryICT()
    {
        if (Str::lower(User::canonicalRole(Auth::user()->role)) !== User::ROLE_USER) {
            abort(403);
        }

        $barangs = Barang::query()
            ->withSum(['peminjamans as pending_borrowed_sum' => function ($query) {
                $query->where('status', 'pending');
            }], 'jumlah_pinjam')
            ->withSum(['peminjamans as approved_borrowed_sum' => function ($query) {
                $query->where('status', 'approved');
            }], 'jumlah_pinjam')
            ->withCount(['peminjamans as active_loans_count' => function ($query) {
                $query->whereIn('status', ['pending', 'approved']);
            }])
            ->orderBy('nama_barang')
            ->paginate(10)
            ->withQueryString();

        return view('ict.inventory', compact('barangs'));
    }
}
