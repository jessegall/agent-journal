<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateTurnReply;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

/**
 * Writes the reply an agent's turn ended with in the inbox the turn worked in, as the journal itself does after the
 * turn; nothing else posts it by name.
 */
final readonly class CreateTurnReplyCommand extends MessageCommand implements AuthenticatedCommand, InternalCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  RunOrigin  $origin  the run whose turn ended with the reply
     * @param  CreateMessageData  $data
     * @param  Option<string>  $repliesToMessageId  the message it answers; none for a reply that answers none
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public RunOrigin $origin,
        public CreateMessageData $data,
        public Option $repliesToMessageId,
    ) {}
}
