<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Penugasan guru pengampu: tiap course tipe 'mapel' = 1 mapel di 1 kelas yang
 * diampu 1 guru. Halaman ini yang bikin/ganti/hapus penugasan itu.
 */
class AdminPengampuController extends Controller
{
    private function mapelGuru(int $guruId, ?int $ignoreCourseId = null): ?Mapel
    {
        $query = Course::tipeMapel()
            ->where('instructor_id', $guruId)
            ->whereNotNull('mapel_id');

        if ($ignoreCourseId) {
            $query->where('id', '!=', $ignoreCourseId);
        }

        $mapelId = $query->value('mapel_id');

        return $mapelId ? Mapel::find($mapelId) : null;
    }

    private function validateGuruUntukMapel(int $guruId, int $mapelId, ?int $ignoreCourseId = null): ?string
    {
        $mapelGuru = $this->mapelGuru($guruId, $ignoreCourseId);

        if ($mapelGuru && $mapelGuru->id !== $mapelId) {
            $mapelBaru = Mapel::find($mapelId);
            $guru = User::find($guruId);

            return ($guru?->name ?? 'Guru ini') . " sudah ditugaskan untuk mapel {$mapelGuru->nama}. "
                . "Satu guru hanya boleh mengampu satu mapel, jadi tidak bisa ditugaskan ke "
                . ($mapelBaru?->nama ?? 'mapel lain') . '.';
        }

        return null;
    }

    public function index(Request $request)
    {
        $kelasId = $request->filled('kelas') ? (int) $request->get('kelas') : null;
        $edit = $request->get('edit') ? Course::tipeMapel()->find($request->get('edit')) : null;
        $guruList = User::where('role', 'guru')->orderBy('name')->get();
        $mapelGuru = Course::tipeMapel()
            ->with('mapel:id,nama')
            ->whereIn('instructor_id', $guruList->pluck('id'))
            ->whereNotNull('mapel_id')
            ->get()
            ->groupBy('instructor_id')
            ->map(fn ($courses) => $courses->first()->mapel);

        $items = Course::tipeMapel()
            ->with(['mapel', 'kelas.jurusan', 'guru:id,name'])
            ->withCount(['materials', 'tugas', 'quizzes'])
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->leftJoin('kelas', 'kelas.id', '=', 'courses.kelas_id')
            ->leftJoin('mapel', 'mapel.id', '=', 'courses.mapel_id')
            ->select('courses.*')
            ->orderBy('kelas.tingkat')
            ->orderBy('kelas.nama')
            ->orderBy('mapel.nama')
            ->get()
            ->values();

        return view('admin.pengampu.index', [
            'items' => $items,
            'edit' => $edit,
            'kelasId' => $kelasId,
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'mapelList' => Mapel::orderBy('nama')->get(),
            'guruList' => $guruList,
            'mapelGuru' => $mapelGuru,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kelas_id' => 'required|exists:kelas,id',
            'mapel_id' => 'required|exists:mapel,id',
            'instructor_id' => 'required|exists:users,id',
        ]);

        $sudahAda = Course::tipeMapel()
            ->where('kelas_id', $data['kelas_id'])
            ->where('mapel_id', $data['mapel_id'])
            ->exists();
        if ($sudahAda) {
            return back()->with('error', 'Mapel itu sudah ada di kelas tersebut — pakai tombol Ganti Guru saja.');
        }

        if ($pesan = $this->validateGuruUntukMapel((int) $data['instructor_id'], (int) $data['mapel_id'])) {
            return back()->withInput()->with('error', $pesan);
        }

        $mapel = Mapel::findOrFail($data['mapel_id']);
        $kelas = Kelas::findOrFail($data['kelas_id']);

        Course::create([
            'tipe' => 'mapel',
            'instructor_id' => $data['instructor_id'],
            'mapel_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'title' => $mapel->nama . ' - ' . $kelas->nama,
            'description' => 'Mata pelajaran ' . $mapel->nama . ' untuk kelas ' . $kelas->nama . '.',
            'category' => $mapel->kelompok,
            'base_price' => 0,
        ]);

        return redirect()->route('admin.pengampu.index', ['kelas' => $kelas->id])
            ->with('sukses', "{$mapel->nama} di {$kelas->nama} ditugaskan.");
    }

    public function gantiGuru(Request $request, $id)
    {
        $data = $request->validate(['instructor_id' => 'required|exists:users,id']);
        $course = Course::tipeMapel()->findOrFail($id);

        if ($pesan = $this->validateGuruUntukMapel((int) $data['instructor_id'], (int) $course->mapel_id, $course->id)) {
            return back()->with('error', $pesan);
        }

        $course->update(['instructor_id' => $data['instructor_id']]);

        return redirect()->route('admin.pengampu.index', ['kelas' => $course->kelas_id])
            ->with('sukses', 'Guru pengampu diganti.');
    }

    public function destroy($id)
    {
        $course = Course::tipeMapel()->withCount(['materials', 'tugas', 'quizzes'])->findOrFail($id);
        $isi = $course->materials_count + $course->tugas_count + $course->quizzes_count;
        if ($isi > 0) {
            return back()->with('error', "Nggak bisa dihapus — {$course->title} masih punya {$course->materials_count} materi, {$course->tugas_count} tugas, {$course->quizzes_count} kuis. Kosongkan dulu lewat akun gurunya.");
        }
        $course->delete();

        return back()->with('sukses', 'Penugasan mapel dihapus.');
    }
}
