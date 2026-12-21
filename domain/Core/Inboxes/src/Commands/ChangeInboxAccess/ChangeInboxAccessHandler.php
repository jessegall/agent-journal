<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ChangeInboxAccess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(ChangeInboxAccessCommand::class)]
final readonly class ChangeInboxAccessHandler extends CommandHandler
{
    /**
     * Gives the member the access.
     */
    public function handle(Inbox $inbox, Actor $member, InboxAccess $access): Inbox
    {
        $inbox->changeAccessOf($member, $access);

        return $inbox;
    }
}
