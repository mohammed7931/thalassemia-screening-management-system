<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\ScreeningRequest;
use App\Services\ScreeningWorkflow;
use App\Support\ScreeningStatus as Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ScreeningRequestController extends Controller
{
    public function __construct(private ScreeningWorkflow $workflow) {}

    public function store(Request $request)
    {
        $validated = $request->validate(['patient_id' => 'required|exists:patients,id']);
        $screening = DB::transaction(function () use ($validated, $request) {
            $screening = ScreeningRequest::create([
                'patient_id' => $validated['patient_id'],
                'request_number' => 'TEMP-'.Str::uuid(),
                'status' => Status::PENDING_PAYMENT,
                'fee' => 20,
            ]);
            $screening->update(['request_number' => sprintf('TH-%06d', $screening->id)]);
            $this->workflow->audit($screening, $request->user()->id, 'request_created', null);

            return $screening;
        });

        return response()->json(['message' => 'Request created successfully', 'request' => $screening], 201);
    }

    public function patientRequests($patient_id)
    {
        $patient = Patient::findOrFail($patient_id);

        return response()->json(['patient' => $patient, 'requests' => $patient->screeningRequests()->latest()->get()]);
    }

    public function show($id)
    {
        return response()->json(['request' => ScreeningRequest::with('patient')->findOrFail($id)]);
    }
}
