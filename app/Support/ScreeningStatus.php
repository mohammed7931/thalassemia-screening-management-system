<?php

namespace App\Support;

final class ScreeningStatus
{
    public const PENDING_PAYMENT = 'pending_payment';
    public const PAYMENT_CONFIRMED = 'payment_confirmed';
    public const APPROVED = 'approved';
    public const ON_HOLD = 'on_hold';
    public const LAB_ACCEPTED = 'lab_accepted';
    public const RESULTS_READY = 'results_ready';
    public const COMPLETED = 'completed';

    public const ALL = [
        self::PENDING_PAYMENT, self::PAYMENT_CONFIRMED, self::APPROVED,
        self::ON_HOLD, self::LAB_ACCEPTED, self::RESULTS_READY, self::COMPLETED,
    ];

    public const HOLDABLE = [
        self::PENDING_PAYMENT, self::PAYMENT_CONFIRMED, self::APPROVED,
    ];
}
