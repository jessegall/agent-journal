<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use Domain\Plugins\Enums\CheckRunState;

/**
 * What a checker found in a snapshot: the outcome, each finding as a rule id and a place, and which rules it checked
 * and skipped and why.
 */
final readonly class CheckReport
{
    /**
     * @param  list<array{rule: string, path: string, line: int}>  $findings
     * @param  array<string, mixed>  $coverage
     */
    public function __construct(public CheckRunState $state, public array $findings, public array $coverage) {}

    /**
     * The report of a check that could not look at every promised rule or file, for the reason.
     */
    public static function incomplete(string $reason): self
    {
        return new self(CheckRunState::Incomplete, [], ['checked' => [], 'skipped' => [], 'reason' => $reason]);
    }
}
