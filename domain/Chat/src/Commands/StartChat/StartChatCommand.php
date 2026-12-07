<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartChat;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;

/**
 * Starts a chat of exactly these members, or reaches the one they have, and sends the first message when one is given;
 * returns the chat's inbox id. Without a first message it only opens. Opening the chat reads unlocked memberships.
 * Sending its first message reads the recipient list.
 *
 * @extends ChatCommand<RecordIdentity>
 */
#[HandledBy(StartChatHandler::class)]
#[ReadsOneSnapshot]
final readonly class StartChatCommand extends ChatCommand
{
    /**
     * @param  list<ActorReference>  $members
     */
    public function __construct(
        public array $members,
        public string|null $title = null,
        public string|null $firstMessage = null,
    ) {}
}
