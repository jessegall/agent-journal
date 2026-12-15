<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

/**
 * Writes a message in a chat, with the files sent with it stored first.
 */
#[Atomic]
final readonly class CreateChatMessageCommand extends ChatCommand
{
    /**
     * @param  string  $inboxId
     * @param  CreateChatMessageData  $data
     * @param  Option<string>  $repliesToMessageId  the message it answers; none for a message that answers none
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateChatMessageData $data,
        public Option $repliesToMessageId,
    ) {}
}
