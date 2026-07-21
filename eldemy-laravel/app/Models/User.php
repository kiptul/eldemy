<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_INSTRUKTUR = 'instruktur';
    public const ROLE_GURU = 'guru';
    public const ROLE_SISWA = 'siswa';
    public const ROLE_PESERTA = 'peserta';

    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_INSTRUKTUR,
        self::ROLE_GURU,
        self::ROLE_SISWA,
        self::ROLE_PESERTA,
    ];

    public const WEB_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_INSTRUKTUR,
        self::ROLE_GURU,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'nickname',
        'username',
        'email',
        'password',
        'role',
        'google_id',
        'apple_id',
        'avatar_url',
        // Field sekolah
        'nis',
        'nip',
        'tanggal_lahir',
        'kelas_id',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tanggal_lahir' => 'date',
            'must_change_password' => 'boolean',
        ];
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isInstruktur(): bool
    {
        return $this->role === self::ROLE_INSTRUKTUR;
    }

    public function isGuru(): bool
    {
        return $this->role === self::ROLE_GURU;
    }

    public function isSiswa(): bool
    {
        return $this->role === self::ROLE_SISWA;
    }

    public function isPeserta(): bool
    {
        return $this->role === self::ROLE_PESERTA;
    }

    public function canAccessWebDashboard(): bool
    {
        return in_array($this->role, self::WEB_ROLES, true);
    }
    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    // ===== Relasi sekolah =====

    // Kelas yang ditempati siswa
    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    // Kelas yang diwalikan (guru wali kelas)
    public function kelasWali()
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    // Mapel yang diampu guru ini (course = mapel-di-kelas)
    public function mapelDiampu()
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function getAvatarUrlAttribute($value)
    {
        if (!$value) {
            return null; // Akan fallback ke default avatar di frontend
        }

        // Jika sudah berupa URL lengkap (misalnya dari Google), kembalikan apa adanya
        if (str_starts_with($value, 'http')) {
            return $value;
        }

        $host = request()->getSchemeAndHttpHost();

        // Format baru: uploads/avatars/filename.jpg (langsung di folder public)
        if (str_starts_with($value, 'uploads/')) {
            return $host . '/' . $value;
        }

        // Format lama: avatars/filename.jpg (di storage, lewat API endpoint)
        return $host . '/api/user/avatar/' . basename($value);
    }
}
