<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Kelas;
use App\Models\Purchase;
use App\Models\User;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'siswa' => User::where('role', User::ROLE_SISWA)->count(),
            'guru' => User::where('role', User::ROLE_GURU)->count(),
            'instruktur' => User::whereIn('role', [User::ROLE_INSTRUKTUR, 'instructor'])->count(),
            'peserta' => User::whereIn('role', [User::ROLE_PESERTA, 'student'])->count(),
            'kelas' => Kelas::count(),
            'mapel' => Course::tipeMapel()->count(),
            'kursus' => Course::kursus()->count(),
            'transaksi' => Purchase::paid()->count(),
        ];

        $kelasRingkas = Kelas::withCount('siswa')->with('jurusan')->orderBy('tingkat')->orderBy('nama')->get();
        $userBaru = User::latest()->take(6)->get(['id', 'name', 'email', 'role', 'created_at']);
        $mapelAktif = Course::tipeMapel()
            ->with(['mapel:id,nama,kelompok', 'kelas.jurusan', 'guru:id,name'])
            ->withCount(['materials', 'tugas', 'quizzes'])
            ->latest()
            ->take(8)
            ->get();
        $transaksiTerbaru = Purchase::with(['user:id,name,email', 'course:id,title'])
            ->paid()
            ->latest()
            ->take(6)
            ->get();

        return view('admin.dashboard', compact('stats', 'kelasRingkas', 'userBaru', 'mapelAktif', 'transaksiTerbaru'));
    }
}
