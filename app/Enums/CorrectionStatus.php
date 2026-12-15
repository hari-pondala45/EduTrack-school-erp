<?php

namespace App\Enums;

enum CorrectionStatus: string
{
    case Pending = 'Pending';
    case Approved = 'Approved';
    case Rejected = 'Rejected';

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'badge-status-pending',
            self::Approved => 'badge-status-approved',
            self::Rejected => 'badge-status-rejected',
        };
    }
}
