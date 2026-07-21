<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan data produksi lama (DB eldemy_prod hasil import dump cPanel)
 * ke skema baru eldemy_sekolah TANPA menimpa data yang sudah ada.
 *
 * - ID di-remap (auto increment baru), relasi diikat ulang lewat peta ID.
 * - Idempotent: dijalankan ulang tidak menggandakan data
 *   (users match by email, courses by judul+instruktur, purchases by order_id, dst).
 *
 * Pakai: php artisan selaras:produksi [--dry]
 */
class SelarasProduksi extends Command
{
    protected $signature = 'selaras:produksi {--dry : Hanya hitung, tidak menulis}';
    protected $description = 'Impor data marketplace produksi lama dari DB eldemy_prod ke skema baru';

    private array $petaUser = [];
    private array $petaCourse = [];
    private array $petaMaterial = [];
    private array $petaQuiz = [];
    private array $statistik = [];

    public function handle(): int
    {
        config(['database.connections.prod' => [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => 'eldemy_prod',
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ]]);

        $prod = DB::connection('prod');
        $dry = (bool) $this->option('dry');

        $this->selarasUsers($prod, $dry);
        $this->selarasCourses($prod, $dry);
        $this->selarasMaterials($prod, $dry);
        $this->selarasQuizzes($prod, $dry);
        $this->selarasPurchases($prod, $dry);
        $this->selarasCertificates($prod, $dry);
        $this->selarasProgress($prod, $dry);
        $this->selarasQuizAnswers($prod, $dry);

        $this->newLine();
        $this->table(['Tabel', 'Masuk baru', 'Sudah ada (skip)'], collect($this->statistik)
            ->map(fn ($s, $t) => [$t, $s['baru'], $s['skip']])->values()->all());

        if ($dry) {
            $this->warn('MODE DRY — tidak ada yang ditulis.');
        }

        return self::SUCCESS;
    }

    private function catat(string $tabel, bool $baru): void
    {
        $this->statistik[$tabel] ??= ['baru' => 0, 'skip' => 0];
        $this->statistik[$tabel][$baru ? 'baru' : 'skip']++;
    }

    private function selarasUsers($prod, bool $dry): void
    {
        foreach ($prod->table('users')->orderBy('id')->get() as $u) {
            $lokal = DB::table('users')->where('email', $u->email)->first();
            if ($lokal) {
                $this->petaUser[$u->id] = $lokal->id;
                $this->catat('users', false);
                continue;
            }
            // Username unik — kalau sudah dipakai user lokal lain, beri sufiks
            $username = $u->username;
            if ($username) {
                $dasar = $username;
                $n = 1;
                while (DB::table('users')->where('username', $username)->exists()) {
                    $username = $dasar . '-' . (++$n);
                }
            }

            $data = [
                'name' => $u->name,
                'nickname' => $u->nickname,
                'username' => $username,
                'email' => $u->email,
                'email_verified_at' => $u->email_verified_at,
                'password' => $u->password, // hash bcrypt tetap valid
                'google_id' => $u->google_id,
                'apple_id' => $u->apple_id,
                'role' => match ($u->role) {
                    'admin' => User::ROLE_ADMIN,
                    'guru' => User::ROLE_GURU,
                    'siswa' => User::ROLE_SISWA,
                    'instructor' => User::ROLE_INSTRUKTUR,
                    'instruktur' => User::ROLE_INSTRUKTUR,
                    'student', 'peserta' => User::ROLE_PESERTA,
                    default => User::ROLE_PESERTA,
                },
                'avatar_url' => $u->avatar_url,
                'created_at' => $u->created_at,
                'updated_at' => $u->updated_at,
            ];
            $this->petaUser[$u->id] = $dry ? -1 : DB::table('users')->insertGetId($data);
            $this->catat('users', true);
        }
    }

    private function selarasCourses($prod, bool $dry): void
    {
        foreach ($prod->table('courses')->orderBy('id')->get() as $c) {
            $instructorId = $this->petaUser[$c->instructor_id] ?? null;
            $lokal = DB::table('courses')
                ->where('title', $c->title)
                ->where('tipe', 'kursus')
                ->when($instructorId, fn ($q) => $q->where('instructor_id', $instructorId))
                ->first();
            if ($lokal) {
                $this->petaCourse[$c->id] = $lokal->id;
                $this->catat('courses', false);
                continue;
            }
            $data = [
                'tipe' => 'kursus',
                'instructor_id' => $instructorId,
                'title' => $c->title,
                'description' => $c->description,
                'skill_level' => $c->skill_level ?: 'UMUM',
                'category' => $c->category,
                'thumbnail' => $c->thumbnail,
                'base_price' => $c->base_price,
                'created_at' => $c->created_at,
                'updated_at' => $c->updated_at,
            ];
            $this->petaCourse[$c->id] = $dry ? -1 : DB::table('courses')->insertGetId($data);
            $this->catat('courses', true);
        }
    }

    private function selarasMaterials($prod, bool $dry): void
    {
        foreach ($prod->table('course_materials')->orderBy('id')->get() as $m) {
            $courseId = $this->petaCourse[$m->course_id] ?? null;
            if (!$courseId) continue;
            $lokal = DB::table('course_materials')
                ->where('course_id', $courseId)
                ->where('title', $m->title)
                ->where('order', $m->order)
                ->first();
            if ($lokal) {
                $this->petaMaterial[$m->id] = $lokal->id;
                $this->catat('course_materials', false);
                continue;
            }
            $data = [
                'course_id' => $courseId,
                'title' => $m->title,
                'type' => $m->type,
                'content' => $m->content,
                'duration' => $m->duration,
                'order' => $m->order,
                'created_at' => $m->created_at,
                'updated_at' => $m->updated_at,
            ];
            $this->petaMaterial[$m->id] = $dry ? -1 : DB::table('course_materials')->insertGetId($data);
            $this->catat('course_materials', true);
        }
    }

