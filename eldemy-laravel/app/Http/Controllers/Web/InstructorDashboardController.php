<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class InstructorDashboardController extends Controller
{
    public function index()
    {
        abort_unless(in_array(Auth::user()->role, [User::ROLE_INSTRUKTUR, User::ROLE_ADMIN], true), 403);

        // 1. Total Kursus (admin: semua kursus; instruktur: miliknya)
        $totalCourses = Course::kursus()->milikPengelola()->count();

        // 2. Siswa Aktif (Unique users who bought courses)
        $activeStudents = Purchase::whereHas('course', function ($query) {
            $query->milikPengelola();
        })->paid()
            ->distinct('user_id')
            ->count('user_id');

        // 3. Omzet penjualan kursus. Ini gross dari transaksi sukses, belum dipotong fee/payment gateway.
        $grossRevenue = Purchase::whereHas('course', function ($query) {
            $query->milikPengelola();
        })->paid()
            ->sum('amount');

        // 4. Siswa Terbaru (Latest students)
        $recentStudents = User::whereHas('purchases', function ($query) {
            $query->whereHas('course', function ($q) {
                $q->milikPengelola();
            })->paid();
        })->with(['purchases' => function($query) {
             $query->whereHas('course', function ($q) {
                $q->milikPengelola();
            })->paid()->latest();
        }])->get()->sortByDesc(function($user) {
            return $user->purchases->first()->created_at ?? now();
        })->take(3);

        // 5. Data Grafik (Penjualan 7 hari terakhir)
        $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = \Carbon\Carbon::now()->subDays($i)->format('Y-m-d');
            $count = Purchase::whereHas('course', function ($query) {
                $query->milikPengelola();
            })->paid()
              ->whereDate('created_at', $date)
              ->count();
            $chartData[] = $count;
        }

        // Normalize chart data for SVG (0-100)
        $maxSales = max($chartData) > 0 ? max($chartData) : 1;
        $svgPoints = [];
        $width = 500;
        $height = 80; // keep padding for y
        $step = $width / 6;

        foreach ($chartData as $index => $value) {
            $x = $index * $step;
            $y = 100 - (($value / $maxSales) * $height) - 10; // invert Y for SVG, keep 10px padding
            $svgPoints[] = "$x,$y";
        }
        
        $pathD = "M0,100 "; // Start from bottom left for gradient
        if (count($svgPoints) > 0) {
            $pathD .= "L" . $svgPoints[0] . " ";
            for ($i = 1; $i < count($svgPoints); $i++) {
                 // Simple straight lines for now, or bezier if we calculate control points. Let's do simple lines.
                 $pathD .= "L" . $svgPoints[$i] . " ";
            }
        }
        $pathD .= "L500,100 Z"; // close path for gradient

        $lineD = "M" . implode(" L", $svgPoints); // For the stroke

        return view('instructor.dashboard', compact(
            'totalCourses',
            'activeStudents',
            'grossRevenue',
            'recentStudents',
            'svgPoints',
            'pathD',
            'lineD'
        ));
    }
}
