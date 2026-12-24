<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessReader;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Dto\DockSpace;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\ResolvesDock;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(DockRecordCommand::class)]
final readonly class DockRecordHandler extends CommandHandler
{
    use ResolvesDock;

    public function __construct(
        private RecordCardRegistry $cards,
        private ProcessReader $processes,
        private UserChats $chats,
    ) {}

    /**
     * Docks the record when it fits quietly, and gives back the new card, or none.
     *
     * @param  DockRecordCommand  $command
     * @param  InboxContract  $inbox
     * @return Option<DockItem>
     */
    public function handle(DockRecordCommand $command, InboxContract $inbox): Option
    {
        $record = $command->dockable->record();
        $space = DockSpace::in($command->inboxId, $this->cardedTypesOf($this->cards));
        $dockRestriction = $this->restrictionOf($this->cards, $this->processes, $this->chats, $record);

        if (! DockItem::isOfferedIn($command->inboxId, $record, $space, $dockRestriction)) {
            return None::create();
        }

        $data = CreateDockItemData::fromDockable($command->dockable);

        return new Some(DockItem::create($inbox, $space, $dockRestriction, $data));
    }
}
