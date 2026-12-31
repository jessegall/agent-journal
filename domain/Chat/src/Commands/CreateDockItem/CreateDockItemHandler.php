<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateDockItem;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\WaitingRecordReader;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Contracts\ProcessReader;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Dto\DockSpace;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\DockedRecordMarker;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\ResolvesDock;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(CreateDockItemCommand::class)]
final readonly class CreateDockItemHandler extends CommandHandler
{
    use ResolvesDock;

    public function __construct(
        private RecordCardRegistry $cards,
        private ProcessReader $processes,
        private UserChats $chats,
        private WaitingRecordReader $waiting,
        private DockedRecordMarker $marker,
    ) {}

    /**
     * Brings the record to the front of the dock, puts it in the chat and gives back its card.
     */
    public function handle(
        CreateDockItemCommand $command,
        InboxContract $inbox,
        CreateDockItemData $data,
    ): DockItem {
        $record = RecordReference::fromText($data->record);

        $existing = $this->existingItemIn($command->inboxId, $record);

        $docked = CreateDockItemData::validateAndCreate([
            ...$data->toArray(),
            'state' => ['isWaiting' => $this->waiting->isWaiting($record)],
        ]);

        $space = DockSpace::in($command->inboxId, $this->cardedTypesOf($this->cards));

        $item = $this->dockedItem($inbox, $space, $docked, $existing);

        $this->marker->mark($inbox, $record);

        return $item;
    }

    /**
     * The card brought to the front in a chat where the record may be docked.
     *
     * @param  InboxContract  $inbox
     * @param  DockSpace  $space
     * @param  CreateDockItemData  $data
     * @param  Option<DockItem>  $existing
     * @return DockItem
     */
    private function dockedItem(
        InboxContract $inbox,
        DockSpace $space,
        CreateDockItemData $data,
        Option $existing = new None(),
    ): DockItem {
        $record = RecordReference::fromText($data->record);
        $dockRestriction = $this->restrictionOf($this->cards, $this->processes, $this->chats, $record);

        if ($existing->isDefined()) {
            $item = $existing->get();

            $item->showAgain($inbox, $space, $dockRestriction, $data);

            return $item;
        }

        return DockItem::create($inbox, $space, $dockRestriction, $data);
    }
}
