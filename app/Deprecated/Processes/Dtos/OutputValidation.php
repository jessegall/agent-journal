<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Data\OutputProblem;
use App\Deprecated\Processes\Enums\ResultOutcome;
use Spatie\LaravelData\Dto;

/**
 * What the validator found in one segment's output: every problem with its code, and the outcome, which is unavailable
 * whenever a problem was found.
 *
 * @deprecated
 */
final class OutputValidation extends Dto
{
    /**
     * @param  list<OutputProblem>  $problems
     */
    public function __construct(public readonly array $problems, public readonly ResultOutcome $outcome) {}

    public function isValid(): bool
    {
        return $this->problems === [];
    }

    /**
     * The code of each problem found, in the order found.
     *
     * @return list<string>
     */
    public function problemCodes(): array
    {
        return array_map(static fn (OutputProblem $problem) => $problem->code->value, $this->problems);
    }
}
