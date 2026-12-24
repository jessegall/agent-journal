<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\RemoveInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Removes an actor from an inbox.
 *
 * @extends InboxCommand<InboxResource>
 */
#[PageCommand]
final readonly class RemoveInboxMemberCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(Actor::class)]
        public string $memberId,
    ) {}
}
