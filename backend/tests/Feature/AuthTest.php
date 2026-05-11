<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Student User',
            'email' => 'student@example.com',
            'phone' => '01234567890',
            'grade' => '2',
            'password' => 'password123',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.role', 'student')
            ->assertJsonPath('user.grade', '2');
    }

    public function test_public_registration_rejects_teacher_role(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Teacher User',
            'email' => 'teacher@example.com',
            'role' => 'teacher',
            'phone' => '01234567890',
            'grade' => '3',
            'password' => 'password123',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('role');
    }

    public function test_login_rejects_wrong_role_tab(): void
    {
        User::factory()->create([
            'email' => 'teacher@example.com',
            'password' => 'password123',
            'role' => 'teacher',
            'phone' => null,
            'grade' => null,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'teacher@example.com',
            'password' => 'password123',
            'role' => 'student',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors('role');
    }
}
