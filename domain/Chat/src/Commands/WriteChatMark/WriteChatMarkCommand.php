<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\WriteChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Dto\MarkWrite;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Writes the mark of one occurrence of an action in the chat its run works in, once.
 */
final readonly class WriteChatMarkCommand extends ChatCommand implements InternalCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public MarkWrite $write,
    ) {}
}
