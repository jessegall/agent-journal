<?php

declare(strict_types=1);

namespace Domain\Plans\Support\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * A plan an agent reviews: its id and its number.
 *
 * @deprecated
 */
final readonly class PlanReviewStart implements StartPayload
{
    public function __construct(public string $planId, public int $number) {}
}
