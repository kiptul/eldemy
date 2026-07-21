<?php

namespace App\Console\Commands;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BersihkanAkunDemo extends Command
{
    protected $signature = 'users:bersihkan-demo
        {--dry : Tampilkan rencana tanpa menghapus data}
        {--force : Jalankan tanpa pertanyaan konfirmasi}';

    protected $description = 'Hapus akun peserta dan sisakan satu siswa per kelas untuk merapikan data demo';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry');

        $pesertaIds = User::whereIn('role', [User::ROLE_PESERTA, 'student'])
            ->orderBy('id')
            ->pluck('id');

        $siswaTanpaKelasIds = User::where('role', User::ROLE_SISWA)
            ->whereNull('kelas_id')
            ->orderBy('id')
            ->pluck('id');

        $kelasList = Kelas::with(['siswa' => fn ($q) => $q->where('role', User::ROLE_SISWA)->orderBy('id')])
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $hapusSiswaIds = collect();
        $ringkasanKelas = [];

        foreach ($kelasList as $kelas) {
            $siswa = $kelas->siswa;
            $tetap = $siswa->first();
            $hapus = $siswa->skip(1);

            $hapusSiswaIds = $hapusSiswaIds->merge($hapus->pluck('id'));
            $ringkasanKelas[] = [
                $kelas->nama,
                $tetap ? "{$tetap->name} (#{$tetap->id})" : '-',
                $hapus->count(),
            ];
        }

        $hapusSiswaIds = $hapusSiswaIds->merge($siswaTanpaKelasIds)->unique()->values();
        $totalHapus = $pesertaIds->count() + $hapusSiswaIds->count();

        $this->info('Rencana bersih-bersih akun demo');
        $this->table(['Data', 'Jumlah dihapus'], [
            ['Peserta / student', $pesertaIds->count()],
            ['Siswa ekstra per kelas + siswa tanpa kelas', $hapusSiswaIds->count()],
            ['Total akun', $totalHapus],
        ]);

        $this->newLine();
        $this->table(['Kelas', 'Siswa yang disisakan', 'Siswa ekstra dihapus'], $ringkasanKelas);

        if ($dry) {
            $this->warn('MODE DRY - belum ada data yang dihapus.');
            return self::SUCCESS;
        }

        if ($totalHapus === 0) {
            $this->info('Tidak ada akun yang perlu dihapus.');
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm('Lanjut hapus akun-akun ini?')) {
            $this->warn('Dibatalkan. Tidak ada data yang dihapus.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($pesertaIds, $hapusSiswaIds) {
            User::whereKey($pesertaIds)->delete();
            User::whereKey($hapusSiswaIds)->delete();
        });

        $this->info("Selesai. {$totalHapus} akun dihapus.");

        return self::SUCCESS;
    }
}
