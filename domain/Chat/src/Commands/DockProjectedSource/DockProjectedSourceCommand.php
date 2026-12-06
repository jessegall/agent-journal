<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockProjectedSource;

use App\Actors\ActorReference;
use Domain\Chat\ChatCommand;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * Docks a source in a chat a projection already admitted, attributed to the recipient its fact captured; only the
 * mark projection runs it, never a viewer, so it checks no viewer's access.
 *
 * @extends ChatCommand<string>
 */
final readonly class DockProjectedSourceCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        public DockIdentity $source,
        public ActorReference $assignedBy,
        public string $projectKey,
    ) {}
}
