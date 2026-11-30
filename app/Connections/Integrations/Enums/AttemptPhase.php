<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * Where a Connect attempt stands, from its reservation to its end.
 */
enum AttemptPhase: string
{
    case Reserved = 'reserved';
    case AwaitingRegistration = 'awaiting-registration';
    case AwaitingConsent = 'awaiting-consent';
    case Exchanging = 'exchanging';
    case AwaitingConfirmation = 'awaiting-confirmation';
    case Completed = 'completed';
    case Refused = 'refused';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Uncertain = 'uncertain';

    /**
     * Whether the attempt has ended and nothing more happens to it.
     */
    public function hasEnded(): bool
    {
        return in_array($this, self::ended(), true);
    }

    /**
     * @return list<self>
     */
    public static function ended(): array
    {
        return [
            self::Completed,
            self::Refused,
            self::Cancelled,
            self::Expired,
            self::Uncertain,
        ];
    }
}
