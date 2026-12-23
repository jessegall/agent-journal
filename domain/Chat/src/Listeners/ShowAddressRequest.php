<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Profiles\Events\AddressesRequested;
use Domain\Profiles\Models\AddressRequest;

/**
 * Shows addresses an agent requested as a card in the chat where its user sees its work, once for each chat; nothing for
 * an agent whose work no user sees.
 */
#[DisplayOnly]
final readonly class ShowAddressRequest
{
    public function __construct(private CurrentInbox $inbox, private CommandBus $commands) {}

    /**
     * Writes the place of the request in the chat and docks its card there.
     */
    public function handle(AddressesRequested $requested): void
    {
        $record = RecordReference::to(AddressRequest::class, $requested->requestId);

        foreach ($this->inbox->shownId() as $inboxId) {
            if (ChatMark::query()->inInbox($inboxId)->forRecord($record)->exists()) {
                continue;
            }

            $this->commands->dispatch(new ShowRecordCommand($inboxId, new ImmediateDockable($record, isWaiting: true)));
        }
    }
}
