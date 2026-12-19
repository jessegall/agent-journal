<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\OpenInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(OpenInboxCommand::class)]
final readonly class OpenInboxHandler extends CommandHandler
{
    /**
     * Records that the actor opened the inbox now.
     */
    public function handle(Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->open($actor);

        return $inbox;
    }
}
