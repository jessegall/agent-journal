<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UnpinMessage;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use Domain\Chat\ChatCommand;

/**
 * Removes the asker's pin of one message of a conversation.
 *
 * @extends ChatCommand<null>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class UnpinMessageCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
    ) {}
}
