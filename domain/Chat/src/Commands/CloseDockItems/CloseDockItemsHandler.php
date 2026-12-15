<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CloseDockItems;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CloseDockItemsData;
use Domain\Chat\Models\DockItem;

#[Handles(CloseDockItemsCommand::class)]
final readonly class CloseDockItemsHandler extends CommandHandler
{
    /**
     * Closes every open card of the record and gives them back.
     *
     * @param  CloseDockItemsCommand  $command
     * @param  CloseDockItemsData  $data
     * @return list<DockItem>
     */
    public function handle(CloseDockItemsCommand $command, CloseDockItemsData $data): array
    {
        $record = RecordReference::fromText($command->record);
        $items = DockItem::query()->openOfRecord($record)->get()->values()->all();

        foreach ($items as $item) {
            $item->closeForRecord($data);
        }

        return $items;
    }
}
