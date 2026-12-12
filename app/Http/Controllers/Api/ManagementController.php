<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\ScreeningRequest;
use App\Support\QueryFilters;
use App\Support\ScreeningStatus as Status;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManagementController extends Controller
{
    public function dashboard(Request $request)
    {
        $filters = $request->validate(QueryFilters::dateRules($request));
        $requests = QueryFilters::dates(ScreeningRequest::query(), $filters);

        // One grouped query rather than a count query for every status.
        $counts = (clone $requests)->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');
        $statusCounts = array_fill_keys(Status::ALL, 0);
        foreach (Status::ALL as $status) {
            $statusCounts[$status] = (int) $counts->get($status, 0);
        }

        $totalFees = Payment::whereIn('screening_request_id', (clone $requests)->select('id'))->sum('amount');
        $exemptedRequests = (clone $requests)->where('exemption_percent', '>', 0);
        $finalizedRequests = (clone $requests)->whereIn('status', [Status::RESULTS_READY, Status::COMPLETED])->select('id');
        $resultCounts = LabResult::whereIn('screening_request_id', $finalizedRequests)
            ->whereIn('result', ['positive', 'negative'])
            ->selectRaw('result, COUNT(*) as total')->groupBy('result')->pluck('total', 'result');

        return response()->json(['statistics' => [
            'total_patients' => Patient::count(),
            'patients_in_filtered_requests' => (clone $requests)->distinct()->count('patient_id'),
            'total_requests' => (clone $requests)->count(),
            'total_collected_fees' => number_format((float) $totalFees, 2, '.', ''),
            'currency' => 'ILS',
            'exempted_requests' => (clone $exemptedRequests)->count(),
            'total_exempted_fees' => number_format((float) (clone $exemptedRequests)->sum('exemption_amount'), 2, '.', ''),
            'status_counts' => $statusCounts,
            'completed_reports' => $statusCounts[Status::COMPLETED],
            'positive_results' => (int) $resultCounts->get('positive', 0),
            'negative_results' => (int) $resultCounts->get('negative', 0),
        ]]);
    }

    public function allRequests(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Status::ALL)],
            'search' => 'nullable|string|max:100',
            ...QueryFilters::dateRules($request),
        ]);
        $query = QueryFilters::dates(ScreeningRequest::with('patient', 'payment'), $filters);
        QueryFilters::exact($query, $filters, ['status' => 'status']);
        $query->when(isset($filters['search']), function ($query) use ($filters) {
            $search = $filters['search'];
            $query->where(fn ($q) => $q->where('request_number', $search)
                ->orWhereHas('patient', fn ($patient) => $patient->where('national_id', $search)));
        });

        return response()->json($query->latest()->paginate(20)->appends($filters));
    }
}
