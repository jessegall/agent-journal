<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\MoveInboxMember;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Moves the actor's tab of an inbox between the tabs of two other inboxes.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class MoveInboxMemberCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  Option<string>  $afterInboxId  the inbox whose tab comes before the moved one; none for the first tab
     * @param  Option<string>  $beforeInboxId  the inbox whose tab comes after the moved one; none for the last tab
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(Inbox::class, mustBeFound: true)]
        public Option $afterInboxId = new None(),
        #[Target(Inbox::class, mustBeFound: true)]
        public Option $beforeInboxId = new None(),
    ) {}
}
