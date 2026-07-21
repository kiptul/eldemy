<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mapel extends Model
{
    protected $table = 'mapel';

    protected $fillable = ['nama', 'kode', 'kelompok', 'kkm'];

    // Mapel ini diajarkan di kelas-kelas mana saja (tiap course = 1 kelas)
    public function courses()
    {
        return $this->hasMany(Course::class, 'mapel_id');
    }
}
