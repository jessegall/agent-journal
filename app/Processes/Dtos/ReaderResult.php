<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Processes\Data\OutputProblem;
use App\Processes\Data\OutputRecord;
use App\Processes\Enums\ClaimedOutcome;
use App\Processes\Enums\ProblemCode;
use Spatie\LaravelData\Dto;

/**
 * A reader's judgement of a finished segment's output: its records, every problem found
 * at once, the counts and progress the output states, and the outcome it claims. It is evidence for a result, never a
 * result receipt.
 */
final class ReaderResult extends Dto
{
    /**
     * @param  list<OutputRecord>  $records
     * @param  list<OutputProblem>  $problems
     * @param  array<string, int>  $counts
     */
    public function __construct(
        public readonly array $records,
        public readonly array $problems,
        public readonly array $counts,
        public readonly ReadProgress $progress,
        public readonly ClaimedOutcome $claimed,
    ) {}

    public function isClean(): bool
    {
        return $this->problems === [];
    }

    public function has(ProblemCode $code): bool
    {
        foreach ($this->problems as $problem) {
            if ($this->hasProblemCode($problem, $code)) {
                return true;
            }
        }

        return false;
    }

    private function hasProblemCode(
        \App\Processes\Data\OutputProblem $problem,
        \App\Processes\Enums\ProblemCode $code,
    ): bool
    {
        return $problem->code === $code;
    }
}
