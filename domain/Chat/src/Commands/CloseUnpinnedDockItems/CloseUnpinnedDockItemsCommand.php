<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CloseUnpinnedDockItems;

use Domain\Chat\Commands\ChatCommand;

/**
 * Closes the cards of a record that are not pinned, in every chat.
 */
final readonly class CloseUnpinnedDockItemsCommand extends ChatCommand
{
    public function __construct(public string $record) {}
}
