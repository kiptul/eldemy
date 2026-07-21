<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Progress;
use App\Models\CourseMaterial;
use App\Models\Course;
use App\Services\CourseAccessService;

class ProgressController extends Controller
{
    public function __construct(private readonly CourseAccessService $access)
    {
    }

    public function markAsCompleted(Request $request, $material_id)
    {
        $user = $request->user();

        $material = CourseMaterial::with('course')->findOrFail($material_id);
        $this->access->ensureCanLearn($user, $material->course);

        Progress::updateOrCreate(
            [
                'user_id' => $user->id,
                'course_id' => $material->course_id,
                'course_material_id' => $material->id,
            ],
            [
                'is_completed' => true
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil ditandai selesai'
        ]);
    }

    public function checkProgress(Request $request, $course_id)
    {
        $user = $request->user();
        $course = Course::findOrFail($course_id);
        $this->access->ensureCanLearn($user, $course);

        $totalMaterials = CourseMaterial::where('course_id', $course_id)->count();

        if ($totalMaterials === 0) {
            return response()->json([
                'success' => true,
                'percentage' => 0,
                'completed_materials' => []
            ]);
        }

        $completedMaterials = Progress::where('user_id', $user->id)
            ->where('course_id', $course_id)
            ->where('is_completed', true)
            ->pluck('course_material_id');

        $percentage = ($completedMaterials->count() === $totalMaterials) ? 100 : floor(($completedMaterials->count() / $totalMaterials) * 100);

        return response()->json([
            'success' => true,
            'percentage' => $percentage,
            'completed_materials' => $completedMaterials
        ]);
    }
}
