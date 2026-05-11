<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TeacherLessonController extends Controller
{
    private function normalizeLessonPayload(Request $request): void
    {
        $payload = [];

        if ($request->has('is_free_preview')) {
            $payload['is_free_preview'] = filter_var(
                $request->input('is_free_preview'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );
        }

        if ($request->has('duration_seconds') && $request->input('duration_seconds') === '') {
            $payload['duration_seconds'] = null;
        }

        if ($payload !== []) {
            $request->merge($payload);
        }
    }

    /**
     * POST /teacher/courses/{course}/lessons
     * multipart/form-data: title, description, video (file), order, is_free_preview
     */
    public function store(Request $request, Course $course): JsonResponse
    {
        $this->normalizeLessonPayload($request);

        $data = $request->validate([
            'title'           => ['required', 'string', 'max:200'],
            'description'     => ['nullable', 'string'],
            'video'           => ['nullable', 'file', 'mimes:mp4,webm,mov,avi', 'max:512000'], // max 500MB
            'video_url'       => ['nullable', 'url'],  // أو رابط خارجي (YouTube/Bunny)
            'order'           => ['required', 'integer', 'min:1'],
            'is_free_preview' => ['boolean'],
            'duration_seconds'=> ['nullable', 'integer', 'min:0'],
        ]);

        $videoPath = $data['video_url'] ?? null;

        if ($request->hasFile('video')) {
            $videoPath = $request->file('video')->store('videos', 'public');
        }

        if (! $videoPath) {
            return response()->json([
                'message' => 'يجب رفع ملف فيديو أو إدخال رابط.',
            ], 422);
        }

        $lesson = $course->lessons()->create([
            'title'            => $data['title'],
            'description'      => $data['description'] ?? null,
            'video_url'        => $videoPath,
            'order'            => $data['order'],
            'is_free_preview'  => $data['is_free_preview'] ?? false,
            'duration_seconds' => $data['duration_seconds'] ?? null,
        ]);

        return response()->json([
            'data'    => $this->lessonResource($lesson),
            'message' => 'تم رفع الحصة بنجاح.',
        ], 201);
    }

    /**
     * PUT /teacher/lessons/{lesson}
     */
    public function update(Request $request, Lesson $lesson): JsonResponse
    {
        $this->normalizeLessonPayload($request);

        $data = $request->validate([
            'title'            => ['sometimes', 'string', 'max:200'],
            'description'      => ['nullable', 'string'],
            'video'            => ['nullable', 'file', 'mimes:mp4,webm,mov,avi', 'max:512000'],
            'video_url'        => ['nullable', 'url'],
            'order'            => ['sometimes', 'integer', 'min:1'],
            'is_free_preview'  => ['boolean'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($request->hasFile('video')) {
            // حذف الفيديو القديم لو كان local
            if ($lesson->video_url && ! str_starts_with($lesson->video_url, 'http')) {
                Storage::disk('public')->delete($lesson->video_url);
            }
            $data['video_url'] = $request->file('video')->store('videos', 'public');
        }

        unset($data['video']);
        $lesson->update($data);

        return response()->json([
            'data'    => $this->lessonResource($lesson->fresh()),
            'message' => 'تم تحديث الحصة بنجاح.',
        ]);
    }

    /**
     * DELETE /teacher/lessons/{lesson}
     */
    public function destroy(Lesson $lesson): JsonResponse
    {
        if ($lesson->video_url && ! str_starts_with($lesson->video_url, 'http')) {
            Storage::disk('public')->delete($lesson->video_url);
        }

        $lesson->delete();

        return response()->json(['message' => 'تم حذف الحصة بنجاح.'], 200);
    }

    // ---------- helpers ----------

    private function lessonResource(Lesson $lesson): array
    {
        $videoUrl = $lesson->video_url;
        if ($videoUrl && ! str_starts_with($videoUrl, 'http')) {
            $videoUrl = asset('storage/' . $videoUrl);
        }

        return [
            'id'               => $lesson->id,
            'course_id'        => $lesson->course_id,
            'title'            => $lesson->title,
            'description'      => $lesson->description,
            'video_url'        => $videoUrl,
            'duration_seconds' => $lesson->duration_seconds,
            'order'            => $lesson->order,
            'is_free_preview'  => $lesson->is_free_preview,
        ];
    }
}
