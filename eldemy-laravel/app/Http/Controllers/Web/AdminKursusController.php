<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

/**
 * Oversight kursus marketplace (tipe 'kursus'): admin bisa memantau katalog,
 * lihat performa penjualan, dan menghapus kursus sampah tanpa pembeli.
 */
class AdminKursusController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');
        $harga = $request->get('harga'); // gratis | berbayar

        $items = Course::kursus()
            ->with('instructor:id,name,email')
            ->withCount(['materials', 'purchases as pembeli_count' => fn ($x) => $x->paid()])
            ->when($q, fn ($x) => $x->where(fn ($w) => $w->where('title', 'like', "%$q%")
                ->orWhereHas('instructor', fn ($i) => $i->where('name', 'like', "%$q%"))))
            ->when($harga === 'gratis', fn ($x) => $x->where(fn ($w) => $w->whereNull('base_price')->orWhere('base_price', 0)))
            ->when($harga === 'berbayar', fn ($x) => $x->where('base_price', '>', 0))
            ->orderByDesc('pembeli_count')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $ringkas = [
            'total' => Course::kursus()->count(),
            'berbayar' => Course::kursus()->where('base_price', '>', 0)->count(),
            'pembelian' => \App\Models\Purchase::paid()->count(),
        ];

        return view('admin.kursus.index', compact('items', 'q', 'harga', 'ringkas'));
    }

    public function destroy($id)
    {
        $course = Course::kursus()->withCount('purchases')->findOrFail($id);
        if ($course->purchases_count > 0) {
            return back()->with('error', "Nggak bisa dihapus — \"{$course->title}\" punya {$course->purchases_count} transaksi pembelian. Riwayat pembeli harus tetap utuh.");
        }
        $course->materials()->delete();
        $course->quizzes()->delete();
        $course->delete();

        return back()->with('sukses', 'Kursus dihapus dari katalog.');
    }
}
