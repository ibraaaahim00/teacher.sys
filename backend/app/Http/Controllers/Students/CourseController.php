<?php

namespace App\Http\Controllers\Students;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    /**
     * GET /courses?grade=3
     * عام — بيرجع الكورسات المنشورة مع فلتر اختياري بالصف
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['grade' => ['nullable', 'in:1,2,3']]);

        $courses = Course::published()
            ->forGrade($request->grade)
            ->get()
            ->map(fn($c) => $this->courseResource($c));

        return response()->json(['data' => $courses, 'message' => 'OK']);
    }

    /**
     * GET /courses/{id}
     * عام — تفاصيل الكورس + قائمة الحصص (الفيديو يتقفل لو مش مشترك/مدفوع)
     */
    public function show(Request $request, Course $course): JsonResponse
    {
        $course->load(['lessons', 'materials']);

        $user           = $request->user();
        $isEnrolled     = false;
        $paidThisMonth  = false;

        if ($user && $user->isStudent()) {
            $isEnrolled = $user->enrollments()->where('course_id', $course->id)->exists();
            if ($isEnrolled) {
                $paidThisMonth = $user->payments()
                    ->where('course_id', $course->id)
                    ->where('status', 'paid')
                    ->where('month', now()->month)
                    ->where('year',  now()->year)
                    ->exists();
            }
        }

        $canWatch = ($user && $user->isTeacher()) || $paidThisMonth;

        $lessons = $course->lessons->map(function (Lesson $lesson) use ($canWatch) {
            $data = $this->lessonResource($lesson);
            // قفّل الفيديو لو مش متاح
            if (! $canWatch && ! $lesson->is_free_preview) {
                $data['video_url'] = null;
                $data['locked']    = true;
            } else {
                $data['locked'] = false;
            }
            return $data;
        });

        $materials = $course->materials->map(fn($m) => $this->materialResource($m));

        return response()->json([
            'data' => array_merge($this->courseResource($course), [
                'lessons'   => $lessons,
                'materials' => $materials,
            ]),
            'message' => 'OK',
        ]);
    }

    /**
     * GET /courses/{course}/lessons/{lesson}
     * محمي — الطالب لازم يكون مشترك ودافع أو الحصة preview
     */
    public function lesson(Request $request, Course $course, Lesson $lesson): JsonResponse
    {
        if ($lesson->course_id !== $course->id) {
            return response()->json(['message' => 'الحصة لا تنتمي لهذا الكورس.'], 404);
        }

        $user = $request->user();

        // المدرس يشوف كل حاجة
        if ($user->isTeacher()) {
            return response()->json(['data' => $this->lessonResource($lesson, signed: true)]);
        }

        // Preview مجاني
        if ($lesson->is_free_preview) {
            return response()->json(['data' => $this->lessonResource($lesson, signed: true)]);
        }

        // الطالب: لازم يكون enrolled ودافع
        $enrolled = $user->enrollments()->where('course_id', $course->id)->exists();
        if (! $enrolled) {
            return response()->json(['message' => 'غير مشترك في هذا الكورس.'], 403);
        }

        $paid = $user->payments()
            ->where('course_id', $course->id)
            ->where('status', 'paid')
            ->where('month', now()->month)
            ->where('year',  now()->year)
            ->exists();

        if (! $paid) {
            return response()->json(['message' => 'يجب سداد رسوم هذا الشهر للوصول للحصة.'], 403);
        }

        return response()->json(['data' => $this->lessonResource($lesson, signed: true)]);
    }

    // ---------- Resource helpers ----------

    private function courseResource(Course $course): array
    {
        return [
            'id'            => $course->id,
            'title'         => $course->title,
            'description'   => $course->description,
            'grade'         => $course->grade,
            'cover_url'     => $course->cover_url
                                ? asset('storage/' . $course->cover_url)
                                : null,
            'price_monthly' => $course->price_monthly,
            'is_published'  => $course->is_published,
        ];
    }

    private function lessonResource(Lesson $lesson, bool $signed = false): array
    {
        return [
            'id'               => $lesson->id,
            'course_id'        => $lesson->course_id,
            'title'            => $lesson->title,
            'description'      => $lesson->description,
            'video_url'        => $signed ? $lesson->getSignedVideoUrl() : $lesson->video_url,
            'duration_seconds' => $lesson->duration_seconds,
            'order'            => $lesson->order,
            'is_free_preview'  => $lesson->is_free_preview,
        ];
    }

    private function materialResource(\App\Models\Material $material): array
    {
        return [
            'id'        => $material->id,
            'course_id' => $material->course_id,
            'lesson_id' => $material->lesson_id,
            'title'     => $material->title,
            'file_url'  => asset('storage/' . $material->file_url),
            'file_size' => $material->file_size,
            'mime_type' => $material->mime_type,
        ];
    }
}
