<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ChangeInboxAccess;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Lets a member of an inbox take part in it, or only read along.
 *
 * @extends InboxCommand<InboxResource>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Update)]
final readonly class ChangeInboxAccessCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(Actor::class)]
        public string $memberId,
        public InboxAccess $access,
    ) {}
}
