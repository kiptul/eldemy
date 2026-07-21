<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    protected $table = 'tugas';

    protected $fillable = ['course_id', 'judul', 'deskripsi', 'tipe', 'tenggat', 'lampiran', 'buka_pengumpulan', 'tutup_pengumpulan'];

    protected $casts = [
        'tenggat' => 'datetime',
        'buka_pengumpulan' => 'datetime',
        'tutup_pengumpulan' => 'datetime',
    ];

    public function course() { return $this->belongsTo(Course::class); }
    public function pengumpulan() { return $this->hasMany(PengumpulanTugas::class); }
}