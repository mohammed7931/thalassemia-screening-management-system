<?php

namespace App\Support;

final class StaffRole
{
    public const REGISTRATION = 'registration';
    public const FINANCE = 'finance';
    public const LABORATORY = 'laboratory';
    public const MANAGEMENT = 'management';

    public const ALL = [self::REGISTRATION, self::FINANCE, self::LABORATORY, self::MANAGEMENT];
}
