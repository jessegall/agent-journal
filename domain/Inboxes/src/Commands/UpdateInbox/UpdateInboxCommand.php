<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\UpdateInbox;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Inboxes\Commands\InboxCommand;
use Domain\Inboxes\Data\UpdateInboxData;
use Domain\Inboxes\Models\Inbox;

/**
 * Changes an inbox's label.
 */
final readonly class UpdateInboxCommand extends InboxCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        #[Target(Inbox::class)]
        public string $inboxId,
        public UpdateInboxData $data,
    ) {}
}
