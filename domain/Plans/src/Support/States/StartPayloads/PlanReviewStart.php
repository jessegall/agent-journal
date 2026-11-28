<?php

declare(strict_types=1);

namespace Domain\Plans\Support\States\StartPayloads;

use App\Stacks\Contracts\StartPayload;

/**
 * A plan an agent reviews: its id and its number.
 */
final readonly class PlanReviewStart implements StartPayload
{
    public function __construct(public string $planId, public int $number) {}
}
