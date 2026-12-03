<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\DB;

final class PatientService
{
    public static function rules(): array
    {
        return [
            'national_id' => 'required|string|digits:9|unique:patients,national_id',

            'full_name' => [
                'required',
                'string',
                'max:255',
                'regex:/^\p{Arabic}+(?: +\p{Arabic}+){3}$/u',
            ],

            'date_of_birth' => 'required|date_format:Y-m-d|before_or_equal:today',

            'gender' => 'required|in:male,female',

            'phone' => 'required|string|digits:10',

            'governorate' => 'required|string|max:255',

            'address' => 'required|string|max:255',
        ];
    }

    public function create(array $data, int $userId): Patient
    {
        return DB::transaction(function () use ($data, $userId) {

            $patient = Patient::create($data);

            AuditService::log(
                userId: $userId,
                action: 'patient_created',
                patientId: $patient->id,
            );

            return $patient;
        });
    }
}