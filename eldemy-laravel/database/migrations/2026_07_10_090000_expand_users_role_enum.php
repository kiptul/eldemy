<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','instruktur','guru','siswa','peserta','student','instructor') NOT NULL DEFAULT 'peserta'");
        DB::table('users')->where('role', 'student')->update(['role' => 'peserta']);
        DB::table('users')->where('role', 'instructor')->update(['role' => 'instruktur']);
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','instruktur','guru','siswa','peserta') NOT NULL DEFAULT 'peserta'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','instruktur','guru','siswa','peserta','student','instructor') NOT NULL DEFAULT 'student'");
        DB::table('users')->where('role', 'peserta')->update(['role' => 'student']);
        DB::table('users')->where('role', 'instruktur')->update(['role' => 'instructor']);
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','guru','siswa','student','instructor') NOT NULL DEFAULT 'student'");
    }
};
