<?php

namespace App\Services;

use App\Models\Course;
use App\Models\PengumpulanTugas;
use App\Models\QuizAnswer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung nilai rapor siswa dari nilai tugas & kuis.
 * Nilai akhir mapel = 60% rata-rata tugas + 40% rata-rata kuis
 * (kalau salah satu komponen kosong, pakai komponen yang ada).
 */
class RaporService
{
    public const BOBOT_TUGAS = 0.6;
    public const BOBOT_KUIS = 0.4;

    /**
     * @return array{baris: \Illuminate\Support\Collection, rata_rata: ?float, jumlah_tuntas: int, jumlah_mapel: int}
     */
    public function hitung(User $siswa): array
    {
        $mapelCourses = Course::tipeMapel()
            ->where('kelas_id', $siswa->kelas_id)
            ->with(['mapel', 'guru:id,name'])
            ->get()
            ->sortBy(fn ($c) => $c->mapel?->nama ?? $c->title)
            ->values();

        $baris = $mapelCourses->map(function (Course $course) use ($siswa) {
            $rataTugas = PengumpulanTugas::whereIn('tugas_id', $course->tugas()->pluck('id'))
                ->where('siswa_id', $siswa->id)
                ->whereNotNull('nilai')
                ->avg('nilai');

            $rataKuis = QuizAnswer::whereIn('quiz_id', $course->quizzes()->pluck('id'))
                ->where('user_id', $siswa->id)
                ->select('quiz_id', DB::raw('MAX(score) as best'))
                ->groupBy('quiz_id')
                ->pluck('best')
                ->avg();

            $akhir = $this->nilaiAkhir($rataTugas, $rataKuis);
            $kkm = $course->mapel?->kkm ?? 75;

            return (object) [
                'mapel' => $course->mapel?->nama ?? $course->title,
                'kelompok' => $course->mapel?->kelompok ?? 'Umum',
                'guru' => $course->guru?->name ?? '-',
                'kkm' => $kkm,
                'rata_tugas' => $rataTugas !== null ? round($rataTugas, 1) : null,
                'rata_kuis' => $rataKuis !== null ? round($rataKuis, 1) : null,
                'nilai' => $akhir,
                'predikat' => $this->predikat($akhir, $kkm),
                'tuntas' => $akhir !== null && $akhir >= $kkm,
            ];
        });

        $dinilai = $baris->whereNotNull('nilai');

        return [
            'baris' => $baris,
            'rata_rata' => $dinilai->count() ? round($dinilai->avg('nilai'), 1) : null,
            'jumlah_tuntas' => $dinilai->where('tuntas', true)->count(),
            'jumlah_mapel' => $baris->count(),
        ];
    }

    private function nilaiAkhir(?float $tugas, ?float $kuis): ?int
    {
        if ($tugas === null && $kuis === null) {
            return null;
        }
        if ($tugas === null) {
            return (int) round($kuis);
        }
        if ($kuis === null) {
            return (int) round($tugas);
        }

        return (int) round(self::BOBOT_TUGAS * $tugas + self::BOBOT_KUIS * $kuis);
    }

    private function predikat(?int $nilai, int $kkm): string
    {
        if ($nilai === null) {
            return '-';
        }
        if ($nilai >= 90) {
            return 'A';
        }
        if ($nilai >= 80) {
            return 'B';
        }
        if ($nilai >= $kkm) {
            return 'C';
        }

        return 'D';
    }
}
