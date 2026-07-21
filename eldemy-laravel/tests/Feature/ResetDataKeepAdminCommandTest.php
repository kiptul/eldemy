<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResetDataKeepAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_requires_force_option(): void
    {
        User::factory()->create(['role' => 'admin']);

        $this->artisan('eldemy:reset-data')
            ->expectsOutput('Operasi dibatalkan. Jalankan kembali dengan opsi --force.')
            ->assertFailed();
    }

    public function test_reset_keeps_admin_and_deletes_other_data(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Eldemy',
            'email' => 'admin@eldemy.test',
            'role' => 'admin',
        ]);
        User::factory()->create(['role' => 'peserta']);
        User::factory()->create(['role' => 'guru']);

        DB::table('cache')->insert([
            'key' => 'reset-test',
            'value' => 'cached',
            'expiration' => now()->addHour()->timestamp,
        ]);

        $this->artisan('eldemy:reset-data --force --keep-files')->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'email' => 'admin@eldemy.test',
            'role' => 'admin',
        ]);
        $this->assertDatabaseCount('cache', 0);
    }

    public function test_reset_stops_when_no_admin_exists(): void
    {
        User::factory()->create(['role' => 'peserta']);

        $this->artisan('eldemy:reset-data --force --keep-files')
            ->expectsOutput('Tidak ada akun admin. Reset dibatalkan agar seluruh akses tidak hilang.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
