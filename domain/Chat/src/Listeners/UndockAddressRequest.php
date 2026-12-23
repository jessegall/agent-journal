<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Chat\Data\UndockItemsData;
use Domain\Profiles\Events\AddressRequestDecided;
use Domain\Profiles\Models\AddressRequest;

/**
 * Closes the docked cards of a request for addresses once a user decided it; its line stays in the chat.
 */
final readonly class UndockAddressRequest
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Closes the cards in every chat.
     */
    public function handle(AddressRequestDecided $decided): void
    {
        $record = RecordReference::to(AddressRequest::class, $decided->requestId);

        $this->commands->dispatch(new UndockItemsCommand($record->toText(), UndockItemsData::now()));
    }
}
