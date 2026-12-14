<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(CreateInboxCommand::class)]
final readonly class CreateInboxHandler extends CommandHandler
{
    /**
     * Creates the inbox with its members.
     *
     * @param  CreateInboxData  $data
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
