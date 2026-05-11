<?php

namespace App\Http\Controllers\Students;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    /**
     * GET /me/courses — كورسات الطالب المشترك فيها
     */
    public function courses(Request $request): JsonResponse
    {
        $courses = $request->user()
            ->courses()
            ->with(['lessons'])
            ->get()
            ->map(fn($c) => [
                'id'            => $c->id,
                'title'         => $c->title,
                'description'   => $c->description,
                'grade'         => $c->grade,
                'cover_url'     => $c->cover_url ? asset('storage/' . $c->cover_url) : null,
                'price_monthly' => $c->price_monthly,
                'is_published'  => $c->is_published,
            ]);

        return response()->json(['data' => $courses, 'message' => 'OK']);
    }

    /**
     * GET /me/payments — تاريخ مدفوعات الطالب
     */
    public function payments(Request $request): JsonResponse
    {
        $payments = $request->user()
            ->payments()
            ->with('course')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get()
            ->map(fn($p) => [
                'id'         => $p->id,
                'student_id' => $p->student_id,
                'course_id'  => $p->course_id,
                'course'     => $p->course?->title,
                'month'      => $p->month,
                'year'       => $p->year,
                'amount'     => $p->amount,
                'status'     => $p->status,
                'paid_at'    => $p->paid_at?->toISOString(),
                'note'       => $p->note,
            ]);

        return response()->json(['data' => $payments, 'message' => 'OK']);
    }
}
