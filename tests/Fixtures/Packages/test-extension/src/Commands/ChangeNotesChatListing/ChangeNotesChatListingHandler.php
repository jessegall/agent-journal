<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\ChangeNotesChatListing;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\TestExtension\TestExtensionDomain;

#[Handles(ChangeNotesChatListingCommand::class)]
final readonly class ChangeNotesChatListingHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Changes whether the chat stands in the lists; refused for a chat of somebody else.
     */
    public function handle(ChangeNotesChatListingCommand $command): void
    {
        $this->inboxes->changeListing($command->inboxId, TestExtensionDomain::class, $command->listing);
    }
}
