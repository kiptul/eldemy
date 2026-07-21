<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Kelas;
use App\Models\User;
use Database\Seeders\LmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LmsDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_builds_complete_lms_and_marketplace_structure(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->seed(LmsDemoSeeder::class);

        $this->assertDatabaseCount('jurusan', 2);
        $this->assertDatabaseCount('kelas', 6);
        $this->assertDatabaseCount('mapel', 15);
        $this->assertSame(15, User::where('role', User::ROLE_GURU)->count());
        $this->assertSame(4, User::where('role', User::ROLE_INSTRUKTUR)->count());
        $this->assertSame(30, User::where('role', User::ROLE_SISWA)->count());
        $this->assertSame(54, Course::tipeMapel()->count());
        $this->assertSame(8, Course::kursus()->count());
        $this->assertDatabaseCount('course_materials', 32);
        $this->assertDatabaseCount('quizzes', 8);

        $this->assertSame([
            'SD' => 1,
            'SMA/SMK' => 2,
            'SMP' => 2,
            'UMUM' => 3,
        ], Course::kursus()
            ->selectRaw('skill_level, COUNT(*) as total')
            ->groupBy('skill_level')
            ->pluck('total', 'skill_level')
            ->map(fn ($total) => (int) $total)
            ->sortKeys()
            ->all());

        foreach (User::where('role', User::ROLE_INSTRUKTUR)->get() as $instruktur) {
            $this->assertSame(2, Course::kursus()->where('instructor_id', $instruktur->id)->count());
        }

        $expectedLevels = [
            'IPA 1' => 10, 'IPA 2' => 11, 'IPA 3' => 12,
            'IPS 1' => 10, 'IPS 2' => 11, 'IPS 3' => 12,
        ];
        foreach ($expectedLevels as $nama => $tingkat) {
            $kelas = Kelas::where('nama', $nama)->firstOrFail();
            $this->assertSame($tingkat, $kelas->tingkat);
            $this->assertNotNull($kelas->wali_kelas_id);
            $this->assertSame(5, $kelas->siswa()->count());
            $this->assertSame(9, $kelas->courses()->count());
        }

        $this->assertSame(6, Kelas::pluck('wali_kelas_id')->unique()->count());
        $guruLintasMapel = DB::table('courses')
            ->where('tipe', 'mapel')
            ->select('instructor_id')
            ->groupBy('instructor_id')
            ->havingRaw('COUNT(DISTINCT mapel_id) > 1')
            ->get();
        $this->assertCount(0, $guruLintasMapel);

        $guru = User::where('email', 'guru1@eldemy.sch.id')->firstOrFail();
        $this->assertTrue(Hash::check('Guru@12345', $guru->password));

        $instruktur = User::where('email', 'instruktur.rina@eldemy.com')->firstOrFail();
        $this->assertTrue(Hash::check('Instruktur@12345', $instruktur->password));

        $siswa = User::where('nis', '261001')->firstOrFail();
        $this->assertTrue(Hash::check($siswa->tanggal_lahir->format('dmY'), $siswa->password));
    }

    public function test_seeder_is_idempotent(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->seed(LmsDemoSeeder::class);
        $this->seed(LmsDemoSeeder::class);

        $this->assertDatabaseCount('jurusan', 2);
        $this->assertDatabaseCount('kelas', 6);
        $this->assertDatabaseCount('mapel', 15);
        $this->assertSame(15, User::where('role', User::ROLE_GURU)->count());
        $this->assertSame(4, User::where('role', User::ROLE_INSTRUKTUR)->count());
        $this->assertSame(30, User::where('role', User::ROLE_SISWA)->count());
        $this->assertSame(54, Course::tipeMapel()->count());
        $this->assertSame(8, Course::kursus()->count());
        $this->assertDatabaseCount('course_materials', 32);
        $this->assertDatabaseCount('quizzes', 8);
    }
}
