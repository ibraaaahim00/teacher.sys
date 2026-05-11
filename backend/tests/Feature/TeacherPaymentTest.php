<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_record_payment_for_enrolled_student(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'phone' => null,
            'grade' => null,
        ]);

        $student = User::factory()->create([
            'role' => 'student',
            'phone' => '01111111111',
            'grade' => '2',
        ]);

        $course = Course::create([
            'title' => 'Biology',
            'description' => 'Course description',
            'grade' => '2',
            'price_monthly' => 175,
            'is_published' => true,
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'enrolled_at' => now(),
        ]);

        Sanctum::actingAs($teacher);

        $response = $this->postJson('/api/teacher/payments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'month' => 5,
            'year' => 2026,
            'amount' => 175,
            'status' => 'paid',
            'note' => 'cash',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.student_id', $student->id)
            ->assertJsonPath('data.course_id', $course->id)
            ->assertJsonPath('data.status', 'paid');
    }

    public function test_teacher_cannot_record_payment_for_unenrolled_student(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'phone' => null,
            'grade' => null,
        ]);

        $student = User::factory()->create([
            'role' => 'student',
            'phone' => '01111111111',
            'grade' => '2',
        ]);

        $course = Course::create([
            'title' => 'Biology',
            'description' => 'Course description',
            'grade' => '2',
            'price_monthly' => 175,
            'is_published' => true,
        ]);

        Sanctum::actingAs($teacher);

        $response = $this->postJson('/api/teacher/payments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'month' => 5,
            'year' => 2026,
            'amount' => 175,
            'status' => 'paid',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonPath('message', 'الطالب غير مشترك في هذا الكورس.');
    }
}
