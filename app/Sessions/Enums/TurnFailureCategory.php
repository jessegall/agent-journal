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
