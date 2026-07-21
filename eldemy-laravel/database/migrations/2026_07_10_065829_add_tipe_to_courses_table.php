<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->enum('tipe', ['kursus', 'mapel'])->default('kursus')->after('id');
        });

        // Baris yang terikat kelas = mapel LMS, sisanya kursus marketplace
        DB::table('courses')->whereNotNull('kelas_id')->update(['tipe' => 'mapel']);
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('tipe');
        });
    }
};
