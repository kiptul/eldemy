<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Purchase;
use App\Services\CourseAccessService;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function __construct(private readonly CourseAccessService $access)
    {
    }

    public function index(Request $request)
    {
        $query = Course::kursus()
            ->with('instructor:id,name')
            ->withCount('materials')
            ->withCount(['purchases as purchases_count' => fn ($purchase) => $purchase->paid()])
            ->latest();

        $user = $request->user('sanctum');
        if ($user) {
            $ownedCourseIds = Purchase::query()
                ->where('user_id', $user->id)
                ->paid()
                ->pluck('course_id');

            $query->whereNotIn('id', $ownedCourseIds);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar kursus.',
            'data' => $query->get(),
        ]);
    }

    public function show(Request $request, int $id)
    {
        $course = Course::kursus()
            ->with('instructor:id,name,avatar_url')
            ->withCount('materials')
            ->withCount(['purchases as purchases_count' => fn ($purchase) => $purchase->paid()])
            ->findOrFail($id);

        $user = $request->user('sanctum');
        $hasAccess = $user ? $this->access->canLearn($user, $course) : false;

        if ($hasAccess) {
            $course->load('materials');
        } else {
            $course->load(['materials' => fn ($query) => $query
                ->select(['id', 'course_id', 'title', 'type', 'duration', 'order'])]);
        }

        return response()->json([
            'success' => true,
            'data' => $course,
            'has_purchased' => $hasAccess,
            'has_access' => $hasAccess,
        ]);
    }
}
