<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class SekolahSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Administrator Sekolah', 'email' => 'admin@eldemy.sch.id', 'password' => 'admin123', 'role' => 'admin']);

        $ta = TahunAjaran::create(['nama' => '2025/2026', 'semester' => 'Ganjil', 'is_active' => true]);

        $ipa = Jurusan::create(['nama' => 'Ilmu Pengetahuan Alam', 'kode' => 'IPA', 'jenjang' => 'SMA']);
        $ips = Jurusan::create(['nama' => 'Ilmu Pengetahuan Sosial', 'kode' => 'IPS', 'jenjang' => 'SMA']);

        $kurikulum = [
            'IPA' => [
                10 => ['Matematika', 'Bahasa Indonesia', 'Bahasa Inggris', 'PKn', 'Pendidikan Agama', 'Fisika', 'Kimia', 'Biologi', 'Informatika'],
                'atas' => ['Matematika Wajib', 'Matematika Minat', 'Bahasa Indonesia', 'Bahasa Inggris', 'Pendidikan Agama', 'Fisika', 'Kimia', 'Biologi', 'Informatika'],
            ],
            'IPS' => [
                10 => ['Matematika Wajib', 'Ekonomi', 'Bahasa Indonesia', 'Bahasa Inggris', 'Pendidikan Agama', 'Sosiologi', 'Geografi', 'Biologi', 'Informatika'],
                'atas' => ['Matematika Wajib', 'Ekonomi', 'Bahasa Indonesia', 'Bahasa Inggris', 'Pendidikan Agama', 'Sosiologi', 'Geografi', 'Antropologi', 'Informatika'],
            ],
        ];
        $peminatan = ['Matematika Minat', 'Fisika', 'Kimia', 'Biologi', 'Ekonomi', 'Sosiologi', 'Geografi', 'Antropologi'];

        $mapelCache = [];
        $getMapel = function (string $nama) use (&$mapelCache, $peminatan) {
            if (!isset($mapelCache[$nama])) {
                $mapelCache[$nama] = Mapel::firstOrCreate(['nama' => $nama], ['kelompok' => in_array($nama, $peminatan) ? 'Pilihan' : 'Umum']);
            }
            return $mapelCache[$nama];
        };

        $guruNama = [
            'Budi Santoso',
            'Siti Aminah',
            'Ahmad Fauzi',
            'Dewi Lestari',
            'Rudi Hartono',
            'Nur Halimah',
            'Joko Prasetyo',
            'Rina Marlina',
            'Agus Setiawan',
            'Maya Puspita',
            'Fajar Nugroho',
            'Lina Wulandari',
            'Hendra Wijaya',
            'Yuni Kartika',
        ];
        $gurus = [];
        foreach ($guruNama as $i => $nama) {
            $gurus[] = User::create(['name' => $nama, 'email' => 'guru' . ($i + 1) . '@eldemy.sch.id', 'nip' => '1985' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT) . '2024121001', 'password' => 'guru123', 'role' => 'guru']);
        }

        $kelasDefs = [
            ['nama' => 'X IPA 1', 'tingkat' => 10, 'jurusan' => $ipa],
            ['nama' => 'XI IPA 1', 'tingkat' => 11, 'jurusan' => $ipa],
            ['nama' => 'XII IPA 1', 'tingkat' => 12, 'jurusan' => $ipa],
            ['nama' => 'X IPS 1', 'tingkat' => 10, 'jurusan' => $ips],
            ['nama' => 'XI IPS 1', 'tingkat' => 11, 'jurusan' => $ips],
            ['nama' => 'XII IPS 1', 'tingkat' => 12, 'jurusan' => $ips],
        ];

        $guruPerMapel = [];
        $guruCursor = 0;

        foreach ($kelasDefs as $ki => $kd) {
            $kelas = Kelas::create(['nama' => $kd['nama'], 'tingkat' => $kd['tingkat'], 'jurusan_id' => $kd['jurusan']->id, 'tahun_ajaran_id' => $ta->id, 'wali_kelas_id' => $gurus[$ki % count($gurus)]->id]);

            $slot = $kd['tingkat'] === 10 ? 10 : 'atas';
            foreach ($kurikulum[$kd['jurusan']->kode][$slot] as $namaMapel) {
                $mapel = $getMapel($namaMapel);
                if (!isset($guruPerMapel[$mapel->id])) {
                    $guruPerMapel[$mapel->id] = $gurus[$guruCursor % count($gurus)]->id;
                    $guruCursor++;
                }

                Course::create(['instructor_id' => $guruPerMapel[$mapel->id], 'mapel_id' => $mapel->id, 'kelas_id' => $kelas->id, 'title' => $namaMapel . ' - ' . $kelas->nama, 'description' => 'Mata pelajaran ' . $namaMapel . ' untuk kelas ' . $kelas->nama . '.', 'category' => $mapel->kelompok, 'base_price' => 0]);
            }

            $nomor = $kd['tingkat'] - 9;
            $kode = strtolower($kd['jurusan']->kode);
            User::create(['name' => strtoupper($kode) . $nomor, 'nis' => $kode . $nomor, 'tanggal_lahir' => Carbon::create(2008, 1, 1), 'password' => '123456', 'role' => 'siswa', 'kelas_id' => $kelas->id, 'must_change_password' => false]);
        }

        $demo = Course::where('title', 'Matematika Wajib - XII IPA 1')->first();
        if ($demo) {
            CourseMaterial::create(['course_id' => $demo->id, 'title' => 'Pengantar Limit Fungsi', 'type' => 'module', 'content' => 'Limit fungsi adalah konsep dasar dalam kalkulus yang menggambarkan nilai yang didekati suatu fungsi ketika variabel mendekati nilai tertentu.', 'duration' => '15 menit', 'order' => 1]);
            CourseMaterial::create(['course_id' => $demo->id, 'title' => 'Video: Konsep Limit', 'type' => 'video', 'content' => 'https://www.youtube.com/watch?v=riXcZT2ICjA', 'duration' => '10 menit', 'order' => 2]);
            Tugas::create(['course_id' => $demo->id, 'judul' => 'Latihan Soal Limit Fungsi', 'deskripsi' => 'Kerjakan soal nomor 1-10 pada buku paket halaman 45.', 'tipe' => 'File', 'tenggat' => now()->addDays(7)]);
        }
    }
}
