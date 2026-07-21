<?php

namespace Tests\Feature;

use App\Enums\PurchaseStatus;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Certificate;
use App\Models\Kelas;
use App\Models\Progress;
use App\Models\Purchase;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourseAccessSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_course_detail_does_not_leak_material_content(): void
    {
        [$course] = $this->createMarketplaceCourse();

        $response = $this->getJson('/api/courses/'.$course->id);

        $response->assertOk()
            ->assertJsonPath('has_access', false)
            ->assertJsonPath('data.materials.0.title', 'Lesson 1')
            ->assertJsonMissing(['content' => 'secret lesson']);
        $this->assertArrayNotHasKey('content', $response->json('data.materials.0'));
    }

    public function test_unpaid_participant_cannot_open_learning_endpoints(): void
    {
        [$course, $material, $quiz] = $this->createMarketplaceCourse();
        $participant = User::factory()->create(['role' => User::ROLE_PESERTA]);
        Sanctum::actingAs($participant);

        $this->postJson('/api/materials/'.$material->id.'/complete')->assertForbidden();
        $this->getJson('/api/courses/'.$course->id.'/quiz')->assertForbidden();
        $this->postJson('/api/quizzes/'.$quiz->id.'/submit', ['answers' => ['A']])->assertForbidden();
    }

    public function test_paid_participant_can_learn_without_receiving_correct_answers(): void
    {
        [$course, $material] = $this->createMarketplaceCourse();
        $participant = User::factory()->create(['role' => User::ROLE_PESERTA]);
        Purchase::create([
            'user_id' => $participant->id,
            'course_id' => $course->id,
            'order_id' => 'PAID-TEST',
            'amount' => 10000,
            'status' => PurchaseStatus::Paid->value,
        ]);
        Sanctum::actingAs($participant);

        $this->getJson('/api/courses/'.$course->id)
            ->assertOk()
            ->assertJsonPath('has_access', true)
            ->assertJsonPath('data.materials.0.content', 'secret lesson');

        $quizResponse = $this->getJson('/api/materials/'.$material->id.'/quiz')->assertOk();
        $quizResponse->assertJsonMissing(['correct_answer' => 'A']);
        $this->assertArrayNotHasKey('correct_answer', $quizResponse->json('data.questions.0'));
    }

    public function test_student_can_only_open_mapel_from_their_own_class(): void
    {
        $teacher = User::factory()->create(['role' => User::ROLE_GURU]);
        $classA = Kelas::create(['nama' => 'X A', 'tingkat' => 10]);
        $classB = Kelas::create(['nama' => 'X B', 'tingkat' => 10]);
        $student = User::factory()->create([
            'role' => User::ROLE_SISWA,
            'kelas_id' => $classA->id,
            'nis' => '10001',
        ]);
        $mapelA = $this->createCourse($teacher, 'mapel', $classA->id);
        $mapelB = $this->createCourse($teacher, 'mapel', $classB->id);
        Sanctum::actingAs($student);

        $this->getJson('/api/courses/'.$mapelA->id.'/progress')->assertOk();
        $this->getJson('/api/courses/'.$mapelB->id.'/progress')->assertForbidden();
    }

    public function test_certificate_download_does_not_accept_token_in_query_string(): void
    {
        [$course] = $this->createMarketplaceCourse();
        $user = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $token = $user->createToken('test')->plainTextToken;

        $this->get('/api/courses/'.$course->id.'/certificate/download?token='.urlencode($token))
            ->assertRedirect('/login');
    }

    public function test_certificate_requires_completed_materials_and_passing_quiz_score(): void
    {
        [$course, $material, $quiz] = $this->createMarketplaceCourse();
        $participant = User::factory()->create(['role' => User::ROLE_PESERTA]);
        Purchase::create([
            'user_id' => $participant->id,
            'course_id' => $course->id,
            'order_id' => 'CERT-ACCESS',
            'amount' => 10000,
            'status' => PurchaseStatus::Paid->value,
        ]);
        Progress::create([
            'user_id' => $participant->id,
            'course_id' => $course->id,
            'course_material_id' => $material->id,
            'is_completed' => true,
        ]);
        Sanctum::actingAs($participant);

        $this->getJson('/api/courses/'.$course->id.'/certificate')->assertForbidden();
        $this->assertDatabaseCount('certificates', 0);

        QuizAnswer::create([
            'quiz_id' => $quiz->id,
            'user_id' => $participant->id,
            'score' => 90,
            'answers_data' => ['A'],
        ]);

        $this->getJson('/api/courses/'.$course->id.'/certificate')
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseCount('certificates', 1);
        $this->assertInstanceOf(Certificate::class, Certificate::first());
    }

    /** @return array{Course, CourseMaterial, Quiz} */
    private function createMarketplaceCourse(): array
    {
        $instructor = User::factory()->create(['role' => User::ROLE_INSTRUKTUR]);
        $course = $this->createCourse($instructor, 'kursus');
        $material = CourseMaterial::create([
            'course_id' => $course->id,
            'title' => 'Lesson 1',
            'type' => 'module',
            'content' => 'secret lesson',
            'order' => 1,
        ]);
        $quiz = Quiz::create([
            'course_id' => $course->id,
            'course_material_id' => $material->id,
            'title' => 'Quiz 1',
            'duration' => 10,
            'min_score' => 70,
            'questions' => [[
                'question' => 'Correct option?',
                'options' => ['One', 'Two'],
                'correct_answer' => 'A',
            ]],
        ]);

        return [$course, $material, $quiz];
    }

    private function createCourse(User $owner, string $type, ?int $classId = null): Course
    {
        return Course::create([
            'tipe' => $type,
            'instructor_id' => $owner->id,
            'kelas_id' => $classId,
            'title' => $type === 'kursus' ? 'Secure Course' : 'Secure Subject',
            'description' => 'Test description',
            'skill_level' => 'UMUM',
            'category' => 'Test',
            'base_price' => $type === 'kursus' ? 10000 : 0,
        ]);
    }
}
