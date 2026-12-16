<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\DriverRunStore;
use App\Http\RecordCards\Contracts\RecordCardReader;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\ResolvesDock;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[Handles(DockRecordCommand::class)]
final readonly class DockRecordHandler extends CommandHandler
{
    use ResolvesDock;

    public function __construct(
        private RecordCardReader $cards,
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Docks the record when it fits, and gives back the new card, or none; a record that is not ready yet is offered
     * again once its wait is over.
     *
     * @param  DockRecordCommand  $command
     * @return Generator<int, BusMessage, mixed, Option<DockItem>>
     */
    public function handle(DockRecordCommand $command): Generator
    {
        $dockable = $command->dockable;

        if (! $dockable->isReadyToDock()) {
            yield new DockRecordWhenReady($command->inboxId, $dockable, $dockable->dockDelaySeconds());

            return None::create();
        }

        return $this->dockNow($command);
    }

    /**
     * The new card of the record that is ready, when it fits quietly, or none.
     *
     * @param  DockRecordCommand  $command
     * @return Option<DockItem>
     */
    private function dockNow(DockRecordCommand $command): Option
    {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);
        $record = $command->dockable->record();
        $existing = $this->existingItemIn($command->inboxId, $record);
        $openItems = $this->openItemsIn($this->cards, $command->inboxId);
        $dockRestriction = $this->restrictionOf($this->cards, $this->runs, $record);

        return self::offeredItem($command, $inbox, $existing, $openItems, $dockRestriction);
    }

    /**
     * The new card when the record fits quietly, or none.
     *
     * @param  DockRecordCommand  $command
     * @param  Inbox  $inbox
     * @param  Option<DockItem>  $existing
     * @param  array<int, DockItem>  $openItems
     * @param  DockRestriction  $dockRestriction
     * @return Option<DockItem>
     */
    private static function offeredItem(
        DockRecordCommand $command,
        Inbox $inbox,
        Option $existing,
        array $openItems,
        DockRestriction $dockRestriction,
    ): Option {
        if (! DockItem::isOfferedIn($command->inboxId, $existing, $openItems, $dockRestriction)) {
            return None::create();
        }

        $createDockItemData = CreateDockItemData::from($command->dockable);

        $created = DockItem::create($inbox, $openItems, $dockRestriction, $createDockItemData);

        return new Some($created);
    }
}
