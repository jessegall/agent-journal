<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateDockItem;

use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Resources\DockItemResource;

/**
 * Docks a record in a chat, or shows its closed card there again.
 *
 * @extends ChatCommand<DockItemResource>
 */
final readonly class CreateDockItemCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        public CreateDockItemData $data,
    ) {}
}
