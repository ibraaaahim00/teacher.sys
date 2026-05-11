<?php

namespace App\Http\Controllers\Students;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonProgressController extends Controller
{
    /**
     * POST /lessons/{lesson}/progress
     * { watched_seconds, completed }
     */
    public function store(Request $request, Lesson $lesson): JsonResponse
    {
        $data = $request->validate([
            'watched_seconds' => ['required', 'integer', 'min:0'],
            'completed'       => ['boolean'],
        ]);

        $view = LessonView::updateOrCreate(
            [
                'student_id' => $request->user()->id,
                'lesson_id'  => $lesson->id,
            ],
            [
                'watched_seconds' => $data['watched_seconds'],
                'completed'       => $data['completed'] ?? false,
                'last_watched_at' => now(),
            ]
        );

        return response()->json([
            'data'    => [
                'lesson_id'       => $lesson->id,
                'watched_seconds' => $view->watched_seconds,
                'completed'       => $view->completed,
                'last_watched_at' => $view->last_watched_at?->toISOString(),
            ],
            'message' => 'تم تسجيل التقدم بنجاح.',
        ]);
    }
}
