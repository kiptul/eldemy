<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\User;
use Illuminate\Console\Command;

class AuditPengampuSatuMapel extends Command
{
    protected $signature = 'pengampu:audit-satu-mapel';

    protected $description = 'Cek guru yang mengampu lebih dari satu mapel.';

    public function handle(): int
    {
        $guru = User::where('role', 'guru')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $rows = [];

        foreach ($guru as $g) {
            $mapel = Course::tipeMapel()
                ->where('instructor_id', $g->id)
                ->with('mapel:id,nama')
                ->get()
                ->groupBy('mapel_id')
                ->map(function ($courses) {
                    $first = $courses->first();

                    return [
                        'nama' => $first->mapel?->nama ?? 'Tanpa mapel',
                        'kelas' => $courses->pluck('kelas_id')->filter()->unique()->count(),
                    ];
                })
                ->values();

            if ($mapel->count() > 1) {
                $rows[] = [
                    $g->name,
                    $g->email,
                    $mapel->pluck('nama')->join(', '),
                    $mapel->sum('kelas'),
                ];
            }
        }

        if (!$rows) {
            $this->info('Aman: tidak ada guru yang mengampu lebih dari satu mapel.');
            return self::SUCCESS;
        }

        $this->warn('Ada guru yang mengampu lebih dari satu mapel:');
        $this->table(['Guru', 'Email', 'Mapel', 'Jumlah kelas'], $rows);

        return self::FAILURE;
    }
}
