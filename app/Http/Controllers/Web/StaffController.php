<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\ManagementController;
use App\Models\AuditLog;
use App\Models\ScreeningRequest;
use App\Support\QueryFilters;
use App\Support\ScreeningStatus as Status;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

final class StaffController extends Controller
{
    public function dashboard(Request $request)
    {
        return match ($request->user()->role) {
            'registration' => view('dashboard'),
            'finance' => redirect()->route('finance.pending'),
            'laboratory' => redirect()->route('laboratory.incoming'),
            'management' => redirect()->route('management.overview'),
            default => abort(403),
        };
    }

    public function queue(Request $request)
    {
        $route = $request->route()->getName();
        [$title, $subtitle, $statuses] = match ($route) {
            'registration.requests' => ['طلبات الفحص', 'متابعة طلبات المراجعين وحالاتها', Status::ALL],
            'registration.paid' => ['الطلبات الجاهزة للاعتماد', 'اعتماد الطلبات المدفوعة والمعفاة بعد تسوية المالية', [Status::PAYMENT_CONFIRMED]],
            'finance.pending' => ['بانتظار الدفع', 'تأكيد التحويل البنكي أو الإعفاء من الرسوم', [Status::PENDING_PAYMENT]],
            'finance.history' => ['سجل المدفوعات والإعفاءات', 'الطلبات المدفوعة والمعفاة من الرسوم', Status::ALL],
            'laboratory.incoming' => ['طلبات المختبر الواردة', 'استقبال طلبات الفحص المعتمدة', [Status::APPROVED]],
            'laboratory.work' => ['الفحوصات قيد العمل', 'سحب العينات وإدخال النتائج', [Status::LAB_ACCEPTED]],
            'laboratory.ready' => ['التقارير الجاهزة', 'إصدار التقارير بعد اعتماد النتائج', [Status::RESULTS_READY]],
            'laboratory.completed' => ['التقارير الصادرة', 'عرض وطباعة التقارير الصادرة', [Status::COMPLETED]],
            'management.requests' => ['متابعة الطلبات', 'استعراض حالات الطلبات عبر جميع الأقسام', Status::ALL],
            default => abort(404),
        };
        $filters = $this->filters($request, [
            'search' => 'nullable|string|max:100',
            'patient_id' => 'nullable|integer|min:1',
            'status' => ['nullable', Rule::in($statuses)],
            ...QueryFilters::dateRules($request),
        ]);
        $query = ScreeningRequest::with('patient:id,full_name,national_id', 'payment')->whereIn('status', $statuses);
        if ($route === 'finance.history') {
            $query->whereHas('payment');
        }
        $query->when(isset($filters['search']), function ($query) use ($filters) {
            $term = $filters['search'];
            $query->where(fn ($q) => $q->where('request_number', 'like', "%{$term}%")
                ->orWhereHas('patient', fn ($p) => $p->where('national_id', 'like', "%{$term}%")
                    ->orWhere('full_name', 'like', "%{$term}%")));
        });
        QueryFilters::exact($query, $filters, ['status' => 'status', 'patient_id' => 'patient_id']);
        QueryFilters::dates($query, $filters);
        $requests = $query->orderBy('id', count($statuses) === 1 && $route !== 'laboratory.completed' ? 'asc' : 'desc')
            ->paginate(15)->appends($filters);
        return view('staff.queue', compact('title', 'subtitle', 'statuses', 'requests', 'filters'));
    }

    public function show(Request $request, int $id)
    {
        $role = $request->user()->role;
        $screening = ScreeningRequest::with('patient', 'payment')->findOrFail($id);
        // Registration and finance do not need access to medical result values.
        if ($role === 'laboratory') {
            abort_unless(in_array($screening->status, [Status::APPROVED, Status::LAB_ACCEPTED, Status::RESULTS_READY, Status::COMPLETED], true), 403);
            $screening->load('sample', 'results', 'reportIssuer');
        }
        return view('staff.request', compact('screening', 'role'));
    }

    public function overview(Request $request, ManagementController $management)
    {
        // Validate GET inputs first to avoid redirecting to the same invalid URL.
        $this->filters($request, QueryFilters::dateRules($request));
        $statistics = $management->dashboard($request)->getData(true)['statistics'];
        return view('staff.overview', compact('statistics'));
    }

    public function audit(Request $request)
    {
        $filters = $this->filters($request, [
            'request_id' => 'nullable|integer|min:1', 'patient_id' => 'nullable|integer|min:1',
            'user_id' => 'nullable|integer|min:1', 'action' => 'nullable|string|max:100',
            ...QueryFilters::dateRules($request),
        ]);
        $query = AuditLog::with('user:id,name,role', 'screeningRequest:id,request_number', 'patient:id,full_name');
        QueryFilters::exact($query, $filters, ['request_id' => 'screening_request_id', 'patient_id' => 'patient_id', 'user_id' => 'user_id', 'action' => 'action']);
        $logs = QueryFilters::dates($query, $filters)->latest('id')->paginate(20)->appends($filters);
        return view('staff.audit', compact('logs'));
    }

    private function filters(Request $request, array $rules): array
    {
        $validator = Validator::make($request->all(), $rules, [
            'from.date_format' => 'تاريخ البداية غير صحيح.',
            'to.date_format' => 'تاريخ النهاية غير صحيح.',
            'to.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية أو مساوياً له.',
            'status.in' => 'حالة الطلب غير صحيحة.',
        ]);
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo($request->url());
        }
        return $validator->validated();
    }

    public function printRequest(int $id)
    {
        $screening = ScreeningRequest::with('patient', 'payment')->findOrFail($id);
        abort_unless($screening->approved_at && in_array($screening->status, [Status::APPROVED, Status::LAB_ACCEPTED, Status::RESULTS_READY, Status::COMPLETED], true), 409);
        return response()->view('print.request', compact('screening'))->header('Cache-Control', 'no-store');
    }

    public function printReport(int $id)
    {
        $screening = ScreeningRequest::with('patient', 'sample', 'results', 'reportIssuer')->findOrFail($id);
        abort_unless($screening->status === Status::COMPLETED, 409);
        return response()->view('print.report', compact('screening'))->header('Cache-Control', 'no-store');
    }
}
