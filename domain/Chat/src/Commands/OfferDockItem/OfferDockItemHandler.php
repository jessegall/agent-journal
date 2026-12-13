<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OfferDockItem;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\OfferDockItemData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Handles(OfferDockItemCommand::class)]
final readonly class OfferDockItemHandler extends CommandHandler
{
    /**
     * Docks the record when it fits, and gives back the new card, or none.
     *
     * @return Option<DockItem>
     */
    public function handle(OfferDockItemCommand $command, Inbox $inbox, OfferDockItemData $data): Option
    {
        $record = RecordReference::fromText($data->record);
        $existing = DockItem::query()->ofRecordIn($command->inboxId, $record)->option();
        $openItems = DockItem::query()->openIn($command->inboxId)->get()->all();
        $markInboxIds = ChatMark::query()->ofRecord($record)->get()->map(self::inboxIdOf(...))->all();

        if (! DockItem::isOfferedIn($command->inboxId, $data, $existing, $openItems, $markInboxIds)) {
            return None::create();
        }

        $createDockItemData = CreateDockItemData::from([
            'record' => $data->record,
            'isWaiting' => $data->isWaiting,
        ]);

        $created = DockItem::create($inbox, $createDockItemData, $openItems, $markInboxIds);

        return new Some($created);
    }

    /**
     * The inbox the mark stands in.
     */
    private static function inboxIdOf(ChatMark $mark): string
    {
        return $mark->inbox_id;
    }
}
