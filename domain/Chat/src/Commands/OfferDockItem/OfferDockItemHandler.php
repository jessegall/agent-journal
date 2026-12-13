<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OfferDockItem;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Http\RecordCards\RecordCardRegistry;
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
    public function __construct(private RecordCardRegistry $cards) {}

    /**
     * Docks the record when it fits, and gives back the new card, or none.
     *
     * @return Option<DockItem>
     */
    public function handle(OfferDockItemCommand $command, Inbox $inbox, OfferDockItemData $data): Option
    {
        $record = RecordReference::fromText($data->record);
        $existing = DockItem::query()->ofRecordIn($command->inboxId, $record)->option();
        $openItems = DockItem::query()->openIn($command->inboxId)->ofCardedTypes($this->cards->cardedTypes())->get()->all();
        $markInboxIds = ChatMark::query()->holdingRecord($record)->get()->map(self::inboxIdOf(...))->all();

        return self::offeredItem($command, $inbox, $existing, $openItems, $markInboxIds);
    }

    /**
     * The new card when the record fits quietly, or none.
     *
     * @param  Option<DockItem>  $existing
     * @param  array<int, DockItem>  $openItems
     * @param  array<int, string>  $markInboxIds
     * @return Option<DockItem>
     */
    private static function offeredItem(OfferDockItemCommand $command, Inbox $inbox, Option $existing, array $openItems, array $markInboxIds): Option
    {
        if (! DockItem::isOfferedIn($command->inboxId, $command->data, $existing, $openItems, $markInboxIds)) {
            return None::create();
        }

        $createDockItemData = CreateDockItemData::from([
            'record' => $command->data->record,
            'isWaiting' => $command->data->isWaiting,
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
