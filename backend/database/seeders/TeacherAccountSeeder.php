<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TeacherAccountSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) env('TEACHER_DEFAULT_EMAIL', ''));
        $password = (string) env('TEACHER_DEFAULT_PASSWORD', '');
        $name = trim((string) env('TEACHER_DEFAULT_NAME', ''));
        $phone = trim((string) env('TEACHER_DEFAULT_PHONE', ''));

        if ($email === '' || $password === '') {
            $this->command?->warn('Teacher account seed skipped: set TEACHER_DEFAULT_EMAIL and TEACHER_DEFAULT_PASSWORD in .env');
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name !== '' ? $name : 'Teacher',
                'phone' => $phone !== '' ? $phone : null,
                'password' => Hash::make($password),
                'role' => 'teacher',
                'grade' => null,
            ]
        );

        $this->command?->info("Teacher account ready: {$email}");
    }
}
