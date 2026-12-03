<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ScreeningRequest;
use App\Services\ScreeningWorkflow;
use App\Support\ScreeningStatus as Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(private ScreeningWorkflow $workflow) {}

    public function readyReports()
    {
        return response()->json(ScreeningRequest::with('patient', 'sample', 'results')
            ->where('status', Status::RESULTS_READY)->oldest('results_finalized_at')->paginate(20));
    }

    public function issueReport(Request $request, $id)
    {
        $screening = DB::transaction(function () use ($request, $id) {
            $screening = $this->workflow->lock($id, [Status::RESULTS_READY], 'Report cannot be issued');

            return $this->workflow->transition($screening, Status::COMPLETED, $request->user()->id, 'report_issued', [
                'report_issued_by' => $request->user()->id,
                'report_issued_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Report issued successfully', 'request' => $screening]);
    }

    public function showReport($id)
    {
        $screening = ScreeningRequest::with('patient', 'sample', 'results', 'reportIssuer:id,name')->findOrFail($id);
        abort_unless($screening->status === Status::COMPLETED, 409, 'Report has not been issued yet');

        return response()->json(['report' => $screening]);
    }
}
