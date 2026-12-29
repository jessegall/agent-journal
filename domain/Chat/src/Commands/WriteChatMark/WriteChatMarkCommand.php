<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\WriteChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Dto\MarkWrite;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Writes the mark of one occurrence of an action in the chat its run works in, once.
 *
 * @extends ChatCommand<Option<ChatMarkResource>>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class WriteChatMarkCommand extends ChatCommand
{
    /**
     * @param  string  $actorId
     * @param  MarkWrite  $write
     * @param  Option<string>  $inboxId  the chat, which may be gone by the time the mark is written
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public MarkWrite $write,
        #[Target(Inbox::class)]
        public Option $inboxId = new None(),
    ) {}
}
