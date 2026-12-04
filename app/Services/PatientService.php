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
                'regex:/\A[\p{Zs}\p{Cf}]*(?:[\x{0621}-\x{063A}\x{0641}-\x{064A}][\x{0621}-\x{063A}\x{0640}-\x{065F}\x{0670}\p{Cf}]*)(?:\p{Zs}+[\p{Cf}]*[\x{0621}-\x{063A}\x{0641}-\x{064A}][\x{0621}-\x{063A}\x{0640}-\x{065F}\x{0670}\p{Cf}]*){3}[\p{Zs}\p{Cf}]*\z/u',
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