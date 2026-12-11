<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\CreateInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Models\Inbox;

#[Handles(CreateInboxCommand::class)]
final readonly class CreateInboxHandler extends CommandHandler
{
    /**
     * Creates the inbox with its members.
     *
     * @param  list<Actor>  $members
     * @return Inbox
     */
    public function handle(CreateInboxData $data, array $members): Inbox
    {
        $inbox = Inbox::create($data);

        foreach ($members as $member) {
            $inbox->addMember($member);
        }

        return $inbox;
    }
}
