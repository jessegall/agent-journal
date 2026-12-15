<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CloseDockItems;

use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CloseDockItemsData;

/**
 * Closes the card of a record that ended or is gone, in every chat, also when it is pinned.
 */
final readonly class CloseDockItemsCommand extends ChatCommand
{
    public function __construct(
        public string $record,
        public CloseDockItemsData $data,
    ) {}
}
