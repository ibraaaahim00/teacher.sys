<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TeacherCourseController extends Controller
{
    private function normalizeCoursePayload(Request $request): void
    {
        if ($request->has('is_published')) {
            $request->merge([
                'is_published' => filter_var($request->input('is_published'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            ]);
        }
    }

    /**
     * POST /teacher/courses
     */
    public function store(Request $request): JsonResponse
    {
        $this->normalizeCoursePayload($request);

        $data = $request->validate([
            'title'         => ['required', 'string', 'max:200'],
            'description'   => ['required', 'string'],
            'grade'         => ['required', 'in:1,2,3'],
            'price_monthly' => ['required', 'numeric', 'min:0'],
            'is_published'  => ['boolean'],
            'cover'         => ['nullable', 'image', 'max:2048'],
        ]);

        $coverPath = null;
        if ($request->hasFile('cover')) {
            $coverPath = $request->file('cover')->store('covers', 'public');
        }

        $course = Course::create([
            'title'         => $data['title'],
            'description'   => $data['description'],
            'grade'         => $data['grade'],
            'price_monthly' => $data['price_monthly'],
            'is_published'  => $data['is_published'] ?? false,
            'cover_url'     => $coverPath,
        ]);

        return response()->json([
            'data'    => $this->courseResource($course),
            'message' => 'تم إنشاء الكورس بنجاح.',
        ], 201);
    }

    /**
     * PUT /teacher/courses/{course}
     */
    public function update(Request $request, Course $course): JsonResponse
    {
        $this->normalizeCoursePayload($request);

        $data = $request->validate([
            'title'         => ['sometimes', 'string', 'max:200'],
            'description'   => ['sometimes', 'string'],
            'grade'         => ['sometimes', 'in:1,2,3'],
            'price_monthly' => ['sometimes', 'numeric', 'min:0'],
            'is_published'  => ['boolean'],
            'cover'         => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('cover')) {
            // حذف الصورة القديمة
            if ($course->cover_url) {
                Storage::disk('public')->delete($course->cover_url);
            }
            $data['cover_url'] = $request->file('cover')->store('covers', 'public');
        }

        unset($data['cover']);
        $course->update($data);

        return response()->json([
            'data'    => $this->courseResource($course->fresh()),
            'message' => 'تم تحديث الكورس بنجاح.',
        ]);
    }

    /**
     * DELETE /teacher/courses/{course}
     */
    public function destroy(Course $course): JsonResponse
    {
        // حذف الـ cover
        if ($course->cover_url) {
            Storage::disk('public')->delete($course->cover_url);
        }

        // حذف الفيديوهات والملفات المرتبطة
        foreach ($course->lessons as $lesson) {
            $this->deleteVideoFile($lesson->video_url);
        }
        foreach ($course->materials as $material) {
            Storage::disk('public')->delete($material->file_url);
        }

        $course->delete();

        return response()->json(['message' => 'تم حذف الكورس بنجاح.'], 200);
    }

    // ---------- helpers ----------

    private function courseResource(Course $course): array
    {
        return [
            'id'            => $course->id,
            'title'         => $course->title,
            'description'   => $course->description,
            'grade'         => $course->grade,
            'cover_url'     => $course->cover_url ? asset('storage/' . $course->cover_url) : null,
            'price_monthly' => $course->price_monthly,
            'is_published'  => $course->is_published,
        ];
    }

    private function deleteVideoFile(?string $url): void
    {
        if ($url && ! str_starts_with($url, 'http')) {
            Storage::disk('public')->delete($url);
        }
    }
}
