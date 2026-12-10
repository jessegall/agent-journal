<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Dtos;

use App\Deprecated\Sessions\Enums\StopConditionResultType;
use App\Deprecated\Sessions\Enums\StopVerificationStatus;
use Spatie\LaravelData\Dto;

/**
 * Where a stop attempt stands and how each of its conditions ended, by condition key, with the summaries a subagent
 * reads; never the raw output.
 *
 * @deprecated
 */
final class StopVerificationResult extends Dto
{
    /**
     * @param  array<string, StopConditionResultType>  $statuses  condition key => how it ended
     * @param  array<string, string>  $summaries  condition key => its short summary
     */
    public function __construct(
        public readonly StopVerificationStatus $status,
        public readonly array $statuses,
        public readonly array $summaries,
    ) {}

    /**
     * The reasons of the conditions that refused the stop, one line each, for the subagent to act on.
     */
    public function failureSummary(): string
    {
        $lines = [];

        foreach ($this->statuses as $key => $status) {
            if ($status->refusesStop()) {
                $lines[] = sprintf('- %s (%s): %s', $key, $status->value, $this->summaries[$key]);
            }
        }

        return implode(PHP_EOL, $lines);
    }
}
