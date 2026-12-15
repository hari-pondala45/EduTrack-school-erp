<?php

namespace App\Enums;

enum DecisionType: string
{
    case Approved = 'Approved';
    case Rejected = 'Rejected';

    public function badgeClass(): string
    {
        return match ($this) {
            self::Approved => 'badge-status-approved',
            self::Rejected => 'badge-status-rejected',
        };
    }
}
