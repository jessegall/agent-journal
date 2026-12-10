<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PinMessage;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use Domain\Chat\ChatCommand;

/**
 * Pins one readable message of a conversation for the user or agent asking.
 *
 * @extends ChatCommand<null>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class PinMessageCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
    ) {}
}
