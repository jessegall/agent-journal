<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRecord;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Docks a dockable's record in a chat, quietly: nothing when it was docked there before or there is no room.
 */
final readonly class DockRecordCommand extends ChatCommand implements InternalCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public Dockable $dockable,
    ) {}
}
