<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nis')->nullable()->unique()->after('id');  // Nomor Induk Siswa (login siswa)
            $table->string('nip')->nullable()->after('nis');           // NIP guru (opsional)
            $table->date('tanggal_lahir')->nullable()->after('nip');   // dipakai jadi password default siswa
            $table->foreignId('kelas_id')->nullable()->after('role')->constrained('kelas')->nullOnDelete();
            $table->boolean('must_change_password')->default(false)->after('kelas_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kelas_id');
            $table->dropColumn(['nis', 'nip', 'tanggal_lahir', 'must_change_password']);
        });
    }
};
