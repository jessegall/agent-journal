<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Enums;

/**
 * How one retry ended. Refused and cancelled are no failures of the retry: the work answered no, or it was no longer
 * wanted.
 */
enum RetryOutcome: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Abandoned = 'abandoned';
    case Refused = 'refused';
    case Cancelled = 'cancelled';

    /**
     * The outcome in words, as the technical details show it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Succeeded => 'succeeded',
            self::Failed => 'failed',
            self::Abandoned => 'abandoned',
            self::Refused => 'refused',
            self::Cancelled => 'cancelled',
        };
    }
}
