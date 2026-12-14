<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CloseUnpinnedDockItems;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Chat\Models\DockItem;

#[Handles(CloseUnpinnedDockItemsCommand::class)]
final readonly class CloseUnpinnedDockItemsHandler extends CommandHandler
{
    /**
     * Closes every open card of the record that is not pinned and gives them back.
     *
     * @param  CloseUnpinnedDockItemsCommand  $command
     * @return list<DockItem>
     */
    public function handle(CloseUnpinnedDockItemsCommand $command): array
    {
        $record = RecordReference::fromText($command->record);
        $items = DockItem::query()->openOfRecord($record)->unpinned()->get()->values()->all();

        foreach ($items as $item) {
            $item->closeForRecord();
        }

        return $items;
    }
}
