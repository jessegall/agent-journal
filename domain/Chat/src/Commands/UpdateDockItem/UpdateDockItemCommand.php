<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateDockItem;

use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\DockItem;

/**
 * Pins a docked card, unless it changed since the page showed it.
 */
final readonly class UpdateDockItemCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        #[Target(DockItem::class)]
        public string $dockItemId,
        public UpdateDockItemData $data,
    ) {}
}
