<?php

declare(strict_types=1);

namespace Domain\Plans\Support\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * A plan an agent works on: its id.
 *
 * @deprecated
 */
final readonly class PlanWorkStart implements StartPayload
{
    public function __construct(public string $planId) {}
}
