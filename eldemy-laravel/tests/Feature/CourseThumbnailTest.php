<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseThumbnailTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_can_replace_course_thumbnail(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('thumbnails/old.jpg', 'old image');

        $instructor = User::factory()->create(['role' => User::ROLE_INSTRUKTUR]);
        $course = $this->createCourse($instructor, 'thumbnails/old.jpg');

        $response = $this->actingAs($instructor)->put(
            route('instructor.courses.update', $course->id),
            [
                'title' => $course->title,
                'description' => $course->description,
                'skill_level' => $course->skill_level,
                'category' => $course->category,
                'base_price' => $course->base_price,
                'thumbnail' => UploadedFile::fake()->image('cover.jpg', 1200, 675)->size(1024),
            ]
        );

        $response->assertRedirect(route('instructor.courses.index'));

        $thumbnailPath = $course->refresh()->getRawOriginal('thumbnail');
        $this->assertStringStartsWith('thumbnails/', $thumbnailPath);
        $this->assertNotSame('thumbnails/old.jpg', $thumbnailPath);
        Storage::disk('public')->assertExists($thumbnailPath);
        Storage::disk('public')->assertMissing('thumbnails/old.jpg');
    }

    public function test_thumbnail_is_served_when_public_storage_symlink_is_unavailable(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('thumbnails/cover.jpg', 'image content');

        $response = $this->get('/storage/thumbnails/cover.jpg');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('max-age=31536000', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
    }

    private function createCourse(User $instructor, ?string $thumbnail): Course
    {
        return Course::create([
            'tipe' => 'kursus',
            'instructor_id' => $instructor->id,
            'title' => 'Kursus dengan cover',
            'description' => 'Deskripsi kursus untuk pengujian upload cover.',
            'skill_level' => 'UMUM',
            'category' => 'Umum',
            'base_price' => 50000,
            'thumbnail' => $thumbnail,
        ]);
    }
}
