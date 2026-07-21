<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = ['nama', 'tingkat', 'jurusan_id', 'tahun_ajaran_id', 'wali_kelas_id'];

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function waliKelas()
    {
        return $this->belongsTo(User::class, 'wali_kelas_id');
    }

    // Semua siswa di kelas ini
    public function siswa()
    {
        return $this->hasMany(User::class, 'kelas_id');
    }

    // Semua mapel (course = mapel-di-kelas) di kelas ini
    public function courses()
    {
        return $this->hasMany(Course::class, 'kelas_id');
    }
}
