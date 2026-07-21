<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\RaporService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RaporSiswaController extends Controller
{
    public function __construct(private RaporService $rapor)
    {
    }

    /** Ringkasan rapor siswa yang sedang login (untuk halaman Nilai di app). */
    public function show(Request $request)
    {
        $siswa = $request->user();
        if ($siswa->role !== 'siswa' || !$siswa->kelas_id) {
            return response()->json(['success' => false, 'message' => 'Rapor hanya tersedia untuk akun siswa.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->rapor->hitung($siswa),
        ]);
    }

    /** Unduh rapor sebagai PDF. */
    public function pdf(Request $request)
    {
        $siswa = $request->user();
        if ($siswa->role !== 'siswa' || !$siswa->kelas_id) {
            return response()->json(['success' => false, 'message' => 'Rapor hanya tersedia untuk akun siswa.'], 403);
        }

        $pdf = Pdf::loadView('guru.rapor.cetak', [
            'pdf' => true,
            'siswa' => $siswa,
            'kelas' => Kelas::with('jurusan', 'waliKelas')->findOrFail($siswa->kelas_id),
            'tahunAjaran' => TahunAjaran::where('is_active', true)->first(),
            'hasil' => $this->rapor->hitung($siswa),
        ])->setPaper('a4');

        return $pdf->download('rapor-' . Str::slug($siswa->name) . '.pdf');
    }
}
