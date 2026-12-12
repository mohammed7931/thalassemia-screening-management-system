<?php

namespace App\Support;

final class UiLabels
{
    public const STATUSES = [
        'pending_payment' => 'بانتظار الدفع', 'payment_confirmed' => 'تمت التسوية المالية',
        'approved' => 'معتمد للتسجيل', 'on_hold' => 'معلّق',
        'lab_accepted' => 'قيد الفحص المخبري', 'results_ready' => 'النتائج جاهزة',
        'completed' => 'تم إصدار التقرير',
    ];
    public const ROLES = [
        'registration' => 'موظف التسجيل', 'finance' => 'موظف المالية',
        'laboratory' => 'موظف المختبر', 'management' => 'الإدارة',
    ];
    public const ACTIONS = [
        'patient_created' => 'تسجيل مراجع', 'request_created' => 'إنشاء طلب',
        'payment_confirmed' => 'تأكيد الدفع', 'fee_exempted' => 'إعفاء من الرسوم', 'request_approved' => 'اعتماد الطلب',
        'request_held' => 'تعليق الطلب', 'request_resumed' => 'استئناف الطلب',
        'lab_accepted' => 'استقبال الطلب', 'sample_collected' => 'سحب العينة',
        'results_saved' => 'حفظ النتائج', 'results_finalized' => 'اعتماد النتائج',
        'report_issued' => 'إصدار التقرير',
    ];
    public static function status(?string $status): string
    {
        return self::STATUSES[$status] ?? ($status ?? '—');
    }
    public static function result(?string $result): string
    {
        return match ($result) { 'positive' => 'إيجابي', 'negative' => 'سلبي', default => 'غير مدخل' };
    }
}
