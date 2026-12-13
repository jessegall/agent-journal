<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UnpinDockItem;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Unpins a docked card, unless it changed since the page showed it.
 */
final readonly class UnpinDockItemCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(DockItem::class)]
        public string $dockItemId,
        public DockItemVersionData $data,
    ) {}
}
