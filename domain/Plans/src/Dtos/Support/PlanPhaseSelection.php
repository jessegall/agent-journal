<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos\Support;

/**
 * The phase a caller asks for, by its plan and its number in that plan.
 *
 * @deprecated
 */
final readonly class PlanPhaseSelection
{
    public function __construct(
        public string $planId,
        public int $number,
    ) {}
}
