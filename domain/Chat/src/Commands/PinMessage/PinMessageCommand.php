<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PinMessage;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Chat\ChatCommand;
use Domain\Chat\Policies\MessagePinPolicy;

/**
 * Pins one readable message of a conversation for the user or agent asking.
 *
 * @extends ChatCommand<null>
 */
#[RetainedActorRequestKey]
#[Authorize(MessagePinPolicy::class, AccessType::Edit)]
final readonly class PinMessageCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
    ) {}
}
