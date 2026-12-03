<?php

namespace App\Services;

use App\Models\AuditLog;


class AuditService
{
    public static function log(
        int $userId,
        string $action,
        ?int $requestId = null,
        ?int $patientId = null,
        ?string $oldStatus = null,
        ?string $newStatus = null
    ): AuditLog {

        return AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'screening_request_id' => $requestId,
            'patient_id' => $patientId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
        ]);
    }
}