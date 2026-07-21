<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\PengumpulanTugas;
use App\Models\QuizAnswer;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GuruController extends Controller
{
    /** Mapel yang diampu guru yang sedang login. */
    private function mapelSaya()
    {
        return Course::tipeMapel()
            ->milikPengelola()
            ->with(['mapel', 'kelas'])
            ->withCount(['materials', 'tugas', 'quizzes'])
            ->orderBy('kelas_id')
            ->orderBy('mapel_id')
            ->get();
    }

    /** Pastikan mapel milik guru ini; 404 kalau bukan. */
    private function cekMilik($courseId): Course
    {
        return Course::tipeMapel()
            ->milikPengelola()
            ->with(['mapel', 'kelas'])
            ->findOrFail($courseId);
    }

    public function dashboard()
    {
        $mapel = $this->mapelSaya();
        $courseIds = $mapel->pluck('id');
        $tugasIds = Tugas::whereIn('course_id', $courseIds)->pluck('id', 'course_id');

        // Jumlah pengumpulan yang belum dinilai, per course
        $belumDinilai = PengumpulanTugas::whereIn('tugas_id', Tugas::whereIn('course_id', $courseIds)->pluck('id'))
            ->whereNull('nilai')
            ->join('tugas', 'tugas.id', '=', 'pengumpulan_tugas.tugas_id')
            ->select('tugas.course_id', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('tugas.course_id')
            ->pluck('jumlah', 'course_id');

        return view('guru.dashboard', compact('mapel', 'belumDinilai'));
    }

    // ===== Tugas =====

    public function tugasIndex($courseId)
    {
        $course = $this->cekMilik($courseId);
        $tugas = $course->tugas()->withCount('pengumpulan')->orderByDesc('created_at')->get();
        return view('guru.tugas.index', compact('course', 'tugas'));
    }

    public function tugasCreate($courseId)
    {
        $course = $this->cekMilik($courseId);
        return view('guru.tugas.form', ['course' => $course, 'tugas' => null]);
    }

    public function tugasStore(Request $request, $courseId)
    {
        $course = $this->cekMilik($courseId);
        $data = $this->validateTugas($request);
        $course->tugas()->create($data);
        return redirect()->route('guru.tugas.index', $course->id)->with('sukses', 'Tugas berhasil dibuat.');
    }

    public function tugasEdit($courseId, $tugasId)
    {
        $course = $this->cekMilik($courseId);
        $tugas = $course->tugas()->findOrFail($tugasId);
        return view('guru.tugas.form', compact('course', 'tugas'));
    }

    public function tugasUpdate(Request $request, $courseId, $tugasId)
    {
        $course = $this->cekMilik($courseId);
        $tugas = $course->tugas()->findOrFail($tugasId);
        $tugas->update($this->validateTugas($request));
        return redirect()->route('guru.tugas.index', $course->id)->with('sukses', 'Tugas berhasil diperbarui.');
    }

    public function tugasDestroy($courseId, $tugasId)
    {
        $course = $this->cekMilik($courseId);
        $course->tugas()->findOrFail($tugasId)->delete();
        return redirect()->route('guru.tugas.index', $course->id)->with('sukses', 'Tugas dihapus.');
    }

    private function validateTugas(Request $request): array
    {
        return $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'tipe' => 'required|in:File,Teks,Link,Bebas',
            'tenggat' => 'nullable|date',
            'buka_pengumpulan' => 'nullable|date',
            'tutup_pengumpulan' => 'nullable|date|after_or_equal:buka_pengumpulan',
        ]);
    }

    // ===== Koreksi & Nilai =====

    public function pengumpulan($courseId, $tugasId)
    {
        $course = $this->cekMilik($courseId);
        $tugas = $course->tugas()->findOrFail($tugasId);
        $pengumpulan = PengumpulanTugas::with('siswa:id,name,nis')
            ->where('tugas_id', $tugas->id)
            ->orderBy('submitted_at')
            ->get();
        // Siswa sekelas yang BELUM mengumpulkan
        $sudahIds = $pengumpulan->pluck('siswa_id');
        $belumKumpul = User::where('role', 'siswa')
            ->where('kelas_id', $course->kelas_id)
            ->whereNotIn('id', $sudahIds)
            ->orderBy('name')
            ->get(['id', 'name', 'nis']);
        return view('guru.pengumpulan', compact('course', 'tugas', 'pengumpulan', 'belumKumpul'));
    }

    public function simpanNilai(Request $request, $pengumpulanId)
    {
        $data = $request->validate([
            'nilai' => 'required|integer|min:0|max:100',
            'feedback' => 'nullable|string|max:1000',
        ]);
        $p = PengumpulanTugas::with('tugas.course')->findOrFail($pengumpulanId);
        abort_unless($p->tugas->course->instructor_id === Auth::id() || Auth::user()->role === 'admin', 403);
        $p->update($data);
        return back()->with('sukses', 'Nilai tersimpan.');
    }

    // ===== Rekap Nilai =====

    public function rekap($courseId)
    {
        $course = $this->cekMilik($courseId);
        $siswa = User::where('role', 'siswa')
            ->where('kelas_id', $course->kelas_id)
            ->orderBy('name')
            ->get(['id', 'name', 'nis']);

        $tugasIds = $course->tugas()->pluck('id');
        $quizIds = $course->quizzes()->pluck('id');

        $nilaiTugas = PengumpulanTugas::whereIn('tugas_id', $tugasIds)
            ->whereNotNull('nilai')
            ->get()
            ->groupBy('siswa_id');

        $nilaiKuis = QuizAnswer::whereIn('quiz_id', $quizIds)
            ->select('user_id', 'quiz_id', DB::raw('MAX(score) as best'))
            ->groupBy('user_id', 'quiz_id')
            ->get()
            ->groupBy('user_id');

        $rekap = $siswa->map(function ($s) use ($nilaiTugas, $nilaiKuis, $tugasIds) {
            $t = $nilaiTugas->get($s->id, collect());
            $k = $nilaiKuis->get($s->id, collect());
            return (object) [
                'siswa' => $s,
                'tugas_dinilai' => $t->count(),
                'total_tugas' => $tugasIds->count(),
                'rata_tugas' => $t->count() ? round($t->avg('nilai'), 1) : null,
                'rata_kuis' => $k->count() ? round($k->avg('best'), 1) : null,
            ];
        });

        return view('guru.rekap', compact('course', 'rekap'));
    }
}
