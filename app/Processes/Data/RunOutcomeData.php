<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Http\Creation\Buildable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The outcome of a run as its page reads it: its safe summary while the reader may see it, nothing once that ended.
 */
final class RunOutcomeData extends Data
{
    /**
     * @use Buildable<RunOutcomeDataFields>
     */
    use Buildable;

    protected const string FIELDS = RunOutcomeDataFields::class;

    public function __construct(
        public readonly string $runId,
        public readonly RunOutcomeSummaryData|Optional $summary = new Optional(),
    ) {}
}
