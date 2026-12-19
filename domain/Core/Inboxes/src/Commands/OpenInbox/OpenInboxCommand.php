<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\OpenInbox;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Records that the actor opened the inbox now, which shows it among the actor's open inboxes again; a visitor that is no
 * member leaves nothing behind.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class OpenInboxCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
