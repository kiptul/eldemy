<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumpulan_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_id')->constrained('tugas')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->text('konten_teks')->nullable(); // jawaban berupa teks
            $table->string('file_path')->nullable(); // jawaban berupa file
            $table->string('link')->nullable();       // jawaban berupa link
            $table->integer('nilai')->nullable();     // dinilai guru (0-100)
            $table->text('feedback')->nullable();
            $table->enum('status', ['Dikumpulkan', 'Dinilai', 'Terlambat'])->default('Dikumpulkan');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['tugas_id', 'siswa_id']); // 1 siswa 1 pengumpulan per tugas
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumpulan_tugas');
    }
};
