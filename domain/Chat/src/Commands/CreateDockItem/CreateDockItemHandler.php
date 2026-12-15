<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateDockItem;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Http\RecordCards\Contracts\RecordCardReader;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

#[Handles(CreateDockItemCommand::class)]
final readonly class CreateDockItemHandler extends CommandHandler
{
    public function __construct(private RecordCardReader $cards) {}

    /**
     * Docks the record in the chat, or shows its closed card again, and gives back the card.
     */
    public function handle(
        CreateDockItemCommand $command,
        Inbox $inbox,
        Actor $actor,
        CreateDockItemData $data,
    ): DockItem {
        $record = RecordReference::fromText($data->record);

        $openItems = DockItem::query()
            ->openIn($command->inboxId)
            ->ofCardedTypes($this->cards->cardedTypes())
            ->get()
            ->all();

        $existing = DockItem::query()->ofRecordIn($command->inboxId, $record)->option();

        $docked = CreateDockItemData::from([...$data->toArray(), 'isWaiting' => $this->cards->isWaiting($record)]);

        return self::dockedItem($existing, $inbox, $actor, $docked, $openItems);
    }

    /**
     * The closed card shown again, or a new card when the record was never docked in the chat.
     *
     * @param  Option<DockItem>  $existing
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  CreateDockItemData  $data
     * @param  array<int, DockItem>  $openItems
     * @return DockItem
     */
    private static function dockedItem(
        Option $existing,
        Inbox $inbox,
        Actor $actor,
        CreateDockItemData $data,
        array $openItems,
    ): DockItem {
        if ($existing->isDefined()) {
            $item = $existing->get();

            $item->showAgain($inbox, $actor, $data, $openItems);

            return $item;
        }

        $record = RecordReference::fromText($data->record);
        $markInboxIds = ChatMark::query()->holdingRecord($record)->get()->map(self::inboxIdOf(...))->all();

        return DockItem::createForMember($inbox, $actor, $openItems, $markInboxIds, $data);
    }

    /**
     * The inbox the mark stands in.
     */
    private static function inboxIdOf(ChatMark $mark): string
    {
        return $mark->inbox_id;
    }
}
