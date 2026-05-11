<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherStudentController extends Controller
{
    /**
     * GET /teacher/students?grade=3&search=ahmed&payment=paid|unpaid&page=1
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'grade'   => ['nullable', 'in:1,2,3'],
            'search'  => ['nullable', 'string', 'max:100'],
            'payment' => ['nullable', 'in:paid,unpaid'],
            'page'    => ['nullable', 'integer', 'min:1'],
        ]);

        $query = User::where('role', 'student')
            ->when($request->grade, fn($q) => $q->where('grade', $request->grade))
            ->when($request->search, fn($q) => $q->where(function ($sq) use ($request) {
                $sq->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%")
                    ->orWhere('phone', 'like', "%{$request->search}%");
            }))
            ->when($request->payment, function ($q) use ($request) {
                // فلتر بحالة الدفع للشهر الحالي
                $month = now()->month;
                $year  = now()->year;
                if ($request->payment === 'paid') {
                    $q->whereHas('payments', fn($pq) =>
                    $pq->where('status', 'paid')
                        ->where('month', $month)
                        ->where('year',  $year)
                    );
                } else {
                    $q->whereDoesntHave('payments', fn($pq) =>
                    $pq->where('status', 'paid')
                        ->where('month', $month)
                        ->where('year',  $year)
                    );
                }
            });

        $paginated = $query->orderBy('name')->paginate(20);

        $data = collect($paginated->items())->map(function ($u) {
            $currentPayment = $u->payments()
                ->where('month', now()->month)
                ->where('year', now()->year)
                ->latest('id')
                ->first();

            return array_merge($this->studentResource($u), [
                'payment_status' => $currentPayment?->status ?? 'unpaid',
                'payment_id' => $currentPayment?->id,
            ]);
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
        ]);
    }

    /**
     * GET /teacher/students/{id}
     */
    public function show(User $student): JsonResponse
    {
        if ($student->role !== 'student') {
            return response()->json(['message' => 'المستخدم ليس طالبًا.'], 404);
        }

        $student->load(['courses', 'payments.course']);

        return response()->json([
            'data' => array_merge($this->studentResource($student), [
                'courses'  => $student->courses->map(fn($c) => [
                    'id' => $c->id,
                    'title' => $c->title,
                    'grade' => $c->grade,
                    'price_monthly' => $c->price_monthly,
                    'enrollment_id' => $c->pivot?->id,
                ]),
                'payments' => $student->payments->map(fn($p) => [
                    'id'         => $p->id,
                    'course_id'  => $p->course_id,
                    'course'     => $p->course?->title,
                    'month'      => $p->month,
                    'year'       => $p->year,
                    'amount'     => $p->amount,
                    'status'     => $p->status,
                    'paid_at'    => $p->paid_at?->toISOString(),
                    'note'       => $p->note,
                ]),
            ]),
            'message' => 'OK',
        ]);
    }

    /**
     * POST /teacher/students/{student}/enroll
     * body: { course_id }
     */
    public function enroll(Request $request, User $student): JsonResponse
    {
        if ($student->role !== 'student') {
            return response()->json(['message' => 'المستخدم ليس طالبًا.'], 422);
        }

        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
        ]);

        $exists = Enrollment::where('student_id', $student->id)
            ->where('course_id', $data['course_id'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'الطالب مشترك بالفعل في هذا الكورس.'], 422);
        }

        $enrollment = Enrollment::create([
            'student_id'  => $student->id,
            'course_id'   => $data['course_id'],
            'enrolled_at' => now(),
        ]);

        return response()->json([
            'data'    => [
                'id'          => $enrollment->id,
                'student_id'  => $enrollment->student_id,
                'course_id'   => $enrollment->course_id,
                'enrolled_at' => $enrollment->enrolled_at->toISOString(),
            ],
            'message' => 'تم تسجيل الطالب في الكورس بنجاح.',
        ], 201);
    }

    /**
     * DELETE /teacher/enrollments/{enrollment}
     */
    public function unenroll(Enrollment $enrollment): JsonResponse
    {
        $enrollment->delete();
        return response()->json(['message' => 'تم إلغاء الاشتراك بنجاح.'], 200);
    }

    // ---------- helpers ----------

    private function studentResource(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'phone'      => $user->phone,
            'role'       => $user->role,
            'grade'      => $user->grade,
            'avatar_url' => $user->avatar_url,
        ];
    }
}
