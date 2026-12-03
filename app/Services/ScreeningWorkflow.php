<?php

namespace App\Services;

use App\Models\ScreeningRequest;
use Illuminate\Support\Facades\DB;

final class ScreeningWorkflow
{
    /** Call inside a transaction before modifying a request or its related data. */
    public function lock(int|string $id, array $allowedStatuses, string $message): ScreeningRequest
    {
        $query = ScreeningRequest::query()->whereKey($id);

        if (DB::connection()->getDriverName() === 'sqlite') {
            // SQLite has no SELECT FOR UPDATE. Acquire the write lock before reading.
            (clone $query)->toBase()->update(['status' => DB::raw('status')]);
        } else {
            $query->lockForUpdate();
        }

        $screening = $query->firstOrFail();
        abort_unless(in_array($screening->status, $allowedStatuses, true), 409, $message);

        return $screening;
    }

    /** The caller holds the lock and owns the transaction. */
    public function transition(
        ScreeningRequest $screening,
        string $status,
        int $userId,
        string $action,
        array $attributes = [],
    ): ScreeningRequest {
        $oldStatus = $screening->status;
        $screening->update([...$attributes, 'status' => $status]);
        $this->audit($screening, $userId, $action, $oldStatus);

        return $screening->refresh();
    }

    public function audit(ScreeningRequest $screening, int $userId, string $action, ?string $oldStatus): void
    {
        AuditService::log(
            userId: $userId,
            action: $action,
            requestId: $screening->id,
            patientId: $screening->patient_id,
            oldStatus: $oldStatus,
            newStatus: $screening->status,
        );
    }
}
