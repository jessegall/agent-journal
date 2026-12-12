<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMark;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatMarkData;
use PhpOption\Option;

/**
 * Draws a mark in a chat about what the actor is doing.
 */
final readonly class CreateChatMarkCommand extends ChatCommand implements AuthenticatedCommand
{
    /**
     * @param  Option<string>  $toolCallId  the tool call the mark shows; none for any other mark
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public string $inboxId,
        public CreateChatMarkData $data,
        public Option $toolCallId,
    ) {}
}
