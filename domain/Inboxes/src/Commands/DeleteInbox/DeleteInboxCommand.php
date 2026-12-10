<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\DeleteInbox;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Inboxes\Commands\InboxCommand;
use Domain\Inboxes\Models\Inbox;

/**
 * Removes an inbox with everything in it.
 */
final readonly class DeleteInboxCommand extends InboxCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
