<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ScreeningRequest;
use App\Services\ScreeningWorkflow;
use App\Support\ScreeningStatus as Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationController extends Controller
{
    public function __construct(private ScreeningWorkflow $workflow) {}

    public function paidRequests()
    {
        return response()->json(ScreeningRequest::with('patient', 'payment')
            ->where('status', Status::PAYMENT_CONFIRMED)->oldest()->paginate(20));
    }

    public function approve(Request $request, $id)
    {
        $screening = DB::transaction(function () use ($request, $id) {
            $screening = $this->workflow->lock($id, [Status::PAYMENT_CONFIRMED], 'Request status does not allow this operation');

            return $this->workflow->transition($screening, Status::APPROVED, $request->user()->id, 'request_approved', [
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Request approved successfully', 'request' => $screening]);
    }

    public function hold(Request $request, $id)
    {
        $validated = $request->validate(['hold_reason' => 'nullable|string|max:1000']);
        $screening = DB::transaction(function () use ($request, $id, $validated) {
            $screening = $this->workflow->lock($id, Status::HOLDABLE, 'Request status does not allow this operation');

            return $this->workflow->transition($screening, Status::ON_HOLD, $request->user()->id, 'request_held', [
                'previous_status' => $screening->status,
                'held_by' => $request->user()->id,
                'held_at' => now(),
                'hold_reason' => $validated['hold_reason'] ?? null,
            ]);
        });

        return response()->json(['message' => 'Request held successfully', 'request' => $screening]);
    }

    public function resume(Request $request, $id)
    {
        $screening = DB::transaction(function () use ($request, $id) {
            $screening = $this->workflow->lock($id, [Status::ON_HOLD], 'Request status does not allow this operation');
            abort_unless(in_array($screening->previous_status, Status::HOLDABLE, true), 409, 'Invalid previous status');

            return $this->workflow->transition($screening, $screening->previous_status, $request->user()->id, 'request_resumed', [
                'previous_status' => null,
                'held_by' => null,
                'held_at' => null,
                'hold_reason' => null,
            ]);
        });

        return response()->json(['message' => 'Request resumed successfully', 'request' => $screening]);
    }
}
