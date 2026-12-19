<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ReadInbox;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Opens an inbox: the actor has read every message in it, and it stands among the actor's open inboxes again.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class ReadInboxCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  list<string>  $messageIds  the messages the reader was shown
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public array $messageIds,
    ) {}
}
