<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Profiles\Events\AddressesRequested;
use Domain\Profiles\Models\AddressRequest;

/**
 * Shows addresses an agent requested as a card in the chat where its user sees its work, once for each chat; nothing for
 * an agent whose work no user sees.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ShowAddressRequest
{
    public function __construct(private CurrentInbox $inbox, private ChatApi $chats) {}

    /**
     * Writes the place of the request in the chat and docks its card there.
     */
    public function handle(AddressesRequested $requested): void
    {
        $record = RecordReference::to(AddressRequest::class, $requested->requestId);

        foreach ($this->inbox->shownId() as $inboxId) {
            $this->chats->dockRecord($inboxId, $record);
        }
    }
}
