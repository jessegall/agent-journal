<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\HandOutGoals;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Jobs\HandOutGoals;
use Domain\Core\Agents\Jobs\HandOutNextGoal;
use Generator;

#[Handles(HandOutGoalsCommand::class)]
final readonly class HandOutGoalsHandler extends CommandHandler
{
    /**
     * Yields the job that does it, when there is an agent to offer a goal; one agent alone needs no order.
     *
     * @param  HandOutGoalsCommand  $command
     * @return Generator<int, HandOutGoals|HandOutNextGoal>
     */
    public function handle(HandOutGoalsCommand $command): Generator
    {
        if (count($command->actorIds) === 1) {
            yield new HandOutNextGoal($command->actorIds[0]);

            return;
        }

        if ($command->actorIds !== []) {
            yield new HandOutGoals($command->actorIds);
        }
    }
}
