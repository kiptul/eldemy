<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas', function (Blueprint $table) {
            $table->id();
            // course = mapel-di-kelas. Tugas diberikan guru untuk mapel di kelas tsb.
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            // Bentuk pengumpulan bebas: File / Teks / Link / Bebas (siswa boleh pilih)
            $table->enum('tipe', ['File', 'Teks', 'Link', 'Bebas'])->default('File');
            $table->dateTime('tenggat')->nullable();
            $table->string('lampiran')->nullable(); // file dari guru (soal/instruksi)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas');
    }
};
