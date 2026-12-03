<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
     protected $fillable = [
        'national_id',
        'full_name',
        'date_of_birth',
        'gender',
        'phone',
        'governorate',
        'address',
    ];

    protected $casts = [
        'date_of_birth' => 'date:Y-m-d',
    ];
    public function screeningRequests(): HasMany
    {
        return $this->hasMany(ScreeningRequest::class);
    }
}
