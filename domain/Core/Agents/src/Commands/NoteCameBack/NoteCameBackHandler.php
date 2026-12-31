<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteCameBack;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Events\AgentCameBack;
use Domain\Core\Agents\Models\AgentRestart;
use Generator;

#[Handles(NoteCameBackCommand::class)]
final readonly class NoteCameBackHandler extends CommandHandler
{
    /**
     * Forgets the drop-out of the actor; nothing for one that did not drop out.
     *
     * @param  NoteCameBackCommand  $command
     * @return Generator<int, AgentCameBack>
     */
    public function handle(NoteCameBackCommand $command): Generator
    {
        foreach (AgentRestart::query()->forActorId($command->actorId)->option() as $restart) {
            $records = $restart->workRecords();

            $restart->delete();

            yield new AgentCameBack($command->actorId, $records);
        }
    }
}
