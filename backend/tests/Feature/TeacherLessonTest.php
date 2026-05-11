<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherLessonTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_lesson_with_video_url_and_boolean_string_payload(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'phone' => null,
            'grade' => null,
        ]);

        $course = Course::create([
            'title' => 'Physics',
            'description' => 'Course description',
            'grade' => '3',
            'price_monthly' => 150,
            'is_published' => true,
        ]);

        Sanctum::actingAs($teacher);

        $response = $this->post('/api/teacher/courses/' . $course->id . '/lessons', [
            'title' => 'Lesson 1',
            'description' => 'Intro lesson',
            'video_url' => 'https://example.com/video.mp4',
            'order' => '1',
            'is_free_preview' => 'true',
            'duration_seconds' => '1800',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.title', 'Lesson 1')
            ->assertJsonPath('data.is_free_preview', true)
            ->assertJsonPath('data.duration_seconds', 1800);
    }
}
