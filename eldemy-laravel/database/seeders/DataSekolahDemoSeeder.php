<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Course;
use App\Models\Kelas;
use App\Models\PengumpulanTugas;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\Tugas;
use App\Models\User;

/**
 * Menghidupkan data demo sekolah:
 * - nama siswa demo jadi nama asli (login NIS lama tetap jalan)
 * - kelas XII IPA 1 diisi 10 siswa bernama
 * - tiap mapel XII IPA 1 punya tugas + kuis, semua siswa punya nilai
 *   (deterministik per siswa, profil kemampuan beda-beda → rapor bervariasi)
 * - tiap kelas dapat wali kelas
 */
class DataSekolahDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->renameSiswaLama();
        $siswaXii = $this->isiSiswaXiiIpa1();
        $this->pasangWaliKelas();
        $this->isiNilaiXiiIpa1($siswaXii);
    }

    private function renameSiswaLama(): void
    {
        $nama = [
            'ipa1' => 'Raka Aditya Pratama',
            'ipa2' => 'Nadia Salsabila',
            'ipa3' => 'Aisyah Putri Ramadhani',
            'ips1' => 'Bima Arya Nugraha',
            'ips2' => 'Sinta Dewi Anggraini',
            'ips3' => 'Farhan Maulana Yusuf',
        ];
        foreach ($nama as $nis => $namaBaru) {
            User::where('nis', $nis)->update(['name' => $namaBaru]);
        }
    }

    /** @return \Illuminate\Support\Collection<User> semua siswa XII IPA 1 */
    private function isiSiswaXiiIpa1()
    {
        $kelas = Kelas::where('nama', 'XII IPA 1')->firstOrFail();

        $siswaBaru = [
            ['nis' => '220301', 'name' => 'Andini Rahmawati',      'tanggal_lahir' => '2007-03-14'],
            ['nis' => '220302', 'name' => 'Dimas Prasetyo Adi',    'tanggal_lahir' => '2007-06-02'],
            ['nis' => '220303', 'name' => 'Gita Ayu Lestari',      'tanggal_lahir' => '2007-09-21'],
            ['nis' => '220304', 'name' => 'Hafiz Ramadhan',        'tanggal_lahir' => '2007-11-08'],
            ['nis' => '220305', 'name' => 'Intan Permata Sari',    'tanggal_lahir' => '2008-01-17'],
            ['nis' => '220306', 'name' => 'Kevin Ardiansyah',      'tanggal_lahir' => '2007-04-25'],
            ['nis' => '220307', 'name' => 'Laras Widya Ningrum',   'tanggal_lahir' => '2007-08-30'],
            ['nis' => '220308', 'name' => 'Reza Fahlevi Akbar',    'tanggal_lahir' => '2007-12-05'],
            ['nis' => '220309', 'name' => 'Zahra Aulia Firdaus',   'tanggal_lahir' => '2008-02-11'],
        ];

        foreach ($siswaBaru as $s) {
            User::firstOrCreate(
                ['nis' => $s['nis']],
                [
                    'name' => $s['name'],
                    'email' => 'siswa' . $s['nis'] . '@eldemy.sch.id',
                    'password' => Hash::make('123456'),
                    'role' => 'siswa',
                    'kelas_id' => $kelas->id,
                    'tanggal_lahir' => $s['tanggal_lahir'],
                    'must_change_password' => false,
                ]
            );
        }

        return User::where('role', 'siswa')->where('kelas_id', $kelas->id)->get();
    }

    private function pasangWaliKelas(): void
    {
        $guru = User::where('role', 'guru')->orderBy('id')->get();
        if ($guru->isEmpty()) {
            return;
        }
        foreach (Kelas::orderBy('id')->get() as $i => $kelas) {
            if (!$kelas->wali_kelas_id) {
                $kelas->update(['wali_kelas_id' => $guru[$i % $guru->count()]->id]);
            }
        }
    }

    private function isiNilaiXiiIpa1($siswaList): void
    {
        $kelas = Kelas::where('nama', 'XII IPA 1')->firstOrFail();
        $mapelCourses = Course::tipeMapel()->where('kelas_id', $kelas->id)->with('mapel')->get();

        foreach ($mapelCourses as $course) {
            $namaMapel = $course->mapel?->nama ?? $course->title;

            // Pastikan tiap mapel punya minimal 2 tugas dinilai
            if ($course->tugas()->count() === 0) {
                foreach ([1, 2] as $n) {
                    Tugas::create([
                        'course_id' => $course->id,
                        'judul' => "Tugas {$n}: " . $this->judulTugas($namaMapel, $n),
                        'deskripsi' => "Kerjakan {$this->judulTugas($namaMapel, $n)} sesuai materi yang sudah dibahas di kelas. Kumpulkan sebelum tenggat, ya.",
                        'tenggat' => now()->subDays(21 - $n * 7),
                        'buka_pengumpulan' => now()->subDays(28 - $n * 7),
                        'tutup_pengumpulan' => now()->subDays(14 - $n * 7),
                    ]);
                }
            }

            // Pastikan tiap mapel punya minimal 1 kuis
            if ($course->quizzes()->count() === 0) {
                Quiz::create([
                    'course_id' => $course->id,
                    'title' => "Kuis {$namaMapel}: Penilaian Harian 1",
                    'duration' => 15,
                    'min_score' => 70,
                    'questions' => $this->soalKuis($namaMapel),
                ]);
            }

            $tugasIds = $course->tugas()->pluck('id');
            $quizIds = $course->quizzes()->pluck('id');

            foreach ($siswaList as $siswa) {
                // Profil kemampuan deterministik per siswa+mapel → nilai variatif tapi konsisten
                $dasar = 66 + (crc32($siswa->nis . $namaMapel) % 28); // 66..93

                foreach ($tugasIds as $i => $tugasId) {
                    $nilai = min(100, max(60, $dasar + ((crc32($siswa->nis . $tugasId) % 11) - 5)));
                    PengumpulanTugas::firstOrCreate(
                        ['tugas_id' => $tugasId, 'siswa_id' => $siswa->id],
                        [
                            'konten_teks' => 'Jawaban tugas terlampir. Saya kerjakan sesuai langkah yang diajarkan di kelas.',
                            'nilai' => $nilai,
                            'feedback' => $nilai >= 85 ? 'Bagus sekali, pertahankan!' : ($nilai >= 75 ? 'Sudah baik, perhatikan ketelitian.' : 'Pelajari kembali materinya, ya.'),
                            'status' => 'Dinilai',
                            'submitted_at' => now()->subDays(10 + ($i * 3)),
                        ]
                    );
                }

                foreach ($quizIds as $quizId) {
                    $skor = min(100, max(55, $dasar + ((crc32($siswa->nis . 'kuis' . $quizId) % 15) - 7)));
                    QuizAnswer::firstOrCreate(
                        ['quiz_id' => $quizId, 'user_id' => $siswa->id],
                        ['score' => $skor, 'answers_data' => null]
                    );
                }
            }
        }
    }

    private function judulTugas(string $mapel, int $n): string
    {
        $peta = [
            'Matematika Wajib' => ['Latihan Soal Limit Fungsi', 'Latihan Turunan Fungsi Aljabar'],
            'Matematika Minat' => ['Latihan Polinomial', 'Latihan Lingkaran Analitik'],
            'Bahasa Indonesia' => ['Analisis Teks Editorial', 'Menulis Artikel Opini'],
            'Bahasa Inggris' => ['Reading: Analytical Exposition', 'Writing: Application Letter'],
            'Fisika' => ['Laporan Praktikum Listrik Statis', 'Soal Medan Magnet'],
            'Kimia' => ['Soal Sifat Koligatif Larutan', 'Laporan Praktikum Elektrolisis'],
            'Biologi' => ['Rangkuman Pertumbuhan & Perkembangan', 'Soal Metabolisme Sel'],
            'Informatika' => ['Praktik Algoritma Sorting', 'Proyek Mini Basis Data'],
            'Pendidikan Agama' => ['Rangkuman Bab Toleransi', 'Refleksi Nilai Kejujuran'],
        ];

        return $peta[$mapel][$n - 1] ?? "Latihan Bab {$n} {$mapel}";
    }

    private function soalKuis(string $mapel): array
    {
        return [
            [
                'question' => "Materi {$mapel} pada penilaian harian ini mencakup bab yang sudah dipelajari. Pernyataan yang paling tepat mengenai konsep dasarnya adalah...",
                'options' => ['Konsep dasar saling berkaitan dan menjadi fondasi bab berikutnya', 'Konsep dasar boleh dilewati', 'Semua rumus cukup dihafal tanpa dipahami', 'Latihan soal tidak diperlukan'],
                'correct_answer' => 'A',
            ],
            [
                'question' => "Cara belajar {$mapel} yang paling efektif menurut materi yang diajarkan adalah...",
                'options' => ['Belajar semalam sebelum ujian', 'Latihan rutin dan memahami konsep secara bertahap', 'Menyalin jawaban teman', 'Membaca sekilas tanpa mencatat'],
                'correct_answer' => 'B',
            ],
            [
                'question' => "Jika menemukan soal {$mapel} yang sulit, langkah pertama yang sebaiknya dilakukan adalah...",
                'options' => ['Langsung menyerah', 'Menebak jawaban', 'Mengidentifikasi apa yang diketahui dan ditanyakan', 'Menunggu pembahasan tanpa mencoba'],
                'correct_answer' => 'C',
            ],
        ];
    }
}
