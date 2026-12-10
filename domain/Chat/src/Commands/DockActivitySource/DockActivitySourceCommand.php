<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockActivitySource;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * Docks a record in a chat without anyone asking, when something an agent did shows as a card there. Only updating a
 * chat mark runs it, never a viewer, so it checks no viewer's access.
 *
 * @extends ChatCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class DockActivitySourceCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        public DockIdentity $source,
        public ActorReference $assignedBy,
    ) {}
}
