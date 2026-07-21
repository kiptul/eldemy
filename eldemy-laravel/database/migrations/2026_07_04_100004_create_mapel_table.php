<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapel', function (Blueprint $table) {
            $table->id();
            $table->string('nama');             // "Matematika"
            $table->string('kode')->nullable();
            // Kelompok mapel Kurikulum Merdeka
            $table->enum('kelompok', ['Umum', 'Kejuruan', 'Pilihan', 'Muatan Lokal'])->default('Umum');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapel');
    }
};
