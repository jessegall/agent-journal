<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\AddMessageReaction;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * Gives a message the actor's reaction; a reaction the actor already gave stays as it is.
 *
 * @extends MessageCommand<MessageResource>
 */
final readonly class AddMessageReactionCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Message::class)]
        public string $messageId,
        public MessageReactionData $data,
    ) {}
}
