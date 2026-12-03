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
    public function __construct(private ScreeningWorkflow $workflow) {}

    public function confirmPayment(Request $request, $id)
    {
        $payment = DB::transaction(function () use ($request, $id) {
            $screening = $this->workflow->lock($id, [Status::PENDING_PAYMENT], 'Payment cannot be confirmed');
            $payment = $screening->payment()->create([
                'amount' => $screening->fee,
                'payment_method' => 'bank_transfer',
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
            ]);
            $this->workflow->transition($screening, Status::PAYMENT_CONFIRMED, $request->user()->id, 'payment_confirmed');

            return $payment;
        });

        return response()->json(['message' => 'Payment confirmed successfully', 'payment' => $payment], 201);
    }

    public function pendingPayments()
    {
        return response()->json(ScreeningRequest::with('patient:id,full_name,national_id')
            ->where('status', Status::PENDING_PAYMENT)->oldest()->paginate(20));
    }
}
