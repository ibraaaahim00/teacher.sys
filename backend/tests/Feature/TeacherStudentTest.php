<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherStudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_view_student_details_with_courses_and_payments(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'phone' => null,
            'grade' => null,
        ]);

        $student = User::factory()->create([
            'role' => 'student',
            'phone' => '01111111111',
            'grade' => '3',
        ]);

        $course = Course::create([
            'title' => 'Biology',
            'description' => 'Course description',
            'grade' => '3',
            'price_monthly' => 200,
            'is_published' => true,
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrolled_at' => now(),
        ]);

        Payment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'month' => 5,
            'year' => 2026,
            'amount' => 200,
            'status' => 'paid',
            'recorded_by' => $teacher->id,
        ]);

        Sanctum::actingAs($teacher);

        $response = $this->getJson('/api/teacher/students/' . $student->id);

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.courses.0.title', 'Biology')
            ->assertJsonPath('data.payments.0.course', 'Biology');
    }
}
