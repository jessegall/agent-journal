<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

use App\Deprecated\Sessions\Enums\SessionTurnStatus;
/**
 * Why a turn failed: the provider refused or failed it, its driver was lost, it outlasted its time, the journal
 * refused to start it, or nobody can know whether its prompt ran.
 *
 * @deprecated
 */
enum TurnFailureCategory: string
{
    case ProviderRefused = 'provider_refused';
    case ProviderFailed = 'provider_failed';
    case DriverLost = 'driver_lost';
    case TimedOut = 'timed_out';
    case OutcomeUnknown = 'outcome_unknown';
    case StartRefused = 'start_refused';

    /**
     * The failure in plain words, as the owner reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::ProviderRefused => 'The provider refused to open the session',
            self::ProviderFailed => 'The provider failed the turn',
            self::DriverLost => 'The connection to the provider was lost',
            self::TimedOut => 'The turn ran out of time',
            self::OutcomeUnknown => 'The journal could not tell whether the turn ran',
            self::StartRefused => 'The journal refused to start the turn',
        };
    }

    /**
     * Whether a turn that failed this way leaves its session needing the owner's recovery before it runs again.
     */
    public function isRecoveryRequired(): bool
    {
        return $this === self::ProviderRefused;
    }

    /**
     * The status a turn that failed this way closes with.
     */
    public function closingStatus(): SessionTurnStatus
    {
        if ($this === self::OutcomeUnknown) {
            return SessionTurnStatus::OutcomeUnknown;
        }

        return SessionTurnStatus::Failed;
    }
}
