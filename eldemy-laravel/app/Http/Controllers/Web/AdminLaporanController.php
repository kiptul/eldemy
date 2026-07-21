<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Services\RaporService;

/**
 * Laporan kepala sekolah: rekap ketuntasan nilai per kelas (pakai rumus rapor
 * yang sama dengan RaporService), plus drill-down daftar siswa per kelas.
 */
class AdminLaporanController extends Controller
{
    public function index(RaporService $rapor)
    {
        $kelasList = Kelas::with('jurusan')->withCount('siswa')
            ->orderBy('tingkat')->orderBy('nama')->get();

        $baris = $kelasList->map(function (Kelas $kelas) use ($rapor) {
            $nilaiSiswa = $kelas->siswa()->get()->map(fn ($s) => $rapor->hitung($s));
            $dinilai = $nilaiSiswa->whereNotNull('rata_rata');

            return (object) [
                'kelas' => $kelas,
                'jumlah_siswa' => $kelas->siswa_count,
                'jumlah_dinilai' => $dinilai->count(),
                'rata_rata' => $dinilai->count() ? round($dinilai->avg('rata_rata'), 1) : null,
                'persen_tuntas' => $dinilai->count()
                    ? round($dinilai->avg(fn ($n) => $n['jumlah_mapel'] ? $n['jumlah_tuntas'] / $n['jumlah_mapel'] * 100 : 0))
                    : null,
            ];
        });

        return view('admin.laporan.index', compact('baris'));
    }

    public function kelas($id, RaporService $rapor)
    {
        $kelas = Kelas::with(['jurusan', 'waliKelas'])->findOrFail($id);

        $siswa = $kelas->siswa()->orderBy('name')->get()->map(function ($s) use ($rapor) {
            $n = $rapor->hitung($s);

            return (object) [
                'siswa' => $s,
                'rata_rata' => $n['rata_rata'],
                'jumlah_tuntas' => $n['jumlah_tuntas'],
                'jumlah_mapel' => $n['jumlah_mapel'],
                'jumlah_dinilai' => $n['baris']->whereNotNull('nilai')->count(),
            ];
        });

        // Rata-rata per mapel di kelas ini (dari baris rapor semua siswa)
        $perMapel = collect();
        foreach ($kelas->siswa()->get() as $s) {
            foreach ($rapor->hitung($s)['baris'] as $b) {
                if ($b->nilai !== null) {
                    $perMapel->push($b);
                }
            }
        }
        $rekapMapel = $perMapel->groupBy('mapel')->map(fn ($g, $nama) => (object) [
            'mapel' => $nama,
            'guru' => $g->first()->guru,
            'kkm' => $g->first()->kkm,
            'rata' => round($g->avg('nilai'), 1),
            'tuntas' => $g->where('tuntas', true)->count(),
            'dinilai' => $g->count(),
        ])->sortBy('mapel')->values();

        return view('admin.laporan.kelas', compact('kelas', 'siswa', 'rekapMapel'));
    }
}
