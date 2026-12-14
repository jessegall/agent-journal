<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Http\RecordCards\RecordCardRegistry;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Handles(DockRecordCommand::class)]
final readonly class DockRecordHandler extends CommandHandler
{
    public function __construct(private RecordCardRegistry $cards) {}

    /**
     * Docks the record when it fits, and gives back the new card, or none; a record that is not ready yet is offered
     * again once its wait is over.
     *
     * @param  DockRecordCommand  $command
     * @param  Inbox  $inbox
     * @return Generator<int, BusMessage, mixed, Option<DockItem>>
     */
    public function handle(DockRecordCommand $command, Inbox $inbox): Generator
    {
        $dockable = $command->dockable;

        if (! $dockable->isReadyToDock()) {
            yield new DockRecordWhenReady($command->inboxId, $dockable, $dockable->dockDelaySeconds());

            return None::create();
        }

        return $this->dockNow($command, $inbox);
    }

    /**
     * The new card of the record that is ready, when it fits quietly, or none.
     *
     * @param  DockRecordCommand  $command
     * @param  Inbox  $inbox
     * @return Option<DockItem>
     */
    private function dockNow(DockRecordCommand $command, Inbox $inbox): Option
    {
        $record = $command->dockable->record();
        $existing = DockItem::query()->ofRecordIn($command->inboxId, $record)->option();
        $cardedTypes = $this->cards->cardedTypes();

        $openItems = DockItem::query()
            ->openIn($command->inboxId)
            ->ofCardedTypes($cardedTypes)
            ->get()
            ->all();

        $markInboxIds = ChatMark::query()->holdingRecord($record)->get()->map(self::inboxIdOf(...))->all();

        return self::offeredItem($command, $inbox, $existing, $openItems, $markInboxIds);
    }

    /**
     * The new card when the record fits quietly, or none.
     *
     * @param  DockRecordCommand  $command
     * @param  Inbox  $inbox
     * @param  Option<DockItem>  $existing
     * @param  array<int, DockItem>  $openItems
     * @param  array<int, string>  $markInboxIds
     * @return Option<DockItem>
     */
    private static function offeredItem(
        DockRecordCommand $command,
        Inbox $inbox,
        Option $existing,
        array $openItems,
        array $markInboxIds,
    ): Option {
        $record = $command->dockable->record();

        if (! DockItem::isOfferedIn($command->inboxId, $record, $existing, $openItems, $markInboxIds)) {
            return None::create();
        }

        $createDockItemData = CreateDockItemData::from($command->dockable);

        $created = DockItem::create($inbox, $openItems, $markInboxIds, $createDockItemData);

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
