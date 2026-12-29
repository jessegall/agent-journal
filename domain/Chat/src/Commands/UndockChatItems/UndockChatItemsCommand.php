<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockChatItems;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Resources\DockItemResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Closes several cards of one chat at once, each unless it was kept or changed since the page showed it.
 *
 * @extends ChatCommand<list<DockItemResource>>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Use)]
final readonly class UndockChatItemsCommand extends ChatCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public UndockItemsData $data,
    ) {}
}
