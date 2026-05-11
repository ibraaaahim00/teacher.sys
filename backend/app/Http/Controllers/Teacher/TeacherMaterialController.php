<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Material;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TeacherMaterialController extends Controller
{
    /**
     * POST /teacher/courses/{course}/materials
     */
    public function store(Request $request, Course $course): JsonResponse
    {
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:200'],
            'file'      => ['required', 'file', 'mimes:pdf,doc,docx,zip,rar,ppt,pptx,xls,xlsx', 'max:51200'],
            'lesson_id' => ['nullable', 'exists:lessons,id'],
        ]);

        $path = $request->file('file')->store('materials', 'public');

        $material = Material::create([
            'course_id' => $course->id,
            'lesson_id' => $data['lesson_id'] ?? null,
            'title'     => $data['title'],
            'file_url'  => $path,
            'file_size' => $request->file('file')->getSize(),
            'mime_type' => $request->file('file')->getMimeType(),
        ]);

        return response()->json([
            'data'    => $this->materialResource($material),
            'message' => 'تم رفع الملف بنجاح.',
        ], 201);
    }

    /**
     * DELETE /teacher/materials/{material}
     */
    public function destroy(Material $material): JsonResponse
    {
        Storage::disk('public')->delete($material->file_url);
        $material->delete();

        return response()->json(['message' => 'تم حذف الملف بنجاح.'], 200);
    }

    private function materialResource(Material $material): array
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