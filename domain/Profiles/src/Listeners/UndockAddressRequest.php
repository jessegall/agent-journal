<?php

declare(strict_types=1);

namespace Domain\Profiles\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Profiles\Events\AddressRequestDecided;
use Domain\Profiles\Models\AddressRequest;

/**
 * Closes the docked cards of a request for addresses once a user decided it; its line stays in the chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UndockAddressRequest
{
    public function __construct(private ChatApi $chats) {}

    /**
     * Closes the cards in every chat.
     */
    public function handle(AddressRequestDecided $decided): void
    {
        $record = RecordReference::to(AddressRequest::class, $decided->requestId);

        $this->chats->undockRecord($record);
    }
}
