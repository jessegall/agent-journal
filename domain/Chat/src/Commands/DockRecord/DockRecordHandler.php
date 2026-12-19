<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Dto\DockSpace;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\ResolvesDock;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Generator;

#[Handles(DockRecordCommand::class)]
final readonly class DockRecordHandler extends CommandHandler
{
    use ResolvesDock;

    public function __construct(
        private RecordCardRegistry $cards,
        private DriverRunStore $runs,
    ) {}

    /**
     * Docks the record when it fits, and gives back the new card, or none; a record that is not ready yet is offered
     * again once its wait is over.
     *
     * @param  DockRecordCommand  $command
     * @param  InboxContract  $inbox
     * @return Generator<int, BusMessage, mixed, Option<DockItem>>
     */
    public function handle(DockRecordCommand $command, InboxContract $inbox): Generator
    {
        $delay = $command->dockable->dockDelaySeconds();

        if ($delay > 0) {
            yield new DockRecordWhenReady($command->inboxId, $command->dockable, $delay);

            return None::create();
        }

        return $this->dockNow($command, $inbox);
    }

    /**
     * The new card of the record that is ready, when it fits quietly, or none.
     *
     * @param  DockRecordCommand  $command
     * @param  InboxContract  $inbox
     * @return Option<DockItem>
     */
    private function dockNow(DockRecordCommand $command, InboxContract $inbox): Option
    {
        $record = $command->dockable->record();
        $space = DockSpace::in($command->inboxId, $this->cardedTypesOf($this->cards));
        $dockRestriction = $this->restrictionOf($this->cards, $this->runs, $record);

        if (! DockItem::isOfferedIn($command->inboxId, $record, $space, $dockRestriction)) {
            return None::create();
        }

        $data = CreateDockItemData::fromDockable($command->dockable);

        return new Some(DockItem::create($inbox, $space, $dockRestriction, $data));
    }
}
