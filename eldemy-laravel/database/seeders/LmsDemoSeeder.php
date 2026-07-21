<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Quiz;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class LmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! User::where('role', User::ROLE_ADMIN)->exists()) {
            throw new RuntimeException('Seeder LMS dibatalkan karena akun admin tidak ditemukan.');
        }

        TahunAjaran::where('is_active', true)->update(['is_active' => false]);
        $tahunAjaran = TahunAjaran::updateOrCreate(
            ['nama' => '2026/2027', 'semester' => 'Ganjil'],
            ['is_active' => true]
        );

        $jurusan = [
            'IPA' => Jurusan::updateOrCreate(
                ['kode' => 'IPA'],
                ['nama' => 'Ilmu Pengetahuan Alam', 'jenjang' => 'SMA']
            ),
            'IPS' => Jurusan::updateOrCreate(
                ['kode' => 'IPS'],
                ['nama' => 'Ilmu Pengetahuan Sosial', 'jenjang' => 'SMA']
            ),
        ];

        $mapel = $this->buatMapel();
        $guruPerMapel = $this->buatGuru($mapel);
        $instruktur = $this->buatInstruktur();
        $this->buatKursusMarketplace($instruktur);

        foreach ($this->kelasDefinitions() as $kelasIndex => $definition) {
            $waliKelas = $guruPerMapel[$definition['wali_mapel']];
            $kelas = Kelas::updateOrCreate(
                [
                    'nama' => $definition['nama'],
                    'tahun_ajaran_id' => $tahunAjaran->id,
                ],
                [
                    'tingkat' => $definition['tingkat'],
                    'jurusan_id' => $jurusan[$definition['jurusan']]->id,
                    'wali_kelas_id' => $waliKelas->id,
                ]
            );

            $this->buatSiswa($kelas, $definition, $kelasIndex);
            $this->buatMapelKelas($kelas, $definition, $mapel, $guruPerMapel);
        }

        $this->command?->info('Data LMS siap: 2 jurusan, 6 kelas, 15 guru, 4 instruktur, 30 siswa, dan 54 penugasan mapel.');
        $this->command?->info('Marketplace siap: 8 kursus, 32 materi, dan 8 kuis.');
        $this->command?->line('Password awal guru: Guru@12345');
        $this->command?->line('Password awal instruktur: Instruktur@12345');
        $this->command?->line('Password awal siswa: tanggal lahir dengan format ddmmyyyy.');
    }

    /** @return array<string, Mapel> */
    private function buatMapel(): array
    {
        $definitions = [
            'Matematika' => ['kode' => 'MTK', 'kelompok' => 'Umum'],
            'Bahasa Indonesia' => ['kode' => 'BIN', 'kelompok' => 'Umum'],
            'Bahasa Inggris' => ['kode' => 'BIG', 'kelompok' => 'Umum'],
            'PKn' => ['kode' => 'PKN', 'kelompok' => 'Umum'],
            'Pendidikan Agama' => ['kode' => 'PAG', 'kelompok' => 'Umum'],
            'Fisika' => ['kode' => 'FIS', 'kelompok' => 'Pilihan'],
            'Kimia' => ['kode' => 'KIM', 'kelompok' => 'Pilihan'],
            'Biologi' => ['kode' => 'BIO', 'kelompok' => 'Pilihan'],
            'Informatika' => ['kode' => 'INF', 'kelompok' => 'Umum'],
            'Matematika Wajib' => ['kode' => 'MTW', 'kelompok' => 'Umum'],
            'Matematika Minat' => ['kode' => 'MTM', 'kelompok' => 'Pilihan'],
            'Ekonomi' => ['kode' => 'EKO', 'kelompok' => 'Pilihan'],
            'Sosiologi' => ['kode' => 'SOS', 'kelompok' => 'Pilihan'],
            'Geografi' => ['kode' => 'GEO', 'kelompok' => 'Pilihan'],
            'Antropologi' => ['kode' => 'ANT', 'kelompok' => 'Pilihan'],
        ];

        $mapel = [];
        foreach ($definitions as $nama => $attributes) {
            $mapel[$nama] = Mapel::updateOrCreate(
                ['nama' => $nama],
                [...$attributes, 'kkm' => 75]
            );
        }

        return $mapel;
    }

    /**
     * @param array<string, Mapel> $mapel
     * @return array<string, User>
     */
    private function buatGuru(array $mapel): array
    {
        $namaGuru = [
            'Matematika' => 'Budi Santoso',
            'Bahasa Indonesia' => 'Siti Aminah',
            'Bahasa Inggris' => 'Ahmad Fauzi',
            'PKn' => 'Dewi Lestari',
            'Pendidikan Agama' => 'Rudi Hartono',
            'Fisika' => 'Nur Halimah',
            'Kimia' => 'Joko Prasetyo',
            'Biologi' => 'Rina Marlina',
            'Informatika' => 'Agus Setiawan',
            'Matematika Wajib' => 'Maya Puspita',
            'Matematika Minat' => 'Fajar Nugroho',
            'Ekonomi' => 'Lina Wulandari',
            'Sosiologi' => 'Hendra Wijaya',
            'Geografi' => 'Yuni Kartika',
            'Antropologi' => 'Dian Purnamasari',
        ];

        $guruPerMapel = [];
        foreach (array_keys($mapel) as $index => $namaMapel) {
            $guru = User::firstOrCreate(
                ['email' => 'guru'.($index + 1).'@eldemy.sch.id'],
                [
                    'name' => $namaGuru[$namaMapel],
                    'nip' => '1985'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT).'2024121001',
                    'password' => Hash::make('Guru@12345'),
                    'role' => User::ROLE_GURU,
                    'must_change_password' => true,
                ]
            );

            $guru->update([
                'name' => $namaGuru[$namaMapel],
                'nip' => '1985'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT).'2024121001',
                'role' => User::ROLE_GURU,
            ]);

            $guruPerMapel[$namaMapel] = $guru;
        }

        return $guruPerMapel;
    }

    /** @return array<string, User> */
    private function buatInstruktur(): array
    {
        $definitions = [
            ['name' => 'Rina Kartika', 'email' => 'instruktur.rina@eldemy.com'],
            ['name' => 'Dimas Anggara', 'email' => 'instruktur.dimas@eldemy.com'],
            ['name' => 'Naufal Pratama', 'email' => 'instruktur.naufal@eldemy.com'],
            ['name' => 'Citra Maharani', 'email' => 'instruktur.citra@eldemy.com'],
        ];

        $result = [];
        foreach ($definitions as $definition) {
            $instruktur = User::firstOrCreate(
                ['email' => $definition['email']],
                [
                    'name' => $definition['name'],
                    'password' => Hash::make('Instruktur@12345'),
                    'role' => User::ROLE_INSTRUKTUR,
                    'must_change_password' => true,
                ]
            );

            $instruktur->update([
                'name' => $definition['name'],
                'role' => User::ROLE_INSTRUKTUR,
            ]);

            $result[$definition['email']] = $instruktur;
        }

        return $result;
    }

    /** @param array<string, User> $instruktur */
    private function buatKursusMarketplace(array $instruktur): void
    {
        $courses = [
            [
                'instructor' => 'instruktur.rina@eldemy.com',
                'title' => 'Matematika Asyik: Perkalian dan Pembagian Dasar',
                'description' => 'Belajar perkalian dan pembagian melalui pola, cerita, serta latihan bertahap untuk siswa sekolah dasar.',
                'category' => 'Matematika', 'skill_level' => 'SD', 'base_price' => 0,
                'thumbnail' => 'https://images.unsplash.com/photo-1596495578065-6e0763fa1178?q=80&w=1000&auto=format&fit=crop',
                'goal' => 'memahami hubungan perkalian dan pembagian serta menggunakannya dalam soal sehari-hari.',
                'core' => 'Perkalian adalah penjumlahan berulang, sedangkan pembagian memisahkan jumlah menjadi kelompok yang sama besar. Gunakan tabel, gambar kelompok, dan pola bilangan untuk memahami keduanya.',
                'practice' => 'Buat lima soal cerita perkalian dan lima soal cerita pembagian dari benda yang ada di rumah, lalu jelaskan langkah penyelesaiannya.',
            ],
            [
                'instructor' => 'instruktur.rina@eldemy.com',
                'title' => 'Bahasa Inggris Percakapan untuk Pemula',
                'description' => 'Latihan percakapan bahasa Inggris sehari-hari mulai dari perkenalan, sekolah, belanja, hingga meminta bantuan.',
                'category' => 'Bahasa', 'skill_level' => 'SMP', 'base_price' => 35000,
                'thumbnail' => 'https://images.unsplash.com/photo-1543109740-4bdb38fda756?q=80&w=1000&auto=format&fit=crop',
                'goal' => 'menyusun dan mempraktikkan dialog sederhana dengan pengucapan yang jelas.',
                'core' => 'Percakapan yang baik dimulai dengan salam, respons yang sesuai, pertanyaan sederhana, dan penutup. Fokuslah pada ungkapan yang sering dipakai daripada menghafal kalimat panjang.',
                'practice' => 'Rekam dialog satu menit tentang perkenalan diri, kegiatan sekolah, dan rencana akhir pekan. Dengarkan kembali lalu perbaiki pengucapannya.',
            ],
            [
                'instructor' => 'instruktur.dimas@eldemy.com',
                'title' => 'Persiapan UTBK: Penalaran Matematika',
                'description' => 'Strategi memahami pola soal UTBK, menyusun model matematika, dan memilih solusi paling efisien.',
                'category' => 'Persiapan Ujian', 'skill_level' => 'SMA/SMK', 'base_price' => 75000,
                'thumbnail' => 'https://images.unsplash.com/photo-1509228468518-180dd4864904?q=80&w=1000&auto=format&fit=crop',
                'goal' => 'mengubah informasi pada soal menjadi model matematika dan menyelesaikannya secara sistematis.',
                'core' => 'Penalaran matematika menilai cara membaca hubungan, mengenali asumsi, memilih representasi, dan memeriksa kewajaran jawaban. Kecepatan datang setelah alur berpikir terbentuk.',
                'practice' => 'Kerjakan satu set soal dengan batas waktu, tandai langkah yang paling lama, lalu tulis strategi alternatif yang lebih ringkas untuk setiap soal.',
            ],
            [
                'instructor' => 'instruktur.dimas@eldemy.com',
                'title' => 'Belajar Python dari Nol: Logika dan Proyek Mini',
                'description' => 'Mulai dari variabel, percabangan, perulangan, fungsi, hingga membangun proyek Python sederhana.',
                'category' => 'Pemrograman', 'skill_level' => 'UMUM', 'base_price' => 50000,
                'thumbnail' => 'https://images.unsplash.com/photo-1526379095098-d400fd0bf935?q=80&w=1000&auto=format&fit=crop',
                'goal' => 'menulis program Python sederhana dengan alur logika yang dapat dijelaskan.',
                'core' => 'Program tersusun dari data, instruksi, dan kontrol alur. Variabel menyimpan nilai, kondisi menentukan keputusan, perulangan mengerjakan proses berulang, dan fungsi merapikan tanggung jawab.',
                'practice' => 'Buat program pencatat nilai yang menerima beberapa angka, menghitung rata-rata, lalu menampilkan status lulus atau belum lulus.',
            ],
            [
                'instructor' => 'instruktur.naufal@eldemy.com',
                'title' => 'IPA Terpadu: Eksperimen Sederhana di Rumah',
                'description' => 'Memahami konsep gaya, energi, perubahan zat, dan ekosistem melalui eksperimen aman dengan alat sederhana.',
                'category' => 'Sains', 'skill_level' => 'SMP', 'base_price' => 0,
                'thumbnail' => 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?q=80&w=1000&auto=format&fit=crop',
                'goal' => 'melakukan pengamatan sederhana dan menyusun kesimpulan berdasarkan bukti.',
                'core' => 'Eksperimen ilmiah dimulai dari pertanyaan, dugaan, variabel, pengamatan, dan kesimpulan. Catatan yang jujur lebih penting daripada hasil yang sesuai dugaan.',
                'practice' => 'Amati perubahan laju pelarutan gula pada air dingin dan hangat. Catat waktu, kondisi, hasil, dan kemungkinan penyebab perbedaannya.',
            ],
            [
                'instructor' => 'instruktur.naufal@eldemy.com',
                'title' => 'Microsoft Excel untuk Administrasi dan Kerja',
                'description' => 'Mengelola tabel, rumus dasar, penyaringan data, dan laporan kerja yang rapi menggunakan Microsoft Excel.',
                'category' => 'Produktivitas', 'skill_level' => 'UMUM', 'base_price' => 45000,
                'thumbnail' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?q=80&w=1000&auto=format&fit=crop',
                'goal' => 'membuat lembar kerja terstruktur dan menghitung data menggunakan rumus dasar.',
                'core' => 'Data yang baik memiliki satu baris judul, satu jenis informasi per kolom, format konsisten, dan tidak mencampur data mentah dengan hasil laporan. Rumus selalu dimulai dengan tanda sama dengan.',
                'practice' => 'Buat tabel pemasukan dan pengeluaran bulanan, gunakan SUM dan AVERAGE, lalu tambahkan filter berdasarkan kategori transaksi.',
            ],
            [
                'instructor' => 'instruktur.citra@eldemy.com',
                'title' => 'Public Speaking untuk Pelajar',
                'description' => 'Teknik menyusun presentasi, mengelola rasa gugup, menggunakan suara, dan membangun interaksi dengan audiens.',
                'category' => 'Pengembangan Diri', 'skill_level' => 'SMA/SMK', 'base_price' => 25000,
                'thumbnail' => 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?q=80&w=1000&auto=format&fit=crop',
                'goal' => 'menyampaikan presentasi singkat dengan struktur, suara, dan bahasa tubuh yang meyakinkan.',
                'core' => 'Presentasi efektif mempunyai pembuka yang menarik, isi dengan gagasan utama yang jelas, contoh pendukung, dan penutup yang menguatkan pesan. Jeda membuat penyampaian lebih mudah diikuti.',
                'practice' => 'Siapkan presentasi tiga menit tentang topik yang dikuasai. Rekam, evaluasi kontak mata, tempo, jeda, dan kejelasan pesan, lalu ulangi.',
            ],
            [
                'instructor' => 'instruktur.citra@eldemy.com',
                'title' => 'Canva Kreatif untuk Pemula',
                'description' => 'Belajar prinsip layout, warna, tipografi, dan praktik membuat poster serta konten media sosial di Canva.',
                'category' => 'Desain', 'skill_level' => 'UMUM', 'base_price' => 0,
                'thumbnail' => 'https://images.unsplash.com/photo-1626785774573-4b799315345d?q=80&w=1000&auto=format&fit=crop',
                'goal' => 'membuat desain sederhana yang memiliki hierarki visual dan mudah dibaca.',
                'core' => 'Desain yang rapi menggunakan hierarki, perataan, kontras, ruang kosong, dan jumlah font yang terbatas. Setiap elemen harus mendukung pesan utama.',
                'practice' => 'Buat poster kegiatan sekolah dengan satu judul utama, dua jenis font, tiga warna, informasi waktu dan tempat, serta ajakan yang jelas.',
            ],
        ];

        foreach ($courses as $definition) {
            $course = Course::updateOrCreate(
                ['tipe' => 'kursus', 'title' => $definition['title']],
                [
                    'instructor_id' => $instruktur[$definition['instructor']]->id,
                    'mapel_id' => null,
                    'kelas_id' => null,
                    'description' => $definition['description'],
                    'skill_level' => $definition['skill_level'],
                    'category' => $definition['category'],
                    'thumbnail' => $definition['thumbnail'],
                    'base_price' => $definition['base_price'],
                ]
            );

            $materials = [
                ['order' => 1, 'title' => '01. Orientasi dan Target Belajar', 'type' => 'module', 'duration' => '10:00', 'content' => 'Tujuan kursus ini adalah '.$definition['goal']],
                ['order' => 2, 'title' => '02. Konsep Inti: '.$definition['category'], 'type' => 'module', 'duration' => '20:00', 'content' => $definition['core']],
                ['order' => 3, 'title' => '03. Latihan Terarah', 'type' => 'module', 'duration' => '20:00', 'content' => $definition['practice']],
                ['order' => 4, 'title' => '04. Kuis Evaluasi', 'type' => 'quiz', 'duration' => '15:00', 'content' => null],
            ];

            $quizMaterial = null;
            foreach ($materials as $material) {
                $savedMaterial = CourseMaterial::updateOrCreate(
                    ['course_id' => $course->id, 'order' => $material['order']],
                    $material
                );

                if ($material['type'] === 'quiz') {
                    $quizMaterial = $savedMaterial;
                }
            }

            Quiz::updateOrCreate(
                ['course_id' => $course->id, 'course_material_id' => $quizMaterial?->id],
                [
                    'title' => 'Kuis Evaluasi: '.$course->title,
                    'duration' => 15,
                    'min_score' => 70,
                    'questions' => $this->soalKursus($course->title),
                ]
            );
        }
    }

    /** @return list<array<string, mixed>> */
    private function soalKursus(string $judulKursus): array
    {
        return [
            [
                'question' => 'Apa langkah terbaik untuk memahami materi '.$judulKursus.'?',
                'options' => ['Membaca tujuan, memahami konsep, lalu berlatih', 'Langsung menebak jawaban', 'Melewati materi inti', 'Menghafal tanpa memahami'],
                'correct_answer' => 'A',
            ],
            [
                'question' => 'Apa yang sebaiknya dilakukan ketika hasil latihan masih keliru?',
                'options' => ['Menghapus seluruh catatan', 'Meninjau langkah, mencari penyebab, lalu mencoba lagi', 'Berhenti belajar', 'Mengganti jawaban tanpa alasan'],
                'correct_answer' => 'B',
            ],
            [
                'question' => 'Tanda bahwa materi sudah dipahami adalah...',
                'options' => ['Selesai membaca sekali', 'Mengingat judulnya', 'Mampu menjelaskan dan menerapkan konsep', 'Menyimpan semua file'],
                'correct_answer' => 'C',
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function kelasDefinitions(): array
    {
        return [
            [
                'nama' => 'IPA 1', 'tingkat' => 10, 'jurusan' => 'IPA', 'nis_prefix' => '2610',
                'tahun_lahir' => 2010, 'wali_mapel' => 'Matematika',
                'siswa' => ['Raka Aditya Pratama', 'Nadia Salsabila Putri', 'Fikri Ramadhan', 'Aulia Maharani', 'Daffa Rizky Saputra'],
            ],
            [
                'nama' => 'IPA 2', 'tingkat' => 11, 'jurusan' => 'IPA', 'nis_prefix' => '2611',
                'tahun_lahir' => 2009, 'wali_mapel' => 'Bahasa Indonesia',
                'siswa' => ['Andini Rahmawati', 'Dimas Prasetyo Adi', 'Gita Ayu Lestari', 'Hafiz Ramadhan', 'Intan Permata Sari'],
            ],
            [
                'nama' => 'IPA 3', 'tingkat' => 12, 'jurusan' => 'IPA', 'nis_prefix' => '2612',
                'tahun_lahir' => 2008, 'wali_mapel' => 'Bahasa Inggris',
                'siswa' => ['Kevin Ardiansyah', 'Laras Widya Ningrum', 'Reza Fahlevi Akbar', 'Zahra Aulia Firdaus', 'Bagas Mahendra'],
            ],
            [
                'nama' => 'IPS 1', 'tingkat' => 10, 'jurusan' => 'IPS', 'nis_prefix' => '2620',
                'tahun_lahir' => 2010, 'wali_mapel' => 'PKn',
                'siswa' => ['Bima Arya Nugraha', 'Sinta Dewi Anggraini', 'Farhan Maulana Yusuf', 'Citra Lestari', 'Galang Pratama'],
            ],
            [
                'nama' => 'IPS 2', 'tingkat' => 11, 'jurusan' => 'IPS', 'nis_prefix' => '2621',
                'tahun_lahir' => 2009, 'wali_mapel' => 'Pendidikan Agama',
                'siswa' => ['Nabila Putri Anjani', 'Rangga Saputra', 'Tiara Febriani', 'Yoga Kurniawan', 'Melati Kusuma'],
            ],
            [
                'nama' => 'IPS 3', 'tingkat' => 12, 'jurusan' => 'IPS', 'nis_prefix' => '2622',
                'tahun_lahir' => 2008, 'wali_mapel' => 'Fisika',
                'siswa' => ['Aditya Firmansyah', 'Bella Oktaviani', 'Cahyo Wibowo', 'Desi Puspitasari', 'Eko Setiawan'],
            ],
        ];
    }

    /** @param array<string, mixed> $definition */
    private function buatSiswa(Kelas $kelas, array $definition, int $kelasIndex): void
    {
        foreach ($definition['siswa'] as $studentIndex => $nama) {
            $nis = $definition['nis_prefix'].str_pad((string) ($studentIndex + 1), 2, '0', STR_PAD_LEFT);
            $tanggalLahir = Carbon::create(
                $definition['tahun_lahir'],
                (($studentIndex + $kelasIndex) % 12) + 1,
                (($studentIndex * 5 + $kelasIndex * 3) % 24) + 1
            );

            $siswa = User::firstOrCreate(
                ['nis' => $nis],
                [
                    'name' => $nama,
                    'email' => 'siswa.'.$nis.'@eldemy.sch.id',
                    'tanggal_lahir' => $tanggalLahir,
                    'password' => Hash::make($tanggalLahir->format('dmY')),
                    'role' => User::ROLE_SISWA,
                    'kelas_id' => $kelas->id,
                    'must_change_password' => true,
                ]
            );

            $siswa->update([
                'name' => $nama,
                'email' => 'siswa.'.$nis.'@eldemy.sch.id',
                'tanggal_lahir' => $tanggalLahir,
                'role' => User::ROLE_SISWA,
                'kelas_id' => $kelas->id,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $definition
     * @param array<string, Mapel> $mapel
     * @param array<string, User> $guruPerMapel
     */
    private function buatMapelKelas(Kelas $kelas, array $definition, array $mapel, array $guruPerMapel): void
    {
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

        $tingkat = $definition['tingkat'] === 10 ? 10 : 'atas';
        foreach ($kurikulum[$definition['jurusan']][$tingkat] as $namaMapel) {
            Course::updateOrCreate(
                ['kelas_id' => $kelas->id, 'mapel_id' => $mapel[$namaMapel]->id],
                [
                    'tipe' => 'mapel',
                    'instructor_id' => $guruPerMapel[$namaMapel]->id,
                    'title' => $namaMapel.' - '.$kelas->nama,
                    'description' => 'Mata pelajaran '.$namaMapel.' untuk kelas '.$kelas->nama.'.',
                    'skill_level' => 'SMA/SMK',
                    'category' => $mapel[$namaMapel]->kelompok,
                    'base_price' => 0,
                ]
            );
        }
    }
}
