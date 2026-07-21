<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Course;
use App\Models\CourseMaterial;
use Illuminate\Support\Facades\Hash;

/**
 * Kursus demo marketplace (tipe=kursus) untuk pengembangan lokal:
 * variasi kategori, jenjang, gratis & berbayar.
 */
class KursusDemoSeeder extends Seeder
{
    public function run(): void
    {
        $instrukturA = User::firstOrCreate(
            ['email' => 'instruktur.rina@eldemy.com'],
            ['name' => 'Rina Kartika', 'password' => Hash::make('password123'), 'role' => User::ROLE_INSTRUKTUR]
        );
        $instrukturB = User::firstOrCreate(
            ['email' => 'instruktur.dimas@eldemy.com'],
            ['name' => 'Dimas Anggara', 'password' => Hash::make('password123'), 'role' => User::ROLE_INSTRUKTUR]
        );

        $daftarKursus = [
            [
                'instructor_id' => $instrukturA->id,
                'title' => 'Matematika Asyik: Perkalian & Pembagian Dasar',
                'description' => 'Belajar perkalian dan pembagian lewat cerita dan permainan. Cocok untuk siswa SD kelas 3-4 yang ingin lancar berhitung tanpa takut angka.',
                'category' => 'Matematika',
                'skill_level' => 'SD',
                'thumbnail' => 'https://images.unsplash.com/photo-1596495578065-6e0763fa1178?q=80&w=1000&auto=format&fit=crop',
                'base_price' => 0,
            ],
            [
                'instructor_id' => $instrukturA->id,
                'title' => 'Bahasa Inggris Percakapan untuk Pemula',
                'description' => 'Kuasai percakapan bahasa Inggris sehari-hari: perkenalan, belanja, sekolah, dan liburan. Latihan listening dan speaking dengan contoh dialog nyata.',
                'category' => 'Bahasa',
                'skill_level' => 'SMP',
                'thumbnail' => 'https://images.unsplash.com/photo-1543109740-4bdb38fda756?q=80&w=1000&auto=format&fit=crop',
                'base_price' => 35000,
            ],
            [
                'instructor_id' => $instrukturB->id,
                'title' => 'Persiapan UTBK: Penalaran Matematika',
                'description' => 'Strategi dan latihan soal penalaran matematika UTBK-SNBT terbaru. Bedah pola soal, trik cepat, dan simulasi tryout dengan pembahasan lengkap.',
                'category' => 'Persiapan Ujian',
                'skill_level' => 'SMA/SMK',
                'thumbnail' => 'https://images.unsplash.com/photo-1509228468518-180dd4864904?q=80&w=1000&auto=format&fit=crop',
                'base_price' => 75000,
            ],
            [
                'instructor_id' => $instrukturB->id,
                'title' => 'Dasar-Dasar Desain Grafis dengan Canva',
                'description' => 'Dari nol sampai bisa bikin poster, feed Instagram, dan presentasi menarik. Belajar prinsip layout, warna, dan tipografi langsung praktik di Canva.',
                'category' => 'Desain',
                'skill_level' => 'UMUM',
                'thumbnail' => 'https://images.unsplash.com/photo-1626785774573-4b799315345d?q=80&w=1000&auto=format&fit=crop',
                'base_price' => 0,
            ],
            [
                'instructor_id' => $instrukturB->id,
                'title' => 'Belajar Python dari Nol: Logika & Proyek Mini',
                'description' => 'Bahasa pemrograman paling ramah pemula. Mulai dari variabel, percabangan, perulangan, sampai membangun kalkulator dan game tebak angka.',
                'category' => 'Pemrograman',
                'skill_level' => 'UMUM',
                'thumbnail' => 'https://images.unsplash.com/photo-1526379095098-d400fd0bf935?q=80&w=1000&auto=format&fit=crop',
                'base_price' => 50000,
            ],
            [
                'instructor_id' => $instrukturA->id,
                'title' => 'Public Speaking untuk Pelajar',
                'description' => 'Percaya diri tampil di depan kelas! Teknik mengatur napas, menyusun materi presentasi, dan mengatasi grogi saat berbicara di depan umum.',
                'category' => 'Pengembangan Diri',
                'skill_level' => 'UMUM',
                'thumbnail' => 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?q=80&w=1000&auto=format&fit=crop',
                'base_price' => 25000,
            ],
        ];

        foreach ($daftarKursus as $data) {
            $course = Course::firstOrCreate(
                ['title' => $data['title'], 'tipe' => 'kursus'],
                $data
            );

            if ($course->materials()->count() > 0) {
                continue; // sudah pernah di-seed
            }

            $materi = [
                ['title' => '01. Perkenalan & Peta Belajar', 'type' => 'video', 'duration' => '08:30', 'content' => 'https://www.youtube.com/embed/dQw4w9WgXcQ'],
                ['title' => '02. Materi Inti Bagian Pertama', 'type' => 'video', 'duration' => '14:20', 'content' => 'https://www.youtube.com/embed/dQw4w9WgXcQ'],
                ['title' => '03. Rangkuman & Catatan Penting', 'type' => 'module', 'duration' => '10:00', 'content' => '<p>Rangkuman materi inti: pahami konsep dasar terlebih dahulu, lalu kerjakan latihan secara bertahap. <strong>Konsistensi</strong> lebih penting daripada kecepatan.</p>'],
                ['title' => '04. Kuis Akhir', 'type' => 'quiz', 'duration' => '15:00', 'content' => json_encode([
                    'questions' => [
                        ['question' => 'Apa kunci utama keberhasilan belajar menurut materi ini?', 'options' => ['Kecepatan', 'Konsistensi', 'Keberuntungan', 'Menghafal'], 'answer' => 'Konsistensi'],
                    ],
                ])],
            ];

            foreach ($materi as $index => $item) {
                CourseMaterial::create([
                    'course_id' => $course->id,
                    'title' => $item['title'],
                    'type' => $item['type'],
                    'duration' => $item['duration'],
                    'content' => $item['content'],
                    'order' => $index + 1,
                ]);
            }
        }
    }
}
