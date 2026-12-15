<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'Present';
    case Absent = 'Absent';
    case Late = 'Late';

    public function badgeClass(): string
    {
        return match ($this) {
            self::Present => 'badge-status-present',
            self::Absent => 'badge-status-absent',
            self::Late => 'badge-status-late',
        };
    }
}
