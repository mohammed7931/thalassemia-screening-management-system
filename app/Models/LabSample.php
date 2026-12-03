<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabSample extends Model
{
    protected $fillable = [
        'screening_request_id',
        'sample_type',
        'collected_by',
        'collected_at',
        'notes',
    ];

    protected $casts = [
        'collected_at' => 'datetime',
    ];

    public function screeningRequest(): BelongsTo
    {
        return $this->belongsTo(ScreeningRequest::class);
    }

    public function collectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }
}