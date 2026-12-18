<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UpdateInboxMember;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Changes the actor's own membership of an inbox.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class UpdateInboxMemberCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public UpdateInboxMemberData $data,
    ) {}
}
