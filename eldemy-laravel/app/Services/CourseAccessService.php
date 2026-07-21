<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Purchase;
use App\Models\User;

class CourseAccessService
{
    public function canManage(User $user, Course $course): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($course->tipe === 'kursus') {
            return $user->isInstruktur() && $course->instructor_id === $user->id;
        }

        return $user->isGuru() && $course->instructor_id === $user->id;
    }

    public function canLearn(User $user, Course $course): bool
    {
        if ($this->canManage($user, $course)) {
            return true;
        }

        if ($course->tipe === 'mapel') {
            return $user->isSiswa()
                && $user->kelas_id !== null
                && $user->kelas_id === $course->kelas_id;
        }

        return Purchase::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->paid()
            ->exists();
    }

    public function ensureCanLearn(User $user, Course $course): void
    {
        abort_unless($this->canLearn($user, $course), 403, 'Anda tidak memiliki akses ke materi ini.');
    }
}
