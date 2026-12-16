<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMark;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

/**
 * Draws a mark in a chat about what the actor is doing.
 */
final readonly class CreateChatMarkCommand extends ChatCommand implements AuthenticatedCommand, InternalCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  CreateChatMarkData  $data
     * @param  Option<string>  $toolCallId  the tool call the mark shows; none for any other mark
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateChatMarkData $data,
        public Option $toolCallId,
    ) {}
}
