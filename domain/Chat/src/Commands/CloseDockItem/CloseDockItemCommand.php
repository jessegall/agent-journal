<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CloseDockItem;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\DockItemVersionData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Closes a docked card in one chat, unless it changed since the page showed it.
 */
final readonly class CloseDockItemCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(DockItem::class)]
        public string $dockItemId,
        public DockItemCloser $closer,
        public DockItemVersionData $data,
    ) {}
}
