<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CourseManagementController extends Controller
{
    private function checkInstructor()
    {
        if (!in_array(Auth::user()->role, [User::ROLE_INSTRUKTUR, User::ROLE_ADMIN], true)) {
            abort(403, 'Akses ditolak. Anda bukan Instruktur.');
        }
    }

    public function index()
    {
        $this->checkInstructor();
        $courses = Course::kursus()->milikPengelola()->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $courses
        ]);
    }
    public function store(Request $request)
    {
        $this->checkInstructor();

        $request->validate([
            'title' => 'required_without:name|string|max:255',
            'name' => 'required_without:title|string|max:255',
            'description' => 'required|string',
            'base_price' => 'required_without:price|numeric|min:0',
            'price' => 'required_without:base_price|numeric|min:0',
        ]);

        $course = Course::create([
            'tipe' => 'kursus',
            'instructor_id' => Auth::id(),
            'title' => $request->title ?? $request->name,
            'description' => $request->description,
            'base_price' => $request->base_price ?? $request->price,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kursus berhasil dibuat!',
            'data' => $course
        ]);
    }

    public function update(Request $request, $id)
    {
        $this->checkInstructor();

        $request->validate([
            'title' => 'required_without:name|string|max:255',
            'name' => 'required_without:title|string|max:255',
            'description' => 'required|string',
            'base_price' => 'required_without:price|numeric|min:0',
            'price' => 'required_without:base_price|numeric|min:0',
        ]);

        $course = Course::kursus()->where('id', $id)->milikPengelola()->firstOrFail();

        $course->update([
            'title' => $request->title ?? $request->name,
            'description' => $request->description,
            'base_price' => $request->base_price ?? $request->price,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kursus berhasil diperbarui!',
            'data' => $course
        ]);
    }

    public function destroy($id)
    {
        $this->checkInstructor();

        $course = Course::kursus()->where('id', $id)->milikPengelola()->firstOrFail();
        $course->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kursus berhasil dihapus!'
        ]);
    }
}
