<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateDockItem;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\DriverRunStore;
use App\Http\RecordCards\Contracts\RecordCardReader;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\ResolvesDock;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Handles(CreateDockItemCommand::class)]
final readonly class CreateDockItemHandler extends CommandHandler
{
    use ResolvesDock;

    public function __construct(
        private RecordCardReader $cards,
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Docks the record in the chat, or shows its closed card again, and gives back the card.
     */
    public function handle(
        CreateDockItemCommand $command,
        CreateDockItemData $data,
    ): DockItem {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);
        $record = RecordReference::fromText($data->record);

        $existing = $this->existingItemIn($command->inboxId, $record);

        $docked = CreateDockItemData::from([
            ...$data->toArray(),
            'state' => [
                'isWaiting' => $this->cards->isWaiting($record),
            ],
        ]);

        return $this->dockedItem($inbox, $existing, $docked);
    }

    /**
     * The closed card shown again, or a new card when the record was never docked in the chat; either only in a chat
     * the record may be docked in.
     *
     * @param  Option<DockItem>  $existing
     * @param  InboxResource  $inbox
     * @param  CreateDockItemData  $data
     * @return DockItem
     */
    private function dockedItem(InboxResource $inbox, Option $existing, CreateDockItemData $data): DockItem
    {
        $record = RecordReference::fromText($data->record);
        $cardedTypes = $this->cardedTypesOf($this->cards);
        $dockRestriction = $this->restrictionOf($this->cards, $this->runs, $record);

        if ($existing->isDefined()) {
            $item = $existing->get();

            $item->showAgain($inbox, $cardedTypes, $dockRestriction, $data);

            return $item;
        }

        return DockItem::create($inbox, $cardedTypes, $dockRestriction, $data);
    }
}
