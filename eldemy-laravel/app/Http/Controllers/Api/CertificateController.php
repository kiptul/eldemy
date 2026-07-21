<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Notification;
use App\Models\Progress;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\User;
use App\Services\CourseAccessService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CertificateController extends Controller
{
    public function __construct(private readonly CourseAccessService $access)
    {
    }

    public function show(Request $request, int $courseId)
    {
        $user = $request->user();
        $course = Course::kursus()->findOrFail($courseId);
        $this->access->ensureCanLearn($user, $course);

        $certificate = Certificate::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if (!$certificate) {
            if ($message = $this->eligibilityError($user, $course)) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            $certificate = $this->issueCertificate($user, $course);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sertifikat tersedia.',
            'data' => $certificate,
        ]);
    }

    public function downloadPdf(Request $request, int $courseId)
    {
        $user = $request->user();
        $course = Course::kursus()->findOrFail($courseId);
        $this->access->ensureCanLearn($user, $course);

        $certificate = Certificate::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if (!$certificate) {
            if ($message = $this->eligibilityError($user, $course)) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            $certificate = $this->issueCertificate($user, $course);
        }

        // Template ikut ter-deploy via .cpanel.yml (folder resources/), jadi tidak
        // hilang seperti storage/. Fallback ke lokasi storage lama bila ada.
        $templatePath = resource_path('certificates/new_cert.png');
        if (!is_file($templatePath)) {
            $templatePath = storage_path('app/certificates/new_cert.png');
        }
        abort_unless(is_file($templatePath), 503, 'Template sertifikat belum tersedia.');

        $imageSrc = 'data:image/png;base64,'.base64_encode((string) file_get_contents($templatePath));
        $studentName = htmlspecialchars($user->name ?: 'Peserta', ENT_QUOTES, 'UTF-8');
        $courseTitle = htmlspecialchars($course->title, ENT_QUOTES, 'UTF-8');
        $certificateNumber = htmlspecialchars($certificate->certificate_number, ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<!doctype html>
<html><head><meta charset="utf-8"><style>
@page{margin:0;size:297mm 210mm}html,body{margin:0;width:297mm;height:210mm}.page{position:relative;width:297mm;height:210mm;overflow:hidden}.page img{position:absolute;inset:0;width:297mm;height:210mm}.name,.course,.number{position:absolute;left:0;width:297mm;text-align:center;z-index:2}.name{top:94mm;font:italic bold 32pt "Times New Roman";color:#bd9136}.course{top:121mm;font:700 16pt Arial;color:#292524}.number{top:177mm;font:10pt Arial;color:#57534e}
</style></head><body><div class="page"><img src="{$imageSrc}" alt=""><div class="name">{$studentName}</div><div class="course">{$courseTitle}</div><div class="number">{$certificateNumber}</div></div></body></html>
HTML;

        $pdf = Pdf::loadHTML($html)
            ->setPaper([0, 0, 841.89, 595.28], 'landscape')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('dpi', 150);

        $filename = 'Sertifikat_'.Str::slug($course->title).'_'.Str::slug($user->name).'.pdf';

        return $pdf->download($filename);
    }

    private function eligibilityError(User $user, Course $course): ?string
    {
        $materialIds = CourseMaterial::where('course_id', $course->id)->pluck('id');
        if ($materialIds->isEmpty()) {
            return 'Kursus ini belum memiliki materi yang dapat diselesaikan.';
        }

        $completedCount = Progress::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('is_completed', true)
            ->whereIn('course_material_id', $materialIds)
            ->distinct('course_material_id')
            ->count('course_material_id');

        if ($completedCount < $materialIds->count()) {
            return 'Selesaikan seluruh materi sebelum menerbitkan sertifikat.';
        }

        foreach (Quiz::where('course_id', $course->id)->get() as $quiz) {
            $bestScore = QuizAnswer::where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->max('score');

            if ($bestScore === null || $bestScore < (int) ($quiz->min_score ?? 0)) {
                return 'Luluskan seluruh kuis sebelum menerbitkan sertifikat.';
            }
        }

        return null;
    }

    private function issueCertificate(User $user, Course $course): Certificate
    {
        return DB::transaction(function () use ($user, $course) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $existing = Certificate::where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->first();
            if ($existing) {
                return $existing;
            }

            $certificate = Certificate::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'certificate_number' => 'CERT-'.strtoupper((string) Str::ulid()),
            ]);

            Notification::send(
                $user->id,
                'certificate',
                'Sertifikat diterbitkan',
                'Sertifikat kursus "'.$course->title.'" sudah tersedia.',
                ['course_id' => $course->id, 'certificate_number' => $certificate->certificate_number]
            );

            return $certificate;
        });
    }
}
