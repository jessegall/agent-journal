<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Enums\StopConditionResultType;
use Spatie\LaravelData\Dto;

/**
 * Where a stop attempt stands and how each of its conditions ended, by condition key, with the summaries a subagent
 * reads; never the raw output.
 */
final class StopCheckResult extends Dto
{
    /**
     * @param  array<string, StopConditionResultType>  $statuses  condition key => how it ended
     * @param  array<string, string>  $summaries  condition key => its short summary
     */
    public function __construct(
        public readonly StopCheckStatus $status,
        public readonly array $statuses,
        public readonly array $summaries,
    ) {}

    /**
     * The result the host's reports settle an attempt with.
     *
     * @param  list<StopConditionResultReport>  $reports
     */
    public static function ofReports(StopCheckStatus $status, array $reports): self
    {
        $statuses = [];
        $summaries = [];

        foreach ($reports as $report) {
            $statuses[$report->conditionKey] = $report->status;
            $summaries[$report->conditionKey] = $report->summary;
        }

        return new self($status, $statuses, $summaries);
    }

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
