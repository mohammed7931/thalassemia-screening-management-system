<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ScreeningRequest;
use App\Services\ScreeningWorkflow;
use App\Support\ScreeningStatus as Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function __construct(
        private ScreeningWorkflow $workflow
    ) {}

    public function confirmPayment(Request $request, $id)
    {
        $validated = $request->validate([
            'expected_amount' => 'nullable|numeric|min:0|decimal:0,2',
        ]);

        $payment = DB::transaction(function () use ($request, $id, $validated) {

            $screening = $this->workflow->lock(
                $id,
                [Status::PENDING_PAYMENT],
                'Payment cannot be confirmed'
            );

            $due = $screening->amountDue();

            abort_unless(
                (float) $due > 0 && !$screening->payment()->exists(),
                409,
                'Payment cannot be confirmed'
            );

            if (
                $screening->exemption_percent > 0 ||
                isset($validated['expected_amount'])
            ) {
                abort_unless(
                    isset($validated['expected_amount']) &&
                    (float) $validated['expected_amount'] === (float) $due,
                    409,
                    'Payment amount changed; reload request'
                );
            }

            $payment = $screening->payment()->create([
                'amount' => $due,
                'payment_method' => 'bank_transfer',
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
            ]);

            $this->workflow->transition(
                $screening,
                Status::PAYMENT_CONFIRMED,
                $request->user()->id,
                'payment_confirmed'
            );

            return $payment;
        });

        return response()->json([
            'message' => 'Payment confirmed successfully',
            'payment' => $payment,
        ], 201);
    }

    public function exemptFee(Request $request, $id)
    {
        abort_unless(
            $request->user()->role === 'finance',
            403
        );

        $validated = $request->validate([
            'exemption_percent' => 'required|integer|in:25,50,75,100',
            'exemption_reason' => 'required|string|max:500',
        ], [
            'exemption_percent.required' => 'يرجى اختيار نسبة الإعفاء.',
            'exemption_percent.in' => 'نسبة الإعفاء غير مسموح بها.',
            'exemption_reason.required' => 'يرجى كتابة سبب الإعفاء.',
        ]);

        $percent = (int) $validated['exemption_percent'];

        $screening = DB::transaction(function () use (
            $request,
            $id,
            $validated,
            $percent
        ) {

            $screening = $this->workflow->lock(
                $id,
                [Status::PENDING_PAYMENT],
                'Fee cannot be exempted'
            );

            abort_unless(
                !$screening->exemption_percent &&
                !$screening->payment()->exists(),
                409,
                'Exemption already granted'
            );

            $cents = (int) round((float) $screening->fee * 100);

            $discount = (int) round(
                $cents * $percent / 100
            );

            $screening->update([
                'exemption_percent' => $percent,
                'exemption_amount' => number_format(
                    $discount / 100,
                    2,
                    '.',
                    ''
                ),
                'exemption_reason' => $validated['exemption_reason'],
                'exempted_by' => $request->user()->id,
                'exempted_at' => now(),
            ]);

            // Full exemption
            if ($percent === 100) {

                $screening->payment()->create([
                    'amount' => 0,
                    'payment_method' => 'fee_exemption',
                    'confirmed_by' => $request->user()->id,
                    'confirmed_at' => now(),
                ]);

                return $this->workflow->transition(
                    $screening,
                    Status::PAYMENT_CONFIRMED,
                    $request->user()->id,
                    'fee_exempted'
                );
            }

            // Partial exemption
            $this->workflow->audit(
                $screening,
                $request->user()->id,
                'fee_exempted',
                $screening->status
            );

            return $screening;
        });

        return response()->json([
            'message' => 'Exemption granted',
            'request' => $screening,
        ], 201);
    }

    public function pendingPayments()
    {
        return response()->json(
            ScreeningRequest::with(
                'patient:id,full_name,national_id'
            )
                ->where('status', Status::PENDING_PAYMENT)
                ->oldest()
                ->paginate(20)
        );
    }
}