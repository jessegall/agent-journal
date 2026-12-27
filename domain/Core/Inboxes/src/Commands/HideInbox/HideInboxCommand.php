<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\HideInbox;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Hides the inbox from the actor's open inboxes, until the actor opens it again.
 *
 * @extends InboxCommand<InboxResource>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Read)]
final readonly class HideInboxCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
