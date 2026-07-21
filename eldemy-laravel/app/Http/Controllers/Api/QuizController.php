<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Services\CourseAccessService;

class QuizController extends Controller
{
    public function __construct(private readonly CourseAccessService $access)
    {
    }

    /**
     * Get quiz for a course (legacy endpoint)
     */
    public function show(Request $request, $course_id)
    {
        $course = Course::findOrFail($course_id);
        $this->access->ensureCanLearn($request->user(), $course);

        $quiz = Quiz::where('course_id', $course_id)->first();

        if (!$quiz) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis belum tersedia untuk kursus ini.'
            ], 404);
        }

        $questionsForStudent = collect($quiz->questions)->map(function ($q) {
            unset($q['correct_answer']);
            return $q;
        });

        $user = $request->user();
        $bestScore = QuizAnswer::where('quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->max('score');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'duration' => $quiz->duration ?? 0,
                'min_score' => $quiz->min_score ?? 0,
                'questions' => $questionsForStudent,
                'best_score' => $bestScore,
            ]
        ]);
    }

    /**
     * Get quiz for a specific material (per-kurikulum)
     */
    public function showByMaterial(Request $request, $material_id)
    {
        $material = CourseMaterial::with('course')->findOrFail($material_id);
        $this->access->ensureCanLearn($request->user(), $material->course);

        $quiz = Quiz::where('course_material_id', $material_id)->first();

        if (!$quiz) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis belum tersedia untuk materi ini.'
            ], 404);
        }

        $questionsForStudent = collect($quiz->questions)->map(function ($question) {
            unset($question['correct_answer']);
            return $question;
        })->values();

        $user = $request->user();
        $attempts = QuizAnswer::where('quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get(['score', 'created_at']);
        
        $bestScore = $attempts->max('score');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'duration' => $quiz->duration ?? 0,
                'min_score' => $quiz->min_score ?? 0,
                'total_questions' => count($quiz->questions ?? []),
                'questions' => $questionsForStudent,
                'best_score' => $bestScore,
                'attempts' => $attempts
            ]
        ]);
    }

    /**
     * Submit quiz answers — unlimited attempts, saves highest score
     */
    public function submit(Request $request, $quiz_id)
    {
        $user = $request->user();
        $quiz = Quiz::with('course')->findOrFail($quiz_id);
        $this->access->ensureCanLearn($user, $quiz->course);

        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable', 'string', 'max:1000'],
        ]);
        $userAnswers = $validated['answers'];

        $totalQuestions = count($quiz->questions);
        $correctCount = 0;

        foreach ($quiz->questions as $index => $question) {
            if (!isset($userAnswers[$index])) continue;

            $options = $question['options'] ?? [];
            // Bandingkan berdasarkan INDEX opsi (huruf/posisi), bukan teks — teks
            // opsi bisa kembar (mis. semuanya ".") sehingga cocok-teks salah menilai benar.
            $userIndex = $this->resolveOptionIndex($userAnswers[$index], $options);
            $correctIndex = $this->resolveOptionIndex($question['correct_answer'] ?? null, $options);

            if ($userIndex !== null && $correctIndex !== null && $userIndex === $correctIndex) {
                $correctCount++;
            }
        }

        $score = ($totalQuestions > 0) ? round(($correctCount / $totalQuestions) * 100) : 0;

        // Simpan jawaban (setiap attempt disimpan)
        QuizAnswer::create([
            'quiz_id' => $quiz->id,
            'user_id' => $user->id,
            'score' => $score,
            'answers_data' => $userAnswers
        ]);

        // Ambil best score
        $bestScore = QuizAnswer::where('quiz_id', $quiz->id)
            ->where('user_id', $user->id)
            ->max('score');

        $passed = $score >= ($quiz->min_score ?? 0);

        return response()->json([
            'success' => true,
            'message' => $passed ? 'Selamat! Anda lulus kuis ini.' : 'Kuis selesai. Anda belum mencapai nilai minimum.',
            'score' => $score,
            'best_score' => $bestScore,
            'correct_count' => $correctCount,
            'total_questions' => $totalQuestions,
            'min_score' => $quiz->min_score ?? 0,
            'passed' => $passed
        ]);
    }

    /**
     * Cek satu jawaban untuk feedback instan per-soal.
     * Jawaban benar tetap tidak pernah dikirim ke client saat memuat kuis
     * (di-unset pada show/showByMaterial); kunci hanya dibuka di sini setelah
     * siswa benar-benar memilih, per-soal.
     */
    public function checkAnswer(Request $request, $quiz_id)
    {
        $user = $request->user();
        $quiz = Quiz::with('course')->findOrFail($quiz_id);
        $this->access->ensureCanLearn($user, $quiz->course);

        $validated = $request->validate([
            'question_index' => ['required', 'integer', 'min:0'],
            'answer' => ['required', 'string', 'max:1000'],
        ]);

        $questions = $quiz->questions ?? [];
        $qi = $validated['question_index'];
        if (!isset($questions[$qi])) {
            return response()->json([
                'success' => false,
                'message' => 'Soal tidak ditemukan.'
            ], 404);
        }

        $question = $questions[$qi];
        $options = $question['options'] ?? [];

        // Bandingkan berdasarkan INDEX opsi (huruf/posisi), bukan teks — teks opsi
        // bisa kembar sehingga cocok-teks salah menilai benar. Konsisten dgn submit().
        $userIndex = $this->resolveOptionIndex($validated['answer'], $options);
        $correctIndex = $this->resolveOptionIndex($question['correct_answer'] ?? null, $options);
        $isCorrect = $userIndex !== null && $correctIndex !== null && $userIndex === $correctIndex;

        $letters = ['A', 'B', 'C', 'D'];

        return response()->json([
            'success' => true,
            'is_correct' => $isCorrect,
            'correct_index' => $correctIndex,
            'correct_letter' => ($correctIndex !== null && isset($letters[$correctIndex])) ? $letters[$correctIndex] : null,
        ]);
    }

    /**
     * Ubah sebuah jawaban menjadi INDEX opsi (0-3).
     * Mendukung jawaban berupa huruf (A-D) maupun teks opsi. Perbandingan
     * berbasis index menghindari salah-nilai saat teks opsi kembar.
     */
    private function resolveOptionIndex($answer, array $options): ?int
    {
        if ($answer === null) {
            return null;
        }
        $letterMap = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3];
        if (is_string($answer) && array_key_exists($answer, $letterMap)) {
            return $letterMap[$answer];
        }
        $idx = array_search($answer, $options, true);
        return $idx === false ? null : $idx;
    }
}
