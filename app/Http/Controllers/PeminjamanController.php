<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Peminjaman;
use App\Models\Barang;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PeminjamanController extends Controller
{

    public function create()
    {
        $barangs = Barang::all();
        return view('general.peminjaman_create', compact('barangs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'barang_id' => 'required|exists:barangs,id',
            'tanggal_pinjam' => 'required|date',
            'tanggal_kembali' => 'required|date|after_or_equal:tanggal_pinjam',
            'alasan' => 'required|string',
            'jumlah_pinjam' => 'required|integer|min:1',
        ]);
        $barang = Barang::findOrFail($request->barang_id);
        if ($request->jumlah_pinjam > $barang->jumlah) {
            return back()->withErrors(['jumlah_pinjam' => 'Requested quantity exceeds item stock!'])->withInput();
        }

        Peminjaman::create([
            'barang_id' => $request->barang_id,
            'user_id' => Auth::id(),
            'jumlah_pinjam' => $request->jumlah_pinjam,
            'tanggal_pinjam' => $request->tanggal_pinjam,
            'deadline' => $request->tanggal_kembali,
            'alasan' => $request->alasan,
            'status' => 'pending',
        ]);
        return redirect()->route('dashboard')->with('success', 'Lending request submitted successfully!');
    }

    public function index()
    {
        $peminjamans = Peminjaman::with(['user', 'barang'])
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('koor.peminjaman.index', compact('peminjamans'));
    }

    public function show($id)
    {
        $peminjaman = Peminjaman::with(['user', 'barang'])->findOrFail($id);
        return view('koor.peminjaman.show', compact('peminjaman'));
    }

    public function approve($id)
    {
        $peminjaman = Peminjaman::findOrFail($id);
        $barang = $peminjaman->barang;

        if ($peminjaman->status !== 'pending') {
            return back()->with('error', 'Lending status is not valid for approval.');
        }

        if ($peminjaman->jumlah_pinjam > $barang->jumlah) {
            return back()->with('error', 'Item stock is insufficient for approval.');
        }

        $barang->jumlah -= $peminjaman->jumlah_pinjam;
        $barang->save();

        $peminjaman->status = 'approved';
        $peminjaman->save();

        return redirect()->route('koor.peminjaman.index')->with('success', 'Lending approved successfully!');
    }

    public function reject($id)
    {
        $peminjaman = Peminjaman::findOrFail($id);

        if ($peminjaman->status !== 'pending') {
            return back()->with('error', 'Lending status is not valid for rejection.');
        }

        $peminjaman->status = 'rejected';
        $peminjaman->save();

        return redirect()->route('koor.peminjaman.index')->with('success', 'Lending rejected successfully!');
    }

    public function setDeadline(Request $request, $id)
    {
        $request->validate([
            'deadline' => 'required|date|after_or_equal:tanggal_pinjam',
        ]);
        $peminjaman = Peminjaman::findOrFail($id);
        $barang = $peminjaman->barang;

        if ($peminjaman->status === 'pending' && $peminjaman->jumlah_pinjam <= $barang->jumlah) {
            $barang->jumlah -= $peminjaman->jumlah_pinjam;
            $barang->save();
        }
        $peminjaman->deadline = $request->deadline;
        $peminjaman->status = 'approved';
        $peminjaman->save();
        return redirect()->route('koor.peminjaman.show', $id)->with('success', 'Deadline set successfully!');
    }

    public function notifikasiTelat()
    {
        $today = now()->toDateString();

        $telat = Peminjaman::where('deadline', '<', $today)
            ->where('status', '!=', 'returned')
            ->with(['user', 'barang'])
            ->orderByDesc('deadline')
            ->paginate(10)
            ->withQueryString();

        return view('koor.peminjaman.delayed', compact('telat'));
    }

    public function listICT()
    {
        $peminjamans = Peminjaman::with(['user', 'barang'])
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('ict.peminjaman_list', compact('peminjamans'));
    }

    public function history()
    {
        $peminjamans = Peminjaman::where('user_id', Auth::id())
            ->with(['barang'])
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('general.peminjaman_history', compact('peminjamans'));
    }

    public function return(Request $request, $id)
    {
        $peminjaman = Peminjaman::findOrFail($id);
        if ($peminjaman->status === 'returned') {
            return back()->with('info', 'Item was already returned.');
        }
        $barang = $peminjaman->barang;
        $barang->jumlah += $peminjaman->jumlah_pinjam;
        $barang->save();
        $peminjaman->status = 'returned';
        $peminjaman->save();
        return redirect()->route('dashboard')->with('success', 'Item returned successfully!');
    }

    public function downloadPDF($id)
    {
        $peminjaman = Peminjaman::with(['user', 'barang'])->findOrFail($id);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('koor.peminjaman.pdf', compact('peminjaman'));

        return $pdf->download('peminjaman-' . $peminjaman->id . '.pdf');
    }

    public function destroy($id)
    {
        $peminjaman = Peminjaman::findOrFail($id);
        if ($peminjaman->status !== 'returned' && $peminjaman->status !== 'rejected') {
            return back()->with('error', 'Only lendings that have been returned or rejected can be deleted.');
        }
        $peminjaman->delete();
        return back()->with('success', 'Lending history deleted successfully.');
    }
}
