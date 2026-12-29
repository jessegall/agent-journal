<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\HideInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(HideInboxCommand::class)]
final readonly class HideInboxHandler extends CommandHandler
{
    /**
     * Hides the inboxes from the actor's open ones; none of them when the actor is no member of one.
     *
     * @param  list<Inbox>  $inboxes
     * @param  Actor  $actor
     */
    public function handle(array $inboxes, Actor $actor): void
    {
        Inbox::hideAllFrom($actor, $inboxes);
    }
}
