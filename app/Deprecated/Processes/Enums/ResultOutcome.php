<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

use App\Deprecated\Shell\Enums\Outcome;

/**
 * What an assessment concludes about a whole check run: no result, passed, findings, or an empty run its contract
 * allows; an execution error is no result. Outcome judges one exit of a check instead.
 *
 * @deprecated
 */
enum ResultOutcome: string
{
    case Unavailable = 'unavailable';
    case Passed = 'passed';
    case Results = 'findings';
    case AllowedEmpty = 'allowed_empty';

    public static function of(Outcome $outcome): self
    {
        return match ($outcome) {
            Outcome::Passed => self::Passed,
            Outcome::Results => self::Results,
            Outcome::ExecutionError => self::Unavailable,
        };
    }
}
