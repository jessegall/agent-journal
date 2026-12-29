<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockItem;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Resources\DockItemResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Closes a docked card in one chat, unless it changed since the page showed it.
 *
 * @extends ChatCommand<DockItemResource>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Use)]
final readonly class UndockItemCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(DockItem::class)]
        public string $dockItemId,
        public UndockItemData $data,
    ) {}
}
