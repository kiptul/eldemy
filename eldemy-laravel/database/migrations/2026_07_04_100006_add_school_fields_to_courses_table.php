<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * courses direframe jadi "mapel yang diampu guru di sebuah kelas".
     * instructor_id = guru pengampu (sudah ada). Tambahkan relasi mapel & kelas.
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('mapel_id')->nullable()->after('instructor_id')->constrained('mapel')->nullOnDelete();
            $table->foreignId('kelas_id')->nullable()->after('mapel_id')->constrained('kelas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mapel_id');
            $table->dropConstrainedForeignId('kelas_id');
        });
    }
};
