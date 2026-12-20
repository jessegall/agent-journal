<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UnpinInboxMember;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Takes the actor's tab of an inbox off its pinned tabs.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class UnpinInboxMemberCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
