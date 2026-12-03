<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\QueryFilters;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'request_id' => 'nullable|integer|min:1',
            'patient_id' => 'nullable|integer|min:1',
            'user_id' => 'nullable|integer|min:1',
            'action' => 'nullable|string|max:100',
            ...QueryFilters::dateRules($request),
        ]);

        $query = AuditLog::with(['user:id,name,role', 'screeningRequest:id,request_number', 'patient:id,full_name']);
        QueryFilters::exact($query, $filters, [
            'request_id' => 'screening_request_id',
            'patient_id' => 'patient_id',
            'user_id' => 'user_id',
            'action' => 'action',
        ]);
        QueryFilters::dates($query, $filters);

        return response()->json($query->latest('id')->paginate(20)->appends($filters));
    }
}
