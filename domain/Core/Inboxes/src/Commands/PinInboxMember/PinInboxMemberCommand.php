<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\PinInboxMember;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Pins the actor's tab of an inbox, so it stands first and stays among the open tabs.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class PinInboxMemberCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
