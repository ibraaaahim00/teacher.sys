<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherCourseTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_course_with_boolean_string_payload(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'phone' => null,
            'grade' => null,
        ]);

        Sanctum::actingAs($teacher);

        $response = $this->post('/api/teacher/courses', [
            'title' => 'Physics',
            'description' => 'Physics course for grade 3',
            'grade' => '3',
            'price_monthly' => '150',
            'is_published' => 'true',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.title', 'Physics')
            ->assertJsonPath('data.is_published', true);
    }
}
