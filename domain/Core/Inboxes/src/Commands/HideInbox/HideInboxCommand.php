<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\HideInbox;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Hides the inboxes from the actor's open ones, each until the actor opens it again.
 *
 * @extends InboxCommand<null>
 */
final readonly class HideInboxCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  list<string>  $inboxIds
     */
    public function __construct(
        #[Target(Inbox::class)]
        public array $inboxIds,
    ) {}
}
