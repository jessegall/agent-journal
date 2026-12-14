<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateMessage;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

/**
 * Writes a message in an inbox, as the actor the command names.
 */
final readonly class CreateMessageCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  CreateMessageData  $data
     * @param  Option<string>  $repliesToMessageId  the message it answers; none for a message that answers none
     * @param  list<string>  $uploadIds  the files stored before it, which it carries
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateMessageData $data,
        public Option $repliesToMessageId,
        public array $uploadIds = [],
    ) {}
}
