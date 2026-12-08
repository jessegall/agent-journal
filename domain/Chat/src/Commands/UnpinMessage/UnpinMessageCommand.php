<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UnpinMessage;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Inboxes\Policies\InboxPolicy;
use Domain\Chat\ChatCommand;

/**
 * Removes the asker's pin of one message of a conversation.
 *
 * @extends ChatCommand<null>
 */
#[RetainedActorRequestKey]
#[HandledBy(UnpinMessageHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::PinMessages)]
final readonly class UnpinMessageCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
    ) {}
}
