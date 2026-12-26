<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\DeleteAgentMemories;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Memory\Models\Memory;

/**
 * Removes the memories left by a deleted actor.
 */
#[Handles(DeleteAgentMemoriesCommand::class)]
final readonly class DeleteAgentMemoriesHandler extends CommandHandler
{
    /**
     * Removes both active and faded memories.
     */
    public function handle(DeleteAgentMemoriesCommand $command): void
    {
        Memory::deleteAllFor($command->actorId);
    }
}
