<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScreeningRequest extends Model
{
    protected $fillable = [
        'patient_id',
        'request_number',
        'status',
        'fee',
        'exemption_percent',
        'exemption_amount',
        'exemption_reason',
        'exempted_by',
        'exempted_at',
        'approved_by',
        'approved_at',
        'held_by',
        'held_at',
        'hold_reason',
        'previous_status',
        'lab_accepted_by',
        'lab_accepted_at',
        'results_finalized_by',
        'results_finalized_at',
        'report_issued_by',
        'report_issued_at',
    ];

    protected $hidden = ['exemption_reason'];

    protected $casts = [
        'exemption_percent' => 'integer',
        'exemption_amount' => 'decimal:2',
        'exempted_at' => 'datetime',
        'fee' => 'decimal:2',
        'approved_at' => 'datetime',
        'held_at' => 'datetime',
        'lab_accepted_at' => 'datetime',
        'results_finalized_at' => 'datetime',
        'report_issued_at' => 'datetime',
    ];

    public function amountDue(): string
    {
        return number_format((round((float) $this->fee * 100) - round((float) $this->exemption_amount * 100)) / 100, 2, '.', '');
    }

    public function exemptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'exempted_by');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function sample(): HasOne
    {
        return $this->hasOne(LabSample::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(LabResult::class);
    }

    public function reportIssuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'report_issued_by');
    }
}