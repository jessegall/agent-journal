<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Http\Creation\Buildable;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Optional;
use App\Processes\Data\RunOutcomeDataFields;
use App\Processes\Data\RunOutcomeSummaryData;

/**
 * The outcome of a run as its page reads it: its safe summary while the reader may see it, nothing once that ended.
 */
final class RunOutcomeData extends Dto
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
