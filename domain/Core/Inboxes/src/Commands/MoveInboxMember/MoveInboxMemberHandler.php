<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\MoveInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

#[Handles(MoveInboxMemberCommand::class)]
final readonly class MoveInboxMemberHandler extends CommandHandler
{
    /**
     * Moves the actor's tab of the inbox between the tabs of the two inboxes.
     *
     * @param  MoveInboxMemberCommand  $command
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  Option<Inbox>  $afterInbox
     * @param  Option<Inbox>  $beforeInbox
     * @return Inbox
     */
    public function handle(
        MoveInboxMemberCommand $command,
        Inbox $inbox,
        Actor $actor,
        Option $afterInbox,
        Option $beforeInbox,
    ): Inbox {
        $inbox->moveMember($actor, $afterInbox, $beforeInbox);

        return $inbox;
    }
}
