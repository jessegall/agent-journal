<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use Domain\Projects\Support\FolderAgentReader;

/**
 * Offers a machine's folder tools to agents with a folder there.
 */
trait RegistersForFolderAgents
{
    /**
     * Whether the current agent works in a folder on a machine.
     */
    public function shouldRegister(CurrentActor $current, FolderAgentReader $folderAgents): bool
    {
        return $current->acting()
            ->flatMap(static fn (Actor $actor): Option => $folderAgents->findOfActor($actor->actorId()))
            ->isDefined();
    }
}
