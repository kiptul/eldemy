<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ResetDataKeepAdmin extends Command
{
    protected $signature = 'eldemy:reset-data
        {--force : Hapus seluruh data selain akun admin}
        {--keep-files : Pertahankan file upload; digunakan untuk pengujian}';

    protected $description = 'Kosongkan data Eldemy dan pertahankan seluruh akun admin.';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('Operasi dibatalkan. Jalankan kembali dengan opsi --force.');

            return self::FAILURE;
        }

        if (! Schema::hasTable('users')) {
            $this->error('Tabel users tidak ditemukan.');

            return self::FAILURE;
        }

        $admins = DB::table('users')
            ->where('role', 'admin')
            ->orderBy('id')
            ->get(['id', 'name', 'email']);

        if ($admins->isEmpty()) {
            $this->error('Tidak ada akun admin. Reset dibatalkan agar seluruh akses tidak hilang.');

            return self::FAILURE;
        }

        $deletedUsers = DB::table('users')->where('role', '!=', 'admin')->count();

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function (): void {
                if (Schema::hasTable('kelas') && Schema::hasColumn('kelas', 'wali_kelas_id')) {
                    DB::table('kelas')->update(['wali_kelas_id' => null]);
                }

                if (Schema::hasColumn('users', 'kelas_id')) {
                    DB::table('users')->where('role', 'admin')->update(['kelas_id' => null]);
                }

                foreach ($this->operationalTables() as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }

                DB::table('users')->where('role', '!=', 'admin')->delete();

                foreach (['kelas', 'mapel', 'jurusan', 'tahun_ajaran'] as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }
            });
        } catch (Throwable $exception) {
            $this->error('Reset gagal: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        if (! $this->option('keep-files')) {
            $this->clearUploadedData();
        }

        $this->info("Reset selesai. {$deletedUsers} akun non-admin dihapus.");
        $this->table(
            ['ID', 'Admin', 'Email'],
            $admins->map(fn ($admin) => [$admin->id, $admin->name, $admin->email])->all()
        );

        return self::SUCCESS;
    }

    /**
     * Urutan dibuat dari tabel anak ke induk agar tetap aman saat constraint aktif.
     *
     * @return list<string>
     */
    private function operationalTables(): array
    {
        return [
            'pengumpulan_tugas',
            'quiz_answers',
            'progress',
            'certificates',
            'purchases',
            'tugas',
            'quizzes',
            'course_materials',
            'courses',
            'notifications',
            'personal_access_tokens',
            'sessions',
            'password_reset_tokens',
            'jobs',
            'job_batches',
            'failed_jobs',
            'cache_locks',
            'cache',
        ];
    }

    private function clearUploadedData(): void
    {
        foreach (['thumbnails', 'modules'] as $directory) {
            Storage::disk('public')->deleteDirectory($directory);
        }

        Storage::deleteDirectory('import-siswa');
        File::deleteDirectory(public_path('uploads/tugas'));
    }
}
