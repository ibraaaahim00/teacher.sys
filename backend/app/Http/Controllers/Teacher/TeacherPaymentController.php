<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherPaymentController extends Controller
{
    /**
     * POST /teacher/payments
     * تسجيل دفعة جديدة أو تحديث دفعة موجودة (upsert)
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'course_id'  => ['required', 'exists:courses,id'],
            'month'      => ['required', 'integer', 'min:1', 'max:12'],
            'year'       => ['required', 'integer', 'min:2020', 'max:2100'],
            'amount'     => ['required', 'numeric', 'min:0'],
            'status'     => ['required', 'in:paid,unpaid'],
            'note'       => ['nullable', 'string', 'max:500'],
        ]);

        $student = User::findOrFail($data['student_id']);

        if ($student->role !== 'student') {
            return response()->json([
                'message' => 'لا يمكن تسجيل دفعة إلا لحساب طالب.',
            ], 422);
        }

        $isEnrolled = Enrollment::where('student_id', $data['student_id'])
            ->where('course_id', $data['course_id'])
            ->exists();

        if (! $isEnrolled) {
            return response()->json([
                'message' => 'الطالب غير مشترك في هذا الكورس.',
            ], 422);
        }

        $payment = Payment::updateOrCreate(
            [
                'student_id' => $data['student_id'],
                'course_id'  => $data['course_id'],
                'month'      => $data['month'],
                'year'       => $data['year'],
            ],
            [
                'amount'      => $data['amount'],
                'status'      => $data['status'],
                'paid_at'     => $data['status'] === 'paid' ? now() : null,
                'recorded_by' => $request->user()->id,
                'note'        => $data['note'] ?? null,
            ]
        );

        return response()->json([
            'data'    => $this->paymentResource($payment),
            'message' => 'تم تسجيل الدفعة بنجاح.',
        ], 201);
    }

    /**
     * PATCH /teacher/payments/{payment}
     * تغيير الحالة فقط: { status: "paid" | "unpaid" }
     */
    public function update(Request $request, Payment $payment): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:paid,unpaid'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $payment->update([
            'status'  => $data['status'],
            'paid_at' => $data['status'] === 'paid' ? now() : null,
            'amount' => $data['amount'] ?? $payment->amount,
            'note' => array_key_exists('note', $data) ? $data['note'] : $payment->note,
        ]);

        return response()->json([
            'data'    => $this->paymentResource($payment->fresh()),
            'message' => 'تم تحديث حالة الدفعة بنجاح.',
        ]);
    }

    // ---------- helpers ----------

    private function paymentResource(Payment $payment): array
    {
        return [
            'id'         => $payment->id,
            'student_id' => $payment->student_id,
            'course_id'  => $payment->course_id,
            'month'      => $payment->month,
            'year'       => $payment->year,
            'amount'     => $payment->amount,
            'status'     => $payment->status,
            'paid_at'    => $payment->paid_at?->toISOString(),
            'note'       => $payment->note,
        ];
    }
}
