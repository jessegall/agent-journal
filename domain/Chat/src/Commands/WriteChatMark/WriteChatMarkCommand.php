<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\WriteChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Options\Option;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Dto\MarkWrite;
use Domain\Chat\Resources\ChatMarkResource;

/**
 * Writes the mark of one occurrence of an action in the chat its run works in, once.
 *
 * @extends ChatCommand<Option<ChatMarkResource>>
 */
final readonly class WriteChatMarkCommand extends ChatCommand implements InternalCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $inboxId,
        public MarkWrite $write,
    ) {}
}
