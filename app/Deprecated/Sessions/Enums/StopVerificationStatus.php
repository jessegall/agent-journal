<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

use App\Deprecated\Sessions\Enums\StopConditionResultType;
/**
 * Where one stop attempt stands: its conditions wait for the host, all passed, one proved the stop refused, or the
 * results prove neither.
 *
 * @deprecated
 */
enum StopVerificationStatus: string
{
    case Pending = 'pending';
    case Passed = 'passed';
    case Failed = 'failed';
    case Unresolved = 'unresolved';

    /**
     * The state the host's results settle an attempt in.
     *
     * @param  list<StopConditionResultType>  $stepOutcomes
     */
    public static function settledBy(array $stepOutcomes): self
    {
        if (self::hasRefusal($stepOutcomes)) {
            return self::Failed;
        }

        if (self::hasAllPassingSteps($stepOutcomes)) {
            return self::Passed;
        }

        return self::Unresolved;
    }

    /**
     * @param  list<StopConditionResultType>  $stepOutcomes
     */
    private static function hasRefusal(array $stepOutcomes): bool
    {
        return array_any($stepOutcomes, fn (StopConditionResultType $stepOutcome) => $stepOutcome->refusesStop());
    }

    /**
     * @param  list<StopConditionResultType>  $outcomes
     */
    private static function hasAllPassingSteps(array $outcomes): bool
    {
        return array_all(
            $outcomes,
            static fn (StopConditionResultType $outcome) => $outcome === StopConditionResultType::Passed,
        );
    }
}
