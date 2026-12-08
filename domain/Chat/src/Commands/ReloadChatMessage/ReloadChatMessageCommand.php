<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReloadChatMessage;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Chat\ChatCommand;

/**
 * Shows a chat entry again after what it shows changed, such as a delivery, a read or an answer. Only the chat's
 * listeners of those facts run it.
 *
 * @extends ChatCommand<null>
 */
#[HandledBy(ReloadChatMessageHandler::class)]
#[CommandEntryAttribute(CommandEntry::Application, 'fact delivery')]
final readonly class ReloadChatMessageCommand extends ChatCommand
{
    public function __construct(public string $inboxId, public string $entryId) {}
}
