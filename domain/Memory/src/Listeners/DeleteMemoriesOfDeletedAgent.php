<?php

declare(strict_types=1);

namespace Domain\Memory\Listeners;

use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Memory\Models\Memory;

/**
 * Deletes the memories of a deleted agent, as nobody else reads them.
 */
final readonly class DeleteMemoriesOfDeletedAgent
{
    /**
     * Deletes them, the faded ones too.
     */
    public function handle(AgentDeleted $deleted): void
    {
        Memory::query()->forActorId($deleted->actorId)->delete();
    }
}
