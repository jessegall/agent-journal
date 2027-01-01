<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\GoalOffer;
use Domain\Core\Agents\Support;
use Generator;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives an agent its next goal inside its turn.
 */
#[Scoped]
#[Bind(Support\GoalAssigner::class)]
interface GoalAssigner
{
    /**
     * The steps of an atomic batch that grant the agent its best goal; they give back what was granted.
     *
     * @param  string  $actorId
     * @return Generator<int, Command, mixed, Option<GoalOffer>>
     */
    public function grantInTurn(string $actorId): Generator;
}
