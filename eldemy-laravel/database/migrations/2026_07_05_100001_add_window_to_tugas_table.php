<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tugas', function (Blueprint $table) {
            $table->dateTime('buka_pengumpulan')->nullable()->after('tenggat');
            $table->dateTime('tutup_pengumpulan')->nullable()->after('buka_pengumpulan');
        });
    }

    public function down(): void
    {
        Schema::table('tugas', function (Blueprint $table) {
            $table->dropColumn(['buka_pengumpulan', 'tutup_pengumpulan']);
        });
    }
};