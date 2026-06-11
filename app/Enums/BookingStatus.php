<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Collected = 'collected';
    case InLab = 'in_lab';
    case Reported = 'reported';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Collected => 'Collected',
            self::InLab => 'In Lab',
            self::Reported => 'Reported',
            self::Cancelled => 'Cancelled',
        };
    }

    public function canTransitionTo(self $next): bool
    {
        if ($this === $next) {
            return false;
        }

        if ($this === self::Reported || $this === self::Cancelled) {
            return false;
        }

        if ($next === self::Cancelled) {
            return true;
        }

        return match ($this) {
            self::Pending => in_array($next, [self::Collected, self::InLab, self::Reported], true),
            self::Collected => in_array($next, [self::InLab, self::Reported], true),
            self::InLab => $next === self::Reported,
            default => false,
        };
    }
}