    private function selarasQuizzes($prod, bool $dry): void
    {
        foreach ($prod->table('quizzes')->orderBy('id')->get() as $q) {
            $courseId = $this->petaCourse[$q->course_id] ?? null;
            if (!$courseId) continue;
            $materialId = $q->course_material_id ? ($this->petaMaterial[$q->course_material_id] ?? null) : null;
            $lokal = DB::table('quizzes')
                ->where('course_id', $courseId)
                ->where('title', $q->title)
                ->when($materialId, fn ($qq) => $qq->where('course_material_id', $materialId))
                ->first();
            if ($lokal) {
                $this->petaQuiz[$q->id] = $lokal->id;
                $this->catat('quizzes', false);
                continue;
            }
            $data = [
                'course_id' => $courseId,
                'course_material_id' => $materialId,
                'title' => $q->title,
                'duration' => $q->duration,
                'min_score' => $q->min_score,
                'questions' => $q->questions,
                'created_at' => $q->created_at,
                'updated_at' => $q->updated_at,
            ];
            $this->petaQuiz[$q->id] = $dry ? -1 : DB::table('quizzes')->insertGetId($data);
            $this->catat('quizzes', true);
        }
    }

    private function selarasPurchases($prod, bool $dry): void
    {
        foreach ($prod->table('purchases')->orderBy('id')->get() as $p) {
            $userId = $this->petaUser[$p->user_id] ?? null;
            $courseId = $this->petaCourse[$p->course_id] ?? null;
            if (!$userId || !$courseId) continue;
            if (DB::table('purchases')->where('order_id', $p->order_id)->exists()) {
                $this->catat('purchases', false);
                continue;
            }
            if (!$dry) {
                DB::table('purchases')->insert([
                    'user_id' => $userId,
                    'course_id' => $courseId,
                    'order_id' => $p->order_id,
                    'snap_token' => $p->snap_token,
                    'amount' => $p->amount,
                    'status' => $p->status,
                    'payment_type' => $p->payment_type,
                    'created_at' => $p->created_at,
                    'updated_at' => $p->updated_at,
                ]);
            }
            $this->catat('purchases', true);
        }
    }

    private function selarasCertificates($prod, bool $dry): void
    {
        foreach ($prod->table('certificates')->orderBy('id')->get() as $c) {
            $userId = $this->petaUser[$c->user_id] ?? null;
            $courseId = $this->petaCourse[$c->course_id] ?? null;
            if (!$userId || !$courseId) continue;
            if (DB::table('certificates')->where('certificate_number', $c->certificate_number)->exists()) {
                $this->catat('certificates', false);
                continue;
            }
            if (!$dry) {
                DB::table('certificates')->insert([
                    'user_id' => $userId,
                    'course_id' => $courseId,
                    'certificate_number' => $c->certificate_number,
                    'created_at' => $c->created_at,
                    'updated_at' => $c->updated_at,
                ]);
            }
            $this->catat('certificates', true);
        }
    }

    private function selarasProgress($prod, bool $dry): void
    {
        foreach ($prod->table('progress')->orderBy('id')->get() as $p) {
            $userId = $this->petaUser[$p->user_id] ?? null;
            $courseId = $this->petaCourse[$p->course_id] ?? null;
            $materialId = $this->petaMaterial[$p->course_material_id] ?? null;
            if (!$userId || !$courseId || !$materialId) continue;
            $ada = DB::table('progress')
                ->where('user_id', $userId)
                ->where('course_material_id', $materialId)
                ->exists();
            if ($ada) {
                $this->catat('progress', false);
                continue;
            }
            if (!$dry) {
                DB::table('progress')->insert([
                    'user_id' => $userId,
                    'course_id' => $courseId,
                    'course_material_id' => $materialId,
                    'is_completed' => $p->is_completed,
                    'created_at' => $p->created_at,
                    'updated_at' => $p->updated_at,
                ]);
            }
            $this->catat('progress', true);
        }
    }

    private function selarasQuizAnswers($prod, bool $dry): void
    {
        foreach ($prod->table('quiz_answers')->orderBy('id')->get() as $a) {
            $quizId = $this->petaQuiz[$a->quiz_id] ?? null;
            $userId = $this->petaUser[$a->user_id] ?? null;
            if (!$quizId || !$userId) continue;
            $ada = DB::table('quiz_answers')
                ->where('quiz_id', $quizId)
                ->where('user_id', $userId)
                ->where('score', $a->score)
                ->where('created_at', $a->created_at)
                ->exists();
            if ($ada) {
                $this->catat('quiz_answers', false);
                continue;
            }
            if (!$dry) {
                DB::table('quiz_answers')->insert([
                    'quiz_id' => $quizId,
                    'user_id' => $userId,
                    'score' => $a->score,
                    'answers_data' => $a->answers_data,
                    'created_at' => $a->created_at,
                    'updated_at' => $a->updated_at,
                ]);
            }
            $this->catat('quiz_answers', true);
        }
    }
}
