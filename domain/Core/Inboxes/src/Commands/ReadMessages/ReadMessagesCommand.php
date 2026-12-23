<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ReadMessages;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Records the actor as a reader of these messages of the inbox, and of no other.
 *
 * @extends InboxCommand<list<InboxResource>>
 */
final readonly class ReadMessagesCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  list<string>  $inboxIds  the inboxes the messages are in
     * @param  array<string, int>  $versions  the version of each message that was shown, by the message's id
     */
    public function __construct(
        #[Target(Inbox::class)]
        public array $inboxIds,
        public array $versions,
    ) {}
}
