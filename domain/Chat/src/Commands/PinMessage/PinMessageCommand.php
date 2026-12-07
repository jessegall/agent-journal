<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PinMessage;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Inboxes\Policies\InboxPolicy;
use Domain\Chat\ChatCommand;

/**
 * Pins one readable message of a conversation for the user or agent asking.
 *
 * @extends ChatCommand<null>
 */
#[HandledBy(PinMessageHandler::class)]
#[RetainedActorRequestKey]
#[Authorize(InboxPolicy::class, AccessType::PinMessages)]
final readonly class PinMessageCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
    ) {}
}
