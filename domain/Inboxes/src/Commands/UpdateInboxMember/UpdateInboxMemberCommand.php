<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\UpdateInboxMember;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Inboxes\Commands\InboxCommand;
use Domain\Inboxes\Data\UpdateInboxMemberData;
use Domain\Inboxes\Models\Inbox;

/**
 * Changes the actor's own membership of an inbox.
 */
final readonly class UpdateInboxMemberCommand extends InboxCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public UpdateInboxMemberData $data,
    ) {}
}
