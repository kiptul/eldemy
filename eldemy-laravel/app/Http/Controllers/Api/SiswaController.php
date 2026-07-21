<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\PengumpulanTugas;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\Tugas;
use Illuminate\Http\Request;

class SiswaController extends Controller
{
    /**
     * Ringkasan beranda siswa: statistik, tugas yang belum dikumpulkan
     * (urut tenggat terdekat), dan kuis yang belum pernah dikerjakan.
     */
    public function beranda(Request $request)
    {
        $user = $request->user();
        if (!$user->kelas_id) {
            return response()->json(['success' => false, 'message' => 'Kamu belum terdaftar di kelas manapun.'], 404);
        }

        $courseIds = Course::tipeMapel()->where('kelas_id', $user->kelas_id)->pluck('id');
        $now = now();

        $tugasDikumpul = PengumpulanTugas::where('siswa_id', $user->id)->pluck('tugas_id');
        $tugasQuery = Tugas::with('course.mapel')
            ->whereIn('course_id', $courseIds)
            ->whereNotIn('id', $tugasDikumpul)
            ->where(fn ($q) => $q->whereNull('tutup_pengumpulan')->orWhere('tutup_pengumpulan', '>=', $now));
        $tugasBelum = (clone $tugasQuery)->count();
        $tugas = $tugasQuery
            ->orderByRaw('COALESCE(tenggat, tutup_pengumpulan) IS NULL, COALESCE(tenggat, tutup_pengumpulan) ASC')
            ->take(5)->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'judul' => $t->judul,
                'mapel' => $t->course?->mapel?->nama ?? $t->course?->title,
                'deadline' => $t->tenggat ?? $t->tutup_pengumpulan,
                'belum_dibuka' => (bool) ($t->buka_pengumpulan && $now->lt($t->buka_pengumpulan)),
                'buka_pengumpulan' => $t->buka_pengumpulan,
            ]);

        $kuisDikerjakan = QuizAnswer::where('user_id', $user->id)->distinct()->pluck('quiz_id');
        $kuisQuery = Quiz::with('course.mapel')
            ->whereIn('course_id', $courseIds)
            ->whereNotIn('id', $kuisDikerjakan);
        $kuisBelum = (clone $kuisQuery)->count();
        $kuis = $kuisQuery->latest()->take(5)->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'title' => $k->title,
                'mapel' => $k->course?->mapel?->nama ?? $k->course?->title,
                'total_questions' => count($k->questions ?? []),
                'duration' => $k->duration ?? 0,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'jumlah_mapel' => $courseIds->count(),
                'tugas_belum' => $tugasBelum,
                'kuis_belum' => $kuisBelum,
                'tugas' => $tugas,
                'kuis' => $kuis,
            ],
        ]);
    }

    public function mapelSaya(Request $request)
    {
        $user = $request->user();
        if (!$user->kelas_id) {
            return response()->json(['success' => false, 'message' => 'Kamu belum terdaftar di kelas manapun.'], 404);
        }
        $mapel = Course::with(['mapel', 'guru:id,name'])
            ->tipeMapel()
            ->where('kelas_id', $user->kelas_id)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'nama' => $c->mapel?->nama ?? $c->title,
                'kelompok' => $c->mapel?->kelompok,
                'guru' => $c->guru?->name,
            ]);
        return response()->json(['success' => true, 'kelas' => $user->kelas?->nama, 'data' => $mapel]);
    }

    public function detailMapel(Request $request, $id)
    {
        $user = $request->user();
        $course = Course::with(['mapel', 'kelas', 'guru:id,name', 'materials', 'quizzes', 'tugas'])
            ->tipeMapel()->where('id', $id)->where('kelas_id', $user->kelas_id)->first();
        if (!$course) {
            return response()->json(['success' => false, 'message' => 'Mapel tidak ditemukan.'], 404);
        }
        return response()->json(['success' => true, 'data' => $course]);
    }

    public function detailTugas(Request $request, $id)
    {
        $user = $request->user();
        $tugas = Tugas::with('course:id,title,kelas_id,mapel_id')->find($id);
        if (!$tugas || $tugas->course->kelas_id !== $user->kelas_id) {
            return response()->json(['success' => false, 'message' => 'Tugas tidak ditemukan.'], 404);
        }
        $pengumpulan = PengumpulanTugas::where('tugas_id', $id)->where('siswa_id', $user->id)->first();
        return response()->json(['success' => true, 'data' => $tugas, 'pengumpulan' => $pengumpulan]);
    }

    public function kumpulTugas(Request $request, $tugasId)
    {
        $request->validate([
            'konten_teks' => 'nullable|string',
            'link' => 'nullable|url',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);
        $user = $request->user();
        $tugas = Tugas::with('course')->findOrFail($tugasId);
        if ($tugas->course->kelas_id !== $user->kelas_id) {
            return response()->json(['success' => false, 'message' => 'Tugas ini bukan untuk kelasmu.'], 403);
        }

        $now = now();
        if ($tugas->buka_pengumpulan && $now->lt($tugas->buka_pengumpulan)) {
            return response()->json(['success' => false, 'message' => 'Pengumpulan belum dibuka.'], 403);
        }
        if ($tugas->tutup_pengumpulan && $now->gt($tugas->tutup_pengumpulan)) {
            return response()->json(['success' => false, 'message' => 'Waktu pengumpulan sudah ditutup.'], 403);
        }

        if ($tugas->tipe === 'File' && !$request->hasFile('file')) {
            return response()->json(['success' => false, 'message' => 'Tugas ini harus dikumpulkan sebagai file.'], 422);
        }
        if ($tugas->tipe === 'Teks' && !$request->filled('konten_teks')) {
            return response()->json(['success' => false, 'message' => 'Tugas ini harus dikumpulkan sebagai jawaban teks.'], 422);
        }
        if ($tugas->tipe === 'Link' && !$request->filled('link')) {
            return response()->json(['success' => false, 'message' => 'Tugas ini harus dikumpulkan sebagai link.'], 422);
        }
        if ($tugas->tipe === 'Bebas' && !$request->hasFile('file') && !$request->filled('konten_teks') && !$request->filled('link')) {
            return response()->json(['success' => false, 'message' => 'Isi minimal satu bentuk pengumpulan.'], 422);
        }

        $data = [
            'konten_teks' => $request->konten_teks,
            'link' => $request->link,
            'status' => ($tugas->tenggat && $now->greaterThan($tugas->tenggat)) ? 'Terlambat' : 'Dikumpulkan',
            'submitted_at' => $now,
        ];
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time() . '_' . $user->nis . '.' . $file->getClientOriginalExtension();
            $dir = public_path('uploads/tugas');
            if (!file_exists($dir)) { mkdir($dir, 0755, true); }
            $file->move($dir, $filename);
            $data['file_path'] = 'uploads/tugas/' . $filename;
        }
        $pengumpulan = PengumpulanTugas::updateOrCreate(
            ['tugas_id' => $tugas->id, 'siswa_id' => $user->id], $data
        );
        return response()->json(['success' => true, 'message' => 'Tugas berhasil dikumpulkan.', 'data' => $pengumpulan]);
    }

    /**
     * Detail 1 kuis (soal tanpa kunci jawaban) + skor terbaik siswa.
     */
    public function detailKuis(Request $request, $id)
    {
        $user = $request->user();
        $quiz = Quiz::with('course:id,kelas_id')->find($id);
        if (!$quiz || $quiz->course->kelas_id !== $user->kelas_id) {
            return response()->json(['success' => false, 'message' => 'Kuis tidak ditemukan.'], 404);
        }
        $soal = collect($quiz->questions)->map(function ($q) {
            unset($q['correct_answer']);
            return $q;
        })->values();
        $bestScore = QuizAnswer::where('quiz_id', $quiz->id)->where('user_id', $user->id)->max('score');
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'duration' => $quiz->duration ?? 0,
                'min_score' => $quiz->min_score ?? 0,
                'total_questions' => count($quiz->questions ?? []),
                'questions' => $soal,
                'best_score' => $bestScore,
            ],
        ]);
    }

    /**
     * Rekap nilai siswa: tugas + kuis.
     */
    public function nilaiSaya(Request $request)
    {
        $user = $request->user();

        $tugas = PengumpulanTugas::with(['tugas.course.mapel'])
            ->where('siswa_id', $user->id)
            ->get()
            ->map(fn ($p) => [
                'judul' => $p->tugas?->judul,
                'mapel' => $p->tugas?->course?->mapel?->nama ?? $p->tugas?->course?->title,
                'nilai' => $p->nilai,
                'status' => $p->status,
            ])->values();

        $kuis = QuizAnswer::with(['quiz.course.mapel'])
            ->where('user_id', $user->id)
            ->get()
            ->groupBy('quiz_id')
            ->map(function ($answers) {
                $q = $answers->first()->quiz;
                return [
                    'judul' => $q?->title,
                    'mapel' => $q?->course?->mapel?->nama ?? $q?->course?->title,
                    'nilai' => $answers->max('score'),
                ];
            })->values();

        return response()->json([
            'success' => true,
            'tugas' => $tugas,
            'kuis' => $kuis,
        ]);
    }
}
