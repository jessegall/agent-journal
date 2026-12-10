<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\AddInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Inboxes\Commands\InboxCommand;
use Domain\Inboxes\Models\Inbox;

/**
 * Adds an actor to an inbox.
 */
final readonly class AddInboxMemberCommand extends InboxCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorKey,
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(Actor::class)]
        public string $memberKey,
    ) {}
}
