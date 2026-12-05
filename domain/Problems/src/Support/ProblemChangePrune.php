<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use Carbon\CarbonImmutable;
use Domain\Problems\Models\ProblemChange;

/**
 * Removes the console changes older than a day; the occurrences, which hold the history, are never touched.
 */
final readonly class ProblemChangePrune
{
    /**
     * How long a change is kept for a browser to replay.
     */
    public const int KEPT_HOURS = 24;

    public function prune(CarbonImmutable $now): void
    {
        ProblemChange::query()->madeBefore($now->subHours(self::KEPT_HOURS))->delete();
    }
}
