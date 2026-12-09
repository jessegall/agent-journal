<?php

declare(strict_types=1);

namespace App\Sessions\Enums;

/**
 * Why a turn failed: the provider refused or failed it, its driver was lost, it outlasted its time, the journal
 * refused to start it, or nobody can know whether its prompt ran.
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
            self::DriverLost => 'The driver lost its provider',
            self::TimedOut => 'The turn ran out of time',
            self::OutcomeUnknown => 'Nobody can tell whether the prompt ran',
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
