<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\GiveInbox;

use App\Engine\Actors\Models\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Gives an inbox to another actor, who becomes its owner and takes part in it.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class GiveInboxCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(Actor::class)]
        public string $newOwnerId,
    ) {}
}
