<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonView;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class TeacherStatsController extends Controller
{
    /**
     * GET /teacher/stats
     */
    public function index(): JsonResponse
    {
        $now = now();

        // إجمالي الطلاب
        $totalStudents = User::where('role', 'student')->count();

        // إيرادات الشهر الحالي (الدفعات المدفوعة)
        $monthlyRevenue = Payment::where('status', 'paid')
            ->where('month', $now->month)
            ->where('year',  $now->year)
            ->sum('amount');

        // عدد الحصص
        $lessonsCount = Lesson::count();

        // نسبة الحضور: نسبة الحصص المكتملة من إجمالي المشاهدات
        $totalViews     = LessonView::count();
        $completedViews = LessonView::where('completed', true)->count();
        $attendanceRate = $totalViews > 0
            ? round(($completedViews / $totalViews) * 100, 2)
            : 0;

        return response()->json([
            'data' => [
                'total_students'  => $totalStudents,
                'monthly_revenue' => (float) $monthlyRevenue,
                'lessons_count'   => $lessonsCount,
                'attendance_rate' => $attendanceRate,
            ],
            'message' => 'OK',
        ]);
    }
}
