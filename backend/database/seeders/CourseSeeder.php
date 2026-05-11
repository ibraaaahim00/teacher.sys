<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Course;
class CourseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        course::create([
            'title'=>'React Basic',
            'description'=>'Learn React from zero',
            'image'=>null,
            'lessons'=>10
        ]);
        course::create([
            'title'=>'Laravel Basics',
            'description'=>'Learn Laravel step by step',
            'image'=>null,
            'lessons'=>15
        ]);
    }
}
