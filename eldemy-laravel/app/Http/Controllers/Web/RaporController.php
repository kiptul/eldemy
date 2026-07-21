<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\RaporService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class RaporController extends Controller
{
    public function __construct(private RaporService $rapor)
    {
    }

    public function index()
    {
        $daftarKelas = Kelas::with('jurusan')
            ->withCount(['siswa'])
            ->orderBy('nama')
            ->get();

        return view('guru.rapor.index', compact('daftarKelas'));
    }

    public function kelas($kelasId)
    {
        $kelas = Kelas::with('jurusan')->findOrFail($kelasId);
        $siswa = User::where('role', 'siswa')
            ->where('kelas_id', $kelas->id)
            ->orderBy('name')
            ->get(['id', 'name', 'nis']);

        return view('guru.rapor.siswa', compact('kelas', 'siswa'));
    }

    public function cetak($kelasId, $siswaId)
    {
        return view('guru.rapor.cetak', $this->dataRapor($kelasId, $siswaId) + ['pdf' => false]);
    }

    public function pdf($kelasId, $siswaId)
    {
        $data = $this->dataRapor($kelasId, $siswaId);
        $pdf = Pdf::loadView('guru.rapor.cetak', $data + ['pdf' => true])
            ->setPaper('a4');

        $nama = Str::slug($data['siswa']->name);

        return $pdf->download("rapor-{$nama}-{$data['siswa']->nis}.pdf");
    }

    private function dataRapor($kelasId, $siswaId): array
    {
        $kelas = Kelas::with('jurusan')->findOrFail($kelasId);
        $siswa = User::where('role', 'siswa')
            ->where('kelas_id', $kelas->id)
            ->findOrFail($siswaId);

        return [
            'kelas' => $kelas,
            'siswa' => $siswa,
            'tahunAjaran' => TahunAjaran::where('is_active', true)->first(),
            'hasil' => $this->rapor->hitung($siswa),
        ];
    }
}
