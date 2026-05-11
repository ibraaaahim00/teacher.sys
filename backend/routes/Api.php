<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Students\CourseController;
use App\Http\Controllers\Students\MeController;
use App\Http\Controllers\Students\LessonProgressController;
use App\Http\Controllers\Teacher\TeacherCourseController;
use App\Http\Controllers\Teacher\TeacherLessonController;
use App\Http\Controllers\Teacher\TeacherMaterialController;
use App\Http\Controllers\Teacher\TeacherStudentController;
use App\Http\Controllers\Teacher\TeacherPaymentController;
use App\Http\Controllers\Teacher\TeacherStatsController;
use App\Http\Controllers\Teacher\TeacherUploadController;

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me',      [AuthController::class, 'me']);
    });
});

/*
|--------------------------------------------------------------------------
| Public / Student Routes
|--------------------------------------------------------------------------
*/
Route::get('/courses',[CourseController::class, 'index']);
Route::get('/courses/{course}',[CourseController::class, 'show']);
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/courses/{course}/lessons/{lesson}', [CourseController::class, 'lesson']);
    Route::post('/lessons/{lesson}/progress',         [LessonProgressController::class, 'store']);
    Route::get('/me/courses',                         [MeController::class, 'courses']);
    Route::get('/me/payments',                        [MeController::class, 'payments']);
});

/*
|--------------------------------------------------------------------------
| Teacher Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role:teacher'])->prefix('teacher')->group(function () {

    // Stats
    Route::get('/stats', [TeacherStatsController::class, 'index']);

    // Presign upload
    Route::post('/uploads/presign', [TeacherUploadController::class, 'presign']);

    // Courses
    Route::get('/courses', [TeacherCourseController::class, 'index']);
    Route::get('/courses/{course}', [TeacherCourseController::class, 'show']);
    Route::post('/courses',          [TeacherCourseController::class, 'store']);
    Route::put('/courses/{course}',  [TeacherCourseController::class, 'update']);
    Route::delete('/courses/{course}', [TeacherCourseController::class, 'destroy']);

    // Lessons
    Route::post('/courses/{course}/lessons',  [TeacherLessonController::class, 'store']);
    Route::put('/lessons/{lesson}',           [TeacherLessonController::class, 'update']);
    Route::delete('/lessons/{lesson}',        [TeacherLessonController::class, 'destroy']);

    // Materials
    Route::post('/courses/{course}/materials',   [TeacherMaterialController::class, 'store']);
    Route::delete('/materials/{material}',        [TeacherMaterialController::class, 'destroy']);

    // Students
    Route::get('/students',                        [TeacherStudentController::class, 'index']);
    Route::get('/students/{student}',              [TeacherStudentController::class, 'show']);
    Route::post('/students/{student}/enroll',      [TeacherStudentController::class, 'enroll']);
    Route::delete('/enrollments/{enrollment}',     [TeacherStudentController::class, 'unenroll']);

    // Payments
    Route::post('/payments',           [TeacherPaymentController::class, 'store']);
    Route::patch('/payments/{payment}', [TeacherPaymentController::class, 'update']);
});
