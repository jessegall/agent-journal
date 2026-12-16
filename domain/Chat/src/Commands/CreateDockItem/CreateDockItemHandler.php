<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateDockItem;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\DriverRunStore;
use App\Http\RecordCards\Contracts\RecordCardReader;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Dto\ChatMembership;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\ResolvesDock;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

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
        Actor $actor,
        CreateDockItemData $data,
    ): DockItem {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);
        $membership = ChatMembership::from(['isMember' => $this->inboxes->isMember($command->inboxId, $actor)]);
        $record = RecordReference::fromText($data->record);

        $openItems = $this->openItemsIn($this->cards, $command->inboxId);
        $existing = $this->existingItemIn($command->inboxId, $record);

        $docked = CreateDockItemData::from([
            ...$data->toArray(),
            'state' => [
                'isWaiting' => $this->cards->isWaiting($record),
            ],
        ]);

        return $this->dockedItem($existing, $inbox, $membership, $docked, $openItems);
    }

    /**
     * The closed card shown again, or a new card when the record was never docked in the chat; either only in a chat
     * the record may be docked in.
     *
     * @param  Option<DockItem>  $existing
     * @param  Inbox  $inbox
     * @param  ChatMembership  $membership
     * @param  CreateDockItemData  $data
     * @param  array<int, DockItem>  $openItems
     * @return DockItem
     */
    private function dockedItem(
        Option $existing,
        Inbox $inbox,
        ChatMembership $membership,
        CreateDockItemData $data,
        array $openItems,
    ): DockItem {
        $record = RecordReference::fromText($data->record);
        $dockRestriction = $this->restrictionOf($this->cards, $this->runs, $record);

        if ($existing->isDefined()) {
            $item = $existing->get();

            $item->showAgain($inbox, $membership, $openItems, $dockRestriction, $data);

            return $item;
        }

        return DockItem::createForMember($inbox, $membership, $openItems, $dockRestriction, $data);
    }
}
