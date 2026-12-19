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
     * Hides the inbox from the actor's open inboxes.
     */
    public function handle(Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->hideFrom($actor);

        return $inbox;
    }
}
