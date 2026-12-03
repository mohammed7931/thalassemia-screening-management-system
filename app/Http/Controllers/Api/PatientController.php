<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePatientRequest;
use App\Models\Patient;
use App\Services\PatientService;

class PatientController extends Controller
{
    public function store(
        StorePatientRequest $request,
        PatientService $service
    ) {
        $patient = $service->create(
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'message' => 'Patient registered successfully',
            'patient' => $patient,
        ], 201);
    }

    public function search($national_id)
    {
        $patient = Patient::where(
            'national_id', $national_id
        )->first();

        if (!$patient) {
            return response()->json([
                'message' => 'Patient not found'
            ], 404);
        }

        return response()->json([
            'patient' => $patient
        ]);
    }
}