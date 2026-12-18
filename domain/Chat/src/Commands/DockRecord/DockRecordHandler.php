<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\DriverRunStore;
use App\Http\RecordCards\Contracts\RecordCardReader;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Docking\DockTiming;
use Domain\Chat\Dto\CardedRecordTypes;
use Domain\Chat\Dto\DockRestriction;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\ResolvesDock;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Generator;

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
        $timing = new DockTiming($command->dockable);

        if (! $timing->isReady()) {
            yield new DockRecordWhenReady($command->inboxId, $command->dockable, $timing->delaySeconds());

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
        $cardedTypes = $this->cardedTypesOf($this->cards);
        $dockRestriction = $this->restrictionOf($this->cards, $this->runs, $record);

        return self::offeredItem($command, $inbox, $cardedTypes, $dockRestriction);
    }

    /**
     * The new card when the record fits quietly, or none.
     *
     * @param  DockRecordCommand  $command
     * @param  InboxResource  $inbox
     * @param  CardedRecordTypes  $cardedTypes
     * @param  DockRestriction  $dockRestriction
     * @return Option<DockItem>
     */
    private static function offeredItem(
        DockRecordCommand $command,
        InboxResource $inbox,
        CardedRecordTypes $cardedTypes,
        DockRestriction $dockRestriction,
    ): Option {
        $record = $command->dockable->record();

        if (! DockItem::isOfferedIn($command->inboxId, $record, $cardedTypes, $dockRestriction)) {
            return None::create();
        }

        $createDockItemData = CreateDockItemData::from($command->dockable);

        $created = DockItem::create($inbox, $cardedTypes, $dockRestriction, $createDockItemData);

        return new Some($created);
    }
}
