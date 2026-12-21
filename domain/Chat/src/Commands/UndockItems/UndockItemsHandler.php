<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockItems;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Models\DockItem;

#[Handles(UndockItemsCommand::class)]
final readonly class UndockItemsHandler extends CommandHandler
{
    /**
     * Closes every open card of the record and gives them back.
     *
     * @param  UndockItemsCommand  $command
     * @param  UndockItemsData  $data
     * @return list<DockItem>
     */
    public function handle(UndockItemsCommand $command, UndockItemsData $data): array
    {
        $record = RecordReference::fromText($command->record);
        $items = DockItem::query()->openOfRecord($record)->get()->values()->all();

        foreach ($items as $item) {
            $item->closeWithOthers($data);
        }

        return $items;
    }
}
