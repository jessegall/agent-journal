<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\AddInboxFavorite;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Makes an inbox one of the actor's favorites, which stand first in its list.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class AddInboxFavoriteCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
