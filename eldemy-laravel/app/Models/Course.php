<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Course extends Model
{
    use HasFactory;
    protected $fillable = [
        'tipe', // 'kursus' (marketplace) | 'mapel' (LMS)
        'instructor_id', // = guru pengampu
        'mapel_id',
        'kelas_id',
        'title',
        'description',
        'skill_level',
        'category',
        'thumbnail',
        'base_price',
    ];

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    // Alias instructor untuk konteks sekolah
    public function guru()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tugas()
    {
        return $this->hasMany(Tugas::class);
    }

    public function materials()
    {
        return $this->hasMany(CourseMaterial::class)->orderBy('order', 'asc');
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class);
    }

    public function scopeKursus($query) { return $query->where('tipe', 'kursus'); }
    public function scopeTipeMapel($query) { return $query->where('tipe', 'mapel'); }

    /**
     * Batasi ke course milik user yang login — KECUALI admin, yang punya
     * akses penuh ke semua course (materi, tugas, video, kuis).
     */
    public function scopeMilikPengelola($query)
    {
        $u = Auth::user();
        if ($u && $u->role === 'admin') {
            return $query;
        }
        return $query->where('instructor_id', Auth::id());
    }

    public function getThumbnailAttribute($value)
    {
        if ($value) {
            if (str_starts_with($value, 'http')) {
                return $value;
            }
            return asset('storage/' . $value);
        }
        return null;
    }
}