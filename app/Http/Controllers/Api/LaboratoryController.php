<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveLabResultsRequest;
use App\Models\ScreeningRequest;
use App\Services\ScreeningWorkflow;
use App\Support\ScreeningStatus as Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaboratoryController extends Controller
{
    public function __construct(private ScreeningWorkflow $workflow) {}

    public function incomingRequests()
    {
        return response()->json(ScreeningRequest::with('patient')
            ->where('status', Status::APPROVED)->oldest()->paginate(20));
    }

    public function accept(Request $request, $id)
    {
        $screening = DB::transaction(function () use ($request, $id) {
            $screening = $this->workflow->lock($id, [Status::APPROVED], 'Request cannot be accepted');

            return $this->workflow->transition($screening, Status::LAB_ACCEPTED, $request->user()->id, 'lab_accepted', [
                'lab_accepted_by' => $request->user()->id,
                'lab_accepted_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Request accepted successfully', 'request' => $screening]);
    }

    public function acceptedRequests()
    {
        $requests = ScreeningRequest::with('patient', 'sample', 'results')
            ->where('status', Status::LAB_ACCEPTED)->oldest('lab_accepted_at')->paginate(20);

        return response()->json([
            ...$requests->toArray(),
            'test_items' => config('laboratory.test_items'),
            'default_test_item' => config('laboratory.test_items.0'),
        ]);
    }

    public function collectSample(Request $request, $id)
    {
        $validated = $request->validate(['notes' => 'nullable|string|max:1000']);
        $sample = DB::transaction(function () use ($request, $id, $validated) {
            $screening = $this->acceptedRequest($id);
            abort_if($screening->sample()->exists(), 409, 'Sample already collected');
            $sample = $screening->sample()->create([
                'sample_type' => 'blood',
                'collected_by' => $request->user()->id,
                'collected_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);
            $this->workflow->audit($screening, $request->user()->id, 'sample_collected', Status::LAB_ACCEPTED);

            return $sample;
        });

        return response()->json(['message' => 'Sample collected successfully', 'sample' => $sample], 201);
    }

    public function saveResults(SaveLabResultsRequest $request, $id)
    {
        $results = DB::transaction(function () use ($request, $id) {
            $screening = $this->acceptedRequest($id);
            abort_unless($screening->sample()->exists(), 409, 'Sample must be collected first');
            $screening->results()->delete();

            foreach ($request->validated('results') as $result) {
                $screening->results()->create([
                    'test_item' => $result['test_item'] ?? config('laboratory.test_items.0'),
                    'unit' => $result['unit'] ?? null,
                    'result' => $result['result'] ?? null,
                    'entered_by' => $request->user()->id,
                ]);
            }
            $this->workflow->audit($screening, $request->user()->id, 'results_saved', Status::LAB_ACCEPTED);

            return $screening->results()->get();
        });

        return response()->json(['message' => 'Draft results saved successfully', 'results' => $results]);
    }

    public function finalizeResults(Request $request, $id)
    {
        $screening = DB::transaction(function () use ($request, $id) {
            $screening = $this->acceptedRequest($id);
            abort_unless($screening->sample()->exists(), 409, 'Sample has not been collected');
            abort_unless($screening->results()->exists(), 409, 'No results found');
            abort_if($screening->results()->whereNull('result')->exists(), 409, 'Some results are incomplete');

            return $this->workflow->transition($screening, Status::RESULTS_READY, $request->user()->id, 'results_finalized', [
                'results_finalized_by' => $request->user()->id,
                'results_finalized_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Results finalized successfully', 'request' => $screening]);
    }

    private function acceptedRequest($id): ScreeningRequest
    {
        return $this->workflow->lock($id, [Status::LAB_ACCEPTED], 'Request is not awaiting results');
    }
}
