<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** Adapt the existing validated API actions to session-authenticated web forms. */
final class WebWorkflowResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('staff.payment.confirm')) {
            $request->validate(['proof_checked' => 'accepted'], [
                'proof_checked.accepted' => 'يرجى التحقق من إثبات التحويل البنكي أولاً.',
            ]);
        }

        try {
            $response = $next($request);
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }
            return back()->with('error', 'تعذر تنفيذ العملية بسبب حالة الطلب الحالية أو تنفيذها مسبقاً. يرجى مراجعة الطلب.');
        }

        if ($response->getStatusCode() === 409) {
            return back()->with('error', 'تعذر تنفيذ العملية بسبب حالة الطلب الحالية أو تنفيذها مسبقاً. يرجى مراجعة الطلب.');
        }
        if (!$response->isSuccessful()) {
            return $response;
        }

        $messages = [
            'staff.request.create' => 'تم إنشاء طلب الفحص وإرساله إلى المالية.',
            'staff.request.approve' => 'تم اعتماد الطلب وإرساله إلى المختبر.',
            'staff.request.hold' => 'تم تعليق الطلب.',
            'staff.request.resume' => 'تم استئناف الطلب.',
            'staff.payment.confirm' => 'تم تأكيد الدفع.',
            'staff.payment.exempt' => 'تم تسجيل الإعفاء. إذا تبقى مبلغ مستحق، يجب تأكيد دفعه قبل اعتماد الطلب.',
            'staff.lab.accept' => 'تم استقبال الطلب في المختبر.',
            'staff.lab.sample' => 'تم تسجيل سحب العينة.',
            'staff.lab.results' => 'تم حفظ النتائج الأولية.',
            'staff.lab.finalize' => 'تم اعتماد النتائج.',
            'staff.lab.issue' => 'تم إصدار التقرير.',
        ];
        $id = $request->route('id');
        if ($request->routeIs('staff.request.create')) {
            $id = $response->getData(true)['request']['id'];
        }
        return redirect()->route('staff.requests.show', ['id' => $id])
            ->with('success', $messages[$request->route()->getName()] ?? 'تم تنفيذ العملية بنجاح.');
    }
}
