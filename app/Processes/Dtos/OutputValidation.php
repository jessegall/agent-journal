<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Processes\Data\OutputProblem;
use App\Processes\Enums\ResultOutcome;
use Spatie\LaravelData\Dto;

/**
 * What the validator found in one segment's output: every problem with its code, and the outcome, which is unavailable
 * whenever a problem was found.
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
}
