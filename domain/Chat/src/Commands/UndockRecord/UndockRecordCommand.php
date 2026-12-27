<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockRecord;

use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Resources\DockItemResource;

/**
 * Closes the card of a record that ended or is gone, in every chat, also when it is pinned.
 *
 * @extends ChatCommand<list<DockItemResource>>
 */
final readonly class UndockRecordCommand extends ChatCommand
{
    public function __construct(
        public string $record,
        public UndockItemsData $data,
    ) {}
}
