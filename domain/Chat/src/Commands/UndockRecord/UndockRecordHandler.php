<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Models\DockItem;

#[Handles(UndockRecordCommand::class)]
final readonly class UndockRecordHandler extends CommandHandler
{
    /**
     * Closes every open card of the record and gives them back.
     *
     * @param  UndockRecordCommand  $command
     * @param  UndockItemsData  $data
     * @return list<DockItem>
     */
    public function handle(UndockRecordCommand $command, UndockItemsData $data): array
    {
        $record = RecordReference::fromText($command->record);
        $items = DockItem::query()->openOfRecord($record)->get()->values()->all();

        foreach ($items as $item) {
            $item->closeWithOthers($data);
        }

        return $items;
    }
}
