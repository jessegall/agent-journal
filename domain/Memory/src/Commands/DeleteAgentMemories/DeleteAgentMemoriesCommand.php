<?php

declare(strict_types=1);

namespace Domain\Memory\Commands\DeleteAgentMemories;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Memory\Commands\MemoryCommand;

/**
 * Removes the memories left by a deleted actor.
 *
 * @extends MemoryCommand<null>
 */
#[InternalCommand]
final readonly class DeleteAgentMemoriesCommand extends MemoryCommand
{
    public function __construct(public string $actorId) {}
}
