<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Models\Purchase;

class LandingPageController extends Controller
{
    public function index()
    {
        $courses = Course::kursus()->with('instructor:id,name')
            ->withCount('purchases')
            ->orderBy('created_at', 'desc')
            ->take(12)
            ->get();

        $stats = [
            'courses' => Course::kursus()->count(),
            'students' => User::whereIn('role', [User::ROLE_PESERTA, User::ROLE_SISWA])->count(),
            'instructors' => User::where('role', User::ROLE_INSTRUKTUR)->count(),
            'transactions' => Purchase::paid()->count(),
        ];

        return view('public.landing', compact('courses', 'stats'));
    }

}
