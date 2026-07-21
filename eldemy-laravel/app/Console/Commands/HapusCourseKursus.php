<?php

namespace App\Console\Commands;

use App\Models\Course;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class HapusCourseKursus extends Command
{
    protected $signature = 'courses:hapus-kursus
        {--dry : Tampilkan rencana tanpa menghapus data}
        {--force : Jalankan tanpa pertanyaan konfirmasi}';

    protected $description = 'Hapus semua kursus marketplace tanpa menyentuh mapel/LMS sekolah';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry');

        $courses = Course::query()
            ->with(['instructor:id,name,email'])
            ->withCount(['materials', 'quizzes', 'purchases'])
            ->where('tipe', 'kursus')
            ->whereNull('mapel_id')
            ->whereNull('kelas_id')
            ->orderByDesc('created_at')
            ->get();

        $this->info('Rencana hapus kursus marketplace');
        $this->table(['Data', 'Jumlah'], [
            ['Kursus marketplace', $courses->count()],
            ['Materi ikut terhapus', $courses->sum('materials_count')],
            ['Kuis ikut terhapus', $courses->sum('quizzes_count')],
            ['Pembelian/progress/sertifikat terkait ikut terhapus', $courses->sum('purchases_count')],
        ]);

        $this->newLine();
        $this->table(
            ['ID', 'Kursus', 'Instruktur', 'Harga', 'Materi', 'Kuis', 'Pembelian'],
            $courses->map(fn ($course) => [
                $course->id,
                $course->title,
                $course->instructor?->name ?? '-',
                'Rp' . number_format((float) $course->base_price, 0, ',', '.'),
                $course->materials_count,
                $course->quizzes_count,
                $course->purchases_count,
            ])->all()
        );

        if ($dry) {
            $this->warn('MODE DRY - belum ada data yang dihapus.');
            return self::SUCCESS;
        }

        if ($courses->isEmpty()) {
            $this->info('Tidak ada kursus marketplace yang perlu dihapus.');
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm('Lanjut hapus semua kursus marketplace ini?')) {
            $this->warn('Dibatalkan. Tidak ada data yang dihapus.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($courses) {
            Course::whereKey($courses->pluck('id'))->delete();
        });

        $this->info("Selesai. {$courses->count()} kursus marketplace dihapus.");

        return self::SUCCESS;
    }
}
