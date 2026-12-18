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
 * @extends InboxCommand<InboxResource>
 */
final readonly class ReadMessagesCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public array $messageIds,
    ) {}
}
